<x-admin-layout title="Retrain Model">
    @php
        $oldType = old('type', 'reindex');
        $oldScope = old('scope', 'all');
        $oldCourses = array_map('intval', old('course_ids', []));
        $showAdvanced = $errors->hasAny(['embedding_model', 'chunk_size', 'chunk_overlap', 'notes']);
    @endphp

    <x-ui.page-header description="Bangun ulang knowledge base atau latih ulang model dari dokumen mahasiswa berstatus siap." />

    @if ($errors->any())
        <x-ui.alert variant="danger" title="Training belum bisa dimulai" class="mb-6">
            <ul class="list-disc space-y-0.5 pl-4">
                @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </x-ui.alert>
    @endif

    @if ($runningJob)
        <x-ui.alert variant="info" icon="loader-circle" title="Training job #{{ $runningJob->id }} sedang {{ strtolower($runningJob->status->label()) }}" class="mb-6">
            Job baru tidak bisa dimulai sampai job ini selesai atau dibatalkan. Progres diperbarui otomatis setiap 5 detik.
        </x-ui.alert>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        {{-- Model aktif --}}
        <div class="space-y-6">
            <x-ui.card title="Model Aktif" icon="cpu" icon-tone="ai">
                @if ($activeModel)
                    <p class="text-3xl font-bold tracking-tight text-slate-900">{{ $activeModel->version }}</p>
                    <x-ui.badge variant="success" dot class="mt-2">Aktif sejak {{ $activeModel->activated_at?->translatedFormat('d M Y') ?? '—' }}</x-ui.badge>
                    <dl class="mt-5 space-y-3 text-sm">
                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wide text-slate-400">Embedding model</dt>
                            <dd class="mt-0.5 break-all font-mono text-xs text-slate-700">{{ $activeModel->embedding_model }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wide text-slate-400">LLM model</dt>
                            <dd class="mt-0.5 break-all font-mono text-xs text-slate-700">{{ $activeModel->llm_model }}</dd>
                        </div>
                        @if ($activeModel->notes)
                            <div>
                                <dt class="text-xs font-medium uppercase tracking-wide text-slate-400">Catatan</dt>
                                <dd class="mt-0.5 text-slate-600">{{ $activeModel->notes }}</dd>
                            </div>
                        @endif
                    </dl>
                @else
                    <x-ui.empty-state compact icon="cpu" title="Belum ada model aktif" description="Jalankan training lalu aktifkan versi yang dihasilkan." />
                @endif
            </x-ui.card>

            <div class="rounded-xl border border-slate-200 bg-white p-4 text-sm shadow-sm">
                <p class="flex items-center gap-2 font-semibold text-slate-900">@svg('lucide-database', 'h-4 w-4 text-slate-400') Data tersedia</p>
                <p class="mt-1 text-slate-600"><span class="text-lg font-bold text-slate-900">{{ number_format($readyDocumentCount, 0, ',', '.') }}</span> dokumen berstatus siap dari seluruh mahasiswa.</p>
            </div>
        </div>

        {{-- Form mulai training --}}
        <div class="lg:col-span-2" x-data="trainingForm(@js(['type' => $oldType, 'scope' => $oldScope, 'courseIds' => $oldCourses, 'advanced' => $showAdvanced]))">
            <x-ui.card title="Mulai Training" description="Proses berjalan di layanan AI; halaman ini memantau progresnya." icon="play">
                <form id="training-form" method="POST" action="{{ route('admin.training.store') }}" class="space-y-6">
                    @csrf

                    {{-- Jenis --}}
                    <fieldset>
                        <legend class="form-label">Jenis training</legend>
                        <div class="grid gap-3 sm:grid-cols-2">
                            @foreach ($types as $type)
                                <label class="flex cursor-pointer gap-3 rounded-xl border p-4 transition"
                                       :class="type === @js($type->value) ? 'border-primary-500 bg-primary-50/60 ring-1 ring-primary-500' : 'border-slate-200 hover:border-slate-300'">
                                    <input type="radio" name="type" value="{{ $type->value }}" x-model="type" class="mt-0.5 h-4 w-4 border-slate-300 text-primary-600 focus:ring-primary-500">
                                    <span>
                                        <span class="flex items-center gap-2 text-sm font-semibold text-slate-900">
                                            @svg($type === \App\Enums\TrainingType::Reindex ? 'lucide-database' : 'lucide-brain', 'h-4 w-4 text-primary-600')
                                            {{ $type->label() }}
                                        </span>
                                        <span class="mt-1 block text-xs leading-relaxed text-slate-500">{{ $type->description() }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>

                    {{-- Cakupan data --}}
                    <fieldset>
                        <legend class="form-label">Cakupan data</legend>
                        <div class="flex flex-col gap-2 sm:flex-row sm:gap-6">
                            <label class="flex items-center gap-2 text-sm text-slate-700">
                                <input type="radio" name="scope" value="all" x-model="scope" class="h-4 w-4 border-slate-300 text-primary-600 focus:ring-primary-500">
                                Semua dokumen berstatus siap
                            </label>
                            <label class="flex items-center gap-2 text-sm text-slate-700">
                                <input type="radio" name="scope" value="courses" x-model="scope" class="h-4 w-4 border-slate-300 text-primary-600 focus:ring-primary-500">
                                Pilih mata kuliah tertentu
                            </label>
                        </div>

                        <div x-show="scope === 'courses'" x-cloak x-transition class="mt-3">
                            <div class="mb-2 flex items-center justify-between gap-3">
                                <input type="search" x-model="courseSearch" placeholder="Cari mata kuliah atau pemilik…" class="form-control form-control-sm max-w-xs">
                                <span class="text-xs text-slate-500"><span x-text="courseIds.length"></span> dipilih</span>
                            </div>
                            <div class="scrollbar-thin max-h-56 space-y-1 overflow-y-auto rounded-lg border border-slate-200 p-2">
                                @forelse ($courses as $course)
                                    <label class="flex items-center gap-3 rounded-md px-2 py-1.5 text-sm hover:bg-slate-50"
                                           x-show="matches(@js(strtolower($course->name.' '.$course->code.' '.$course->user?->name)))">
                                        <input type="checkbox" name="course_ids[]" value="{{ $course->id }}" x-model.number="courseIds" class="form-checkbox">
                                        <span class="h-2 w-2 shrink-0 rounded-full {{ $course->palette->solid() }}"></span>
                                        <span class="min-w-0 flex-1 truncate text-slate-700">{{ $course->name }} @if ($course->code)<span class="text-slate-400">({{ $course->code }})</span>@endif</span>
                                        <span class="shrink-0 truncate text-xs text-slate-400">{{ $course->user?->name }}</span>
                                    </label>
                                @empty
                                    <p class="px-2 py-3 text-center text-sm text-slate-500">Belum ada mata kuliah.</p>
                                @endforelse
                            </div>
                        </div>
                    </fieldset>

                    {{-- Parameter lanjutan --}}
                    <div class="rounded-xl border border-slate-200">
                        <button type="button" x-on:click="advanced = ! advanced" class="flex w-full items-center justify-between px-4 py-3 text-sm font-semibold text-slate-700">
                            <span class="flex items-center gap-2">@svg('lucide-sliders-horizontal', 'h-4 w-4 text-slate-400') Parameter lanjutan</span>
                            <span class="transition" :class="advanced && 'rotate-180'">@svg('lucide-chevron-down', 'h-4 w-4 text-slate-400')</span>
                        </button>
                        <div x-show="advanced" x-cloak x-transition class="grid gap-4 border-t border-slate-200 p-4 sm:grid-cols-2">
                            <x-ui.input label="Embedding model" name="embedding_model" :value="$defaultEmbedding" class="sm:col-span-2" required />
                            <x-ui.input label="Chunk size" name="chunk_size" type="number" min="100" max="8000" step="50" value="1000" hint="Jumlah karakter per potongan (default 1000)." required />
                            <x-ui.input label="Chunk overlap" name="chunk_overlap" type="number" min="0" max="2000" step="10" value="200" hint="Tumpang tindih antar potongan (default 200)." required />
                            <x-ui.textarea label="Catatan" name="notes" rows="2" class="sm:col-span-2" placeholder="mis. Reindex setelah upload materi UTS" />
                        </div>
                    </div>

                    <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:items-center sm:justify-between">
                        <p class="text-xs text-slate-500">Driver AI saat ini: <x-ui.badge :variant="config('ai.driver') === 'fake' ? 'warning' : 'ai'" size="xs">{{ config('ai.driver') }}</x-ui.badge></p>
                        <x-ui.button icon="play" :disabled="(bool) $runningJob" x-on:click="$dispatch('open-modal', 'training-confirm')">
                            Mulai
                        </x-ui.button>
                    </div>
                </form>
            </x-ui.card>

            {{-- Modal konfirmasi --}}
            <x-ui.modal name="training-confirm" max-width="md" title="Mulai training sekarang?" icon="play" icon-tone="warning">
                <div class="px-6 pt-4 text-sm text-slate-600">
                    <dl class="space-y-2 rounded-lg bg-slate-50 p-4">
                        <div class="flex justify-between gap-3"><dt>Jenis</dt><dd class="font-semibold text-slate-900" x-text="type === 'reindex' ? 'Reindex Knowledge Base' : 'Fine-tune'"></dd></div>
                        <div class="flex justify-between gap-3"><dt>Cakupan</dt><dd class="font-semibold text-slate-900" x-text="scope === 'all' ? 'Semua dokumen siap' : courseIds.length + ' mata kuliah'"></dd></div>
                    </dl>
                    <p class="mt-3" x-show="type === 'finetune'">Fine-tune bisa memakan waktu lama dan menggunakan GPU. Pastikan server AI siap.</p>
                    <p class="mt-3">Model aktif tidak berubah sampai kamu mengaktifkan versi baru secara manual.</p>
                </div>
                <div class="mt-6 flex justify-end gap-2 rounded-b-2xl border-t border-slate-100 bg-slate-50 px-6 py-4">
                    <x-ui.button variant="secondary" x-on:click="$dispatch('close-modal', 'training-confirm')">Batal</x-ui.button>
                    <x-ui.button type="submit" form="training-form" icon="play" x-on:click="submitting = true" x-bind:disabled="submitting">
                        <span x-text="submitting ? 'Memulai…' : 'Ya, mulai'"></span>
                    </x-ui.button>
                </div>
            </x-ui.modal>
        </div>
    </div>

    {{-- Riwayat training --}}
    <x-ui.card title="Riwayat training" icon="history" class="mt-6" :padding="false">
        @if ($jobs->isEmpty())
            <x-ui.empty-state compact icon="brain" title="Belum ada training job" description="Riwayat akan muncul setelah training pertama dijalankan." />
        @else
            <x-ui.table flush>
                <x-slot:head>
                    <tr>
                        <th class="th">ID</th>
                        <th class="th">Jenis</th>
                        <th class="th">Dimulai oleh</th>
                        <th class="th">Status</th>
                        <th class="th">Progres</th>
                        <th class="th">Mulai</th>
                        <th class="th">Selesai</th>
                        <th class="th">Durasi</th>
                        <th class="th text-right">Aksi</th>
                    </tr>
                </x-slot:head>

                @foreach ($jobs as $job)
                    <tr class="align-top hover:bg-slate-50/60"
                        x-data="trainingRow(@js([
                            'id' => $job->id,
                            'status' => $job->status->value,
                            'status_label' => $job->status->label(),
                            'status_badge' => $job->status->badge(),
                            'is_active' => $job->status->isActive(),
                            'progress' => $job->progress,
                            'message' => $job->message,
                            'finished_at' => $job->finished_at?->translatedFormat('d M Y, H.i'),
                            'duration' => $job->duration_label,
                            'model_version' => $job->aiModelVersion?->version,
                        ]), @js(route('admin.training.status', $job)))">
                        <td class="td"><a href="{{ route('admin.training.show', $job) }}" class="font-semibold text-primary-600 hover:underline">#{{ $job->id }}</a></td>
                        <td class="td whitespace-nowrap">{{ $job->type->label() }}</td>
                        <td class="td whitespace-nowrap text-slate-600">{{ $job->triggeredBy?->name ?? '—' }}</td>
                        <td class="td">
                            <span class="inline-flex shrink-0 items-center gap-1 whitespace-nowrap rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset" :class="badgeClass()">
                                <span class="h-1.5 w-1.5 rounded-full" :class="dotClass()"></span>
                                <span x-text="job.status_label">{{ $job->status->label() }}</span>
                            </span>
                        </td>
                        <td class="td min-w-[12rem]">
                            <div class="flex items-center gap-2">
                                <div class="h-1.5 w-full overflow-hidden rounded-full bg-slate-100">
                                    <div class="h-1.5 rounded-full transition-all duration-700" :class="job.status === 'gagal' ? 'bg-danger' : (job.status === 'berhasil' ? 'bg-success' : 'bg-primary-600')" :style="`width: ${job.progress}%`" style="width: {{ $job->progress }}%"></div>
                                </div>
                                <span class="w-9 shrink-0 text-right text-xs font-medium tabular-nums text-slate-600" x-text="job.progress + '%'">{{ $job->progress }}%</span>
                            </div>
                            <p class="mt-1 line-clamp-2 max-w-xs text-xs text-slate-500" x-text="job.message" :title="job.message">{{ $job->message }}</p>
                            <p x-show="error" x-cloak class="mt-1 text-xs font-medium text-danger" x-text="error"></p>
                        </td>
                        <td class="td whitespace-nowrap text-slate-600">{{ $job->started_at?->translatedFormat('d M Y, H.i') ?? '—' }}</td>
                        <td class="td whitespace-nowrap text-slate-600" x-text="job.finished_at ?? '—'">{{ $job->finished_at?->translatedFormat('d M Y, H.i') ?? '—' }}</td>
                        <td class="td whitespace-nowrap tabular-nums text-slate-600" x-text="job.duration ?? '—'">{{ $job->duration_label ?? '—' }}</td>
                        <td class="td">
                            <div class="flex justify-end gap-1">
                                <x-ui.button :href="route('admin.training.show', $job)" variant="ghost" size="xs" icon="eye">Detail</x-ui.button>
                                <template x-if="job.is_active">
                                    <div class="flex gap-1">
                                        <x-ui.button variant="ghost" size="xs" icon="refresh-cw" x-on:click="check()" x-bind:disabled="loading">Cek Status</x-ui.button>
                                        <form method="POST" action="{{ route('admin.training.cancel', $job) }}" x-on:submit="if (! confirm('Batalkan training job #{{ $job->id }}?')) $event.preventDefault()">
                                            @csrf
                                            <x-ui.button type="submit" variant="danger-soft" size="xs" icon="ban">Batalkan</x-ui.button>
                                        </form>
                                    </div>
                                </template>
                                <template x-if="! job.is_active && job.model_version && job.status === 'berhasil'">
                                    <x-ui.badge variant="ai" size="xs" icon="package"><span x-text="job.model_version"></span></x-ui.badge>
                                </template>
                            </div>
                        </td>
                    </tr>
                @endforeach

                @if ($jobs->hasPages())
                    <x-slot:footer>{{ $jobs->links() }}</x-slot:footer>
                @endif
            </x-ui.table>
        @endif
    </x-ui.card>

    {{-- Versi model --}}
    <x-ui.card title="Versi model" description="Hanya satu versi yang aktif. Mengaktifkan versi lain akan langsung dipakai untuk semua chat." icon="layers" class="mt-6" :padding="false">
        @if ($models->isEmpty())
            <x-ui.empty-state compact icon="layers" title="Belum ada versi model" />
        @else
            <x-ui.table flush>
                <x-slot:head>
                    <tr>
                        <th class="th">Versi</th>
                        <th class="th">Embedding</th>
                        <th class="th">LLM</th>
                        <th class="th">Catatan</th>
                        <th class="th">Dibuat</th>
                        <th class="th text-right">Aksi</th>
                    </tr>
                </x-slot:head>
                @foreach ($models as $model)
                    <tr @class(['bg-ai-50/40' => $model->is_active])>
                        <td class="td">
                            <span class="font-semibold text-slate-900">{{ $model->version }}</span>
                            @if ($model->is_active)<x-ui.badge variant="success" size="xs" dot class="ml-1.5">Aktif</x-ui.badge>@endif
                        </td>
                        <td class="td max-w-[14rem] truncate font-mono text-xs text-slate-600" title="{{ $model->embedding_model }}">{{ $model->embedding_model }}</td>
                        <td class="td max-w-[14rem] truncate font-mono text-xs text-slate-600" title="{{ $model->llm_model }}">{{ $model->llm_model }}</td>
                        <td class="td max-w-xs truncate text-slate-600" title="{{ $model->notes }}">{{ $model->notes ?? '—' }}</td>
                        <td class="td whitespace-nowrap text-slate-600">{{ $model->created_at->translatedFormat('d M Y') }}</td>
                        <td class="td text-right">
                            @unless ($model->is_active)
                                <form method="POST" action="{{ route('admin.training.models.activate', $model) }}"
                                      x-data x-on:submit="if (! confirm({{ Js::from('Aktifkan versi '.$model->version.'? Semua chat akan memakai versi ini.') }})) $event.preventDefault()">
                                    @csrf
                                    <x-ui.button type="submit" variant="secondary" size="xs" icon="power">Aktifkan</x-ui.button>
                                </form>
                            @else
                                <span class="text-xs text-slate-400">Sedang dipakai</span>
                            @endunless
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>
        @endif
    </x-ui.card>

    @push('scripts')
        <script>
            function trainingForm(initial) {
                return {
                    type: initial.type,
                    scope: initial.scope,
                    courseIds: initial.courseIds || [],
                    advanced: initial.advanced,
                    courseSearch: '',
                    submitting: false,
                    matches(text) {
                        return !this.courseSearch || text.includes(this.courseSearch.toLowerCase());
                    },
                };
            }

            /** Satu baris riwayat: polling status tiap 5 detik selama job aktif. */
            function trainingRow(initial, statusUrl) {
                const badges = {
                    neutral: ['bg-slate-100 text-slate-700 ring-slate-200', 'bg-slate-400'],
                    info: ['bg-blue-50 text-blue-700 ring-blue-200', 'bg-info'],
                    success: ['bg-green-50 text-green-700 ring-green-200', 'bg-success'],
                    danger: ['bg-red-50 text-red-700 ring-red-200', 'bg-danger'],
                    warning: ['bg-amber-50 text-amber-800 ring-amber-200', 'bg-warning'],
                };

                return {
                    job: initial,
                    loading: false,
                    error: null,
                    timer: null,
                    init() {
                        if (this.job.is_active) this.timer = setInterval(() => this.check(), 5000);
                    },
                    destroy() {
                        clearInterval(this.timer);
                    },
                    badgeClass() { return (badges[this.job.status_badge] || badges.neutral)[0]; },
                    dotClass() { return (badges[this.job.status_badge] || badges.neutral)[1]; },
                    async check() {
                        if (this.loading) return;
                        this.loading = true;
                        try {
                            const res = await fetch(statusUrl, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
                            const data = await res.json();
                            const wasActive = this.job.is_active;
                            this.job = { ...this.job, ...data };
                            this.error = data.error || null;
                            if (wasActive && !data.is_active) {
                                clearInterval(this.timer);
                                const ok = data.status === 'berhasil';
                                window.toast(
                                    ok ? `Training #${data.id} selesai${data.model_version ? ' — versi ' + data.model_version + ' siap diaktifkan' : ''}.` : `Training #${data.id} ${data.status_label.toLowerCase()}.`,
                                    ok ? 'success' : 'warning'
                                );
                                setTimeout(() => window.location.reload(), 1800);
                            }
                        } catch (e) {
                            this.error = 'Gagal mengambil status. Periksa koneksi ke server.';
                        } finally {
                            this.loading = false;
                        }
                    },
                };
            }
        </script>
    @endpush
</x-admin-layout>
