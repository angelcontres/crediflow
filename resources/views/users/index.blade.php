@extends('layouts.app')

@section('title', "Equipo y Usuarios — {$tenant->name}")

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
            <p class="text-xs font-mono uppercase tracking-wider text-zinc-500">CRUD · Administración del Tenant</p>
            <h1 class="text-2xl font-extrabold text-zinc-900 mt-0.5">Equipo y Usuarios</h1>
            <p class="text-sm text-zinc-600 mt-1">Gestiona analistas, supervisores y administradores aislados en {{ $tenant->name }}.</p>
        </div>
        <button type="button"
                onclick="openUserCreateModal()"
                class="inline-flex items-center justify-center gap-2 min-h-[44px] px-5 rounded-xl text-sm font-bold text-white shadow-sm transition hover:opacity-90 cursor-pointer"
                style="background-color: {{ $tenant->primary_color }}">
            <span>+ Nuevo Usuario</span>
        </button>
    </div>

    {{-- Role Summary Strip --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6 tabular-nums">
        <div class="bg-white rounded-2xl border border-zinc-200/90 p-4 shadow-xs">
            <div class="text-[11px] font-mono uppercase text-zinc-500">Total Equipo</div>
            <div class="text-2xl font-extrabold text-zinc-900 mt-1">{{ $users->total() }}</div>
            <div class="text-xs text-zinc-500 mt-0.5">Usuarios aislados en {{ $tenant->name }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-zinc-200/90 p-4 shadow-xs">
            <div class="text-[11px] font-mono uppercase text-zinc-500">Control RBAC</div>
            <div class="text-2xl font-extrabold text-emerald-700 mt-1">Activo</div>
            <div class="text-xs text-zinc-500 mt-0.5">Roles: Admin · Supervisor · Analista</div>
        </div>
        <div class="bg-white rounded-2xl border border-zinc-200/90 p-4 shadow-xs">
            <div class="text-[11px] font-mono uppercase text-zinc-500">Autenticación API</div>
            <div class="text-2xl font-extrabold text-zinc-900 mt-1">Sanctum</div>
            <div class="text-xs text-zinc-500 mt-0.5">Tokens Bearer + 401/403</div>
        </div>
    </div>

    {{-- Search Bar --}}
    <form method="GET" action="{{ route('tenant.users.index', $tenant) }}" class="mb-5 flex flex-wrap gap-2">
        <input type="text"
               name="q"
               value="{{ $search }}"
               placeholder="Buscar por nombre o correo..."
               class="flex-1 min-w-[220px] min-h-[42px] px-3.5 rounded-xl bg-white border border-zinc-300 text-sm text-zinc-900 focus:outline-none focus:ring-2 focus:ring-emerald-500">
        <button type="submit" class="min-h-[42px] px-4 rounded-xl text-xs font-semibold bg-zinc-900 text-white hover:bg-zinc-800 transition cursor-pointer">
            Buscar
        </button>
        @if($search !== '')
            <a href="{{ route('tenant.users.index', $tenant) }}" class="inline-flex items-center min-h-[42px] px-4 rounded-xl text-xs font-semibold bg-white border border-zinc-300 text-zinc-700 hover:bg-zinc-50">
                Limpiar
            </a>
        @endif
    </form>

    {{-- Users Table --}}
    <div class="bg-white rounded-2xl border border-zinc-200 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-zinc-50 border-b border-zinc-200 text-xs uppercase tracking-wider text-zinc-500">
                    <tr>
                        <th class="px-5 py-3.5 font-semibold">Usuario</th>
                        <th class="px-5 py-3.5 font-semibold">Rol</th>
                        <th class="px-5 py-3.5 font-semibold">Registro</th>
                        <th class="px-5 py-3.5 font-semibold text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100">
                    @forelse($users as $u)
                        <tr class="hover:bg-zinc-50/70 transition">
                            <td class="px-5 py-3.5">
                                <div class="font-semibold text-zinc-900">
                                    {{ $u->name }}
                                    @if(auth()->id() === $u->id)
                                        <span class="ml-1.5 px-2 py-0.5 rounded-md text-[10px] font-mono bg-emerald-100 text-emerald-800">Tú</span>
                                    @endif
                                </div>
                                <div class="text-xs font-mono text-zinc-500">{{ $u->email }}</div>
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold bg-zinc-100 text-zinc-800 border border-zinc-200">
                                    {{ $u->role?->label() ?? ucfirst((string) $u->role) }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-xs text-zinc-500 font-mono">
                                {{ $u->created_at?->format('Y-m-d') }}
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                @php
                                    $userEditPayload = [
                                        'id' => $u->id,
                                        'name' => $u->name,
                                        'email' => $u->email,
                                        'role' => $u->role?->value ?? 'analyst',
                                    ];
                                @endphp
                                <div class="inline-flex items-center gap-2">
                                    <button type="button"
                                            onclick='openUserEditModal(@json($userEditPayload))'
                                            class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-zinc-100 hover:bg-zinc-200 text-zinc-800 transition cursor-pointer">
                                        Editar
                                    </button>
                                    @if(auth()->id() !== $u->id)
                                        <form method="POST"
                                              action="{{ route('tenant.users.destroy', [$tenant, $u->id]) }}"
                                              onsubmit="return confirm('¿Eliminar al usuario {{ addslashes($u->name) }}?');">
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
                            <td colspan="4" class="px-5 py-10 text-center text-zinc-500">No se encontraron usuarios en esta entidad.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($users->hasPages())
            <div class="px-5 py-3.5 border-t border-zinc-200">{{ $users->links() }}</div>
        @endif
    </div>

    {{-- Create User Modal --}}
    <div id="user-create-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-zinc-950/60 backdrop-blur-xs">
        <div class="w-full max-w-md bg-white rounded-2xl border border-zinc-200 shadow-2xl p-6">
            <div class="flex items-center justify-between pb-3 border-b border-zinc-200">
                <h2 class="text-lg font-bold text-zinc-900">Nuevo Usuario</h2>
                <button type="button" onclick="closeModal('user-create-modal')" class="text-zinc-400 hover:text-zinc-700 text-xl font-bold cursor-pointer">×</button>
            </div>
            <form method="POST" action="{{ route('tenant.users.store', $tenant) }}" class="mt-4 space-y-3.5">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-zinc-700 mb-1">Nombre completo</label>
                    <input type="text" name="name" required class="w-full min-h-[42px] px-3 rounded-xl border border-zinc-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-zinc-700 mb-1">Correo electrónico</label>
                    <input type="email" name="email" required class="w-full min-h-[42px] px-3 rounded-xl border border-zinc-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-zinc-700 mb-1">Rol</label>
                    <select name="role" required class="w-full min-h-[42px] px-3 rounded-xl border border-zinc-300 text-sm">
                        @foreach($roles as $r)
                            <option value="{{ $r->value }}">{{ $r->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-zinc-700 mb-1">Contraseña (mín. 8)</label>
                        <input type="password" name="password" required minlength="8" class="w-full min-h-[42px] px-3 rounded-xl border border-zinc-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-zinc-700 mb-1">Confirmar</label>
                        <input type="password" name="password_confirmation" required minlength="8" class="w-full min-h-[42px] px-3 rounded-xl border border-zinc-300 text-sm">
                    </div>
                </div>
                <div class="pt-2 flex justify-end gap-2">
                    <button type="button" onclick="closeModal('user-create-modal')" class="px-4 py-2 rounded-xl text-xs font-semibold border border-zinc-300 text-zinc-700 cursor-pointer">Cancelar</button>
                    <button type="submit" class="px-5 py-2 rounded-xl text-xs font-bold text-white cursor-pointer" style="background-color: {{ $tenant->primary_color }}">Crear Usuario</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Edit User Modal --}}
    <div id="user-edit-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-zinc-950/60 backdrop-blur-xs">
        <div class="w-full max-w-md bg-white rounded-2xl border border-zinc-200 shadow-2xl p-6">
            <div class="flex items-center justify-between pb-3 border-b border-zinc-200">
                <h2 class="text-lg font-bold text-zinc-900">Editar Usuario</h2>
                <button type="button" onclick="closeModal('user-edit-modal')" class="text-zinc-400 hover:text-zinc-700 text-xl font-bold cursor-pointer">×</button>
            </div>
            <form id="user-edit-form" method="POST" action="" class="mt-4 space-y-3.5">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-xs font-semibold text-zinc-700 mb-1">Nombre completo</label>
                    <input id="edit-user-name" type="text" name="name" required class="w-full min-h-[42px] px-3 rounded-xl border border-zinc-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-zinc-700 mb-1">Correo electrónico</label>
                    <input id="edit-user-email" type="email" name="email" required class="w-full min-h-[42px] px-3 rounded-xl border border-zinc-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-zinc-700 mb-1">Rol</label>
                    <select id="edit-user-role" name="role" required class="w-full min-h-[42px] px-3 rounded-xl border border-zinc-300 text-sm">
                        @foreach($roles as $r)
                            <option value="{{ $r->value }}">{{ $r->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-zinc-700 mb-1">Nueva contraseña (opcional)</label>
                    <input type="password" name="password" minlength="8" placeholder="Dejar vacío para mantener la actual" class="w-full min-h-[42px] px-3 rounded-xl border border-zinc-300 text-sm">
                </div>
                <div class="pt-2 flex justify-end gap-2">
                    <button type="button" onclick="closeModal('user-edit-modal')" class="px-4 py-2 rounded-xl text-xs font-semibold border border-zinc-300 text-zinc-700 cursor-pointer">Cancelar</button>
                    <button type="submit" class="px-5 py-2 rounded-xl text-xs font-bold text-white cursor-pointer" style="background-color: {{ $tenant->primary_color }}">Guardar Cambios</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    function openUserCreateModal() {
        document.getElementById('user-create-modal').classList.remove('hidden');
    }
    function openUserEditModal(u) {
        const form = document.getElementById('user-edit-form');
        form.action = `{{ url('/t/' . $tenant->slug . '/users') }}/${u.id}`;
        document.getElementById('edit-user-name').value = u.name;
        document.getElementById('edit-user-email').value = u.email;
        document.getElementById('edit-user-role').value = u.role;
        document.getElementById('user-edit-modal').classList.remove('hidden');
    }
    function closeModal(id) {
        document.getElementById(id)?.classList.add('hidden');
    }
</script>
@endpush
