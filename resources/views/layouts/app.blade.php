<!DOCTYPE html>
<html lang="es" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'CrediFlow — Motor Multi-Tenant de Microcréditos')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                        mono: ['JetBrains Mono', 'ui-monospace', 'SFMono-Regular', 'monospace'],
                    }
                }
            }
        }
    </script>
    <style>
        .bg-ryoku-grid {
            background-image:
                linear-gradient(to right, rgba(255, 255, 255, 0.03) 1px, transparent 1px),
                linear-gradient(to bottom, rgba(255, 255, 255, 0.03) 1px, transparent 1px);
            background-size: 40px 40px;
        }
        .ryoku-card {
            position: relative;
            background: linear-gradient(180deg, rgba(24, 24, 27, 0.92) 0%, rgba(15, 15, 18, 0.96) 100%);
            border: 1px solid rgba(63, 63, 70, 0.65);
            box-shadow: inset 0 1px 0 0 rgba(255, 255, 255, 0.05);
        }
        .ryoku-card:hover {
            border-color: rgba(52, 211, 153, 0.4);
        }
        .tabular-nums { font-variant-numeric: tabular-nums; }
        @keyframes cfToastIn {
            from { opacity: 0; transform: translateX(32px) scale(0.96); }
            to { opacity: 1; transform: translateX(0) scale(1); }
        }
        @keyframes cfToastBar {
            from { width: 100%; }
            to { width: 0%; }
        }
        .cf-toast { animation: cfToastIn 0.4s cubic-bezier(0.16, 1, 0.3, 1) forwards; }
        .cf-toast-bar { animation: cfToastBar 4.8s linear forwards; }

        /* Unified Dark Ryoku Theme for Staff Workspace (matches /mi-cuenta aesthetic) */
        .workspace-dark .bg-white {
            background: linear-gradient(180deg, rgba(20, 22, 29, 0.94) 0%, rgba(12, 13, 18, 0.98) 100%) !important;
            box-shadow: inset 0 1px 0 0 rgba(255, 255, 255, 0.05), 0 18px 40px -24px rgba(0, 0, 0, 0.85);
        }
        .workspace-dark .bg-slate-50,
        .workspace-dark .bg-zinc-50,
        .workspace-dark .bg-slate-100,
        .workspace-dark .bg-zinc-100 {
            background-color: rgba(10, 12, 18, 0.88) !important;
        }
        .workspace-dark .hover\:bg-slate-50:hover,
        .workspace-dark .hover\:bg-zinc-50:hover,
        .workspace-dark .hover\:bg-zinc-50\/70:hover,
        .workspace-dark .hover\:bg-slate-50\/70:hover,
        .workspace-dark .hover\:bg-zinc-200:hover,
        .workspace-dark .hover\:bg-slate-100:hover {
            background-color: rgba(39, 39, 42, 0.6) !important;
        }
        .workspace-dark .border-slate-200,
        .workspace-dark .border-zinc-200,
        .workspace-dark .border-zinc-200\/90,
        .workspace-dark .border-zinc-200\/80,
        .workspace-dark .border-slate-300,
        .workspace-dark .border-zinc-300,
        .workspace-dark .border-slate-100,
        .workspace-dark .border-zinc-100 {
            border-color: rgba(63, 63, 70, 0.6) !important;
        }
        .workspace-dark .divide-slate-100 > :not([hidden]) ~ :not([hidden]),
        .workspace-dark .divide-zinc-100 > :not([hidden]) ~ :not([hidden]),
        .workspace-dark .divide-slate-200 > :not([hidden]) ~ :not([hidden]) {
            border-color: rgba(39, 39, 42, 0.75) !important;
        }
        .workspace-dark .text-slate-900,
        .workspace-dark .text-zinc-900,
        .workspace-dark .text-slate-800,
        .workspace-dark .text-zinc-800 {
            color: #f4f4f5 !important;
        }
        .workspace-dark .text-slate-700,
        .workspace-dark .text-zinc-700 {
            color: #d4d4d8 !important;
        }
        .workspace-dark .text-slate-600,
        .workspace-dark .text-zinc-600,
        .workspace-dark .text-slate-500,
        .workspace-dark .text-zinc-500 {
            color: #a1a1aa !important;
        }
        .workspace-dark .text-emerald-700,
        .workspace-dark .text-emerald-800 {
            color: #34d399 !important;
        }
        .workspace-dark .bg-emerald-50 {
            background-color: rgba(16, 185, 129, 0.14) !important;
            border-color: rgba(16, 185, 129, 0.35) !important;
        }
        .workspace-dark .bg-rose-50 {
            background-color: rgba(244, 63, 94, 0.14) !important;
            border-color: rgba(244, 63, 94, 0.35) !important;
        }
        .workspace-dark .text-rose-700,
        .workspace-dark .text-rose-800 {
            color: #fda4af !important;
        }
        .workspace-dark input:not([type="checkbox"]):not([type="radio"]):not([type="color"]),
        .workspace-dark select,
        .workspace-dark textarea {
            background-color: #090b10 !important;
            border-color: rgba(63, 63, 70, 0.85) !important;
            color: #f4f4f5 !important;
        }
        .workspace-dark input::placeholder,
        .workspace-dark textarea::placeholder {
            color: #71717a !important;
        }
        .workspace-dark thead {
            background-color: #0d1018 !important;
            border-bottom: 1px solid rgba(63, 63, 70, 0.7) !important;
        }
        .workspace-dark thead th {
            color: #9ca3af !important;
            font-family: 'JetBrains Mono', ui-monospace, monospace;
            font-size: 11px !important;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            padding-top: 0.9rem !important;
            padding-bottom: 0.9rem !important;
        }
        .workspace-dark tbody {
            background-color: transparent !important;
        }
        .workspace-dark tbody tr {
            border-bottom: 1px solid rgba(39, 39, 42, 0.65) !important;
            transition: background-color 160ms ease !important;
        }
        .workspace-dark tbody tr:last-child {
            border-bottom: none !important;
        }
        .workspace-dark tbody tr:hover {
            background-color: rgba(255, 255, 255, 0.035) !important;
        }
        .workspace-dark .bg-slate-50\/90,
        .workspace-dark .bg-slate-50\/70 {
            background-color: #0d1018 !important;
        }
        .workspace-dark .border-slate-200\/90 {
            border-color: rgba(63, 63, 70, 0.6) !important;
        }
        .workspace-dark .bg-slate-900 {
            background-color: #10b981 !important;
            color: #09090b !important;
        }
        .workspace-dark .hover\:bg-slate-900:hover {
            background-color: #10b981 !important;
            color: #09090b !important;
        }
        .workspace-dark nav[role="navigation"] a,
        .workspace-dark nav[role="navigation"] span[aria-disabled="true"] span,
        .workspace-dark nav[role="navigation"] span[aria-current="page"] span {
            background-color: #0e1118 !important;
            border-color: rgba(63, 63, 70, 0.7) !important;
            color: #d4d4d8 !important;
        }
        .workspace-dark nav[role="navigation"] span[aria-current="page"] span {
            background-color: rgba(16, 185, 129, 0.2) !important;
            border-color: rgba(16, 185, 129, 0.5) !important;
            color: #34d399 !important;
        }
        .workspace-dark nav[role="navigation"] a:hover {
            background-color: #181c26 !important;
            color: #ffffff !important;
        }
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation-duration: 0.01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: 0.01ms !important;
                scroll-behavior: auto !important;
            }
        }
    </style>
    @stack('styles')
