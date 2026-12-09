@extends('layouts.app')

@section('title', 'CrediFlow — Infraestructura de Microcréditos en Tiempo Real')

@push('styles')
<link href="https://fonts.googleapis.com/css2?family=Noto+Sans+JP:wght@500;700&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">
<style>
    :root {
        --accent: #10b981;
        --accent-rgb: 16, 185, 129;
        --accent-soft: #34d399;
        --accent-alt: #38bdf8;
        --ease-out-expo: cubic-bezier(0.16, 1, 0.3, 1);
    }

    .font-display {
        font-family: 'Space Grotesk', 'Inter', ui-sans-serif, system-ui, sans-serif;
    }

    .font-jp {
        font-family: 'Noto Sans JP', 'JetBrains Mono', sans-serif;
    }

    /* Cinematic subtle film grain overlay */
    .noise-overlay {
        background-image: url("data:image/svg+xml,%3Csvg viewBox='0 0 200 200' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.8' numOctaves='3' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)' opacity='0.035'/%3E%3C/svg%3E");
    }

    /* Top scroll progress laser */
    #scroll-progress {
        position: fixed;
        top: 0;
        left: 0;
        height: 2px;
        width: 0%;
        z-index: 60;
        background: linear-gradient(90deg, var(--accent), var(--accent-alt), #c084fc);
        box-shadow: 0 0 14px rgba(var(--accent-rgb), 0.9);
        transition: width 80ms linear;
    }

    /* Hero perspective cyber-grid */
    .hero-perspective-grid {
        background-image:
            linear-gradient(to right, rgba(var(--accent-rgb), 0.13) 1px, transparent 1px),
            linear-gradient(to bottom, rgba(var(--accent-rgb), 0.13) 1px, transparent 1px);
        background-size: 46px 46px;
        transform: perspective(650px) rotateX(62deg) translateY(-10%);
        transform-origin: center top;
        mask-image: linear-gradient(to bottom, rgba(0, 0, 0, 0) 0%, rgba(0, 0, 0, 0.6) 35%, rgba(0, 0, 0, 0) 92%);
        -webkit-mask-image: linear-gradient(to bottom, rgba(0, 0, 0, 0) 0%, rgba(0, 0, 0, 0.6) 35%, rgba(0, 0, 0, 0) 92%);
        animation: gridScroll 14s linear infinite;
    }

    @keyframes gridScroll {
        0% { background-position: 0 0; }
        100% { background-position: 0 46px; }
    }

    /* Animated holographic gradient text */
    .anime-gradient-text {
        background: linear-gradient(110deg, var(--accent) 0%, var(--accent-soft) 28%, var(--accent-alt) 54%, #c084fc 78%, var(--accent) 100%);
        background-size: 240% auto;
        -webkit-background-clip: text;
        background-clip: text;
        color: transparent;
        animation: gradientFlow 6.5s linear infinite;
    }

    @keyframes gradientFlow {
        0% { background-position: 0% center; }
        100% { background-position: 240% center; }
    }

    /* Dynamic aurora orbs */
    .aurora-orb {
        transition: background-color 600ms var(--ease-out-expo);
        animation: orbFloat 10s ease-in-out infinite alternate;
    }

    .aurora-orb-alt {
        animation: orbFloatAlt 13s ease-in-out infinite alternate;
    }

    @keyframes orbFloat {
        0% { transform: translate(-50%, 0) scale(1); }
        100% { transform: translate(-45%, 22px) scale(1.1); }
    }

    @keyframes orbFloatAlt {
        0% { transform: translate(0, 0) scale(1); }
        100% { transform: translate(-28px, -22px) scale(1.12); }
    }

    /* Staggered hero entrance */
    .hero-enter {
        opacity: 0;
        transform: translateY(24px);
        animation: heroFadeUp 0.85s var(--ease-out-expo) forwards;
    }

    .hero-delay-1 { animation-delay: 70ms; }
    .hero-delay-2 { animation-delay: 150ms; }
    .hero-delay-3 { animation-delay: 240ms; }
    .hero-delay-4 { animation-delay: 330ms; }
    .hero-delay-5 { animation-delay: 420ms; }

    @keyframes heroFadeUp {
        to { opacity: 1; transform: translateY(0); }
    }

    /* Scroll reveal */
    .reveal-up {
        opacity: 0;
        transform: translateY(30px) scale(0.985);
        transition: opacity 0.78s var(--ease-out-expo), transform 0.78s var(--ease-out-expo);
    }

    .reveal-up.is-visible {
        opacity: 1;
        transform: translateY(0) scale(1);
    }

    /* Spotlight & 3D tilt Ryoku surface */
    .ryoku-surface {
        position: relative;
        background: linear-gradient(180deg, rgba(20, 21, 27, 0.88) 0%, rgba(10, 11, 15, 0.96) 100%);
        border: 1px solid rgba(63, 63, 70, 0.55);
        box-shadow: inset 0 1px 0 0 rgba(255, 255, 255, 0.06), 0 20px 48px -20px rgba(0, 0, 0, 0.8);
        transition: border-color 300ms ease, transform 300ms var(--ease-out-expo), box-shadow 300ms ease;
        overflow: hidden;
    }

    .ryoku-surface::before {
        content: "";
        position: absolute;
        inset: 0;
        pointer-events: none;
        opacity: 0;
        transition: opacity 320ms ease;
        background: radial-gradient(
            420px circle at var(--mx, 50%) var(--my, 50%),
            rgba(var(--accent-rgb), 0.16),
            transparent 65%
        );
    }

    .ryoku-surface:hover::before { opacity: 1; }

    .ryoku-surface:hover {
        border-color: rgba(var(--accent-rgb), 0.5);
        box-shadow: inset 0 1px 0 0 rgba(255, 255, 255, 0.1), 0 26px 56px -18px rgba(var(--accent-rgb), 0.24);
    }

    /* Animated rotating border beam for featured pricing card */
    .featured-beam-wrap {
        position: relative;
        padding: 1.5px;
        border-radius: 1.05rem;
        overflow: hidden;
    }

    .featured-beam-wrap::before {
        content: "";
        position: absolute;
        inset: -50%;
        background: conic-gradient(from 0deg, transparent 0deg, transparent 220deg, var(--accent) 290deg, var(--accent-alt) 330deg, transparent 360deg);
        animation: spinBeam 4.5s linear infinite;
    }

    @keyframes spinBeam {
        to { transform: rotate(360deg); }
    }

    /* Shimmer sweep CTA */
    .btn-cyber {
        position: relative;
        overflow: hidden;
        background: var(--accent);
        transition: transform 220ms var(--ease-out-expo), box-shadow 260ms ease, background-color 400ms ease;
        box-shadow: 0 0 26px -4px rgba(var(--accent-rgb), 0.6);
    }

    .btn-cyber::after {
        content: "";
        position: absolute;
        top: 0;
        left: -120%;
        width: 70%;
        height: 100%;
        background: linear-gradient(100deg, transparent, rgba(255, 255, 255, 0.45), transparent);
        transform: skewX(-22deg);
        transition: left 600ms var(--ease-out-expo);
    }

    .btn-cyber:hover::after { left: 150%; }

    .btn-cyber:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 34px -4px rgba(var(--accent-rgb), 0.78);
    }

    /* Anime HUD corner brackets */
    .hud-bracket {
        position: absolute;
        width: 14px;
        height: 14px;
        pointer-events: none;
        border-color: rgba(var(--accent-rgb), 0.5);
        transition: border-color 400ms ease;
    }

    /* Infinite marquee */
    .marquee-track {
        display: flex;
        width: max-content;
        animation: marqueeScroll 30s linear infinite;
    }

    .marquee-track:hover { animation-play-state: paused; }

    @keyframes marqueeScroll {
        0% { transform: translateX(0); }
        100% { transform: translateX(-50%); }
    }

    /* Animated SVG pipeline signal */
    .wf-flow-line {
        stroke-dasharray: 6 6;
        animation: dashFlow 1.3s linear infinite;
    }

    @keyframes dashFlow {
        to { stroke-dashoffset: -24; }
    }

    .wf-panel-swap {
        animation: panelSwap 340ms var(--ease-out-expo);
    }

    @keyframes panelSwap {
        0% { opacity: 0; transform: translateY(8px); }
        100% { opacity: 1; transform: translateY(0); }
    }

    /* Live feed item entrance */
    .feed-item-enter {
        animation: feedSlideIn 480ms var(--ease-out-expo);
    }

    @keyframes feedSlideIn {
        0% { opacity: 0; transform: translateY(-10px) scale(0.98); }
        100% { opacity: 1; transform: translateY(0) scale(1); }
    }

    /* Pulse ring */
    .live-ping { position: relative; }
    .live-ping::after {
        content: "";
        position: absolute;
        inset: -3px;
        border-radius: 9999px;
        border: 1.5px solid currentColor;
        opacity: 0;
        animation: pingSoft 2s cubic-bezier(0, 0, 0.2, 1) infinite;
    }

    @keyframes pingSoft {
        0% { transform: scale(0.8); opacity: 0.75; }
        100% { transform: scale(2.1); opacity: 0; }
    }

    /* Cyber range sliders */
    .cyber-range {
        -webkit-appearance: none;
        appearance: none;
        background: rgba(39, 39, 42, 0.9);
        height: 6px;
        border-radius: 9999px;
        outline: none;
    }

    .cyber-range::-webkit-slider-thumb {
        -webkit-appearance: none;
        appearance: none;
        width: 18px;
        height: 18px;
        border-radius: 6px;
        background: var(--accent);
        border: 2px solid #09090b;
        box-shadow: 0 0 12px rgba(var(--accent-rgb), 0.8);
        cursor: pointer;
        transition: transform 150ms ease, background-color 300ms ease;
    }

    .cyber-range::-webkit-slider-thumb:hover { transform: scale(1.18); }

    #sim-gauge-arc {
        transition: stroke-dashoffset 450ms var(--ease-out-expo), stroke 350ms ease;
    }

    /* Scanline subtle overlay */
    .scanlines {
        background: repeating-linear-gradient(
            to bottom,
            rgba(255, 255, 255, 0.014) 0px,
            rgba(255, 255, 255, 0.014) 1px,
            transparent 1px,
            transparent 3px
        );
    }

    .hud-nav-dot.active {
        background-color: var(--accent);
        box-shadow: 0 0 12px rgba(var(--accent-rgb), 0.9);
        transform: scale(1.35);
    }

    /* Theme switcher pill active ring */
    .theme-chip[aria-pressed="true"] {
        border-color: rgba(var(--accent-rgb), 0.75);
        background: rgba(var(--accent-rgb), 0.14);
        color: #f4f4f5;
    }

    /* Smooth ambient cursor aura */
    #cursor-aura {
        position: fixed;
        top: 0;
        left: 0;
        width: 340px;
        height: 340px;
        border-radius: 9999px;
        pointer-events: none;
        z-index: 10;
        opacity: 0;
        background: radial-gradient(circle, rgba(var(--accent-rgb), 0.11) 0%, transparent 70%);
        transform: translate3d(-50%, -50%, 0);
        transition: opacity 400ms ease;
    }

    /* Floating anime HUD chips */
    .float-chip {
        animation: floatChip 5.5s ease-in-out infinite alternate;
    }
    .float-chip-delay {
        animation: floatChip 6.8s ease-in-out 1.2s infinite alternate-reverse;
    }
    @keyframes floatChip {
        0% { transform: translateY(0px); }
        100% { transform: translateY(-9px); }
    }

    /* Scanning laser sweep inside telemetry card */
    .scan-beam {
        position: absolute;
        left: 0;
        right: 0;
        height: 2px;
        background: linear-gradient(90deg, transparent, rgba(var(--accent-rgb), 0.7), transparent);
        box-shadow: 0 0 12px rgba(var(--accent-rgb), 0.8);
        animation: scanSweep 5.5s ease-in-out infinite;
        pointer-events: none;
        z-index: 20;
    }
    @keyframes scanSweep {
        0% { top: 0%; opacity: 0; }
        10% { opacity: 0.9; }
        90% { opacity: 0.9; }
        100% { top: 100%; opacity: 0; }
    }

    /* Mini live equalizer bars */
    .eq-bar {
        width: 2.5px;
        border-radius: 9999px;
        background: var(--accent);
        animation: eqBounce 1.1s ease-in-out infinite alternate;
    }
    .eq-bar:nth-child(2) { animation-delay: 0.18s; }
    .eq-bar:nth-child(3) { animation-delay: 0.36s; }
    .eq-bar:nth-child(4) { animation-delay: 0.12s; }
    @keyframes eqBounce {
        0% { height: 4px; opacity: 0.5; }
        100% { height: 14px; opacity: 1; }
    }

    /* Laser 1px section divider */
    .laser-divider {
        height: 1px;
        background: linear-gradient(90deg, transparent 0%, rgba(var(--accent-rgb), 0.45) 50%, transparent 100%);
    }

    /* FAQ smooth accordion */
    .faq-body {
        display: grid;
        grid-template-rows: 0fr;
        transition: grid-template-rows 300ms var(--ease-out-expo);
    }
    .faq-item[data-open="true"] .faq-body {
        grid-template-rows: 1fr;
    }
    .faq-item[data-open="true"] .faq-plus {
        transform: rotate(45deg);
        color: var(--accent);
    }
</style>
@endpush

