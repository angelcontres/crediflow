@extends('layouts.app')

@section('title', 'CrediFlow — Motor Multi-Tenant de Microcréditos')

@section('full_bleed')
    {{-- HERO SECTION --}}
    <section id="inicio" aria-labelledby="hero-heading" class="relative overflow-hidden bg-zinc-950 text-zinc-100 pt-10 pb-20 sm:pt-16 sm:pb-24">
        <div class="absolute inset-0 bg-ryoku-grid pointer-events-none" aria-hidden="true"></div>
        <div class="absolute -top-28 left-1/2 -translate-x-1/2 h-80 w-[680px] rounded-full bg-emerald-500/10 blur-[130px] pointer-events-none" aria-hidden="true"></div>

        <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-center">
                {{-- Left Column --}}
                <div class="lg:col-span-7">
                    <div class="inline-flex items-center gap-2.5 px-3.5 py-1.5 rounded-full text-xs font-mono bg-zinc-900 border border-zinc-800 text-emerald-300 mb-6">
                        <span class="h-2 w-2 rounded-full bg-emerald-400" aria-hidden="true"></span>
                        <span>SYS.READY · TENANT.ISOLATION · LARAVEL 13</span>
                    </div>

                    <h1 id="hero-heading" class="text-4xl sm:text-5xl lg:text-[3.5rem] font-extrabold tracking-tight leading-[1.06] text-zinc-50">
                        Originación de microcréditos con
                        <span class="text-emerald-400">precisión quirúrgica.</span>
                    </h1>

                    <p class="mt-5 text-base sm:text-lg text-zinc-300 leading-relaxed max-w-2xl">
                        Motor SaaS multi-entidad para financieras modernas. Aísla carteras, políticas de riesgo,
                        verificación documental y auditoría de estados por organización mediante
                        <code class="font-mono text-xs bg-zinc-900 text-emerald-300 px-2 py-0.5 rounded border border-zinc-800">TenantScope</code>.
                    </p>

                    <div class="mt-8 flex flex-wrap items-center gap-3">
                        @auth
                            @if(auth()->user()->tenant)
                                <a href="{{ route('tenant.dashboard', auth()->user()->tenant) }}"
                                   class="inline-flex items-center justify-center gap-2 min-h-[48px] px-6 rounded-xl text-sm font-bold bg-emerald-400 hover:bg-emerald-300 text-zinc-950 transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-300 focus-visible:ring-offset-2 focus-visible:ring-offset-zinc-950">
                                    <span>Ir a mi Workspace</span>
                                    <span aria-hidden="true">→</span>
                                </a>
                            @endif
                        @else
                            <a href="{{ route('login') }}"
                               class="inline-flex items-center justify-center gap-2 min-h-[48px] px-6 rounded-xl text-sm font-bold bg-emerald-400 hover:bg-emerald-300 text-zinc-950 transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-300 focus-visible:ring-offset-2 focus-visible:ring-offset-zinc-950">
                                <span>Iniciar Sesión</span>
                                <span aria-hidden="true">→</span>
                            </a>
                            <a href="{{ route('register') }}"
                               class="inline-flex items-center justify-center gap-2 min-h-[48px] px-5 rounded-xl text-sm font-semibold bg-zinc-900 hover:bg-zinc-800 text-zinc-100 border border-zinc-700 transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-400 focus-visible:ring-offset-2 focus-visible:ring-offset-zinc-950">
                                <span>Crear Cuenta</span>
                            </a>
                        @endauth
                        <a href="#entidades"
                           class="inline-flex items-center justify-center gap-2 min-h-[48px] px-5 rounded-xl text-sm font-semibold bg-zinc-950 hover:bg-zinc-900 text-zinc-200 border border-zinc-800 transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-400 focus-visible:ring-offset-2 focus-visible:ring-offset-zinc-950">
                            <span>Ver Entidades</span>
                        </a>
                        <button type="button"
                                onclick="openCommandPalette()"
                                class="hidden sm:inline-flex items-center gap-2 min-h-[48px] px-4 rounded-xl text-xs font-mono bg-zinc-950 hover:bg-zinc-900 text-zinc-300 border border-zinc-800 transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-400 focus-visible:ring-offset-2 focus-visible:ring-offset-zinc-950">
                            <span>Lanzador</span>
                            <kbd class="px-1.5 py-0.5 rounded bg-zinc-900 border border-zinc-700 text-zinc-200">Ctrl K</kbd>
                        </button>
                    </div>

                    <dl class="mt-10 pt-8 border-t border-zinc-800/90 grid grid-cols-2 sm:grid-cols-4 gap-6 tabular-nums">
                        <div>
                            <dt class="text-xs text-zinc-400">Entidades Activas</dt>
                            <dd class="text-2xl sm:text-3xl font-extrabold text-zinc-50 mt-1 font-mono">{{ $tenants->count() }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-zinc-400">Solicitudes Totales</dt>
                            <dd class="text-2xl sm:text-3xl font-extrabold text-emerald-400 mt-1 font-mono">{{ $tenants->sum('loan_applications_count') }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-zinc-400">Clientes</dt>
                            <dd class="text-2xl sm:text-3xl font-extrabold text-zinc-50 mt-1 font-mono">{{ $tenants->sum('applicants_count') }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-zinc-400">Productos</dt>
                            <dd class="text-2xl sm:text-3xl font-extrabold text-zinc-50 mt-1 font-mono">{{ $tenants->sum('credit_products_count') }}</dd>
                        </div>
                    </dl>
                </div>

                {{-- Right Column: Interactive Tenant Inspector Card --}}
                <div class="lg:col-span-5">
                    @php $firstTenant = $tenants->first(); @endphp
                    <div class="ryoku-card rounded-2xl p-5 sm:p-6 shadow-2xl">
                        <div class="flex items-center justify-between pb-4 border-b border-zinc-800">
                            <span class="text-xs font-mono text-zinc-300">inspector://tenant-runtime</span>
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-[11px] font-mono bg-emerald-500/15 text-emerald-300 border border-emerald-500/30">
                                LIVE DB
                            </span>
                        </div>

                        @if($tenants->isNotEmpty())
                            <div class="flex flex-wrap gap-1.5 mt-4" role="tablist" aria-label="Inspeccionar entidad activa">
                                @foreach($tenants as $idx => $t)
                                    <button type="button"
                                            role="tab"
                                            aria-selected="{{ $idx === 0 ? 'true' : 'false' }}"
                                            data-inspect-slug="{{ $t->slug }}"
                                            onclick="selectHeroTenant('{{ $t->slug }}')"
                                            class="hero-tenant-tab min-h-[36px] px-3 rounded-lg text-xs font-semibold border transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-400 {{ $idx === 0 ? 'bg-zinc-800 border-emerald-400/60 text-white' : 'bg-zinc-950/70 border-zinc-800 text-zinc-300 hover:text-white hover:border-zinc-700' }}">
                                        {{ $t->name }}
                                    </button>
                                @endforeach
                            </div>

                            <div id="hero-inspector-panel" aria-live="polite" class="mt-4 space-y-3">
                                @foreach($tenants as $idx => $t)
                                    <div id="inspect-{{ $t->slug }}" class="hero-inspect-view {{ $idx === 0 ? '' : 'hidden' }} space-y-3">
                                        <div class="flex items-center justify-between p-3.5 rounded-xl bg-zinc-950/80 border border-zinc-800">
                                            <div>
                                                <div class="text-xs font-mono text-zinc-400">HEADER CONTEXT</div>
                                                <div class="text-sm font-mono font-bold text-emerald-300 mt-0.5">X-Tenant: {{ $t->slug }}</div>
                                            </div>
                                            <span class="h-3 w-3 rounded-full" style="background-color: {{ $t->primary_color }}" aria-hidden="true"></span>
                                        </div>

                                        <dl class="grid grid-cols-2 gap-3 tabular-nums">
                                            <div class="p-3.5 rounded-xl bg-zinc-950/80 border border-zinc-800">
                                                <dt class="text-[11px] text-zinc-400">Score Mínimo</dt>
                                                <dd class="text-base font-bold font-mono text-zinc-100 mt-0.5">{{ $t->setting('min_credit_score', 550) }} pts</dd>
                                            </div>
                                            <div class="p-3.5 rounded-xl bg-zinc-950/80 border border-zinc-800">
                                                <dt class="text-[11px] text-zinc-400">Tope Auto-Aprob.</dt>
                                                <dd class="text-base font-bold font-mono text-zinc-100 mt-0.5">${{ number_format((float) $t->setting('auto_approve_max_amount', 800), 0) }}</dd>
                                            </div>
                                        </dl>

                                        <a href="{{ route('tenant.dashboard', $t) }}"
                                           class="w-full inline-flex items-center justify-between min-h-[44px] px-4 rounded-xl text-xs font-bold text-white transition hover:opacity-90 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-400"
                                           style="background-color: {{ $t->primary_color }}">
                                            <span>Abrir Workspace de {{ $t->name }}</span>
                                            <span aria-hidden="true">→</span>
                                        </a>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ACTIVE TENANTS / WORKSPACES SECTION --}}
    <section id="entidades" aria-labelledby="entidades-heading" class="py-16 sm:py-20 bg-zinc-900/40 border-t border-zinc-800/80">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-10">
                <div>
                    <p class="text-xs font-mono uppercase tracking-wider text-emerald-400 font-semibold mb-2">[01] WORKSPACES MULTI-TENANT</p>
                    <h2 id="entidades-heading" class="text-3xl sm:text-4xl font-extrabold tracking-tight text-zinc-50">
                        Entidades Financieras Activas
                    </h2>
                    <p class="mt-2 text-sm sm:text-base text-zinc-300 max-w-2xl">
                        Cada workspace opera con su propia cartera, productos financieros, reglas de scoring y bitácora de auditoría.
                    </p>
                </div>
                <span class="self-start md:self-auto text-xs font-mono text-zinc-300 bg-zinc-900 px-3.5 py-2 rounded-xl border border-zinc-800">
                    {{ $tenants->count() }} entidades en PostgreSQL
                </span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                @foreach($tenants as $tenant)
                    <article class="ryoku-card rounded-2xl overflow-hidden flex flex-col transition-colors">
                        <div class="h-1.5 w-full" style="background-color: {{ $tenant->primary_color }}" aria-hidden="true"></div>

                        <div class="p-6 flex-1 flex flex-col">
                            <div class="flex items-start justify-between gap-3">
                                <div class="flex items-center gap-3">
                                    <div class="h-11 w-11 rounded-xl flex items-center justify-center text-white font-bold text-sm shrink-0"
                                         style="background-color: {{ $tenant->primary_color }}" aria-hidden="true">
                                        {{ strtoupper(substr($tenant->name, 0, 2)) }}
                                    </div>
                                    <div>
                                        <h3 class="text-lg font-bold text-zinc-50 leading-snug">{{ $tenant->name }}</h3>
                                        <p class="text-xs font-mono text-zinc-400">X-Tenant: {{ $tenant->slug }}</p>
                                    </div>
                                </div>
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-[11px] font-semibold bg-emerald-500/15 text-emerald-300 border border-emerald-500/30 shrink-0">
                                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-400" aria-hidden="true"></span>
                                    Activo
                                </span>
                            </div>

                            <dl class="grid grid-cols-3 gap-2.5 my-6 text-center tabular-nums">
                                <div class="rounded-xl bg-zinc-950/75 border border-zinc-800 p-3">
                                    <dt class="text-[11px] text-zinc-400">Solicitudes</dt>
                                    <dd class="text-lg font-bold text-zinc-50 font-mono mt-0.5">{{ $tenant->loan_applications_count }}</dd>
                                </div>
                                <div class="rounded-xl bg-zinc-950/75 border border-zinc-800 p-3">
                                    <dt class="text-[11px] text-zinc-400">Clientes</dt>
                                    <dd class="text-lg font-bold text-zinc-50 font-mono mt-0.5">{{ $tenant->applicants_count }}</dd>
                                </div>
                                <div class="rounded-xl bg-zinc-950/75 border border-zinc-800 p-3">
                                    <dt class="text-[11px] text-zinc-400">Productos</dt>
                                    <dd class="text-lg font-bold text-zinc-50 font-mono mt-0.5">{{ $tenant->credit_products_count }}</dd>
                                </div>
                            </dl>

                            <dl class="text-xs space-y-2 mb-6 bg-zinc-950/55 rounded-xl p-3.5 border border-zinc-800 tabular-nums">
                                <div class="flex justify-between items-center">
                                    <dt class="text-zinc-400">Score mínimo automático</dt>
                                    <dd class="font-semibold text-zinc-100 font-mono">{{ $tenant->setting('min_credit_score', 550) }} pts</dd>
                                </div>
                                <div class="flex justify-between items-center">
                                    <dt class="text-zinc-400">Tope aprobación estándar</dt>
                                    <dd class="font-semibold text-zinc-100 font-mono">${{ number_format((float) $tenant->setting('auto_approve_max_amount', 800), 2) }}</dd>
                                </div>
                            </dl>

                            <a href="{{ route('tenant.dashboard', $tenant) }}"
                               class="mt-auto w-full inline-flex justify-center items-center gap-2 min-h-[44px] px-4 rounded-xl text-sm font-bold text-white transition hover:opacity-90 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-400 focus-visible:ring-offset-2 focus-visible:ring-offset-zinc-900"
                               style="background-color: {{ $tenant->primary_color }}">
                                <span>Entrar al Workspace</span>
                                <span aria-hidden="true">→</span>
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    {{-- INTERACTIVE WORKFLOW STATE MACHINE EXPLORER --}}
    <section id="workflow" aria-labelledby="workflow-heading" class="py-16 sm:py-20 bg-zinc-950 border-t border-zinc-800/80">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="max-w-2xl mb-10">
                <p class="text-xs font-mono uppercase tracking-wider text-emerald-400 font-semibold mb-2">[02] MÁQUINA DE ESTADOS</p>
                <h2 id="workflow-heading" class="text-3xl sm:text-4xl font-extrabold tracking-tight text-zinc-50">
                    Explora el Ciclo de Vida del Crédito
                </h2>
                <p class="mt-2 text-sm sm:text-base text-zinc-300">
                    Selecciona cualquier estado para inspeccionar sus transiciones permitidas, actor responsable y evento de auditoría.
                </p>
            </div>

            <div class="ryoku-card rounded-2xl p-6 sm:p-8">
                <div class="flex flex-wrap gap-2 pb-6 border-b border-zinc-800" role="group" aria-label="Estados del ciclo de crédito">
                    @php
                        $workflowNodes = [
                            ['id' => 'submitted', 'label' => '1. Submitted'],
                            ['id' => 'scoring', 'label' => '2. Scoring'],
                            ['id' => 'under_review', 'label' => '3. Under Review'],
                            ['id' => 'approved', 'label' => '4. Approved'],
                            ['id' => 'disbursed', 'label' => '5. Disbursed'],
                            ['id' => 'rejected', 'label' => '6. Rejected'],
                        ];
                    @endphp
                    @foreach($workflowNodes as $idx => $node)
                        <button type="button"
                                onclick="selectWorkflowState('{{ $node['id'] }}')"
                                aria-pressed="{{ $idx === 0 ? 'true' : 'false' }}"
                                data-wf-state="{{ $node['id'] }}"
                                class="wf-btn min-h-[44px] px-4 rounded-xl text-xs font-mono font-semibold border transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-400 {{ $idx === 0 ? 'bg-emerald-400 text-zinc-950 border-emerald-300' : 'bg-zinc-950 text-zinc-200 border-zinc-800 hover:border-zinc-700 hover:text-white' }}">
                            {{ $node['label'] }}
                        </button>
                    @endforeach
                </div>

                <div id="wf-detail" aria-live="polite" class="grid grid-cols-1 lg:grid-cols-12 gap-6 pt-6 items-start">
                    <div class="lg:col-span-6 space-y-4">
                        <div>
                            <span id="wf-actor" class="inline-flex px-2.5 py-1 rounded-md text-[11px] font-mono font-semibold bg-emerald-500/15 text-emerald-300 border border-emerald-500/30">
                                ACTOR: API / Portal Web
                            </span>
                            <h3 id="wf-title" class="text-xl font-bold text-zinc-50 mt-3">Solicitud Recibida (submitted)</h3>
                            <p id="wf-desc" class="text-sm text-zinc-300 mt-1.5 leading-relaxed">
                                La solicitud supera la validación de esquema, se asocia al tenant activo y se despacha el job asíncrono de evaluación de riesgo.
                            </p>
                        </div>
                        <div>
                            <div class="text-xs font-mono text-zinc-400 mb-2">TRANSICIONES PERMITIDAS</div>
                            <div id="wf-transitions" class="flex flex-wrap gap-2">
                                <span class="px-2.5 py-1 rounded-lg text-xs font-mono bg-zinc-950 border border-zinc-800 text-emerald-300">→ scoring</span>
                                <span class="px-2.5 py-1 rounded-lg text-xs font-mono bg-zinc-950 border border-zinc-800 text-zinc-300">→ under_review</span>
                            </div>
                        </div>
                    </div>

                    <div class="lg:col-span-6">
                        <div class="text-xs font-mono text-zinc-400 mb-2">REGISTRO DE AUDITORÍA (JSON)</div>
                        <pre id="wf-json" class="bg-zinc-950 text-emerald-300 text-xs p-4 rounded-xl border border-zinc-800 font-mono overflow-x-auto">{
  "event": "application.submitted",
  "from": "draft",
  "to": "submitted",
  "queue_job": "EvaluateRiskJob",
  "isolated_by": "TenantScope"
}</pre>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- INTERACTIVE SCORING & POLICY MATCH SIMULATOR --}}
    <section id="simulador" aria-labelledby="simulador-heading" class="py-16 sm:py-20 bg-zinc-900/40 border-t border-zinc-800/80">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-start">
                <div class="lg:col-span-5">
                    <p class="text-xs font-mono uppercase tracking-wider text-emerald-400 font-semibold mb-2">[03] SIMULADOR DE POLÍTICAS</p>
                    <h2 id="simulador-heading" class="text-3xl sm:text-4xl font-extrabold tracking-tight text-zinc-50">
                        Scoring y Compatibilidad
                    </h2>
                    <p class="mt-3 text-sm sm:text-base text-zinc-300 leading-relaxed">
                        Ajusta los parámetros del solicitante para calcular la cuota, el desglose capital/interés y verificar qué entidades aprobarían automáticamente.
                    </p>

                    <div class="mt-7 space-y-6">
                        <div>
                            <div class="flex justify-between items-center text-xs font-semibold text-zinc-200 mb-2">
                                <label for="sim-amount">Monto Solicitado (USD)</label>
                                <span id="sim-amount-label" class="font-mono text-emerald-300 tabular-nums">$750</span>
                            </div>
                            <input id="sim-amount" type="range" min="100" max="5000" step="50" value="750"
                                   class="w-full h-2 rounded-lg bg-zinc-800 accent-emerald-400 cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-400">
                        </div>

                        <div>
                            <div class="flex justify-between items-center text-xs font-semibold text-zinc-200 mb-2">
                                <label for="sim-score">Score Crediticio (300 – 850 pts)</label>
                                <span id="sim-score-label" class="font-mono text-emerald-300 tabular-nums">680 pts</span>
                            </div>
                            <input id="sim-score" type="range" min="300" max="850" step="10" value="680"
                                   class="w-full h-2 rounded-lg bg-zinc-800 accent-emerald-400 cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-400">
                        </div>

                        <div>
                            <div class="flex justify-between items-center text-xs font-semibold text-zinc-200 mb-2">
                                <label for="sim-term">Plazo en Meses</label>
                                <span id="sim-term-label" class="font-mono text-emerald-300 tabular-nums">12 meses</span>
                            </div>
                            <input id="sim-term" type="range" min="3" max="24" step="3" value="12"
                                   class="w-full h-2 rounded-lg bg-zinc-800 accent-emerald-400 cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-400">
                        </div>
                    </div>
                </div>

                <div class="lg:col-span-7">
                    <div aria-live="polite" class="ryoku-card rounded-2xl p-6 sm:p-8 shadow-xl space-y-6">
                        <div class="flex flex-wrap items-center justify-between gap-3 pb-5 border-b border-zinc-800">
                            <div>
                                <div class="text-xs font-mono text-zinc-400">DECISIÓN ESTIMADA</div>
                                <div id="sim-decision" class="text-2xl sm:text-3xl font-extrabold text-emerald-300 mt-1">
                                    Aprobación Automática
                                </div>
                            </div>
                            <span id="sim-badge" class="px-3 py-1.5 rounded-lg text-xs font-bold bg-emerald-500/15 text-emerald-300 border border-emerald-500/30">
                                Riesgo Bajo · Tier A
                            </span>
                        </div>

                        <dl class="grid grid-cols-1 sm:grid-cols-3 gap-4 tabular-nums">
                            <div class="rounded-xl bg-zinc-950/75 border border-zinc-800 p-4">
                                <dt class="text-xs text-zinc-400">Cuota Mensual</dt>
                                <dd id="sim-installment" class="text-2xl font-extrabold text-zinc-50 mt-1 font-mono">$68.96</dd>
                            </div>
                            <div class="rounded-xl bg-zinc-950/75 border border-zinc-800 p-4">
                                <dt class="text-xs text-zinc-400">Tasa Anual</dt>
                                <dd id="sim-rate" class="text-2xl font-extrabold text-emerald-300 mt-1 font-mono">18.5%</dd>
                            </div>
                            <div class="rounded-xl bg-zinc-950/75 border border-zinc-800 p-4">
                                <dt class="text-xs text-zinc-400">Total a Pagar</dt>
                                <dd id="sim-total" class="text-2xl font-extrabold text-zinc-50 mt-1 font-mono">$827.52</dd>
                            </div>
                        </dl>

                        {{-- Capital vs Interest Bar --}}
                        <div>
                            <div class="flex justify-between text-xs font-mono text-zinc-300 mb-2 tabular-nums">
                                <span id="sim-cap-pct">Capital: 90.6%</span>
                                <span id="sim-int-pct">Interés: 9.4%</span>
                            </div>
                            <div class="h-2.5 w-full rounded-full bg-zinc-800 overflow-hidden flex" aria-hidden="true">
                                <div id="sim-cap-bar" class="bg-emerald-400 h-full" style="width: 90.6%"></div>
                                <div id="sim-int-bar" class="bg-zinc-500 h-full" style="width: 9.4%"></div>
                            </div>
                        </div>

                        {{-- Live Tenant Policy Compatibility --}}
                        <div class="pt-4 border-t border-zinc-800">
                            <div class="text-xs font-mono text-zinc-400 mb-3">COMPATIBILIDAD CON ENTIDADES ACTIVAS</div>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                                @foreach($tenants as $t)
                                    <div class="sim-tenant-match rounded-xl bg-zinc-950/75 border border-zinc-800 p-3 text-xs"
                                         data-min-score="{{ (int) $t->setting('min_credit_score', 550) }}"
                                         data-max-amount="{{ (float) $t->setting('auto_approve_max_amount', 800) }}">
                                        <div class="font-semibold text-zinc-100 truncate">{{ $t->name }}</div>
                                        <div class="sim-match-status font-mono text-[11px] text-emerald-300 mt-1">✓ Auto-aprobable</div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- API REST SECTION --}}
    <section id="api" aria-labelledby="api-heading" class="py-16 sm:py-20 bg-zinc-950 border-t border-zinc-800/80">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="ryoku-card rounded-2xl p-6 sm:p-8">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 mb-5">
                    <div>
                        <p class="text-xs font-mono uppercase tracking-wider text-emerald-400 font-semibold">[04] REST API v1</p>
                        <h2 id="api-heading" class="text-2xl font-extrabold text-zinc-50 mt-1">
                            Integración directa vía <code class="font-mono text-emerald-300">X-Tenant</code>
                        </h2>
                        <p class="text-sm text-zinc-300 mt-1">
                            Selecciona una entidad para generar el comando de consulta hacia la API REST.
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        @if($tenants->isNotEmpty())
                            <label for="api-tenant-select" class="sr-only">Seleccionar entidad para el comando cURL</label>
                            <select id="api-tenant-select"
                                    onchange="updateCurlSample(this.value)"
                                    class="min-h-[44px] text-xs font-mono rounded-xl bg-zinc-950 border border-zinc-700 text-zinc-100 px-3.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-400">
                                @foreach($tenants as $t)
                                    <option value="{{ $t->slug }}">{{ $t->slug }}</option>
                                @endforeach
                            </select>
                        @endif
                        <button type="button"
                                id="copy-curl-btn"
                                onclick="copyCurlCommand()"
                                class="min-h-[44px] px-4 rounded-xl text-xs font-bold bg-emerald-400 hover:bg-emerald-300 text-zinc-950 transition cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-300 focus-visible:ring-offset-2 focus-visible:ring-offset-zinc-900">
                            Copiar cURL
                        </button>
                    </div>
                </div>

                @php $firstSlug = $tenants->first()?->slug ?? 'fintech-rayo'; @endphp
                <pre id="curl-sample" class="bg-zinc-950 text-emerald-300 text-xs sm:text-sm p-4 rounded-xl overflow-x-auto font-mono border border-zinc-800">curl -H "Accept: application/json" -H "X-Tenant: {{ $firstSlug }}" {{ url('/api/v1/applications') }}</pre>
                <div id="copy-status" aria-live="polite" class="sr-only"></div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
