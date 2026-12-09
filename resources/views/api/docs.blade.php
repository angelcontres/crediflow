@extends('layouts.app')

@section('title', 'API Docs & Playground — CrediFlow')

@section('full_bleed')
<section class="relative min-h-[calc(100vh-140px)] bg-[#050609] text-zinc-100 py-10 sm:py-14">
    <div class="absolute inset-0 bg-ryoku-grid pointer-events-none" aria-hidden="true"></div>
    <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
            <div>
                <p class="text-xs font-mono uppercase tracking-wider text-emerald-400 font-semibold">OPENAPI 3.0 · SANCTUM + RBAC</p>
                <h1 class="text-3xl sm:text-4xl font-extrabold text-zinc-50 mt-1">CrediFlow API Playground</h1>
                <p class="text-sm text-zinc-400 mt-1.5 max-w-2xl">
                    Obtén un Bearer token en 1 clic y prueba en vivo todos los endpoints REST `/api/v1/*` sin necesidad de Postman.
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('api.openapi') }}" target="_blank"
                   class="inline-flex items-center min-h-[42px] px-4 rounded-xl text-xs font-mono font-semibold bg-zinc-900 hover:bg-zinc-800 text-zinc-200 border border-zinc-700 transition">
                    Descargar openapi.json ↗
                </a>
                <a href="{{ route('portal') }}"
                   class="inline-flex items-center min-h-[42px] px-4 rounded-xl text-xs font-semibold bg-zinc-950 hover:bg-zinc-900 text-zinc-300 border border-zinc-800 transition">
                    ← Volver al inicio
                </a>
            </div>
        </div>

        {{-- 1-Click Sanctum Token Generator --}}
        <div class="ryoku-card rounded-2xl p-6 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <div class="text-xs font-mono text-emerald-400 font-semibold">PASO 1 · AUTENTICACIÓN BEARER (SANCTUM)</div>
                    <p class="text-xs text-zinc-400 mt-0.5">Genera un token real contra `/api/v1/auth/login` para inyectarlo automáticamente en las pruebas.</p>
                </div>
                <span id="pg-auth-badge" class="px-2.5 py-1 rounded-lg text-[11px] font-mono bg-zinc-900 text-zinc-400 border border-zinc-800">Sin token activo</span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                <div class="md:col-span-4">
                    <label class="block text-[11px] font-mono text-zinc-400 mb-1">Email</label>
                    <input id="pg-email" type="email" value="admin@fintech-rayo.test" class="w-full min-h-[42px] px-3 rounded-xl bg-zinc-950 border border-zinc-700 text-xs font-mono text-zinc-100">
                </div>
                <div class="md:col-span-3">
                    <label class="block text-[11px] font-mono text-zinc-400 mb-1">Password</label>
                    <input id="pg-pass" type="password" value="password" class="w-full min-h-[42px] px-3 rounded-xl bg-zinc-950 border border-zinc-700 text-xs font-mono text-zinc-100">
                </div>
                <div class="md:col-span-2">
                    <button type="button" onclick="pgLogin()" class="w-full min-h-[42px] px-4 rounded-xl text-xs font-bold bg-emerald-400 hover:bg-emerald-300 text-zinc-950 transition cursor-pointer">
                        Obtener Token
                    </button>
                </div>
                <div class="md:col-span-3">
                    <label class="block text-[11px] font-mono text-zinc-400 mb-1">Bearer Token Activo</label>
                    <input id="pg-token" type="text" placeholder="Pega o genera un token..." class="w-full min-h-[42px] px-3 rounded-xl bg-zinc-950 border border-zinc-700 text-xs font-mono text-emerald-300">
                </div>
            </div>
        </div>

        {{-- Interactive Endpoint Explorer + Live Runner --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <div class="lg:col-span-5 ryoku-card rounded-2xl p-5 space-y-2.5">
                <div class="text-xs font-mono uppercase tracking-wider text-zinc-400 pb-2 border-b border-zinc-800">Catálogo de Endpoints</div>
                @php
                    $endpoints = [
                        ['m' => 'GET',  'p' => '/api/v1/health', 'd' => 'Healthcheck + latencia PostgreSQL', 'b' => ''],
                        ['m' => 'GET',  'p' => '/api/v1/tenants', 'd' => 'Entidades activas (público)', 'b' => ''],
                        ['m' => 'GET',  'p' => '/api/v1/auth/me', 'd' => 'Usuario + tenant del token', 'b' => ''],
                        ['m' => 'GET',  'p' => '/api/v1/metrics', 'd' => 'KPIs cacheados del tenant', 'b' => ''],
                        ['m' => 'GET',  'p' => '/api/v1/applications', 'd' => 'Listar solicitudes (aisladas)', 'b' => ''],
                        ['m' => 'GET',  'p' => '/api/v1/products', 'd' => 'Catálogo de productos', 'b' => ''],
                        ['m' => 'GET',  'p' => '/api/v1/applicants', 'd' => 'Listar clientes del tenant', 'b' => ''],
                        ['m' => 'GET',  'p' => '/api/v1/users', 'd' => 'Listar equipo (RBAC: Admin)', 'b' => ''],
                        ['m' => 'POST', 'p' => '/api/v1/applications/1/payments', 'd' => 'Registrar pago de cuota', 'b' => '{"payment_method":"transferencia"}'],
                    ];
                @endphp
                @foreach($endpoints as $ep)
                    <button type="button"
                            onclick='selectEndpoint(@json($ep))'
                            class="w-full text-left p-3 rounded-xl bg-zinc-950/90 hover:bg-zinc-900 border border-zinc-800 hover:border-emerald-500/40 transition cursor-pointer flex items-center justify-between gap-2">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2 font-mono text-xs">
                                <span class="px-1.5 py-0.5 rounded text-[10px] font-bold {{ $ep['m'] === 'GET' ? 'bg-sky-500/20 text-sky-300' : 'bg-emerald-500/20 text-emerald-300' }}">{{ $ep['m'] }}</span>
                                <span class="text-zinc-100 truncate">{{ $ep['p'] }}</span>
                            </div>
                            <div class="text-[11px] text-zinc-400 mt-1">{{ $ep['d'] }}</div>
                        </div>
                        <span class="text-zinc-500 text-xs">→</span>
                    </button>
                @endforeach
            </div>

            <div class="lg:col-span-7 ryoku-card rounded-2xl p-6 space-y-4">
                <div class="text-xs font-mono uppercase tracking-wider text-emerald-400">PASO 2 · EJECUTAR REQUEST EN VIVO</div>

                <div class="flex flex-wrap sm:flex-nowrap gap-2">
                    <select id="pg-method" class="min-h-[42px] px-3 rounded-xl bg-zinc-950 border border-zinc-700 text-xs font-mono font-bold text-emerald-300">
                        <option>GET</option>
                        <option>POST</option>
                        <option>PUT</option>
                        <option>DELETE</option>
                    </select>
                    <input id="pg-path" type="text" value="/api/v1/applications" class="flex-1 min-h-[42px] px-3.5 rounded-xl bg-zinc-950 border border-zinc-700 text-xs font-mono text-zinc-100">
                    <button type="button" onclick="pgExecute()" class="min-h-[42px] px-5 rounded-xl text-xs font-bold bg-emerald-400 hover:bg-emerald-300 text-zinc-950 transition cursor-pointer">
                        Ejecutar →
                    </button>
                </div>

                <div>
                    <label class="block text-[11px] font-mono text-zinc-400 mb-1">JSON Body (para POST / PUT)</label>
                    <textarea id="pg-body" rows="3" placeholder='{"key":"value"}' class="w-full p-3 rounded-xl bg-zinc-950 border border-zinc-700 text-xs font-mono text-zinc-200"></textarea>
                </div>

                <div class="rounded-xl bg-black/70 border border-zinc-800 overflow-hidden">
                    <div class="px-4 py-2 border-b border-zinc-800 flex items-center justify-between text-[11px] font-mono">
                        <span class="text-zinc-400">RESPUESTA JSON</span>
                        <span id="pg-status" class="text-zinc-500">Esperando ejecución...</span>
                    </div>
                    <pre id="pg-output" class="p-4 text-xs font-mono text-emerald-300 overflow-x-auto max-h-96">// Haz clic en "Obtener Token" y luego en "Ejecutar →" para probar la API en vivo.</pre>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
    function selectEndpoint(ep) {
        document.getElementById('pg-method').value = ep.m;
        document.getElementById('pg-path').value = ep.p;
        document.getElementById('pg-body').value = ep.b || '';
    }

    async function pgLogin() {
        const email = document.getElementById('pg-email').value;
        const password = document.getElementById('pg-pass').value;
        const badge = document.getElementById('pg-auth-badge');
        const out = document.getElementById('pg-output');

        const res = await fetch('/api/v1/auth/login', {
            method: 'POST',
            headers: { 'Accept': 'application/json', 'Content-Type': 'application/json' },
            body: JSON.stringify({ email, password, device_name: 'api-playground' })
        });
        const data = await res.json();
        out.textContent = JSON.stringify(data, null, 2);

        if (res.ok && data.access_token) {
            document.getElementById('pg-token').value = data.access_token;
            badge.textContent = `Token activo (${data.tenant?.slug || 'user'})`;
            badge.className = 'px-2.5 py-1 rounded-lg text-[11px] font-mono bg-emerald-500/15 text-emerald-300 border border-emerald-500/35';
            if (typeof showGlobalToast === 'function') showGlobalToast('Token Sanctum emitido', 'Ya puedes probar los endpoints protegidos.', 'success');
        } else {
            badge.textContent = `Error HTTP ${res.status}`;
            badge.className = 'px-2.5 py-1 rounded-lg text-[11px] font-mono bg-rose-500/15 text-rose-300 border border-rose-500/35';
        }
    }

    async function pgExecute() {
        const method = document.getElementById('pg-method').value;
        const path = document.getElementById('pg-path').value;
        const token = document.getElementById('pg-token').value.trim();
        const rawBody = document.getElementById('pg-body').value.trim();
        const statusEl = document.getElementById('pg-status');
        const out = document.getElementById('pg-output');

        const headers = { 'Accept': 'application/json' };
        if (token) headers['Authorization'] = `Bearer ${token}`;
        const opts = { method, headers };
        if (['POST', 'PUT', 'PATCH'].includes(method) && rawBody) {
            headers['Content-Type'] = 'application/json';
            opts.body = rawBody;
        }

        const t0 = performance.now();
        try {
            const res = await fetch(path, opts);
            const ms = Math.round(performance.now() - t0);
            const text = await res.text();
            try {
                out.textContent = JSON.stringify(JSON.parse(text), null, 2);
            } catch {
                out.textContent = text;
            }
            statusEl.textContent = `HTTP ${res.status} · ${ms} ms`;
            statusEl.className = res.ok ? 'text-emerald-400 font-semibold' : 'text-rose-400 font-semibold';
        } catch (err) {
            out.textContent = '// Error de red: ' + err.message;
            statusEl.textContent = 'NETWORK ERROR';
            statusEl.className = 'text-rose-400 font-semibold';
        }
    }
</script>
@endpush
