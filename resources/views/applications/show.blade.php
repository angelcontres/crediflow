@extends('layouts.app')

@section('title', "{$application->reference_code} — {$tenant->name} | CrediFlow")

@section('content')
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <a href="{{ route('tenant.dashboard', $tenant) }}" class="text-xs font-semibold text-slate-500 hover:text-slate-800">
                ← Volver al tablero de {{ $tenant->name }}
            </a>
            <div class="flex flex-wrap items-center gap-3 mt-1">
                <h1 class="text-2xl font-bold font-mono text-slate-900">{{ $application->reference_code }}</h1>
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold ring-1 ring-inset {{ $application->status->badgeClasses() }}">
                    {{ $application->status->label() }}
                </span>
            </div>
            <p class="text-sm text-slate-600 mt-1">{{ $application->purpose }}</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if($application->status === \App\Enums\LoanStatus::SUBMITTED)
                <form method="POST" action="{{ route('tenant.applications.evaluate', [$tenant, $application->id]) }}">
                    @csrf
                    <button type="submit"
                            class="px-4 py-2.5 rounded-xl text-sm font-semibold text-white shadow-sm hover:opacity-90 cursor-pointer"
                            style="background-color: {{ $tenant->primary_color }}">
                        Ejecutar Scoring Ahora
                    </button>
                </form>
            @endif
            @if($application->status === \App\Enums\LoanStatus::DISBURSED)
                <a href="{{ route('receipt.show', $application->reference_code) }}" target="_blank"
                   class="px-4 py-2.5 rounded-xl text-sm font-semibold bg-white border border-slate-300 text-slate-700 hover:bg-slate-50">
                    Comprobante PDF ↗
                </a>
                @if($application->payments->count() < $application->term_months)
                    <form method="POST" action="{{ route('tenant.applications.payments.store', [$tenant, $application->id]) }}">
                        @csrf
                        <button type="submit"
                                class="px-4 py-2.5 rounded-xl text-sm font-semibold text-white shadow-sm hover:opacity-90 cursor-pointer"
                                style="background-color: {{ $tenant->primary_color }}">
                            Registrar Cuota #{{ $application->payments->count() + 1 }}
                        </button>
                    </form>
                @endif
            @endif
            @if(! $application->status->isTerminal())
                <button type="button"
                        onclick="document.getElementById('edit-application-modal').classList.remove('hidden')"
                        class="px-4 py-2.5 rounded-xl text-sm font-semibold bg-white border border-slate-300 text-slate-700 hover:bg-slate-50 cursor-pointer">
                    Editar
                </button>
            @endif
            @if($application->status !== \App\Enums\LoanStatus::DISBURSED && auth()->user()?->canApproveOrDisburse())
                <form method="POST"
                      action="{{ route('tenant.applications.destroy', [$tenant, $application->id]) }}"
                      onsubmit="return confirm('¿Eliminar la solicitud {{ $application->reference_code }}?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                            class="px-4 py-2.5 rounded-xl text-sm font-semibold bg-rose-50 border border-rose-200 text-rose-700 hover:bg-rose-100 cursor-pointer">
                        Eliminar
                    </button>
                </form>
            @endif
        </div>
    </div>

    @if(! $application->status->isTerminal())
        <div id="edit-application-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-zinc-950/60 backdrop-blur-xs">
            <div class="w-full max-w-md bg-white rounded-2xl border border-zinc-200 shadow-2xl p-6">
                <div class="flex items-center justify-between pb-3 border-b border-zinc-200">
                    <h2 class="text-lg font-bold text-zinc-900">Editar Solicitud {{ $application->reference_code }}</h2>
                    <button type="button" onclick="document.getElementById('edit-application-modal').classList.add('hidden')" class="text-zinc-400 hover:text-zinc-700 text-xl font-bold cursor-pointer">×</button>
                </div>
                <form method="POST" action="{{ route('tenant.applications.update', [$tenant, $application->id]) }}" class="mt-4 space-y-3.5">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="block text-xs font-semibold text-zinc-700 mb-1">Monto solicitado (USD)</label>
                        <input type="number" step="0.01" name="requested_amount" value="{{ $application->requested_amount }}" required class="w-full min-h-[42px] px-3 rounded-xl border border-zinc-300 text-sm font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-zinc-700 mb-1">Plazo (meses)</label>
                        <input type="number" name="term_months" value="{{ $application->term_months }}" required class="w-full min-h-[42px] px-3 rounded-xl border border-zinc-300 text-sm font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-zinc-700 mb-1">Propósito</label>
                        <input type="text" name="purpose" value="{{ $application->purpose }}" required class="w-full min-h-[42px] px-3 rounded-xl border border-zinc-300 text-sm">
                    </div>
                    <div class="pt-2 flex justify-end gap-2">
                        <button type="button" onclick="document.getElementById('edit-application-modal').classList.add('hidden')" class="px-4 py-2 rounded-xl text-xs font-semibold border border-zinc-300 text-zinc-700 cursor-pointer">Cancelar</button>
                        <button type="submit" class="px-5 py-2 rounded-xl text-xs font-bold text-white cursor-pointer" style="background-color: {{ $tenant->primary_color }}">Guardar Cambios</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @php
        $pipelineSteps = [
            \App\Enums\LoanStatus::SUBMITTED,
            \App\Enums\LoanStatus::SCORING,
            \App\Enums\LoanStatus::UNDER_REVIEW,
            \App\Enums\LoanStatus::APPROVED,
            \App\Enums\LoanStatus::DISBURSED,
        ];
        $statusOrder = [
            'submitted' => 0,
            'scoring' => 1,
            'under_review' => 2,
            'needs_info' => 2,
            'pending_approval' => 2,
            'approved' => 3,
            'disbursed' => 4,
            'rejected' => -1,
            'cancelled' => -1,
        ];
        $currentStepIndex = $statusOrder[$application->status->value] ?? 0;
        $verifiedDocsCount = $application->documents->where('status', \App\Enums\DocumentStatus::VERIFIED)->count();
        $rejectedDocsCount = $application->documents->where('status', \App\Enums\DocumentStatus::REJECTED)->count();
        $totalDocsCount = $application->documents->count();
    @endphp

    <div class="mb-6 bg-white rounded-2xl border border-slate-200 p-4">
        <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
            @foreach($pipelineSteps as $idx => $step)
                @php
                    $isDone = $currentStepIndex > $idx || ($application->status === \App\Enums\LoanStatus::DISBURSED && $idx === 4);
                    $isCurrent = $currentStepIndex === $idx && ! $application->status->isTerminal();
                @endphp
                <div class="flex items-center gap-2 {{ $idx < count($pipelineSteps) - 1 ? 'flex-1 min-w-[120px]' : '' }}">
                    <span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-[11px] font-bold {{ $isDone ? 'bg-emerald-600 text-white' : ($isCurrent ? 'text-white' : 'bg-slate-100 text-slate-500') }}"
                          style="{{ $isCurrent ? 'background-color: '.$tenant->primary_color : '' }}">
                        {{ $isDone ? '✓' : $idx + 1 }}
                    </span>
                    <span class="font-semibold {{ $isDone || $isCurrent ? 'text-slate-900' : 'text-slate-400' }}">
                        {{ $step->label() }}
                    </span>
                    @if($idx < count($pipelineSteps) - 1)
                        <div class="hidden sm:block flex-1 h-0.5 {{ $isDone ? 'bg-emerald-500' : 'bg-slate-200' }} mx-2"></div>
                    @endif
                </div>
            @endforeach
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
            {{-- Financial summary --}}
            <div class="bg-white rounded-2xl border border-slate-200 p-6">
                <h2 class="text-base font-semibold text-slate-900 mb-4">Resumen Crediticio y Solicitante</h2>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mb-5">
                    <div class="p-3 rounded-xl bg-slate-50">
                        <div class="text-xs text-slate-500">Monto</div>
                        <div class="text-lg font-bold text-slate-900">${{ number_format((float) $application->requested_amount, 2) }}</div>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-50">
                        <div class="text-xs text-slate-500">Plazo / Tasa</div>
                        <div class="text-lg font-bold text-slate-900">{{ $application->term_months }}m · {{ $application->interest_rate }}%</div>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-50">
                        <div class="text-xs text-slate-500">Cuota Est.</div>
                        <div class="text-lg font-bold text-slate-900">${{ number_format((float) $application->estimated_monthly_payment, 2) }}</div>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-50">
                        <div class="text-xs text-slate-500">Producto</div>
                        <div class="text-sm font-semibold text-slate-900 mt-1">{{ $application->creditProduct->name }}</div>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-sm border-t border-slate-100 pt-4">
                    <div>
                        <div class="text-xs text-slate-500">Solicitante</div>
                        <div class="font-semibold text-slate-900">{{ $application->applicant->full_name }}</div>
                        <div class="text-xs text-slate-500">{{ $application->applicant->document_number }} · {{ $application->applicant->email }}</div>
                    </div>
                    <div>
                        <div class="text-xs text-slate-500">Ingresos / Gastos</div>
                        <div class="font-semibold text-slate-900">
                            ${{ number_format((float) $application->applicant->monthly_income, 2) }} / ${{ number_format((float) $application->applicant->monthly_expenses, 2) }}
                        </div>
                        <div class="text-xs text-slate-500">Disponible neto: ${{ number_format($application->applicant->netMonthlyIncome(), 2) }}</div>
                    </div>
                    <div>
                        <div class="text-xs text-slate-500">Perfil Laboral</div>
                        <div class="font-semibold capitalize text-slate-900">{{ $application->applicant->employment_type }}</div>
                        <div class="text-xs text-slate-500">Historial: {{ $application->applicant->credit_history_months }} meses</div>
                    </div>
                </div>

                @if(! empty($amortizationSchedule))
                    @php
                        $totalInterest = array_sum(array_column($amortizationSchedule, 'interest'));
                        $totalPayable = array_sum(array_column($amortizationSchedule, 'payment'));
                    @endphp
                    <details class="mt-5 border-t border-slate-100 pt-4 group">
                        <summary class="cursor-pointer list-none flex items-center justify-between text-xs font-semibold text-slate-700 hover:text-slate-900">
                            <span>Ver tabla de amortización francesa ({{ count($amortizationSchedule) }} cuotas · Interés total: ${{ number_format($totalInterest, 2) }})</span>
                            <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-600 group-open:hidden">Mostrar</span>
                            <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-600 hidden group-open:inline">Ocultar</span>
                        </summary>
                        <div class="mt-3 overflow-x-auto rounded-xl border border-slate-200 max-h-72">
                            <table class="min-w-full divide-y divide-slate-200 text-xs">
                                <thead class="bg-slate-50 text-slate-500 sticky top-0">
                                <tr>
                                    <th class="px-3 py-2 text-left font-semibold">#</th>
                                    <th class="px-3 py-2 text-right font-semibold">Cuota</th>
                                    <th class="px-3 py-2 text-right font-semibold">Capital</th>
                                    <th class="px-3 py-2 text-right font-semibold">Interés</th>
                                    <th class="px-3 py-2 text-right font-semibold">Saldo</th>
                                </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 bg-white">
                                @foreach($amortizationSchedule as $row)
                                    <tr>
                                        <td class="px-3 py-1.5 font-mono text-slate-500">{{ $row['installment'] }}</td>
                                        <td class="px-3 py-1.5 text-right font-semibold text-slate-900">${{ number_format($row['payment'], 2) }}</td>
                                        <td class="px-3 py-1.5 text-right text-emerald-700">${{ number_format($row['principal'], 2) }}</td>
                                        <td class="px-3 py-1.5 text-right text-amber-700">${{ number_format($row['interest'], 2) }}</td>
                                        <td class="px-3 py-1.5 text-right font-mono text-slate-700">${{ number_format($row['balance'], 2) }}</td>
                                    </tr>
                                @endforeach
                                </tbody>
                                <tfoot class="bg-slate-50 font-bold text-slate-900 border-t border-slate-200">
                                <tr>
                                    <td class="px-3 py-2">Total</td>
                                    <td class="px-3 py-2 text-right">${{ number_format($totalPayable, 2) }}</td>
                                    <td class="px-3 py-2 text-right">${{ number_format((float) $application->requested_amount, 2) }}</td>
                                    <td class="px-3 py-2 text-right">${{ number_format($totalInterest, 2) }}</td>
                                    <td class="px-3 py-2 text-right font-mono">$0.00</td>
                                </tr>
                                </tfoot>
                            </table>
                        </div>
                    </details>
                @endif
            </div>

            {{-- Risk Scoring --}}
            <div class="bg-white rounded-2xl border border-slate-200 p-6">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-base font-semibold text-slate-900">Motor de Scoring de Riesgo</h2>
                    @if($application->risk_tier)
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold ring-1 ring-inset {{ $application->risk_tier->badgeClasses() }}">
                            {{ $application->risk_tier->label() }}
                        </span>
                    @endif
                </div>

                @if($application->risk_score !== null)
                    <div class="flex items-center gap-4 mb-4">
                        <div class="text-3xl font-extrabold text-slate-900">
                            {{ $application->risk_score }} <span class="text-sm font-normal text-slate-500">/ 1000</span>
                        </div>
                        <div class="flex-1 h-3 bg-slate-100 rounded-full overflow-hidden">
                            <div class="h-full rounded-full"
                                 style="width: {{ min(100, max(0, round($application->risk_score / 10))) }}%; background-color: {{ $tenant->primary_color }}"></div>
                        </div>
                    </div>

                    @if($application->scoring_breakdown)
                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 text-xs">
                            <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-100">
                                <span class="text-slate-500 block">Base Modelo</span>
                                <span class="font-extrabold text-slate-900 text-sm">{{ $application->scoring_breakdown['base'] ?? 450 }} pts</span>
                            </div>
                            @php
                                $factors = [
                                    ['label' => 'DTI (' . number_format(($application->scoring_breakdown['dti_ratio'] ?? 0) * 100, 1) . '%)', 'val' => $application->scoring_breakdown['dti_factor'] ?? 0],
                                    ['label' => 'Historial Crediticio', 'val' => $application->scoring_breakdown['history_factor'] ?? 0],
                                    ['label' => 'Estabilidad Laboral', 'val' => $application->scoring_breakdown['employment_factor'] ?? 0],
                                    ['label' => 'Cobertura de Cuota', 'val' => $application->scoring_breakdown['income_coverage_factor'] ?? 0],
                                ];
                            @endphp
                            @foreach($factors as $factor)
                                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-100">
                                    <span class="text-slate-500 block">{{ $factor['label'] }}</span>
                                    <span class="font-extrabold text-sm {{ $factor['val'] >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                                        {{ $factor['val'] >= 0 ? '+' : '' }}{{ $factor['val'] }} pts
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                @else
                    <p class="text-sm text-slate-500">
                        La solicitud aún no ha sido evaluada por el motor de scoring.
                    </p>
                @endif
            </div>

            {{-- Document Checklist --}}
            <div class="bg-white rounded-2xl border border-slate-200 p-6">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                    <h2 class="text-base font-semibold text-slate-900">Expediente Documental</h2>
                    <span class="text-xs font-semibold px-2.5 py-1 rounded-full bg-slate-100 text-slate-700">
                        {{ $verifiedDocsCount }}/{{ $totalDocsCount }} verificados
                    </span>
                </div>

                @if($rejectedDocsCount > 0)
                    <div class="mb-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-900">
                        Hay <strong>{{ $rejectedDocsCount }}</strong> documento(s) rechazado(s). La aprobación está bloqueada hasta que sean verificados nuevamente.
                    </div>
                @endif

                <div class="space-y-3">
                    @foreach($application->documents as $doc)
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-4 rounded-xl border border-slate-200">
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="font-semibold text-sm text-slate-900">{{ $doc->typeLabel() }}</span>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold ring-1 ring-inset {{ $doc->status->badgeClasses() }}">
                                        {{ $doc->status->label() }}
                                    </span>
                                </div>
                                <div class="text-xs font-mono text-slate-500 mt-1">{{ $doc->file_reference }}</div>
                                @if($doc->notes)
                                    <div class="text-xs text-rose-700 mt-1">{{ $doc->notes }}</div>
                                @endif
                            </div>

                            @if(! $application->status->isTerminal())
                                <div class="flex flex-wrap items-center gap-2">
                                    <form method="POST" action="{{ route('tenant.applications.documents.update', [$tenant, $application->id, $doc->id]) }}">
                                        @csrf
                                        <input type="hidden" name="status" value="verified">
                                        <button type="submit"
                                                class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-emerald-50 text-emerald-700 hover:bg-emerald-100 border border-emerald-200">
                                            ✓ Verificar
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('tenant.applications.documents.update', [$tenant, $application->id, $doc->id]) }}" class="flex items-center gap-1.5">
                                        @csrf
                                        <input type="hidden" name="status" value="rejected">
                                        <input type="text" name="notes" value="Requiere documento actualizado o legible."
                                               aria-label="Motivo de rechazo"
                                               class="hidden sm:block w-44 rounded-lg border border-slate-200 px-2 py-1 text-xs text-slate-700">
                                        <button type="submit"
                                                class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-rose-50 text-rose-700 hover:bg-rose-100 border border-rose-200">
                                            ✕ Rechazar
                                        </button>
                                    </form>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Workflow Actions & Disbursement --}}
            @if(! $application->status->isTerminal())
                <div class="bg-white rounded-2xl border border-slate-200 p-6 space-y-6">
                    @if($application->status === \App\Enums\LoanStatus::APPROVED && ! $application->disbursement)
                        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200">
                            <h3 class="text-sm font-bold text-emerald-900 mb-3">Ejecutar Desembolso Atómico</h3>
                            <form method="POST" action="{{ route('tenant.applications.disburse', [$tenant, $application->id]) }}" class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                @csrf
                                <div>
                                    <label class="block text-xs font-semibold text-emerald-900 mb-1">Canal</label>
                                    <select name="channel" class="w-full rounded-xl border border-emerald-300 bg-white px-3 py-2 text-sm">
                                        <option value="transferencia_inmediata">Transferencia Inmediata</option>
                                        <option value="ach">Transferencia ACH</option>
                                        <option value="billetera_digital">Billetera Digital</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-emerald-900 mb-1">Cuenta destino</label>
                                    <input type="text" name="destination_account" value="CTA-2200{{ str_pad((string) $application->id, 6, '0', STR_PAD_LEFT) }}" required
                                           class="w-full rounded-xl border border-emerald-300 bg-white px-3 py-2 text-sm">
                                </div>
                                <div class="flex items-end">
                                    <button type="submit"
                                            class="w-full px-4 py-2 rounded-xl text-sm font-semibold text-white bg-emerald-700 hover:bg-emerald-800">
                                        Desembolsar ${{ number_format((float) $application->requested_amount, 2) }}
                                    </button>
                                </div>
                            </form>
                        </div>
                    @endif

                    @if(count($allowedTransitions) > 0)
                        <div>
                            <h2 class="text-base font-semibold text-slate-900 mb-3">Transición de Etapa (Workflow)</h2>
                            <form method="POST" action="{{ route('tenant.applications.transition', [$tenant, $application->id]) }}" class="space-y-3">
                                @csrf
                                <div>
                                    <label class="block text-xs font-semibold text-slate-600 mb-1">Comentario / Bitácora</label>
                                    <input type="text" name="comment" placeholder="Motivo de la decisión o nota para auditoría..."
                                           class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                                </div>
                                <div class="flex flex-wrap gap-2">
                                    @foreach($allowedTransitions as $nextStatus)
                                        @if($nextStatus !== \App\Enums\LoanStatus::DISBURSED)
                                            @php
                                                $btnClasses = match($nextStatus) {
                                                    \App\Enums\LoanStatus::APPROVED => 'border-emerald-300 bg-emerald-50 hover:bg-emerald-100 text-emerald-800',
                                                    \App\Enums\LoanStatus::REJECTED, \App\Enums\LoanStatus::CANCELLED => 'border-rose-300 bg-rose-50 hover:bg-rose-100 text-rose-800',
                                                    \App\Enums\LoanStatus::NEEDS_INFO => 'border-amber-300 bg-amber-50 hover:bg-amber-100 text-amber-800',
                                                    default => 'border-sky-300 bg-sky-50 hover:bg-sky-100 text-sky-800',
                                                };
                                            @endphp
                                            <button type="submit" name="to_status" value="{{ $nextStatus->value }}"
                                                    class="px-4 py-2 rounded-xl text-xs font-semibold border {{ $btnClasses }}">
                                                Pasar a: {{ $nextStatus->label() }}
                                            </button>
                                        @endif
                                    @endforeach
                                </div>
                            </form>
                        </div>
                    @endif
                </div>
            @endif

            @if($application->disbursement)
                <div class="bg-teal-50 rounded-2xl border border-teal-200 p-6">
                    <h2 class="text-base font-bold text-teal-900 mb-3">Comprobante de Desembolso</h2>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 text-sm">
                        <div>
                            <span class="text-xs text-teal-700 block">Referencia</span>
                            <span class="font-mono font-bold text-teal-950">{{ $application->disbursement->transaction_reference }}</span>
                        </div>
                        <div>
                            <span class="text-xs text-teal-700 block">Monto</span>
                            <span class="font-bold text-teal-950">${{ number_format((float) $application->disbursement->amount, 2) }}</span>
                        </div>
                        <div>
                            <span class="text-xs text-teal-700 block">Canal / Cuenta</span>
                            <span class="font-medium text-teal-950">{{ $application->disbursement->channel }} · {{ $application->disbursement->destination_account }}</span>
                        </div>
                        <div>
                            <span class="text-xs text-teal-700 block">Fecha</span>
                            <span class="font-medium text-teal-950">{{ $application->disbursement->disbursed_at->format('d/m/Y H:i') }}</span>
                        </div>
                    </div>
                </div>
            @endif
        </div>

        {{-- Audit Timeline --}}
        <div class="bg-white rounded-2xl border border-slate-200/90 p-6 h-fit lg:sticky lg:top-24 shadow-2xs">
            <h2 class="text-base font-bold text-slate-900 mb-4">Bitácora de Auditoría</h2>
            <ol class="relative border-l border-slate-200 ml-2 space-y-5">
                @foreach($application->workflowLogs as $log)
                    @php
                        $toEnum = \App\Enums\LoanStatus::tryFrom($log->to_status);
                        $fromEnum = $log->from_status ? \App\Enums\LoanStatus::tryFrom($log->from_status) : null;
                    @endphp
                    <li class="ml-5">
                        <span class="absolute -left-1.5 mt-1.5 h-3 w-3 rounded-full border border-white"
                              style="background-color: {{ $tenant->primary_color }}"></span>
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-bold text-slate-900">
                                {{ $fromEnum ? $fromEnum->label().' → ' : '' }}{{ $toEnum?->label() ?? $log->to_status }}
                            </span>
                            @if($log->duration_seconds !== null)
                                <span class="text-[11px] font-mono text-slate-400">{{ $log->duration_seconds }}s</span>
                            @endif
                        </div>
                        <div class="text-xs text-slate-500 mt-0.5">
                            {{ $log->actor_name }} · {{ $log->created_at?->format('d/m H:i:s') }}
                        </div>
                        @if($log->comment)
                            <p class="text-xs text-slate-700 mt-1.5 bg-slate-50 rounded-lg p-2.5 border border-slate-100">
                                {{ $log->comment }}
                            </p>
                        @endif
                    </li>
                @endforeach
            </ol>
        </div>
    </div>
@endsection