<script>
    function selectHeroTenant(slug) {
        document.querySelectorAll('.hero-inspect-view').forEach(el => {
            el.classList.toggle('hidden', el.id !== 'inspect-' + slug);
        });
        document.querySelectorAll('.hero-tenant-tab').forEach(btn => {
            const active = btn.getAttribute('data-inspect-slug') === slug;
            btn.setAttribute('aria-selected', active ? 'true' : 'false');
            btn.className = 'hero-tenant-tab min-h-[36px] px-3 rounded-lg text-xs font-semibold border transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-400 ' +
                (active ? 'bg-zinc-800 border-emerald-400/60 text-white' : 'bg-zinc-950/70 border-zinc-800 text-zinc-300 hover:text-white hover:border-zinc-700');
        });
    }

    const workflowData = {
        submitted: {
            actor: 'ACTOR: API REST / Portal Web',
            title: 'Solicitud Recibida (submitted)',
            desc: 'La solicitud supera la validación de esquema, se asocia al tenant activo y se despacha el job asíncrono de evaluación de riesgo.',
            transitions: ['→ scoring', '→ under_review'],
            json: '{\n  "event": "application.submitted",\n  "from": "draft",\n  "to": "submitted",\n  "queue_job": "EvaluateRiskJob",\n  "isolated_by": "TenantScope"\n}'
        },
        scoring: {
            actor: 'ACTOR: Worker Cola (EvaluateRiskJob)',
            title: 'Evaluación Automática (scoring)',
            desc: 'El motor evalúa el score crediticio del solicitante y compara el monto contra los umbrales configurados en el tenant.',
            transitions: ['→ approved', '→ under_review', '→ rejected'],
            json: '{\n  "event": "application.scored",\n  "risk_score": 740,\n  "policy_threshold": 550,\n  "next_state": "approved"\n}'
        },
        under_review: {
            actor: 'ACTOR: Analista de Crédito',
            title: 'Revisión Manual (under_review)',
            desc: 'Casos que superan el tope automático o requieren verificación documental adicional pasan a la mesa de análisis.',
            transitions: ['→ approved', '→ needs_info', '→ rejected'],
            json: '{\n  "event": "application.under_review",\n  "documents_pending": 1,\n  "reviewer_required": true\n}'
        },
        approved: {
            actor: 'ACTOR: Motor / Comité de Crédito',
            title: 'Crédito Aprobado (approved)',
            desc: 'Condiciones financieras fijadas. El expediente queda listo para validación final de documentos y liberación de fondos.',
            transitions: ['→ disbursed'],
            json: '{\n  "event": "application.approved",\n  "docs_verified": true,\n  "ready_for_disbursement": true\n}'
        },
        disbursed: {
            actor: 'ACTOR: Tesorería / Desembolso',
            title: 'Desembolso Liquidado (disbursed)',
            desc: 'Fondos transferidos al solicitante con registro de referencia bancaria, fecha de liquidación e historial inmutable.',
            transitions: ['Estado Terminal'],
            json: '{\n  "event": "application.disbursed",\n  "status": "disbursed",\n  "disbursed_amount": 1200.00\n}'
        },
        rejected: {
            actor: 'ACTOR: Motor / Analista',
            title: 'Solicitud Rechazada (rejected)',
            desc: 'La solicitud no cumple la política de riesgo del tenant. Se conserva la trazabilidad completa para auditoría.',
            transitions: ['Estado Terminal'],
            json: '{\n  "event": "application.rejected",\n  "reason": "below_min_credit_score",\n  "audit_preserved": true\n}'
        }
    };

    function selectWorkflowState(stateId) {
        const data = workflowData[stateId];
        if (!data) return;

        document.querySelectorAll('.wf-btn').forEach(btn => {
            const active = btn.getAttribute('data-wf-state') === stateId;
            btn.setAttribute('aria-pressed', active ? 'true' : 'false');
            btn.className = 'wf-btn min-h-[44px] px-4 rounded-xl text-xs font-mono font-semibold border transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-400 ' +
                (active ? 'bg-emerald-400 text-zinc-950 border-emerald-300' : 'bg-zinc-950 text-zinc-200 border-zinc-800 hover:border-zinc-700 hover:text-white');
        });

        document.getElementById('wf-actor').textContent = data.actor;
        document.getElementById('wf-title').textContent = data.title;
        document.getElementById('wf-desc').textContent = data.desc;
        document.getElementById('wf-json').textContent = data.json;

        const transEl = document.getElementById('wf-transitions');
        transEl.innerHTML = data.transitions.map(t =>
            `<span class="px-2.5 py-1 rounded-lg text-xs font-mono bg-zinc-950 border border-zinc-800 text-emerald-300">${t}</span>`
        ).join('');
    }

    function updateCurlSample(slug) {
        const el = document.getElementById('curl-sample');
        if (!el) return;
        el.textContent = `curl -H "Accept: application/json" -H "X-Tenant: ${slug}" {{ url('/api/v1/applications') }}`;
    }

    function copyCurlCommand() {
        const sample = document.getElementById('curl-sample');
        const btn = document.getElementById('copy-curl-btn');
        const status = document.getElementById('copy-status');
        if (!sample || !btn) return;
        navigator.clipboard?.writeText(sample.innerText);
        btn.textContent = '¡Copiado!';
        if (status) status.textContent = 'Comando cURL copiado al portapapeles.';
        setTimeout(() => {
            btn.textContent = 'Copiar cURL';
            if (status) status.textContent = '';
        }, 1800);
    }

    (function initSimulator() {
        const amountEl = document.getElementById('sim-amount');
        const scoreEl = document.getElementById('sim-score');
        const termEl = document.getElementById('sim-term');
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
            let badgeClass = 'px-3 py-1.5 rounded-lg text-xs font-bold bg-amber-500/15 text-amber-300 border border-amber-500/30';
            let decisionClass = 'text-2xl sm:text-3xl font-extrabold text-amber-300 mt-1';

            if (score < 500) {
                rate = 34.0;
                decision = 'Rechazo Automático';
                badge = 'Riesgo Alto · Tier C';
                badgeClass = 'px-3 py-1.5 rounded-lg text-xs font-bold bg-rose-500/15 text-rose-300 border border-rose-500/30';
                decisionClass = 'text-2xl sm:text-3xl font-extrabold text-rose-300 mt-1';
            } else if (score >= 650 && amount <= 1500) {
                rate = 18.5;
                decision = 'Aprobación Automática';
                badge = 'Riesgo Bajo · Tier A';
                badgeClass = 'px-3 py-1.5 rounded-lg text-xs font-bold bg-emerald-500/15 text-emerald-300 border border-emerald-500/30';
                decisionClass = 'text-2xl sm:text-3xl font-extrabold text-emerald-300 mt-1';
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

            document.querySelectorAll('.sim-tenant-match').forEach(card => {
                const minScore = Number(card.getAttribute('data-min-score'));
                const maxAmount = Number(card.getAttribute('data-max-amount'));
                const statusEl = card.querySelector('.sim-match-status');
                if (score < minScore) {
                    statusEl.textContent = `✕ Score < ${minScore} pts`;
                    statusEl.className = 'sim-match-status font-mono text-[11px] text-rose-300 mt-1';
                } else if (amount <= maxAmount) {
                    statusEl.textContent = '✓ Auto-aprobable';
                    statusEl.className = 'sim-match-status font-mono text-[11px] text-emerald-300 mt-1';
                } else {
                    statusEl.textContent = `! Revisión (>$${maxAmount})`;
                    statusEl.className = 'sim-match-status font-mono text-[11px] text-amber-300 mt-1';
                }
            });
        }

        [amountEl, scoreEl, termEl].forEach(el => el.addEventListener('input', recalculate));
        recalculate();
    })();
</script>
@endpush
