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
    $isLanding = request()->routeIs('portal', 'login', 'register');
    $inTenant = isset($currentTenant);
    $authUser = auth()->user();
@endphp
<body class="{{ $isLanding ? 'bg-zinc-950 text-zinc-100' : 'bg-zinc-50 text-zinc-900' }} min-h-screen flex flex-col antialiased selection:bg-emerald-500/25 selection:text-emerald-200">

{{-- WCAG 2.4.1 Skip Link --}}
<a href="#main-content"
   class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:px-4 focus:py-2.5 focus:rounded-xl focus:bg-emerald-400 focus:text-zinc-950 focus:font-bold focus:text-sm focus:shadow-lg focus:outline-none">
    Saltar al contenido principal
</a>

{{-- Ryoku QS-Bar Modular Header --}}
<header class="sticky top-0 z-40 px-3 sm:px-6 pt-3 pb-2 pointer-events-none">
    <div class="max-w-7xl mx-auto pointer-events-auto rounded-2xl border backdrop-blur-xl transition-colors {{ $isLanding ? 'bg-zinc-900/85 border-zinc-800 text-zinc-100 shadow-[0_10px_36px_rgba(0,0,0,0.5)]' : 'bg-white/90 border-zinc-200 text-zinc-900 shadow-[0_4px_24px_rgba(9,9,11,0.06)]' }}"
         style="{{ $inTenant ? 'border-top: 2px solid ' . $accentColor : '' }}">
        <div class="px-3.5 sm:px-5 h-16 flex items-center justify-between gap-3">
            {{-- Left Module: Brand + Context Pill --}}
            <div class="flex items-center gap-3 min-w-0">
                <a href="{{ route('portal') }}"
                   aria-label="CrediFlow — Ir al inicio"
                   class="inline-flex items-center gap-2.5 min-h-[44px] px-1.5 rounded-xl font-bold text-base tracking-tight shrink-0 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-400 {{ $isLanding ? 'focus-visible:ring-offset-2 focus-visible:ring-offset-zinc-900' : 'focus-visible:ring-offset-2 focus-visible:ring-offset-white' }}">
                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg border {{ $isLanding ? 'bg-emerald-500/15 border-emerald-500/35 text-emerald-300' : 'bg-zinc-900 border-zinc-800 text-emerald-400' }}"
                          aria-hidden="true">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 2L2 7l10 5 10-5-10-5z"/>
                            <path d="M2 17l10 5 10-5"/>
                            <path d="M2 12l10 5 10-5"/>
                        </svg>
                    </span>
                    <span class="{{ $isLanding ? 'text-zinc-50' : 'text-zinc-900' }}">CrediFlow</span>
                    @if($isLanding)
                        <span class="hidden sm:inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-mono font-semibold bg-zinc-800 text-emerald-300 border border-zinc-700">
                            v13
                        </span>
                    @endif
                </a>

                @if($inTenant)
                    <span class="text-zinc-300 select-none hidden sm:inline" aria-hidden="true">/</span>
                    <a href="{{ route('tenant.dashboard', $currentTenant) }}"
                       class="hidden sm:inline-flex items-center gap-2 min-h-[36px] px-2.5 py-1 rounded-lg bg-zinc-100 hover:bg-zinc-200/70 border border-zinc-200 text-xs font-semibold text-zinc-800 truncate transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600">
                        <span class="h-2 w-2 rounded-full shrink-0" style="background-color: {{ $accentColor }}" aria-hidden="true"></span>
                        <span class="truncate">{{ $currentTenant->name }}</span>
                    </a>
                @endif
            </div>

            {{-- Center Module: Segmented Pill Navigation --}}
            <nav aria-label="Navegación principal"
                 class="hidden md:flex items-center gap-1 p-1 rounded-xl border {{ $isLanding ? 'bg-zinc-950/75 border-zinc-800' : 'bg-zinc-100 border-zinc-200/80' }}">
                @if($inTenant)
                    <a href="{{ route('tenant.dashboard', $currentTenant) }}"
                       @if(request()->routeIs('tenant.dashboard')) aria-current="page" @endif
                       class="inline-flex items-center min-h-[36px] px-3.5 rounded-lg text-xs font-semibold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 {{ request()->routeIs('tenant.dashboard') ? 'bg-white text-zinc-950 shadow-xs border border-zinc-200/80' : 'text-zinc-700 hover:text-zinc-950 hover:bg-white/60' }}">
                        Panel
                    </a>
                    <a href="{{ route('tenant.applications.create', $currentTenant) }}"
                       @if(request()->routeIs('tenant.applications.create')) aria-current="page" @endif
                       class="inline-flex items-center min-h-[36px] px-3.5 rounded-lg text-xs font-semibold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 {{ request()->routeIs('tenant.applications.create') ? 'bg-white text-zinc-950 shadow-xs border border-zinc-200/80' : 'text-zinc-700 hover:text-zinc-950 hover:bg-white/60' }}">
                        Nueva Solicitud
                    </a>
                    <a href="{{ route('tenant.export', $currentTenant) }}"
                       class="inline-flex items-center min-h-[36px] px-3.5 rounded-lg text-xs font-semibold text-zinc-700 hover:text-zinc-950 hover:bg-white/60 transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600">
                        Exportar CSV
                    </a>
                    <a href="{{ route('portal') }}"
                       class="inline-flex items-center min-h-[36px] px-3.5 rounded-lg text-xs font-semibold text-zinc-700 hover:text-zinc-950 hover:bg-white/60 transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600">
                        Portal
                    </a>
                @else
                    <a href="{{ route('portal') }}#inicio"
                       class="inline-flex items-center min-h-[36px] px-3.5 rounded-lg text-xs font-semibold text-zinc-200 hover:text-white hover:bg-zinc-800/80 transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-400">
                        Inicio
                    </a>
                    <a href="{{ route('portal') }}#entidades"
                       class="inline-flex items-center min-h-[36px] px-3.5 rounded-lg text-xs font-semibold text-zinc-200 hover:text-white hover:bg-zinc-800/80 transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-400">
                        Entidades
                    </a>
                    <a href="{{ route('portal') }}#workflow"
                       class="inline-flex items-center min-h-[36px] px-3.5 rounded-lg text-xs font-semibold text-zinc-200 hover:text-white hover:bg-zinc-800/80 transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-400">
                        Workflow
                    </a>
                    <a href="{{ route('portal') }}#simulador"
                       class="inline-flex items-center min-h-[36px] px-3.5 rounded-lg text-xs font-semibold text-zinc-200 hover:text-white hover:bg-zinc-800/80 transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-400">
                        Simulador
                    </a>
                    <a href="{{ route('portal') }}#api"
                       class="inline-flex items-center min-h-[36px] px-3.5 rounded-lg text-xs font-semibold text-zinc-200 hover:text-white hover:bg-zinc-800/80 transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-400">
                        API
                    </a>
                @endif
            </nav>

            {{-- Right Module: Command Launcher, Workspace Switcher, Status --}}
            <div class="flex items-center gap-2 shrink-0">
                <button type="button"
                        id="cmd-open-btn"
                        onclick="openCommandPalette()"
                        aria-label="Abrir lanzador rápido (Ctrl+K)"
                        class="hidden lg:inline-flex items-center gap-2 min-h-[40px] px-3 rounded-xl text-xs font-medium border transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-400 {{ $isLanding ? 'bg-zinc-950/80 border-zinc-800 text-zinc-300 hover:text-white hover:border-zinc-700' : 'bg-zinc-50 border-zinc-200 text-zinc-700 hover:bg-zinc-100' }}">
                    <svg class="w-3.5 h-3.5 opacity-80" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>
                    </svg>
                    <span>Ir a...</span>
                    <kbd class="px-1.5 py-0.5 rounded text-[10px] font-mono border {{ $isLanding ? 'bg-zinc-900 border-zinc-700 text-zinc-300' : 'bg-white border-zinc-300 text-zinc-700' }}">Ctrl K</kbd>
                </button>

                @if(isset($allTenants) && $allTenants->isNotEmpty())
                    <div class="relative" id="tenant-dropdown-wrapper">
                        <button type="button"
                                id="tenant-dropdown-btn"
                                onclick="toggleTenantDropdown()"
                                aria-expanded="false"
                                aria-controls="tenant-dropdown-menu"
                                aria-haspopup="menu"
                                class="inline-flex items-center gap-2 min-h-[40px] px-3 rounded-xl text-xs font-semibold border transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-400 {{ $isLanding ? 'bg-zinc-800/90 hover:bg-zinc-800 text-zinc-100 border-zinc-700' : 'bg-white hover:bg-zinc-100 text-zinc-800 border-zinc-200' }}">
                            <span class="h-2 w-2 rounded-full shrink-0" style="background-color: {{ $inTenant ? $accentColor : '#34d399' }}" aria-hidden="true"></span>
                            <span class="max-w-[110px] sm:max-w-[140px] truncate">
                                {{ $inTenant ? $currentTenant->name : 'Workspaces' }}
                            </span>
                            <svg class="w-3.5 h-3.5 opacity-80" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                            </svg>
                        </button>

                        <div id="tenant-dropdown-menu"
                             role="menu"
                             aria-labelledby="tenant-dropdown-btn"
                             class="hidden absolute right-0 mt-2 w-72 rounded-2xl border shadow-2xl p-2 z-50 {{ $isLanding ? 'bg-zinc-900 border-zinc-800 text-zinc-100' : 'bg-white border-zinc-200 text-zinc-900' }}">
                            <div class="px-3 py-1.5 text-[11px] font-bold uppercase tracking-wider {{ $isLanding ? 'text-zinc-400' : 'text-zinc-600' }}">
                                Entidades Activas ({{ $allTenants->count() }})
                            </div>
                            <div class="space-y-1 mt-1">
                                @foreach($allTenants as $item)
                                    <a href="{{ route('tenant.dashboard', $item) }}"
                                       role="menuitem"
                                       class="flex items-center justify-between gap-2.5 min-h-[44px] px-3 py-2 rounded-xl text-xs transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-400 {{ isset($currentTenant) && $currentTenant->id === $item->id ? ($isLanding ? 'bg-zinc-800 text-white' : 'bg-zinc-900 text-white') : ($isLanding ? 'hover:bg-zinc-800/70 text-zinc-200' : 'hover:bg-zinc-100 text-zinc-800') }}">
                                        <div class="flex items-center gap-2.5 min-w-0">
                                            <span class="h-6 w-6 rounded-lg flex items-center justify-center text-[10px] font-bold text-white shrink-0"
                                                  style="background-color: {{ $item->primary_color }}" aria-hidden="true">
                                                {{ strtoupper(substr($item->name, 0, 2)) }}
                                            </span>
                                            <div class="min-w-0">
                                                <div class="font-semibold truncate">{{ $item->name }}</div>
                                                <div class="text-[11px] font-mono {{ isset($currentTenant) && $currentTenant->id === $item->id ? 'text-zinc-300' : ($isLanding ? 'text-zinc-400' : 'text-zinc-600') }}">
                                                    {{ $item->slug }}
                                                </div>
                                            </div>
                                        </div>
                                        @if(isset($currentTenant) && $currentTenant->id === $item->id)
                                            <span class="text-[11px] font-semibold px-2 py-0.5 rounded bg-emerald-500/20 text-emerald-300">Actual</span>
                                        @endif
                                    </a>
                                @endforeach
                            </div>
                            <div class="border-t {{ $isLanding ? 'border-zinc-800' : 'border-zinc-200' }} mt-2 pt-2">
                                <a href="{{ route('portal') }}"
                                   role="menuitem"
                                   class="flex items-center justify-between min-h-[44px] px-3 py-2 rounded-xl text-xs font-semibold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-400 {{ $isLanding ? 'text-emerald-300 hover:bg-zinc-800/70' : 'text-emerald-700 hover:bg-emerald-50' }}">
                                    <span>Ver todas las entidades</span>
                                    <span aria-hidden="true">→</span>
                                </a>
                            </div>
                        </div>
                    </div>
                @endif

                <a href="/api/v1/health"
                   target="_blank"
                   rel="noopener noreferrer"
                   aria-label="Estado de la API REST (abre en nueva pestaña)"
                   class="hidden xl:inline-flex items-center gap-2 min-h-[40px] px-3 rounded-xl text-xs font-semibold border transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-400 {{ $isLanding ? 'bg-zinc-900 border-zinc-700 text-zinc-200 hover:bg-zinc-800 hover:text-white' : 'bg-white border-zinc-200 text-zinc-700 hover:bg-zinc-100 hover:text-zinc-950' }}">
                    <span class="h-2 w-2 rounded-full bg-emerald-400" aria-hidden="true"></span>
                    <span class="font-mono">API</span>
                </a>

                @auth
                    <div class="hidden sm:flex items-center gap-2">
                        @if(!$inTenant && $authUser?->tenant)
                            <a href="{{ route('tenant.dashboard', $authUser->tenant) }}"
                               class="inline-flex items-center gap-1.5 min-h-[40px] px-3.5 rounded-xl text-xs font-bold bg-emerald-400 hover:bg-emerald-300 text-zinc-950 transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-300">
                                <span>Mi Workspace</span>
                                <span aria-hidden="true">→</span>
                            </a>
                        @else
                            <span class="hidden lg:inline-flex items-center gap-1.5 min-h-[40px] px-3 rounded-xl text-xs font-semibold border {{ $isLanding ? 'bg-zinc-900 border-zinc-800 text-zinc-200' : 'bg-zinc-100 border-zinc-200 text-zinc-800' }}">
                                <span class="h-2 w-2 rounded-full bg-emerald-400" aria-hidden="true"></span>
                                <span class="max-w-[120px] truncate">{{ $authUser->name }}</span>
                            </span>
                        @endif
                        <form method="POST" action="{{ route('logout') }}" class="inline">
                            @csrf
                            <button type="submit"
                                    class="inline-flex items-center min-h-[40px] px-3 rounded-xl text-xs font-semibold border transition cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-400 {{ $isLanding ? 'bg-zinc-900 border-zinc-700 text-zinc-200 hover:bg-zinc-800 hover:text-white' : 'bg-white border-zinc-200 text-zinc-700 hover:bg-zinc-100 hover:text-zinc-950' }}">
                                Salir
                            </button>
                        </form>
                    </div>
                @else
                    <div class="hidden sm:flex items-center gap-2">
                        <a href="{{ route('login') }}"
                           class="inline-flex items-center min-h-[40px] px-3.5 rounded-xl text-xs font-semibold border transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-400 {{ $isLanding ? 'bg-zinc-900 border-zinc-700 text-zinc-100 hover:bg-zinc-800' : 'bg-white border-zinc-200 text-zinc-800 hover:bg-zinc-100' }}">
                            Iniciar Sesión
                        </a>
                        <a href="{{ route('register') }}"
                           class="inline-flex items-center min-h-[40px] px-3.5 rounded-xl text-xs font-bold bg-emerald-400 hover:bg-emerald-300 text-zinc-950 transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-300">
                            Crear Cuenta
                        </a>
                    </div>
                @endauth

                <button type="button"
                        id="mobile-nav-btn"
                        onclick="toggleMobileNav()"
                        aria-expanded="false"
                        aria-controls="mobile-nav"
                        aria-label="Abrir menú de navegación"
                        class="md:hidden inline-flex items-center justify-center min-h-[44px] min-w-[44px] rounded-xl border transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-400 {{ $isLanding ? 'border-zinc-700 text-zinc-100 hover:bg-zinc-800' : 'border-zinc-200 text-zinc-800 hover:bg-zinc-100' }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>
            </div>
        </div>

        {{-- Mobile Nav Drawer --}}
        <nav id="mobile-nav"
             aria-label="Navegación móvil"
             class="hidden md:hidden px-3.5 pb-4 pt-2 border-t {{ $isLanding ? 'border-zinc-800' : 'border-zinc-200' }}">
            <div class="flex flex-col gap-1">
                @if($inTenant)
                    <a href="{{ route('tenant.dashboard', $currentTenant) }}" class="flex items-center min-h-[44px] px-3 rounded-xl text-sm font-semibold {{ request()->routeIs('tenant.dashboard') ? 'bg-zinc-900 text-white' : 'text-zinc-800 hover:bg-zinc-100' }}">Panel de Control</a>
                    <a href="{{ route('tenant.applications.create', $currentTenant) }}" class="flex items-center min-h-[44px] px-3 rounded-xl text-sm font-semibold {{ request()->routeIs('tenant.applications.create') ? 'bg-zinc-900 text-white' : 'text-zinc-800 hover:bg-zinc-100' }}">Nueva Solicitud</a>
                    <a href="{{ route('tenant.export', $currentTenant) }}" class="flex items-center min-h-[44px] px-3 rounded-xl text-sm font-semibold text-zinc-800 hover:bg-zinc-100">Exportar CSV</a>
                    <a href="{{ route('portal') }}" class="flex items-center min-h-[44px] px-3 rounded-xl text-sm font-semibold text-zinc-800 hover:bg-zinc-100">Portal de Entidades</a>
                @else
                    <a href="{{ route('portal') }}#inicio" class="flex items-center min-h-[44px] px-3 rounded-xl text-sm font-semibold text-zinc-200 hover:bg-zinc-800">Inicio</a>
                    <a href="{{ route('portal') }}#entidades" class="flex items-center min-h-[44px] px-3 rounded-xl text-sm font-semibold text-zinc-200 hover:bg-zinc-800">Entidades Activas</a>
                    <a href="{{ route('portal') }}#workflow" class="flex items-center min-h-[44px] px-3 rounded-xl text-sm font-semibold text-zinc-200 hover:bg-zinc-800">Workflow Interactivo</a>
                    <a href="{{ route('portal') }}#simulador" class="flex items-center min-h-[44px] px-3 rounded-xl text-sm font-semibold text-zinc-200 hover:bg-zinc-800">Simulador de Scoring</a>
                    <a href="{{ route('portal') }}#api" class="flex items-center min-h-[44px] px-3 rounded-xl text-sm font-semibold text-zinc-200 hover:bg-zinc-800">API REST</a>
                @endif
                <a href="/api/v1/health" target="_blank" rel="noopener noreferrer" class="flex items-center min-h-[44px] px-3 rounded-xl text-sm font-semibold {{ $isLanding ? 'text-emerald-300 hover:bg-zinc-800' : 'text-emerald-700 hover:bg-zinc-100' }}">Estado de la API</a>
                @auth
                    <form method="POST" action="{{ route('logout') }}" class="pt-1">
                        @csrf
                        <button type="submit" class="w-full text-left flex items-center min-h-[44px] px-3 rounded-xl text-sm font-semibold {{ $isLanding ? 'text-rose-300 hover:bg-zinc-800' : 'text-rose-700 hover:bg-zinc-100' }}">
                            Cerrar Sesión ({{ $authUser->name }})
                        </button>
                    </form>
                @else
                    <div class="grid grid-cols-2 gap-2 pt-2">
                        <a href="{{ route('login') }}" class="flex items-center justify-center min-h-[44px] px-3 rounded-xl text-sm font-semibold border {{ $isLanding ? 'border-zinc-700 text-zinc-100' : 'border-zinc-300 text-zinc-800' }}">Iniciar Sesión</a>
                        <a href="{{ route('register') }}" class="flex items-center justify-center min-h-[44px] px-3 rounded-xl text-sm font-bold bg-emerald-400 text-zinc-950">Crear Cuenta</a>
                    </div>
                @endauth
            </div>
        </nav>
    </div>
