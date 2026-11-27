<x-admin-layout title="Dashboard">
    <x-ui.page-header description="Ringkasan penggunaan aplikasi dan kondisi layanan AI." />

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-ui.stat-card label="Total mahasiswa" :value="number_format($stats['students'], 0, ',', '.')" icon="users" tone="primary" />
        <x-ui.stat-card label="Mahasiswa aktif" :value="number_format($stats['active_students'], 0, ',', '.')" icon="user-check" tone="success"
                        :hint="$stats['students'] ? round($stats['active_students'] / $stats['students'] * 100).'% dari total' : null" />
        <x-ui.stat-card label="Total dokumen" :value="number_format($stats['documents'], 0, ',', '.')" icon="file-text" tone="accent" />
        <x-ui.stat-card label="Total sesi chat" :value="number_format($stats['chat_sessions'], 0, ',', '.')" icon="messages-square" tone="ai" />
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        {{-- Status layanan AI --}}
        <x-ui.card title="Status Layanan AI" icon="activity" :icon-tone="$health->online ? 'success' : 'danger'">
            <x-slot:actions>
                <x-ui.button :href="route('admin.ai-settings.index')" variant="ghost" size="sm" icon="settings" aria-label="Pengaturan AI" />
            </x-slot:actions>

            <div class="flex items-center gap-3">
                <span class="relative flex h-3 w-3">
                    @if ($health->online)
                        <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-success opacity-60"></span>
                    @endif
                    <span @class(['relative inline-flex h-3 w-3 rounded-full', 'bg-success' => $health->online, 'bg-danger' => ! $health->online])></span>
                </span>
                <span @class(['text-lg font-bold', 'text-success' => $health->online, 'text-danger' => ! $health->online])>{{ $health->online ? 'Online' : 'Offline' }}</span>
                <x-ui.badge :variant="config('ai.driver') === 'fake' ? 'warning' : 'neutral'" class="ml-auto">driver: {{ config('ai.driver') }}</x-ui.badge>
            </div>

            <dl class="mt-5 space-y-3 text-sm">
                <div class="flex justify-between gap-3">
                    <dt class="text-slate-500">Versi model aktif</dt>
                    <dd class="font-semibold text-slate-900">{{ $health->activeModel ?? $activeModel?->version ?? '—' }}</dd>
                </div>
                <div class="flex justify-between gap-3">
                    <dt class="text-slate-500">Latensi</dt>
                    <dd class="font-semibold tabular-nums text-slate-900">{{ $health->latencyMs !== null ? $health->latencyMs.' ms' : '—' }}</dd>
                </div>
                @if ($activeModel)
                    <div class="flex justify-between gap-3">
                        <dt class="text-slate-500">LLM</dt>
                        <dd class="truncate font-medium text-slate-700" title="{{ $activeModel->llm_model }}">{{ $activeModel->llm_model }}</dd>
                    </div>
                @endif
                <div class="flex justify-between gap-3">
                    <dt class="text-slate-500">Dicek</dt>
                    <dd class="text-slate-700">{{ $health->checkedAt?->translatedFormat('H.i.s') ?? '—' }}</dd>
                </div>
            </dl>

            @unless ($health->online)
                <x-ui.alert variant="danger" class="mt-4">{{ $health->message }}</x-ui.alert>
            @endunless

            @if (! empty($health->components))
                <div class="mt-4 flex flex-wrap gap-1.5 border-t border-slate-100 pt-4">
                    @foreach ($health->components as $name => $state)
                        <x-ui.badge :variant="$state === 'ok' ? 'success' : 'danger'" size="xs" dot>{{ $name }}</x-ui.badge>
                    @endforeach
                </div>
            @endif
        </x-ui.card>

        {{-- Grafik dokumen per minggu --}}
        <x-ui.card title="Dokumen diunggah per minggu" description="8 minggu terakhir" icon="bar-chart-3" class="lg:col-span-2">
            <div class="h-64">
                <canvas id="uploads-chart" aria-label="Grafik jumlah dokumen diunggah per minggu" role="img"></canvas>
            </div>
            <noscript>
                <ul class="text-sm">
                    @foreach ($chart as $point)<li>{{ $point['label'] }}: {{ $point['total'] }}</li>@endforeach
                </ul>
            </noscript>
        </x-ui.card>
    </div>

    {{-- Training job terakhir --}}
    <x-ui.card title="Training job terakhir" icon="brain" class="mt-6" :padding="false">
        <x-slot:actions>
            <x-ui.button :href="route('admin.training.index')" variant="ghost" size="sm" icon-right="arrow-right">Retrain Model</x-ui.button>
        </x-slot:actions>

        @if ($recentJobs->isEmpty())
            <x-ui.empty-state compact icon="brain" title="Belum ada training job" description="Mulai reindex untuk membangun knowledge base dari dokumen mahasiswa.">
                <x-ui.button :href="route('admin.training.index')" size="sm" icon="play">Mulai Training</x-ui.button>
            </x-ui.empty-state>
        @else
            <x-ui.table flush>
                <x-slot:head>
                    <tr>
                        <th class="th">ID</th>
                        <th class="th">Jenis</th>
                        <th class="th">Status</th>
                        <th class="th">Progres</th>
                        <th class="th">Dimulai</th>
                        <th class="th">Versi</th>
                    </tr>
                </x-slot:head>
                @foreach ($recentJobs as $job)
                    <tr class="hover:bg-slate-50/60">
                        <td class="td"><a href="{{ route('admin.training.show', $job) }}" class="font-semibold text-primary-600 hover:underline">#{{ $job->id }}</a></td>
                        <td class="td whitespace-nowrap">{{ $job->type->label() }}</td>
                        <td class="td"><x-ui.badge :variant="$job->status->badge()" dot>{{ $job->status->label() }}</x-ui.badge></td>
                        <td class="td w-40"><x-ui.progress :value="$job->progress" :color="$job->status === \App\Enums\TrainingStatus::Gagal ? 'bg-danger' : 'bg-primary-600'" label /></td>
                        <td class="td whitespace-nowrap text-slate-600">{{ $job->started_at?->translatedFormat('d M, H.i') ?? '—' }}</td>
                        <td class="td">{{ $job->aiModelVersion?->version ?? '—' }}</td>
                    </tr>
                @endforeach
            </x-ui.table>
        @endif
    </x-ui.card>

    @push('scripts')
        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const el = document.getElementById('uploads-chart');
                if (!el || typeof Chart === 'undefined') return;
                const data = @js($chart);
                new Chart(el, {
                    type: 'bar',
                    data: {
                        labels: data.map((d) => d.label),
                        datasets: [{
                            label: 'Dokumen',
                            data: data.map((d) => d.total),
                            backgroundColor: '#6366F1',
                            hoverBackgroundColor: '#4F46E5',
                            borderRadius: 6,
                            maxBarThickness: 36,
                        }],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { display: false } },
                        scales: {
                            x: { grid: { display: false }, ticks: { color: '#64748B', font: { family: 'Plus Jakarta Sans' } } },
                            y: { beginAtZero: true, ticks: { precision: 0, color: '#64748B' }, grid: { color: '#F1F5F9' } },
                        },
                    },
                });
            });
        </script>
    @endpush
</x-admin-layout>
