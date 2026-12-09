@extends('layouts.app')

@section('title', "Ajustes White-Label — {$tenant->name}")

@section('content')
    <div class="mb-6">
        <p class="text-xs font-mono uppercase tracking-wider text-zinc-500">CONFIGURACIÓN · WHITE-LABEL & POLÍTICAS</p>
        <h1 class="text-2xl font-extrabold text-zinc-900 mt-0.5">Ajustes de la Entidad</h1>
        <p class="text-sm text-zinc-600 mt-1">Personaliza la identidad visual y los umbrales automáticos del motor de scoring para {{ $tenant->name }}.</p>
    </div>

    <form method="POST" action="{{ route('tenant.settings.update', $tenant) }}" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        @csrf
        @method('PUT')

        <div class="lg:col-span-7 bg-white rounded-2xl border border-zinc-200 p-6 space-y-5">
            <h2 class="text-base font-bold text-zinc-900 pb-3 border-b border-zinc-200">Identidad y Políticas de Riesgo</h2>

            <div>
                <label for="set-name" class="block text-xs font-semibold text-zinc-700 mb-1.5">Nombre comercial de la entidad</label>
                <input id="set-name" type="text" name="name" value="{{ old('name', $tenant->name) }}" required
                       class="w-full min-h-[44px] px-3.5 rounded-xl border border-zinc-300 text-sm">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="set-color" class="block text-xs font-semibold text-zinc-700 mb-1.5">Color de marca (Accent)</label>
                    <div class="flex items-center gap-3">
                        <input id="set-color" type="color" name="primary_color" value="{{ old('primary_color', $tenant->primary_color) }}" required
                               oninput="document.getElementById('color-hex-preview').textContent = this.value; document.getElementById('brand-preview-btn').style.backgroundColor = this.value;"
                               class="h-11 w-16 p-1 rounded-xl border border-zinc-300 cursor-pointer bg-transparent">
                        <span id="color-hex-preview" class="font-mono text-xs text-zinc-400">{{ old('primary_color', $tenant->primary_color) }}</span>
                    </div>
                    <div class="flex flex-wrap gap-1.5 mt-2.5">
                        @foreach(['#10b981', '#2563eb', '#0f766e', '#d97706', '#f43f5e', '#8b5cf6'] as $preset)
                            <button type="button"
                                    onclick="document.getElementById('set-color').value='{{ $preset }}'; document.getElementById('set-color').dispatchEvent(new Event('input'));"
                                    class="h-6 w-6 rounded-lg border border-zinc-600 cursor-pointer"
                                    style="background-color: {{ $preset }}"
                                    aria-label="Usar color {{ $preset }}"></button>
                        @endforeach
                    </div>
                </div>

                <div>
                    <label for="set-currency" class="block text-xs font-semibold text-zinc-700 mb-1.5">Moneda operativa</label>
                    <select id="set-currency" name="currency" required class="w-full min-h-[44px] px-3 rounded-xl border border-zinc-300 text-sm font-mono">
                        @foreach(['USD', 'EUR', 'MXN', 'COP', 'PEN'] as $curr)
                            <option value="{{ $curr }}" {{ old('currency', $tenant->setting('currency', 'USD')) === $curr ? 'selected' : '' }}>{{ $curr }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2 border-t border-zinc-200">
                <div>
                    <label for="set-score" class="block text-xs font-semibold text-zinc-700 mb-1.5">Score mínimo automático (300–850)</label>
                    <input id="set-score" type="number" min="300" max="850" name="min_credit_score"
                           value="{{ old('min_credit_score', $tenant->setting('min_credit_score', 550)) }}" required
                           class="w-full min-h-[44px] px-3.5 rounded-xl border border-zinc-300 text-sm font-mono">
                    <p class="text-[11px] text-zinc-500 mt-1">Solicitudes por debajo de este umbral son rechazadas automáticamente.</p>
                </div>

                <div>
                    <label for="set-max" class="block text-xs font-semibold text-zinc-700 mb-1.5">Tope de revisión estándar</label>
                    <input id="set-max" type="number" step="10" min="50" max="50000" name="auto_approve_max_amount"
                           value="{{ old('auto_approve_max_amount', $tenant->setting('auto_approve_max_amount', 800)) }}" required
                           class="w-full min-h-[44px] px-3.5 rounded-xl border border-zinc-300 text-sm font-mono">
                    <p class="text-[11px] text-zinc-500 mt-1">Montos superiores escalan automáticamente a Comité.</p>
                </div>
            </div>

            <div class="pt-3 flex justify-end">
                <button id="brand-preview-btn" type="submit"
                        class="min-h-[46px] px-6 rounded-xl text-sm font-bold text-white shadow-sm hover:opacity-90 transition cursor-pointer"
                        style="background-color: {{ $tenant->primary_color }}">
                    Guardar Configuración →
                </button>
            </div>
        </div>

        <aside class="lg:col-span-5 bg-white rounded-2xl border border-zinc-200 p-6 space-y-4">
            <div class="text-xs font-mono uppercase tracking-wider text-emerald-400">VISTA PREVIA EN VIVO</div>
            <h2 class="text-base font-bold text-zinc-900">Impacto inmediato en tu Workspace</h2>
            <ul class="space-y-2.5 text-xs text-zinc-400 leading-relaxed">
                <li>✓ Actualiza el color de acento en el Sidebar, monograma y botones primarios.</li>
                <li>✓ Invalida automáticamente la caché del tenant (`300s`) para aplicar las nuevas reglas al instante.</li>
                <li>✓ Modifica el umbral del motor `EvaluateLoanRiskJob` para futuras solicitudes.</li>
                <li>✓ Protegido con middleware RBAC `role:admin`.</li>
            </ul>
        </aside>
    </form>
@endsection