</header>

{{-- Accessible Ryoku Command Palette Dialog (Ctrl+K) --}}
<div id="command-palette"
     role="dialog"
     aria-modal="true"
     aria-labelledby="cmd-title"
     class="hidden fixed inset-0 z-50 flex items-start justify-center pt-20 px-4 bg-zinc-950/75 backdrop-blur-sm">
    <div class="w-full max-w-lg rounded-2xl bg-zinc-900 border border-zinc-700 shadow-2xl overflow-hidden text-zinc-100">
        <div class="flex items-center gap-3 px-4 py-3 border-b border-zinc-800">
            <svg class="w-4 h-4 text-emerald-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>
            </svg>
            <label for="cmd-input" id="cmd-title" class="sr-only">Buscar entidad o sección</label>
            <input id="cmd-input"
                   type="text"
                   placeholder="Buscar entidad, workspace o sección..."
                   oninput="filterCommandItems(this.value)"
                   class="w-full bg-transparent text-sm text-zinc-100 placeholder-zinc-400 focus:outline-none">
            <button type="button"
                    onclick="closeCommandPalette()"
                    aria-label="Cerrar lanzador"
                    class="min-h-[32px] px-2 rounded-lg text-xs font-mono bg-zinc-800 text-zinc-300 hover:text-white border border-zinc-700">
                ESC
            </button>
        </div>

        <div id="cmd-list" class="max-h-72 overflow-y-auto p-2 space-y-1">
            @if(isset($allTenants))
                @foreach($allTenants as $item)
                    <a href="{{ route('tenant.dashboard', $item) }}"
                       data-cmd-label="{{ strtolower($item->name . ' ' . $item->slug) }}"
                       class="cmd-item flex items-center justify-between min-h-[44px] px-3 py-2 rounded-xl text-xs hover:bg-zinc-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-400">
                        <div class="flex items-center gap-2.5">
                            <span class="h-2.5 w-2.5 rounded-full" style="background-color: {{ $item->primary_color }}" aria-hidden="true"></span>
                            <span class="font-semibold text-zinc-100">{{ $item->name }}</span>
                            <span class="font-mono text-zinc-400">{{ $item->slug }}</span>
                        </div>
                        <span class="text-emerald-300 font-mono">Workspace →</span>
                    </a>
                @endforeach
            @endif
            <a href="{{ route('portal') }}#simulador"
               data-cmd-label="simulador scoring reglas cuota"
               onclick="closeCommandPalette()"
               class="cmd-item flex items-center justify-between min-h-[44px] px-3 py-2 rounded-xl text-xs hover:bg-zinc-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-400">
                <span class="font-semibold text-zinc-100">Simulador de Scoring</span>
                <span class="text-zinc-400 font-mono">#simulador</span>
            </a>
            <a href="{{ route('portal') }}#workflow"
               data-cmd-label="workflow maquina estados transiciones"
               onclick="closeCommandPalette()"
               class="cmd-item flex items-center justify-between min-h-[44px] px-3 py-2 rounded-xl text-xs hover:bg-zinc-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-400">
                <span class="font-semibold text-zinc-100">Máquina de Estados Interactiva</span>
                <span class="text-zinc-400 font-mono">#workflow</span>
            </a>
            <a href="/api/v1/health"
               target="_blank"
               rel="noopener noreferrer"
               data-cmd-label="api health estado json"
               class="cmd-item flex items-center justify-between min-h-[44px] px-3 py-2 rounded-xl text-xs hover:bg-zinc-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-400">
                <span class="font-semibold text-zinc-100">API Health Check</span>
                <span class="text-emerald-300 font-mono">/api/v1/health ↗</span>
            </a>
        </div>
    </div>
