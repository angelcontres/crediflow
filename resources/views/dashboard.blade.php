@extends('layouts.app')

@section('title', "{$tenant->name} — Panel de Microcréditos | CrediFlow")

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-8">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">{{ $tenant->name }}</h1>
            <p class="text-sm text-slate-600">
                Pipeline de originación, scoring automático, verificación documental y desembolsos.
            </p>
        </div>

        <a href="{{ route('tenant.applications.create', $tenant) }}"
           class="inline-flex items-center justify-center px-4 py-2.5 rounded-xl text-sm font-semibold text-white shadow-sm hover:opacity-90 transition"
           style="background-color: {{ $tenant->primary_color }}">
            + Nueva Solicitud
        </a>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
        <div class="bg-white rounded-2xl border border-slate-200 p-5">
            <div class="text-xs font-medium text-slate-500">Total Solicitudes</div>
            <div class="mt-2 text-2xl font-bold text-slate-900">{{ $metrics['total'] }}</div>
            <div class="mt-1 text-xs text-slate-500">En cartera del tenant</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-5">
            <div class="text-xs font-medium text-slate-500">En Flujo Activo</div>
            <div class="mt-2 text-2xl font-bold text-sky-700">
                {{ ($metrics['by_status']['submitted'] ?? 0) + ($metrics['by_status']['scoring'] ?? 0) + ($metrics['by_status']['under_review'] ?? 0) + ($metrics['by_status']['needs_info'] ?? 0) + ($metrics['by_status']['pending_approval'] ?? 0) }}
            </div>
            <div class="mt-1 text-xs text-slate-500">Pendientes de resolución</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-5">
            <div class="text-xs font-medium text-slate-500">Capital Desembolsado</div>
            <div class="mt-2 text-2xl font-bold text-emerald-700">${{ number_format($metrics['total_disbursed_amount'], 2) }}</div>
            <div class="mt-1 text-xs text-slate-500">{{ $metrics['by_status']['disbursed'] ?? 0 }} créditos liquidados</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-5">
            <div class="text-xs font-medium text-slate-500">Score Promedio / Cola</div>
            <div class="mt-2 text-2xl font-bold text-slate-900">
                {{ $metrics['avg_risk_score'] ?? '—' }} <span class="text-xs font-normal text-slate-500">pts</span>
            </div>
            <div class="mt-1 text-xs text-slate-500">Jobs en cola: {{ $metrics['pending_jobs'] }}</div>
        </div>
    </div>

    <div class="flex flex-wrap items-center gap-2 mb-6">
        <a href="{{ route('tenant.dashboard', $tenant) }}"
           class="px-3 py-1.5 rounded-full text-xs font-semibold transition {{ $selectedStatus === null ? 'bg-slate-900 text-white' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-100' }}">
            Todas ({{ $metrics['total'] }})
        </a>
        @foreach($statuses as $status)
            @php $count = $metrics['by_status'][$status->value] ?? 0; @endphp
            <a href="{{ route('tenant.dashboard', [$tenant, 'status' => $status->value]) }}"
               class="px-3 py-1.5 rounded-full text-xs font-semibold transition {{ $selectedStatus === $status->value ? 'bg-slate-900 text-white' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-100' }}">
                {{ $status->label() }} ({{ $count }})
            </a>
        @endforeach
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-5 py-3 text-left font-semibold">Código</th>
                    <th class="px-5 py-3 text-left font-semibold">Solicitante</th>
                    <th class="px-5 py-3 text-left font-semibold">Producto</th>
                    <th class="px-5 py-3 text-right font-semibold">Monto</th>
                    <th class="px-5 py-3 text-center font-semibold">Scoring</th>
                    <th class="px-5 py-3 text-left font-semibold">Estado</th>
                    <th class="px-5 py-3 text-right font-semibold">Acción</th>
                </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                @forelse($applications as $app)
                    <tr class="hover:bg-slate-50/80 transition">
                        <td class="px-5 py-3.5 font-mono text-xs font-semibold text-slate-800">
                            {{ $app->reference_code }}
                        </td>
                        <td class="px-5 py-3.5">
                            <div class="font-medium text-slate-900">{{ $app->applicant->full_name }}</div>
                            <div class="text-xs text-slate-500">Doc: {{ $app->applicant->document_number }}</div>
                        </td>
                        <td class="px-5 py-3.5">
                            <div class="text-slate-800">{{ $app->creditProduct->name }}</div>
                            <div class="text-xs text-slate-500">{{ $app->term_months }} meses · ${{ number_format((float) $app->estimated_monthly_payment, 2) }}/mes</div>
                        </td>
                        <td class="px-5 py-3.5 text-right font-semibold text-slate-900">
                            ${{ number_format((float) $app->requested_amount, 2) }}
                        </td>
                        <td class="px-5 py-3.5 text-center">
                            @if($app->risk_score !== null && $app->risk_tier)
                                <div class="font-bold text-slate-900">{{ $app->risk_score }}</div>
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-medium ring-1 ring-inset {{ $app->risk_tier->badgeClasses() }}">
                                    {{ $app->risk_tier->label() }}
                                </span>
                            @else
                                <span class="text-xs text-slate-400">Pendiente</span>
                            @endif
                        </td>
                        <td class="px-5 py-3.5">
                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold ring-1 ring-inset {{ $app->status->badgeClasses() }}">
                                {{ $app->status->label() }}
                            </span>
                        </td>
                        <td class="px-5 py-3.5 text-right">
                            <a href="{{ route('tenant.applications.show', [$tenant, $app->id]) }}"
                               class="inline-flex items-center px-3 py-1.5 rounded-lg text-xs font-semibold bg-slate-100 text-slate-800 hover:bg-slate-200">
                                Gestionar →
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-5 py-12 text-center">
                            <p class="text-sm font-medium text-slate-700">No hay solicitudes registradas para este filtro.</p>
                            <p class="text-xs text-slate-500 mt-1">Puedes limpiar el filtro o registrar una nueva solicitud en este tenant.</p>
                            <div class="mt-4 flex items-center justify-center gap-3">
                                @if($selectedStatus !== null)
                                    <a href="{{ route('tenant.dashboard', $tenant) }}"
                                       class="px-3.5 py-2 rounded-xl text-xs font-semibold border border-slate-300 text-slate-700 hover:bg-slate-100">
                                        Ver todas
                                    </a>
                                @endif
                                <a href="{{ route('tenant.applications.create', $tenant) }}"
                                   class="px-3.5 py-2 rounded-xl text-xs font-semibold text-white hover:opacity-90"
                                   style="background-color: {{ $tenant->primary_color }}">
                                    + Nueva Solicitud
                                </a>
                            </div>
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        @if($applications->hasPages())
            <div class="px-5 py-4 border-t border-slate-200">
                {{ $applications->links() }}
            </div>
        @endif
    </div>
@endsection
