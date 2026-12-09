@extends('layouts.app')

@section('title', 'Solicitar Microcrédito — CrediFlow')

@section('full_bleed')
<section aria-labelledby="apply-heading" class="relative min-h-[calc(100vh-140px)] bg-[#050609] text-zinc-100 py-10 sm:py-16 overflow-hidden">
    <div class="absolute inset-0 bg-ryoku-grid pointer-events-none" aria-hidden="true"></div>
    <div class="absolute -top-24 left-1/2 -translate-x-1/2 h-80 w-[680px] rounded-full bg-emerald-500/15 blur-[135px] pointer-events-none" aria-hidden="true"></div>

    <div class="relative max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-8">
            <div>
                <p class="text-xs font-mono uppercase tracking-wider text-emerald-400 font-semibold">AUTOSERVICIO // オンライン申込</p>
                <h1 id="apply-heading" class="text-3xl sm:text-4xl font-extrabold text-zinc-50 mt-1">
                    Solicita tu Microcrédito en Línea
                </h1>
                <p class="text-sm text-zinc-400 mt-1.5 max-w-2xl">
                    Completa tu perfil financiero, elige la entidad y el producto que mejor se adapte a ti, y recibe evaluación inmediata con código de seguimiento.
                </p>
            </div>
            <a href="{{ route('public.track') }}"
               class="self-start md:self-auto inline-flex items-center gap-2 min-h-[42px] px-4 rounded-xl text-xs font-semibold bg-zinc-900 hover:bg-zinc-800 text-zinc-200 border border-zinc-700 transition">
                <span>¿Ya tienes código? Consultar Estado →</span>
            </a>
        </div>

        @if($errors->any())
            <div role="alert" class="mb-6 rounded-2xl border border-rose-500/40 bg-rose-950/60 px-5 py-4 text-sm text-rose-200">
                <p class="font-semibold mb-1">Revisa los siguientes campos:</p>
                <ul class="list-disc list-inside space-y-0.5 text-xs">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('public.apply.store') }}" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            @csrf

            {{-- Left Column: Form Steps --}}
            <div class="lg:col-span-8 space-y-6">
                {{-- Step 1: Entity & Product --}}
                <div class="ryoku-card rounded-2xl p-6 space-y-4">
                    <div class="flex items-center gap-2.5 pb-3 border-b border-zinc-800">
                        <span class="h-6 w-6 rounded-lg bg-emerald-500/20 text-emerald-300 border border-emerald-500/40 font-mono text-xs font-bold flex items-center justify-center">01</span>
                        <h2 class="text-base font-bold text-zinc-100">Entidad Financiera y Condiciones</h2>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="apply-tenant" class="block text-xs font-semibold text-zinc-300 mb-1.5">Entidad Financiera</label>
                            <select id="apply-tenant" name="tenant_id" required onchange="syncProductsForTenant()"
                                    class="w-full min-h-[44px] px-3 rounded-xl bg-zinc-950 border border-zinc-700 text-sm text-zinc-100 focus:outline-none focus:ring-2 focus:ring-emerald-400">
                                @foreach($tenants as $t)
                                    <option value="{{ $t->id }}" {{ (string) old('tenant_id') === (string) $t->id ? 'selected' : '' }}>
                                        {{ $t->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="apply-product" class="block text-xs font-semibold text-zinc-300 mb-1.5">Producto de Crédito</label>
                            <select id="apply-product" name="credit_product_id" required onchange="recalcApplyQuote()"
                                    class="w-full min-h-[44px] px-3 rounded-xl bg-zinc-950 border border-zinc-700 text-sm text-zinc-100 focus:outline-none focus:ring-2 focus:ring-emerald-400">
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="apply-amount" class="block text-xs font-semibold text-zinc-300 mb-1.5">Monto solicitado (USD)</label>
                            <input id="apply-amount" type="number" step="10" min="50" name="requested_amount" value="{{ old('requested_amount', 600) }}" required oninput="recalcApplyQuote()"
                                   class="w-full min-h-[44px] px-3.5 rounded-xl bg-zinc-950 border border-zinc-700 text-sm font-mono text-zinc-100 focus:outline-none focus:ring-2 focus:ring-emerald-400">
                            <p id="apply-amount-hint" class="text-[11px] font-mono text-zinc-500 mt-1"></p>
                        </div>
                        <div>
                            <label for="apply-term" class="block text-xs font-semibold text-zinc-300 mb-1.5">Plazo (meses)</label>
                            <input id="apply-term" type="number" min="1" max="120" name="term_months" value="{{ old('term_months', 12) }}" required oninput="recalcApplyQuote()"
                                   class="w-full min-h-[44px] px-3.5 rounded-xl bg-zinc-950 border border-zinc-700 text-sm font-mono text-zinc-100 focus:outline-none focus:ring-2 focus:ring-emerald-400">
                            <p id="apply-term-hint" class="text-[11px] font-mono text-zinc-500 mt-1"></p>
                        </div>
                    </div>

                    <div>
                        <label for="apply-purpose" class="block text-xs font-semibold text-zinc-300 mb-1.5">¿Para qué usarás el microcrédito?</label>
                        <input id="apply-purpose" type="text" name="purpose" value="{{ old('purpose') }}" required placeholder="Ej. Compra de inventario para negocio o equipamiento"
                               class="w-full min-h-[44px] px-3.5 rounded-xl bg-zinc-950 border border-zinc-700 text-sm text-zinc-100 placeholder-zinc-500 focus:outline-none focus:ring-2 focus:ring-emerald-400">
                    </div>
                </div>

                {{-- Step 2: Applicant Profile --}}
                <div class="ryoku-card rounded-2xl p-6 space-y-4">
                    <div class="flex items-center gap-2.5 pb-3 border-b border-zinc-800">
                        <span class="h-6 w-6 rounded-lg bg-emerald-500/20 text-emerald-300 border border-emerald-500/40 font-mono text-xs font-bold flex items-center justify-center">02</span>
                        <h2 class="text-base font-bold text-zinc-100">Tus Datos Personales y Financieros</h2>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="full_name" class="block text-xs font-semibold text-zinc-300 mb-1.5">Nombre completo</label>
                            <input id="full_name" type="text" name="full_name" value="{{ old('full_name') }}" required placeholder="Ej. Sofía Andrade"
                                   class="w-full min-h-[44px] px-3.5 rounded-xl bg-zinc-950 border border-zinc-700 text-sm text-zinc-100 placeholder-zinc-500 focus:outline-none focus:ring-2 focus:ring-emerald-400">
                        </div>
                        <div>
                            <label for="document_number" class="block text-xs font-semibold text-zinc-300 mb-1.5">Cédula / Documento</label>
                            <input id="document_number" type="text" name="document_number" value="{{ old('document_number') }}" required placeholder="Ej. 1723456789"
                                   class="w-full min-h-[44px] px-3.5 rounded-xl bg-zinc-950 border border-zinc-700 text-sm font-mono text-zinc-100 placeholder-zinc-500 focus:outline-none focus:ring-2 focus:ring-emerald-400">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="email" class="block text-xs font-semibold text-zinc-300 mb-1.5">Correo electrónico</label>
                            <input id="email" type="email" name="email" value="{{ old('email') }}" required placeholder="sofia@correo.com"
                                   class="w-full min-h-[44px] px-3.5 rounded-xl bg-zinc-950 border border-zinc-700 text-sm text-zinc-100 placeholder-zinc-500 focus:outline-none focus:ring-2 focus:ring-emerald-400">
                        </div>
                        <div>
                            <label for="phone" class="block text-xs font-semibold text-zinc-300 mb-1.5">Teléfono (opcional)</label>
                            <input id="phone" type="text" name="phone" value="{{ old('phone') }}" placeholder="0991234567"
                                   class="w-full min-h-[44px] px-3.5 rounded-xl bg-zinc-950 border border-zinc-700 text-sm font-mono text-zinc-100 placeholder-zinc-500 focus:outline-none focus:ring-2 focus:ring-emerald-400">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="monthly_income" class="block text-xs font-semibold text-zinc-300 mb-1.5">Ingresos mensuales (USD)</label>
                            <input id="monthly_income" type="number" step="0.01" min="100" name="monthly_income" value="{{ old('monthly_income', 1200) }}" required
                                   class="w-full min-h-[44px] px-3.5 rounded-xl bg-zinc-950 border border-zinc-700 text-sm font-mono text-zinc-100 focus:outline-none focus:ring-2 focus:ring-emerald-400">
                        </div>
                        <div>
                            <label for="monthly_expenses" class="block text-xs font-semibold text-zinc-300 mb-1.5">Gastos mensuales (USD)</label>
                            <input id="monthly_expenses" type="number" step="0.01" min="0" name="monthly_expenses" value="{{ old('monthly_expenses', 450) }}" required
                                   class="w-full min-h-[44px] px-3.5 rounded-xl bg-zinc-950 border border-zinc-700 text-sm font-mono text-zinc-100 focus:outline-none focus:ring-2 focus:ring-emerald-400">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="employment_type" class="block text-xs font-semibold text-zinc-300 mb-1.5">Situación laboral</label>
                            <select id="employment_type" name="employment_type" required
                                    class="w-full min-h-[44px] px-3 rounded-xl bg-zinc-950 border border-zinc-700 text-sm text-zinc-100 focus:outline-none focus:ring-2 focus:ring-emerald-400">
                                <option value="formal" {{ old('employment_type') === 'formal' ? 'selected' : '' }}>Empleado Formal</option>
                                <option value="dependiente" {{ old('employment_type') === 'dependiente' ? 'selected' : '' }}>Dependiente</option>
                                <option value="independiente" {{ old('employment_type') === 'independiente' ? 'selected' : '' }}>Independiente / Negocio</option>
                                <option value="informal" {{ old('employment_type') === 'informal' ? 'selected' : '' }}>Actividad Informal</option>
                            </select>
                        </div>
                        <div>
                            <label for="credit_history_months" class="block text-xs font-semibold text-zinc-300 mb-1.5">Historial crediticio (meses)</label>
                            <input id="credit_history_months" type="number" min="0" max="600" name="credit_history_months" value="{{ old('credit_history_months', 24) }}" required
                                   class="w-full min-h-[44px] px-3.5 rounded-xl bg-zinc-950 border border-zinc-700 text-sm font-mono text-zinc-100 focus:outline-none focus:ring-2 focus:ring-emerald-400">
                        </div>
                    </div>
                </div>
            </div>

            {{-- Right Column: Live Quote Summary & Submit --}}
            <aside class="lg:col-span-4 ryoku-card rounded-2xl p-6 space-y-5 lg:sticky lg:top-24">
                <div class="pb-3 border-b border-zinc-800">
                    <span class="text-[11px] font-mono uppercase tracking-wider text-emerald-400">RESUMEN EN VIVO</span>
                    <h2 class="text-lg font-bold text-zinc-50 mt-0.5">Estimación de tu Crédito</h2>
                </div>

                <dl class="space-y-3 text-sm tabular-nums">
                    <div class="flex justify-between items-center p-3 rounded-xl bg-zinc-950 border border-zinc-800">
                        <dt class="text-zinc-400 text-xs">Cuota mensual aprox.</dt>
                        <dd id="quote-monthly" class="text-xl font-extrabold font-mono text-emerald-300">$0.00</dd>
                    </div>
                    <div class="flex justify-between text-xs px-1">
                        <dt class="text-zinc-400">Tasa anual (TEA)</dt>
                        <dd id="quote-rate" class="font-mono font-semibold text-zinc-100">0%</dd>
                    </div>
                    <div class="flex justify-between text-xs px-1">
                        <dt class="text-zinc-400">Total estimado a pagar</dt>
                        <dd id="quote-total" class="font-mono font-semibold text-zinc-100">$0.00</dd>
                    </div>
                </dl>

                <div class="rounded-xl bg-zinc-950/80 border border-zinc-800 p-3.5 text-xs text-zinc-400 space-y-1.5">
                    <div class="font-semibold text-zinc-200">Al enviar tu solicitud:</div>
                    <div>✓ Evaluación de scoring automática en segundos.</div>
                    <div>✓ Generación de expediente KYC (3 documentos).</div>
                    <div>✓ Código único <code class="font-mono text-emerald-300">CF-YYYYMMDD-XXXX</code> para rastreo.</div>
                </div>

                <button type="submit"
                        class="w-full min-h-[50px] px-5 rounded-xl text-sm font-bold bg-emerald-400 hover:bg-emerald-300 text-zinc-950 transition shadow-[0_0_24px_-6px_rgba(16,185,129,0.75)] cursor-pointer">
                    Enviar Solicitud de Microcrédito →
                </button>
            </aside>
        </form>
    </div>
</section>
@endsection

@push('scripts')
<script>
    const productsByTenant = @json($productsByTenant);
    const oldProductId = "{{ old('credit_product_id') }}";

    function syncProductsForTenant() {
        const tenantId = document.getElementById('apply-tenant').value;
        const select = document.getElementById('apply-product');
        const list = productsByTenant[tenantId] || [];

        select.innerHTML = '';
        list.forEach(p => {
            const opt = document.createElement('option');
            opt.value = p.id;
            opt.textContent = `${p.name} (${p.annual_interest_rate}% TEA · $${Number(p.min_amount)}–$${Number(p.max_amount)})`;
            opt.dataset.rate = p.annual_interest_rate;
            opt.dataset.minAmount = p.min_amount;
            opt.dataset.maxAmount = p.max_amount;
            opt.dataset.minTerm = p.min_term_months;
            opt.dataset.maxTerm = p.max_term_months;
            if (String(p.id) === String(oldProductId)) opt.selected = true;
            select.appendChild(opt);
        });

        recalcApplyQuote();
    }

    function recalcApplyQuote() {
        const select = document.getElementById('apply-product');
        const opt = select.options[select.selectedIndex];
        const amount = Number(document.getElementById('apply-amount').value || 0);
        const term = Math.max(1, Number(document.getElementById('apply-term').value || 1));

        if (!opt) return;

        const rate = Number(opt.dataset.rate || 20);
        document.getElementById('apply-amount-hint').textContent = `Rango permitido: $${opt.dataset.minAmount} – $${opt.dataset.maxAmount}`;
        document.getElementById('apply-term-hint').textContent = `Plazo permitido: ${opt.dataset.minTerm} – ${opt.dataset.maxTerm} meses`;

        const monthlyRate = (rate / 100) / 12;
        const installment = amount > 0
            ? (amount * monthlyRate) / (1 - Math.pow(1 + monthlyRate, -term))
            : 0;
        const total = installment * term;

        document.getElementById('quote-monthly').textContent = `$${installment.toFixed(2)}`;
        document.getElementById('quote-rate').textContent = `${rate.toFixed(2)}%`;
        document.getElementById('quote-total').textContent = `$${total.toFixed(2)}`;
    }

    syncProductsForTenant();
</script>
@endpush
