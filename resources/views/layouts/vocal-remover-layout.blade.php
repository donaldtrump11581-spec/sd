<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#17171e">
    <title>@yield('title', 'Vocal Remover')</title>
    <meta name="description" content="@yield('meta_description', 'Audio tools van Mashal Studio.')">
    <style>
        :root {
            --vr-bg: #17171e;
            --vr-nav: #1c1c26;
            --vr-panel: #1f1f28;
            --vr-border: #262633;
            --vr-text: #eee;
            --vr-muted: #d8d8e2;
            --vr-purple: #665dc3;
            --vr-purple-rgb: 102 93 195;
            --vr-nav-width: 5rem;
        }

        * { box-sizing: border-box; }
        html { background: var(--vr-bg); }
        body {
            margin: 0;
            min-width: 320px;
            color: var(--vr-text);
            background: var(--vr-bg);
            font-family: Arial, Helvetica, sans-serif;
            line-height: 1.5;
        }
        button, input, select, textarea { font: inherit; }
        a { color: inherit; text-decoration: none; }
        svg { display: block; }

        .vr-app {
            display: grid;
            grid-template-columns: var(--vr-nav-width) minmax(0, 1fr);
            width: 100%;
            height: 100vh;
            overflow: hidden;
        }

        .vr-sidebar {
            position: relative;
            z-index: 20;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            overflow-y: auto;
            background: var(--vr-nav);
            border-right: 1px solid var(--vr-border);
        }

        .vr-tools,
        .vr-help {
            display: grid;
        }

        .vr-tool-link,
        .vr-help-link {
            display: flex;
            min-height: 78px;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 5px;
            padding: 10px 6px;
            color: #8b8995;
            font-size: 10px;
            text-align: center;
            transition: color .2s, background .2s;
        }

        .vr-tool-link svg,
        .vr-help-link svg {
            width: 28px;
            height: 28px;
            fill: currentColor;
        }

        .vr-tool-link:hover,
        .vr-help-link:hover,
        .vr-tool-link.is-active {
            color: var(--vr-text);
            background: rgba(255, 255, 255, .025);
        }

        .vr-tool-link.is-active {
            box-shadow: inset 3px 0 0 var(--vr-purple);
        }

        .vr-main {
            min-width: 0;
            overflow-y: auto;
            scrollbar-width: none;
        }

        .vr-main::-webkit-scrollbar { display: none; }

        .vr-top-menu {
            position: sticky;
            z-index: 10;
            top: 0;
            height: 5rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 2rem;
            background: var(--vr-bg);
            border-bottom: 1px solid transparent;
        }

        .vr-top-menu a {
            padding: .8rem 1rem;
            color: var(--vr-muted);
            font-size: .85rem;
            font-weight: 700;
            text-transform: uppercase;
        }

        .vr-top-menu a:hover { color: var(--vr-text); }

        .vr-mobile-toggle {
            position: fixed;
            z-index: 30;
            top: 0;
            left: 0;
            width: 5rem;
            height: 5rem;
            display: none;
            align-items: center;
            justify-content: center;
            border: 0;
            color: var(--vr-text);
            background: var(--vr-bg);
            cursor: pointer;
        }

        .vr-mobile-toggle svg {
            width: 26px;
            height: 26px;
            fill: none;
            stroke: currentColor;
            stroke-width: 2;
        }

        .vr-backdrop {
            position: fixed;
            z-index: 15;
            inset: 0;
            display: none;
            background: rgba(0, 0, 0, .55);
        }

        @media (max-width: 639px) {
            .vr-app { grid-template-columns: 1fr; }
            .vr-sidebar {
                position: fixed;
                top: 0;
                bottom: 0;
                left: -100%;
                width: min(82vw, 320px);
                transition: left .2s ease;
            }
            .vr-sidebar.is-open { left: 0; }
            .vr-backdrop.is-open { display: block; }
            .vr-mobile-toggle { display: flex; }
            .vr-top-menu { padding-left: 5rem; }
        }

        @media (prefers-reduced-motion: reduce) {
            * { scroll-behavior: auto !important; transition: none !important; }
        }
    </style>
    @stack('styles')
