@extends('layouts.app')

@section('title', 'CrediFlow — Selector de Entidades (Tenants)')

@section('content')
    <div class="mb-8 flex flex-col md:flex-row md:items-end md:justify-between gap-4">
        <div>
            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-teal-50 text-teal-700 ring-1 ring-inset ring-teal-200 mb-3">
                Multi-Tenant Workflow Engine
            </span>
            <h1 class="text-3xl font-bold tracking-tight text-slate-900">
                Motor de Originar y Desembolsar Microcréditos
            </h1>
            <p class="mt-2 text-slate-600 max-w-3xl">
                Cada entidad opera con su propia cartera de solicitantes, productos financieros, reglas de scoring
                y auditoría de flujo aislados automáticamente mediante <code class="font-mono text-xs bg-slate-200/70 px-1.5 py-0.5 rounded">TenantScope</code> y PostgreSQL.
            </p>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-10">
        @foreach($tenants as $tenant)
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm hover:shadow-md transition overflow-hidden flex flex-col">
                <div class="h-2" style="background-color: {{ $tenant->primary_color }}"></div>
                <div class="p-6 flex-1 flex flex-col">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <h2 class="text-xl font-bold text-slate-900">{{ $tenant->name }}</h2>
                            <p class="text-xs font-mono text-slate-500 mt-0.5">X-Tenant: {{ $tenant->slug }}</p>
                        </div>
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700">
                            Activo
                        </span>
                    </div>

                    <div class="grid grid-cols-3 gap-3 my-6 text-center">
                        <div class="rounded-xl bg-slate-50 p-3">
                            <div class="text-lg font-bold text-slate-900">{{ $tenant->loan_applications_count }}</div>
                            <div class="text-[11px] text-slate-500">Solicitudes</div>
                        </div>
                        <div class="rounded-xl bg-slate-50 p-3">
                            <div class="text-lg font-bold text-slate-900">{{ $tenant->applicants_count }}</div>
                            <div class="text-[11px] text-slate-500">Clientes</div>
                        </div>
                        <div class="rounded-xl bg-slate-50 p-3">
                            <div class="text-lg font-bold text-slate-900">{{ $tenant->credit_products_count }}</div>
                            <div class="text-[11px] text-slate-500">Productos</div>
                        </div>
                    </div>

                    <div class="text-xs text-slate-600 space-y-1 mb-6">
                        <div class="flex justify-between">
                            <span>Score mínimo automático:</span>
                            <span class="font-semibold">{{ $tenant->setting('min_credit_score', 550) }} pts</span>
                        </div>
                        <div class="flex justify-between">
                            <span>Tope revisión estándar:</span>
                            <span class="font-semibold">${{ number_format((float) $tenant->setting('auto_approve_max_amount', 800), 2) }}</span>
                        </div>
                    </div>

                    <a href="{{ route('tenant.dashboard', $tenant) }}"
                       class="mt-auto w-full inline-flex justify-center items-center px-4 py-2.5 rounded-xl text-sm font-semibold text-white transition hover:opacity-90"
                       style="background-color: {{ $tenant->primary_color }}">
                        Entrar al Workspace →
                    </a>
                </div>
            </div>
        @endforeach
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-6">
        <h3 class="text-sm font-semibold text-slate-900 mb-2">Acceso vía API REST (Header X-Tenant)</h3>
        <p class="text-xs text-slate-600 mb-3">
            También puedes consultar cualquier entidad enviando el encabezado <code class="font-mono bg-slate-100 px-1.5 py-0.5 rounded">X-Tenant</code>:
        </p>
        <pre class="bg-slate-900 text-slate-100 text-xs p-4 rounded-xl overflow-x-auto font-mono">curl -H "Accept: application/json" -H "X-Tenant: fintech-rayo" http://127.0.0.1:8000/api/v1/applications</pre>
    </div>
@endsection
