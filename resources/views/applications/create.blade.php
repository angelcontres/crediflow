@extends('layouts.app')

@section('title', "Nueva Solicitud — {$tenant->name} | CrediFlow")

@section('content')
    <div class="mb-6 flex items-center justify-between">
        <div>
            <a href="{{ route('tenant.dashboard', $tenant) }}" class="inline-flex items-center gap-1 text-xs font-semibold text-slate-500 hover:text-slate-900 transition">
                <span>←</span>
                <span>Volver al tablero de {{ $tenant->name }}</span>
            </a>
            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-slate-900 mt-1">Nueva Solicitud de Microcrédito</h1>
            <p class="text-sm text-slate-600 mt-0.5">Completa los datos del solicitante y las condiciones financieras para iniciar la evaluación.</p>
        </div>
    </div>

    <form method="POST" action="{{ route('tenant.applications.store', $tenant) }}" class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        @csrf

        <div class="lg:col-span-2 space-y-6">
            <div class="bg-white rounded-2xl border border-slate-200/90 p-6 shadow-2xs space-y-5">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
                    <div class="flex items-center gap-2.5">
                        <span class="inline-flex h-7 w-7 items-center justify-center rounded-lg text-xs font-bold text-white"
                              style="background-color: {{ $tenant->primary_color }}">1</span>
                        <h2 class="text-base font-bold text-slate-900">Datos del Solicitante</h2>
                    </div>
                    @php
                        $defaultApplicantMode = old('applicant_mode', $applicants->isEmpty() ? 'new' : 'existing');
                    @endphp
                    <div class="inline-flex rounded-xl bg-slate-100 p-1 text-xs font-semibold">
                        <label class="cursor-pointer">
                            <input type="radio" name="applicant_mode" value="existing" class="sr-only peer"
                                   {{ $defaultApplicantMode === 'existing' ? 'checked' : '' }}
                                   onchange="toggleApplicantMode('existing')">
                            <span class="px-3 py-1.5 rounded-lg inline-block peer-checked:bg-white peer-checked:text-slate-900 peer-checked:shadow-xs text-slate-600 transition">
                                Solicitante existente
                            </span>
                        </label>
                        <label class="cursor-pointer">
                            <input type="radio" name="applicant_mode" value="new" class="sr-only peer"
                                   {{ $defaultApplicantMode === 'new' ? 'checked' : '' }}
                                   onchange="toggleApplicantMode('new')">
                            <span class="px-3 py-1.5 rounded-lg inline-block peer-checked:bg-white peer-checked:text-slate-900 peer-checked:shadow-xs text-slate-600 transition">
                                + Registrar nuevo
                            </span>
                        </label>
                    </div>
                </div>

                <div id="existing-applicant-box" class="{{ $defaultApplicantMode === 'new' ? 'hidden' : '' }}">
                    <label class="block text-xs font-semibold text-slate-600 mb-1.5">Seleccionar cliente</label>
                    <select name="applicant_id" class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-slate-300">
                        @forelse($applicants as $applicant)
                            <option value="{{ $applicant->id }}" {{ (string) old('applicant_id') === (string) $applicant->id ? 'selected' : '' }}>
                                {{ $applicant->full_name }} ({{ $applicant->document_number }}) — Ingresos: ${{ number_format((float) $applicant->monthly_income, 2) }} / Historial: {{ $applicant->credit_history_months }} meses
                            </option>
                        @empty
                            <option value="">No hay solicitantes registrados aún — usa "+ Registrar nuevo"</option>
                        @endforelse
                    </select>
                </div>

                <div id="new-applicant-box" class="grid grid-cols-1 sm:grid-cols-2 gap-4 {{ $defaultApplicantMode === 'new' ? '' : 'hidden' }}">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Nombre completo</label>
                        <input type="text" name="full_name" value="{{ old('full_name') }}" placeholder="Ej. Andrea Salgado"
                               class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-slate-300">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Documento / Cédula</label>
                        <input type="text" name="document_number" value="{{ old('document_number') }}" placeholder="Ej. 1720998811"
                               class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-slate-300">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Correo electrónico</label>
                        <input type="email" name="email" value="{{ old('email') }}" placeholder="andrea@ejemplo.com"
                               class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-slate-300">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Teléfono</label>
                        <input type="text" name="phone" value="{{ old('phone') }}" placeholder="+593 999999999"
                               class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-slate-300">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Ingresos mensuales ($)</label>
                        <input type="number" step="0.01" name="monthly_income" value="{{ old('monthly_income', '1400') }}"
                               class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-slate-300">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Gastos mensuales ($)</label>
                        <input type="number" step="0.01" name="monthly_expenses" value="{{ old('monthly_expenses', '500') }}"
                               class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-slate-300">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Tipo de empleo</label>
                        <select name="employment_type" class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-slate-300">
                            <option value="formal" {{ old('employment_type') === 'formal' ? 'selected' : '' }}>Formal</option>
                            <option value="dependiente" {{ old('employment_type') === 'dependiente' ? 'selected' : '' }}>Dependiente</option>
                            <option value="independiente" {{ old('employment_type') === 'independiente' ? 'selected' : '' }}>Independiente</option>
                            <option value="informal" {{ old('employment_type') === 'informal' ? 'selected' : '' }}>Informal</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Historial crediticio (meses)</label>
                        <input type="number" name="credit_history_months" value="{{ old('credit_history_months', '24') }}"
                               class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-slate-300">
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200/90 p-6 shadow-2xs space-y-5">
                <div class="flex items-center gap-2.5 border-b border-slate-100 pb-4">
                    <span class="inline-flex h-7 w-7 items-center justify-center rounded-lg text-xs font-bold text-white"
                          style="background-color: {{ $tenant->primary_color }}">2</span>
                    <h2 class="text-base font-bold text-slate-900">Condiciones del Microcrédito</h2>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Producto financiero</label>
                        <select id="credit_product_id" name="credit_product_id" onchange="updateLoanPreview()"
                                class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-slate-300">
                            @foreach($products as $product)
                                <option value="{{ $product->id }}"
                                        data-min-amount="{{ $product->min_amount }}"
                                        data-max-amount="{{ $product->max_amount }}"
                                        data-min-term="{{ $product->min_term_months }}"
                                        data-max-term="{{ $product->max_term_months }}"
                                        data-rate="{{ $product->annual_interest_rate }}"
                                        {{ (string) old('credit_product_id') === (string) $product->id ? 'selected' : '' }}>
                                    {{ $product->name }} ({{ $product->code }}) — ${{ number_format((float) $product->min_amount) }} a ${{ number_format((float) $product->max_amount) }} · {{ $product->annual_interest_rate }}% anual · {{ $product->min_term_months }}-{{ $product->max_term_months }} meses
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Monto solicitado ($)</label>
                        <input id="requested_amount" type="number" step="0.01" name="requested_amount" value="{{ old('requested_amount', '500') }}" required
                               oninput="updateLoanPreview()"
                               class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-slate-300">
                        <p id="amount-range-hint" class="text-[11px] text-slate-500 mt-1"></p>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Plazo (meses)</label>
                        <input id="term_months" type="number" name="term_months" value="{{ old('term_months', '12') }}" required
                               oninput="updateLoanPreview()"
                               class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-slate-300">
                        <p id="term-range-hint" class="text-[11px] text-slate-500 mt-1"></p>
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Propósito del crédito</label>
                        <input type="text" name="purpose" value="{{ old('purpose') }}" required
                               placeholder="Ej. Compra de mercadería e insumos para punto de venta"
                               class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-slate-300">
                    </div>
                </div>

                <label class="flex items-start gap-3 p-4 rounded-xl bg-slate-50 border border-slate-200/80 cursor-pointer hover:bg-slate-100/70 transition">
                    <input type="checkbox" name="evaluate_sync" value="1" checked class="mt-1 rounded border-slate-300">
                    <span class="text-sm">
                        <span class="font-semibold text-slate-900 block">Ejecutar motor de scoring de inmediato</span>
                        <span class="text-xs text-slate-600">
                            Si lo desmarcas, la solicitud quedará en estado <strong>Recibida</strong> esperando al worker de colas (<code class="font-mono">php artisan queue:work</code>).
                        </span>
                    </span>
                </label>
            </div>
        </div>

        <aside class="lg:sticky lg:top-24 bg-white rounded-2xl border border-slate-200/90 p-6 shadow-sm space-y-5">
            <div>
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Simulador en Vivo</span>
                <h3 class="text-base font-bold text-slate-900 mt-0.5">Resumen de Cuota</h3>
            </div>

            <div class="rounded-2xl p-5 text-white shadow-sm" style="background-color: {{ $tenant->primary_color }}">
                <div class="text-xs opacity-85">Cuota mensual estimada</div>
                <div id="estimated-payment-preview" class="text-3xl font-extrabold mt-1">$0.00/mes</div>
                <div id="preview-rate-label" class="text-[11px] opacity-85 mt-2">Amortización francesa</div>
            </div>

            <div class="text-xs space-y-2.5 bg-slate-50 rounded-xl p-4 border border-slate-100">
                <div class="flex justify-between">
                    <span class="text-slate-500">Expediente inicial</span>
                    <span class="font-semibold text-slate-800">3 documentos</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Score mínimo tenant</span>
                    <span class="font-semibold text-slate-800">{{ $tenant->setting('min_credit_score', 550) }} pts</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Tope estándar</span>
                    <span class="font-semibold text-slate-800">${{ number_format((float) $tenant->setting('auto_approve_max_amount', 800), 2) }}</span>
                </div>
            </div>

            <div class="flex flex-col gap-2.5 pt-2">
                <button type="submit"
                        class="w-full px-5 py-3 rounded-xl text-sm font-bold text-white shadow-sm hover:opacity-95 transition"
                        style="background-color: {{ $tenant->primary_color }}">
                    Registrar Solicitud →
                </button>
                <a href="{{ route('tenant.dashboard', $tenant) }}"
                   class="w-full text-center px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50 transition">
                    Cancelar y volver
                </a>
            </div>
        </aside>
    </form>

    <script>
        function toggleApplicantMode(mode) {
            const existingBox = document.getElementById('existing-applicant-box');
            const newBox = document.getElementById('new-applicant-box');
            existingBox.classList.toggle('hidden', mode === 'new');
            newBox.classList.toggle('hidden', mode !== 'new');

            ['full_name', 'document_number', 'email', 'monthly_income', 'monthly_expenses', 'credit_history_months'].forEach((name) => {
                const input = newBox.querySelector(`[name="${name}"]`);
                if (input) input.required = (mode === 'new');
            });
        }

        function updateLoanPreview() {
            const select = document.getElementById('credit_product_id');
            const option = select?.options[select.selectedIndex];
            if (!option) return;

            const minAmount = parseFloat(option.dataset.minAmount || '1');
            const maxAmount = parseFloat(option.dataset.maxAmount || '100000');
            const minTerm = parseInt(option.dataset.minTerm || '1', 10);
            const maxTerm = parseInt(option.dataset.maxTerm || '120', 10);
            const annualRate = parseFloat(option.dataset.rate || '0');

            const amountInput = document.getElementById('requested_amount');
            const termInput = document.getElementById('term_months');
            amountInput.min = minAmount;
            amountInput.max = maxAmount;
            termInput.min = minTerm;
            termInput.max = maxTerm;

            document.getElementById('amount-range-hint').textContent = `Rango: $${minAmount.toLocaleString()} – $${maxAmount.toLocaleString()}`;
            document.getElementById('term-range-hint').textContent = `Rango: ${minTerm} – ${maxTerm} meses`;
            document.getElementById('preview-rate-label').textContent = `Tasa ${annualRate}% anual · Amortización francesa`;

            const p = parseFloat(amountInput.value || '0');
            const n = parseInt(termInput.value || '0', 10);
            const previewEl = document.getElementById('estimated-payment-preview');

            if (p <= 0 || n <= 0) {
                previewEl.textContent = '$0.00';
                return;
            }

            const r = (annualRate / 100) / 12;
            const payment = r === 0 ? (p / n) : (p * r * Math.pow(1 + r, n)) / (Math.pow(1 + r, n) - 1);
            previewEl.textContent = `$${payment.toFixed(2)}/mes`;
        }

        document.addEventListener('DOMContentLoaded', () => {
            const checkedMode = document.querySelector('input[name="applicant_mode"]:checked')?.value || 'existing';
            toggleApplicantMode(checkedMode);
            updateLoanPreview();
        });
    </script>
@endsection