</head>
@php
    $accentColor = $currentTenant?->primary_color ?? '#10b981';
    $inTenant = isset($currentTenant);
    $isLanding = ! $inTenant;
    $authUser = auth()->user();
    $renderLatencyMs = isset($requestStartedAt)
        ? round((microtime(true) - $requestStartedAt) * 1000, 2)
        : null;
@endphp
<body class="bg-[#06070b] text-zinc-100 min-h-screen flex flex-col antialiased selection:bg-emerald-500/25 selection:text-emerald-200">

{{-- Global Floating Toast Container --}}
<div id="cf-toast-stack" aria-live="polite" class="fixed top-4 right-4 z-[70] flex flex-col gap-2.5 w-[calc(100vw-2rem)] max-w-sm pointer-events-none"></div>

{{-- WCAG 2.4.1 Skip Link --}}
<a href="#main-content"
   class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:px-4 focus:py-2.5 focus:rounded-xl focus:bg-emerald-400 focus:text-zinc-950 focus:font-bold focus:text-sm focus:shadow-lg focus:outline-none">
    Saltar al contenido principal
</a>

@if($inTenant)
    {{-- =====================================================================
         WORKSPACE MODE — MODERN DARK SIDEBAR + CLEAN CONTENT SHELL
    ===================================================================== --}}
    <div class="flex min-h-screen w-full">
        {{-- Mobile Sidebar Backdrop --}}
        <div id="sidebar-backdrop"
             onclick="closeWorkspaceSidebar()"
             class="hidden fixed inset-0 z-40 bg-zinc-950/70 backdrop-blur-xs lg:hidden"
             aria-hidden="true"></div>

        {{-- Left Sidebar --}}
        <aside id="workspace-sidebar"
               aria-label="Navegación del workspace"
               class="fixed inset-y-0 left-0 z-50 w-[268px] bg-[#0b0d13] text-zinc-200 border-r border-zinc-800/90 flex flex-col transform -translate-x-full lg:translate-x-0 transition-transform duration-200 ease-out">

            {{-- Brand + Close Mobile --}}
            <div class="h-16 px-4 flex items-center justify-between border-b border-zinc-800/80 shrink-0">
                <a href="{{ route('portal') }}" class="inline-flex items-center gap-2.5 font-bold text-base tracking-tight text-zinc-50">
                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-500/15 border border-emerald-500/35 text-emerald-300" aria-hidden="true">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 2L2 7l10 5 10-5-10-5z"/>
                            <path d="M2 17l10 5 10-5"/>
                            <path d="M2 12l10 5 10-5"/>
                        </svg>
                    </span>
                    <span>CrediFlow</span>
                    <span class="px-1.5 py-0.5 rounded text-[10px] font-mono bg-zinc-900 text-emerald-300 border border-zinc-800">SAAS</span>
                </a>
                <button type="button"
                        onclick="closeWorkspaceSidebar()"
                        aria-label="Cerrar menú lateral"
                        class="lg:hidden h-8 w-8 rounded-lg inline-flex items-center justify-center text-zinc-400 hover:text-white hover:bg-zinc-800 cursor-pointer">
                    ✕
                </button>
            </div>

            {{-- Active Tenant Switcher Card --}}
            <div class="p-3.5 border-b border-zinc-800/80 shrink-0">
                <div class="relative" id="tenant-dropdown-wrapper">
                    <button type="button"
                            id="tenant-dropdown-btn"
                            onclick="toggleTenantDropdown()"
                            aria-expanded="false"
                            aria-controls="tenant-dropdown-menu"
                            class="w-full flex items-center justify-between gap-2.5 p-2.5 rounded-xl bg-zinc-900/90 hover:bg-zinc-800/90 border border-zinc-800 transition cursor-pointer text-left">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <span class="h-9 w-9 rounded-lg flex items-center justify-center text-xs font-bold text-white shrink-0 shadow-sm"
                                  style="background-color: {{ $accentColor }}; box-shadow: 0 0 16px -4px {{ $accentColor }};">
                                {{ strtoupper(substr($currentTenant->name, 0, 2)) }}
                            </span>
                            <div class="min-w-0">
                                <div class="text-xs font-bold text-zinc-100 truncate">{{ $currentTenant->name }}</div>
                                <div class="text-[10px] font-mono text-zinc-400 truncate">{{ $currentTenant->slug }}</div>
                            </div>
                        </div>
                        <svg class="w-4 h-4 text-zinc-400 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd"/>
                        </svg>
                    </button>

                    @if(isset($allTenants) && $allTenants->isNotEmpty())
                        <div id="tenant-dropdown-menu"
                             role="menu"
                             class="hidden absolute left-0 right-0 mt-2 rounded-xl bg-zinc-900 border border-zinc-700 shadow-2xl p-1.5 z-50 space-y-1">
                            <div class="px-2.5 py-1 text-[10px] font-mono uppercase tracking-wider text-zinc-400">Cambiar Entidad</div>
                            @foreach($allTenants as $item)
                                <a href="{{ route('tenant.dashboard', $item) }}"
                                   role="menuitem"
                                   class="flex items-center justify-between gap-2 px-2.5 py-2 rounded-lg text-xs transition {{ $currentTenant->id === $item->id ? 'bg-zinc-800 text-white font-semibold' : 'text-zinc-300 hover:bg-zinc-800/60' }}">
                                    <div class="flex items-center gap-2 min-w-0">
                                        <span class="h-2 w-2 rounded-full shrink-0" style="background-color: {{ $item->primary_color }}"></span>
                                        <span class="truncate">{{ $item->name }}</span>
                                    </div>
                                    @if($currentTenant->id === $item->id)
                                        <span class="text-[10px] font-mono text-emerald-300">●</span>
                                    @endif
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            {{-- Scrollable Sidebar Menu --}}
            <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-6">
                {{-- Group 1: Operación --}}
                <div>
                    <div class="px-3 mb-2 text-[10px] font-mono uppercase tracking-widest text-zinc-500">Operación</div>
                    <div class="space-y-1">
                        <a href="{{ route('tenant.dashboard', $currentTenant) }}"
                           @if(request()->routeIs('tenant.dashboard')) aria-current="page" @endif
                           class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold transition {{ request()->routeIs('tenant.dashboard') ? 'bg-zinc-800/95 text-white shadow-xs' : 'text-zinc-400 hover:text-zinc-100 hover:bg-zinc-900' }}"
                           style="{{ request()->routeIs('tenant.dashboard') ? 'border-left: 3px solid ' . $accentColor : '' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                            <span>Panel y Cartera</span>
                        </a>

                        <a href="{{ route('tenant.applications.create', $currentTenant) }}"
                           @if(request()->routeIs('tenant.applications.create')) aria-current="page" @endif
                           class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold transition {{ request()->routeIs('tenant.applications.create') ? 'bg-zinc-800/95 text-white shadow-xs' : 'text-zinc-400 hover:text-zinc-100 hover:bg-zinc-900' }}"
                           style="{{ request()->routeIs('tenant.applications.create') ? 'border-left: 3px solid ' . $accentColor : '' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                            <span>Nueva Solicitud</span>
                        </a>

                        <a href="{{ route('tenant.applicants.index', $currentTenant) }}"
                           @if(request()->routeIs('tenant.applicants.*')) aria-current="page" @endif
                           class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold transition {{ request()->routeIs('tenant.applicants.*') ? 'bg-zinc-800/95 text-white shadow-xs' : 'text-zinc-400 hover:text-zinc-100 hover:bg-zinc-900' }}"
                           style="{{ request()->routeIs('tenant.applicants.*') ? 'border-left: 3px solid ' . $accentColor : '' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            <span>Clientes</span>
                        </a>
                    </div>
                </div>

                {{-- Group 2: Configuración --}}
                <div>
                    <div class="px-3 mb-2 text-[10px] font-mono uppercase tracking-widest text-zinc-500">Configuración</div>
                    <div class="space-y-1">
                        <a href="{{ route('tenant.products.index', $currentTenant) }}"
                           @if(request()->routeIs('tenant.products.*')) aria-current="page" @endif
                           class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold transition {{ request()->routeIs('tenant.products.*') ? 'bg-zinc-800/95 text-white shadow-xs' : 'text-zinc-400 hover:text-zinc-100 hover:bg-zinc-900' }}"
                           style="{{ request()->routeIs('tenant.products.*') ? 'border-left: 3px solid ' . $accentColor : '' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                            <span>Productos de Crédito</span>
                        </a>

                        @if($authUser?->isAdmin())
                            <a href="{{ route('tenant.users.index', $currentTenant) }}"
                               @if(request()->routeIs('tenant.users.*')) aria-current="page" @endif
                               class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold transition {{ request()->routeIs('tenant.users.*') ? 'bg-zinc-800/95 text-white shadow-xs' : 'text-zinc-400 hover:text-zinc-100 hover:bg-zinc-900' }}"
                               style="{{ request()->routeIs('tenant.users.*') ? 'border-left: 3px solid ' . $accentColor : '' }}">
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                                <span>Equipo y Roles</span>
                            </a>

                            <a href="{{ route('tenant.settings.edit', $currentTenant) }}"
                               @if(request()->routeIs('tenant.settings.*')) aria-current="page" @endif
                               class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold transition {{ request()->routeIs('tenant.settings.*') ? 'bg-zinc-800/95 text-white shadow-xs' : 'text-zinc-400 hover:text-zinc-100 hover:bg-zinc-900' }}"
                               style="{{ request()->routeIs('tenant.settings.*') ? 'border-left: 3px solid ' . $accentColor : '' }}">
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                <span>Ajustes White-Label</span>
                            </a>
                        @endif

                        <a href="{{ route('tenant.export', $currentTenant) }}"
                           class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold text-zinc-400 hover:text-zinc-100 hover:bg-zinc-900 transition">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                            <span>Exportar Cartera CSV</span>
                        </a>
                    </div>
                </div>

                {{-- Group 3: Accesos --}}
                <div>
                    <div class="px-3 mb-2 text-[10px] font-mono uppercase tracking-widest text-zinc-500">Accesos</div>
                    <div class="space-y-1">
                        <a href="{{ route('public.apply') }}"
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-medium text-zinc-400 hover:text-zinc-100 hover:bg-zinc-900 transition">
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-400"></span>
                            <span>Formulario Público</span>
                        </a>
                        <a href="{{ route('portal') }}"
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-medium text-zinc-400 hover:text-zinc-100 hover:bg-zinc-900 transition">
                            <span class="h-1.5 w-1.5 rounded-full bg-zinc-500"></span>
                            <span>Landing Comercial</span>
                        </a>
                        <a href="{{ route('api.docs') }}"
                           class="flex items-center justify-between px-3 py-2 rounded-xl text-xs font-mono text-emerald-300 hover:bg-zinc-900 transition">
                            <span>API Docs / Swagger</span>
                            <span>↗</span>
                        </a>
                        <a href="/api/v1/health" target="_blank" rel="noopener noreferrer"
                           class="flex items-center justify-between px-3 py-2 rounded-xl text-xs font-mono text-zinc-400 hover:text-emerald-300 hover:bg-zinc-900 transition">
                            <span>API Health</span>
                            <span>↗</span>
                        </a>
                    </div>
                </div>
            </nav>

            {{-- Sidebar Footer: User Profile + Logout + Ctrl+K --}}
            <div class="p-3.5 border-t border-zinc-800/80 space-y-2.5 shrink-0 bg-zinc-950/60">
                <button type="button"
                        id="cmd-open-btn"
                        onclick="openCommandPalette()"
                        class="w-full flex items-center justify-between px-3 py-2 rounded-xl text-xs bg-zinc-900 hover:bg-zinc-800 border border-zinc-800 text-zinc-400 hover:text-zinc-100 transition cursor-pointer">
                    <span class="inline-flex items-center gap-2">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                        <span>Búsqueda rápida</span>
                    </span>
                    <kbd class="px-1.5 py-0.5 rounded bg-zinc-950 border border-zinc-700 text-[10px] font-mono">Ctrl K</kbd>
                </button>

                @auth
                    <div class="flex items-center justify-between gap-2 p-2.5 rounded-xl bg-zinc-900/90 border border-zinc-800">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <span class="h-8 w-8 rounded-lg bg-emerald-500/20 border border-emerald-500/35 text-emerald-300 text-xs font-bold flex items-center justify-center shrink-0">
                                {{ strtoupper(substr($authUser->name, 0, 2)) }}
                            </span>
                            <div class="min-w-0">
                                <div class="text-xs font-semibold text-zinc-100 truncate">{{ $authUser->name }}</div>
                                <div class="text-[10px] font-mono uppercase text-emerald-400">{{ $authUser->role?->value ?? 'user' }}</div>
                            </div>
                        </div>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit"
                                    title="Cerrar sesión"
                                    class="px-2.5 py-1.5 rounded-lg text-[11px] font-semibold bg-zinc-800 hover:bg-rose-950 hover:text-rose-300 text-zinc-300 border border-zinc-700 transition cursor-pointer">
                                Salir
                            </button>
                        </form>
                    </div>
                @else
                    <a href="{{ route('login') }}"
                       class="w-full inline-flex items-center justify-center min-h-[40px] px-3 rounded-xl text-xs font-bold bg-emerald-400 hover:bg-emerald-300 text-zinc-950 transition">
                        Iniciar Sesión
                    </a>
                @endauth
            </div>
        </aside>

        {{-- Right Main Workspace Area (Unified Dark Ryoku Obsidian) --}}
        <div class="workspace-dark flex-1 flex flex-col min-w-0 lg:pl-[268px] bg-[#06070b] bg-ryoku-grid">
            {{-- Slim Minimal Dark Utility Bar --}}
            <div class="sticky top-0 z-30 h-14 px-4 sm:px-6 lg:px-8 bg-[#06070b]/85 backdrop-blur-md border-b border-zinc-800/80 flex items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <button type="button"
                            onclick="openWorkspaceSidebar()"
                            aria-label="Abrir menú lateral"
                            class="lg:hidden h-9 w-9 rounded-lg border border-zinc-800 inline-flex items-center justify-center text-zinc-200 hover:bg-zinc-900 cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    </button>
                    @php
                        $sectionTitle = match (true) {
                            request()->routeIs('tenant.dashboard') => 'Panel y Cartera',
                            request()->routeIs('tenant.applications.create') => 'Nueva Solicitud',
                            request()->routeIs('tenant.applications.show') => 'Expediente de Crédito',
                            request()->routeIs('tenant.applicants.*') => 'Clientes',
                            request()->routeIs('tenant.products.*') => 'Productos de Crédito',
                            request()->routeIs('tenant.users.*') => 'Equipo y Roles',
                            request()->routeIs('tenant.settings.*') => 'Ajustes White-Label',
                            default => 'Workspace',
                        };
                    @endphp
                    <div class="flex items-center gap-2 text-xs text-zinc-400 truncate">
                        <span class="h-2 w-2 rounded-full shrink-0" style="background-color: {{ $accentColor }}; box-shadow: 0 0 10px {{ $accentColor }};"></span>
                        <span class="font-semibold text-zinc-100 truncate">{{ $currentTenant->name }}</span>
                        <span class="text-zinc-600">/</span>
                        <span class="font-medium text-zinc-300 truncate">{{ $sectionTitle }}</span>
                    </div>
                </div>
                <div class="flex items-center gap-2.5 text-[11px] font-mono text-zinc-400 shrink-0">
                    @auth
                        @php
                            $staffNotifs = $authUser->appNotifications()->take(6)->get();
                            $staffUnread = $staffNotifs->whereNull('read_at')->count();
                        @endphp
                        <div class="relative" id="notif-bell-wrapper">
                            <button type="button"
                                    onclick="document.getElementById('notif-dropdown').classList.toggle('hidden')"
                                    aria-label="Notificaciones"
                                    class="relative h-8 w-8 rounded-lg bg-zinc-900 hover:bg-zinc-800 border border-zinc-800 inline-flex items-center justify-center text-zinc-300 cursor-pointer">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                                @if($staffUnread > 0)
                                    <span class="absolute -top-1 -right-1 h-4 min-w-[16px] px-1 rounded-full bg-emerald-400 text-zinc-950 text-[9px] font-bold flex items-center justify-center">{{ $staffUnread }}</span>
                                @endif
                            </button>
                            <div id="notif-dropdown" class="hidden absolute right-0 mt-2 w-80 rounded-2xl bg-[#0c0e14] border border-zinc-700 shadow-2xl p-3 z-50 font-sans">
                                <div class="flex items-center justify-between pb-2 mb-2 border-b border-zinc-800">
                                    <span class="text-xs font-bold text-zinc-100">Notificaciones</span>
                                    @if($staffUnread > 0)
                                        <form method="POST" action="{{ route('notifications.read') }}">
                                            @csrf
                                            <button type="submit" class="text-[11px] text-emerald-300 hover:text-emerald-200 cursor-pointer">Marcar leídas</button>
                                        </form>
                                    @endif
                                </div>
                                <div class="space-y-2 max-h-64 overflow-y-auto">
                                    @forelse($staffNotifs as $nf)
                                        <a href="{{ $nf->action_url ?: '#' }}" class="block p-2.5 rounded-xl border text-xs transition {{ $nf->read_at ? 'bg-zinc-950/60 border-zinc-800/80 text-zinc-400' : 'bg-zinc-900 border-emerald-500/35 text-zinc-100' }}">
                                            <div class="font-semibold">{{ $nf->title }}</div>
                                            <div class="text-[11px] opacity-80 mt-0.5">{{ $nf->message }}</div>
                                        </a>
                                    @empty
                                        <div class="text-xs text-zinc-500 py-4 text-center">Sin notificaciones recientes.</div>
                                    @endforelse
                                </div>
                            </div>
                        </div>
                    @endauth
                    @if($renderLatencyMs !== null)
                        <span class="hidden sm:inline-flex px-2 py-0.5 rounded-md bg-zinc-900 border border-zinc-800 text-zinc-300">{{ $renderLatencyMs }} ms</span>
                    @endif
                    <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md bg-emerald-500/15 border border-emerald-500/30 text-emerald-300">
                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-400"></span>
                        En línea
                    </span>
                </div>
            </div>

            <main id="main-content" tabindex="-1" class="flex-1 w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-7 focus:outline-none">
                @if(session('success'))
                    <div id="flash-success" role="status" class="mb-6 rounded-xl border border-emerald-500/40 bg-emerald-950/60 px-4 py-3 text-sm text-emerald-200 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-2.5">
                            <span class="inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-emerald-500 text-zinc-950 text-xs font-bold" aria-hidden="true">✓</span>
                            <span>{{ session('success') }}</span>
                        </div>
                        <button type="button" onclick="document.getElementById('flash-success').remove()"
                                class="min-h-[32px] min-w-[32px] text-emerald-200 hover:text-white font-bold text-base leading-none cursor-pointer" aria-label="Cerrar notificación">×</button>
                    </div>
                @endif

                @if($errors->any())
                    <div role="alert" class="mb-6 rounded-xl border border-rose-500/40 bg-rose-950/60 px-4 py-3 text-sm text-rose-200">
                        <p class="font-semibold mb-1">Revisa los siguientes errores:</p>
                        <ul class="list-disc list-inside space-y-0.5">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </main>

            <footer class="border-t border-zinc-800/80 bg-[#0a0c12]/80 py-4 px-4 sm:px-8 text-[11px] text-zinc-400 flex flex-col sm:flex-row items-center justify-between gap-2">
                <span><strong class="text-zinc-100">CrediFlow</strong> · Plataforma de Gestión de Microcréditos</span>
                <span class="font-mono text-zinc-500">Acceso seguro · Conexión cifrada</span>
            </footer>
        </div>
    </div>
