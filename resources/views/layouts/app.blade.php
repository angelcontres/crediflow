<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'CrediFlow — Motor Multi-Tenant de Microcréditos')</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 text-slate-900 min-h-screen flex flex-col">
@php
    $accentColor = $currentTenant?->primary_color ?? '#0f766e';
@endphp

<header class="bg-white border-b border-slate-200 sticky top-0 z-30" style="border-top: 4px solid {{ $accentColor }}">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
        <div class="flex items-center gap-4">
            <a href="{{ route('portal') }}" class="flex items-center gap-2 font-bold text-lg tracking-tight text-slate-900">
                <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-white text-sm font-extrabold"
                      style="background-color: {{ $accentColor }}">CF</span>
                <span>CrediFlow</span>
            </a>

            @if(isset($currentTenant))
                <span class="text-slate-300">/</span>
                <div class="flex items-center gap-2">
                    <span class="inline-block h-2.5 w-2.5 rounded-full" style="background-color: {{ $accentColor }}"></span>
                    <a href="{{ route('tenant.dashboard', $currentTenant) }}" class="font-semibold text-sm text-slate-800 hover:underline">
                        {{ $currentTenant->name }}
                    </a>
                    <span class="hidden sm:inline-block text-xs px-2 py-0.5 rounded bg-slate-100 text-slate-600 font-mono">
                        {{ $currentTenant->slug }}
                    </span>
                </div>
            @endif
        </div>

        <div class="flex items-center gap-3">
            @if(isset($allTenants) && $allTenants->isNotEmpty())
                <div class="relative">
                    <label for="tenant-switcher" class="sr-only">Cambiar Tenant</label>
                    <select id="tenant-switcher"
                            onchange="if (this.value) window.location.href = this.value"
                            class="text-sm rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-slate-700 focus:outline-none focus:ring-2 focus:ring-slate-400">
                        <option value="{{ route('portal') }}">Todos los Tenants...</option>
                        @foreach($allTenants as $item)
                            <option value="{{ route('tenant.dashboard', $item) }}"
                                {{ isset($currentTenant) && $currentTenant->id === $item->id ? 'selected' : '' }}>
                                {{ $item->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif

            <a href="/api/v1/health" target="_blank"
               class="hidden sm:inline-flex items-center gap-1.5 text-xs font-medium px-2.5 py-1.5 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-100">
                <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                API Health
            </a>
        </div>
    </div>
</header>

<main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8">
    @if(session('success'))
        <div id="flash-success" class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 flex items-center justify-between gap-3">
            <div class="flex items-center gap-2.5">
                <span class="inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-emerald-600 text-white text-xs font-bold">✓</span>
                <span>{{ session('success') }}</span>
            </div>
            <button type="button" onclick="document.getElementById('flash-success').remove()"
                    class="text-emerald-600 hover:text-emerald-900 font-bold text-base leading-none px-1" aria-label="Cerrar">×</button>
        </div>
    @endif

    @if($errors->any())
        <div class="mb-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
            <p class="font-semibold mb-1">Revisa los siguientes errores:</p>
            <ul class="list-disc list-inside space-y-0.5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @yield('content')
</main>

<footer class="bg-white border-t border-slate-200 py-4 text-xs text-slate-500">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-wrap items-center justify-between gap-2">
        <div>
            CrediFlow · Arquitectura Multi-Tenant en Laravel 13 + PostgreSQL 16 (Docker)
        </div>
        <div class="flex items-center gap-3 font-mono">
            @php
                $renderLatencyMs = isset($requestStartedAt)
                    ? round((microtime(true) - $requestStartedAt) * 1000, 2)
                    : null;
            @endphp
            @if($renderLatencyMs !== null)
                <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700">
                    Latencia backend: {{ $renderLatencyMs }} ms
                </span>
            @endif
            <span>PHP {{ PHP_VERSION }}</span>
        </div>
    </div>
</footer>
</body>
</html>