</div>

@hasSection('full_bleed')
    <main id="main-content" tabindex="-1" class="flex-1 w-full focus:outline-none">
        @if(session('success'))
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6">
                <div id="flash-success" role="status" class="rounded-xl border border-emerald-700/50 bg-emerald-950/80 px-4 py-3 text-sm text-emerald-200 flex items-center justify-between gap-3">
                    <span>{{ session('success') }}</span>
                    <button type="button" onclick="document.getElementById('flash-success').remove()" class="min-h-[36px] min-w-[36px] text-emerald-200 hover:text-white font-bold" aria-label="Cerrar notificación">×</button>
                </div>
            </div>
        @endif

        @yield('full_bleed')
    </main>
@else
    <main id="main-content" tabindex="-1" class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8 focus:outline-none">
        @if(session('success'))
            <div id="flash-success" role="status" class="mb-6 rounded-xl border border-emerald-300 bg-emerald-50 px-4 py-3 text-sm text-emerald-900 flex items-center justify-between gap-3">
                <div class="flex items-center gap-2.5">
                    <span class="inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-emerald-700 text-white text-xs font-bold" aria-hidden="true">✓</span>
                    <span>{{ session('success') }}</span>
                </div>
                <button type="button" onclick="document.getElementById('flash-success').remove()"
                        class="min-h-[36px] min-w-[36px] text-emerald-800 hover:text-emerald-950 font-bold text-base leading-none" aria-label="Cerrar notificación">×</button>
            </div>
        @endif

        @if($errors->any())
            <div role="alert" class="mb-6 rounded-xl border border-rose-300 bg-rose-50 px-4 py-3 text-sm text-rose-900">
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
@endif