</head>
<body>
    <button class="vr-mobile-toggle" id="vrMenuToggle" type="button" aria-label="{{ __('Menu openen') }}">
        <svg viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
    </button>
    <div class="vr-backdrop" id="vrBackdrop"></div>
    <div class="vr-app">
        <nav class="vr-sidebar" id="vrSidebar" aria-label="{{ __('Audio tools') }}">
            <div class="vr-tools">
                <a class="vr-tool-link {{ request()->routeIs('vocal-remover.*') ? 'is-active' : '' }}" href="{{ route('vocal-remover.index') }}">
                    <svg viewBox="0 0 24 24"><path d="M12 14a3 3 0 0 0 3-3V5a3 3 0 1 0-6 0v6a3 3 0 0 0 3 3Zm7-3a7 7 0 0 1-14 0H3a9 9 0 0 0 8 8.94V22H8v2h8v-2h-3v-2.06A9 9 0 0 0 21 11h-2Z"/></svg>
                    <span>Vocal Remover</span>
                </a>
                <a class="vr-tool-link" href="https://vocalremover.org/nl/splitter-ai">
                    <svg viewBox="0 0 24 24"><path d="M4 4h16v2H4V4Zm0 7h16v2H4v-2Zm0 7h16v2H4v-2Z"/></svg>
                    <span>{{ __('Scheider') }}</span>
                </a>
                <a class="vr-tool-link" href="https://vocalremover.org/nl/pitch">
                    <svg viewBox="0 0 24 24"><path d="M12 3a9 9 0 1 0 9 9h-2a7 7 0 1 1-7-7V3Zm1 4v5h5a6 6 0 0 0-5-5Z"/></svg>
                    <span>{{ __('Pitcher') }}</span>
                </a>
                <a class="vr-tool-link" href="https://vocalremover.org/nl/key-bpm-finder">
                    <svg viewBox="0 0 24 24"><path d="M12 2a10 10 0 1 0 10 10A10 10 0 0 0 12 2Zm1 5v5.18A3 3 0 1 1 11 10V7h2Z"/></svg>
                    <span>{{ __('Sleutel BPM') }}</span>
                </a>
                <a class="vr-tool-link" href="https://vocalremover.org/nl/cutter">
                    <svg viewBox="0 0 24 24"><path d="M8.7 7.3 12 10.6l3.3-3.3 1.4 1.4L13.4 12l3.3 3.3-1.4 1.4L12 13.4l-3.3 3.3-1.4-1.4 3.3-3.3-3.3-3.3 1.4-1.4Z"/></svg>
                    <span>{{ __('Cutter') }}</span>
                </a>
                <a class="vr-tool-link {{ request()->routeIs('audio-joiner.*') ? 'is-active' : '' }}" href="{{ route('audio-joiner.index') }}">
                    <svg viewBox="0 0 24 24"><path d="M9.5 7.5 7.4 5.4A5 5 0 0 0 .3 12.5l4.2 4.2a5 5 0 0 0 7.1 0l1.4-1.4-1.4-1.4-1.4 1.4a3 3 0 0 1-4.3 0L1.7 11a3 3 0 0 1 4.3-4.2l2.1 2.1 1.4-1.4Zm5-2.1-1.4 1.4 1.4 1.4 1.4-1.4a3 3 0 0 1 4.3 4.2l-4.2 4.2a3 3 0 0 1-4.3 0l-1.4-1.4-1.4 1.4 1.4 1.4a5 5 0 0 0 7.1 0l4.2-4.2a5 5 0 0 0-7.1-7.1Z"/></svg>
                    <span>{{ __('Samenvoegen') }}</span>
                </a>
                <a class="vr-tool-link" href="https://vocalremover.org/nl/voice-recorder">
                    <svg viewBox="0 0 24 24"><path d="M12 14a3 3 0 0 0 3-3V5a3 3 0 1 0-6 0v6a3 3 0 0 0 3 3Zm-7-3H3a9 9 0 0 0 18 0h-2a7 7 0 0 1-14 0Z"/></svg>
                    <span>{{ __('Recorder') }}</span>
                </a>
                <a class="vr-tool-link" href="https://vocalremover.org/nl/karaoke">
                    <svg viewBox="0 0 24 24"><path d="M12 2a10 10 0 1 0 10 10A10 10 0 0 0 12 2Zm0 5a5 5 0 1 1-5 5 5 5 0 0 1 5-5Zm0 2a3 3 0 1 0 3 3 3 3 0 0 0-3-3Z"/></svg>
                    <span>Karaoke</span>
                </a>
            </div>
            <div class="vr-help">
                <a class="vr-help-link" href="https://vocalremover.org/nl/support">
                    <svg viewBox="0 0 24 24"><path d="M12 2a10 10 0 1 0 10 10A10 10 0 0 0 12 2Zm1 17h-2v-2h2v2Zm2.07-7.25-.9.92A3.5 3.5 0 0 0 13 15h-2v-.5a4 4 0 0 1 1.17-2.83l1.24-1.26A2 2 0 1 0 10 8H8a4 4 0 1 1 7.07 3.75Z"/></svg>
                    <span>{{ __('Help') }}</span>
                </a>
            </div>
        </nav>
        <main class="vr-main">
            <nav class="vr-top-menu" aria-label="{{ __('Pagina-menu') }}">
                <a href="#how-it-works">{{ __('Hoe werkt het?') }}</a>
                <a href="https://www.patreon.com/vocalremover" target="_blank" rel="noopener">{{ __('Doneer') }}</a>
            </nav>
            @yield('content')
        </main>
    </div>
    <script>
        (() => {
            const toggle = document.getElementById('vrMenuToggle');
            const sidebar = document.getElementById('vrSidebar');
            const backdrop = document.getElementById('vrBackdrop');
            if (!toggle || !sidebar || !backdrop) return;
            const close = () => {
                sidebar.classList.remove('is-open');
                backdrop.classList.remove('is-open');
            };
            toggle.addEventListener('click', () => {
                sidebar.classList.toggle('is-open');
                backdrop.classList.toggle('is-open');
            });
            backdrop.addEventListener('click', close);
            sidebar.querySelectorAll('a').forEach(link => link.addEventListener('click', close));
        })();
    </script>
    @stack('scripts')
</body>
</html>