@else
    {{-- =====================================================================
         PUBLIC / LANDING / AUTH MODE — FLOATING RYOKU HEADER
    ===================================================================== --}}
    <header class="sticky top-0 z-40 px-3 sm:px-6 pt-3 pb-2 pointer-events-none">
        <div class="max-w-7xl mx-auto pointer-events-auto rounded-2xl border backdrop-blur-xl bg-zinc-900/85 border-zinc-800 text-zinc-100 shadow-[0_10px_36px_rgba(0,0,0,0.5)]">
            <div class="px-3.5 sm:px-5 h-16 flex items-center justify-between gap-3">
                <a href="{{ route('portal') }}"
                   aria-label="CrediFlow — Ir al inicio"
                   class="inline-flex items-center gap-2.5 min-h-[44px] px-1.5 rounded-xl font-bold text-base tracking-tight shrink-0 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-400">
                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg border bg-emerald-500/15 border-emerald-500/35 text-emerald-300" aria-hidden="true">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 2L2 7l10 5 10-5-10-5z"/>
                            <path d="M2 17l10 5 10-5"/>
                            <path d="M2 12l10 5 10-5"/>
                        </svg>
                    </span>
                    <span class="text-zinc-50">CrediFlow</span>
                    <span class="hidden sm:inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-mono font-semibold bg-zinc-800 text-emerald-300 border border-zinc-700">v13</span>
                </a>

                <nav aria-label="Navegación principal"
                     class="hidden md:flex items-center gap-1 p-1 rounded-xl border bg-zinc-950/75 border-zinc-800">
                    <a href="{{ route('portal') }}#inicio" class="inline-flex items-center min-h-[36px] px-3 rounded-lg text-xs font-semibold text-zinc-200 hover:text-white hover:bg-zinc-800/80 transition">Inicio</a>
                    <a href="{{ route('portal') }}#caracteristicas" class="inline-flex items-center min-h-[36px] px-3 rounded-lg text-xs font-semibold text-zinc-200 hover:text-white hover:bg-zinc-800/80 transition">Plataforma</a>
                    <a href="{{ route('portal') }}#simulador" class="inline-flex items-center min-h-[36px] px-3 rounded-lg text-xs font-semibold text-zinc-200 hover:text-white hover:bg-zinc-800/80 transition">Simulador</a>
                    <a href="{{ route('public.apply') }}" class="inline-flex items-center min-h-[36px] px-3 rounded-lg text-xs font-semibold text-emerald-300 hover:text-emerald-200 hover:bg-zinc-800/80 transition">Solicitar Crédito</a>
                    <a href="{{ route('public.track') }}" class="inline-flex items-center min-h-[36px] px-3 rounded-lg text-xs font-semibold text-zinc-200 hover:text-white hover:bg-zinc-800/80 transition">Consultar Estado</a>
                </nav>

                <div class="flex items-center gap-2 shrink-0">
                    <button type="button"
                            id="cmd-open-btn"
                            onclick="openCommandPalette()"
                            aria-label="Abrir lanzador rápido (Ctrl+K)"
                            class="hidden lg:inline-flex items-center gap-2 min-h-[40px] px-3 rounded-xl text-xs font-medium border bg-zinc-950/80 border-zinc-800 text-zinc-300 hover:text-white hover:border-zinc-700 transition cursor-pointer">
                        <svg class="w-3.5 h-3.5 opacity-80" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                        <kbd class="px-1.5 py-0.5 rounded text-[10px] font-mono border bg-zinc-900 border-zinc-700 text-zinc-300">Ctrl K</kbd>
                    </button>

                    @auth
                        <div class="hidden sm:flex items-center gap-2">
                            @if($authUser?->isClient())
                                <a href="{{ route('client.dashboard') }}"
                                   class="inline-flex items-center gap-1.5 min-h-[40px] px-3.5 rounded-xl text-xs font-bold bg-emerald-400 hover:bg-emerald-300 text-zinc-950 transition">
                                    <span>Mi Cuenta</span>
                                    <span aria-hidden="true">→</span>
                                </a>
                            @elseif($authUser?->tenant)
                                <a href="{{ route('tenant.dashboard', $authUser->tenant) }}"
                                   class="inline-flex items-center gap-1.5 min-h-[40px] px-3.5 rounded-xl text-xs font-bold bg-emerald-400 hover:bg-emerald-300 text-zinc-950 transition">
                                    <span>Mi Workspace</span>
                                    <span aria-hidden="true">→</span>
                                </a>
                            @endif
                            <form method="POST" action="{{ route('logout') }}" class="inline">
                                @csrf
                                <button type="submit" class="inline-flex items-center min-h-[40px] px-3 rounded-xl text-xs font-semibold border bg-zinc-900 border-zinc-700 text-zinc-200 hover:bg-zinc-800 cursor-pointer">
                                    Salir
                                </button>
                            </form>
                        </div>
                    @else
                        <div class="hidden sm:flex items-center gap-2">
                            <a href="{{ route('login') }}" class="inline-flex items-center min-h-[40px] px-3.5 rounded-xl text-xs font-semibold border bg-zinc-900 border-zinc-700 text-zinc-100 hover:bg-zinc-800 transition">Iniciar Sesión</a>
                            <a href="{{ route('register') }}" class="inline-flex items-center min-h-[40px] px-3.5 rounded-xl text-xs font-bold bg-emerald-400 hover:bg-emerald-300 text-zinc-950 transition">Crear Cuenta</a>
                        </div>
                    @endauth

                    <button type="button"
                            id="mobile-nav-btn"
                            onclick="toggleMobileNav()"
                            aria-expanded="false"
                            aria-controls="mobile-nav"
                            aria-label="Abrir menú de navegación"
                            class="md:hidden inline-flex items-center justify-center min-h-[44px] min-w-[44px] rounded-xl border border-zinc-700 text-zinc-100 hover:bg-zinc-800 cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    </button>
                </div>
            </div>

            <nav id="mobile-nav" aria-label="Navegación móvil" class="hidden md:hidden px-3.5 pb-4 pt-2 border-t border-zinc-800">
                <div class="flex flex-col gap-1">
                    <a href="{{ route('portal') }}#inicio" class="flex items-center min-h-[44px] px-3 rounded-xl text-sm font-semibold text-zinc-200 hover:bg-zinc-800">Inicio</a>
                    <a href="{{ route('public.apply') }}" class="flex items-center min-h-[44px] px-3 rounded-xl text-sm font-semibold text-emerald-300 hover:bg-zinc-800">Solicitar Microcrédito</a>
                    <a href="{{ route('public.track') }}" class="flex items-center min-h-[44px] px-3 rounded-xl text-sm font-semibold text-zinc-200 hover:bg-zinc-800">Consultar Estado</a>
                    <a href="{{ route('portal') }}#simulador" class="flex items-center min-h-[44px] px-3 rounded-xl text-sm font-semibold text-zinc-200 hover:bg-zinc-800">Simulador</a>
                    @auth
                        <form method="POST" action="{{ route('logout') }}" class="pt-1">
                            @csrf
                            <button type="submit" class="w-full text-left flex items-center min-h-[44px] px-3 rounded-xl text-sm font-semibold text-rose-300 hover:bg-zinc-800">Cerrar Sesión</button>
                        </form>
                    @else
                        <div class="grid grid-cols-2 gap-2 pt-2">
                            <a href="{{ route('login') }}" class="flex items-center justify-center min-h-[44px] px-3 rounded-xl text-sm font-semibold border border-zinc-700 text-zinc-100">Iniciar Sesión</a>
                            <a href="{{ route('register') }}" class="flex items-center justify-center min-h-[44px] px-3 rounded-xl text-sm font-bold bg-emerald-400 text-zinc-950">Crear Cuenta</a>
                        </div>
                    @endauth
                </div>
            </nav>
        </div>
    </header>

    <main id="main-content" tabindex="-1" class="flex-1 w-full focus:outline-none">
        @if(session('success'))
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6">
                <div id="flash-success" role="status" class="rounded-xl border border-emerald-700/50 bg-emerald-950/80 px-4 py-3 text-sm text-emerald-200 flex items-center justify-between gap-3">
                    <span>{{ session('success') }}</span>
                    <button type="button" onclick="document.getElementById('flash-success').remove()" class="min-h-[36px] min-w-[36px] text-emerald-200 hover:text-white font-bold cursor-pointer" aria-label="Cerrar notificación">×</button>
                </div>
            </div>
        @endif

        @yield('full_bleed')
    </main>

    <footer class="bg-zinc-950 border-t border-zinc-800/80 text-zinc-300 py-6 text-xs">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-4">
            <div class="flex items-center gap-2.5">
                <span class="font-bold text-zinc-100">CrediFlow</span>
                <span aria-hidden="true">·</span>
                <span>Infraestructura de Microcréditos en Tiempo Real</span>
            </div>
            <div class="flex items-center gap-2.5 font-mono">
                @if($renderLatencyMs !== null)
                    <span class="px-2.5 py-1 rounded-lg border bg-zinc-900 border-zinc-800 text-emerald-300">{{ $renderLatencyMs }} ms</span>
                @endif
                <span class="px-2.5 py-1 rounded-lg border bg-zinc-900 border-zinc-800 text-zinc-300">TLS 1.3 · Seguro</span>
            </div>
        </div>
    </footer>