<footer class="{{ $isLanding ? 'bg-zinc-950 border-t border-zinc-800/80 text-zinc-300' : 'bg-white border-t border-zinc-200 text-zinc-700' }} py-6 text-xs">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-4">
        <div class="flex items-center gap-2.5">
            <span class="font-bold {{ $isLanding ? 'text-zinc-100' : 'text-zinc-900' }}">CrediFlow</span>
            <span aria-hidden="true">·</span>
            <span>Arquitectura Multi-Tenant en Laravel 13 + PostgreSQL 16</span>
        </div>
        <div class="flex items-center gap-2.5 font-mono">
            @php
                $renderLatencyMs = isset($requestStartedAt)
                    ? round((microtime(true) - $requestStartedAt) * 1000, 2)
                    : null;
            @endphp
            @if($renderLatencyMs !== null)
                <span class="px-2.5 py-1 rounded-lg border {{ $isLanding ? 'bg-zinc-900 border-zinc-800 text-emerald-300' : 'bg-zinc-100 border-zinc-200 text-zinc-800' }}">
                    Latencia: {{ $renderLatencyMs }} ms
                </span>
            @endif
            <span class="px-2.5 py-1 rounded-lg border {{ $isLanding ? 'bg-zinc-900 border-zinc-800 text-zinc-200' : 'bg-zinc-100 border-zinc-200 text-zinc-800' }}">
                PHP {{ PHP_VERSION }}
            </span>
        </div>
    </div>
</footer>

<script>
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
        if (palette && e.target === palette) {
            closeCommandPalette();
        }
    });

    document.addEventListener('keydown', function (e) {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
            e.preventDefault();
            const palette = document.getElementById('command-palette');
            if (palette && palette.classList.contains('hidden')) {
                openCommandPalette();
            } else {
                closeCommandPalette();
            }
            return;
        }
        if (e.key !== 'Escape') return;
        closeCommandPalette();
        const menu = document.getElementById('tenant-dropdown-menu');
        const btn = document.getElementById('tenant-dropdown-btn');
        if (menu && !menu.classList.contains('hidden')) {
            menu.classList.add('hidden');
            if (btn) {
                btn.setAttribute('aria-expanded', 'false');
                btn.focus();
            }
        }
        const mobileNav = document.getElementById('mobile-nav');
        const mobileBtn = document.getElementById('mobile-nav-btn');
        if (mobileNav && !mobileNav.classList.contains('hidden')) {
            mobileNav.classList.add('hidden');
            if (mobileBtn) {
                mobileBtn.setAttribute('aria-expanded', 'false');
                mobileBtn.focus();
            }
        }
    });
</script>
@stack('scripts')
</body>
</html>
