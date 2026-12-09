<!DOCTYPE html>
<html lang="es" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi Portal de Microcréditos — CrediFlow</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600;700&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                        display: ['Space Grotesk', 'Inter', 'sans-serif'],
                        mono: ['JetBrains Mono', 'ui-monospace', 'SFMono-Regular', 'monospace'],
                    }
                }
            }
        }
    </script>
    <style>
        .tabular-nums { font-variant-numeric: tabular-nums; }
        .client-card {
            background: linear-gradient(180deg, rgba(20, 22, 29, 0.94) 0%, rgba(12, 13, 18, 0.98) 100%);
            border: 1px solid rgba(63, 63, 70, 0.55);
            box-shadow: inset 0 1px 0 0 rgba(255, 255, 255, 0.05), 0 18px 40px -22px rgba(0, 0, 0, 0.85);
            transition: border-color 220ms ease, transform 220ms ease;
        }
        .client-card:hover { border-color: rgba(52, 211, 153, 0.35); }

        /* Distinct Cinematic Welcome Card (Aurora Glass) */
        .welcome-hero-card {
            position: relative;
            overflow: hidden;
            background:
                radial-gradient(circle at 12% 18%, rgba(16, 185, 129, 0.22), transparent 46%),
                radial-gradient(circle at 88% 82%, rgba(99, 102, 241, 0.24), transparent 50%),
                linear-gradient(135deg, rgba(17, 24, 39, 0.96) 0%, rgba(9, 11, 18, 0.98) 100%);
            border: 1px solid rgba(52, 211, 153, 0.28);
            box-shadow: 0 24px 60px -24px rgba(16, 185, 129, 0.28), inset 0 1px 0 rgba(255, 255, 255, 0.08);
        }

        .bg-ryoku-grid {
            background-image:
                linear-gradient(to right, rgba(255, 255, 255, 0.025) 1px, transparent 1px),
                linear-gradient(to bottom, rgba(255, 255, 255, 0.025) 1px, transparent 1px);
            background-size: 40px 40px;
        }

        @keyframes viewSwap {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .view-swap { animation: viewSwap 0.38s cubic-bezier(0.16, 1, 0.3, 1) forwards; }

        /* Floating Toast Animations */
        @keyframes toastIn {
            from { opacity: 0; transform: translateX(36px) scale(0.96); }
            to { opacity: 1; transform: translateX(0) scale(1); }
        }
        @keyframes toastShrink {
            from { width: 100%; }
            to { width: 0%; }
        }
        .toast-enter { animation: toastIn 0.42s cubic-bezier(0.16, 1, 0.3, 1) forwards; }
        .toast-bar { animation: toastShrink 4.8s linear forwards; }
    </style>
</head>
<body class="bg-[#06070b] text-zinc-100 min-h-screen antialiased selection:bg-emerald-500/25 selection:text-emerald-200">

@php
    $avgScore = $stats['avg_score'] ?? ($selectedApp?->risk_score ?? 0);
    $gaugeCircumference = 2 * pi() * 34;
    $gaugeRatio = $avgScore > 0 ? min(1, max(0.05, ($avgScore - 300) / 550)) : 0.05;
    $gaugeOffset = round($gaugeCircumference * (1 - $gaugeRatio), 2);
    $gaugeColor = $avgScore >= 650 ? '#34d399' : ($avgScore >= 500 ? '#fbbf24' : '#fb7185');
    $hour = (int) now()->format('H');
    $timeGreeting = $hour < 12 ? 'Buenos días' : ($hour < 19 ? 'Buenas tardes' : 'Buenas noches');
    $initialSection = request()->hasAny(['ref', 'selected']) ? 'credits' : 'welcome';
@endphp

{{-- Floating Toast Stack (Top Right) --}}
<div id="toast-container" aria-live="polite" class="fixed top-4 right-4 z-[70] flex flex-col gap-3 w-[calc(100vw-2rem)] max-w-sm pointer-events-none"></div>

<div class="flex min-h-screen w-full">
    {{-- Mobile Backdrop --}}
    <div id="client-sidebar-backdrop" onclick="closeClientSidebar()" class="hidden fixed inset-0 z-40 bg-black/70 backdrop-blur-xs lg:hidden"></div>

    {{-- =====================================================================
         DEDICATED CLIENT SIDEBAR (MULTI-SECTION APP)
    ===================================================================== --}}
    <aside id="client-sidebar"
           aria-label="Navegación del portal de cliente"
           class="fixed inset-y-0 left-0 z-50 w-[268px] bg-[#0a0c12] border-r border-zinc-800/90 flex flex-col transform -translate-x-full lg:translate-x-0 transition-transform duration-200 ease-out">

        <div class="h-16 px-4 flex items-center justify-between border-b border-zinc-800/80 shrink-0">
            <a href="{{ route('portal') }}" class="inline-flex items-center gap-2.5 font-bold text-base tracking-tight text-zinc-50">
                <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-500/15 border border-emerald-500/35 text-emerald-300">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 2L2 7l10 5 10-5-10-5z"/><path d="M2 17l10 5 10-5"/><path d="M2 12l10 5 10-5"/></svg>
                </span>
                <span>CrediFlow</span>
                <span class="px-1.5 py-0.5 rounded text-[10px] font-mono bg-emerald-500/15 text-emerald-300 border border-emerald-500/30">MI CUENTA</span>
            </a>
            <button type="button" onclick="closeClientSidebar()" class="lg:hidden h-8 w-8 rounded-lg text-zinc-400 hover:text-white hover:bg-zinc-800 cursor-pointer">✕</button>
        </div>

        <div class="p-3.5 border-b border-zinc-800/80">
            <button type="button"
                    onclick="openApplyModal()"
                    class="w-full min-h-[44px] px-4 rounded-xl text-xs font-bold bg-emerald-400 hover:bg-emerald-300 text-zinc-950 transition shadow-[0_0_22px_-6px_rgba(16,185,129,0.75)] flex items-center justify-center gap-2 cursor-pointer">
                <span>+ Solicitar Microcrédito</span>
            </button>
        </div>

        <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-6">
            <div>
                <div class="px-3 mb-2 text-[10px] font-mono uppercase tracking-widest text-zinc-500">Mi Espacio</div>
                <div class="space-y-1">
                    <button type="button" data-nav-section="welcome" onclick="switchClientSection('welcome')"
                            class="cnav-btn w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold transition cursor-pointer {{ $initialSection === 'welcome' ? 'bg-zinc-800/90 text-white border-l-2 border-emerald-400' : 'text-zinc-400 hover:text-zinc-100 hover:bg-zinc-900' }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"/></svg>
                        <span>Bienvenida</span>
                    </button>

                    <button type="button" data-nav-section="credits" onclick="switchClientSection('credits')"
                            class="cnav-btn w-full flex items-center justify-between gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold transition cursor-pointer {{ $initialSection === 'credits' ? 'bg-zinc-800/90 text-white border-l-2 border-emerald-400' : 'text-zinc-400 hover:text-zinc-100 hover:bg-zinc-900' }}">
                        <span class="flex items-center gap-3">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                            <span>Mis Créditos y Pagos</span>
                        </span>
                        @if($applications->isNotEmpty())
                            <span class="px-1.5 py-0.5 rounded-md text-[10px] font-mono bg-zinc-950 text-emerald-300 border border-zinc-800">{{ $applications->count() }}</span>
                        @endif
                    </button>

                    <button type="button" data-nav-section="profile" onclick="switchClientSection('profile')"
                            class="cnav-btn w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold transition cursor-pointer text-zinc-400 hover:text-zinc-100 hover:bg-zinc-900">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                        <span>Mi Perfil y Cédula</span>
                    </button>
                </div>
            </div>

            <div>
                <div class="px-3 mb-2 text-[10px] font-mono uppercase tracking-widest text-zinc-500">Accesos</div>
                <div class="space-y-1">
                    @if($user->tenant)
                        <a href="{{ route('tenant.dashboard', $user->tenant) }}"
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold text-sky-300 hover:bg-zinc-900 transition">
                            <span class="h-1.5 w-1.5 rounded-full bg-sky-400"></span>
                            <span>Ir a Workspace {{ $user->tenant->name }}</span>
                        </a>
                    @endif
                    <a href="{{ route('portal') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs text-zinc-400 hover:text-zinc-100 hover:bg-zinc-900 transition">
                        <span class="h-1.5 w-1.5 rounded-full bg-zinc-500"></span>
                        <span>Volver al Inicio</span>
                    </a>
                    <a href="{{ route('public.track') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs text-zinc-400 hover:text-zinc-100 hover:bg-zinc-900 transition">
                        <span class="h-1.5 w-1.5 rounded-full bg-zinc-500"></span>
                        <span>Rastreo por Código</span>
                    </a>
                </div>
            </div>
        </nav>

        <div class="p-3.5 border-t border-zinc-800/80 bg-zinc-950/70">
            <div class="flex items-center justify-between gap-2 p-2.5 rounded-xl bg-zinc-900 border border-zinc-800">
                <button type="button" onclick="switchClientSection('profile')" class="flex items-center gap-2.5 min-w-0 text-left cursor-pointer">
                    <span class="h-8 w-8 rounded-lg bg-emerald-500/20 border border-emerald-500/40 text-emerald-300 text-xs font-bold flex items-center justify-center shrink-0">
                        {{ strtoupper(substr($user->name, 0, 2)) }}
                    </span>
                    <div class="min-w-0">
                        <div class="text-xs font-semibold text-zinc-100 truncate">{{ $user->name }}</div>
                        <div class="text-[10px] font-mono uppercase text-emerald-400">CLIENTE PERSONAL</div>
                    </div>
                </button>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="px-2.5 py-1.5 rounded-lg text-[11px] font-semibold bg-zinc-800 hover:bg-rose-950 hover:text-rose-300 text-zinc-300 border border-zinc-700 transition cursor-pointer">
                        Salir
                    </button>
                </form>
            </div>
        </div>
    </aside>

    {{-- =====================================================================
         MAIN CONTENT SHELL
    ===================================================================== --}}
    <div class="flex-1 flex flex-col min-w-0 lg:pl-[268px] relative bg-ryoku-grid">
        <div class="sticky top-0 z-30 h-14 px-4 sm:px-6 lg:px-8 bg-[#06070b]/85 backdrop-blur-md border-b border-zinc-800/80 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <button type="button" onclick="openClientSidebar()" aria-label="Abrir menú"
                        class="lg:hidden h-9 w-9 rounded-lg border border-zinc-800 inline-flex items-center justify-center text-zinc-200 hover:bg-zinc-900 cursor-pointer">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
                <div class="text-xs font-mono text-zinc-400 truncate">
                    <span class="text-emerald-400 font-semibold">MI CUENTA</span>
                    <span class="mx-1.5 text-zinc-600">/</span>
                    <span id="active-section-crumb" class="text-zinc-200">{{ $initialSection === 'credits' ? 'Mis Créditos y Pagos' : 'Bienvenida' }}</span>
                </div>
            </div>
            <div class="flex items-center gap-2.5">
                @php
                    $clientNotifs = $user->appNotifications()->take(6)->get();
                    $clientUnread = $clientNotifs->whereNull('read_at')->count();
                @endphp
                <div class="relative">
                    <button type="button"
                            onclick="document.getElementById('client-notif-dropdown').classList.toggle('hidden')"
                            aria-label="Notificaciones"
                            class="relative h-8 w-8 rounded-lg bg-zinc-900 hover:bg-zinc-800 border border-zinc-800 inline-flex items-center justify-center text-zinc-300 cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                        @if($clientUnread > 0)
                            <span class="absolute -top-1 -right-1 h-4 min-w-[16px] px-1 rounded-full bg-emerald-400 text-zinc-950 text-[9px] font-bold flex items-center justify-center">{{ $clientUnread }}</span>
                        @endif
                    </button>
                    <div id="client-notif-dropdown" class="hidden absolute right-0 mt-2 w-80 rounded-2xl bg-[#0c0e14] border border-zinc-700 shadow-2xl p-3 z-50">
                        <div class="flex items-center justify-between pb-2 mb-2 border-b border-zinc-800">
                            <span class="text-xs font-bold text-zinc-100">Notificaciones</span>
                            @if($clientUnread > 0)
                                <form method="POST" action="{{ route('notifications.read') }}">
                                    @csrf
                                    <button type="submit" class="text-[11px] text-emerald-300 hover:text-emerald-200 cursor-pointer">Marcar leídas</button>
                                </form>
                            @endif
                        </div>
                        <div class="space-y-2 max-h-64 overflow-y-auto">
                            @forelse($clientNotifs as $nf)
                                <a href="{{ $nf->action_url ?: '#' }}" class="block p-2.5 rounded-xl border text-xs transition {{ $nf->read_at ? 'bg-zinc-950/60 border-zinc-800/80 text-zinc-400' : 'bg-zinc-900 border-emerald-500/35 text-zinc-100' }}">
                                    <div class="font-semibold">{{ $nf->title }}</div>
                                    <div class="text-[11px] opacity-80 mt-0.5">{{ $nf->message }}</div>
                                </a>
                            @empty
                                <div class="text-xs text-zinc-500 py-4 text-center">Sin notificaciones nuevas.</div>
                            @endforelse
                        </div>
                    </div>
                </div>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-[10px] font-mono bg-emerald-500/15 text-emerald-300 border border-emerald-500/30">
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-400"></span>
                    SIN TENANT FIJO · MULTI-ENTIDAD
                </span>
            </div>
        </div>

        <main class="flex-1 w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-7">

            {{-- ================================================================
                 VIEW 1: PANTALLA DE BIENVENIDA (CINEMATIC AURORA WELCOME)
            ================================================================ --}}
            <section id="section-welcome" class="client-section view-swap space-y-6 {{ $initialSection === 'welcome' ? '' : 'hidden' }}">
                <div class="welcome-hero-card rounded-3xl p-7 sm:p-10">
                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                        <div class="lg:col-span-8 space-y-4">
                            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-mono bg-emerald-500/15 text-emerald-300 border border-emerald-500/30">
                                <span class="h-2 w-2 rounded-full bg-emerald-400"></span>
                                <span>{{ $timeGreeting }} · PORTAL PERSONAL</span>
                            </div>

                            <h1 class="font-display text-3xl sm:text-5xl font-bold tracking-tight text-zinc-50 leading-tight">
                                Hola, {{ $user->name }}
                            </h1>

                            <p class="text-sm sm:text-base text-zinc-300 max-w-2xl leading-relaxed">
                                Bienvenido a tu centro financiero en CrediFlow. Desde aquí controlas tus microcréditos, revisas tu cronograma de cuotas al día y solicitas financiamiento en segundos sin atarte a una sola institución.
                            </p>

                            <div class="pt-2 flex flex-wrap gap-3">
                                <button type="button" onclick="switchClientSection('credits')"
                                        class="inline-flex items-center gap-2 min-h-[46px] px-6 rounded-xl text-sm font-bold bg-emerald-400 hover:bg-emerald-300 text-zinc-950 transition shadow-[0_0_24px_-6px_rgba(16,185,129,0.75)] cursor-pointer">
                                    <span>Ver Mis Créditos y Pagos</span>
                                    <span>→</span>
                                </button>
                                <button type="button" onclick="openApplyModal()"
                                        class="inline-flex items-center gap-2 min-h-[46px] px-5 rounded-xl text-sm font-semibold bg-zinc-900/90 hover:bg-zinc-800 text-zinc-100 border border-zinc-700 transition cursor-pointer">
                                    <span>+ Solicitar Microcrédito</span>
                                </button>
                                <button type="button" onclick="switchClientSection('profile')"
                                        class="inline-flex items-center gap-2 min-h-[46px] px-5 rounded-xl text-sm font-semibold bg-zinc-950/70 hover:bg-zinc-900 text-zinc-300 border border-zinc-800 transition cursor-pointer">
                                    <span>Configurar Mi Perfil</span>
                                </button>
                            </div>
                        </div>

                        {{-- Right: Radial Score Spotlight --}}
                        <div class="lg:col-span-4 flex flex-col items-center justify-center p-6 rounded-2xl bg-zinc-950/70 border border-zinc-800/80 backdrop-blur-md">
                            <div class="relative h-32 w-32">
                                <svg viewBox="0 0 84 84" class="h-full w-full -rotate-90">
                                    <circle cx="42" cy="42" r="34" fill="none" stroke="rgba(63,63,70,0.45)" stroke-width="6.5"/>
                                    <circle cx="42" cy="42" r="34" fill="none" stroke="{{ $gaugeColor }}" stroke-width="6.5" stroke-linecap="round"
                                            stroke-dasharray="{{ round($gaugeCircumference, 2) }}" stroke-dashoffset="{{ $gaugeOffset }}"/>
                                </svg>
                                <div class="absolute inset-0 flex flex-col items-center justify-center tabular-nums">
                                    <span class="font-mono text-2xl font-extrabold text-zinc-50 leading-none">{{ $avgScore ?: '—' }}</span>
                                    <span class="text-[10px] font-mono text-zinc-400 mt-1">SCORE</span>
                                </div>
                            </div>
                            <div class="mt-3 text-xs font-semibold text-zinc-200">
                                {{ $avgScore >= 650 ? 'Perfil Preferencial · Tier A' : ($avgScore >= 500 ? 'Perfil Balanceado · Tier B' : 'Completa tu primera solicitud') }}
                            </div>
                            <div class="text-[11px] font-mono text-zinc-400 mt-0.5">
                                {{ $user->document_number ? 'CI vinculada: ' . $user->document_number : 'Sin cédula vinculada' }}
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Quick KPI Cards --}}
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 tabular-nums">
                    <div class="client-card rounded-2xl p-5">
                        <div class="text-[11px] font-mono text-zinc-400">SOLICITUDES REGISTRADAS</div>
                        <div class="text-3xl font-extrabold font-mono text-zinc-50 mt-1">{{ $stats['total_applications'] }}</div>
                        <div class="text-xs text-zinc-400 mt-1">Total solicitado: ${{ number_format($stats['total_requested'], 2) }}</div>
                    </div>
                    <div class="client-card rounded-2xl p-5">
                        <div class="text-[11px] font-mono text-zinc-400">TOTAL DESEMBOLSADO</div>
                        <div class="text-3xl font-extrabold font-mono text-emerald-300 mt-1">${{ number_format($stats['total_disbursed'], 2) }}</div>
                        <div class="text-xs text-zinc-400 mt-1">Fondos acreditados en tu historial</div>
                    </div>
                    <div class="client-card rounded-2xl p-5">
                        <div class="text-[11px] font-mono text-zinc-400">CUOTA MENSUAL ACTIVA</div>
                        <div class="text-3xl font-extrabold font-mono text-sky-300 mt-1">${{ number_format($stats['active_monthly_payment'], 2) }}</div>
                        <div class="text-xs text-zinc-400 mt-1">Compromiso mensual vigente</div>
                    </div>
                </div>

                {{-- Quick Action Bento Tiles --}}
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <button type="button" onclick="switchClientSection('credits'); showClientTab('schedule');"
                            class="client-card rounded-2xl p-5 text-left group cursor-pointer">
                        <div class="text-xs font-mono text-emerald-400">01 // PAGOS</div>
                        <div class="text-base font-bold text-zinc-100 mt-1 group-hover:text-emerald-300 transition">Cronograma de Cuotas →</div>
                        <p class="text-xs text-zinc-400 mt-1">Consulta fechas, capital, interés y estado de cada cuota.</p>
                    </button>
                    <button type="button" onclick="switchClientSection('credits'); showClientTab('audit');"
                            class="client-card rounded-2xl p-5 text-left group cursor-pointer">
                        <div class="text-xs font-mono text-sky-400">02 // DOCUMENTOS</div>
                        <div class="text-base font-bold text-zinc-100 mt-1 group-hover:text-sky-300 transition">Estado KYC y Bitácora →</div>
                        <p class="text-xs text-zinc-400 mt-1">Revisa la verificación de tus documentos y auditoría.</p>
                    </button>
                    <button type="button" onclick="switchClientSection('profile')"
                            class="client-card rounded-2xl p-5 text-left group cursor-pointer">
                        <div class="text-xs font-mono text-purple-400">03 // CUENTA</div>
                        <div class="text-base font-bold text-zinc-100 mt-1 group-hover:text-purple-300 transition">Mi Perfil y Cédula →</div>
                        <p class="text-xs text-zinc-400 mt-1">Actualiza tu nombre o vincula tu cédula para sincronizar créditos.</p>
                    </button>
                </div>
            </section>

            {{-- ================================================================
                 VIEW 2: MIS CRÉDITOS E HISTORIAL DE PAGOS
            ================================================================ --}}
            <section id="section-credits" class="client-section view-swap space-y-6 {{ $initialSection === 'credits' ? '' : 'hidden' }}">
                <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
                    <div>
                        <p class="text-xs font-mono uppercase tracking-wider text-emerald-400">HISTORIAL Y PAGOS</p>
                        <h2 class="font-display text-2xl sm:text-3xl font-bold text-zinc-50 mt-0.5">Mis Microcréditos y Cronograma</h2>
                    </div>
                    <button type="button" onclick="openApplyModal()"
                            class="self-start sm:self-auto min-h-[42px] px-4 rounded-xl text-xs font-bold bg-emerald-400 hover:bg-emerald-300 text-zinc-950 transition cursor-pointer">
                        + Nueva Solicitud
                    </button>
                </div>

                @if($applications->isEmpty())
                    <div class="client-card rounded-2xl p-10 text-center space-y-4">
                        <div class="inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-emerald-500/15 border border-emerald-500/35 text-emerald-300 text-xl font-bold">+</div>
                        <h3 class="font-display text-xl font-bold text-zinc-50">Aún no tienes microcréditos vinculados</h3>
                        <p class="text-sm text-zinc-400 max-w-lg mx-auto">
                            Vincula tu cédula en el apartado <strong>Mi Perfil y Cédula</strong> o solicita tu primer microcrédito ahora mismo.
                        </p>
                        <button type="button" onclick="openApplyModal()"
                                class="inline-flex items-center gap-2 min-h-[46px] px-6 rounded-xl text-sm font-bold bg-emerald-400 hover:bg-emerald-300 text-zinc-950 transition cursor-pointer">
                            + Solicitar mi Primer Microcrédito
                        </button>
                    </div>
                @else
                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                        <div class="lg:col-span-4 client-card rounded-2xl p-5 space-y-3">
                            <div class="flex items-center justify-between pb-3 border-b border-zinc-800">
                                <h3 class="text-xs font-mono uppercase tracking-wider text-emerald-400 font-semibold">Mis Microcréditos</h3>
                                <span class="text-[11px] font-mono text-zinc-400">{{ $applications->count() }}</span>
                            </div>
                            <div class="space-y-2.5 max-h-[540px] overflow-y-auto pr-1">
                                @foreach($applications as $app)
                                    @php $isSel = $selectedApp && $selectedApp->id === $app->id; @endphp
                                    <a href="{{ route('client.dashboard', ['ref' => $app->reference_code]) }}"
                                       class="block p-3.5 rounded-xl border transition {{ $isSel ? 'bg-zinc-900 border-emerald-400/70 shadow-[0_0_20px_-8px_rgba(16,185,129,0.6)]' : 'bg-zinc-950/80 border-zinc-800 hover:border-zinc-700' }}">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="text-xs font-mono font-bold {{ $isSel ? 'text-emerald-300' : 'text-zinc-100' }}">{{ $app->reference_code }}</span>
                                            <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-zinc-800 text-zinc-200 border border-zinc-700">{{ $app->status->label() }}</span>
                                        </div>
                                        <div class="mt-1.5 flex items-baseline justify-between tabular-nums">
                                            <span class="text-sm font-extrabold font-mono text-zinc-50">${{ number_format((float) $app->requested_amount, 2) }}</span>
                                            <span class="text-[11px] font-mono text-zinc-400">{{ $app->term_months }} cuotas</span>
                                        </div>
                                        <div class="text-[11px] text-zinc-400 truncate mt-1">{{ $app->tenant?->name }} · {{ $app->creditProduct?->name }}</div>
                                    </a>
                                @endforeach
                            </div>
                        </div>

                        @if($selectedApp)
                            <div class="lg:col-span-8 client-card rounded-2xl p-6 space-y-6">
                                <div class="flex flex-wrap items-start justify-between gap-4 pb-4 border-b border-zinc-800">
                                    <div>
                                        <div class="text-xs font-mono text-zinc-400">{{ $selectedApp->tenant?->name }} · {{ $selectedApp->creditProduct?->name }}</div>
                                        <h3 class="font-display text-2xl font-bold font-mono text-zinc-50 mt-0.5">{{ $selectedApp->reference_code }}</h3>
                                        <p class="text-xs text-zinc-400 mt-1">{{ $selectedApp->purpose }}</p>
                                    </div>
                                    <span class="px-3 py-1.5 rounded-xl text-xs font-bold bg-emerald-500/15 text-emerald-300 border border-emerald-500/35">
                                        {{ $selectedApp->status->label() }}
                                    </span>
                                </div>

                                <div class="flex flex-wrap gap-2 border-b border-zinc-800 pb-3">
                                    <button type="button" data-ctab="schedule" onclick="showClientTab('schedule')"
                                            class="ctab-btn px-3.5 py-2 rounded-lg text-xs font-semibold bg-zinc-800 text-white border border-emerald-400/50 cursor-pointer">
                                        Historial y Cronograma de Pagos ({{ count($amortizationSchedule) }})
                                    </button>
                                    <button type="button" data-ctab="summary" onclick="showClientTab('summary')"
                                            class="ctab-btn px-3.5 py-2 rounded-lg text-xs font-semibold bg-zinc-950 text-zinc-400 border border-zinc-800 hover:text-white cursor-pointer">
                                        Resumen y Desembolso
                                    </button>
                                    <button type="button" data-ctab="audit" onclick="showClientTab('audit')"
                                            class="ctab-btn px-3.5 py-2 rounded-lg text-xs font-semibold bg-zinc-950 text-zinc-400 border border-zinc-800 hover:text-white cursor-pointer">
                                        Documentos KYC y Bitácora ({{ $selectedApp->workflowLogs->count() }})
                                    </button>
                                </div>

                                <div id="ctab-panel-schedule" class="ctab-panel space-y-4">
                                    @php
                                        $paidInstallments = $selectedApp->payments->count();
                                        $totalInstallments = max(1, (int) $selectedApp->term_months);
                                        $payProgressPct = min(100, (int) round(($paidInstallments / $totalInstallments) * 100));
                                        $canPayNext = $selectedApp->status === \App\Enums\LoanStatus::DISBURSED && $paidInstallments < $totalInstallments;
                                    @endphp

                                    {{-- Payment Progress Bar + Pay Next Installment + Printable Receipt --}}
                                    <div class="rounded-xl bg-zinc-950 border border-zinc-800 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                                        <div class="flex-1 min-w-0">
                                            <div class="flex items-center justify-between text-xs font-mono mb-1.5">
                                                <span class="text-zinc-300 font-semibold">Progreso de pago: {{ $paidInstallments }} / {{ $totalInstallments }} cuotas</span>
                                                <span class="text-emerald-300 font-bold">{{ $payProgressPct }}%</span>
                                            </div>
                                            <div class="h-2 w-full rounded-full bg-zinc-800 overflow-hidden">
                                                <div class="h-full rounded-full bg-emerald-400 transition-all duration-500" style="width: {{ $payProgressPct }}%"></div>
                                            </div>
                                        </div>
                                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                                            @if($canPayNext)
                                                <form method="POST" action="{{ route('client.payments.store', $selectedApp->reference_code) }}" class="inline-flex items-center gap-2">
                                                    @csrf
                                                    <select name="payment_method" class="min-h-[38px] px-2.5 rounded-lg bg-zinc-900 border border-zinc-700 text-xs text-zinc-200">
                                                        <option value="transferencia">Transferencia</option>
                                                        <option value="tarjeta">Tarjeta</option>
                                                        <option value="debito_automatico">Débito Auto</option>
                                                    </select>
                                                    <button type="submit" class="min-h-[38px] px-3.5 rounded-lg text-xs font-bold bg-emerald-400 hover:bg-emerald-300 text-zinc-950 transition cursor-pointer">
                                                        Pagar Cuota #{{ $paidInstallments + 1 }}
                                                    </button>
                                                </form>
                                            @endif
                                            <a href="{{ route('receipt.show', $selectedApp->reference_code) }}" target="_blank"
                                               class="inline-flex items-center min-h-[38px] px-3.5 rounded-lg text-xs font-semibold bg-zinc-900 hover:bg-zinc-800 text-zinc-200 border border-zinc-700 transition">
                                                Comprobante PDF ↗
                                            </a>
                                        </div>
                                    </div>

                                    <div class="overflow-x-auto rounded-xl border border-zinc-800 bg-zinc-950">
                                        <table class="w-full text-left text-xs font-mono tabular-nums">
                                            <thead class="bg-zinc-900 text-zinc-400 border-b border-zinc-800">
                                                <tr>
                                                    <th class="px-3.5 py-2.5">Cuota</th>
                                                    <th class="px-3.5 py-2.5">Fecha</th>
                                                    <th class="px-3.5 py-2.5">Monto</th>
                                                    <th class="px-3.5 py-2.5">Capital</th>
                                                    <th class="px-3.5 py-2.5">Interés</th>
                                                    <th class="px-3.5 py-2.5">Saldo</th>
                                                    <th class="px-3.5 py-2.5 text-right">Estado</th>
                                                </tr>
                                            </thead>
                                            <tbody class="divide-y divide-zinc-800/70 text-zinc-200">
                                                @foreach($amortizationSchedule as $row)
                                                    <tr class="hover:bg-zinc-900/60">
                                                        <td class="px-3.5 py-2.5 text-zinc-400">#{{ $row['installment'] }}</td>
                                                        <td class="px-3.5 py-2.5 text-zinc-300">{{ $row['due_date'] }}</td>
                                                        <td class="px-3.5 py-2.5 font-bold text-emerald-300">${{ number_format((float) $row['payment'], 2) }}</td>
                                                        <td class="px-3.5 py-2.5">${{ number_format((float) $row['principal'], 2) }}</td>
                                                        <td class="px-3.5 py-2.5 text-zinc-400">${{ number_format((float) $row['interest'], 2) }}</td>
                                                        <td class="px-3.5 py-2.5">${{ number_format((float) $row['balance'], 2) }}</td>
                                                        <td class="px-3.5 py-2.5 text-right">
                                                            <span class="px-2 py-0.5 rounded text-[10px] font-semibold {{ $row['status'] === 'Pagada' ? 'bg-emerald-500/20 text-emerald-300' : ($row['status'] === 'Programada' ? 'bg-sky-500/20 text-sky-300' : 'bg-zinc-800 text-zinc-400') }}">
                                                                {{ $row['status'] }}
                                                            </span>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>

                                <div id="ctab-panel-summary" class="ctab-panel hidden space-y-4">
                                    <dl class="grid grid-cols-2 sm:grid-cols-4 gap-3 tabular-nums">
                                        <div class="rounded-xl bg-zinc-950 border border-zinc-800 p-3.5">
                                            <dt class="text-[11px] text-zinc-400">Monto</dt>
                                            <dd class="text-lg font-bold font-mono text-zinc-100 mt-0.5">${{ number_format((float) $selectedApp->requested_amount, 2) }}</dd>
                                        </div>
                                        <div class="rounded-xl bg-zinc-950 border border-zinc-800 p-3.5">
                                            <dt class="text-[11px] text-zinc-400">Cuota Mensual</dt>
                                            <dd class="text-lg font-bold font-mono text-emerald-300 mt-0.5">${{ number_format((float) $selectedApp->estimated_monthly_payment, 2) }}</dd>
                                        </div>
                                        <div class="rounded-xl bg-zinc-950 border border-zinc-800 p-3.5">
                                            <dt class="text-[11px] text-zinc-400">Tasa Anual</dt>
                                            <dd class="text-lg font-bold font-mono text-zinc-100 mt-0.5">{{ number_format((float) $selectedApp->interest_rate, 2) }}%</dd>
                                        </div>
                                        <div class="rounded-xl bg-zinc-950 border border-zinc-800 p-3.5">
                                            <dt class="text-[11px] text-zinc-400">Score Evaluado</dt>
                                            <dd class="text-lg font-bold font-mono text-zinc-100 mt-0.5">{{ $selectedApp->risk_score ? $selectedApp->risk_score . ' pts' : 'Pendiente' }}</dd>
                                        </div>
                                    </dl>

                                    @if($selectedApp->disbursement)
                                        <div class="rounded-xl bg-emerald-950/60 border border-emerald-500/40 p-4 text-xs text-emerald-200 space-y-1">
                                            <div class="font-bold text-emerald-300 uppercase font-mono">✓ Comprobante de Desembolso Liquidado</div>
                                            <div>Referencia: <code class="font-mono font-bold">{{ $selectedApp->disbursement->transaction_reference }}</code></div>
                                            <div>Monto: <strong>${{ number_format((float) $selectedApp->disbursement->amount, 2) }}</strong> · Canal: {{ $selectedApp->disbursement->channel }} · Cuenta: {{ $selectedApp->disbursement->destination_account }}</div>
                                        </div>
                                    @endif
                                </div>

                                <div id="ctab-panel-audit" class="ctab-panel hidden space-y-5">
                                    <div>
                                        <h4 class="text-xs font-mono uppercase tracking-wider text-zinc-400 mb-2.5">Documentos KYC</h4>
                                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                                            @foreach($selectedApp->documents as $doc)
                                                <div class="rounded-xl bg-zinc-950 border border-zinc-800 p-3 flex items-center justify-between text-xs">
                                                    <span class="font-mono text-zinc-200">{{ str_replace('_', ' ', $doc->document_type) }}</span>
                                                    <span class="px-2 py-0.5 rounded font-semibold {{ $doc->status->value === 'verified' ? 'bg-emerald-500/20 text-emerald-300' : ($doc->status->value === 'rejected' ? 'bg-rose-500/20 text-rose-300' : 'bg-amber-500/20 text-amber-300') }}">
                                                        {{ $doc->status->label() }}
                                                    </span>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>

                                    <div>
                                        <h4 class="text-xs font-mono uppercase tracking-wider text-zinc-400 mb-2.5">Bitácora de Estados</h4>
                                        <ol class="space-y-2.5 border-l border-zinc-800 pl-4 ml-1.5">
                                            @foreach($selectedApp->workflowLogs->sortByDesc('created_at') as $log)
                                                <li class="relative bg-zinc-950 border border-zinc-800 rounded-xl p-3 text-xs">
                                                    <span class="absolute -left-[21px] top-4 h-2.5 w-2.5 rounded-full bg-emerald-400"></span>
                                                    <div class="flex flex-wrap items-center justify-between gap-2 font-mono text-[11px]">
                                                        <span class="text-emerald-300 font-semibold">{{ $log->from_status ? "{$log->from_status} → {$log->to_status}" : $log->to_status }}</span>
                                                        <span class="text-zinc-500">{{ $log->created_at?->format('Y-m-d H:i') }}</span>
                                                    </div>
                                                    @if($log->comment)
                                                        <p class="text-zinc-300 mt-1">{{ $log->comment }}</p>
                                                    @endif
                                                </li>
                                            @endforeach
                                        </ol>
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>
                @endif
            </section>

            {{-- ================================================================
                 VIEW 3: MI PERFIL Y CÉDULA (APARTADO PROPIO EN EL SIDEBAR)
            ================================================================ --}}
            <section id="section-profile" class="client-section view-swap hidden space-y-6">
                <div>
                    <p class="text-xs font-mono uppercase tracking-wider text-emerald-400">CONFIGURACIÓN PERSONAL</p>
                    <h2 class="font-display text-2xl sm:text-3xl font-bold text-zinc-50 mt-0.5">Mi Perfil y Cédula Vinculada</h2>
                    <p class="text-sm text-zinc-400 mt-1">Administra tus datos personales y vincula tu cédula para sincronizar automáticamente todas tus solicitudes históricas.</p>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                    <div class="lg:col-span-5 client-card rounded-2xl p-6 space-y-5">
                        <div class="flex items-center gap-4">
                            <span class="h-16 w-16 rounded-2xl bg-emerald-500/20 border border-emerald-500/40 text-emerald-300 font-display font-bold text-xl flex items-center justify-center">
                                {{ strtoupper(substr($user->name, 0, 2)) }}
                            </span>
                            <div class="min-w-0">
                                <h3 class="text-lg font-bold text-zinc-50 truncate">{{ $user->name }}</h3>
                                <p class="text-xs font-mono text-zinc-400 truncate">{{ $user->email }}</p>
                                <span class="inline-flex mt-1.5 px-2 py-0.5 rounded text-[10px] font-mono uppercase bg-emerald-500/15 text-emerald-300 border border-emerald-500/30">
                                    Cuenta Personal · Sin Tenant
                                </span>
                            </div>
                        </div>

                        @if($applicantProfile)
                            <dl class="space-y-2.5 pt-4 border-t border-zinc-800 text-xs tabular-nums">
                                <div class="flex justify-between"><dt class="text-zinc-400">Ingresos registrados</dt><dd class="font-mono font-bold text-emerald-300">${{ number_format((float) $applicantProfile->monthly_income, 2) }}</dd></div>
                                <div class="flex justify-between"><dt class="text-zinc-400">Gastos registrados</dt><dd class="font-mono font-bold text-rose-300">${{ number_format((float) $applicantProfile->monthly_expenses, 2) }}</dd></div>
                                <div class="flex justify-between"><dt class="text-zinc-400">Tipo de empleo</dt><dd class="font-mono text-zinc-200">{{ ucfirst($applicantProfile->employment_type) }}</dd></div>
                                <div class="flex justify-between"><dt class="text-zinc-400">Historial crediticio</dt><dd class="font-mono text-zinc-200">{{ $applicantProfile->credit_history_months }} meses</dd></div>
                            </dl>
                        @endif
                    </div>

                    <div class="lg:col-span-7 client-card rounded-2xl p-6">
                        <h3 class="text-base font-bold text-zinc-100 pb-3 border-b border-zinc-800 mb-5">Actualizar Datos de Cuenta</h3>
                        <form method="POST" action="{{ route('client.profile.update') }}" class="space-y-4">
                            @csrf
                            @method('PUT')
                            <div>
                                <label for="prof-name" class="block text-xs font-semibold text-zinc-300 mb-1.5">Nombre completo</label>
                                <input id="prof-name" type="text" name="name" value="{{ old('name', $user->name) }}" required
                                       class="w-full min-h-[44px] px-3.5 rounded-xl bg-zinc-950 border border-zinc-700 text-sm text-zinc-100 focus:outline-none focus:ring-2 focus:ring-emerald-400">
                            </div>
                            <div>
                                <label for="prof-doc" class="block text-xs font-semibold text-zinc-300 mb-1.5">Cédula / Documento vinculado</label>
                                <input id="prof-doc" type="text" name="document_number" value="{{ old('document_number', $user->document_number) }}" placeholder="Ej. 17234011201"
                                       class="w-full min-h-[44px] px-3.5 rounded-xl bg-zinc-950 border border-zinc-700 text-sm font-mono text-zinc-100 focus:outline-none focus:ring-2 focus:ring-emerald-400">
                                <p class="text-[11px] text-zinc-500 mt-1">Al guardar tu cédula, vinculamos automáticamente tus créditos en todas las entidades.</p>
                            </div>
                            <div class="pt-2 flex justify-end">
                                <button type="submit" class="min-h-[44px] px-6 rounded-xl text-xs font-bold bg-emerald-400 hover:bg-emerald-300 text-zinc-950 transition cursor-pointer">
                                    Guardar Cambios
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </section>
        </main>
    </div>