@endif

{{-- Accessible Ryoku Command Palette Dialog (Ctrl+K) --}}
<div id="command-palette"
     role="dialog"
     aria-modal="true"
     aria-labelledby="cmd-title"
     class="hidden fixed inset-0 z-50 flex items-start justify-center pt-20 px-4 bg-zinc-950/75 backdrop-blur-sm">
    <div class="w-full max-w-lg rounded-2xl bg-zinc-900 border border-zinc-700 shadow-2xl overflow-hidden text-zinc-100">
        <div class="flex items-center gap-3 px-4 py-3 border-b border-zinc-800">
            <svg class="w-4 h-4 text-emerald-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
            <label for="cmd-input" id="cmd-title" class="sr-only">Buscar sección o acción</label>
            <input id="cmd-input" type="text" placeholder="Buscar sección, acción o workspace..." oninput="filterCommandItems(this.value)"
                   class="w-full bg-transparent text-sm text-zinc-100 placeholder-zinc-400 focus:outline-none">
            <button type="button" onclick="closeCommandPalette()" class="min-h-[32px] px-2 rounded-lg text-xs font-mono bg-zinc-800 text-zinc-300 hover:text-white border border-zinc-700 cursor-pointer">ESC</button>
        </div>

        <div id="cmd-list" class="max-h-72 overflow-y-auto p-2 space-y-1">
            @if(($inTenant || $authUser) && isset($allTenants))
                @foreach($allTenants as $item)
                    <a href="{{ route('tenant.dashboard', $item) }}"
                       data-cmd-label="{{ strtolower($item->name . ' ' . $item->slug) }}"
                       class="cmd-item flex items-center justify-between min-h-[44px] px-3 py-2 rounded-xl text-xs hover:bg-zinc-800">
                        <div class="flex items-center gap-2.5">
                            <span class="h-2.5 w-2.5 rounded-full" style="background-color: {{ $item->primary_color }}"></span>
                            <span class="font-semibold text-zinc-100">{{ $item->name }}</span>
                            <span class="font-mono text-zinc-400">{{ $item->slug }}</span>
                        </div>
                        <span class="text-emerald-300 font-mono">Workspace →</span>
                    </a>
                @endforeach
            @endif
            <a href="{{ route('public.apply') }}" data-cmd-label="solicitar microcredito prestamo formulario publico"
               class="cmd-item flex items-center justify-between min-h-[44px] px-3 py-2 rounded-xl text-xs hover:bg-zinc-800">
                <span class="font-semibold text-emerald-300">Solicitar Microcrédito</span>
                <span class="text-zinc-400 font-mono">/solicitar →</span>
            </a>
            <a href="{{ route('public.track') }}" data-cmd-label="consultar estado seguimiento codigo referencia"
               class="cmd-item flex items-center justify-between min-h-[44px] px-3 py-2 rounded-xl text-xs hover:bg-zinc-800">
                <span class="font-semibold text-zinc-100">Consultar Estado de Solicitud</span>
                <span class="text-zinc-400 font-mono">/seguimiento →</span>
            </a>
            <a href="{{ route('portal') }}#simulador" data-cmd-label="simulador scoring reglas cuota" onclick="closeCommandPalette()"
               class="cmd-item flex items-center justify-between min-h-[44px] px-3 py-2 rounded-xl text-xs hover:bg-zinc-800">
                <span class="font-semibold text-zinc-100">Simulador de Scoring</span>
                <span class="text-zinc-400 font-mono">#simulador</span>
            </a>
            <a href="{{ route('register') }}" data-cmd-label="crear cuenta registro organizacion"
               class="cmd-item flex items-center justify-between min-h-[44px] px-3 py-2 rounded-xl text-xs hover:bg-zinc-800">
                <span class="font-semibold text-zinc-100">Crear Cuenta u Organización</span>
                <span class="text-emerald-300 font-mono">/register →</span>
            </a>
        </div>
    </div>
