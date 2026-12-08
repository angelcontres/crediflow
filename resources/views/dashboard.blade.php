@extends('layouts.app')

@section('title', "{$tenant->name} — Panel de Microcréditos | CrediFlow")

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-8">
        <div>
            <div class="flex items-center gap-2 text-xs font-medium text-slate-500 mb-1">
                <a href="{{ route('portal') }}" class="hover:text-slate-800">Portal</a>
                <span>/</span>
                <span class="font-mono">{{ $tenant->slug }}</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-slate-900">{{ $tenant->name }}</h1>
            <p class="text-sm text-slate-600 mt-0.5">
                Pipeline de originación, scoring automático, verificación documental y desembolsos.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('tenant.export', array_filter(['tenant' => $tenant, 'status' => $selectedStatus, 'q' => ($searchQuery ?? '') !== '' ? $searchQuery : null])) }}"
               class="inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl text-sm font-semibold border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 shadow-2xs transition">
                <span>↓</span>
                <span>Exportar CSV</span>
            </a>
            <a href="{{ route('tenant.applications.create', $tenant) }}"
               class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl text-sm font-semibold text-white shadow-sm hover:opacity-95 hover:shadow transition"
               style="background-color: {{ $tenant->primary_color }}">
                <span class="text-base leading-none">+</span>
                <span>Nueva Solicitud</span>
            </a>
        </div>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
        <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-500">Total Solicitudes</span>
                <span class="h-2 w-2 rounded-full bg-slate-400"></span>
            </div>
            <div class="mt-2.5 text-2xl sm:text-3xl font-extrabold text-slate-900">{{ $metrics['total'] }}</div>
            <div class="mt-1 text-xs text-slate-500">En cartera del tenant</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-500">En Flujo Activo</span>
                <span class="h-2 w-2 rounded-full bg-sky-500"></span>
            </div>
            <div class="mt-2.5 text-2xl sm:text-3xl font-extrabold text-sky-700">
                {{ ($metrics['by_status']['submitted'] ?? 0) + ($metrics['by_status']['scoring'] ?? 0) + ($metrics['by_status']['under_review'] ?? 0) + ($metrics['by_status']['needs_info'] ?? 0) + ($metrics['by_status']['pending_approval'] ?? 0) }}
            </div>
            <div class="mt-1 text-xs text-slate-500">Pendientes de resolución</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-500">Capital Desembolsado</span>
                <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
            </div>
            <div class="mt-2.5 text-2xl sm:text-3xl font-extrabold text-emerald-700">${{ number_format($metrics['total_disbursed_amount'], 2) }}</div>
            <div class="mt-1 text-xs text-slate-500">{{ $metrics['by_status']['disbursed'] ?? 0 }} créditos liquidados</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-500">Score Promedio / Cola</span>
                <span class="h-2 w-2 rounded-full bg-amber-500"></span>
            </div>
            <div class="mt-2.5 text-2xl sm:text-3xl font-extrabold text-slate-900">
                {{ $metrics['avg_risk_score'] ?? '—' }} <span class="text-xs font-medium text-slate-500">pts</span>
            </div>
            <div class="mt-1 text-xs text-slate-500">Jobs en cola: {{ $metrics['pending_jobs'] }}</div>
        </div>
    </div>

    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-6">
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('tenant.dashboard', array_filter(['tenant' => $tenant, 'q' => ($searchQuery ?? '') !== '' ? $searchQuery : null])) }}"
               class="px-3.5 py-1.5 rounded-full text-xs font-semibold transition shadow-2xs {{ $selectedStatus === null ? 'bg-slate-900 text-white' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-100' }}">
                Todas ({{ $metrics['total'] }})
            </a>
            @foreach($statuses as $status)
                @php $count = $metrics['by_status'][$status->value] ?? 0; @endphp
                <a href="{{ route('tenant.dashboard', array_filter(['tenant' => $tenant, 'status' => $status->value, 'q' => ($searchQuery ?? '') !== '' ? $searchQuery : null])) }}"
                   class="px-3.5 py-1.5 rounded-full text-xs font-semibold transition shadow-2xs {{ $selectedStatus === $status->value ? 'bg-slate-900 text-white' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-100' }}">
                    {{ $status->label() }} ({{ $count }})
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('tenant.dashboard', $tenant) }}" class="flex items-center gap-2 shrink-0">
            @if($selectedStatus)
                <input type="hidden" name="status" value="{{ $selectedStatus }}">
            @endif
            <div class="relative">
                <input type="search" name="q" value="{{ $searchQuery ?? '' }}"
                       placeholder="Buscar código, nombre o cédula..."
                       class="w-64 rounded-xl border border-slate-200 bg-white pl-3.5 pr-8 py-1.5 text-xs text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-300">
            </div>
            <button type="submit"
                    class="px-3.5 py-1.5 rounded-xl text-xs font-semibold bg-slate-900 text-white hover:bg-slate-800 transition">
                Buscar
            </button>
            @if(($searchQuery ?? '') !== '')
                <a href="{{ route('tenant.dashboard', array_filter(['tenant' => $tenant, 'status' => $selectedStatus])) }}"
                   class="px-2.5 py-1.5 rounded-xl text-xs font-semibold border border-slate-200 bg-white text-slate-600 hover:bg-slate-100 transition">
                    Limpiar
                </a>
            @endif
        </form>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50/90 text-[11px] uppercase tracking-wider text-slate-500">
                <tr>
                    <th class="px-5 py-3.5 text-left font-bold">Código</th>
                    <th class="px-5 py-3.5 text-left font-bold">Solicitante</th>
                    <th class="px-5 py-3.5 text-left font-bold">Producto</th>
                    <th class="px-5 py-3.5 text-right font-bold">Monto</th>
                    <th class="px-5 py-3.5 text-center font-bold">Scoring</th>
                    <th class="px-5 py-3.5 text-left font-bold">Estado</th>
                    <th class="px-5 py-3.5 text-right font-bold">Acción</th>
                </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                @forelse($applications as $app)
                    <tr class="hover:bg-slate-50/90 transition group">
                        <td class="px-5 py-4 font-mono text-xs font-bold text-slate-800 whitespace-nowrap">
                            {{ $app->reference_code }}
                        </td>
                        <td class="px-5 py-4">
                            <div class="flex items-center gap-2.5">
                                <span class="hidden sm:inline-flex h-8 w-8 rounded-full bg-slate-100 text-slate-700 text-xs font-bold items-center justify-center shrink-0">
                                    {{ strtoupper(substr($app->applicant->full_name, 0, 2)) }}
                                </span>
                                <div>
                                    <div class="font-semibold text-slate-900">{{ $app->applicant->full_name }}</div>
                                    <div class="text-xs text-slate-500">Doc: {{ $app->applicant->document_number }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="px-5 py-4">
                            <div class="font-medium text-slate-800">{{ $app->creditProduct->name }}</div>
                            <div class="text-xs text-slate-500">{{ $app->term_months }} meses · ${{ number_format((float) $app->estimated_monthly_payment, 2) }}/mes</div>
                        </td>
                        <td class="px-5 py-4 text-right font-bold text-slate-900 whitespace-nowrap">
                            ${{ number_format((float) $app->requested_amount, 2) }}
                        </td>
                        <td class="px-5 py-4 text-center">
                            @if($app->risk_score !== null && $app->risk_tier)
                                <div class="font-extrabold text-slate-900">{{ $app->risk_score }}</div>
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold ring-1 ring-inset {{ $app->risk_tier->badgeClasses() }}">
                                    {{ $app->risk_tier->label() }}
                                </span>
                            @else
                                <span class="text-xs text-slate-400">Pendiente</span>
                            @endif
                        </td>
                        <td class="px-5 py-4 whitespace-nowrap">
                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold ring-1 ring-inset {{ $app->status->badgeClasses() }}">
                                {{ $app->status->label() }}
                            </span>
                        </td>
                        <td class="px-5 py-4 text-right whitespace-nowrap">
                            <a href="{{ route('tenant.applications.show', [$tenant, $app->id]) }}"
                               class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl text-xs font-semibold bg-slate-100 text-slate-800 hover:bg-slate-900 hover:text-white transition">
                                <span>Gestionar</span>
                                <span>→</span>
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
