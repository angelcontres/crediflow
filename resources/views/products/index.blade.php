@extends('layouts.app')

@section('title', "Productos de Crédito — {$tenant->name}")

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
            <p class="text-xs font-mono uppercase tracking-wider text-zinc-500">CRUD · Catálogo Financiero</p>
            <h1 class="text-2xl font-extrabold text-zinc-900 mt-0.5">Productos de Crédito</h1>
            <p class="text-sm text-zinc-600 mt-1">Configura montos, plazos y tasas anuales disponibles para {{ $tenant->name }}.</p>
        </div>
        @if(auth()->user()?->isAdmin())
            <button type="button"
                    onclick="document.getElementById('product-create-modal').classList.remove('hidden')"
                    class="inline-flex items-center justify-center gap-2 min-h-[44px] px-5 rounded-xl text-sm font-bold text-white shadow-sm transition hover:opacity-90 cursor-pointer"
                    style="background-color: {{ $tenant->primary_color }}">
                <span>+ Nuevo Producto</span>
            </button>
        @endif
    </div>

    {{-- Catalog Summary Strip --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6 tabular-nums">
        <div class="bg-white rounded-2xl border border-zinc-200/90 p-4 shadow-xs">
            <div class="text-[11px] font-mono uppercase text-zinc-500">Productos Activos</div>
            <div class="text-2xl font-extrabold text-emerald-700 mt-1">{{ $products->where('is_active', true)->count() }}</div>
            <div class="text-xs text-zinc-500 mt-0.5">Disponibles en originación</div>
        </div>
        <div class="bg-white rounded-2xl border border-zinc-200/90 p-4 shadow-xs">
            <div class="text-[11px] font-mono uppercase text-zinc-500">Tasa Promedio (TEA)</div>
            <div class="text-2xl font-extrabold text-zinc-900 mt-1 font-mono">{{ $products->count() ? number_format((float) $products->avg('annual_interest_rate'), 2) : '0.00' }}%</div>
            <div class="text-xs text-zinc-500 mt-0.5">Promedio del catálogo</div>
        </div>
        <div class="bg-white rounded-2xl border border-zinc-200/90 p-4 shadow-xs">
            <div class="text-[11px] font-mono uppercase text-zinc-500">Política del Tenant</div>
            <div class="text-2xl font-extrabold text-zinc-900 mt-1 font-mono">{{ $tenant->setting('min_credit_score', 550) }} pts</div>
            <div class="text-xs text-zinc-500 mt-0.5">Score mínimo · Tope ${{ number_format((float) $tenant->setting('auto_approve_max_amount', 800), 0) }}</div>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5 tabular-nums">
        @forelse($products as $p)
            <article class="bg-white rounded-2xl border border-zinc-200 shadow-xs p-5 flex flex-col justify-between">
                <div>
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <span class="text-[11px] font-mono font-semibold px-2 py-0.5 rounded bg-zinc-100 text-zinc-700 border border-zinc-200">{{ $p->code }}</span>
                            <h2 class="text-lg font-bold text-zinc-900 mt-2">{{ $p->name }}</h2>
                        </div>
                        <span class="px-2.5 py-1 rounded-lg text-[11px] font-semibold {{ $p->is_active ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-zinc-100 text-zinc-500 border border-zinc-200' }}">
                            {{ $p->is_active ? 'Activo' : 'Inactivo' }}
                        </span>
                    </div>

                    <dl class="mt-4 space-y-2 text-xs bg-zinc-50 rounded-xl p-3.5 border border-zinc-200/80">
                        <div class="flex justify-between">
                            <dt class="text-zinc-500">Rango de monto</dt>
                            <dd class="font-mono font-bold text-zinc-900">${{ number_format((float) $p->min_amount, 0) }} – ${{ number_format((float) $p->max_amount, 0) }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-zinc-500">Plazo permitido</dt>
                            <dd class="font-mono font-bold text-zinc-900">{{ $p->min_term_months }} – {{ $p->max_term_months }} meses</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-zinc-500">Tasa anual (TEA)</dt>
                            <dd class="font-mono font-bold text-emerald-700">{{ number_format((float) $p->annual_interest_rate, 2) }}%</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-zinc-500">Solicitudes</dt>
                            <dd class="font-mono font-semibold text-zinc-700">{{ $p->loan_applications_count }}</dd>
                        </div>
                    </dl>
                </div>

                @if(auth()->user()?->isAdmin())
                    <div class="mt-4 pt-3 border-t border-zinc-100 flex items-center justify-end gap-2">
                        <button type="button"
                                onclick='openProductEditModal(@json($p))'
                                class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-zinc-100 hover:bg-zinc-200 text-zinc-800 transition cursor-pointer">
                            Editar
                        </button>
                        @if($p->loan_applications_count === 0)
                            <form method="POST"
                                  action="{{ route('tenant.products.destroy', [$tenant, $p->id]) }}"
                                  onsubmit="return confirm('¿Eliminar el producto {{ addslashes($p->name) }}?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                        class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 transition cursor-pointer">
                                    Eliminar
                                </button>
                            </form>
                        @endif
                    </div>
                @endif
            </article>
        @empty
            <div class="col-span-full bg-white rounded-2xl border border-zinc-200 p-10 text-center text-zinc-500">
                No hay productos de crédito registrados en esta entidad.
            </div>
        @endforelse
    </div>

    {{-- Create Product Modal --}}
    <div id="product-create-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-zinc-950/60 backdrop-blur-xs">
        <div class="w-full max-w-lg bg-white rounded-2xl border border-zinc-200 shadow-2xl p-6">
            <div class="flex items-center justify-between pb-3 border-b border-zinc-200">
                <h2 class="text-lg font-bold text-zinc-900">Nuevo Producto de Crédito</h2>
                <button type="button" onclick="document.getElementById('product-create-modal').classList.add('hidden')" class="text-zinc-400 hover:text-zinc-700 text-xl font-bold cursor-pointer">×</button>
            </div>
            <form method="POST" action="{{ route('tenant.products.store', $tenant) }}" class="mt-4 space-y-3.5">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-zinc-700 mb-1">Nombre</label>
                        <input type="text" name="name" required placeholder="Ej. Microcrédito Emprendedor" class="w-full min-h-[42px] px-3 rounded-xl border border-zinc-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-zinc-700 mb-1">Código</label>
                        <input type="text" name="code" required placeholder="EMP-01" class="w-full min-h-[42px] px-3 rounded-xl border border-zinc-300 text-sm font-mono uppercase">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-zinc-700 mb-1">Monto mínimo (USD)</label>
                        <input type="number" step="0.01" min="50" name="min_amount" required value="100" class="w-full min-h-[42px] px-3 rounded-xl border border-zinc-300 text-sm font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-zinc-700 mb-1">Monto máximo (USD)</label>
                        <input type="number" step="0.01" min="50" name="max_amount" required value="2500" class="w-full min-h-[42px] px-3 rounded-xl border border-zinc-300 text-sm font-mono">
                    </div>
                </div>
                <div class="grid grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-zinc-700 mb-1">Tasa anual (%)</label>
                        <input type="number" step="0.1" min="1" max="120" name="annual_interest_rate" required value="22.5" class="w-full min-h-[42px] px-3 rounded-xl border border-zinc-300 text-sm font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-zinc-700 mb-1">Plazo mín. (meses)</label>
                        <input type="number" min="1" max="120" name="min_term_months" required value="3" class="w-full min-h-[42px] px-3 rounded-xl border border-zinc-300 text-sm font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-zinc-700 mb-1">Plazo máx. (meses)</label>
                        <input type="number" min="1" max="120" name="max_term_months" required value="24" class="w-full min-h-[42px] px-3 rounded-xl border border-zinc-300 text-sm font-mono">
                    </div>
                </div>
                <label class="inline-flex items-center gap-2 text-xs font-semibold text-zinc-700 cursor-pointer">
                    <input type="checkbox" name="is_active" value="1" checked class="h-4 w-4 rounded border-zinc-300 accent-emerald-600">
                    <span>Producto activo para nuevas solicitudes</span>
                </label>
                <div class="pt-2 flex justify-end gap-2">
                    <button type="button" onclick="document.getElementById('product-create-modal').classList.add('hidden')" class="px-4 py-2 rounded-xl text-xs font-semibold border border-zinc-300 text-zinc-700 cursor-pointer">Cancelar</button>
                    <button type="submit" class="px-5 py-2 rounded-xl text-xs font-bold text-white cursor-pointer" style="background-color: {{ $tenant->primary_color }}">Crear Producto</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Edit Product Modal --}}
    <div id="product-edit-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-zinc-950/60 backdrop-blur-xs">
        <div class="w-full max-w-lg bg-white rounded-2xl border border-zinc-200 shadow-2xl p-6">
            <div class="flex items-center justify-between pb-3 border-b border-zinc-200">
                <h2 class="text-lg font-bold text-zinc-900">Editar Producto de Crédito</h2>
                <button type="button" onclick="document.getElementById('product-edit-modal').classList.add('hidden')" class="text-zinc-400 hover:text-zinc-700 text-xl font-bold cursor-pointer">×</button>
            </div>
            <form id="product-edit-form" method="POST" action="" class="mt-4 space-y-3.5">
                @csrf
                @method('PUT')
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-zinc-700 mb-1">Nombre</label>
                        <input id="edit-prod-name" type="text" name="name" required class="w-full min-h-[42px] px-3 rounded-xl border border-zinc-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-zinc-700 mb-1">Código</label>
                        <input id="edit-prod-code" type="text" name="code" required class="w-full min-h-[42px] px-3 rounded-xl border border-zinc-300 text-sm font-mono uppercase">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-zinc-700 mb-1">Monto mínimo (USD)</label>
                        <input id="edit-prod-min" type="number" step="0.01" min="50" name="min_amount" required class="w-full min-h-[42px] px-3 rounded-xl border border-zinc-300 text-sm font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-zinc-700 mb-1">Monto máximo (USD)</label>
                        <input id="edit-prod-max" type="number" step="0.01" min="50" name="max_amount" required class="w-full min-h-[42px] px-3 rounded-xl border border-zinc-300 text-sm font-mono">
                    </div>
                </div>
                <div class="grid grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-zinc-700 mb-1">Tasa anual (%)</label>
                        <input id="edit-prod-rate" type="number" step="0.1" min="1" max="120" name="annual_interest_rate" required class="w-full min-h-[42px] px-3 rounded-xl border border-zinc-300 text-sm font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-zinc-700 mb-1">Plazo mín.</label>
                        <input id="edit-prod-min-term" type="number" min="1" max="120" name="min_term_months" required class="w-full min-h-[42px] px-3 rounded-xl border border-zinc-300 text-sm font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-zinc-700 mb-1">Plazo máx.</label>
                        <input id="edit-prod-max-term" type="number" min="1" max="120" name="max_term_months" required class="w-full min-h-[42px] px-3 rounded-xl border border-zinc-300 text-sm font-mono">
                    </div>
                </div>
                <label class="inline-flex items-center gap-2 text-xs font-semibold text-zinc-700 cursor-pointer">
                    <input id="edit-prod-active" type="checkbox" name="is_active" value="1" class="h-4 w-4 rounded border-zinc-300 accent-emerald-600">
                    <span>Producto activo</span>
                </label>
                <div class="pt-2 flex justify-end gap-2">
                    <button type="button" onclick="document.getElementById('product-edit-modal').classList.add('hidden')" class="px-4 py-2 rounded-xl text-xs font-semibold border border-zinc-300 text-zinc-700 cursor-pointer">Cancelar</button>
                    <button type="submit" class="px-5 py-2 rounded-xl text-xs font-bold text-white cursor-pointer" style="background-color: {{ $tenant->primary_color }}">Guardar Cambios</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    function openProductEditModal(p) {
        const form = document.getElementById('product-edit-form');
        form.action = `{{ url('/t/' . $tenant->slug . '/products') }}/${p.id}`;
        document.getElementById('edit-prod-name').value = p.name;
        document.getElementById('edit-prod-code').value = p.code;
        document.getElementById('edit-prod-min').value = p.min_amount;
        document.getElementById('edit-prod-max').value = p.max_amount;
        document.getElementById('edit-prod-rate').value = p.annual_interest_rate;
        document.getElementById('edit-prod-min-term').value = p.min_term_months;
        document.getElementById('edit-prod-max-term').value = p.max_term_months;
        document.getElementById('edit-prod-active').checked = Boolean(p.is_active);
        document.getElementById('product-edit-modal').classList.remove('hidden');
    }
</script>
@endpush