</div>

{{-- Fast Apply Modal --}}
<div id="client-apply-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/75 backdrop-blur-xs">
    <div class="w-full max-w-xl bg-[#0c0e14] border border-zinc-700 rounded-2xl shadow-2xl p-6 max-h-[90vh] overflow-y-auto text-zinc-100">
        <div class="flex items-center justify-between pb-3 border-b border-zinc-800">
            <div>
                <div class="text-[10px] font-mono text-emerald-400">SOLICITUD RÁPIDA</div>
                <h2 class="text-lg font-bold text-zinc-50">Nuevo Microcrédito desde Mi Cuenta</h2>
            </div>
            <button type="button" onclick="document.getElementById('client-apply-modal').classList.add('hidden')" class="text-zinc-400 hover:text-white text-xl font-bold cursor-pointer">×</button>
        </div>

        <form method="POST" action="{{ route('client.apply.store') }}" class="mt-4 space-y-3.5">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-zinc-300 mb-1">Entidad Financiera</label>
                    <select id="c-apply-tenant" name="tenant_id" required onchange="syncClientProducts()" class="w-full min-h-[42px] px-3 rounded-xl bg-zinc-950 border border-zinc-700 text-sm text-zinc-100">
                        @foreach($tenants as $t)
                            <option value="{{ $t->id }}">{{ $t->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-zinc-300 mb-1">Producto</label>
                    <select id="c-apply-product" name="credit_product_id" required class="w-full min-h-[42px] px-3 rounded-xl bg-zinc-950 border border-zinc-700 text-sm text-zinc-100"></select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-zinc-300 mb-1">Cédula / Documento</label>
                    <input type="text" name="document_number" value="{{ old('document_number', $user->document_number ?? $applicantProfile?->document_number) }}" required class="w-full min-h-[42px] px-3 rounded-xl bg-zinc-950 border border-zinc-700 text-sm font-mono text-zinc-100">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-zinc-300 mb-1">Teléfono</label>
                    <input type="text" name="phone" value="{{ old('phone', $applicantProfile?->phone) }}" class="w-full min-h-[42px] px-3 rounded-xl bg-zinc-950 border border-zinc-700 text-sm font-mono text-zinc-100">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-zinc-300 mb-1">Monto (USD)</label>
                    <input type="number" step="10" min="50" name="requested_amount" value="600" required class="w-full min-h-[42px] px-3 rounded-xl bg-zinc-950 border border-zinc-700 text-sm font-mono text-zinc-100">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-zinc-300 mb-1">Plazo (meses)</label>
                    <input type="number" min="1" max="120" name="term_months" value="12" required class="w-full min-h-[42px] px-3 rounded-xl bg-zinc-950 border border-zinc-700 text-sm font-mono text-zinc-100">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-zinc-300 mb-1">Ingresos mensuales (USD)</label>
                    <input type="number" step="0.01" min="100" name="monthly_income" value="{{ old('monthly_income', $applicantProfile?->monthly_income ?? 1300) }}" required class="w-full min-h-[42px] px-3 rounded-xl bg-zinc-950 border border-zinc-700 text-sm font-mono text-zinc-100">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-zinc-300 mb-1">Gastos mensuales (USD)</label>
                    <input type="number" step="0.01" min="0" name="monthly_expenses" value="{{ old('monthly_expenses', $applicantProfile?->monthly_expenses ?? 450) }}" required class="w-full min-h-[42px] px-3 rounded-xl bg-zinc-950 border border-zinc-700 text-sm font-mono text-zinc-100">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-zinc-300 mb-1">Empleo</label>
                    <select name="employment_type" required class="w-full min-h-[42px] px-3 rounded-xl bg-zinc-950 border border-zinc-700 text-sm text-zinc-100">
                        <option value="formal">Formal</option>
                        <option value="dependiente">Dependiente</option>
                        <option value="independiente">Independiente</option>
                        <option value="informal">Informal</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-zinc-300 mb-1">Historial crediticio (meses)</label>
                    <input type="number" min="0" max="600" name="credit_history_months" value="{{ old('credit_history_months', $applicantProfile?->credit_history_months ?? 24) }}" required class="w-full min-h-[42px] px-3 rounded-xl bg-zinc-950 border border-zinc-700 text-sm font-mono text-zinc-100">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-zinc-300 mb-1">Propósito del crédito</label>
                <input type="text" name="purpose" required placeholder="Ej. Capital de trabajo para mi negocio" class="w-full min-h-[42px] px-3 rounded-xl bg-zinc-950 border border-zinc-700 text-sm text-zinc-100">
            </div>

            <div class="pt-2 flex justify-end gap-2">
                <button type="button" onclick="document.getElementById('client-apply-modal').classList.add('hidden')" class="px-4 py-2 rounded-xl text-xs font-semibold border border-zinc-700 text-zinc-300 cursor-pointer">Cancelar</button>
                <button type="submit" class="px-5 py-2.5 rounded-xl text-xs font-bold bg-emerald-400 hover:bg-emerald-300 text-zinc-950 cursor-pointer">Enviar y Evaluar →</button>
            </div>
        </form>
    </div>
</div>

<script>
    const clientProductsByTenant = @json($productsByTenant);

    function showToast(title, message, type = 'success') {
        const container = document.getElementById('toast-container');
        if (!container) return;

        const isError = type === 'error';
        const toast = document.createElement('div');
        toast.className = 'toast-enter pointer-events-auto relative overflow-hidden rounded-2xl border backdrop-blur-xl p-4 shadow-2xl ' +
            (isError ? 'bg-rose-950/90 border-rose-500/45 text-rose-100' : 'bg-zinc-900/95 border-emerald-500/45 text-zinc-100');

        toast.innerHTML = `
            <div class="flex items-start gap-3">
                <span class="h-7 w-7 rounded-lg flex items-center justify-center text-xs font-bold shrink-0 ${isError ? 'bg-rose-500/20 text-rose-300' : 'bg-emerald-500/20 text-emerald-300'}">
                    ${isError ? '!' : '✓'}
                </span>
                <div class="min-w-0 flex-1">
                    <div class="text-xs font-bold">${title}</div>
                    <div class="text-xs opacity-85 mt-0.5 leading-relaxed">${message}</div>
                </div>
                <button type="button" onclick="this.closest('.toast-enter').remove()" class="text-zinc-400 hover:text-white text-sm font-bold cursor-pointer">×</button>
            </div>
            <div class="toast-bar absolute bottom-0 left-0 h-0.5 ${isError ? 'bg-rose-400' : 'bg-emerald-400'}"></div>
        `;
        container.appendChild(toast);
        setTimeout(() => toast.remove(), 5000);
    }

    function switchClientSection(section) {
        document.querySelectorAll('.client-section').forEach(el => el.classList.add('hidden'));
        const target = document.getElementById('section-' + section);
        if (target) {
            target.classList.remove('hidden');
            target.classList.remove('view-swap');
            void target.offsetWidth;
            target.classList.add('view-swap');
        }

        const labels = { welcome: 'Bienvenida', credits: 'Mis Créditos y Pagos', profile: 'Mi Perfil y Cédula' };
        const crumb = document.getElementById('active-section-crumb');
        if (crumb && labels[section]) crumb.textContent = labels[section];

        document.querySelectorAll('.cnav-btn').forEach(btn => {
            const active = btn.getAttribute('data-nav-section') === section;
            btn.className = 'cnav-btn w-full flex items-center justify-between gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold transition cursor-pointer ' +
                (active ? 'bg-zinc-800/90 text-white border-l-2 border-emerald-400' : 'text-zinc-400 hover:text-zinc-100 hover:bg-zinc-900');
        });

        closeClientSidebar();
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function openApplyModal() {
        closeClientSidebar();
        document.getElementById('client-apply-modal')?.classList.remove('hidden');
    }

    function syncClientProducts() {
        const tenantId = document.getElementById('c-apply-tenant')?.value;
        const select = document.getElementById('c-apply-product');
        if (!select) return;
        const list = clientProductsByTenant[tenantId] || [];
        select.innerHTML = '';
        list.forEach(p => {
            const opt = document.createElement('option');
            opt.value = p.id;
            opt.textContent = `${p.name} (${p.annual_interest_rate}% TEA · $${Number(p.min_amount)}–$${Number(p.max_amount)})`;
            select.appendChild(opt);
        });
    }
    syncClientProducts();

    function openClientSidebar() {
        document.getElementById('client-sidebar')?.classList.remove('-translate-x-full');
        document.getElementById('client-sidebar-backdrop')?.classList.remove('hidden');
    }
    function closeClientSidebar() {
        document.getElementById('client-sidebar')?.classList.add('-translate-x-full');
        document.getElementById('client-sidebar-backdrop')?.classList.add('hidden');
    }

    function showClientTab(name) {
        document.querySelectorAll('.ctab-panel').forEach(p => p.classList.add('hidden'));
        document.getElementById('ctab-panel-' + name)?.classList.remove('hidden');
        document.querySelectorAll('.ctab-btn').forEach(btn => {
            const active = btn.getAttribute('data-ctab') === name;
            btn.className = 'ctab-btn px-3.5 py-2 rounded-lg text-xs font-semibold cursor-pointer ' +
                (active ? 'bg-zinc-800 text-white border border-emerald-400/50' : 'bg-zinc-950 text-zinc-400 border border-zinc-800 hover:text-white');
        });
    }

    // Trigger floating toasts for Laravel flash messages & validation errors
    @if(session('success'))
        showToast('Operación exitosa', @json(session('success')), 'success');
    @endif
    @if($errors->any())
        showToast('Revisa los datos', @json($errors->first()), 'error');
    @endif
</script>
</body>
</html>
