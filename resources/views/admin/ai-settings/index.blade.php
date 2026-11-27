<x-admin-layout title="Pengaturan AI">
    <x-ui.page-header description="Konfigurasi koneksi ke layanan AI (Python FastAPI). Nilai dibaca dari file .env dan bersifat read-only di halaman ini." />

    <div class="grid gap-6 lg:grid-cols-3">
        {{-- Konfigurasi --}}
        <x-ui.card title="Konfigurasi saat ini" icon="settings-2" class="lg:col-span-2">
            <dl class="divide-y divide-slate-100 text-sm">
                @foreach ([
                    ['AI_DRIVER', 'Driver', $driver, $driver === 'fake' ? 'warning' : 'ai'],
                    ['AI_BASE_URL', 'Base URL', $baseUrl, null],
                    ['AI_TIMEOUT', 'Timeout', $timeout.' detik', null],
                    ['AI_API_KEY', 'API key', $maskedKey ?? 'Belum diatur', null],
                    [null, 'Retry', ($retry['times'] ?? 0).'× percobaan ulang, jeda '.($retry['sleep_ms'] ?? 0).' ms', null],
                ] as [$env, $label, $value, $badge])
                    <div class="flex flex-col gap-1 py-3 first:pt-0 last:pb-0 sm:flex-row sm:items-center sm:justify-between">
                        <dt>
                            <span class="font-medium text-slate-700">{{ $label }}</span>
                            @if ($env)<code class="ml-2 rounded bg-slate-100 px-1.5 py-0.5 font-mono text-[11px] text-slate-500">{{ $env }}</code>@endif
                        </dt>
                        <dd class="font-mono text-sm text-slate-900">
                            @if ($badge)
                                <x-ui.badge :variant="$badge" size="md" dot>{{ $value }}</x-ui.badge>
                            @else
                                {{ $value }}
                            @endif
                        </dd>
                    </div>
                @endforeach
            </dl>
        </x-ui.card>

        {{-- Tes koneksi --}}
        <div x-data="{ loading: false, result: @js(session('health')),
                             async test() {
                                 this.loading = true;
                                 try {
                                     const res = await fetch(@js(route('admin.ai-settings.test')), {
                                         method: 'POST',
                                         headers: { Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
                                     });
                                     this.result = await res.json();
                                 } catch (e) {
                                     this.result = { online: false, message: 'Permintaan gagal: ' + e.message };
                                 } finally {
                                     this.loading = false;
                                 }
                             } }">
        <x-ui.card title="Tes koneksi" icon="activity" icon-tone="success" class="h-full">
            <p class="text-sm text-slate-500">Memanggil <code class="font-mono text-xs">GET /health</code> melalui AiService dan mengukur latensi.</p>

            <form method="POST" action="{{ route('admin.ai-settings.test') }}" x-on:submit.prevent="test()" class="mt-4">
                @csrf
                <x-ui.button type="submit" variant="ai" icon="zap" class="w-full" x-bind:disabled="loading">
                    <span x-text="loading ? 'Menguji…' : 'Tes Koneksi'"></span>
                </x-ui.button>
            </form>

            <template x-if="result">
                <div class="mt-4 rounded-xl border p-4" :class="result.online ? 'border-green-200 bg-green-50' : 'border-red-200 bg-red-50'">
                    <div class="flex items-center gap-2">
                        <span class="h-2.5 w-2.5 rounded-full" :class="result.online ? 'bg-success' : 'bg-danger'"></span>
                        <span class="text-sm font-semibold" :class="result.online ? 'text-green-800' : 'text-red-800'" x-text="result.online ? 'Online' : 'Offline'"></span>
                        <span class="ml-auto text-xs font-semibold tabular-nums text-slate-600" x-show="result.latency_ms !== null && result.latency_ms !== undefined" x-text="result.latency_ms + ' ms'"></span>
                    </div>
                    <dl class="mt-3 space-y-1 text-xs text-slate-600">
                        <div x-show="result.active_model"><dt class="inline">Model aktif:</dt> <dd class="inline font-semibold" x-text="result.active_model"></dd></div>
                        <div x-show="result.service_version"><dt class="inline">Versi layanan:</dt> <dd class="inline font-semibold" x-text="result.service_version"></dd></div>
                        <div x-show="result.message"><dd x-text="result.message"></dd></div>
                    </dl>
                </div>
            </template>
        </x-ui.card>
        </div>
    </div>

    {{-- Endpoint --}}
    <x-ui.card title="Daftar endpoint" description="Didefinisikan di config/ai.php. Kontrak lengkap: docs/api-contract.md" icon="route" class="mt-6" :padding="false">
        <x-ui.table flush>
            <x-slot:head>
                <tr>
                    <th class="th">Kunci</th>
                    <th class="th">Method</th>
                    <th class="th">Path</th>
                    <th class="th">Kegunaan</th>
                </tr>
            </x-slot:head>
            @foreach ($endpoints as $key => $endpoint)
                @php
                    $methodColor = match ($endpoint['method']) {
                        'GET' => 'info',
                        'POST' => 'success',
                        'DELETE' => 'danger',
                        default => 'neutral',
                    };
                @endphp
                <tr>
                    <td class="td font-mono text-xs text-slate-700">{{ $key }}</td>
                    <td class="td"><x-ui.badge :variant="$methodColor" size="xs" class="font-mono">{{ $endpoint['method'] }}</x-ui.badge></td>
                    <td class="td whitespace-nowrap font-mono text-xs text-slate-900">{{ $endpoint['path'] }}</td>
                    <td class="td text-slate-600">{{ $endpoint['description'] ?? '—' }}</td>
                </tr>
            @endforeach
        </x-ui.table>
    </x-ui.card>

    {{-- Cara mengganti driver --}}
    <x-ui.card title="Cara mengganti driver" icon="book-marked" icon-tone="neutral" class="mt-6">
        <div class="grid gap-6 text-sm text-slate-600 md:grid-cols-2">
            <div>
                <p>Saat layanan FastAPI sudah berjalan, ubah variabel berikut di file <code class="font-mono text-xs">.env</code>:</p>
                <pre class="mt-3 overflow-x-auto rounded-lg bg-slate-900 p-4 font-mono text-xs leading-relaxed text-slate-100">AI_DRIVER=fastapi
AI_BASE_URL=http://localhost:8001
AI_API_KEY=isi-token-rahasia
AI_TIMEOUT=60</pre>
            </div>
            <div>
                <p>Lalu bersihkan cache konfigurasi dan jalankan ulang queue worker:</p>
                <pre class="mt-3 overflow-x-auto rounded-lg bg-slate-900 p-4 font-mono text-xs leading-relaxed text-slate-100">php artisan config:clear
php artisan queue:restart</pre>
                <ul class="mt-4 space-y-1.5">
                    <li class="flex gap-2">@svg('lucide-circle-check', 'mt-0.5 h-4 w-4 shrink-0 text-success') <span><b>fake</b>: data dummy, tidak butuh server AI.</span></li>
                    <li class="flex gap-2">@svg('lucide-circle-check', 'mt-0.5 h-4 w-4 shrink-0 text-success') <span><b>fastapi</b>: memanggil layanan Python sesuai <code class="font-mono text-xs">docs/api-contract.md</code>.</span></li>
                </ul>
            </div>
        </div>
    </x-ui.card>
</x-admin-layout>
