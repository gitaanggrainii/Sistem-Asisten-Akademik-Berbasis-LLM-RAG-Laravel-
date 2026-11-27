<x-admin-layout :title="'Training Job #'.$job->id">
    @php
        $params = $job->parameters ?? [];
        $paramLabels = [
            'scope' => ['Cakupan data', fn ($v) => $v === 'courses' ? 'Mata kuliah tertentu' : 'Semua dokumen siap'],
            'embedding_model' => ['Embedding model', fn ($v) => $v],
            'chunk_size' => ['Chunk size', fn ($v) => number_format((int) $v, 0, ',', '.').' karakter'],
            'chunk_overlap' => ['Chunk overlap', fn ($v) => number_format((int) $v, 0, ',', '.').' karakter'],
            'document_ids' => ['Jumlah dokumen', fn ($v) => count((array) $v).' dokumen'],
            'notes' => ['Catatan', fn ($v) => $v ?: '—'],
        ];
    @endphp

    <div class="mb-5">
        <a href="{{ route('admin.training.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 hover:text-slate-700">
            @svg('lucide-arrow-left', 'h-4 w-4') Kembali ke Retrain Model
        </a>
    </div>

    <div class="grid gap-6 lg:grid-cols-3"
         x-data="{ job: @js(['status' => $job->status->value, 'is_active' => $job->status->isActive(), 'progress' => $job->progress, 'message' => $job->message]),
                   timer: null,
                   init() { if (this.job.is_active) this.timer = setInterval(() => this.poll(), 5000) },
                   async poll() {
                       const res = await fetch(@js(route('admin.training.status', $job)), { headers: { Accept: 'application/json' } });
                       const data = await res.json();
                       this.job = { ...this.job, ...data };
                       if (! data.is_active) { clearInterval(this.timer); window.location.reload(); }
                   } }">
        <div class="space-y-6 lg:col-span-2">
            <x-ui.card>
                <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <x-ui.badge :variant="$job->status->badge()" dot size="md">{{ $job->status->label() }}</x-ui.badge>
                            <x-ui.badge variant="neutral" size="md">{{ $job->type->label() }}</x-ui.badge>
                        </div>
                        <h2 class="mt-3 text-xl font-bold text-slate-900">Training Job #{{ $job->id }}</h2>
                        <p class="mt-1 text-sm text-slate-500">Dimulai oleh {{ $job->triggeredBy?->name ?? '—' }} · {{ $job->created_at->translatedFormat('d F Y, H.i') }}</p>
                    </div>
                    @if ($job->status->isActive())
                        <form method="POST" action="{{ route('admin.training.cancel', $job) }}" x-on:submit="if (! confirm('Batalkan job ini?')) $event.preventDefault()">
                            @csrf
                            <x-ui.button type="submit" variant="danger-soft" icon="ban">Batalkan</x-ui.button>
                        </form>
                    @endif
                </div>

                <div class="mt-6">
                    <div class="mb-1.5 flex justify-between text-sm">
                        <span class="font-medium text-slate-700">Progres</span>
                        <span class="font-semibold tabular-nums text-slate-900" x-text="job.progress + '%'">{{ $job->progress }}%</span>
                    </div>
                    <div class="h-2.5 overflow-hidden rounded-full bg-slate-100">
                        <div @class(['h-2.5 rounded-full transition-all duration-700', 'bg-danger' => $job->status === \App\Enums\TrainingStatus::Gagal, 'bg-success' => $job->status === \App\Enums\TrainingStatus::Berhasil, 'bg-primary-600' => ! in_array($job->status, [\App\Enums\TrainingStatus::Gagal, \App\Enums\TrainingStatus::Berhasil])])
                             :style="`width: ${job.progress}%`" style="width: {{ $job->progress }}%"></div>
                    </div>
                </div>

                <dl class="mt-6 grid gap-4 border-t border-slate-100 pt-5 text-sm sm:grid-cols-4">
                    <div><dt class="text-slate-500">Mulai</dt><dd class="mt-0.5 font-medium text-slate-900">{{ $job->started_at?->translatedFormat('d M, H.i.s') ?? '—' }}</dd></div>
                    <div><dt class="text-slate-500">Selesai</dt><dd class="mt-0.5 font-medium text-slate-900">{{ $job->finished_at?->translatedFormat('d M, H.i.s') ?? '—' }}</dd></div>
                    <div><dt class="text-slate-500">Durasi</dt><dd class="mt-0.5 font-medium text-slate-900">{{ $job->duration_label ?? '—' }}</dd></div>
                    <div><dt class="text-slate-500">External job ID</dt><dd class="mt-0.5 truncate font-mono text-xs text-slate-700" title="{{ $job->external_job_id }}">{{ $job->external_job_id ?? '—' }}</dd></div>
                </dl>
            </x-ui.card>

            <x-ui.card title="Pesan / log" icon="terminal" icon-tone="neutral">
                <pre class="scrollbar-thin overflow-x-auto whitespace-pre-wrap rounded-lg bg-slate-900 p-4 font-mono text-xs leading-relaxed text-slate-100"><span class="text-slate-500">[{{ $job->status->value }}]</span> <span x-text="job.message">{{ $job->message ?? 'Belum ada pesan dari layanan AI.' }}</span></pre>
            </x-ui.card>

            <x-ui.card title="Parameter" icon="sliders-horizontal" icon-tone="neutral">
                <dl class="divide-y divide-slate-100 text-sm">
                    @foreach ($paramLabels as $key => [$label, $format])
                        @if (array_key_exists($key, $params))
                            <div class="flex flex-col gap-1 py-2.5 first:pt-0 sm:flex-row sm:justify-between">
                                <dt class="text-slate-500">{{ $label }}</dt>
                                <dd class="break-all font-medium text-slate-900 sm:text-right">{{ $format($params[$key]) }}</dd>
                            </div>
                        @endif
                    @endforeach
                    @if ($courses->isNotEmpty())
                        <div class="py-2.5">
                            <dt class="text-slate-500">Mata kuliah</dt>
                            <dd class="mt-2 flex flex-wrap gap-1.5">
                                @foreach ($courses as $course)
                                    <x-ui.course-label :course="$course" />
                                @endforeach
                            </dd>
                        </div>
                    @endif
                </dl>
            </x-ui.card>
        </div>

        <div class="space-y-6">
            <x-ui.card title="Versi model dihasilkan" icon="package" icon-tone="ai">
                @if ($job->aiModelVersion)
                    <p class="text-2xl font-bold text-slate-900">{{ $job->aiModelVersion->version }}</p>
                    <dl class="mt-3 space-y-2 text-xs">
                        <div><dt class="text-slate-400">Embedding</dt><dd class="break-all font-mono text-slate-700">{{ $job->aiModelVersion->embedding_model }}</dd></div>
                        <div><dt class="text-slate-400">LLM</dt><dd class="break-all font-mono text-slate-700">{{ $job->aiModelVersion->llm_model }}</dd></div>
                    </dl>
                    <div class="mt-4">
                        @if ($job->aiModelVersion->is_active)
                            <x-ui.badge variant="success" dot size="md">Versi ini sedang aktif</x-ui.badge>
                        @else
                            <form method="POST" action="{{ route('admin.training.models.activate', $job->aiModelVersion) }}"
                                  x-on:submit="if (! confirm('Aktifkan versi ini? Semua chat akan memakai versi ini.')) $event.preventDefault()">
                                @csrf
                                <x-ui.button type="submit" variant="ai" icon="power" class="w-full">Aktifkan Versi Ini</x-ui.button>
                            </form>
                        @endif
                    </div>
                @elseif ($job->status->isActive())
                    <p class="text-sm text-slate-500">Versi model akan muncul setelah job berhasil.</p>
                @else
                    <p class="text-sm text-slate-500">Job ini tidak menghasilkan versi model baru.</p>
                @endif
            </x-ui.card>
        </div>
    </div>
</x-admin-layout>
