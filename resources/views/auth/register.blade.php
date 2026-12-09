@extends('layouts.app')

@section('title', 'Crear Cuenta — CrediFlow')

@section('full_bleed')
<section aria-labelledby="register-heading" class="relative min-h-[calc(100vh-140px)] bg-zinc-950 text-zinc-100 py-12 sm:py-16 flex items-center">
    <div class="absolute inset-0 bg-ryoku-grid pointer-events-none" aria-hidden="true"></div>
    <div class="absolute top-0 left-1/2 -translate-x-1/2 h-72 w-[560px] rounded-full bg-emerald-500/10 blur-[120px] pointer-events-none" aria-hidden="true"></div>

    <div class="relative max-w-xl w-full mx-auto px-4 sm:px-6 lg:px-8">
        <div class="ryoku-card rounded-2xl p-6 sm:p-8 shadow-2xl">
            <div class="mb-6">
                <p class="text-xs font-mono uppercase tracking-wider text-emerald-400 font-semibold">Registro de Operador</p>
                <h1 id="register-heading" class="text-2xl sm:text-3xl font-extrabold text-zinc-50 mt-1">
                    Crear Cuenta en CrediFlow
                </h1>
                <p class="text-sm text-zinc-300 mt-1.5">
                    Asocia tu usuario a una entidad financiera para gestionar solicitudes y desembolsos.
                </p>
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
                           placeholder="valeria@entidad.com"
                           class="w-full min-h-[44px] px-3.5 rounded-xl bg-zinc-950 border border-zinc-700 text-sm text-zinc-100 placeholder-zinc-500 focus:outline-none focus:ring-2 focus:ring-emerald-400">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="tenant_id" class="block text-xs font-semibold text-zinc-200 mb-1.5">Entidad (Tenant)</label>
                        <select id="tenant_id"
                                name="tenant_id"
                                required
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
                                required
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
                        class="w-full min-h-[48px] px-5 rounded-xl text-sm font-bold bg-emerald-400 hover:bg-emerald-300 text-zinc-950 transition cursor-pointer mt-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-300 focus-visible:ring-offset-2 focus-visible:ring-offset-zinc-900">
                    Crear Cuenta y Entrar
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
