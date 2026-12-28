#!/usr/bin/env python3
"""Server-side proxy worker for VocalRemover.org."""

import json
import os
import shutil
import sys
import time
from pathlib import Path

PACKAGE_DIR = "/app/.tiktok-python"
if os.path.isdir(PACKAGE_DIR) and PACKAGE_DIR not in sys.path:
    sys.path.insert(0, PACKAGE_DIR)

from curl_cffi import CurlMime, requests
from curl_cffi.requests import WebSocket

token, source_arg, workdir, api_base = sys.argv[1:5]
fallback_server = int(sys.argv[5]) if len(sys.argv) > 5 else 39
directory = Path(workdir)
source = Path(source_arg)
state_file = directory / "status.json"
worker_log = directory / "worker.log"
job_started = time.time()

browser_headers = {
    "Origin": "https://vocalremover.org",
    "Referer": "https://vocalremover.org/nl/",
}
api_base = api_base.rstrip("/")


def state(status, **extra):
    try:
        previous = json.loads(state_file.read_text(encoding="utf-8"))
        created_at = previous.get("created_at", int(job_started))
    except Exception:
        created_at = int(job_started)

    data = {
        "status": status,
        "created_at": created_at,
        "updated_at": int(time.time()),
        "elapsed_seconds": max(0, int(time.time() - job_started)),
        **extra,
    }
    temporary = state_file.with_suffix(".tmp")
    temporary.write_text(json.dumps(data), encoding="utf-8")
    temporary.replace(state_file)


def log(message):
    with worker_log.open("a", encoding="utf-8") as stream:
        stream.write(message.rstrip() + "\n")
        stream.flush()


def api_host(server):
    return f"https://api{server}.vocalremover.org"


def request_with_retry(callback, operation):
    for attempt in range(4):
        response = callback()
        if response.status_code != 429:
            return response

        if attempt == 3:
            raise RuntimeError(
                f"De externe audio-engine geeft nog steeds HTTP 429 voor {operation}."
            )

        retry_after = response.headers.get("Retry-After")
        try:
            delay = max(2, min(30, int(retry_after)))
        except (TypeError, ValueError):
            delay = 5 * (attempt + 1)
        time.sleep(delay)


def download_stem(session, host, stem, job_id, key, destination):
    response = session.get(
        f"{host}/split/listen/{stem}/{job_id}/{key}",
        headers=browser_headers,
        timeout=180,
        stream=True,
    )
    response.raise_for_status()
    with destination.open("wb") as output:
        for chunk in response.iter_content(chunk_size=64 * 1024):
            if chunk:
                output.write(chunk)

    if destination.stat().st_size < 1000:
        raise RuntimeError("De externe audio-engine leverde een onvolledig bestand.")


def wait_for_ready(job_id, key, server):
    host = api_host(server)
    websocket = WebSocket()
    identifier = json.dumps(
        {"channel": "FileSpleeterChannel", "id": job_id},
        separators=(",", ":"),
    )
    websocket_headers = {
        **browser_headers,
        "Sec-WebSocket-Protocol": "actioncable-v1-json, actioncable-unsupported",
    }

    websocket.connect(
        f"{host.replace('https://', 'wss://')}/cable",
        headers=websocket_headers,
        impersonate="chrome",
        timeout=180,
    )
    websocket.send_json(
        {"command": "subscribe", "identifier": identifier}
    )

    deadline = time.monotonic() + 1800
    while time.monotonic() < deadline:
        message = json.loads(websocket.recv_str())
        payload = message.get("message")
        if not isinstance(payload, dict):
            continue

        status = payload.get("status")
        if status == "ready":
            state("processing", stage="downloading", progress=90)
            return
        if status in {"error", "removed"}:
            raise RuntimeError("De externe audio-engine kon het bestand niet verwerken.")
        if status == "process":
            state("processing", stage="separating", progress=35)
        elif status == "converting":
            state("processing", stage="converting", progress=75)
        elif status == "initial":
            state("processing", stage="waiting", progress=10)

    raise RuntimeError("De externe audio-engine reageerde te lang niet.")


try:
    if not source.is_file() or source.stat().st_size < 1:
        raise RuntimeError("Het geüploade audiobestand ontbreekt of is leeg.")

    state("processing", stage="uploading", progress=5)
    session = requests.Session(impersonate="chrome")

    try:
        server_response = request_with_retry(
            lambda: session.get(
                f"{api_base}/split/get_server",
                headers=browser_headers,
                timeout=30,
            ),
            "serverselectie",
        )
        server_response.raise_for_status()
        selected_server = server_response.json().get("server")
    except RuntimeError as exc:
        if "HTTP 429" not in str(exc):
            raise
        selected_server = fallback_server
        log(f"Serverselectie kreeg HTTP 429; fallback-server {fallback_server} wordt gebruikt.")
    if not isinstance(selected_server, int):
        raise RuntimeError("De externe audio-engine heeft geen server geselecteerd.")

    def upload():
        mime = CurlMime.from_list([
            {
                "name": "file",
                "local_path": str(source),
                "filename": source.name,
                "content_type": "audio/" + source.suffix.lstrip("."),
            }
        ])
        try:
            return session.post(
                f"{api_host(selected_server)}/split/tracks",
                headers=browser_headers,
                multipart=mime,
                timeout=180,
            )
        finally:
            mime.close()

    upload_response = request_with_retry(upload, "upload")

    upload_response.raise_for_status()
    upload = upload_response.json()
    job_id = upload.get("id")
    key = upload.get("key")
    server = upload.get("s")
    if not isinstance(job_id, int) or not isinstance(key, str) or not isinstance(server, int):
        raise RuntimeError("De externe audio-engine accepteerde het bestand niet.")

    state("processing", stage="waiting", progress=10)
    wait_for_ready(job_id, key, server)

    host = api_host(server)
    download_stem(session, host, "vocal", job_id, key, directory / "vocals.mp3")
    download_stem(session, host, "music", job_id, key, directory / "no_vocals.mp3")
    state("ready", stage="complete", progress=100)
    log("VocalRemover.org proxy finished successfully.")

except Exception as exc:
    state("failed", stage="failed", error=str(exc)[-1000:])
    log("ERROR: " + repr(exc))

finally:
    source.unlink(missing_ok=True)

    try:
        created_at = int(
            json.loads(state_file.read_text(encoding="utf-8")).get(
                "created_at", time.time()
            )
        )
    except Exception:
        created_at = int(time.time())

    time.sleep(max(0, 3600 - (time.time() - created_at)))
    shutil.rmtree(directory, ignore_errors=True)
