@extends('layouts.site-layout')

@section('title', 'TikTok Live Assistant | Mashal Studio')
@section('meta_description', 'Open een TikTok LIVE vanuit Mashal Studio en houd je live-sessie overzichtelijk bij.')

@push('styles')
<style>
.tla-page{min-height:88vh;padding:42px 18px 90px;background:radial-gradient(circle at 12% 0%,rgba(255,73,113,.12),transparent 34%),radial-gradient(circle at 90% 8%,rgba(120,88,255,.12),transparent 32%),#080a10;color:#f5f6fb}
.tla-wrap{max-width:1120px;margin:auto}.tla-back{display:inline-flex;color:#9da8ba;text-decoration:none;font-size:13px;margin-bottom:26px}.tla-back:hover{color:#fff}
.tla-kicker{font-size:11px;letter-spacing:.2em;text-transform:uppercase;font-weight:850;color:#ff7897}.tla-head{display:flex;justify-content:space-between;align-items:flex-end;gap:22px;margin-bottom:28px}.tla-head h1{font-size:clamp(36px,6vw,64px);line-height:1;letter-spacing:-.06em;margin:10px 0;font-weight:900}.tla-head h1 span{color:#ff668a}.tla-head p{max-width:660px;color:#9ba7ba;font-size:14px;line-height:1.8;margin:12px 0 0}
.tla-status{border:1px solid #3a3447;background:#17131e;color:#e8c1cf;border-radius:999px;padding:10px 14px;font-size:11px;font-weight:800;white-space:nowrap}
.tla-grid{display:grid;grid-template-columns:minmax(0,1.3fr) minmax(270px,.7fr);gap:18px;align-items:start}.tla-card{border:1px solid #2a3040;border-radius:22px;background:linear-gradient(145deg,#141925,#0d111a);padding:24px;box-shadow:0 20px 60px #0005}.tla-card h2{font-size:18px;margin:0 0 8px}.tla-muted{color:#9aa7ba;font-size:12px;line-height:1.75}.tla-label{display:block;color:#e8edf6;font-size:12px;font-weight:800;margin:20px 0 8px}.tla-input{width:100%;border:1px solid #394255;background:#090e17;color:#fff;border-radius:12px;padding:15px 14px;font-size:14px;outline:none}.tla-input:focus{border-color:#ff7798;box-shadow:0 0 0 3px #ff779822}.tla-actions{display:flex;gap:10px;flex-wrap:wrap;margin-top:14px}.tla-btn{display:inline-flex;align-items:center;justify-content:center;gap:9px;border:0;border-radius:12px;padding:13px 17px;font-size:12px;font-weight:850;text-decoration:none;cursor:pointer;transition:.18s}.tla-primary{background:linear-gradient(100deg,#ff456f,#d83b83);color:white;box-shadow:0 9px 24px #e63c7033}.tla-primary:hover{transform:translateY(-1px);filter:brightness(1.08)}.tla-secondary{background:#202839;color:#e4eaf5;border:1px solid #374258}
.tla-preview{margin-top:20px;border:1px solid #30394b;border-radius:16px;background:linear-gradient(135deg,#171d2a,#10131d);padding:18px;display:none}.tla-preview.show{display:block}.tla-live-tag{display:inline-flex;align-items:center;gap:7px;color:#ff8ca5;font-size:10px;font-weight:900;letter-spacing:.13em;text-transform:uppercase}.tla-dot{width:7px;height:7px;border-radius:50%;background:#ff4d78;box-shadow:0 0 12px #ff4d78}.tla-url{overflow-wrap:anywhere;color:#c5ccda;font-size:12px;margin:10px 0 0}.tla-step{display:flex;gap:12px;padding:15px 0;border-bottom:1px solid #2a3040}.tla-step:last-child{border:0;padding-bottom:0}.tla-num{flex:0 0 29px;height:29px;display:grid;place-items:center;border-radius:9px;background:#282033;color:#ff9ab0;font-size:12px;font-weight:900}.tla-step strong{display:block;font-size:12px;margin:1px 0 5px}.tla-step span{display:block;color:#98a5b8;font-size:11px;line-height:1.65}.tla-note{border:1px solid #54402e;background:#211a13;color:#e8cda8;border-radius:13px;padding:13px 14px;font-size:11px;line-height:1.7;margin-top:17px}.tla-error{display:none;color:#ff9eae;font-size:12px;margin-top:10px}.tla-error.show{display:block}
@media(max-width:760px){.tla-head{display:block}.tla-status{display:inline-flex;margin-top:14px}.tla-grid{grid-template-columns:1fr}.tla-card{padding:19px}.tla-page{padding:28px 14px 70px}}
</style>
@endpush

@section('content')
<main class="tla-page">
    <div class="tla-wrap">
        <a class="tla-back" href="{{ route('home') }}">← Terug naar Mashal Studio</a>
        <header class="tla-head">
            <div>
                <div class="tla-kicker">Mashal Studio · Live tools</div>
                <h1>TikTok Live <span>Assistant</span></h1>
                <p>Open je TikTok-LIVE vanuit één overzicht. Mashal Studio helpt je de sessie te starten en bij de juiste plek te komen; TikTok zelf blijft de plek waar je de LIVE bedient.</p>
            </div>
            <div class="tla-status">● Jij houdt de bediening in handen</div>
        </header>

        <div class="tla-grid">
            <section class="tla-card">
                <h2>Open je LIVE</h2>
                <p class="tla-muted">Plak de link van de LIVE die je wilt bekijken. Op een iPhone kan TikTok openen in de app als die is geïnstalleerd en je apparaat de link daarheen doorstuurt.</p>
                <label class="tla-label" for="tla-live-url">TikTok LIVE-URL</label>
                <input class="tla-input" id="tla-live-url" type="url" inputmode="url" autocomplete="url" placeholder="https://www.tiktok.com/@gebruikersnaam/live">
                <div class="tla-error" id="tla-error" role="alert">Vul een geldige TikTok LIVE-link in (tiktok.com).</div>
                <div class="tla-actions">
                    <button class="tla-btn tla-primary" id="tla-open" type="button">Open LIVE op TikTok ↗</button>
                    <button class="tla-btn tla-secondary" id="tla-reset" type="button">Wissen</button>
                </div>
                <div class="tla-preview" id="tla-preview" aria-live="polite">
                    <div class="tla-live-tag"><i class="tla-dot"></i> LIVE-link geopend / klaargezet</div>
                    <div class="tla-url" id="tla-url-preview"></div>
                    <div class="tla-actions"><a class="tla-btn tla-secondary" id="tla-reopen" href="#" target="_blank" rel="noopener noreferrer">LIVE opnieuw openen ↗</a></div>
                </div>
                <div class="tla-note"><strong>Technische grens:</strong> een webpagina in SmartDesk kan geen tikken uitvoeren in een andere app, zoals TikTok op je iPhone. De Start-knop opent alleen de LIVE; hij kan niet namens jou op ❤️ tikken of automatisch likes versturen. Je kunt zelf in TikTok liken en de LIVE bedienen. Deel nooit je TikTok-wachtwoord met deze pagina.</div>
            </section>

            <aside class="tla-card">
                <h2>Je LIVE starten</h2>
                <p class="tla-muted">Gebruik deze stappen om vanuit SmartDesk naar TikTok te gaan.</p>
                <div class="tla-step"><div class="tla-num">01</div><div><strong>Plak de LIVE-link</strong><span>Gebruik de volledige URL van de uitzending.</span></div></div>
                <div class="tla-step"><div class="tla-num">02</div><div><strong>Druk op Open LIVE</strong><span>TikTok opent in de app of browser, afhankelijk van je iPhone-instellingen.</span></div></div>
                <div class="tla-step"><div class="tla-num">03</div><div><strong>Bedien TikTok zelf</strong><span>Tik in TikTok op ❤️ om een like te geven. SmartDesk kan die tik niet overnemen.</span></div></div>
                <div class="tla-step"><div class="tla-num">04</div><div><strong>Blijf in controle</strong><span>Je kunt de LIVE sluiten of vanuit SmartDesk een andere link openen.</span></div></div>
            </aside>
        </div>
    </div>
</main>
<script>
(() => {
    const input = document.getElementById('tla-live-url');
    const openButton = document.getElementById('tla-open');
    const resetButton = document.getElementById('tla-reset');
    const error = document.getElementById('tla-error');
    const preview = document.getElementById('tla-preview');
    const previewUrl = document.getElementById('tla-url-preview');
    const reopen = document.getElementById('tla-reopen');

    const getTikTokUrl = () => {
        try {
            const url = new URL(input.value.trim());
            const host = url.hostname.toLowerCase().replace(/^www\\./, '');
            if (url.protocol !== 'https:' || !(host === 'tiktok.com' || host.endsWith('.tiktok.com'))) {
                return null;
            }
            return url;
        } catch {
            return null;
        }
    };

    const showPreview = (url) => {
        previewUrl.textContent = url.href;
        reopen.href = url.href;
        preview.classList.add('show');
        error.classList.remove('show');
    };

    openButton.addEventListener('click', () => {
        const url = getTikTokUrl();
        if (!url) {
            error.classList.add('show');
            preview.classList.remove('show');
            input.focus();
            return;
        }
        showPreview(url);
        window.open(url.href, '_blank', 'noopener,noreferrer');
    });

    resetButton.addEventListener('click', () => {
        input.value = '';
        preview.classList.remove('show');
        error.classList.remove('show');
        input.focus();
    });

    input.addEventListener('input', () => error.classList.remove('show'));
    input.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') openButton.click();
    });
})();
</script>
@endsection