@section('full_bleed')
    {{-- Top Scroll Progress Laser --}}
    <div id="scroll-progress" aria-hidden="true"></div>

    {{-- Ambient Cursor Aura --}}
    <div id="cursor-aura" class="hidden md:block" aria-hidden="true"></div>

    {{-- Back to Top Floating Cyber Button --}}
    <button type="button"
            id="back-to-top"
            onclick="window.scrollTo({ top: 0, behavior: 'smooth' })"
            aria-label="Volver arriba"
            class="opacity-0 pointer-events-none fixed bottom-6 right-5 z-40 h-11 w-11 rounded-xl bg-zinc-900/90 hover:bg-zinc-800 border border-zinc-700 text-zinc-200 flex items-center justify-center shadow-2xl backdrop-blur-md transition-all duration-300 cursor-pointer"
            style="box-shadow: 0 0 20px -6px rgba(var(--accent-rgb), 0.5);">
        ↑
    </button>

    {{-- Floating Right-Edge Anime/Ryoku HUD Section Rail (Desktop) --}}
    <aside aria-label="Indicador de secciones"
           class="hidden xl:flex fixed right-5 top-1/2 -translate-y-1/2 z-30 flex-col items-center gap-2.5 px-2 py-3 rounded-2xl bg-zinc-950/75 border border-zinc-800/80 backdrop-blur-md">
        @php
            $hudLinks = [
                ['id' => 'inicio', 'code' => '00', 'label' => 'Inicio'],
                ['id' => 'caracteristicas', 'code' => '01', 'label' => 'Plataforma'],
                ['id' => 'experiencia', 'code' => '02', 'label' => 'Experiencia'],
                ['id' => 'workflow', 'code' => '03', 'label' => 'Workflow'],
                ['id' => 'simulador', 'code' => '04', 'label' => 'Simulador'],
                ['id' => 'impacto', 'code' => '05', 'label' => 'Impacto'],
                ['id' => 'planes', 'code' => '06', 'label' => 'Planes'],
                ['id' => 'faq', 'code' => '07', 'label' => 'FAQ'],
            ];
        @endphp
        @foreach($hudLinks as $hIdx => $hLink)
            <a href="#{{ $hLink['id'] }}"
               data-hud-target="{{ $hLink['id'] }}"
               title="{{ $hLink['code'] }} · {{ $hLink['label'] }}"
               class="group flex flex-col items-center gap-1 py-0.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-400 rounded">
                <span class="hud-nav-dot h-2 w-2 rounded-full bg-zinc-600 transition-all duration-300 group-hover:bg-zinc-300 {{ $hIdx === 0 ? 'active' : '' }}"></span>
                <span class="text-[9px] font-mono text-zinc-500 group-hover:text-zinc-200 transition-colors">{{ $hLink['code'] }}</span>
            </a>
        @endforeach
    </aside>

    {{-- =====================================================================
         HERO SECTION — Ryoku Industrial-Dark × Anime Kinetic SaaS
    ===================================================================== --}}
    <section id="inicio" aria-labelledby="hero-heading" class="relative overflow-hidden bg-[#050609] noise-overlay text-zinc-100 pt-10 pb-20 sm:pt-16 sm:pb-28">
        {{-- Interactive Particle / Sakura-Tech Canvas --}}
        <canvas id="ryoku-canvas" class="absolute inset-0 w-full h-full pointer-events-none opacity-85" aria-hidden="true"></canvas>

        {{-- Perspective Animated Grid Floor --}}
        <div class="absolute inset-x-0 top-10 h-[560px] hero-perspective-grid pointer-events-none" aria-hidden="true"></div>

        {{-- Dynamic Accent Aurora Orbs --}}
        <div class="aurora-orb absolute -top-32 left-1/2 h-[420px] w-[760px] rounded-full blur-[155px] pointer-events-none opacity-25"
             style="background-color: var(--accent);" aria-hidden="true"></div>
        <div class="aurora-orb-alt absolute bottom-0 right-0 h-80 w-80 rounded-full bg-indigo-500/20 blur-[135px] pointer-events-none" aria-hidden="true"></div>

        {{-- Vertical Japanese Watermark --}}
        <div class="hidden 2xl:block absolute left-6 top-1/2 -translate-y-1/2 pointer-events-none select-none opacity-[0.07] font-jp text-xs tracking-[0.45em] text-zinc-100"
             style="writing-mode: vertical-rl;" aria-hidden="true">
            クレジットフロー // 次世代マイクロクレジット基盤
        </div>

        <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-center">
                {{-- Left Column --}}
                <div class="lg:col-span-7">
                    {{-- Status Badge + Ryoku Theme Switcher --}}
                    <div class="hero-enter hero-delay-1 flex flex-wrap items-center gap-2.5 mb-6">
                        <div class="inline-flex items-center gap-2.5 px-3.5 py-1.5 rounded-full text-xs font-mono bg-zinc-900/90 border border-zinc-800 text-zinc-200 backdrop-blur-md">
                            <span class="live-ping h-2 w-2 rounded-full" style="background-color: var(--accent); color: var(--accent);" aria-hidden="true"></span>
                            <span id="scramble-badge" data-final="CREDIFLOW ENGINE · CLOUD SAAS">CREDIFLOW ENGINE · CLOUD SAAS</span>
                            <span class="hidden sm:inline font-jp text-[10px]" style="color: var(--accent);">稼働中</span>
                        </div>

                        {{-- Ryoku Live Palette Switcher --}}
                        <div class="inline-flex items-center gap-1 p-1 rounded-full bg-zinc-950/90 border border-zinc-800/90 backdrop-blur-md" role="group" aria-label="Cambiar tema de acento">
                            <button type="button" onclick="setRyokuTheme('jade', this)" aria-pressed="true"
                                    class="theme-chip inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-mono text-zinc-400 border border-transparent hover:text-zinc-100 transition cursor-pointer">
                                <span class="h-2 w-2 rounded-full bg-emerald-400"></span>Jade
                            </button>
                            <button type="button" onclick="setRyokuTheme('sakura', this)" aria-pressed="false"
                                    class="theme-chip inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-mono text-zinc-400 border border-transparent hover:text-zinc-100 transition cursor-pointer">
                                <span class="h-2 w-2 rounded-full bg-rose-400"></span>Sakura
                            </button>
                            <button type="button" onclick="setRyokuTheme('cyber', this)" aria-pressed="false"
                                    class="theme-chip inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-mono text-zinc-400 border border-transparent hover:text-zinc-100 transition cursor-pointer">
                                <span class="h-2 w-2 rounded-full bg-sky-400"></span>Cyber
                            </button>
                            <button type="button" onclick="setRyokuTheme('shogun', this)" aria-pressed="false"
                                    class="theme-chip inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-mono text-zinc-400 border border-transparent hover:text-zinc-100 transition cursor-pointer">
                                <span class="h-2 w-2 rounded-full bg-purple-400"></span>Shogun
                            </button>
                        </div>
                    </div>

                    <h1 id="hero-heading" class="hero-enter hero-delay-2 font-display text-4xl sm:text-5xl lg:text-[3.85rem] font-bold tracking-tight leading-[1.03] text-zinc-50">
                        Microcréditos digitales con
                        <span class="anime-gradient-text block sm:inline">precisión quirúrgica.</span>
                    </h1>

                    <p class="hero-enter hero-delay-3 mt-5 text-base sm:text-lg text-zinc-300 leading-relaxed max-w-2xl">
                        La plataforma SaaS todo-en-uno para financieras, cooperativas y fintechs modernas.
                        Evalúa riesgo en milisegundos, automatiza tu revisión documental y ejecuta desembolsos atómicos con aislamiento total por organización.
                    </p>

                    <div class="hero-enter hero-delay-4 mt-8 flex flex-wrap items-center gap-3">
                        @auth
                            @if(auth()->user()->isClient())
                                <a href="{{ route('client.dashboard') }}"
                                   class="btn-cyber inline-flex items-center justify-center gap-2 min-h-[50px] px-7 rounded-xl text-sm font-bold text-zinc-950 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-300 focus-visible:ring-offset-2 focus-visible:ring-offset-zinc-950">
                                    <span>Ir a Mi Cuenta</span>
                                    <span aria-hidden="true">→</span>
                                </a>
                            @elseif(auth()->user()->tenant)
                                <a href="{{ route('tenant.dashboard', auth()->user()->tenant) }}"
                                   class="btn-cyber inline-flex items-center justify-center gap-2 min-h-[50px] px-7 rounded-xl text-sm font-bold text-zinc-950 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-300 focus-visible:ring-offset-2 focus-visible:ring-offset-zinc-950">
                                    <span>Ir a mi Workspace</span>
                                    <span aria-hidden="true">→</span>
                                </a>
                            @endif
                        @else
                            <a href="{{ route('register') }}"
                               class="btn-cyber inline-flex items-center justify-center gap-2 min-h-[50px] px-7 rounded-xl text-sm font-bold text-zinc-950 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-300 focus-visible:ring-offset-2 focus-visible:ring-offset-zinc-950">
                                <span>Comenzar Gratis</span>
                                <span aria-hidden="true">→</span>
                            </a>
                            <a href="{{ route('login') }}"
                               class="inline-flex items-center justify-center gap-2 min-h-[50px] px-6 rounded-xl text-sm font-semibold bg-zinc-900/90 hover:bg-zinc-800 text-zinc-100 border border-zinc-700/80 transition hover:-translate-y-0.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-400 focus-visible:ring-offset-2 focus-visible:ring-offset-zinc-950">
                                <span>Iniciar Sesión</span>
                            </a>
                        @endauth
                        <a href="{{ route('public.apply') }}"
                           class="inline-flex items-center justify-center gap-2 min-h-[50px] px-5 rounded-xl text-sm font-semibold bg-zinc-900/90 hover:bg-zinc-800 text-emerald-300 border border-emerald-500/35 transition hover:-translate-y-0.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-400 focus-visible:ring-offset-2 focus-visible:ring-offset-zinc-950">
                            <span>Solicitar Microcrédito</span>
                        </a>
                        <a href="{{ route('public.track') }}"
                           class="inline-flex items-center justify-center gap-2 min-h-[50px] px-4 rounded-xl text-sm font-semibold bg-zinc-950/80 hover:bg-zinc-900 text-zinc-200 border border-zinc-800 transition hover:border-zinc-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-400 focus-visible:ring-offset-2 focus-visible:ring-offset-zinc-950">
                            <span>Consultar Estado</span>
                        </a>
                        <button type="button"
                                onclick="openCommandPalette()"
                                class="hidden sm:inline-flex items-center gap-2 min-h-[50px] px-4 rounded-xl text-xs font-mono bg-zinc-950/80 hover:bg-zinc-900 text-zinc-300 border border-zinc-800 transition hover:border-zinc-700 cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-400">
                            <kbd class="px-1.5 py-0.5 rounded bg-zinc-900 border border-zinc-700 text-zinc-200">Ctrl K</kbd>
                        </button>
                    </div>

                    {{-- Commercial SLA & Performance Metrics --}}
                    <dl class="hero-enter hero-delay-5 mt-10 pt-8 border-t border-zinc-800/80 grid grid-cols-2 sm:grid-cols-4 gap-6 tabular-nums">
                        <div>
                            <dt class="text-[11px] font-mono uppercase tracking-wider text-zinc-400">Scoring Motor</dt>
                            <dd class="text-2xl sm:text-3xl font-extrabold mt-1 font-mono transition-colors duration-500" style="color: var(--accent);">
                                &lt;<span data-count-to="120">120</span>ms
                            </dd>
                        </div>
                        <div>
                            <dt class="text-[11px] font-mono uppercase tracking-wider text-zinc-400">Disponibilidad</dt>
                            <dd class="text-2xl sm:text-3xl font-extrabold text-zinc-50 mt-1 font-mono">99.98%</dd>
                        </div>
                        <div>
                            <dt class="text-[11px] font-mono uppercase tracking-wider text-zinc-400">Aislamiento</dt>
                            <dd class="text-2xl sm:text-3xl font-extrabold text-zinc-50 mt-1 font-mono">
                                <span data-count-to="100">100</span>%
                            </dd>
                        </div>
                        <div>
                            <dt class="text-[11px] font-mono uppercase tracking-wider text-zinc-400">Doble Pago</dt>
                            <dd class="text-2xl sm:text-3xl font-extrabold text-zinc-50 mt-1 font-mono">0%</dd>
                        </div>
                    </dl>
                </div>

                {{-- Right Column: Live Animated Origination Telemetry HUD --}}
                <div class="lg:col-span-5 hero-enter hero-delay-3 relative">
                    {{-- Floating Cyber HUD Badges --}}
                    <div class="hidden sm:flex float-chip absolute -top-5 -right-3 z-20 items-center gap-2 px-3 py-1.5 rounded-xl bg-zinc-900/95 border border-zinc-700/80 shadow-xl backdrop-blur-md text-[10px] font-mono text-zinc-200">
                        <span class="h-2 w-2 rounded-full bg-emerald-400"></span>
                        <span>SANCTUM + RBAC 403</span>
                    </div>
                    <div class="hidden sm:flex float-chip-delay absolute -bottom-4 -left-4 z-20 items-center gap-2 px-3 py-1.5 rounded-xl bg-zinc-900/95 border border-zinc-700/80 shadow-xl backdrop-blur-md text-[10px] font-mono text-zinc-200">
                        <span class="h-2 w-2 rounded-full bg-sky-400"></span>
                        <span>ACID LOCK · ZERO DOUBLE-PAY</span>
                    </div>

                    <div class="ryoku-surface spotlight-card tilt-card rounded-2xl p-5 sm:p-6 scanlines">
                        <div class="scan-beam" aria-hidden="true"></div>
                        <span class="hud-bracket top-2 left-2 border-t-2 border-l-2 rounded-tl" aria-hidden="true"></span>
                        <span class="hud-bracket top-2 right-2 border-t-2 border-r-2 rounded-tr" aria-hidden="true"></span>
                        <span class="hud-bracket bottom-2 left-2 border-b-2 border-l-2 rounded-bl" aria-hidden="true"></span>
                        <span class="hud-bracket bottom-2 right-2 border-b-2 border-r-2 rounded-br" aria-hidden="true"></span>

                        {{-- Window Chrome --}}
                        <div class="flex items-center justify-between pb-4 border-b border-zinc-800/90">
                            <div class="flex items-center gap-2">
                                <span class="h-2.5 w-2.5 rounded-full bg-rose-500/80" aria-hidden="true"></span>
                                <span class="h-2.5 w-2.5 rounded-full bg-amber-400/80" aria-hidden="true"></span>
                                <span class="h-2.5 w-2.5 rounded-full bg-emerald-400/80" aria-hidden="true"></span>
                                <span class="ml-1.5 text-xs font-mono text-zinc-300">crediflow://live-engine</span>
                            </div>
                            <span class="inline-flex items-center gap-2 px-2.5 py-1 rounded-md text-[11px] font-mono bg-zinc-950 border border-zinc-800" style="color: var(--accent);">
                                <span class="inline-flex items-end gap-[2px] h-3.5" aria-hidden="true">
                                    <span class="eq-bar"></span><span class="eq-bar"></span><span class="eq-bar"></span><span class="eq-bar"></span>
                                </span>
                                REALTIME
                            </span>
                        </div>

                        {{-- Sparkline Velocity Chart --}}
                        <div class="mt-4 p-3.5 rounded-xl bg-zinc-950/90 border border-zinc-800/90">
                            <div class="flex items-center justify-between text-[11px] font-mono mb-2">
                                <span class="text-zinc-400">VELOCIDAD DE ORIGINACIÓN</span>
                                <span id="hud-ops-sec" class="font-bold" style="color: var(--accent);">142 ops/min</span>
                            </div>
                            <svg viewBox="0 0 320 56" class="w-full h-12 overflow-visible" aria-hidden="true">
                                <defs>
                                    <linearGradient id="sparkFill" x1="0" y1="0" x2="0" y2="1">
                                        <stop offset="0%" stop-color="var(--accent)" stop-opacity="0.32"/>
                                        <stop offset="100%" stop-color="var(--accent)" stop-opacity="0"/>
                                    </linearGradient>
                                </defs>
                                <path d="M0,44 C25,38 40,22 65,26 C90,30 110,12 140,18 C170,24 195,8 225,14 C255,20 280,6 320,10 L320,56 L0,56 Z" fill="url(#sparkFill)"/>
                                <path d="M0,44 C25,38 40,22 65,26 C90,30 110,12 140,18 C170,24 195,8 225,14 C255,20 280,6 320,10"
                                      fill="none" stroke="var(--accent)" stroke-width="2" stroke-linecap="round"/>
                                <circle cx="320" cy="10" r="3.5" fill="var(--accent)"/>
                            </svg>
                        </div>

                        {{-- Live Animated Origination Stream --}}
                        <div class="mt-3.5">
                            <div class="flex items-center justify-between text-[10px] font-mono text-zinc-500 mb-2">
                                <span>EVENTOS DEL MOTOR // リアルタイム</span>
                                <span>LATENCIA</span>
                            </div>
                            <div id="live-feed-list" class="space-y-2.5 min-h-[196px]">
                                {{-- Populated and cycled smoothly by JS --}}
                            </div>
                        </div>

                        {{-- Bottom Telemetry Bar --}}
                        <div class="mt-4 pt-3 border-t border-zinc-800/80 flex items-center justify-between text-[10px] font-mono text-zinc-500">
                            <span>ENCRYPTION: TLS 1.3</span>
                            <span>ACID: LOCKED</span>
                            <span id="hero-clock" class="text-zinc-400">--:--:--</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- =====================================================================
         INFINITE COMMERCIAL CAPABILITIES MARQUEE
    ===================================================================== --}}
    <div class="relative overflow-hidden border-y border-zinc-800/80 bg-zinc-950/90 py-3.5 select-none" aria-hidden="true">
        <div class="marquee-track items-center gap-8 text-xs font-mono text-zinc-400">
            @php
                $tickerItems = [
                    ['code' => 'SCORING_INSTANTÁNEO', 'jp' => 'リアルタイム評価'],
                    ['code' => 'DESEMBOLSO_ATÓMICO', 'jp' => '即時送金'],
                    ['code' => 'AISLAMIENTO_MULTI_ENTIDAD', 'jp' => '完全分離'],
                    ['code' => 'VERIFICACIÓN_KYC', 'jp' => '本人確認'],
                    ['code' => 'MÁQUINA_DE_ESTADOS', 'jp' => '状態遷移'],
                    ['code' => 'AUDITORÍA_INMUTABLE', 'jp' => '監査証跡'],
                    ['code' => 'API_REST_EMPRESARIAL', 'jp' => '高速API'],
                ];
            @endphp
            @for($loopCopy = 0; $loopCopy < 2; $loopCopy++)
                @foreach($tickerItems as $item)
                    <div class="inline-flex items-center gap-3 shrink-0">
                        <span class="h-1.5 w-1.5 rounded-full" style="background-color: var(--accent);"></span>
                        <span class="text-zinc-200 font-semibold tracking-wider">{{ $item['code'] }}</span>
                        <span class="font-jp text-[11px] opacity-75" style="color: var(--accent);">{{ $item['jp'] }}</span>
                    </div>
                @endforeach
            @endfor
        </div>
    </div>

    {{-- =====================================================================
         [01] RYOKU BENTO GRID — CAPACIDADES COMERCIALES
    ===================================================================== --}}
    <section id="caracteristicas" aria-labelledby="features-heading" class="relative py-20 sm:py-28 bg-[#08090e] noise-overlay">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="reveal-up max-w-2xl mb-14">
                <p class="text-xs font-mono uppercase tracking-wider font-semibold mb-2" style="color: var(--accent);">
                    [01] PLATAFORMA CREDIFLOW <span class="font-jp text-zinc-500 ml-1">// コア機能</span>
                </p>
                <h2 id="features-heading" class="font-display text-3xl sm:text-4xl lg:text-[2.6rem] font-bold tracking-tight text-zinc-50 leading-tight">
                    Todo lo que tu operación crediticia necesita para escalar sin fricción.
                </h2>
                <p class="mt-3 text-sm sm:text-base text-zinc-400">
                    Diseñado desde cero para reducir el tiempo de aprobación de días a segundos, manteniendo control total de riesgo y cumplimiento.
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-6 gap-5">
                {{-- Bento 1 (Wide 4 cols): Scoring Engine --}}
                <article class="reveal-up md:col-span-4 ryoku-surface spotlight-card tilt-card rounded-2xl p-6 sm:p-7 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between mb-4">
                            <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-zinc-950 border border-zinc-800" style="color: var(--accent);">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                            </span>
                            <span class="text-[11px] font-mono px-2.5 py-1 rounded-md bg-zinc-950 border border-zinc-800 text-zinc-300">ASYNC WORKER</span>
                        </div>
                        <h3 class="font-display text-xl sm:text-2xl font-bold text-zinc-50">Motor de Scoring Crediticio en Milisegundos</h3>
                        <p class="mt-2 text-sm text-zinc-400 leading-relaxed max-w-xl">
                            Clasifica automáticamente cada solicitud en Tiers de riesgo (A, B, C) combinando historial crediticio, capacidad de endeudamiento y políticas personalizadas de tu entidad sin bloquear la experiencia del cliente.
                        </p>
                    </div>
                    <div class="mt-6 grid grid-cols-3 gap-3 pt-4 border-t border-zinc-800/80 font-mono text-xs tabular-nums">
                        <div class="p-3 rounded-xl bg-zinc-950/80 border border-zinc-800/90">
                            <div class="text-zinc-400 text-[10px]">TIER A · AUTO</div>
                            <div class="text-emerald-300 font-bold text-base mt-0.5">650–850 pts</div>
                        </div>
                        <div class="p-3 rounded-xl bg-zinc-950/80 border border-zinc-800/90">
                            <div class="text-zinc-400 text-[10px]">TIER B · COMITÉ</div>
                            <div class="text-amber-300 font-bold text-base mt-0.5">500–649 pts</div>
                        </div>
                        <div class="p-3 rounded-xl bg-zinc-950/80 border border-zinc-800/90">
                            <div class="text-zinc-400 text-[10px]">TIER C · RECHAZO</div>
                            <div class="text-rose-300 font-bold text-base mt-0.5">&lt; 500 pts</div>
                        </div>
                    </div>
                </article>

                {{-- Bento 2 (2 cols): Multi-Entity Isolation --}}
                <article class="reveal-up md:col-span-2 ryoku-surface spotlight-card tilt-card rounded-2xl p-6 sm:p-7 flex flex-col justify-between" style="transition-delay: 80ms;">
                    <div>
                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-zinc-950 border border-zinc-800 mb-4" style="color: var(--accent);">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                        </span>
                        <h3 class="font-display text-xl font-bold text-zinc-50">Aislamiento Total por Entidad</h3>
                        <p class="mt-2 text-sm text-zinc-400 leading-relaxed">
                            Cada organización opera en su propio workspace blindado. Tus clientes, tasas, expedientes y reportes nunca se mezclan con otras entidades.
                        </p>
                    </div>
                    <div class="mt-6 flex items-center gap-2 text-xs font-mono text-zinc-300 bg-zinc-950/80 border border-zinc-800 rounded-xl px-3.5 py-2.5">
                        <span class="live-ping h-2 w-2 rounded-full bg-emerald-400 text-emerald-400"></span>
                        <span>Zero-Leakage Guarantee</span>
                    </div>
                </article>

                {{-- Bento 3 (2 cols): Atomic Disbursement --}}
                <article class="reveal-up md:col-span-2 ryoku-surface spotlight-card tilt-card rounded-2xl p-6 sm:p-7 flex flex-col justify-between" style="transition-delay: 140ms;">
                    <div>
                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-zinc-950 border border-zinc-800 mb-4" style="color: var(--accent);">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                        </span>
                        <h3 class="font-display text-xl font-bold text-zinc-50">Desembolso Atómico</h3>
                        <p class="mt-2 text-sm text-zinc-400 leading-relaxed">
                            Bloqueo transaccional y restricción única en base de datos que elimina por completo el riesgo de dobles desembolsos bajo alta concurrencia.
                        </p>
                    </div>
                    <div class="mt-6 font-mono text-[11px] text-zinc-400 bg-zinc-950/80 border border-zinc-800 rounded-xl px-3.5 py-2.5">
                        UNIQUE(loan_application_id) · ACID
                    </div>
                </article>

                {{-- Bento 4 (2 cols): KYC & Document Checklist --}}
                <article class="reveal-up md:col-span-2 ryoku-surface spotlight-card tilt-card rounded-2xl p-6 sm:p-7 flex flex-col justify-between" style="transition-delay: 200ms;">
                    <div>
                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-zinc-950 border border-zinc-800 mb-4" style="color: var(--accent);">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        </span>
                        <h3 class="font-display text-xl font-bold text-zinc-50">Expediente Documental & KYC</h3>
                        <p class="mt-2 text-sm text-zinc-400 leading-relaxed">
                            Generación automática de requisitos por solicitud (cédula, ingresos, estados de cuenta) con bloqueo inteligente si falta validación.
                        </p>
                    </div>
                    <div class="mt-6 space-y-1.5 text-[11px] font-mono">
                        <div class="flex justify-between text-emerald-300"><span>✓ Documento de Identidad</span><span>VERIFICADO</span></div>
                        <div class="flex justify-between text-emerald-300"><span>✓ Comprobante de Ingresos</span><span>VERIFICADO</span></div>
                    </div>
                </article>

                {{-- Bento 5 (2 cols): Immutable Audit --}}
                <article class="reveal-up md:col-span-2 ryoku-surface spotlight-card tilt-card rounded-2xl p-6 sm:p-7 flex flex-col justify-between" style="transition-delay: 260ms;">
                    <div>
                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-zinc-950 border border-zinc-800 mb-4" style="color: var(--accent);">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </span>
                        <h3 class="font-display text-xl font-bold text-zinc-50">Auditoría & Exportación CSV</h3>
                        <p class="mt-2 text-sm text-zinc-400 leading-relaxed">
                            Bitácora inmutable de cada transición, actor, comentario y duración por etapa. Exporta tu cartera completa en un clic.
                        </p>
                    </div>
                    <div class="mt-6 font-mono text-[11px] text-zinc-400 bg-zinc-950/80 border border-zinc-800 rounded-xl px-3.5 py-2.5">
                        TRAZABILIDAD 100% AUDITABLE
                    </div>
                </article>
            </div>
        </div>
    </section>

    <div class="laser-divider" aria-hidden="true"></div>

    {{-- =====================================================================
         [02] INTERACTIVE DUAL EXPERIENCE SHOWCASE (CLIENT APP vs STAFF WORKSPACE)
    ===================================================================== --}}
    <section id="experiencia" aria-labelledby="exp-heading" class="relative py-20 sm:py-28 bg-[#050609] noise-overlay">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="reveal-up flex flex-col md:flex-row md:items-end justify-between gap-6 mb-12">
                <div class="max-w-2xl">
                    <p class="text-xs font-mono uppercase tracking-wider font-semibold mb-2" style="color: var(--accent);">
                        [02] DOBLE EXPERIENCIA <span class="font-jp text-zinc-500 ml-1">// デュアル体験</span>
                    </p>
                    <h2 id="exp-heading" class="font-display text-3xl sm:text-4xl font-bold tracking-tight text-zinc-50">
                        Un ecosistema diseñado para clientes y equipos financieros
                    </h2>
                    <p class="mt-2 text-sm sm:text-base text-zinc-400">
                        Alterna entre el portal personal de clientes (sin tenant fijo) y el workspace operativo con Sidebar, RBAC y auditoría.
                    </p>
                </div>

                <div class="self-start md:self-auto inline-flex items-center gap-1 p-1 rounded-xl bg-zinc-900 border border-zinc-800" role="tablist">
                    <button type="button" id="exp-tab-client" onclick="switchShowcase('client')" aria-selected="true"
                            class="px-4 py-2 rounded-lg text-xs font-semibold bg-zinc-800 text-white border border-emerald-400/50 transition cursor-pointer">
                        Portal Cliente (/mi-cuenta)
                    </button>
                    <button type="button" id="exp-tab-staff" onclick="switchShowcase('staff')" aria-selected="false"
                            class="px-4 py-2 rounded-lg text-xs font-semibold text-zinc-400 hover:text-white border border-transparent transition cursor-pointer">
                        Workspace Financiero
                    </button>
                </div>
            </div>

            {{-- Panel A: Client Portal Showcase --}}
            <div id="exp-panel-client" class="reveal-up grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                <div class="lg:col-span-5 space-y-5">
                    <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-[11px] font-mono bg-zinc-900 border border-zinc-800" style="color: var(--accent);">
                        SIN TENANT FIJO · MULTI-ENTIDAD
                    </span>
                    <h3 class="font-display text-2xl sm:text-3xl font-bold text-zinc-50">
                        Tu historial de microcréditos y pagos en un solo lugar
                    </h3>
                    <p class="text-sm text-zinc-400 leading-relaxed">
                        Cualquier persona puede crear su cuenta personal con su cédula, consultar su score evaluado, revisar su cronograma cuota por cuota y solicitar nuevos microcréditos en segundos.
                    </p>
                    <ul class="space-y-2.5 text-sm text-zinc-300">
                        <li class="flex items-center gap-2.5"><span style="color: var(--accent);">✓</span> Cronograma de pagos con fechas, capital, interés y saldo</li>
                        <li class="flex items-center gap-2.5"><span style="color: var(--accent);">✓</span> Medidor de score crediticio y seguimiento KYC en vivo</li>
                        <li class="flex items-center gap-2.5"><span style="color: var(--accent);">✓</span> Solicitud en 1 clic sin reingresar tus datos</li>
                    </ul>
                    <div class="pt-2 flex flex-wrap gap-3">
                        <a href="{{ route('register') }}" class="btn-cyber inline-flex items-center gap-2 min-h-[46px] px-5 rounded-xl text-xs font-bold text-zinc-950">
                            Crear Cuenta Cliente →
                        </a>
                        <a href="{{ route('public.apply') }}" class="inline-flex items-center gap-2 min-h-[46px] px-5 rounded-xl text-xs font-semibold bg-zinc-900 hover:bg-zinc-800 text-zinc-200 border border-zinc-700 transition">
                            Solicitar sin Registro
                        </a>
                    </div>
                </div>

                <div class="lg:col-span-7">
                    <div class="ryoku-surface spotlight-card rounded-2xl p-5 sm:p-6 scanlines">
                        <div class="flex items-center justify-between pb-3.5 border-b border-zinc-800 text-xs font-mono text-zinc-400">
                            <span>crediflow.app/mi-cuenta</span>
                            <span style="color: var(--accent);">● CLIENTE PERSONAL</span>
                        </div>
                        <div class="grid grid-cols-3 gap-3 my-4 tabular-nums">
                            <div class="p-3 rounded-xl bg-zinc-950 border border-zinc-800">
                                <div class="text-[10px] font-mono text-zinc-500">SCORE</div>
                                <div class="text-xl font-bold font-mono text-emerald-300 mt-0.5">785 pts</div>
                            </div>
                            <div class="p-3 rounded-xl bg-zinc-950 border border-zinc-800">
                                <div class="text-[10px] font-mono text-zinc-500">DESEMBOLSADO</div>
                                <div class="text-xl font-bold font-mono text-zinc-100 mt-0.5">$1,450</div>
                            </div>
                            <div class="p-3 rounded-xl bg-zinc-950 border border-zinc-800">
                                <div class="text-[10px] font-mono text-zinc-500">CUOTA MENSUAL</div>
                                <div class="text-xl font-bold font-mono text-sky-300 mt-0.5">$132.40</div>
                            </div>
                        </div>
                        <div class="rounded-xl bg-zinc-950 border border-zinc-800 overflow-hidden text-xs font-mono">
                            <div class="grid grid-cols-4 px-3.5 py-2 bg-zinc-900/70 text-[10px] text-zinc-400 border-b border-zinc-800">
                                <span>CUOTA</span><span>FECHA</span><span>MONTO</span><span class="text-right">ESTADO</span>
                            </div>
                            <div class="divide-y divide-zinc-800/70">
                                <div class="grid grid-cols-4 px-3.5 py-2.5 text-zinc-200"><span>#01</span><span>2026-11-10</span><span class="text-emerald-300">$132.40</span><span class="text-right text-emerald-300">Pagada</span></div>
                                <div class="grid grid-cols-4 px-3.5 py-2.5 text-zinc-200"><span>#02</span><span>2026-12-10</span><span class="text-emerald-300">$132.40</span><span class="text-right text-sky-300">Programada</span></div>
                                <div class="grid grid-cols-4 px-3.5 py-2.5 text-zinc-400"><span>#03</span><span>2027-01-10</span><span>$132.40</span><span class="text-right text-zinc-500">Proyectada</span></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Panel B: Staff Workspace Showcase --}}
            <div id="exp-panel-staff" class="hidden grid grid-cols-1 lg:grid-cols-12 gap-8 items-center wf-panel-swap">
                <div class="lg:col-span-5 space-y-5">
                    <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-[11px] font-mono bg-zinc-900 border border-zinc-800" style="color: var(--accent);">
                        SIDEBAR MODERNO · RBAC ESTRICTO
                    </span>
                    <h3 class="font-display text-2xl sm:text-3xl font-bold text-zinc-50">
                        Control total de cartera, roles y desembolsos atómicos
                    </h3>
                    <p class="text-sm text-zinc-400 leading-relaxed">
                        Tu equipo opera desde un Workspace aislado por organización con Sidebar oscuro moderno, CRUD completo de clientes, productos y usuarios, y permisos diferenciados por rol.
                    </p>
                    <ul class="space-y-2.5 text-sm text-zinc-300">
                        <li class="flex items-center gap-2.5"><span style="color: var(--accent);">✓</span> Roles RBAC: <code class="font-mono text-xs text-zinc-200">Admin</code> · <code class="font-mono text-xs text-zinc-200">Supervisor</code> · <code class="font-mono text-xs text-zinc-200">Analista</code></li>
                        <li class="flex items-center gap-2.5"><span style="color: var(--accent);">✓</span> Exportación CSV, caché de KPIs y auditoría polimórfica</li>
                        <li class="flex items-center gap-2.5"><span style="color: var(--accent);">✓</span> API REST con tokens Sanctum Bearer lista para apps móviles</li>
                    </ul>
                    <div class="pt-2">
                        <a href="{{ route('register') }}" class="btn-cyber inline-flex items-center gap-2 min-h-[46px] px-5 rounded-xl text-xs font-bold text-zinc-950">
                            Crear mi Organización →
                        </a>
                    </div>
                </div>

                <div class="lg:col-span-7">
                    <div class="ryoku-surface spotlight-card rounded-2xl p-5 sm:p-6 scanlines">
                        <div class="grid grid-cols-12 gap-4">
                            <div class="col-span-4 rounded-xl bg-zinc-950 border border-zinc-800 p-3 space-y-2 text-[11px] font-mono">
                                <div class="text-zinc-500 text-[9px]">SIDEBAR</div>
                                <div class="px-2.5 py-1.5 rounded-lg bg-zinc-800 text-white border-l-2 border-emerald-400">Panel Cartera</div>
                                <div class="px-2.5 py-1.5 rounded-lg text-zinc-400">Clientes CRUD</div>
                                <div class="px-2.5 py-1.5 rounded-lg text-zinc-400">Productos</div>
                                <div class="px-2.5 py-1.5 rounded-lg text-zinc-400">Equipo & RBAC</div>
                            </div>
                            <div class="col-span-8 space-y-3">
                                <div class="p-3.5 rounded-xl bg-zinc-950 border border-zinc-800 flex items-center justify-between text-xs">
                                    <div>
                                        <div class="text-[10px] font-mono text-zinc-400">PERMISOS ACTIVOS</div>
                                        <div class="font-bold text-zinc-100 mt-0.5">Middleware Auth + Tenant + Role</div>
                                    </div>
                                    <span class="px-2 py-0.5 rounded bg-emerald-500/20 text-emerald-300 font-mono text-[10px]">401 / 403</span>
                                </div>
                                <div class="grid grid-cols-2 gap-3 text-xs font-mono">
                                    <div class="p-3 rounded-xl bg-zinc-950 border border-zinc-800">
                                        <div class="text-zinc-500 text-[10px]">AISLAMIENTO</div>
                                        <div class="text-emerald-300 font-bold mt-0.5">TenantScope OK</div>
                                    </div>
                                    <div class="p-3 rounded-xl bg-zinc-950 border border-zinc-800">
                                        <div class="text-zinc-500 text-[10px]">CONCURRENCIA</div>
                                        <div class="text-sky-300 font-bold mt-0.5">lockForUpdate()</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <div class="laser-divider" aria-hidden="true"></div>

    {{-- =====================================================================
         [02] ANIMATED WORKFLOW STATE MACHINE EXPLORER
    ===================================================================== --}}
    <section id="workflow" aria-labelledby="workflow-heading" class="relative py-20 sm:py-28 bg-[#050609] border-t border-zinc-800/80">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="reveal-up flex flex-col md:flex-row md:items-end justify-between gap-4 mb-10">
                <div class="max-w-2xl">
                    <p class="text-xs font-mono uppercase tracking-wider font-semibold mb-2" style="color: var(--accent);">
                        [02] MÁQUINA DE ESTADOS <span class="font-jp text-zinc-500 ml-1">// ワークフロー</span>
                    </p>
                    <h2 id="workflow-heading" class="font-display text-3xl sm:text-4xl font-bold tracking-tight text-zinc-50">
                        Control total del ciclo de vida del crédito
                    </h2>
                    <p class="mt-2 text-sm sm:text-base text-zinc-400">
                        Transiciones estrictamente tipadas que garantizan cumplimiento operativo desde la solicitud hasta el desembolso final.
                    </p>
                </div>
                <button type="button"
                        id="wf-autoplay-btn"
                        onclick="toggleWorkflowAutoplay()"
                        class="self-start md:self-auto inline-flex items-center gap-2 min-h-[42px] px-4 rounded-xl text-xs font-mono font-semibold bg-zinc-900 hover:bg-zinc-800 border border-zinc-700 transition cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-400"
                        style="color: var(--accent);">
                    <span id="wf-autoplay-dot" class="h-2 w-2 rounded-full" style="background-color: var(--accent); color: var(--accent);"></span>
                    <span id="wf-autoplay-label">Auto-Demo: OFF</span>
                </button>
            </div>

            <div class="reveal-up ryoku-surface spotlight-card rounded-2xl p-6 sm:p-8">
                <div class="hidden lg:block mb-5 px-4" aria-hidden="true">
                    <svg viewBox="0 0 1000 36" class="w-full h-9 overflow-visible">
                        <defs>
                            <linearGradient id="pipeGrad" x1="0%" y1="0%" x2="100%" y2="0%">
                                <stop offset="0%" stop-color="var(--accent)"/>
                                <stop offset="65%" stop-color="#38bdf8"/>
                                <stop offset="100%" stop-color="#f43f5e"/>
                            </linearGradient>
                        </defs>
                        <line x1="40" y1="18" x2="960" y2="18" stroke="rgba(63,63,70,0.65)" stroke-width="2"/>
                        <line x1="40" y1="18" x2="960" y2="18" stroke="url(#pipeGrad)" stroke-width="2" class="wf-flow-line" opacity="0.9"/>
                        <circle cx="80" cy="18" r="6" class="wf-svg-dot" data-dot-state="submitted" fill="var(--accent)"/>
                        <circle cx="248" cy="18" r="5" class="wf-svg-dot" data-dot-state="scoring" fill="#3f3f46"/>
                        <circle cx="416" cy="18" r="5" class="wf-svg-dot" data-dot-state="under_review" fill="#3f3f46"/>
                        <circle cx="584" cy="18" r="5" class="wf-svg-dot" data-dot-state="approved" fill="#3f3f46"/>
                        <circle cx="752" cy="18" r="5" class="wf-svg-dot" data-dot-state="disbursed" fill="#3f3f46"/>
                        <circle cx="920" cy="18" r="5" class="wf-svg-dot" data-dot-state="rejected" fill="#3f3f46"/>
                    </svg>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2.5 pb-6 border-b border-zinc-800/90" role="group" aria-label="Estados del ciclo de crédito">
                    @php
                        $workflowNodes = [
                            ['id' => 'submitted', 'code' => '01', 'label' => 'Solicitud'],
                            ['id' => 'scoring', 'code' => '02', 'label' => 'Scoring'],
                            ['id' => 'under_review', 'code' => '03', 'label' => 'Revisión'],
                            ['id' => 'approved', 'code' => '04', 'label' => 'Aprobado'],
                            ['id' => 'disbursed', 'code' => '05', 'label' => 'Desembolso'],
                            ['id' => 'rejected', 'code' => '06', 'label' => 'Rechazado'],
                        ];
                    @endphp
                    @foreach($workflowNodes as $idx => $node)
                        <button type="button"
                                onclick="selectWorkflowState('{{ $node['id'] }}', true)"
                                aria-pressed="{{ $idx === 0 ? 'true' : 'false' }}"
                                data-wf-state="{{ $node['id'] }}"
                                class="wf-btn min-h-[48px] px-3 rounded-xl text-xs font-mono font-semibold border transition-all duration-200 cursor-pointer flex items-center justify-center gap-1.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-400 {{ $idx === 0 ? 'bg-emerald-400 text-zinc-950 border-emerald-300 shadow-[0_0_20px_-4px_rgba(16,185,129,0.75)]' : 'bg-zinc-950/90 text-zinc-300 border-zinc-800 hover:border-zinc-600 hover:text-white' }}">
                            <span class="opacity-70">{{ $node['code'] }}.</span>
                            <span>{{ $node['label'] }}</span>
                        </button>
                    @endforeach
                </div>

                <div id="wf-detail" aria-live="polite" class="grid grid-cols-1 lg:grid-cols-12 gap-6 pt-6 items-start">
                    <div class="lg:col-span-6 space-y-4">
                        <div>
                            <span id="wf-actor" class="inline-flex px-2.5 py-1 rounded-md text-[11px] font-mono font-semibold bg-emerald-500/15 text-emerald-300 border border-emerald-500/30">
                                ACTOR: API REST / Portal Web
                            </span>
                            <h3 id="wf-title" class="font-display text-xl sm:text-2xl font-bold text-zinc-50 mt-3">Solicitud Recibida (submitted)</h3>
                            <p id="wf-desc" class="text-sm text-zinc-300 mt-2 leading-relaxed">
                                La solicitud supera la validación de esquema, se asocia automáticamente a tu organización y dispara el motor asíncrono de evaluación de riesgo.
                            </p>
                        </div>
                        <div>
                            <div class="text-[11px] font-mono text-zinc-400 mb-2">TRANSICIONES PERMITIDAS</div>
                            <div id="wf-transitions" class="flex flex-wrap gap-2">
                                <span class="px-2.5 py-1 rounded-lg text-xs font-mono bg-zinc-950 border border-zinc-800 text-emerald-300">→ scoring</span>
                                <span class="px-2.5 py-1 rounded-lg text-xs font-mono bg-zinc-950 border border-zinc-800 text-zinc-300">→ under_review</span>
                            </div>
                        </div>
                    </div>

                    <div class="lg:col-span-6">
                        <div class="flex items-center justify-between text-[11px] font-mono text-zinc-400 mb-2">
                            <span>EVENTO DE AUDITORÍA (JSON)</span>
                            <span class="text-emerald-400/80">audit_stream</span>
                        </div>
                        <pre id="wf-json" class="bg-zinc-950/95 text-emerald-300 text-xs p-4 rounded-xl border border-zinc-800/90 font-mono overflow-x-auto scanlines">{
  "event": "application.submitted",
  "from": "draft",
  "to": "submitted",
  "queue_job": "EvaluateLoanRiskJob",
  "isolation": "strict_tenant_scope"
}</pre>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- =====================================================================
         [03] INTERACTIVE SCORING & RADIAL GAUGE SIMULATOR
    ===================================================================== --}}
    <section id="simulador" aria-labelledby="simulador-heading" class="relative py-20 sm:py-28 bg-[#08090e] noise-overlay border-t border-zinc-800/80">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-start">
                <div class="lg:col-span-5 reveal-up">
                    <p class="text-xs font-mono uppercase tracking-wider font-semibold mb-2" style="color: var(--accent);">
                        [03] SIMULADOR INTERACTIVO <span class="font-jp text-zinc-500 ml-1">// リスク評価</span>
                    </p>
                    <h2 id="simulador-heading" class="font-display text-3xl sm:text-4xl font-bold tracking-tight text-zinc-50">
                        Prueba el motor de scoring en vivo
                    </h2>
                    <p class="mt-3 text-sm sm:text-base text-zinc-400 leading-relaxed">
                        Ajusta monto, score crediticio y plazo para ver cómo CrediFlow calcula cuotas, tasa efectiva y decisiones según el perfil de riesgo de tu negocio.
                    </p>

                    <div class="mt-8 space-y-6 ryoku-surface rounded-2xl p-5 sm:p-6">
                        <div>
                            <div class="flex justify-between items-center text-xs font-semibold text-zinc-200 mb-2.5">
                                <label for="sim-amount">Monto Solicitado (USD)</label>
                                <span id="sim-amount-label" class="font-mono tabular-nums px-2 py-0.5 rounded bg-zinc-950 border border-zinc-800" style="color: var(--accent);">$750</span>
                            </div>
                            <input id="sim-amount" type="range" min="100" max="5000" step="50" value="750"
                                   class="cyber-range w-full cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-400">
                        </div>

                        <div>
                            <div class="flex justify-between items-center text-xs font-semibold text-zinc-200 mb-2.5">
                                <label for="sim-score">Score Crediticio (300 – 850 pts)</label>
                                <span id="sim-score-label" class="font-mono tabular-nums px-2 py-0.5 rounded bg-zinc-950 border border-zinc-800" style="color: var(--accent);">680 pts</span>
                            </div>
                            <input id="sim-score" type="range" min="300" max="850" step="10" value="680"
                                   class="cyber-range w-full cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-400">
                        </div>

                        <div>
                            <div class="flex justify-between items-center text-xs font-semibold text-zinc-200 mb-2.5">
                                <label for="sim-term">Plazo en Meses</label>
                                <span id="sim-term-label" class="font-mono tabular-nums px-2 py-0.5 rounded bg-zinc-950 border border-zinc-800" style="color: var(--accent);">12 meses</span>
                            </div>
                            <input id="sim-term" type="range" min="3" max="24" step="3" value="12"
                                   class="cyber-range w-full cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-400">
                        </div>
                    </div>
                </div>

                <div class="lg:col-span-7 reveal-up" style="transition-delay: 120ms;">
                    <div aria-live="polite" class="ryoku-surface spotlight-card rounded-2xl p-6 sm:p-8 space-y-6">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-5 pb-5 border-b border-zinc-800/90">
                            <div class="flex items-center gap-5">
                                <div class="relative h-20 w-20 shrink-0" aria-hidden="true">
                                    <svg viewBox="0 0 88 88" class="h-full w-full -rotate-90">
                                        <circle cx="44" cy="44" r="36" fill="none" stroke="rgba(63,63,70,0.45)" stroke-width="7"/>
                                        <circle id="sim-gauge-arc" cx="44" cy="44" r="36" fill="none"
                                                stroke="#34d399" stroke-width="7" stroke-linecap="round"
                                                stroke-dasharray="226.19" stroke-dashoffset="70"/>
                                    </svg>
                                    <div class="absolute inset-0 flex flex-col items-center justify-center tabular-nums">
                                        <span id="sim-gauge-num" class="font-mono text-base font-extrabold text-zinc-50 leading-none">680</span>
                                        <span class="text-[9px] font-mono text-zinc-400 mt-0.5">SCORE</span>
                                    </div>
                                </div>

                                <div>
                                    <div class="text-[11px] font-mono text-zinc-400">DECISIÓN DEL MOTOR</div>
                                    <div id="sim-decision" class="font-display text-2xl sm:text-3xl font-bold text-emerald-300 mt-0.5 transition-colors duration-300">
                                        Aprobación Automática
                                    </div>
                                </div>
                            </div>
                            <span id="sim-badge" class="self-start sm:self-center px-3 py-1.5 rounded-lg text-xs font-bold bg-emerald-500/15 text-emerald-300 border border-emerald-500/30 transition-colors duration-300">
                                Riesgo Bajo · Tier A
                            </span>
                        </div>

                        <dl class="grid grid-cols-1 sm:grid-cols-3 gap-4 tabular-nums">
                            <div class="rounded-xl bg-zinc-950/80 border border-zinc-800/90 p-4">
                                <dt class="text-xs text-zinc-400">Cuota Mensual</dt>
                                <dd id="sim-installment" class="text-2xl font-extrabold text-zinc-50 mt-1 font-mono">$68.96</dd>
                            </div>
                            <div class="rounded-xl bg-zinc-950/80 border border-zinc-800/90 p-4">
                                <dt class="text-xs text-zinc-400">Tasa Anual</dt>
                                <dd id="sim-rate" class="text-2xl font-extrabold text-emerald-300 mt-1 font-mono">18.5%</dd>
                            </div>
                            <div class="rounded-xl bg-zinc-950/80 border border-zinc-800/90 p-4">
                                <dt class="text-xs text-zinc-400">Total a Pagar</dt>
                                <dd id="sim-total" class="text-2xl font-extrabold text-zinc-50 mt-1 font-mono">$827.52</dd>
                            </div>
                        </dl>

                        <div>
                            <div class="flex justify-between text-xs font-mono text-zinc-300 mb-2 tabular-nums">
                                <span id="sim-cap-pct">Capital: 90.6%</span>
                                <span id="sim-int-pct">Interés: 9.4%</span>
                            </div>
                            <div class="h-2.5 w-full rounded-full bg-zinc-800 overflow-hidden flex" aria-hidden="true">
                                <div id="sim-cap-bar" class="bg-emerald-400 h-full transition-all duration-300" style="width: 90.6%"></div>
                                <div id="sim-int-bar" class="bg-indigo-400/75 h-full transition-all duration-300" style="width: 9.4%"></div>
                            </div>
                        </div>

                        {{-- Commercial Risk Policy Profiles --}}
                        <div class="pt-4 border-t border-zinc-800/90">
                            <div class="text-[11px] font-mono text-zinc-400 mb-3">SIMULACIÓN POR PERFIL DE POLÍTICA DE RIESGO</div>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                                <div class="sim-policy-match rounded-xl bg-zinc-950/80 border border-zinc-800/90 p-3 text-xs transition-all duration-200"
                                     data-min-score="620" data-max-amount="1200">
                                    <div class="font-semibold text-zinc-100">Perfil Conservador</div>
                                    <div class="sim-match-status font-mono text-[11px] text-emerald-300 mt-1">✓ Auto-aprobable</div>
                                </div>
                                <div class="sim-policy-match rounded-xl bg-zinc-950/80 border border-zinc-800/90 p-3 text-xs transition-all duration-200"
                                     data-min-score="560" data-max-amount="1000">
                                    <div class="font-semibold text-zinc-100">Perfil Balanceado</div>
                                    <div class="sim-match-status font-mono text-[11px] text-emerald-300 mt-1">✓ Auto-aprobable</div>
                                </div>
                                <div class="sim-policy-match rounded-xl bg-zinc-950/80 border border-zinc-800/90 p-3 text-xs transition-all duration-200"
                                     data-min-score="500" data-max-amount="700">
                                    <div class="font-semibold text-zinc-100">Perfil Fintech Express</div>
                                    <div class="sim-match-status font-mono text-[11px] text-amber-300 mt-1">! Revisión (&gt;$700)</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <div class="laser-divider" aria-hidden="true"></div>

    {{-- =====================================================================
         [05] IMPACT METRICS & TESTIMONIALS
    ===================================================================== --}}
    <section id="impacto" aria-labelledby="impact-heading" class="relative py-20 sm:py-24 bg-[#050609] noise-overlay">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="reveal-up text-center max-w-2xl mx-auto mb-14">
                <p class="text-xs font-mono uppercase tracking-wider font-semibold mb-2" style="color: var(--accent);">
                    [05] IMPACTO COMPROBADO <span class="font-jp text-zinc-500 ml-1">// 導入実績</span>
                </p>
                <h2 id="impact-heading" class="font-display text-3xl sm:text-4xl font-bold tracking-tight text-zinc-50">
                    Resultados reales en operaciones de microfinanzas
                </h2>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <article class="reveal-up ryoku-surface spotlight-card tilt-card rounded-2xl p-6 flex flex-col justify-between">
                    <div>
                        <span class="inline-flex px-2.5 py-1 rounded-lg text-xs font-mono font-bold bg-emerald-500/15 text-emerald-300 border border-emerald-500/30">-87% tiempo de evaluación</span>
                        <p class="mt-4 text-sm text-zinc-300 leading-relaxed">
                            “Pasamos de aprobar microcréditos en 48 horas con hojas de cálculo a dar respuesta automática en menos de un segundo, manteniendo cero incidentes de doble desembolso.”
                        </p>
                    </div>
                    <div class="mt-6 pt-4 border-t border-zinc-800/80 flex items-center gap-3">
                        <span class="h-9 w-9 rounded-xl bg-zinc-800 text-emerald-300 font-bold text-xs flex items-center justify-center">MR</span>
                        <div>
                            <div class="text-xs font-bold text-zinc-100">Mariana Rodríguez</div>
                            <div class="text-[11px] text-zinc-400">Directora de Riesgo · NeoCrédito Latam</div>
                        </div>
                    </div>
                </article>

                <article class="reveal-up ryoku-surface spotlight-card tilt-card rounded-2xl p-6 flex flex-col justify-between" style="transition-delay: 90ms;">
                    <div>
                        <span class="inline-flex px-2.5 py-1 rounded-lg text-xs font-mono font-bold bg-sky-500/15 text-sky-300 border border-sky-500/30">+3.4× volumen mensual</span>
                        <p class="mt-4 text-sm text-zinc-300 leading-relaxed">
                            “El portal personal permite que nuestros clientes revisen sus cuotas y documentos sin llamar a soporte. Nuestro equipo se enfoca solo en casos de comité.”
                        </p>
                    </div>
                    <div class="mt-6 pt-4 border-t border-zinc-800/80 flex items-center gap-3">
                        <span class="h-9 w-9 rounded-xl bg-zinc-800 text-sky-300 font-bold text-xs flex items-center justify-center">DC</span>
                        <div>
                            <div class="text-xs font-bold text-zinc-100">Daniel Castellanos</div>
                            <div class="text-[11px] text-zinc-400">CTO · Impulso Digital Financiero</div>
                        </div>
                    </div>
                </article>

                <article class="reveal-up ryoku-surface spotlight-card tilt-card rounded-2xl p-6 flex flex-col justify-between" style="transition-delay: 180ms;">
                    <div>
                        <span class="inline-flex px-2.5 py-1 rounded-lg text-xs font-mono font-bold bg-purple-500/15 text-purple-300 border border-purple-500/30">100% auditoría trazable</span>
                        <p class="mt-4 text-sm text-zinc-300 leading-relaxed">
                            “La combinación de Sanctum, aislamiento por organización y roles RBAC nos permitió superar nuestra auditoría interna de seguridad en la primera revisión.”
                        </p>
                    </div>
                    <div class="mt-6 pt-4 border-t border-zinc-800/80 flex items-center gap-3">
                        <span class="h-9 w-9 rounded-xl bg-zinc-800 text-purple-300 font-bold text-xs flex items-center justify-center">AV</span>
                        <div>
                            <div class="text-xs font-bold text-zinc-100">Andrea Villalobos</div>
                            <div class="text-[11px] text-zinc-400">VP de Operaciones · Red MicroCapital</div>
                        </div>
                    </div>
                </article>
            </div>
        </div>
    </section>

    <div class="laser-divider" aria-hidden="true"></div>

    {{-- =====================================================================
         [04] COMMERCIAL PRICING PLANS
    ===================================================================== --}}
    <section id="planes" aria-labelledby="planes-heading" class="relative py-20 sm:py-28 bg-[#050609] border-t border-zinc-800/80">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="reveal-up flex flex-col md:flex-row md:items-end justify-between gap-6 mb-14">
                <div class="max-w-2xl">
                    <p class="text-xs font-mono uppercase tracking-wider font-semibold mb-2" style="color: var(--accent);">
                        [04] PLANES COMERCIALES <span class="font-jp text-zinc-500 ml-1">// 料金プラン</span>
                    </p>
                    <h2 id="planes-heading" class="font-display text-3xl sm:text-4xl font-bold tracking-tight text-zinc-50">
                        Escala tu cartera con precios transparentes
                    </h2>
                    <p class="mt-2 text-sm sm:text-base text-zinc-400">
                        Comienza gratis en minutos y crece hacia operaciones de alto volumen con SLA dedicado.
                    </p>
                </div>

                {{-- Monthly / Annual Toggle --}}
                <div class="self-start md:self-auto inline-flex items-center gap-1 p-1 rounded-xl bg-zinc-900 border border-zinc-800" role="group" aria-label="Frecuencia de facturación">
                    <button type="button" id="bill-monthly-btn" onclick="setBillingCycle('monthly')" aria-pressed="true"
                            class="px-3.5 py-2 rounded-lg text-xs font-semibold bg-zinc-800 text-white transition cursor-pointer">
                        Mensual
                    </button>
                    <button type="button" id="bill-annual-btn" onclick="setBillingCycle('annual')" aria-pressed="false"
                            class="px-3.5 py-2 rounded-lg text-xs font-semibold text-zinc-400 hover:text-white transition cursor-pointer">
                        Anual <span class="ml-1 font-mono text-[10px]" style="color: var(--accent);">-20%</span>
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-stretch">
                {{-- Starter --}}
                <article class="reveal-up ryoku-surface spotlight-card rounded-2xl p-7 flex flex-col">
                    <div class="text-xs font-mono text-zinc-400">STARTER // スタート</div>
                    <h3 class="font-display text-2xl font-bold text-zinc-50 mt-2">Lanzamiento</h3>
                    <p class="text-xs text-zinc-400 mt-1.5">Ideal para fintechs emergentes y pilotos de microcrédito.</p>
                    <div class="mt-6 flex items-baseline gap-1 tabular-nums">
                        <span class="font-display text-4xl font-bold text-zinc-50" data-price-monthly="$149" data-price-annual="$119">$149</span>
                        <span class="text-xs font-mono text-zinc-400">/mes</span>
                    </div>
                    <ul class="mt-6 space-y-3 text-sm text-zinc-300 flex-1">
                        <li class="flex items-center gap-2.5"><span style="color: var(--accent);">✓</span> Hasta 1,500 solicitudes / mes</li>
                        <li class="flex items-center gap-2.5"><span style="color: var(--accent);">✓</span> Motor de scoring automático</li>
                        <li class="flex items-center gap-2.5"><span style="color: var(--accent);">✓</span> Checklist documental KYC</li>
                        <li class="flex items-center gap-2.5"><span style="color: var(--accent);">✓</span> API REST + Panel Web completo</li>
                    </ul>
                    <a href="{{ route('register') }}"
                       class="mt-8 w-full inline-flex justify-center items-center min-h-[46px] px-4 rounded-xl text-sm font-semibold bg-zinc-900 hover:bg-zinc-800 text-zinc-100 border border-zinc-700 transition">
                        Empezar con Starter
                    </a>
                </article>

                {{-- Growth (Featured with Animated Conic Neon Border) --}}
                <div class="reveal-up featured-beam-wrap" style="transition-delay: 90ms;">
                    <article class="relative h-full rounded-[1rem] bg-[#0b0d13] p-7 flex flex-col">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-mono" style="color: var(--accent);">GROWTH // おすすめ</span>
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-mono font-bold text-zinc-950" style="background-color: var(--accent);">MÁS POPULAR</span>
                        </div>
                        <h3 class="font-display text-2xl font-bold text-zinc-50 mt-2">Crecimiento</h3>
                        <p class="text-xs text-zinc-400 mt-1.5">Para financieras y cooperativas en expansión acelerada.</p>
                        <div class="mt-6 flex items-baseline gap-1 tabular-nums">
                            <span class="font-display text-4xl font-bold text-zinc-50" data-price-monthly="$399" data-price-annual="$319">$399</span>
                            <span class="text-xs font-mono text-zinc-400">/mes</span>
                        </div>
                        <ul class="mt-6 space-y-3 text-sm text-zinc-200 flex-1">
                            <li class="flex items-center gap-2.5"><span style="color: var(--accent);">✓</span> Hasta 15,000 solicitudes / mes</li>
                            <li class="flex items-center gap-2.5"><span style="color: var(--accent);">✓</span> Colas dedicadas de baja latencia</li>
                            <li class="flex items-center gap-2.5"><span style="color: var(--accent);">✓</span> Reglas de política y productos ilimitados</li>
                            <li class="flex items-center gap-2.5"><span style="color: var(--accent);">✓</span> Desembolso atómico + auditoría CSV</li>
                            <li class="flex items-center gap-2.5"><span style="color: var(--accent);">✓</span> Soporte prioritario 24/7</li>
                        </ul>
                        <a href="{{ route('register') }}"
                           class="btn-cyber mt-8 w-full inline-flex justify-center items-center gap-2 min-h-[46px] px-4 rounded-xl text-sm font-bold text-zinc-950">
                            <span>Comenzar Prueba Gratis</span>
                            <span aria-hidden="true">→</span>
                        </a>
                    </article>
                </div>

                {{-- Enterprise --}}
                <article class="reveal-up ryoku-surface spotlight-card rounded-2xl p-7 flex flex-col" style="transition-delay: 180ms;">
                    <div class="text-xs font-mono text-zinc-400">ENTERPRISE // 大規模</div>
                    <h3 class="font-display text-2xl font-bold text-zinc-50 mt-2">Institucional</h3>
                    <p class="text-xs text-zinc-400 mt-1.5">Infraestructura dedicada para redes financieras y bancos.</p>
                    <div class="mt-6 flex items-baseline gap-1 tabular-nums">
                        <span class="font-display text-4xl font-bold text-zinc-50">A medida</span>
                    </div>
                    <ul class="mt-6 space-y-3 text-sm text-zinc-300 flex-1">
                        <li class="flex items-center gap-2.5"><span style="color: var(--accent);">✓</span> Solicitudes y workspaces ilimitados</li>
                        <li class="flex items-center gap-2.5"><span style="color: var(--accent);">✓</span> Clúster PostgreSQL dedicado + SLA 99.99%</li>
                        <li class="flex items-center gap-2.5"><span style="color: var(--accent);">✓</span> Integración directa con burós y core bancario</li>
                        <li class="flex items-center gap-2.5"><span style="color: var(--accent);">✓</span> Auditoría de cumplimiento regulatorio</li>
                    </ul>
                    <a href="{{ route('register') }}"
                       class="mt-8 w-full inline-flex justify-center items-center min-h-[46px] px-4 rounded-xl text-sm font-semibold bg-zinc-900 hover:bg-zinc-800 text-zinc-100 border border-zinc-700 transition">
                        Solicitar Demo Empresarial
                    </a>
                </article>
            </div>
        </div>
    </section>

    <div class="laser-divider" aria-hidden="true"></div>

    {{-- =====================================================================
         [07] INTERACTIVE FAQ ACCORDION
    ===================================================================== --}}
    <section id="faq" aria-labelledby="faq-heading" class="relative py-20 sm:py-24 bg-[#050609] noise-overlay">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="reveal-up text-center mb-12">
                <p class="text-xs font-mono uppercase tracking-wider font-semibold mb-2" style="color: var(--accent);">
                    [07] PREGUNTAS FRECUENTES <span class="font-jp text-zinc-500 ml-1">// よくある質問</span>
                </p>
                <h2 id="faq-heading" class="font-display text-3xl sm:text-4xl font-bold tracking-tight text-zinc-50">
                    Resolvemos tus dudas técnicas y comerciales
                </h2>
            </div>

            @php
                $faqs = [
                    ['q' => '¿Un cliente necesita pertenecer a una financiera para usar CrediFlow?', 'a' => 'No. Cualquier persona puede registrarse como Cliente Personal (sin tenant fijo) para ver todas sus solicitudes, cronogramas de pagos, documentos KYC y solicitar nuevos microcréditos en distintas entidades desde /mi-cuenta.'],
                    ['q' => '¿Cómo garantiza CrediFlow que los datos de una entidad no se filtren a otra?', 'a' => 'Aplicamos aislamiento multi-capa: autenticación stateless con Laravel Sanctum, validación de pertenencia de tenant en el middleware ResolveTenant y filtrado automático a nivel de ORM con TenantScope en cada consulta SQL.'],
                    ['q' => '¿Qué roles y permisos (RBAC) soporta la plataforma?', 'a' => 'Incluye 4 roles nativos: Cliente (portal personal), Analista (originación, clientes, scoring y KYC), Supervisor (aprobaciones, rechazos y desembolsos) y Administrador (gestión completa de equipo, roles y catálogo de productos).'],
                    ['q' => '¿Cómo se evitan los dobles desembolsos bajo alta concurrencia?', 'a' => 'Cada desembolso se ejecuta dentro de una transacción ACID con bloqueo pesimista lockForUpdate() y una restricción UNIQUE sobre loan_application_id directamente en PostgreSQL 16.'],
                    ['q' => '¿Puedo integrar mi app móvil o frontend SPA con la API REST?', 'a' => 'Sí. Todos los endpoints /api/v1/* son stateless JSON protegidos con tokens Bearer (Sanctum), responden en milisegundos e incluyen el header X-Response-Time-Ms para observabilidad.'],
                ];
            @endphp

            <div class="reveal-up space-y-3">
                @foreach($faqs as $idx => $faq)
                    <div class="faq-item ryoku-surface rounded-2xl" data-open="{{ $idx === 0 ? 'true' : 'false' }}">
                        <button type="button"
                                onclick="toggleFaq(this)"
                                class="w-full px-6 py-4 text-left flex items-center justify-between gap-4 cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-400 rounded-2xl">
                            <span class="text-sm sm:text-base font-semibold text-zinc-100">{{ $faq['q'] }}</span>
                            <span class="faq-plus text-xl font-mono text-zinc-400 transition-transform duration-300 shrink-0">+</span>
                        </button>
                        <div class="faq-body">
                            <div class="overflow-hidden">
                                <p class="px-6 pb-5 text-sm text-zinc-400 leading-relaxed">{{ $faq['a'] }}</p>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <div class="laser-divider" aria-hidden="true"></div>

    {{-- =====================================================================
         [05] DEVELOPER API TERMINAL + CLOSING CTA BANNER
    ===================================================================== --}}
    <section id="api" aria-labelledby="api-heading" class="relative py-20 sm:py-24 bg-[#08090e] noise-overlay border-t border-zinc-800/80">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-12">
            {{-- Developer Terminal --}}
            <div class="reveal-up ryoku-surface spotlight-card rounded-2xl p-6 sm:p-8 scanlines">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 mb-6">
                    <div>
                        <p class="text-xs font-mono uppercase tracking-wider font-semibold" style="color: var(--accent);">
                            [05] API PARA DESARROLLADORES <span class="font-jp text-zinc-500 ml-1">// 開発者API</span>
                        </p>
                        <h2 id="api-heading" class="font-display text-2xl sm:text-3xl font-bold text-zinc-50 mt-1">
                            Integra tu app móvil o web en minutos
                        </h2>
                        <p class="text-sm text-zinc-400 mt-1">
                            Endpoints REST predecibles, respuestas JSON limpias y aislamiento automático mediante header <code class="font-mono text-zinc-200">X-Tenant</code>.
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <button type="button"
                                id="copy-curl-btn"
                                onclick="copyCurlCommand()"
                                class="min-h-[44px] px-4 rounded-xl text-xs font-bold bg-zinc-900 hover:bg-zinc-800 text-zinc-100 border border-zinc-700 transition cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-400">
                            Copiar cURL
                        </button>
                        <button type="button"
                                id="ping-health-btn"
                                onclick="pingLiveHealth()"
                                class="btn-cyber min-h-[44px] px-4 rounded-xl text-xs font-bold text-zinc-950 cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-300">
                            Probar /api/v1/health ↗
                        </button>
                    </div>
                </div>

                <div class="rounded-xl bg-zinc-950/95 border border-zinc-800/90 overflow-hidden">
                    <div class="flex items-center justify-between px-4 py-2.5 border-b border-zinc-800/80 bg-zinc-900/50 text-[11px] font-mono text-zinc-400">
                        <div class="flex items-center gap-2">
                            <span class="h-2 w-2 rounded-full" style="background-color: var(--accent);"></span>
                            <span>crediflow@api-v1 ~ $</span>
                        </div>
                        <span id="health-latency-pill" class="text-zinc-500">HTTP/1.1 · JSON</span>
                    </div>
                    <pre id="curl-sample" class="text-emerald-300 text-xs sm:text-sm p-4 overflow-x-auto font-mono">curl -H "Accept: application/json" -H "Authorization: Bearer &lt;TOKEN&gt;" {{ url('/api/v1/applications') }}</pre>
                    <div id="live-health-output" class="hidden border-t border-zinc-800/80 bg-black/50 p-4 font-mono text-xs text-sky-300 overflow-x-auto"></div>
                </div>
                <div id="copy-status" aria-live="polite" class="sr-only"></div>
            </div>

            {{-- Cinematic Final CTA Banner --}}
            <div class="reveal-up relative overflow-hidden rounded-3xl border border-zinc-800 bg-zinc-950 p-8 sm:p-14 text-center">
                <div class="aurora-orb absolute -top-24 left-1/2 h-72 w-[560px] rounded-full blur-[130px] pointer-events-none opacity-30"
                     style="background-color: var(--accent);" aria-hidden="true"></div>
                <span class="hud-bracket top-4 left-4 border-t-2 border-l-2 rounded-tl" aria-hidden="true"></span>
                <span class="hud-bracket top-4 right-4 border-t-2 border-r-2 rounded-tr" aria-hidden="true"></span>
                <span class="hud-bracket bottom-4 left-4 border-b-2 border-l-2 rounded-bl" aria-hidden="true"></span>
                <span class="hud-bracket bottom-4 right-4 border-b-2 border-r-2 rounded-br" aria-hidden="true"></span>

                <div class="relative z-10 max-w-2xl mx-auto">
                    <p class="text-xs font-mono uppercase tracking-widest mb-3" style="color: var(--accent);">
                        LISTO PARA DESPEGAR // 今すぐ開始
                    </p>
                    <h2 class="font-display text-3xl sm:text-5xl font-bold tracking-tight text-zinc-50 leading-tight">
                        Moderniza tu originación de microcréditos hoy.
                    </h2>
                    <p class="mt-4 text-sm sm:text-base text-zinc-300">
                        Crea tu cuenta en segundos, configura tus reglas de scoring y comienza a operar tu cartera con tecnología de nivel bancario.
                    </p>
                    <div class="mt-8 flex flex-wrap items-center justify-center gap-3.5">
                        <a href="{{ route('register') }}"
                           class="btn-cyber inline-flex items-center justify-center gap-2 min-h-[52px] px-8 rounded-xl text-sm font-bold text-zinc-950">
                            <span>Crear Cuenta Gratis</span>
                            <span aria-hidden="true">→</span>
                        </a>
                        <a href="{{ route('login') }}"
                           class="inline-flex items-center justify-center min-h-[52px] px-7 rounded-xl text-sm font-semibold bg-zinc-900 hover:bg-zinc-800 text-zinc-100 border border-zinc-700 transition">
                            Iniciar Sesión
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
<script>
    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    /* ---------------------------------------------------------------------
     * 1. Ryoku Live Energy Theme Switcher
     * ------------------------------------------------------------------ */
    const ryokuThemes = {
        jade:   { accent: '#10b981', rgb: '16, 185, 129',  soft: '#34d399', alt: '#38bdf8' },
        sakura: { accent: '#f43f5e', rgb: '244, 63, 94',   soft: '#fb7185', alt: '#f59e0b' },
        cyber:  { accent: '#38bdf8', rgb: '56, 189, 248',  soft: '#7dd3fc', alt: '#818cf8' },
        shogun: { accent: '#a855f7', rgb: '168, 85, 247',  soft: '#c084fc', alt: '#ec4899' }
    };

    function setRyokuTheme(key, clickedBtn) {
        const t = ryokuThemes[key];
        if (!t) return;
        const root = document.documentElement;
        root.style.setProperty('--accent', t.accent);
        root.style.setProperty('--accent-rgb', t.rgb);
        root.style.setProperty('--accent-soft', t.soft);
        root.style.setProperty('--accent-alt', t.alt);

        document.querySelectorAll('.theme-chip').forEach(btn => {
            btn.setAttribute('aria-pressed', btn === clickedBtn ? 'true' : 'false');
        });
    }

    /* ---------------------------------------------------------------------
     * 2. Hero Live Animated Origination Telemetry Stream
     * ------------------------------------------------------------------ */
    (function initLiveFeed() {
        const listEl = document.getElementById('live-feed-list');
        const opsEl = document.getElementById('hud-ops-sec');
        if (!listEl) return;

        const feedSamples = [
            { code: 'CF-2026-9482', action: 'Aprobación Automática · $850', tag: 'TIER A · 742', color: 'text-emerald-300 bg-emerald-500/15 border-emerald-500/30', ms: '84ms' },
            { code: 'TX-2026-4019', action: 'Desembolso Atómico · $1,200', tag: 'LIQUIDADO', color: 'text-sky-300 bg-sky-500/15 border-sky-500/30', ms: '62ms' },
            { code: 'CF-2026-9483', action: 'Verificación KYC · 3/3 Docs', tag: 'VERIFICADO', color: 'text-purple-300 bg-purple-500/15 border-purple-500/30', ms: '48ms' },
            { code: 'CF-2026-9484', action: 'Scoring Asíncrono · $600', tag: 'TIER A · 710', color: 'text-emerald-300 bg-emerald-500/15 border-emerald-500/30', ms: '91ms' },
            { code: 'CF-2026-9485', action: 'Revisión de Comité · $2,400', tag: 'TIER B · 590', color: 'text-amber-300 bg-amber-500/15 border-amber-500/30', ms: '77ms' },
            { code: 'TX-2026-4020', action: 'Desembolso Atómico · $500', tag: 'LIQUIDADO', color: 'text-sky-300 bg-sky-500/15 border-sky-500/30', ms: '55ms' }
        ];

        let cursor = 0;

        function renderItem(item, animate = true) {
            const row = document.createElement('div');
            row.className = (animate ? 'feed-item-enter ' : '') + 'flex items-center justify-between gap-3 p-3 rounded-xl bg-zinc-950/90 border border-zinc-800/90 text-xs';
            row.innerHTML = `
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <span class="font-mono text-[10px] text-zinc-400">${item.code}</span>
                        <span class="px-1.5 py-0.5 rounded text-[9px] font-mono font-semibold border ${item.color}">${item.tag}</span>
                    </div>
                    <div class="text-zinc-100 font-medium truncate mt-0.5">${item.action}</div>
                </div>
                <span class="font-mono text-[11px] text-zinc-400 shrink-0">${item.ms}</span>
            `;
            return row;
        }

        // Initial 3 rows
        for (let i = 0; i < 3; i++) {
            listEl.appendChild(renderItem(feedSamples[cursor % feedSamples.length], false));
            cursor++;
        }

        if (!prefersReducedMotion) {
            setInterval(() => {
                const next = feedSamples[cursor % feedSamples.length];
                cursor++;
                listEl.insertBefore(renderItem(next, true), listEl.firstChild);
                while (listEl.children.length > 3) {
                    listEl.removeChild(listEl.lastChild);
                }
                if (opsEl) {
                    const ops = 136 + Math.floor(Math.random() * 19);
                    opsEl.textContent = `${ops} ops/min`;
                }
            }, 2800);
        }
    })();

    /* ---------------------------------------------------------------------
     * 3. Anime / Sakura-Tech Interactive Particle Canvas (Hero)
     * ------------------------------------------------------------------ */
    (function initHeroCanvas() {
        const canvas = document.getElementById('ryoku-canvas');
        if (!canvas || prefersReducedMotion) return;
        const ctx = canvas.getContext('2d');
        let width = 0, height = 0;
        const mouse = { x: -9999, y: -9999 };
        const particles = [];
        const PARTICLE_COUNT = 58;

        function resize() {
            const rect = canvas.parentElement.getBoundingClientRect();
            width = canvas.width = rect.width;
            height = canvas.height = rect.height;
        }

        window.addEventListener('resize', resize, { passive: true });
        resize();

        for (let i = 0; i < PARTICLE_COUNT; i++) {
            const isPetal = i % 3 === 0;
            particles.push({
                x: Math.random() * width,
                y: Math.random() * height,
                vx: (Math.random() - 0.35) * 0.48,
                vy: isPetal ? (0.35 + Math.random() * 0.55) : (-0.15 - Math.random() * 0.35),
                size: isPetal ? (2.4 + Math.random() * 2.6) : (1.0 + Math.random() * 1.8),
                alpha: 0.22 + Math.random() * 0.52,
                angle: Math.random() * Math.PI * 2,
                spin: (Math.random() - 0.5) * 0.032,
                isPetal
            });
        }

        canvas.parentElement.addEventListener('mousemove', e => {
            const rect = canvas.getBoundingClientRect();
            mouse.x = e.clientX - rect.left;
            mouse.y = e.clientY - rect.top;
        }, { passive: true });

        canvas.parentElement.addEventListener('mouseleave', () => {
            mouse.x = -9999;
            mouse.y = -9999;
        });

        function draw() {
            ctx.clearRect(0, 0, width, height);
            const accentRgb = getComputedStyle(document.documentElement).getPropertyValue('--accent-rgb').trim() || '16, 185, 129';

            for (let i = 0; i < particles.length; i++) {
                const p = particles[i];
                p.x += p.vx;
                p.y += p.vy;
                p.angle += p.spin;

                const dx = p.x - mouse.x;
                const dy = p.y - mouse.y;
                const dist = Math.hypot(dx, dy);
                if (dist < 115 && dist > 1) {
                    p.x += (dx / dist) * 0.95;
                    p.y += (dy / dist) * 0.95;
                }

                if (p.x < -12) p.x = width + 12;
                if (p.x > width + 12) p.x = -12;
                if (p.y < -12) p.y = height + 12;
                if (p.y > height + 12) p.y = -12;

                if (p.isPetal) {
                    ctx.save();
                    ctx.translate(p.x, p.y);
                    ctx.rotate(p.angle);
                    ctx.fillStyle = `rgba(${accentRgb}, ${p.alpha * 0.9})`;
                    ctx.beginPath();
                    ctx.ellipse(0, 0, p.size * 1.5, p.size * 0.62, 0, 0, Math.PI * 2);
                    ctx.fill();
                    ctx.restore();
                } else {
                    ctx.fillStyle = `rgba(228, 228, 231, ${p.alpha})`;
                    ctx.beginPath();
                    ctx.arc(p.x, p.y, p.size, 0, Math.PI * 2);
                    ctx.fill();
                }

                for (let j = i + 1; j < particles.length; j++) {
                    const q = particles[j];
                    const d = Math.hypot(p.x - q.x, p.y - q.y);
                    if (d < 105) {
                        ctx.strokeStyle = `rgba(${accentRgb}, ${(1 - d / 105) * 0.14})`;
                        ctx.lineWidth = 0.7;
                        ctx.beginPath();
                        ctx.moveTo(p.x, p.y);
                        ctx.lineTo(q.x, q.y);
                        ctx.stroke();
                    }
                }
            }
            requestAnimationFrame(draw);
        }
        requestAnimationFrame(draw);
    })();

    /* ---------------------------------------------------------------------
     * 4. Spotlight Border + Subtle 3D Tilt Cards
     * ------------------------------------------------------------------ */
    (function initInteractiveCards() {
        document.querySelectorAll('.spotlight-card').forEach(card => {
            card.addEventListener('mousemove', e => {
                const rect = card.getBoundingClientRect();
                const x = e.clientX - rect.left;
                const y = e.clientY - rect.top;
                card.style.setProperty('--mx', `${x}px`);
                card.style.setProperty('--my', `${y}px`);

                if (!prefersReducedMotion && card.classList.contains('tilt-card')) {
                    const rx = ((y / rect.height) - 0.5) * -4.5;
                    const ry = ((x / rect.width) - 0.5) * 4.5;
                    card.style.transform = `perspective(900px) rotateX(${rx.toFixed(2)}deg) rotateY(${ry.toFixed(2)}deg) translateY(-2px)`;
                }
            });

            card.addEventListener('mouseleave', () => {
                if (card.classList.contains('tilt-card')) {
                    card.style.transform = '';
                }
            });
        });
    })();

    /* ---------------------------------------------------------------------
     * 5. Scroll Reveal, Progress Bar, HUD Rail, Count-Up & Scramble
     * ------------------------------------------------------------------ */
    (function initScrollMotion() {
        const progressEl = document.getElementById('scroll-progress');
        const sections = ['inicio', 'caracteristicas', 'experiencia', 'workflow', 'simulador', 'impacto', 'planes', 'faq', 'api']
            .map(id => document.getElementById(id))
            .filter(Boolean);
        const hudDots = document.querySelectorAll('[data-hud-target]');
        const backToTop = document.getElementById('back-to-top');

        function onScroll() {
            const docH = document.documentElement.scrollHeight - window.innerHeight;
            if (progressEl && docH > 0) {
                progressEl.style.width = `${Math.min(100, Math.max(0, (window.scrollY / docH) * 100))}%`;
            }

            if (backToTop) {
                const show = window.scrollY > 520;
                backToTop.classList.toggle('opacity-0', !show);
                backToTop.classList.toggle('pointer-events-none', !show);
            }

            let activeId = sections[0]?.id;
            const offset = window.scrollY + window.innerHeight * 0.35;
            sections.forEach(sec => {
                if (sec.offsetTop <= offset) activeId = sec.id;
            });

            hudDots.forEach(link => {
                const dot = link.querySelector('.hud-nav-dot');
                if (dot) dot.classList.toggle('active', link.getAttribute('data-hud-target') === activeId);
            });
        }

        window.addEventListener('scroll', onScroll, { passive: true });
        onScroll();

        const revealEls = document.querySelectorAll('.reveal-up');
        if (prefersReducedMotion || !('IntersectionObserver' in window)) {
            revealEls.forEach(el => el.classList.add('is-visible'));
        } else {
            const io = new IntersectionObserver(entries => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-visible');
                        io.unobserve(entry.target);
                    }
                });
            }, { threshold: 0.12 });
            revealEls.forEach(el => io.observe(el));
        }

        if (!prefersReducedMotion) {
            document.querySelectorAll('[data-count-to]').forEach(el => {
                const target = parseInt(el.getAttribute('data-count-to'), 10);
                if (isNaN(target) || target <= 0) return;
                const start = performance.now();
                function step(now) {
                    const t = Math.min(1, (now - start) / 900);
                    el.textContent = Math.round((1 - Math.pow(1 - t, 3)) * target);
                    if (t < 1) requestAnimationFrame(step);
                }
                requestAnimationFrame(step);
            });
        }

        const badge = document.getElementById('scramble-badge');
        if (badge && !prefersReducedMotion) {
            const finalStr = badge.getAttribute('data-final') || badge.textContent;
            const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789/·';
            let iter = 0;
            const timer = setInterval(() => {
                badge.textContent = finalStr
                    .split('')
                    .map((ch, idx) => (ch === ' ' || idx < iter) ? ch : chars[Math.floor(Math.random() * chars.length)])
                    .join('');
                iter += 1.4;
                if (iter >= finalStr.length) {
                    badge.textContent = finalStr;
                    clearInterval(timer);
                }
            }, 22);
        }

        const clockEl = document.getElementById('hero-clock');
        if (clockEl) {
            const updateClock = () => {
                clockEl.textContent = new Date().toLocaleTimeString('es-EC', { hour12: false });
            };
            updateClock();
            setInterval(updateClock, 1000);
        }
    })();

    /* ---------------------------------------------------------------------
     * 6. Workflow State Machine Explorer + Auto-Demo
     * ------------------------------------------------------------------ */
    const workflowOrder = ['submitted', 'scoring', 'under_review', 'approved', 'disbursed', 'rejected'];
    const workflowData = {
        submitted: {
            actor: 'ACTOR: API REST / Portal Web',
            title: 'Solicitud Recibida (submitted)',
            desc: 'La solicitud supera la validación de esquema, se asocia automáticamente a tu organización y dispara el motor asíncrono de evaluación de riesgo.',
            transitions: ['→ scoring', '→ under_review'],
            dotColor: '#10b981',
            json: '{\n  "event": "application.submitted",\n  "from": "draft",\n  "to": "submitted",\n  "queue_job": "EvaluateLoanRiskJob",\n  "isolation": "strict_tenant_scope"\n}'
        },
        scoring: {
            actor: 'ACTOR: Motor de Riesgo Asíncrono',
            title: 'Evaluación Automática (scoring)',
            desc: 'El motor analiza el score crediticio, calcula el ratio cuota/ingreso y evalúa los umbrales definidos por tu entidad.',
            transitions: ['→ approved', '→ under_review', '→ rejected'],
            dotColor: '#38bdf8',
            json: '{\n  "event": "application.scored",\n  "risk_score": 740,\n  "risk_tier": "A",\n  "next_state": "approved"\n}'
        },
        under_review: {
            actor: 'ACTOR: Analista de Crédito',
            title: 'Revisión Manual (under_review)',
            desc: 'Casos que superan el tope automático o requieren validación documental adicional ingresan a la mesa de análisis.',
            transitions: ['→ approved', '→ rejected'],
            dotColor: '#f59e0b',
            json: '{\n  "event": "application.under_review",\n  "documents_pending": 1,\n  "reviewer_required": true\n}'
        },
        approved: {
            actor: 'ACTOR: Motor / Comité de Crédito',
            title: 'Crédito Aprobado (approved)',
            desc: 'Condiciones financieras fijadas. El expediente queda listo para liberación atómica de fondos.',
            transitions: ['→ disbursed'],
            dotColor: '#34d399',
            json: '{\n  "event": "application.approved",\n  "docs_verified": true,\n  "ready_for_disbursement": true\n}'
        },
        disbursed: {
            actor: 'ACTOR: Tesorería / Desembolso Atómico',
            title: 'Desembolso Liquidado (disbursed)',
            desc: 'Fondos transferidos con protección anti-doble pago, referencia bancaria única y trazabilidad inmutable.',
            transitions: ['Estado Terminal'],
            dotColor: '#a855f7',
            json: '{\n  "event": "application.disbursed",\n  "status": "disbursed",\n  "disbursed_amount": 1200.00\n}'
        },
        rejected: {
            actor: 'ACTOR: Motor / Analista',
            title: 'Solicitud Rechazada (rejected)',
            desc: 'La solicitud no cumple la política de riesgo configurada. Se conserva la bitácora completa para auditoría.',
            transitions: ['Estado Terminal'],
            dotColor: '#f43f5e',
            json: '{\n  "event": "application.rejected",\n  "reason": "below_min_credit_score",\n  "audit_preserved": true\n}'
        }
    };

    let wfAutoplayTimer = null;
    let wfCurrentIndex = 0;

    function selectWorkflowState(stateId, stopAuto = false) {
        const data = workflowData[stateId];
        if (!data) return;
        if (stopAuto && wfAutoplayTimer) toggleWorkflowAutoplay();
        wfCurrentIndex = workflowOrder.indexOf(stateId);

        document.querySelectorAll('.wf-btn').forEach(btn => {
            const active = btn.getAttribute('data-wf-state') === stateId;
            btn.setAttribute('aria-pressed', active ? 'true' : 'false');
            btn.className = 'wf-btn min-h-[48px] px-3 rounded-xl text-xs font-mono font-semibold border transition-all duration-200 cursor-pointer flex items-center justify-center gap-1.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-400 ' +
                (active
                    ? 'bg-emerald-400 text-zinc-950 border-emerald-300 shadow-[0_0_20px_-4px_rgba(16,185,129,0.75)]'
                    : 'bg-zinc-950/90 text-zinc-300 border-zinc-800 hover:border-zinc-600 hover:text-white');
        });

        document.querySelectorAll('.wf-svg-dot').forEach(dot => {
            const active = dot.getAttribute('data-dot-state') === stateId;
            dot.setAttribute('fill', active ? data.dotColor : '#3f3f46');
            dot.setAttribute('r', active ? '7' : '5');
        });

        const detail = document.getElementById('wf-detail');
        if (detail) {
            detail.classList.remove('wf-panel-swap');
            void detail.offsetWidth;
            detail.classList.add('wf-panel-swap');
        }

        document.getElementById('wf-actor').textContent = data.actor;
        document.getElementById('wf-title').textContent = data.title;
        document.getElementById('wf-desc').textContent = data.desc;
        document.getElementById('wf-json').textContent = data.json;

        const transEl = document.getElementById('wf-transitions');
        transEl.innerHTML = data.transitions.map(t =>
            `<span class="px-2.5 py-1 rounded-lg text-xs font-mono bg-zinc-950 border border-zinc-800 text-emerald-300">${t}</span>`
        ).join('');
    }

    function toggleWorkflowAutoplay() {
        const label = document.getElementById('wf-autoplay-label');
        const dot = document.getElementById('wf-autoplay-dot');
        if (wfAutoplayTimer) {
            clearInterval(wfAutoplayTimer);
            wfAutoplayTimer = null;
            if (label) label.textContent = 'Auto-Demo: OFF';
            if (dot) dot.classList.remove('live-ping');
        } else {
            if (label) label.textContent = 'Auto-Demo: ON';
            if (dot) dot.classList.add('live-ping');
            wfAutoplayTimer = setInterval(() => {
                wfCurrentIndex = (wfCurrentIndex + 1) % workflowOrder.length;
                selectWorkflowState(workflowOrder[wfCurrentIndex], false);
            }, 2200);
        }
    }

    /* ---------------------------------------------------------------------
     * 7. Commercial Pricing Billing Cycle Toggle
     * ------------------------------------------------------------------ */
    function setBillingCycle(cycle) {
        const monthlyBtn = document.getElementById('bill-monthly-btn');
        const annualBtn = document.getElementById('bill-annual-btn');
        const isAnnual = cycle === 'annual';

        if (monthlyBtn && annualBtn) {
            monthlyBtn.setAttribute('aria-pressed', !isAnnual ? 'true' : 'false');
            annualBtn.setAttribute('aria-pressed', isAnnual ? 'true' : 'false');
            monthlyBtn.className = 'px-3.5 py-2 rounded-lg text-xs font-semibold transition cursor-pointer ' + (!isAnnual ? 'bg-zinc-800 text-white' : 'text-zinc-400 hover:text-white');
            annualBtn.className = 'px-3.5 py-2 rounded-lg text-xs font-semibold transition cursor-pointer ' + (isAnnual ? 'bg-zinc-800 text-white' : 'text-zinc-400 hover:text-white');
        }

        document.querySelectorAll('[data-price-monthly]').forEach(el => {
            el.textContent = isAnnual ? el.getAttribute('data-price-annual') : el.getAttribute('data-price-monthly');
        });
    }

    /* ---------------------------------------------------------------------
     * 8. API Copy & Live Health Ping
     * ------------------------------------------------------------------ */
    function copyCurlCommand() {
        const sample = document.getElementById('curl-sample');
        const btn = document.getElementById('copy-curl-btn');
        const status = document.getElementById('copy-status');
        if (!sample || !btn) return;
        navigator.clipboard?.writeText(sample.innerText);
        if (typeof showGlobalToast === 'function') {
            showGlobalToast('Copiado al portapapeles', 'Comando cURL listo para ejecutar en tu terminal.', 'success');
        }
        btn.textContent = '¡Copiado!';
        if (status) status.textContent = 'Comando cURL copiado al portapapeles.';
        setTimeout(() => {
            btn.textContent = 'Copiar cURL';
            if (status) status.textContent = '';
        }, 1800);
    }

    async function pingLiveHealth() {
        const out = document.getElementById('live-health-output');
        const pill = document.getElementById('health-latency-pill');
        const btn = document.getElementById('ping-health-btn');
        if (!out) return;

        out.classList.remove('hidden');
        out.textContent = '// Consultando GET /api/v1/health ...';
        if (btn) btn.disabled = true;

        const t0 = performance.now();
        try {
            const res = await fetch('/api/v1/health', { headers: { 'Accept': 'application/json' } });
            const json = await res.json();
            const ms = Math.round(performance.now() - t0);
            out.textContent = JSON.stringify(json, null, 2);
            if (pill) {
                pill.textContent = `HTTP ${res.status} · ${ms} ms`;
                pill.className = 'text-emerald-400 font-semibold';
            }
        } catch (err) {
            out.textContent = '// Error al consultar /api/v1/health: ' + err.message;
            if (pill) {
                pill.textContent = 'ERROR';
                pill.className = 'text-rose-400 font-semibold';
            }
        } finally {
            if (btn) btn.disabled = false;
        }
    }

    /* ---------------------------------------------------------------------
     * 9. Interactive Scoring Simulator + Radial SVG Gauge
     * ------------------------------------------------------------------ */
    (function initSimulator() {
        const amountEl = document.getElementById('sim-amount');
        const scoreEl = document.getElementById('sim-score');
        const termEl = document.getElementById('sim-term');
        const gaugeArc = document.getElementById('sim-gauge-arc');
        const gaugeNum = document.getElementById('sim-gauge-num');
        const CIRCUMFERENCE = 2 * Math.PI * 36;
        if (!amountEl || !scoreEl || !termEl) return;

        function recalculate() {
            const amount = Number(amountEl.value);
            const score = Number(scoreEl.value);
            const term = Number(termEl.value);

            document.getElementById('sim-amount-label').textContent = `$${amount.toLocaleString('en-US')}`;
            document.getElementById('sim-score-label').textContent = `${score} pts`;
            document.getElementById('sim-term-label').textContent = `${term} meses`;

            let rate = 24.0;
            let decision = 'Revisión Manual';
            let badge = 'Riesgo Medio · Tier B';
            let gaugeColor = '#fbbf24';
            let badgeClass = 'self-start sm:self-center px-3 py-1.5 rounded-lg text-xs font-bold bg-amber-500/15 text-amber-300 border border-amber-500/30 transition-colors duration-300';
            let decisionClass = 'font-display text-2xl sm:text-3xl font-bold text-amber-300 mt-0.5 transition-colors duration-300';

            if (score < 500) {
                rate = 34.0;
                decision = 'Rechazo Automático';
                badge = 'Riesgo Alto · Tier C';
                gaugeColor = '#fb7185';
                badgeClass = 'self-start sm:self-center px-3 py-1.5 rounded-lg text-xs font-bold bg-rose-500/15 text-rose-300 border border-rose-500/30 transition-colors duration-300';
                decisionClass = 'font-display text-2xl sm:text-3xl font-bold text-rose-300 mt-0.5 transition-colors duration-300';
            } else if (score >= 650 && amount <= 1500) {
                rate = 18.5;
                decision = 'Aprobación Automática';
                badge = 'Riesgo Bajo · Tier A';
                gaugeColor = '#34d399';
                badgeClass = 'self-start sm:self-center px-3 py-1.5 rounded-lg text-xs font-bold bg-emerald-500/15 text-emerald-300 border border-emerald-500/30 transition-colors duration-300';
                decisionClass = 'font-display text-2xl sm:text-3xl font-bold text-emerald-300 mt-0.5 transition-colors duration-300';
            }

            if (gaugeArc && gaugeNum) {
                const ratio = Math.min(1, Math.max(0.05, (score - 300) / 550));
                gaugeArc.style.strokeDashoffset = (CIRCUMFERENCE * (1 - ratio)).toFixed(2);
                gaugeArc.setAttribute('stroke', gaugeColor);
                gaugeNum.textContent = score;
            }

            const monthlyRate = (rate / 100) / 12;
            const installment = (amount * monthlyRate) / (1 - Math.pow(1 + monthlyRate, -term));
            const total = installment * term;
            const capPct = Math.min(100, Math.max(0, (amount / total) * 100));
            const intPct = 100 - capPct;

            document.getElementById('sim-decision').textContent = decision;
            document.getElementById('sim-decision').className = decisionClass;
            document.getElementById('sim-badge').textContent = badge;
            document.getElementById('sim-badge').className = badgeClass;
            document.getElementById('sim-installment').textContent = `$${installment.toFixed(2)}`;
            document.getElementById('sim-rate').textContent = `${rate.toFixed(1)}%`;
            document.getElementById('sim-total').textContent = `$${total.toFixed(2)}`;
            document.getElementById('sim-cap-pct').textContent = `Capital: ${capPct.toFixed(1)}%`;
            document.getElementById('sim-int-pct').textContent = `Interés: ${intPct.toFixed(1)}%`;
            document.getElementById('sim-cap-bar').style.width = `${capPct.toFixed(1)}%`;
            document.getElementById('sim-int-bar').style.width = `${intPct.toFixed(1)}%`;

            document.querySelectorAll('.sim-policy-match').forEach(card => {
                const minScore = Number(card.getAttribute('data-min-score'));
                const maxAmount = Number(card.getAttribute('data-max-amount'));
                const statusEl = card.querySelector('.sim-match-status');
                if (score < minScore) {
                    statusEl.textContent = `✕ Score < ${minScore} pts`;
                    statusEl.className = 'sim-match-status font-mono text-[11px] text-rose-300 mt-1';
                    card.style.borderColor = 'rgba(244, 63, 94, 0.35)';
                } else if (amount <= maxAmount) {
                    statusEl.textContent = '✓ Auto-aprobable';
                    statusEl.className = 'sim-match-status font-mono text-[11px] text-emerald-300 mt-1';
                    card.style.borderColor = 'rgba(16, 185, 129, 0.4)';
                } else {
                    statusEl.textContent = `! Revisión (>$${maxAmount})`;
                    statusEl.className = 'sim-match-status font-mono text-[11px] text-amber-300 mt-1';
                    card.style.borderColor = 'rgba(245, 158, 11, 0.35)';
                }
            });
        }

        [amountEl, scoreEl, termEl].forEach(el => el.addEventListener('input', recalculate));
        recalculate();
    })();

    /* ---------------------------------------------------------------------
     * 10. Dual Experience Showcase Switcher, FAQ Accordion & Cursor Aura
     * ------------------------------------------------------------------ */
    function switchShowcase(tab) {
        const isClient = tab === 'client';
        document.getElementById('exp-panel-client')?.classList.toggle('hidden', !isClient);
        document.getElementById('exp-panel-staff')?.classList.toggle('hidden', isClient);

        const activeCls = 'px-4 py-2 rounded-lg text-xs font-semibold bg-zinc-800 text-white border border-emerald-400/50 transition cursor-pointer';
        const idleCls = 'px-4 py-2 rounded-lg text-xs font-semibold text-zinc-400 hover:text-white border border-transparent transition cursor-pointer';
        const btnC = document.getElementById('exp-tab-client');
        const btnS = document.getElementById('exp-tab-staff');
        if (btnC && btnS) {
            btnC.setAttribute('aria-selected', isClient ? 'true' : 'false');
            btnS.setAttribute('aria-selected', !isClient ? 'true' : 'false');
            btnC.className = isClient ? activeCls : idleCls;
            btnS.className = !isClient ? activeCls : idleCls;
        }
    }

    function toggleFaq(btn) {
        const item = btn.closest('.faq-item');
        if (!item) return;
        const isOpen = item.getAttribute('data-open') === 'true';
        document.querySelectorAll('.faq-item').forEach(el => el.setAttribute('data-open', 'false'));
        if (!isOpen) item.setAttribute('data-open', 'true');
    }

    (function initCursorAura() {
        const aura = document.getElementById('cursor-aura');
        if (!aura || prefersReducedMotion) return;
        let tx = -400, ty = -400, cx = -400, cy = -400;

        window.addEventListener('mousemove', e => {
            tx = e.clientX;
            ty = e.clientY;
            aura.style.opacity = '1';
        }, { passive: true });

        document.addEventListener('mouseleave', () => { aura.style.opacity = '0'; });

        function tick() {
            cx += (tx - cx) * 0.12;
            cy += (ty - cy) * 0.12;
            aura.style.transform = `translate3d(${cx}px, ${cy}px, 0) translate(-50%, -50%)`;
            requestAnimationFrame(tick);
        }
        requestAnimationFrame(tick);
    })();
</script>
@endpush
