#!/usr/bin/env python3
"""Join multiple audio files with FFmpeg."""

import json
import shutil
import subprocess
import sys
import time
from pathlib import Path


workdir = Path(sys.argv[1])
manifest_path = Path(sys.argv[2])
state_file = workdir / "status.json"
worker_log = workdir / "worker.log"
job_started = time.time()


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


def run_checked(command, timeout):
    result = subprocess.run(
        command,
        cwd=str(workdir),
        capture_output=True,
        text=True,
        timeout=timeout,
    )
    if result.returncode != 0:
        detail = (result.stderr or result.stdout or "Unknown FFmpeg error")[-10000:]
        raise RuntimeError(detail)


try:
    manifest = json.loads(manifest_path.read_text(encoding="utf-8"))
    tracks = manifest.get("tracks", [])
    crossfade = max(0.0, min(5.0, float(manifest.get("crossfade", 0))))
    if not isinstance(tracks, list) or not 2 <= len(tracks) <= 10:
        raise RuntimeError("Er zijn minimaal twee en maximaal tien audiobestanden nodig.")

    paths = []
    durations = []
    for track in tracks:
        path = Path(track["path"])
        if not path.is_file() or path.stat().st_size < 1:
            raise RuntimeError("Een audiobestand ontbreekt.")
        duration_text = subprocess.run(
            [
                "ffprobe", "-v", "error", "-show_entries", "format=duration",
                "-of", "default=noprint_wrappers=1:nokey=1", str(path),
            ],
            capture_output=True,
            text=True,
            timeout=90,
            check=True,
        ).stdout.strip()
        duration = float(duration_text)
        if duration <= 0 or duration > 600:
            raise RuntimeError("Elk bestand moet maximaal 10 minuten duren.")
        paths.append(path)
        durations.append(duration)

    state("processing", stage="joining", progress=15)
    if crossfade > 0:
        crossfade = min(crossfade, min(durations) / 2)
    command = ["ffmpeg", "-nostdin", "-y", "-hide_banner", "-loglevel", "error"]
    for path in paths:
        command.extend(["-i", str(path)])

    filters = []
    for index in range(len(paths)):
        filters.append(
            f"[{index}:a]aformat=sample_rates=44100:channel_layouts=stereo,"
            f"asetpts=PTS-STARTPTS[a{index}]"
        )

    if crossfade > 0:
        current = "a0"
        for index in range(1, len(paths)):
            output = "out" if index == len(paths) - 1 else f"mix{index}"
            filters.append(
                f"[{current}][a{index}]acrossfade=d={crossfade:.2f}:"
                f"c1=tri:c2=tri[{output}]"
            )
            current = output
    else:
        inputs = "".join(f"[a{index}]" for index in range(len(paths)))
        filters.append(f"{inputs}concat=n={len(paths)}:v=0:a=1[out]")

    command.extend([
        "-filter_complex", ";".join(filters),
        "-map", "[out]",
        "-c:a", "libmp3lame", "-b:a", "192k",
        str(workdir / "joined.mp3"),
    ])
    run_checked(command, 1800)

    output = workdir / "joined.mp3"
    if not output.is_file() or output.stat().st_size < 1000:
        raise RuntimeError("FFmpeg heeft geen geldig samengevoegd bestand aangemaakt.")

    state("ready", stage="complete", progress=100)
    log("Audio Joiner finished successfully.")

except Exception as exc:
    state("failed", stage="failed", error=str(exc)[-1000:])
    log("ERROR: " + repr(exc))

finally:
    try:
        manifest = json.loads(manifest_path.read_text(encoding="utf-8"))
        for track in manifest.get("tracks", []):
            Path(track["path"]).unlink(missing_ok=True)
    except Exception:
        pass
    manifest_path.unlink(missing_ok=True)

    try:
        status = json.loads(state_file.read_text(encoding="utf-8")).get("status")
    except Exception:
        status = "failed"

    if status == "ready":
        time.sleep(max(0, 3600 - (time.time() - job_started)))
    shutil.rmtree(workdir, ignore_errors=True)