</div>

<script>
    function openWorkspaceSidebar() {
        document.getElementById('workspace-sidebar')?.classList.remove('-translate-x-full');
        document.getElementById('sidebar-backdrop')?.classList.remove('hidden');
    }

    function closeWorkspaceSidebar() {
        document.getElementById('workspace-sidebar')?.classList.add('-translate-x-full');
        document.getElementById('sidebar-backdrop')?.classList.add('hidden');
    }

    function toggleTenantDropdown() {
        const menu = document.getElementById('tenant-dropdown-menu');
        const btn = document.getElementById('tenant-dropdown-btn');
        if (!menu || !btn) return;
        const willOpen = menu.classList.contains('hidden');
        menu.classList.toggle('hidden', !willOpen);
        btn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
    }

    function toggleMobileNav() {
        const nav = document.getElementById('mobile-nav');
        const btn = document.getElementById('mobile-nav-btn');
        if (!nav || !btn) return;
        const willOpen = nav.classList.contains('hidden');
        nav.classList.toggle('hidden', !willOpen);
        btn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
    }

    function openCommandPalette() {
        const dialog = document.getElementById('command-palette');
        const input = document.getElementById('cmd-input');
        if (!dialog) return;
        dialog.classList.remove('hidden');
        if (input) {
            input.value = '';
            filterCommandItems('');
            input.focus();
        }
    }

    function closeCommandPalette() {
        const dialog = document.getElementById('command-palette');
        const btn = document.getElementById('cmd-open-btn');
        if (!dialog || dialog.classList.contains('hidden')) return;
        dialog.classList.add('hidden');
        if (btn) btn.focus();
    }

    function filterCommandItems(query) {
        const q = (query || '').trim().toLowerCase();
        document.querySelectorAll('#cmd-list .cmd-item').forEach(el => {
            const label = el.getAttribute('data-cmd-label') || '';
            el.classList.toggle('hidden', q !== '' && !label.includes(q));
        });
    }

    document.addEventListener('click', function (e) {
        const wrapper = document.getElementById('tenant-dropdown-wrapper');
        const menu = document.getElementById('tenant-dropdown-menu');
        const btn = document.getElementById('tenant-dropdown-btn');
        if (wrapper && menu && !wrapper.contains(e.target)) {
            menu.classList.add('hidden');
            if (btn) btn.setAttribute('aria-expanded', 'false');
        }
        const palette = document.getElementById('command-palette');
        if (palette && e.target === palette) closeCommandPalette();
    });

    document.addEventListener('keydown', function (e) {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
            e.preventDefault();
            const palette = document.getElementById('command-palette');
            if (palette && palette.classList.contains('hidden')) openCommandPalette();
            else closeCommandPalette();
            return;
        }
        if (e.key !== 'Escape') return;
        closeCommandPalette();
        closeWorkspaceSidebar();
        const menu = document.getElementById('tenant-dropdown-menu');
        if (menu) menu.classList.add('hidden');
        const mobileNav = document.getElementById('mobile-nav');
        if (mobileNav) mobileNav.classList.add('hidden');
    });
    function showGlobalToast(title, message, type = 'success') {
        const stack = document.getElementById('cf-toast-stack');
        if (!stack) return;
        const isErr = type === 'error';
        const el = document.createElement('div');
        el.className = 'cf-toast pointer-events-auto relative overflow-hidden rounded-2xl border backdrop-blur-xl p-4 shadow-2xl ' +
            (isErr ? 'bg-rose-950/92 border-rose-500/45 text-rose-100' : 'bg-zinc-900/95 border-emerald-500/45 text-zinc-100');
        el.innerHTML = `
            <div class="flex items-start gap-3">
                <span class="h-7 w-7 rounded-lg flex items-center justify-center text-xs font-bold shrink-0 ${isErr ? 'bg-rose-500/20 text-rose-300' : 'bg-emerald-500/20 text-emerald-300'}">${isErr ? '!' : '✓'}</span>
                <div class="min-w-0 flex-1">
                    <div class="text-xs font-bold">${title}</div>
                    <div class="text-xs opacity-85 mt-0.5 leading-relaxed">${message}</div>
                </div>
                <button type="button" onclick="this.closest('.cf-toast').remove()" class="text-zinc-400 hover:text-white text-sm font-bold cursor-pointer">×</button>
            </div>
            <div class="cf-toast-bar absolute bottom-0 left-0 h-0.5 ${isErr ? 'bg-rose-400' : 'bg-emerald-400'}"></div>
        `;
        stack.appendChild(el);
        setTimeout(() => el.remove(), 5000);
    }

    @if(session('success'))
        showGlobalToast('Operación exitosa', @json(session('success')), 'success');
    @endif
    @if($errors->any())
        showGlobalToast('Atención', @json($errors->first()), 'error');
    @endif
</script>
@stack('scripts')
</body>
</html>
