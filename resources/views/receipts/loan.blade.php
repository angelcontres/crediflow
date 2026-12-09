<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Comprobante {{ $application->reference_code }} — CrediFlow</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: #ffffff !important; color: #111827 !important; }
        }
    </style>
</head>
<body class="bg-zinc-950 text-zinc-900 min-h-screen py-8 px-4">
    <div class="max-w-3xl mx-auto">
        <div class="no-print flex items-center justify-between gap-3 mb-5">
            <a href="{{ url()->previous() }}" class="px-4 py-2 rounded-xl text-xs font-semibold bg-zinc-900 text-zinc-200 border border-zinc-700 hover:bg-zinc-800">
                ← Volver
            </a>
            <button type="button" onclick="window.print()"
                    class="px-5 py-2.5 rounded-xl text-xs font-bold bg-emerald-400 hover:bg-emerald-300 text-zinc-950 cursor-pointer">
                Imprimir / Guardar PDF
            </button>
        </div>

        <article class="bg-white rounded-2xl shadow-2xl p-8 sm:p-10 space-y-6 border border-zinc-200">
            <header class="flex flex-wrap items-start justify-between gap-4 pb-6 border-b border-zinc-200">
                <div>
                    <div class="text-xs font-mono uppercase tracking-wider text-emerald-700 font-bold">{{ $application->tenant?->name ?? 'CrediFlow' }}</div>
                    <h1 class="text-2xl font-extrabold text-zinc-950 mt-1">Estado de Cuenta y Comprobante</h1>
                    <p class="text-xs text-zinc-500 mt-1">Emitido el {{ now()->format('Y-m-d H:i') }}</p>
                </div>
                <div class="text-right">
                    <div class="text-[11px] font-mono text-zinc-500">REFERENCIA</div>
                    <div class="text-xl font-extrabold font-mono text-zinc-950">{{ $application->reference_code }}</div>
                    <span class="inline-flex mt-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800">
                        {{ $application->status->label() }}
                    </span>
                </div>
            </header>

            <section class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs bg-zinc-50 rounded-xl p-4 border border-zinc-200">
                <div class="space-y-1">
                    <div class="font-mono uppercase text-zinc-500 text-[10px]">Titular del Crédito</div>
                    <div class="text-sm font-bold text-zinc-900">{{ $application->applicant?->full_name }}</div>
                    <div class="font-mono text-zinc-600">Doc: {{ $application->applicant?->document_number }}</div>
                    <div class="text-zinc-600">{{ $application->applicant?->email }}</div>
                </div>
                <div class="space-y-1">
                    <div class="font-mono uppercase text-zinc-500 text-[10px]">Condiciones Financieras</div>
                    <div class="text-sm font-bold text-zinc-900">{{ $application->creditProduct?->name }}</div>
                    <div class="font-mono text-zinc-600">Monto: ${{ number_format((float) $application->requested_amount, 2) }} · {{ $application->term_months }} cuotas</div>
                    <div class="font-mono text-zinc-600">TEA: {{ number_format((float) $application->interest_rate, 2) }}% · Cuota: ${{ number_format((float) $application->estimated_monthly_payment, 2) }}</div>
                </div>
            </section>

            <section class="grid grid-cols-3 gap-3 text-center">
                <div class="p-3.5 rounded-xl border border-zinc-200">
                    <div class="text-[11px] text-zinc-500">Cuotas Pagadas</div>
                    <div class="text-xl font-extrabold font-mono text-zinc-900 mt-0.5">{{ $application->payments->count() }} / {{ $application->term_months }}</div>
                </div>
                <div class="p-3.5 rounded-xl border border-emerald-200 bg-emerald-50">
                    <div class="text-[11px] text-emerald-700">Total Abonado</div>
                    <div class="text-xl font-extrabold font-mono text-emerald-800 mt-0.5">${{ number_format($paidTotal, 2) }}</div>
                </div>
                <div class="p-3.5 rounded-xl border border-zinc-200">
                    <div class="text-[11px] text-zinc-500">Saldo Estimado</div>
                    <div class="text-xl font-extrabold font-mono text-zinc-900 mt-0.5">${{ number_format($remainingTotal, 2) }}</div>
                </div>
            </section>

            @if($application->disbursement)
                <section class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-xs text-emerald-900 space-y-1">
                    <div class="font-bold uppercase font-mono">Datos del Desembolso</div>
                    <div>Referencia: <strong class="font-mono">{{ $application->disbursement->transaction_reference }}</strong> · Fecha: {{ $application->disbursement->disbursed_at?->format('Y-m-d H:i') }}</div>
                    <div>Canal: {{ $application->disbursement->channel }} · Cuenta: {{ $application->disbursement->destination_account }}</div>
                </section>
            @endif

            <section>
                <h2 class="text-xs font-mono uppercase tracking-wider text-zinc-500 font-bold mb-3">Pagos Registrados</h2>
                @if($application->payments->isEmpty())
                    <p class="text-xs text-zinc-500 italic">Aún no se han registrado pagos de cuotas para este crédito.</p>
                @else
                    <table class="w-full text-left text-xs font-mono border border-zinc-200 rounded-xl overflow-hidden">
                        <thead class="bg-zinc-100 text-zinc-600">
                            <tr>
                                <th class="px-3 py-2">Cuota</th>
                                <th class="px-3 py-2">Referencia</th>
                                <th class="px-3 py-2">Fecha</th>
                                <th class="px-3 py-2">Método</th>
                                <th class="px-3 py-2 text-right">Monto</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-200">
                            @foreach($application->payments as $pay)
                                <tr>
                                    <td class="px-3 py-2 font-bold">#{{ $pay->installment_number }}</td>
                                    <td class="px-3 py-2">{{ $pay->reference_code }}</td>
                                    <td class="px-3 py-2">{{ $pay->paid_at?->format('Y-m-d H:i') }}</td>
                                    <td class="px-3 py-2">{{ $pay->payment_method }}</td>
                                    <td class="px-3 py-2 text-right font-bold text-emerald-700">${{ number_format((float) $pay->amount, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </section>
        </article>
    </div>
</body>
</html>
