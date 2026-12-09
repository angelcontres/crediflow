@extends('layouts.app')

@section('title', 'Mi Portal e Historial de Microcréditos — CrediFlow')

@push('styles')
<link href="https://fonts.googleapis.com/css2?family=Noto+Sans+JP:wght@500;700&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">
<style>
    .font-display { font-family: 'Space Grotesk', 'Inter', sans-serif; }
    .font-jp { font-family: 'Noto Sans JP', 'JetBrains Mono', sans-serif; }
    @keyframes fadeSlideUp {
        from { opacity: 0; transform: translateY(16px); }
        to { opacity: 1; transform: translateY(0); }
    }
    .portal-reveal {
        animation: fadeSlideUp 0.55s cubic-bezier(0.16, 1, 0.3, 1) forwards;
    }
    .hud-corner {
        position: absolute;
        width: 12px;
        height: 12px;
        border-color: rgba(52, 211, 153, 0.45);
        pointer-events: none;
    }
</style>
@endpush

@section('full_bleed')
<section aria-labelledby="track-heading" class="relative min-h-[calc(100vh-140px)] bg-[#050609] text-zinc-100 py-10 sm:py-14 overflow-hidden">
    <div class="absolute inset-0 bg-ryoku-grid pointer-events-none" aria-hidden="true"></div>
    <div class="absolute -top-28 left-1/2 -translate-x-1/2 h-96 w-[740px] rounded-full bg-emerald-500/15 blur-[145px] pointer-events-none" aria-hidden="true"></div>
    <div class="absolute bottom-0 right-0 h-80 w-80 rounded-full bg-indigo-500/15 blur-[135px] pointer-events-none" aria-hidden="true"></div>

    <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        {{-- Header --}}
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-8">
            <div>
                <p class="text-xs font-mono uppercase tracking-wider text-emerald-400 font-semibold">
                    CLIENT.PORTAL // <span class="font-jp">マイ履歴・審査状況</span>
                </p>
                <h1 id="track-heading" class="font-display text-3xl sm:text-4xl font-bold text-zinc-50 mt-1">
                    Mi Historial y Datos de Microcréditos
                </h1>
                <p class="text-sm text-zinc-400 mt-1.5 max-w-2xl">
                    Consulta tu perfil financiero, todas tus solicitudes históricas, cronograma de amortización, documentos KYC y bitácora en tiempo real.
                </p>
            </div>
            <a href="{{ route('public.apply') }}"
               class="self-start md:self-auto inline-flex items-center gap-2 min-h-[44px] px-5 rounded-xl text-xs font-bold bg-emerald-400 hover:bg-emerald-300 text-zinc-950 transition shadow-[0_0_22px_-6px_rgba(16,185,129,0.75)]">
                <span>+ Solicitar Nuevo Microcrédito</span>
            </a>
        </div>

        {{-- Dual Lookup Card --}}
        <div class="ryoku-card rounded-2xl p-5 sm:p-6 mb-8 relative">
            <span class="hud-corner top-2 left-2 border-t-2 border-l-2 rounded-tl" aria-hidden="true"></span>
            <span class="hud-corner top-2 right-2 border-t-2 border-r-2 rounded-tr" aria-hidden="true"></span>

            <div class="flex flex-wrap items-center gap-2 pb-4 mb-4 border-b border-zinc-800/90" role="tablist" aria-label="Modo de consulta">
                <button type="button"
                        id="lookup-tab-history"
                        onclick="switchLookupMode('history')"
                        class="min-h-[38px] px-4 rounded-xl text-xs font-semibold border transition cursor-pointer {{ $mode === 'history' ? 'bg-emerald-400 text-zinc-950 border-emerald-300' : 'bg-zinc-950 text-zinc-300 border-zinc-800 hover:border-zinc-700' }}">
                    Mi Historial Completo (Cédula + Correo)
                </button>
                <button type="button"
                        id="lookup-tab-code"
                        onclick="switchLookupMode('code')"
                        class="min-h-[38px] px-4 rounded-xl text-xs font-semibold border transition cursor-pointer {{ $mode !== 'history' ? 'bg-emerald-400 text-zinc-950 border-emerald-300' : 'bg-zinc-950 text-zinc-300 border-zinc-800 hover:border-zinc-700' }}">
                    Rastreo por Código (CF-... + Cédula)
                </button>
            </div>

            {{-- Form A: Full History (Document + Email) --}}
            <form id="form-lookup-history"
                  method="GET"
                  action="{{ route('public.track') }}"
                  class="{{ $mode === 'history' ? 'grid' : 'hidden' }} grid-cols-1 sm:grid-cols-12 gap-4 items-end">
                <input type="hidden" name="mode" value="history">
                <div class="sm:col-span-4">
                    <label for="hist-doc" class="block text-xs font-semibold text-zinc-300 mb-1.5">Cédula / Documento</label>
                    <input id="hist-doc" type="text" name="document" value="{{ $document }}" required placeholder="1723401120"
                           class="w-full min-h-[44px] px-3.5 rounded-xl bg-zinc-950 border border-zinc-700 text-sm font-mono text-zinc-100 placeholder-zinc-500 focus:outline-none focus:ring-2 focus:ring-emerald-400">
                </div>
                <div class="sm:col-span-5">
                    <label for="hist-email" class="block text-xs font-semibold text-zinc-300 mb-1.5">Correo electrónico registrado</label>
                    <input id="hist-email" type="email" name="email" value="{{ $email }}" required placeholder="tu@correo.com"
                           class="w-full min-h-[44px] px-3.5 rounded-xl bg-zinc-950 border border-zinc-700 text-sm text-zinc-100 placeholder-zinc-500 focus:outline-none focus:ring-2 focus:ring-emerald-400">
                </div>
                <div class="sm:col-span-3">
                    <button type="submit" class="w-full min-h-[44px] px-4 rounded-xl text-sm font-bold bg-emerald-400 hover:bg-emerald-300 text-zinc-950 transition cursor-pointer">
                        Ver Mi Historial →
                    </button>
                </div>
            </form>

            {{-- Form B: Quick Code Tracking (Code + Document) --}}
            <form id="form-lookup-code"
                  method="GET"
                  action="{{ route('public.track') }}"
                  class="{{ $mode !== 'history' ? 'grid' : 'hidden' }} grid-cols-1 sm:grid-cols-12 gap-4 items-end">
                <input type="hidden" name="mode" value="code">
                <div class="sm:col-span-5">
                    <label for="track-code" class="block text-xs font-semibold text-zinc-300 mb-1.5">Código de Referencia</label>
                    <input id="track-code" type="text" name="code" value="{{ $code }}" required placeholder="CF-20261209-XXXX"
                           class="w-full min-h-[44px] px-3.5 rounded-xl bg-zinc-950 border border-zinc-700 text-sm font-mono uppercase text-zinc-100 placeholder-zinc-500 focus:outline-none focus:ring-2 focus:ring-emerald-400">
                </div>
                <div class="sm:col-span-4">
                    <label for="track-doc" class="block text-xs font-semibold text-zinc-300 mb-1.5">Cédula / Documento</label>
                    <input id="track-doc" type="text" name="document" value="{{ $document }}" required placeholder="1723456789"
                           class="w-full min-h-[44px] px-3.5 rounded-xl bg-zinc-950 border border-zinc-700 text-sm font-mono text-zinc-100 placeholder-zinc-500 focus:outline-none focus:ring-2 focus:ring-emerald-400">
                </div>
                <div class="sm:col-span-3">
                    <button type="submit" class="w-full min-h-[44px] px-4 rounded-xl text-sm font-bold bg-emerald-400 hover:bg-emerald-300 text-zinc-950 transition cursor-pointer">
                        Consultar →
                    </button>
                </div>
            </form>
        </div>

        @if($notFound)
            <div role="alert" class="rounded-2xl border border-rose-500/40 bg-rose-950/50 p-5 text-sm text-rose-200 mb-8">
                No encontramos una solicitud o perfil con los datos ingresados. Verifica tu documento, código o correo electrónico e inténtalo de nuevo.
            </div>
        @endif

        @if($applicantProfile)
            @php
                $income = (float) $applicantProfile->monthly_income;
                $expenses = (float) $applicantProfile->monthly_expenses;
                $netIncome = $applicantProfile->netMonthlyIncome();
                $expenseRatio = $income > 0 ? min(100, round(($expenses / $income) * 100, 1)) : 0;
                $netRatio = max(0, 100 - $expenseRatio);
                $avgScore = $clientStats['avg_score'] ?? ($application?->risk_score ?? 0);
                $gaugeCircumference = 2 * pi() * 34;
                $gaugeRatio = $avgScore > 0 ? min(1, max(0.05, ($avgScore - 300) / 550)) : 0.05;
                $gaugeOffset = round($gaugeCircumference * (1 - $gaugeRatio), 2);
                $gaugeColor = $avgScore >= 650 ? '#34d399' : ($avgScore >= 500 ? '#fbbf24' : '#fb7185');
            @endphp

            {{-- ================================================================
                 CLIENT PROFILE + PERSONAL KPIS HUD
            ================================================================ --}}
            <div class="portal-reveal grid grid-cols-1 lg:grid-cols-12 gap-6 mb-8">
                {{-- Personal & Financial Profile Card --}}
                <div class="lg:col-span-5 ryoku-card rounded-2xl p-6 flex flex-col justify-between">
                    <div>
                        <div class="flex items-start justify-between gap-3 pb-4 border-b border-zinc-800/90">
                            <div class="flex items-center gap-3.5 min-w-0">
                                <span class="h-12 w-12 rounded-2xl bg-emerald-500/20 border border-emerald-500/40 text-emerald-300 font-display font-bold text-base flex items-center justify-center shrink-0">
                                    {{ strtoupper(substr($applicantProfile->full_name, 0, 2)) }}
                                </span>
                                <div class="min-w-0">
                                    <div class="text-[10px] font-mono uppercase tracking-wider text-emerald-400">PERFIL FINANCIERO</div>
                                    <h2 class="text-lg font-bold text-zinc-50 truncate">{{ $applicantProfile->full_name }}</h2>
                                    <div class="text-xs font-mono text-zinc-400 truncate">{{ $applicantProfile->document_number }} · {{ $applicantProfile->email }}</div>
                                </div>
                            </div>
                            <span class="px-2.5 py-1 rounded-lg text-[10px] font-mono uppercase bg-zinc-900 border border-zinc-700 text-zinc-300 shrink-0">
                                {{ $applicantProfile->employment_type }}
                            </span>
                        </div>

                        <dl class="grid grid-cols-3 gap-2.5 mt-4 text-center tabular-nums">
                            <div class="rounded-xl bg-zinc-950/90 border border-zinc-800 p-3">
                                <dt class="text-[10px] text-zinc-400">Ingresos</dt>
                                <dd class="text-sm font-bold font-mono text-emerald-300 mt-0.5">${{ number_format($income, 0) }}</dd>
                            </div>
                            <div class="rounded-xl bg-zinc-950/90 border border-zinc-800 p-3">
                                <dt class="text-[10px] text-zinc-400">Gastos</dt>
                                <dd class="text-sm font-bold font-mono text-rose-300 mt-0.5">${{ number_format($expenses, 0) }}</dd>
                            </div>
                            <div class="rounded-xl bg-zinc-950/90 border border-zinc-800 p-3">
                                <dt class="text-[10px] text-zinc-400">Cap. Neta</dt>
                                <dd class="text-sm font-bold font-mono text-zinc-100 mt-0.5">${{ number_format($netIncome, 0) }}</dd>
                            </div>
                        </dl>
                    </div>

                    <div class="mt-4 pt-4 border-t border-zinc-800/80">
                        <div class="flex justify-between text-[11px] font-mono text-zinc-400 mb-1.5 tabular-nums">
                            <span>Capacidad libre: {{ $netRatio }}%</span>
                            <span>Historial: {{ $applicantProfile->credit_history_months }} meses</span>
                        </div>
                        <div class="h-2 w-full rounded-full bg-zinc-800 overflow-hidden flex" aria-hidden="true">
                            <div class="bg-emerald-400 h-full" style="width: {{ $netRatio }}%"></div>
                            <div class="bg-rose-400/75 h-full" style="width: {{ $expenseRatio }}%"></div>
                        </div>
                    </div>
                </div>

                {{-- Score Radial Gauge + Personal KPIs --}}
                <div class="lg:col-span-7 ryoku-card rounded-2xl p-6 flex flex-col justify-between">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-5 border-b border-zinc-800/90">
                        <div class="flex items-center gap-4">
                            <div class="relative h-20 w-20 shrink-0" aria-hidden="true">
                                <svg viewBox="0 0 84 84" class="h-full w-full -rotate-90">
                                    <circle cx="42" cy="42" r="34" fill="none" stroke="rgba(63,63,70,0.45)" stroke-width="7"/>
                                    <circle cx="42" cy="42" r="34" fill="none"
                                            stroke="{{ $gaugeColor }}" stroke-width="7" stroke-linecap="round"
                                            stroke-dasharray="{{ round($gaugeCircumference, 2) }}"
                                            stroke-dashoffset="{{ $gaugeOffset }}"/>
                                </svg>
                                <div class="absolute inset-0 flex flex-col items-center justify-center tabular-nums">
                                    <span class="font-mono text-base font-extrabold text-zinc-50 leading-none">{{ $avgScore ?: '—' }}</span>
                                    <span class="text-[9px] font-mono text-zinc-400 mt-0.5">SCORE</span>
                                </div>
                            </div>
                            <div>
                                <div class="text-[11px] font-mono text-zinc-400">RESUMEN DE TU HISTORIAL</div>
                                <div class="font-display text-2xl font-bold text-zinc-50 mt-0.5">
                                    {{ $clientStats['total_applications'] }} {{ $clientStats['total_applications'] === 1 ? 'Solicitud Registrada' : 'Solicitudes Registradas' }}
                                </div>
                                <div class="text-xs text-zinc-400 mt-0.5">Datos sincronizados en tiempo real desde PostgreSQL.</div>
                            </div>
                        </div>
                    </div>

                    <dl class="grid grid-cols-1 sm:grid-cols-3 gap-3.5 mt-5 tabular-nums">
                        <div class="rounded-xl bg-zinc-950/90 border border-zinc-800 p-4">
                            <dt class="text-[11px] text-zinc-400">Total Solicitado</dt>
                            <dd class="text-xl font-extrabold font-mono text-zinc-50 mt-1">${{ number_format($clientStats['total_requested'], 2) }}</dd>
                        </div>
                        <div class="rounded-xl bg-zinc-950/90 border border-zinc-800 p-4">
                            <dt class="text-[11px] text-zinc-400">Total Desembolsado</dt>
                            <dd class="text-xl font-extrabold font-mono text-emerald-300 mt-1">${{ number_format($clientStats['total_disbursed'], 2) }}</dd>
                        </div>
                        <div class="rounded-xl bg-zinc-950/90 border border-zinc-800 p-4">
                            <dt class="text-[11px] text-zinc-400">Teléfono de Contacto</dt>
                            <dd class="text-base font-bold font-mono text-zinc-200 mt-1.5">{{ $applicantProfile->phone ?: 'No registrado' }}</dd>
                        </div>
                    </dl>
                </div>
            </div>

            {{-- ================================================================
                 HISTORY LIST + SELECTED MICROCREDIT DETAIL TABS
            ================================================================ --}}
            <div class="portal-reveal grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                {{-- Left: All Historical Applications --}}
                <aside class="lg:col-span-4 ryoku-card rounded-2xl p-5 space-y-3">
                    <div class="flex items-center justify-between pb-3 border-b border-zinc-800">
                        <h3 class="text-xs font-mono uppercase tracking-wider text-emerald-400 font-semibold">Historial de Solicitudes</h3>
                        <span class="text-[11px] font-mono text-zinc-400">{{ $historyApplications->count() }}</span>
                    </div>

                    <div class="space-y-2.5 max-h-[540px] overflow-y-auto pr-1">
                        @foreach($historyApplications as $item)
                            @php
                                $isSelected = $application && $application->id === $item->id;
                                $itemUrl = $mode === 'history'
                                    ? route('public.track', ['mode' => 'history', 'document' => $document, 'email' => $email, 'ref' => $item->reference_code])
                                    : route('public.track', ['mode' => 'code', 'code' => $item->reference_code, 'document' => $document]);
                            @endphp
                            <a href="{{ $itemUrl }}"
                               class="block p-3.5 rounded-xl border transition {{ $isSelected ? 'bg-zinc-900 border-emerald-400/70 shadow-[0_0_20px_-8px_rgba(16,185,129,0.6)]' : 'bg-zinc-950/80 border-zinc-800 hover:border-zinc-700' }}">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-mono font-bold {{ $isSelected ? 'text-emerald-300' : 'text-zinc-100' }}">{{ $item->reference_code }}</span>
                                    <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-zinc-800 text-zinc-200 border border-zinc-700">
                                        {{ $item->status->label() }}
                                    </span>
                                </div>
                                <div class="mt-1.5 flex items-baseline justify-between tabular-nums">
                                    <span class="text-sm font-extrabold font-mono text-zinc-50">${{ number_format((float) $item->requested_amount, 2) }}</span>
                                    <span class="text-[11px] font-mono text-zinc-400">{{ $item->term_months }}m · {{ $item->created_at?->format('Y-m-d') }}</span>
                                </div>
                                <div class="text-[11px] text-zinc-400 truncate mt-1">{{ $item->tenant?->name }} · {{ $item->creditProduct?->name }}</div>
                            </a>
                        @endforeach
                    </div>
                </aside>

                {{-- Right: Selected Application Deep Detail --}}
                @if($application)
                    @php
                        $pipelineSteps = [
                            \App\Enums\LoanStatus::SUBMITTED,
                            \App\Enums\LoanStatus::SCORING,
                            \App\Enums\LoanStatus::UNDER_REVIEW,
                            \App\Enums\LoanStatus::APPROVED,
                            \App\Enums\LoanStatus::DISBURSED,
                        ];
                        $statusOrder = [
                            'submitted' => 0, 'scoring' => 1, 'under_review' => 2,
                            'needs_info' => 2, 'pending_approval' => 2,
                            'approved' => 3, 'disbursed' => 4, 'rejected' => -1, 'cancelled' => -1,
                        ];
                        $currIdx = $statusOrder[$application->status->value] ?? 0;
                    @endphp
                    <div class="lg:col-span-8 ryoku-card rounded-2xl p-6 sm:p-7 space-y-6">
                        <div class="flex flex-wrap items-start justify-between gap-4 pb-5 border-b border-zinc-800/90">
                            <div>
                                <div class="text-xs font-mono text-zinc-400">{{ $application->tenant?->name }} · {{ $application->creditProduct?->name }}</div>
                                <h2 class="font-display text-2xl sm:text-3xl font-bold font-mono text-zinc-50 mt-1">{{ $application->reference_code }}</h2>
                                <p class="text-xs text-zinc-400 mt-1">{{ $application->purpose }}</p>
                            </div>
                            <span class="px-3.5 py-1.5 rounded-xl text-xs font-bold bg-emerald-500/15 text-emerald-300 border border-emerald-500/35">
                                {{ $application->status->label() }}
                            </span>
                        </div>

                        {{-- Visual 5-Stage Pipeline Stepper --}}
                        <div class="grid grid-cols-5 gap-2 text-center text-[10px] font-mono">
                            @foreach($pipelineSteps as $idx => $step)
                                @php
                                    $done = $currIdx > $idx || ($application->status === \App\Enums\LoanStatus::DISBURSED && $idx === 4);
                                    $active = $currIdx === $idx && ! $application->status->isTerminal();
                                @endphp
                                <div class="p-2 rounded-xl border {{ $done ? 'bg-emerald-500/15 border-emerald-500/40 text-emerald-300' : ($active ? 'bg-sky-500/15 border-sky-400/50 text-sky-300' : 'bg-zinc-950 border-zinc-800 text-zinc-500') }}">
                                    <div class="font-bold">{{ $done ? '✓' : '0'.($idx + 1) }}</div>
                                    <div class="truncate mt-0.5">{{ $step->label() }}</div>
                                </div>
                            @endforeach
                        </div>

                        {{-- Detail Tabs --}}
                        <div class="flex flex-wrap gap-2 border-b border-zinc-800 pb-3" role="tablist">
                            <button type="button" onclick="showDetailTab('summary', this)" class="detail-tab px-3.5 py-2 rounded-lg text-xs font-semibold bg-zinc-800 text-white border border-emerald-400/50 cursor-pointer">
                                Resumen Financiero
                            </button>
                            <button type="button" onclick="showDetailTab('schedule', this)" class="detail-tab px-3.5 py-2 rounded-lg text-xs font-semibold bg-zinc-950 text-zinc-400 border border-zinc-800 hover:text-white cursor-pointer">
                                Tabla de Amortización ({{ count($amortizationSchedule) }} cuotas)
                            </button>
                            <button type="button" onclick="showDetailTab('audit', this)" class="detail-tab px-3.5 py-2 rounded-lg text-xs font-semibold bg-zinc-950 text-zinc-400 border border-zinc-800 hover:text-white cursor-pointer">
                                KYC y Bitácora ({{ $application->workflowLogs->count() }})
                            </button>
                        </div>

                        {{-- TAB 1: Financial Summary + Disbursement --}}
                        <div id="tab-panel-summary" class="detail-panel space-y-5">
                            <dl class="grid grid-cols-2 sm:grid-cols-4 gap-3 tabular-nums">
                                <div class="rounded-xl bg-zinc-950 border border-zinc-800 p-3.5">
                                    <dt class="text-[11px] text-zinc-400">Monto</dt>
                                    <dd class="text-lg font-bold font-mono text-zinc-100 mt-0.5">${{ number_format((float) $application->requested_amount, 2) }}</dd>
                                </div>
                                <div class="rounded-xl bg-zinc-950 border border-zinc-800 p-3.5">
                                    <dt class="text-[11px] text-zinc-400">Cuota Mensual</dt>
                                    <dd class="text-lg font-bold font-mono text-emerald-300 mt-0.5">${{ number_format((float) $application->estimated_monthly_payment, 2) }}</dd>
                                </div>
                                <div class="rounded-xl bg-zinc-950 border border-zinc-800 p-3.5">
                                    <dt class="text-[11px] text-zinc-400">Tasa Anual</dt>
                                    <dd class="text-lg font-bold font-mono text-zinc-100 mt-0.5">{{ number_format((float) $application->interest_rate, 2) }}%</dd>
                                </div>
                                <div class="rounded-xl bg-zinc-950 border border-zinc-800 p-3.5">
                                    <dt class="text-[11px] text-zinc-400">Score Evaluado</dt>
                                    <dd class="text-lg font-bold font-mono text-zinc-100 mt-0.5">{{ $application->risk_score ? $application->risk_score . ' pts' : 'Pendiente' }}</dd>
                                </div>
                            </dl>

                            @if($application->disbursement)
                                <div class="rounded-xl bg-emerald-950/60 border border-emerald-500/40 p-4 text-xs text-emerald-200 space-y-1">
                                    <div class="font-bold text-emerald-300 uppercase font-mono">✓ Comprobante de Desembolso Liquidado</div>
                                    <div>Referencia bancaria: <code class="font-mono font-bold">{{ $application->disbursement->transaction_reference }}</code></div>
                                    <div>Monto acreditado: <strong>${{ number_format((float) $application->disbursement->amount, 2) }}</strong> vía {{ $application->disbursement->channel }} (Cuenta: {{ $application->disbursement->destination_account }})</div>
                                </div>
                            @endif
                        </div>

                        {{-- TAB 2: Amortization Schedule --}}
                        <div id="tab-panel-schedule" class="detail-panel hidden">
                            <div class="overflow-x-auto rounded-xl border border-zinc-800 bg-zinc-950">
                                <table class="w-full text-left text-xs font-mono tabular-nums">
                                    <thead class="bg-zinc-900 text-zinc-400 border-b border-zinc-800">
                                        <tr>
                                            <th class="px-3.5 py-2.5">Mes</th>
                                            <th class="px-3.5 py-2.5">Cuota</th>
                                            <th class="px-3.5 py-2.5">Capital</th>
                                            <th class="px-3.5 py-2.5">Interés</th>
                                            <th class="px-3.5 py-2.5 text-right">Saldo</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-zinc-800/70 text-zinc-200">
                                        @foreach($amortizationSchedule as $row)
                                            <tr class="hover:bg-zinc-900/60">
                                                <td class="px-3.5 py-2 text-zinc-400">#{{ $row['installment'] }}</td>
                                                <td class="px-3.5 py-2 font-bold text-emerald-300">${{ number_format((float) $row['payment'], 2) }}</td>
                                                <td class="px-3.5 py-2">${{ number_format((float) $row['principal'], 2) }}</td>
                                                <td class="px-3.5 py-2 text-zinc-400">${{ number_format((float) $row['interest'], 2) }}</td>
                                                <td class="px-3.5 py-2 text-right">${{ number_format((float) $row['balance'], 2) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        {{-- TAB 3: KYC Documents & Audit Timeline --}}
                        <div id="tab-panel-audit" class="detail-panel hidden space-y-5">
                            <div>
                                <h3 class="text-xs font-mono uppercase tracking-wider text-zinc-400 mb-2.5">Documentos KYC</h3>
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                                    @foreach($application->documents as $doc)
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
                                <h3 class="text-xs font-mono uppercase tracking-wider text-zinc-400 mb-2.5">Historial Cronológico de Estados</h3>
                                <ol class="space-y-2.5 border-l border-zinc-800 pl-4 ml-1.5">
                                    @foreach($application->workflowLogs->sortByDesc('created_at') as $log)
                                        <li class="relative bg-zinc-950/90 border border-zinc-800 rounded-xl p-3 text-xs">
                                            <span class="absolute -left-[21px] top-4 h-2.5 w-2.5 rounded-full bg-emerald-400"></span>
                                            <div class="flex flex-wrap items-center justify-between gap-2 font-mono text-[11px]">
                                                <span class="text-emerald-300 font-semibold">{{ $log->from_status ? "{$log->from_status} → {$log->to_status}" : $log->to_status }}</span>
                                                <span class="text-zinc-500">{{ $log->created_at?->format('Y-m-d H:i') }}</span>
                                            </div>
                                            @if($log->comment)
                                                <p class="text-zinc-300 mt-1">{{ $log->comment }}</p>
                                            @endif
                                            <div class="text-[10px] font-mono text-zinc-500 mt-1">Actor: {{ $log->actor_name }}</div>
                                        </li>
                                    @endforeach
                                </ol>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        @endif
    </div>
</section>
@endsection

@push('scripts')
<script>
    function switchLookupMode(mode) {
        const isHistory = mode === 'history';
        document.getElementById('form-lookup-history').classList.toggle('hidden', !isHistory);
        document.getElementById('form-lookup-history').classList.toggle('grid', isHistory);
        document.getElementById('form-lookup-code').classList.toggle('hidden', isHistory);
        document.getElementById('form-lookup-code').classList.toggle('grid', !isHistory);

        const activeCls = 'min-h-[38px] px-4 rounded-xl text-xs font-semibold border transition cursor-pointer bg-emerald-400 text-zinc-950 border-emerald-300';
        const idleCls = 'min-h-[38px] px-4 rounded-xl text-xs font-semibold border transition cursor-pointer bg-zinc-950 text-zinc-300 border-zinc-800 hover:border-zinc-700';
        document.getElementById('lookup-tab-history').className = isHistory ? activeCls : idleCls;
        document.getElementById('lookup-tab-code').className = !isHistory ? activeCls : idleCls;
    }

    function showDetailTab(name, btn) {
        document.querySelectorAll('.detail-panel').forEach(p => p.classList.add('hidden'));
        document.getElementById('tab-panel-' + name)?.classList.remove('hidden');

        document.querySelectorAll('.detail-tab').forEach(t => {
            t.className = 'detail-tab px-3.5 py-2 rounded-lg text-xs font-semibold bg-zinc-950 text-zinc-400 border border-zinc-800 hover:text-white cursor-pointer';
        });
        if (btn) {
            btn.className = 'detail-tab px-3.5 py-2 rounded-lg text-xs font-semibold bg-zinc-800 text-white border border-emerald-400/50 cursor-pointer';
        }
    }
</script>
@endpush
