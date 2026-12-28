@extends('layouts.vocal-remover-layout')

@section('title', 'Audio Samenvoegtoestel | Mashal Studio')
@section('meta_description', 'Voeg meerdere audiotracks samen tot één bestand, met optionele crossfade.')

@push('styles')
<style>
.aj-page {
    min-height: calc(100vh - 5rem);
    padding: 5vw;
    display: flex;
    align-items: center;
    justify-content: center;
    text-align: center;
    background: var(--vr-bg);
}
.aj-shell { width: min(100%, 850px); }
.aj-page h1 {
    margin: .5rem 0;
    font-size: clamp(2rem, 5vw, 3.4rem);
    font-weight: 800;
    letter-spacing: -.04em;
}
.aj-page h3 {
    max-width: 42rem;
    margin: .5rem auto 2rem;
    color: var(--vr-muted);
    font-size: clamp(.95rem, 2vw, 1.15rem);
    font-weight: 400;
}
.aj-panel {
    padding: 2rem;
    border: 1px solid var(--vr-border);
    border-radius: 4px;
    background: var(--vr-panel);
}
.aj-drop {
    display: flex;
    min-height: 210px;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 12px;
    padding: 24px;
    border: 2px dashed var(--vr-purple);
    cursor: pointer;
    transition: background .2s, border-color .2s;
}
.aj-drop:hover,
.aj-drop.drag {
    background: rgba(var(--vr-purple-rgb) / 12%);
    border-color: #8e86df;
}
.aj-drop svg { width: 42px; height: 42px; fill: var(--vr-purple); }
.aj-drop strong { font-size: 1.05rem; }
.aj-drop small { color: #9a98a5; }
.aj-file { display: none; }
.aj-list {
    display: grid;
    gap: 8px;
    margin: 18px 0 0;
    padding: 0;
    list-style: none;
    text-align: left;
}
.aj-list li {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 10px 12px;
    border: 1px solid var(--vr-border);
    color: var(--vr-muted);
    background: rgba(0, 0, 0, .12);
    font-size: .86rem;
}
.aj-list span:last-child { color: #85838d; white-space: nowrap; }
.aj-crossfade {
    display: grid;
    grid-template-columns: auto 1fr auto;
    align-items: center;
    gap: 14px;
    margin: 18px 0;
    color: var(--vr-muted);
    font-size: .9rem;
}
.aj-crossfade input { width: 100%; accent-color: var(--vr-purple); }
.aj-actions { display: flex; justify-content: center; gap: 10px; flex-wrap: wrap; }
.aj-btn {
    min-height: 48px;
    padding: 0 1.5rem;
    border: 2px solid var(--vr-purple);
    border-radius: 999px;
    color: var(--vr-text);
    background: transparent;
    cursor: pointer;
}
.aj-btn.primary { background: var(--vr-purple); }
.aj-btn:disabled { opacity: .45; cursor: not-allowed; }
.aj-status,
.aj-error,
.aj-result {
    display: none;
    margin-top: 18px;
    padding: 15px;
    border: 1px solid var(--vr-border);
    background: #17171e;
    text-align: left;
}
.aj-status.show,
.aj-error.show,
.aj-result.show { display: block; }
.aj-error { color: #ff9aa1; border-color: #7c3f45; }
.aj-status-line { display: flex; justify-content: space-between; gap: 12px; font-size: .9rem; }
.aj-track { height: 8px; margin-top: 12px; overflow: hidden; background: #262633; }
.aj-fill { width: 2%; height: 100%; background: var(--vr-purple); transition: width .4s ease; }
.aj-result audio { width: 100%; margin-bottom: 12px; }
.aj-result a { color: #a99fff; font-weight: 700; }
.aj-info {
    min-height: 65vh;
    padding: 5vw;
    background: #17171e;
    border-top: 1px solid var(--vr-border);
}
.aj-info-inner { max-width: 850px; margin: auto; }
.aj-info h2 { margin: 0 0 1rem; font-size: clamp(1.8rem, 4vw, 2.5rem); }
.aj-info p {
    margin: 0;
    padding: 1.2rem 2rem;
    border-left: 3px solid var(--vr-purple);
    color: var(--vr-muted);
    background: #1f1f28;
}
@media (max-width: 640px) {
    .aj-page, .aj-info { padding: 2rem 1rem; }
    .aj-panel { padding: 1rem; }
    .aj-crossfade { grid-template-columns: 1fr; }
}
</style>
@endpush

@section('vr_content')
<section class="aj-page">
    <div class="aj-shell">
        <h1>{{ __('Audio Samenvoegtoestel') }}</h1>
        <h3>{{ __('Voeg meerdere audiotracks samen tot één. Kies de bestanden, bepaal eventueel een crossfade en download het resultaat.') }}</h3>
        <div class="aj-panel">
            <form id="joinerForm" enctype="multipart/form-data">
                @csrf
                <label class="aj-drop" id="joinerDrop" for="joinerFiles">
                    <svg viewBox="0 0 24 24"><path d="M12 16V4m0 0L7 9m5-5 5 5M4 16v3a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-3"/></svg>
                    <strong id="joinerTitle">{{ __('Selecteer audiobestanden') }}</strong>
                    <small>{{ __('Kies minimaal 2 bestanden · MP3, WAV, M4A, FLAC, OGG · maximaal 100 MB per bestand') }}</small>
                    <input class="aj-file" id="joinerFiles" name="audio[]" type="file" accept=".mp3,.wav,.m4a,.aac,.flac,.ogg,.wma,.alac,.aiff,audio/*" multiple>
                </label>
                <ul class="aj-list" id="joinerList"></ul>
                <div class="aj-crossfade">
                    <label for="crossfade">{{ __('Crossfade') }}</label>
                    <input id="crossfade" name="crossfade" type="range" min="0" max="5" step=".5" value="0">
                    <output id="crossfadeValue" for="crossfade">0 sec</output>
                </div>
                <div class="aj-actions">
                    <button class="aj-btn primary" id="joinerSubmit" type="submit" disabled>{{ __('Voeg bestanden samen') }}</button>
                    <button class="aj-btn" id="joinerReset" type="button">{{ __('Opnieuw kiezen') }}</button>
                </div>
            </form>
            <div class="aj-error" id="joinerError" role="alert"></div>
            <div class="aj-status" id="joinerStatus" aria-live="polite">
                <div class="aj-status-line">
                    <span id="joinerStatusText">{{ __('Audiobestanden worden samengevoegd…') }}</span>
                    <span id="joinerPercent">0%</span>
                </div>
                <div class="aj-track"><div class="aj-fill" id="joinerFill"></div></div>
            </div>
            <div class="aj-result" id="joinerResult">
                <audio id="joinerPlayer" controls preload="none"></audio>
                <a id="joinerDownload" href="#">{{ __('Download samengevoegd bestand ↓') }}</a>
            </div>
        </div>
    </div>
</section>
<section class="aj-info" id="how-it-works">
    <div class="aj-info-inner">
        <h2>{{ __('Audiotracks samenvoegen') }}</h2>
        <p>{{ __('Kies minimaal twee audiobestanden. Mashal Studio verwerkt ze in de eigen backend, zet ze in de gekozen volgorde achter elkaar en maakt één downloadbaar MP3-bestand. Met crossfade worden de overgangen zacht en naadloos.') }}</p>
    </div>
</section>
@endsection

@push('scripts')
<script>
(() => {
    const form = document.getElementById('joinerForm');
    const input = document.getElementById('joinerFiles');
    const drop = document.getElementById('joinerDrop');
    const title = document.getElementById('joinerTitle');
    const list = document.getElementById('joinerList');
    const submit = document.getElementById('joinerSubmit');
    const reset = document.getElementById('joinerReset');
    const error = document.getElementById('joinerError');
    const status = document.getElementById('joinerStatus');
    const statusText = document.getElementById('joinerStatusText');
    const percent = document.getElementById('joinerPercent');
    const fill = document.getElementById('joinerFill');
    const result = document.getElementById('joinerResult');
    const player = document.getElementById('joinerPlayer');
    const download = document.getElementById('joinerDownload');
    const crossfade = document.getElementById('crossfade');
    const crossfadeValue = document.getElementById('crossfadeValue');
    let timer = null;

    const fail = message => {
        error.textContent = message;
        error.classList.add('show');
        status.classList.remove('show');
    };

    const clear = () => {
        if (timer) clearTimeout(timer);
        form.reset();
        title.textContent = '{{ __('Selecteer audiobestanden') }}';
        list.innerHTML = '';
        submit.disabled = true;
        error.classList.remove('show');
        status.classList.remove('show');
        result.classList.remove('show');
        player.removeAttribute('src');
        download.href = '#';
    };

    const renderFiles = () => {
        const files = [...input.files];
        title.textContent = files.length
            ? `${files.length} {{ __('bestand(en) geselecteerd') }}`
            : '{{ __('Selecteer audiobestanden') }}';
        list.innerHTML = files.map(file =>
            `<li><span>${file.name.replace(/[<>&"]/g, '')}</span><span>${(file.size / 1048576).toFixed(1)} MB</span></li>`
        ).join('');
        submit.disabled = files.length < 2 || files.length > 10 ||
            files.some(file => file.size > 100 * 1048576);
        error.classList.remove('show');
    };

    input.addEventListener('change', renderFiles);
    reset.addEventListener('click', clear);
    crossfade.addEventListener('input', () => {
        crossfadeValue.textContent = `${crossfade.value} sec`;
    });
    ['dragenter', 'dragover'].forEach(event => drop.addEventListener(event, e => {
        e.preventDefault();
        drop.classList.add('drag');
    }));
    ['dragleave', 'drop'].forEach(event => drop.addEventListener(event, e => {
        e.preventDefault();
        drop.classList.remove('drag');
    }));
    drop.addEventListener('drop', e => {
        if (e.dataTransfer.files.length) {
            input.files = e.dataTransfer.files;
            renderFiles();
        }
    });

    const poll = async token => {
        try {
            const response = await fetch(
                '{{ route('audio-joiner.status', ['token' => 'TOKEN']) }}'.replace('TOKEN', token),
                { headers: { Accept: 'application/json' }, cache: 'no-store' }
            );
            const data = await response.json();
            if (!response.ok) throw new Error(data.message || 'Status niet beschikbaar');
            if (data.status === 'ready') {
                status.classList.remove('show');
                result.classList.add('show');
                player.src = data.download_url;
                download.href = data.download_url;
                submit.disabled = false;
                submit.textContent = '{{ __('Klaar') }}';
                return;
            }
            if (data.status === 'failed') throw new Error(data.message || 'Samenvoegen mislukt');
            const value = Math.max(0, Math.min(99, Number(data.progress) || 0));
            percent.textContent = `${value}%`;
            fill.style.width = `${Math.max(2, value)}%`;
            statusText.textContent = data.stage === 'joining'
                ? '{{ __('Audiobestanden worden samengevoegd…') }}'
                : '{{ __('Verwerking voorbereiden…') }}';
            timer = setTimeout(() => poll(token), 2500);
        } catch (e) {
            fail(e.message);
            submit.disabled = false;
            submit.textContent = '{{ __('Opnieuw proberen') }}';
        }
    };

    form.addEventListener('submit', async e => {
        e.preventDefault();
        if (input.files.length < 2) {
            fail('{{ __('Selecteer minimaal twee audiobestanden.') }}');
            return;
        }
        error.classList.remove('show');
        result.classList.remove('show');
        status.classList.add('show');
        submit.disabled = true;
        submit.textContent = '{{ __('Samenvoegen…') }}';
        statusText.textContent = '{{ __('Audiobestanden uploaden…') }}';
        percent.textContent = '5%';
        fill.style.width = '5%';

        try {
            const tokenResponse = await fetch('{{ route('vocal-remover.csrf') }}', {
                method: 'GET',
                credentials: 'same-origin',
                cache: 'no-store',
                headers: { Accept: 'application/json' },
            });
            const tokenData = await tokenResponse.json();
            if (!tokenResponse.ok || !tokenData.token) {
                throw new Error('Beveiligde sessie vernieuwen mislukt. Vernieuw de pagina en probeer opnieuw.');
            }
            form.querySelector('input[name="_token"]').value = tokenData.token;

            const body = new FormData();
            [...input.files].forEach(file => body.append('audio[]', file));
            body.append('crossfade', crossfade.value);
            const response = await fetch('{{ route('audio-joiner.start') }}', {
                method: 'POST',
                body,
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': form.querySelector('input[name="_token"]').value,
                },
            });
            const data = await response.json();
            if (!response.ok) throw new Error(data.message || 'Upload mislukt');
            percent.textContent = '10%';
            fill.style.width = '10%';
            poll(data.token);
        } catch (e) {
            fail(e.message);
            submit.disabled = false;
            submit.textContent = '{{ __('Opnieuw proberen') }}';
        }
    });
})();
</script>
@endpush
