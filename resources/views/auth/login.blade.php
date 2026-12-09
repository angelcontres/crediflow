@extends('layouts.app')

@section('title', 'Iniciar Sesión — CrediFlow')

@section('full_bleed')
<section aria-labelledby="login-heading" class="relative min-h-[calc(100vh-140px)] bg-zinc-950 text-zinc-100 py-12 sm:py-16 flex items-center">
    <div class="absolute inset-0 bg-ryoku-grid pointer-events-none" aria-hidden="true"></div>
    <div class="absolute top-0 left-1/2 -translate-x-1/2 h-72 w-[560px] rounded-full bg-emerald-500/10 blur-[120px] pointer-events-none" aria-hidden="true"></div>

    <div class="relative max-w-5xl w-full mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            {{-- Login Form Card --}}
            <div class="lg:col-span-7 ryoku-card rounded-2xl p-6 sm:p-8 shadow-2xl">
                <div class="mb-6">
                    <p class="text-xs font-mono uppercase tracking-wider text-emerald-400 font-semibold">Acceso al Workspace</p>
                    <h1 id="login-heading" class="text-2xl sm:text-3xl font-extrabold text-zinc-50 mt-1">
                        Iniciar Sesión
                    </h1>
                    <p class="text-sm text-zinc-300 mt-1.5">
                        Ingresa tus credenciales para acceder al panel de tu entidad financiera.
                    </p>
                </div>

                @if($errors->any())
                    <div role="alert" class="mb-6 rounded-xl border border-rose-500/40 bg-rose-950/60 px-4 py-3 text-sm text-rose-200">
                        <p class="font-semibold mb-1">No se pudo iniciar sesión:</p>
                        <ul class="list-disc list-inside space-y-0.5 text-xs">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form id="login-form" method="POST" action="{{ route('login.attempt') }}" class="space-y-5">
                    @csrf

                    <div>
                        <label for="email" class="block text-xs font-semibold text-zinc-200 mb-2">
                            Correo electrónico
                        </label>
                        <input id="email"
                               name="email"
                               type="email"
                               value="{{ old('email') }}"
                               required
                               autofocus
                               autocomplete="email"
                               placeholder="admin@fintech-rayo.test"
                               class="w-full min-h-[44px] px-3.5 rounded-xl bg-zinc-950 border border-zinc-700 text-sm text-zinc-100 placeholder-zinc-500 focus:outline-none focus:ring-2 focus:ring-emerald-400 focus:border-emerald-400">
                    </div>

                    <div>
                        <label for="password" class="block text-xs font-semibold text-zinc-200 mb-2">
                            Contraseña
                        </label>
                        <input id="password"
                               name="password"
                               type="password"
                               required
                               autocomplete="current-password"
                               placeholder="••••••••"
                               class="w-full min-h-[44px] px-3.5 rounded-xl bg-zinc-950 border border-zinc-700 text-sm text-zinc-100 placeholder-zinc-500 focus:outline-none focus:ring-2 focus:ring-emerald-400 focus:border-emerald-400">
                    </div>

                    <div class="flex items-center justify-between gap-4">
                        <label for="remember" class="inline-flex items-center gap-2.5 text-xs text-zinc-300 cursor-pointer min-h-[36px]">
                            <input id="remember"
                                   name="remember"
                                   type="checkbox"
                                   class="h-4 w-4 rounded border-zinc-700 bg-zinc-950 accent-emerald-400 focus:ring-2 focus:ring-emerald-400">
                            <span>Mantener sesión iniciada</span>
                        </label>
                        <a href="{{ route('portal') }}" class="text-xs font-medium text-zinc-400 hover:text-zinc-200 underline underline-offset-4">
                            Volver al inicio
                        </a>
                    </div>

                    <button type="submit"
                            class="w-full min-h-[48px] px-5 rounded-xl text-sm font-bold bg-emerald-400 hover:bg-emerald-300 text-zinc-950 transition cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-300 focus-visible:ring-offset-2 focus-visible:ring-offset-zinc-900">
                        Entrar al Workspace
                    </button>
                </form>

                <div class="mt-6 pt-6 border-t border-zinc-800 text-center text-xs text-zinc-300">
                    ¿No tienes una cuenta?
                    <a href="{{ route('register') }}" class="font-semibold text-emerald-300 hover:text-emerald-200 underline underline-offset-4 ml-1">
                        Crear cuenta nueva
                    </a>
                </div>
            </div>

            {{-- Demo Quick-Access Panel --}}
            <aside aria-labelledby="demo-heading" class="lg:col-span-5 ryoku-card rounded-2xl p-6 shadow-xl">
                <div class="pb-4 border-b border-zinc-800">
                    <span class="text-[11px] font-mono uppercase tracking-wider text-emerald-400 font-semibold">Entorno Demo</span>
                    <h2 id="demo-heading" class="text-lg font-bold text-zinc-50 mt-1">Acceso Rápido por Entidad</h2>
                    <p class="text-xs text-zinc-300 mt-1 leading-relaxed">
                        Haz clic en cualquier cuenta de prueba para autocompletar e ingresar (contraseña: <code class="font-mono text-emerald-300">password</code>).
                    </p>
                </div>

                <div class="mt-4 space-y-2.5">
                    @foreach($tenants as $t)
                        <button type="button"
                                onclick="quickFillLogin('admin@{{ $t->slug }}.test', 'password')"
                                class="w-full text-left flex items-center justify-between gap-3 min-h-[48px] p-3 rounded-xl bg-zinc-950/80 hover:bg-zinc-800/80 border border-zinc-800 hover:border-emerald-500/40 transition cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-400">
                            <div class="flex items-center gap-3 min-w-0">
                                <span class="h-8 w-8 rounded-lg flex items-center justify-center text-white text-xs font-bold shrink-0"
                                      style="background-color: {{ $t->primary_color }}" aria-hidden="true">
                                    {{ strtoupper(substr($t->name, 0, 2)) }}
                                </span>
                                <div class="min-w-0">
                                    <div class="text-xs font-bold text-zinc-100 truncate">Admin {{ $t->name }}</div>
                                    <div class="text-[11px] font-mono text-zinc-400 truncate">admin@{{ $t->slug }}.test</div>
                                </div>
                            </div>
                            <span class="text-xs font-mono text-emerald-300 shrink-0">Entrar →</span>
                        </button>
                    @endforeach
                </div>
            </aside>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
    function quickFillLogin(email, password) {
        const emailEl = document.getElementById('email');
        const passEl = document.getElementById('password');
        const form = document.getElementById('login-form');
        if (!emailEl || !passEl || !form) return;
        emailEl.value = email;
        passEl.value = password;
        form.submit();
    }
</script>
@endpush
