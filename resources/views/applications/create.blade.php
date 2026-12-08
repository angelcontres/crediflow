@extends('layouts.app')

@section('title', "Nueva Solicitud — {$tenant->name} | CrediFlow")

@section('content')
    <div class="mb-6 flex items-center justify-between">
        <div>
            <a href="{{ route('tenant.dashboard', $tenant) }}" class="text-xs font-semibold text-slate-500 hover:text-slate-800">
                ← Volver al tablero de {{ $tenant->name }}
            </a>
            <h1 class="text-2xl font-bold text-slate-900 mt-1">Nueva Solicitud de Microcrédito</h1>
        </div>
    </div>

    <form method="POST" action="{{ route('tenant.applications.store', $tenant) }}" class="space-y-6 max-w-4xl">
        @csrf

        <div class="bg-white rounded-2xl border border-slate-200 p-6 space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
                <h2 class="text-base font-semibold text-slate-900">1. Datos del Solicitante</h2>
                <div class="inline-flex rounded-xl bg-slate-100 p-1 text-xs font-semibold">
                    <label class="cursor-pointer">
                        <input type="radio" name="applicant_mode" value="existing" class="sr-only peer"
                               {{ old('applicant_mode', 'existing') === 'existing' ? 'checked' : '' }}
                               onchange="toggleApplicantMode('existing')">
                        <span class="px-3 py-1.5 rounded-lg inline-block peer-checked:bg-white peer-checked:shadow-sm">
                            Solicitante existente
                        </span>
                    </label>
                    <label class="cursor-pointer">
                        <input type="radio" name="applicant_mode" value="new" class="sr-only peer"
                               {{ old('applicant_mode') === 'new' ? 'checked' : '' }}
                               onchange="toggleApplicantMode('new')">
                        <span class="px-3 py-1.5 rounded-lg inline-block peer-checked:bg-white peer-checked:shadow-sm">
                            + Registrar nuevo
                        </span>
                    </label>
                </div>
            </div>

            <div id="existing-applicant-box" class="{{ old('applicant_mode', 'existing') === 'new' ? 'hidden' : '' }}">
                <label class="block text-sm font-medium text-slate-700 mb-1">Seleccionar cliente</label>
                <select name="applicant_id" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    @foreach($applicants as $applicant)
                        <option value="{{ $applicant->id }}" {{ (string) old('applicant_id') === (string) $applicant->id ? 'selected' : '' }}>
                            {{ $applicant->full_name }} ({{ $applicant->document_number }}) — Ingresos: ${{ number_format((float) $applicant->monthly_income, 2) }} / Historial: {{ $applicant->credit_history_months }} meses
                        </option>
                    @endforeach
                </select>
            </div>

            <div id="new-applicant-box" class="grid grid-cols-1 sm:grid-cols-2 gap-4 {{ old('applicant_mode', 'existing') === 'new' ? '' : 'hidden' }}">
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Nombre completo</label>
                    <input type="text" name="full_name" value="{{ old('full_name') }}" placeholder="Ej. Andrea Salgado"
                           class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Documento / Cédula</label>
                    <input type="text" name="document_number" value="{{ old('document_number') }}" placeholder="Ej. 1720998811"
                           class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Correo electrónico</label>
                    <input type="email" name="email" value="{{ old('email') }}" placeholder="andrea@ejemplo.com"
                           class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Teléfono</label>
                    <input type="text" name="phone" value="{{ old('phone') }}" placeholder="+593 999999999"
                           class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Ingresos mensuales ($)</label>
                    <input type="number" step="0.01" name="monthly_income" value="{{ old('monthly_income', '1400') }}"
                           class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Gastos mensuales ($)</label>
                    <input type="number" step="0.01" name="monthly_expenses" value="{{ old('monthly_expenses', '500') }}"
                           class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Tipo de empleo</label>
                    <select name="employment_type" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        <option value="formal" {{ old('employment_type') === 'formal' ? 'selected' : '' }}>Formal</option>
                        <option value="dependiente" {{ old('employment_type') === 'dependiente' ? 'selected' : '' }}>Dependiente</option>
                        <option value="independiente" {{ old('employment_type') === 'independiente' ? 'selected' : '' }}>Independiente</option>
                        <option value="informal" {{ old('employment_type') === 'informal' ? 'selected' : '' }}>Informal</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Historial crediticio (meses)</label>
                    <input type="number" name="credit_history_months" value="{{ old('credit_history_months', '24') }}"
                           class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-6 space-y-5">
            <h2 class="text-base font-semibold text-slate-900 border-b border-slate-100 pb-4">2. Condiciones del Microcrédito</h2>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="sm:col-span-3">
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Producto financiero</label>
                    <select name="credit_product_id" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        @foreach($products as $product)
                            <option value="{{ $product->id }}" {{ (string) old('credit_product_id') === (string) $product->id ? 'selected' : '' }}>
                                {{ $product->name }} ({{ $product->code }}) — ${{ number_format((float) $product->min_amount) }} a ${{ number_format((float) $product->max_amount) }} · {{ $product->annual_interest_rate }}% anual · {{ $product->min_term_months }}-{{ $product->max_term_months }} meses
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Monto solicitado ($)</label>
                    <input type="number" step="0.01" name="requested_amount" value="{{ old('requested_amount', '500') }}" required
                           class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Plazo (meses)</label>
                    <input type="number" name="term_months" value="{{ old('term_months', '12') }}" required
                           class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>

                <div class="sm:col-span-3">
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Propósito del crédito</label>
                    <input type="text" name="purpose" value="{{ old('purpose') }}" required
                           placeholder="Ej. Compra de mercadería e insumos para punto de venta"
                           class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>

            <label class="flex items-start gap-3 p-4 rounded-xl bg-slate-50 border border-slate-200 cursor-pointer">
                <input type="checkbox" name="evaluate_sync" value="1" checked class="mt-1 rounded border-slate-300">
                <span class="text-sm">
                    <span class="font-semibold text-slate-900 block">Ejecutar motor de scoring de inmediato</span>
                    <span class="text-xs text-slate-600">
                        Si lo desmarcas, la solicitud quedará en estado <strong>Recibida</strong> esperando al worker de colas (<code class="font-mono">php artisan queue:work</code>).
                    </span>
                </span>
            </label>
        </div>

        <div class="flex justify-end gap-3">
            <a href="{{ route('tenant.dashboard', $tenant) }}"
               class="px-4 py-2.5 rounded-xl border border-slate-300 text-sm font-semibold text-slate-700 hover:bg-slate-100">
                Cancelar
            </a>
            <button type="submit"
                    class="px-5 py-2.5 rounded-xl text-sm font-semibold text-white shadow-sm hover:opacity-90"
                    style="background-color: {{ $tenant->primary_color }}">
                Registrar Solicitud
            </button>
        </div>
    </form>

    <script>
        function toggleApplicantMode(mode) {
            document.getElementById('existing-applicant-box').classList.toggle('hidden', mode === 'new');
            document.getElementById('new-applicant-box').classList.toggle('hidden', mode !== 'new');
        }
    </script>
@endsection
