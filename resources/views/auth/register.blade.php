@extends('layouts.app')

@section('title', 'Crear Cuenta — CrediFlow')

@section('full_bleed')
@php
    $initialMode = old('register_mode', 'client');
@endphp
<section aria-labelledby="register-heading" class="relative min-h-[calc(100vh-140px)] bg-[#050609] text-zinc-100 py-12 sm:py-16 flex items-center overflow-hidden">
    <div class="absolute inset-0 bg-ryoku-grid pointer-events-none" aria-hidden="true"></div>
    <div class="absolute -top-24 left-1/2 -translate-x-1/2 h-80 w-[640px] rounded-full bg-emerald-500/15 blur-[130px] pointer-events-none" aria-hidden="true"></div>

    <div class="relative max-w-xl w-full mx-auto px-4 sm:px-6 lg:px-8">
        <div class="ryoku-card rounded-2xl p-6 sm:p-8 shadow-2xl">
            <div class="mb-6">
                <p class="text-xs font-mono uppercase tracking-wider text-emerald-400 font-semibold">ONBOARDING // 新規登録</p>
                <h1 id="register-heading" class="text-2xl sm:text-3xl font-extrabold text-zinc-50 mt-1">
                    Crear Cuenta en CrediFlow
                </h1>
                <p class="text-sm text-zinc-400 mt-1.5">
                    Regístrate como <strong>Cliente</strong> (sin pertenecer a ningún tenant) para ver tu historial de pagos, o como operador/organización financiera.
                </p>
            </div>

            {{-- 3-Mode Switcher Tabs --}}
            <div class="grid grid-cols-3 gap-1.5 p-1 rounded-xl bg-zinc-950 border border-zinc-800 mb-6" role="tablist" aria-label="Tipo de cuenta">
                <button type="button"
                        id="tab-client"
                        role="tab"
                        aria-selected="{{ $initialMode === 'client' ? 'true' : 'false' }}"
                        onclick="setRegisterMode('client')"
                        class="min-h-[40px] px-2 rounded-lg text-xs font-semibold transition cursor-pointer {{ $initialMode === 'client' ? 'bg-zinc-800 text-white border border-emerald-400/50' : 'text-zinc-400 hover:text-zinc-200' }}">
                    Soy Cliente
                </button>
                <button type="button"
                        id="tab-existing"
                        role="tab"
                        aria-selected="{{ $initialMode === 'existing' ? 'true' : 'false' }}"
                        onclick="setRegisterMode('existing')"
                        class="min-h-[40px] px-2 rounded-lg text-xs font-semibold transition cursor-pointer {{ $initialMode === 'existing' ? 'bg-zinc-800 text-white border border-emerald-400/50' : 'text-zinc-400 hover:text-zinc-200' }}">
                    Unirme a Entidad
                </button>
                <button type="button"
                        id="tab-new-tenant"
                        role="tab"
                        aria-selected="{{ $initialMode === 'new_tenant' ? 'true' : 'false' }}"
                        onclick="setRegisterMode('new_tenant')"
                        class="min-h-[40px] px-2 rounded-lg text-xs font-semibold transition cursor-pointer {{ $initialMode === 'new_tenant' ? 'bg-zinc-800 text-white border border-emerald-400/50' : 'text-zinc-400 hover:text-zinc-200' }}">
                    Nueva Entidad
                </button>
            </div>

            @if($errors->any())
                <div role="alert" class="mb-6 rounded-xl border border-rose-500/40 bg-rose-950/60 px-4 py-3 text-sm text-rose-200">
                    <p class="font-semibold mb-1">Revisa los siguientes campos:</p>
                    <ul class="list-disc list-inside space-y-0.5 text-xs">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('register.store') }}" class="space-y-4">
                @csrf
                <input type="hidden" id="register_mode" name="register_mode" value="{{ $initialMode }}">

                {{-- Client Info Banner + Document Number --}}
                <div id="client-fields" class="{{ $initialMode === 'client' ? '' : 'hidden' }} space-y-3 p-4 rounded-xl bg-zinc-950/80 border border-emerald-500/30">
                    <div class="text-xs text-emerald-300 font-medium">
                        ✓ Cuenta personal sin tenant fijo: consulta tus microcréditos, cronograma de pagos y solicita nuevos créditos en cualquier entidad.
                    </div>
                    <div>
                        <label for="document_number" class="block text-xs font-semibold text-zinc-200 mb-1.5">Cédula / Documento de identidad</label>
                        <input id="document_number"
                               name="document_number"
                               type="text"
                               value="{{ old('document_number') }}"
                               placeholder="Ej. 1723401120"
                               class="w-full min-h-[44px] px-3.5 rounded-xl bg-zinc-900 border border-zinc-700 text-sm font-mono text-zinc-100 placeholder-zinc-500 focus:outline-none focus:ring-2 focus:ring-emerald-400">
                    </div>
                </div>

                {{-- New Organization Fields --}}
                <div id="new-tenant-fields" class="{{ $initialMode === 'new_tenant' ? '' : 'hidden' }} grid grid-cols-1 sm:grid-cols-3 gap-4 p-4 rounded-xl bg-zinc-950/80 border border-emerald-500/30">
                    <div class="sm:col-span-2">
                        <label for="organization_name" class="block text-xs font-semibold text-zinc-200 mb-1.5">Nombre de la organización</label>
                        <input id="organization_name"
                               name="organization_name"
                               type="text"
                               value="{{ old('organization_name') }}"
                               placeholder="Ej. Financiera Horizonte"
                               class="w-full min-h-[44px] px-3.5 rounded-xl bg-zinc-900 border border-zinc-700 text-sm text-zinc-100 placeholder-zinc-500 focus:outline-none focus:ring-2 focus:ring-emerald-400">
                    </div>
                    <div>
                        <label for="primary_color" class="block text-xs font-semibold text-zinc-200 mb-1.5">Color de marca</label>
                        <input id="primary_color"
                               name="primary_color"
                               type="color"
                               value="{{ old('primary_color', '#10b981') }}"
                               class="w-full h-[44px] p-1 rounded-xl bg-zinc-900 border border-zinc-700 cursor-pointer">
                    </div>
                </div>

                <div>
                    <label for="name" class="block text-xs font-semibold text-zinc-200 mb-1.5">Nombre completo</label>
                    <input id="name"
                           name="name"
                           type="text"
                           value="{{ old('name') }}"
                           required
                           autofocus
                           autocomplete="name"
                           placeholder="Ej. Valeria Castro"
                           class="w-full min-h-[44px] px-3.5 rounded-xl bg-zinc-950 border border-zinc-700 text-sm text-zinc-100 placeholder-zinc-500 focus:outline-none focus:ring-2 focus:ring-emerald-400">
                </div>

                <div>
                    <label for="email" class="block text-xs font-semibold text-zinc-200 mb-1.5">Correo electrónico</label>
                    <input id="email"
                           name="email"
                           type="email"
                           value="{{ old('email') }}"
                           required
                           autocomplete="email"
                           placeholder="valeria@correo.com"
                           class="w-full min-h-[44px] px-3.5 rounded-xl bg-zinc-950 border border-zinc-700 text-sm text-zinc-100 placeholder-zinc-500 focus:outline-none focus:ring-2 focus:ring-emerald-400">
                </div>

                {{-- Existing Tenant Selection --}}
                <div id="existing-tenant-fields" class="{{ $initialMode === 'existing' ? '' : 'hidden' }} grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="tenant_id" class="block text-xs font-semibold text-zinc-200 mb-1.5">Entidad (Tenant)</label>
                        <select id="tenant_id"
                                name="tenant_id"
                                class="w-full min-h-[44px] px-3 rounded-xl bg-zinc-950 border border-zinc-700 text-sm text-zinc-100 focus:outline-none focus:ring-2 focus:ring-emerald-400">
                            @foreach($tenants as $t)
                                <option value="{{ $t->id }}" {{ (string) old('tenant_id') === (string) $t->id ? 'selected' : '' }}>
                                    {{ $t->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="role" class="block text-xs font-semibold text-zinc-200 mb-1.5">Rol operativo</label>
                        <select id="role"
                                name="role"
                                class="w-full min-h-[44px] px-3 rounded-xl bg-zinc-950 border border-zinc-700 text-sm text-zinc-100 focus:outline-none focus:ring-2 focus:ring-emerald-400">
                            <option value="analyst" {{ old('role') === 'analyst' ? 'selected' : '' }}>Analista de Crédito</option>
                            <option value="supervisor" {{ old('role') === 'supervisor' ? 'selected' : '' }}>Supervisor</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="password" class="block text-xs font-semibold text-zinc-200 mb-1.5">Contraseña (mín. 8)</label>
                        <input id="password"
                               name="password"
                               type="password"
                               required
                               autocomplete="new-password"
                               placeholder="••••••••"
                               class="w-full min-h-[44px] px-3.5 rounded-xl bg-zinc-950 border border-zinc-700 text-sm text-zinc-100 placeholder-zinc-500 focus:outline-none focus:ring-2 focus:ring-emerald-400">
                    </div>

                    <div>
                        <label for="password_confirmation" class="block text-xs font-semibold text-zinc-200 mb-1.5">Confirmar contraseña</label>
                        <input id="password_confirmation"
                               name="password_confirmation"
                               type="password"
                               required
                               autocomplete="new-password"
                               placeholder="••••••••"
                               class="w-full min-h-[44px] px-3.5 rounded-xl bg-zinc-950 border border-zinc-700 text-sm text-zinc-100 placeholder-zinc-500 focus:outline-none focus:ring-2 focus:ring-emerald-400">
                    </div>
                </div>

                <button type="submit"
                        class="w-full min-h-[48px] px-5 rounded-xl text-sm font-bold bg-emerald-400 hover:bg-emerald-300 text-zinc-950 transition shadow-[0_0_24px_-6px_rgba(16,185,129,0.75)] cursor-pointer mt-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-300">
                    Crear Cuenta y Entrar →
                </button>
            </form>

            <div class="mt-6 pt-5 border-t border-zinc-800 text-center text-xs text-zinc-300">
                ¿Ya tienes cuenta?
                <a href="{{ route('login') }}" class="font-semibold text-emerald-300 hover:text-emerald-200 underline underline-offset-4 ml-1">
                    Iniciar sesión
                </a>
            </div>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
    function setRegisterMode(mode) {
        document.getElementById('register_mode').value = mode;
        document.getElementById('client-fields').classList.toggle('hidden', mode !== 'client');
        document.getElementById('existing-tenant-fields').classList.toggle('hidden', mode !== 'existing');
        document.getElementById('new-tenant-fields').classList.toggle('hidden', mode !== 'new_tenant');

        const activeCls = 'min-h-[40px] px-2 rounded-lg text-xs font-semibold transition cursor-pointer bg-zinc-800 text-white border border-emerald-400/50';
        const idleCls = 'min-h-[40px] px-2 rounded-lg text-xs font-semibold transition cursor-pointer text-zinc-400 hover:text-zinc-200';

        ['client', 'existing', 'new_tenant'].forEach(m => {
            const id = m === 'new_tenant' ? 'tab-new-tenant' : 'tab-' + m;
            const btn = document.getElementById(id);
            if (btn) {
                btn.setAttribute('aria-selected', mode === m ? 'true' : 'false');
                btn.className = mode === m ? activeCls : idleCls;
            }
        });
    }
</script>
@endpush
