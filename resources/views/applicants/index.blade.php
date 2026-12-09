@extends('layouts.app')

@section('title', "Clientes — {$tenant->name}")

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
            <p class="text-xs font-mono uppercase tracking-wider text-zinc-500">CRUD · Cartera de Solicitantes</p>
            <h1 class="text-2xl font-extrabold text-zinc-900 mt-0.5">Clientes (Solicitantes)</h1>
            <p class="text-sm text-zinc-600 mt-1">Administra los solicitantes de microcrédito registrados en {{ $tenant->name }}.</p>
        </div>
        <button type="button"
                onclick="document.getElementById('applicant-create-modal').classList.remove('hidden')"
                class="inline-flex items-center justify-center gap-2 min-h-[44px] px-5 rounded-xl text-sm font-bold text-white shadow-sm transition hover:opacity-90 cursor-pointer"
                style="background-color: {{ $tenant->primary_color }}">
            <span>+ Nuevo Cliente</span>
        </button>
    </div>

    <form method="GET" action="{{ route('tenant.applicants.index', $tenant) }}" class="mb-5 flex flex-wrap gap-2">
        <input type="text"
               name="q"
               value="{{ $search }}"
               placeholder="Buscar por nombre, documento o correo..."
               class="flex-1 min-w-[220px] min-h-[42px] px-3.5 rounded-xl bg-white border border-zinc-300 text-sm text-zinc-900 focus:outline-none focus:ring-2 focus:ring-emerald-500">
        <button type="submit" class="min-h-[42px] px-4 rounded-xl text-xs font-semibold bg-zinc-900 text-white hover:bg-zinc-800 transition cursor-pointer">Buscar</button>
        @if($search !== '')
            <a href="{{ route('tenant.applicants.index', $tenant) }}" class="inline-flex items-center min-h-[42px] px-4 rounded-xl text-xs font-semibold bg-white border border-zinc-300 text-zinc-700 hover:bg-zinc-50">Limpiar</a>
        @endif
    </form>

    <div class="bg-white rounded-2xl border border-zinc-200 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-zinc-50 border-b border-zinc-200 text-xs uppercase tracking-wider text-zinc-500">
                    <tr>
                        <th class="px-5 py-3.5 font-semibold">Cliente / Documento</th>
                        <th class="px-5 py-3.5 font-semibold">Ingresos / Gastos</th>
                        <th class="px-5 py-3.5 font-semibold">Empleo / Historial</th>
                        <th class="px-5 py-3.5 font-semibold text-center">Solicitudes</th>
                        <th class="px-5 py-3.5 font-semibold text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100 tabular-nums">
                    @forelse($applicants as $a)
                        <tr class="hover:bg-zinc-50/70 transition">
                            <td class="px-5 py-3.5">
                                <div class="font-semibold text-zinc-900">{{ $a->full_name }}</div>
                                <div class="text-xs font-mono text-zinc-500">{{ $a->document_number }} · {{ $a->email }}</div>
                            </td>
                            <td class="px-5 py-3.5 font-mono text-xs">
                                <div class="text-emerald-700 font-semibold">+${{ number_format((float) $a->monthly_income, 2) }}</div>
                                <div class="text-zinc-500">-${{ number_format((float) $a->monthly_expenses, 2) }}</div>
                            </td>
                            <td class="px-5 py-3.5 text-xs">
                                <span class="px-2 py-0.5 rounded bg-zinc-100 border border-zinc-200 font-semibold text-zinc-700">{{ ucfirst($a->employment_type) }}</span>
                                <span class="text-zinc-500 ml-1 font-mono">{{ $a->credit_history_months }} meses</span>
                            </td>
                            <td class="px-5 py-3.5 text-center font-mono font-bold text-zinc-800">
                                {{ $a->loan_applications_count }}
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <div class="inline-flex items-center gap-2">
                                    <button type="button"
                                            onclick='openApplicantEditModal(@json($a))'
                                            class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-zinc-100 hover:bg-zinc-200 text-zinc-800 transition cursor-pointer">
                                        Editar
                                    </button>
                                    @if(auth()->user()?->canApproveOrDisburse())
                                        <form method="POST"
                                              action="{{ route('tenant.applicants.destroy', [$tenant, $a->id]) }}"
                                              onsubmit="return confirm('¿Eliminar al cliente {{ addslashes($a->full_name) }}?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 transition cursor-pointer">
                                                Eliminar
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-zinc-500">No hay clientes registrados.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($applicants->hasPages())
            <div class="px-5 py-3.5 border-t border-zinc-200">{{ $applicants->links() }}</div>
        @endif
    </div>

    {{-- Create Applicant Modal --}}
    <div id="applicant-create-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-zinc-950/60 backdrop-blur-xs">
        <div class="w-full max-w-lg bg-white rounded-2xl border border-zinc-200 shadow-2xl p-6 max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between pb-3 border-b border-zinc-200">
                <h2 class="text-lg font-bold text-zinc-900">Nuevo Cliente</h2>
                <button type="button" onclick="document.getElementById('applicant-create-modal').classList.add('hidden')" class="text-zinc-400 hover:text-zinc-700 text-xl font-bold cursor-pointer">×</button>
            </div>
            <form method="POST" action="{{ route('tenant.applicants.store', $tenant) }}" class="mt-4 space-y-3.5">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-zinc-700 mb-1">Nombre completo</label>
                        <input type="text" name="full_name" required class="w-full min-h-[42px] px-3 rounded-xl border border-zinc-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-zinc-700 mb-1">Documento / Cédula</label>
                        <input type="text" name="document_number" required class="w-full min-h-[42px] px-3 rounded-xl border border-zinc-300 text-sm font-mono">
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-zinc-700 mb-1">Correo electrónico</label>
                        <input type="email" name="email" required class="w-full min-h-[42px] px-3 rounded-xl border border-zinc-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-zinc-700 mb-1">Teléfono</label>
                        <input type="text" name="phone" class="w-full min-h-[42px] px-3 rounded-xl border border-zinc-300 text-sm">
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-zinc-700 mb-1">Ingreso mensual (USD)</label>
                        <input type="number" step="0.01" min="100" name="monthly_income" required value="950" class="w-full min-h-[42px] px-3 rounded-xl border border-zinc-300 text-sm font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-zinc-700 mb-1">Gastos mensuales (USD)</label>
                        <input type="number" step="0.01" min="0" name="monthly_expenses" required value="350" class="w-full min-h-[42px] px-3 rounded-xl border border-zinc-300 text-sm font-mono">
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-zinc-700 mb-1">Tipo de empleo</label>
                        <select name="employment_type" required class="w-full min-h-[42px] px-3 rounded-xl border border-zinc-300 text-sm">
                            <option value="formal">Formal</option>
                            <option value="dependiente">Dependiente</option>
                            <option value="independiente">Independiente</option>
                            <option value="informal">Informal</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-zinc-700 mb-1">Historial crediticio (meses)</label>
                        <input type="number" min="0" max="600" name="credit_history_months" required value="24" class="w-full min-h-[42px] px-3 rounded-xl border border-zinc-300 text-sm font-mono">
                    </div>
                </div>
                <div class="pt-2 flex justify-end gap-2">
                    <button type="button" onclick="document.getElementById('applicant-create-modal').classList.add('hidden')" class="px-4 py-2 rounded-xl text-xs font-semibold border border-zinc-300 text-zinc-700 cursor-pointer">Cancelar</button>
                    <button type="submit" class="px-5 py-2 rounded-xl text-xs font-bold text-white cursor-pointer" style="background-color: {{ $tenant->primary_color }}">Registrar Cliente</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Edit Applicant Modal --}}
    <div id="applicant-edit-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-zinc-950/60 backdrop-blur-xs">
        <div class="w-full max-w-lg bg-white rounded-2xl border border-zinc-200 shadow-2xl p-6 max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between pb-3 border-b border-zinc-200">
                <h2 class="text-lg font-bold text-zinc-900">Editar Cliente</h2>
                <button type="button" onclick="document.getElementById('applicant-edit-modal').classList.add('hidden')" class="text-zinc-400 hover:text-zinc-700 text-xl font-bold cursor-pointer">×</button>
            </div>
            <form id="applicant-edit-form" method="POST" action="" class="mt-4 space-y-3.5">
                @csrf
                @method('PUT')
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-zinc-700 mb-1">Nombre completo</label>
                        <input id="edit-app-name" type="text" name="full_name" required class="w-full min-h-[42px] px-3 rounded-xl border border-zinc-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-zinc-700 mb-1">Documento / Cédula</label>
                        <input id="edit-app-doc" type="text" name="document_number" required class="w-full min-h-[42px] px-3 rounded-xl border border-zinc-300 text-sm font-mono">
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-zinc-700 mb-1">Correo electrónico</label>
                        <input id="edit-app-email" type="email" name="email" required class="w-full min-h-[42px] px-3 rounded-xl border border-zinc-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-zinc-700 mb-1">Teléfono</label>
                        <input id="edit-app-phone" type="text" name="phone" class="w-full min-h-[42px] px-3 rounded-xl border border-zinc-300 text-sm">
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-zinc-700 mb-1">Ingreso mensual (USD)</label>
                        <input id="edit-app-income" type="number" step="0.01" min="100" name="monthly_income" required class="w-full min-h-[42px] px-3 rounded-xl border border-zinc-300 text-sm font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-zinc-700 mb-1">Gastos mensuales (USD)</label>
                        <input id="edit-app-expenses" type="number" step="0.01" min="0" name="monthly_expenses" required class="w-full min-h-[42px] px-3 rounded-xl border border-zinc-300 text-sm font-mono">
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-zinc-700 mb-1">Tipo de empleo</label>
                        <select id="edit-app-emp" name="employment_type" required class="w-full min-h-[42px] px-3 rounded-xl border border-zinc-300 text-sm">
                            <option value="formal">Formal</option>
                            <option value="dependiente">Dependiente</option>
                            <option value="independiente">Independiente</option>
                            <option value="informal">Informal</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-zinc-700 mb-1">Historial crediticio (meses)</label>
                        <input id="edit-app-history" type="number" min="0" max="600" name="credit_history_months" required class="w-full min-h-[42px] px-3 rounded-xl border border-zinc-300 text-sm font-mono">
                    </div>
                </div>
                <div class="pt-2 flex justify-end gap-2">
                    <button type="button" onclick="document.getElementById('applicant-edit-modal').classList.add('hidden')" class="px-4 py-2 rounded-xl text-xs font-semibold border border-zinc-300 text-zinc-700 cursor-pointer">Cancelar</button>
                    <button type="submit" class="px-5 py-2 rounded-xl text-xs font-bold text-white cursor-pointer" style="background-color: {{ $tenant->primary_color }}">Guardar Cambios</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    function openApplicantEditModal(a) {
        const form = document.getElementById('applicant-edit-form');
        form.action = `{{ url('/t/' . $tenant->slug . '/applicants') }}/${a.id}`;
        document.getElementById('edit-app-name').value = a.full_name;
        document.getElementById('edit-app-doc').value = a.document_number;
        document.getElementById('edit-app-email').value = a.email;
        document.getElementById('edit-app-phone').value = a.phone || '';
        document.getElementById('edit-app-income').value = a.monthly_income;
        document.getElementById('edit-app-expenses').value = a.monthly_expenses;
        document.getElementById('edit-app-emp').value = a.employment_type;
        document.getElementById('edit-app-history').value = a.credit_history_months;
        document.getElementById('applicant-edit-modal').classList.remove('hidden');
    }
</script>
@endpush
