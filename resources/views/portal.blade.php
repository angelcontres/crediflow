@extends('layouts.app')

@section('title', 'CrediFlow — Selector de Entidades (Tenants)')

@section('content')
    <div class="mb-10 rounded-3xl bg-white border border-slate-200/80 p-7 sm:p-9 shadow-sm relative overflow-hidden">
        <div class="absolute -right-16 -top-16 h-56 w-56 rounded-full bg-teal-50/80 blur-2xl pointer-events-none"></div>
        <div class="relative flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6">
            <div class="max-w-3xl">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-teal-50 text-teal-700 ring-1 ring-inset ring-teal-200 mb-3">
                    <span class="h-1.5 w-1.5 rounded-full bg-teal-500"></span>
                    Multi-Tenant Workflow Engine
                </span>
                <h1 class="text-3xl sm:text-4xl font-extrabold tracking-tight text-slate-900">
                    Motor de Originación y Desembolso de Microcréditos
                </h1>
                <p class="mt-3 text-slate-600 text-sm sm:text-base leading-relaxed">
                    Cada entidad opera con su propia cartera de solicitantes, productos financieros, reglas de scoring
                    y auditoría de flujo aislados automáticamente mediante <code class="font-mono text-xs bg-slate-100 text-slate-800 px-1.5 py-0.5 rounded border border-slate-200">TenantScope</code> y PostgreSQL.
                </p>
            </div>
            <div class="flex flex-wrap sm:flex-nowrap gap-3 shrink-0">
                <div class="rounded-2xl bg-slate-50 border border-slate-200/80 px-5 py-3.5 text-center min-w-[110px]">
                    <div class="text-2xl font-extrabold text-slate-900">{{ $tenants->count() }}</div>
                    <div class="text-[11px] font-medium text-slate-500 mt-0.5">Entidades Activas</div>
                </div>
                <div class="rounded-2xl bg-slate-50 border border-slate-200/80 px-5 py-3.5 text-center min-w-[110px]">
                    <div class="text-2xl font-extrabold text-teal-700">{{ $tenants->sum('loan_applications_count') }}</div>
                    <div class="text-[11px] font-medium text-slate-500 mt-0.5">Solicitudes Totales</div>
                </div>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-10">
        @foreach($tenants as $tenant)
            <div class="group bg-white rounded-2xl border border-slate-200/90 shadow-sm hover:shadow-lg hover:-translate-y-0.5 transition-all duration-200 overflow-hidden flex flex-col">
                <div class="h-2" style="background-color: {{ $tenant->primary_color }}"></div>
                <div class="p-6 flex-1 flex flex-col">
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex items-center gap-3">
                            <div class="h-10 w-10 rounded-xl flex items-center justify-center text-white font-extrabold text-sm shadow-sm shrink-0"
                                 style="background-color: {{ $tenant->primary_color }}">
                                {{ strtoupper(substr($tenant->name, 0, 2)) }}
                            </div>
                            <div>
                                <h2 class="text-lg font-bold text-slate-900 leading-tight">{{ $tenant->name }}</h2>
                                <p class="text-[11px] font-mono text-slate-500 mt-0.5">X-Tenant: {{ $tenant->slug }}</p>
                            </div>
                        </div>
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-200">
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                            Activo
                        </span>
                    </div>

                    <div class="grid grid-cols-3 gap-2.5 my-6 text-center">
                        <div class="rounded-xl bg-slate-50/90 border border-slate-100 p-3">
                            <div class="text-lg font-extrabold text-slate-900">{{ $tenant->loan_applications_count }}</div>
                            <div class="text-[11px] font-medium text-slate-500">Solicitudes</div>
                        </div>
                        <div class="rounded-xl bg-slate-50/90 border border-slate-100 p-3">
                            <div class="text-lg font-extrabold text-slate-900">{{ $tenant->applicants_count }}</div>
                            <div class="text-[11px] font-medium text-slate-500">Clientes</div>
                        </div>
                        <div class="rounded-xl bg-slate-50/90 border border-slate-100 p-3">
                            <div class="text-lg font-extrabold text-slate-900">{{ $tenant->credit_products_count }}</div>
                            <div class="text-[11px] font-medium text-slate-500">Productos</div>
                        </div>
                    </div>

                    <div class="text-xs text-slate-600 space-y-2 mb-6 bg-slate-50/60 rounded-xl p-3.5 border border-slate-100">
                        <div class="flex justify-between items-center">
                            <span class="text-slate-500">Score mínimo automático</span>
                            <span class="font-bold text-slate-900">{{ $tenant->setting('min_credit_score', 550) }} pts</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-slate-500">Tope revisión estándar</span>
                            <span class="font-bold text-slate-900">${{ number_format((float) $tenant->setting('auto_approve_max_amount', 800), 2) }}</span>
                        </div>
                    </div>

                    <a href="{{ route('tenant.dashboard', $tenant) }}"
                       class="mt-auto w-full inline-flex justify-center items-center gap-2 px-4 py-2.5 rounded-xl text-sm font-semibold text-white shadow-sm transition-all hover:opacity-95 group-hover:shadow"
                       style="background-color: {{ $tenant->primary_color }}">
                        <span>Entrar al Workspace</span>
                        <span class="transition-transform group-hover:translate-x-0.5">→</span>
                    </a>
                </div>
            </div>
        @endforeach
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/90 p-6 shadow-sm">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-3">
            <div>
                <h3 class="text-sm font-bold text-slate-900">Acceso vía API REST (Header X-Tenant)</h3>
                <p class="text-xs text-slate-600 mt-0.5">
                    También puedes consultar cualquier entidad enviando el encabezado <code class="font-mono bg-slate-100 px-1.5 py-0.5 rounded">X-Tenant</code>:
                </p>
            </div>
            <button type="button"
                    onclick="navigator.clipboard?.writeText(document.getElementById('curl-sample').innerText); this.textContent='¡Copiado!'; setTimeout(() => this.textContent='Copiar comando', 1800)"
                    class="self-start sm:self-auto px-3 py-1.5 rounded-lg text-xs font-semibold border border-slate-200 bg-slate-50 hover:bg-slate-100 text-slate-700 transition">
                Copiar comando
            </button>
        </div>
        <pre id="curl-sample" class="bg-slate-950 text-emerald-300 text-xs p-4 rounded-xl overflow-x-auto font-mono border border-slate-800">curl -H "Accept: application/json" -H "X-Tenant: fintech-rayo" http://127.0.0.1:8000/api/v1/applications</pre>
    </div>
@endsection
