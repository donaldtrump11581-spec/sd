@extends('layouts.site-layout')

@push('styles')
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

    .vr-app {
        display: grid;
        grid-template-columns: var(--vr-nav-width) minmax(0, 1fr);
        width: 100%;
        min-height: calc(100vh - var(--studio-header-height));
        background: var(--vr-bg);
    }

    .vr-sidebar {
        position: sticky;
        top: var(--studio-header-height);
        height: calc(100vh - var(--studio-header-height));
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
        background: var(--vr-bg);
    }

    .vr-top-menu {
        position: sticky;
        z-index: 10;
        top: var(--studio-header-height);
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

    .vr-top-menu a:hover {
        color: var(--vr-text);
    }

    @media (max-width: 639px) {
        .vr-app {
            grid-template-columns: 1fr;
        }

        .vr-sidebar {
            display: none;
        }

        .vr-top-menu {
            gap: .5rem;
            height: 4.5rem;
        }

        .vr-top-menu a {
            padding: .7rem .5rem;
            font-size: .72rem;
        }
    }

    @media (prefers-reduced-motion: reduce) {
        .vr-app *,
        .vr-app *::before,
        .vr-app *::after {
            scroll-behavior: auto !important;
            transition: none !important;
        }
    }
</style>
@endpush

@section('content')
<div class="vr-app">
    <nav class="vr-sidebar" aria-label="{{ __('Audio tools') }}">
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
    <div class="vr-main">
        <nav class="vr-top-menu" aria-label="{{ __('Pagina-menu') }}">
            <a href="#how-it-works">{{ __('Hoe werkt het?') }}</a>
            <a href="https://www.patreon.com/vocalremover" target="_blank" rel="noopener">{{ __('Doneer') }}</a>
        </nav>
        @yield('vr_content')
    </div>
</div>
@endsection
