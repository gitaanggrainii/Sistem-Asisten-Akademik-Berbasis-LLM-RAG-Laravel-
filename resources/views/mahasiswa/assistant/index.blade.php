<x-app-layout title="Asisten Belajar">
    @include('mahasiswa.assistant.partials.chat-script')

    <div class="-mx-4 -my-6 flex h-[calc(100dvh-4rem)] sm:-mx-6 lg:-mx-8 lg:-my-8"
         x-data="{ historyOpen: false }">

        {{-- Panel kiri: daftar sesi --}}
        <div x-show="historyOpen" x-cloak x-transition.opacity class="fixed inset-0 z-30 bg-slate-900/40 lg:hidden" x-on:click="historyOpen = false"></div>
        <aside :class="historyOpen ? 'translate-x-0' : '-translate-x-full'"
               class="fixed inset-y-0 left-0 z-40 flex w-80 max-w-[85vw] flex-col border-r border-slate-200 bg-white transition-transform lg:static lg:z-auto lg:w-72 lg:translate-x-0 xl:w-80">
            <div class="flex items-center gap-2 border-b border-slate-200 p-4">
                <x-ui.button :href="route('mahasiswa.assistant.index')" icon="plus" class="flex-1">Chat Baru</x-ui.button>
                <button type="button" x-on:click="historyOpen = false" class="rounded-lg p-2 text-slate-400 hover:bg-slate-100 lg:hidden" aria-label="Tutup">@svg('lucide-x', 'h-5 w-5')</button>
            </div>

            <div class="scrollbar-thin flex-1 overflow-y-auto p-2">
                <p class="px-2 pb-2 pt-1 text-[11px] font-semibold uppercase tracking-wide text-slate-400">Riwayat chat</p>
                @forelse ($sessions as $session)
                    @php $active = $activeSession?->id === $session->id; @endphp
                    <a href="{{ $session->isTaskChat() ? route('mahasiswa.tasks.show', $session->task_id).'#chat' : route('mahasiswa.assistant.show', $session) }}"
                       @class([
                           'group mb-1 block rounded-lg px-3 py-2.5 transition',
                           'bg-primary-50 ring-1 ring-primary-100' => $active,
                           'hover:bg-slate-50' => ! $active,
                       ])>
                        <div class="flex items-center gap-2">
                            @if ($session->isTaskChat())
                                <span title="Chat khusus tugas">@svg('lucide-list-checks', 'h-3.5 w-3.5 shrink-0 text-amber-600')</span>
                            @else
                                <span>@svg('lucide-message-square', 'h-3.5 w-3.5 shrink-0 '.($active ? 'text-primary-600' : 'text-slate-400'))</span>
                            @endif
                            <span @class(['truncate text-sm font-medium', 'text-primary-700' => $active, 'text-slate-800' => ! $active])>{{ $session->title }}</span>
                        </div>
                        <div class="mt-1 flex items-center justify-between gap-2 pl-5">
                            <span class="truncate text-xs text-slate-500">{{ $session->course?->name ?? 'Semua materi' }}</span>
                            <span class="shrink-0 text-[11px] text-slate-400">{{ $session->updated_at->diffForHumans(short: true) }}</span>
                        </div>
                    </a>
                @empty
                    <x-ui.empty-state compact icon="messages-square" title="Belum ada percakapan" description="Pertanyaan pertamamu akan tersimpan di sini." />
                @endforelse
            </div>
        </aside>

        {{-- Panel kanan: percakapan --}}
        <section class="flex min-w-0 flex-1 flex-col bg-slate-50" x-data="chatBox(@js(old('message', '')))">
            {{-- Header --}}
            <div class="flex flex-wrap items-center gap-3 border-b border-slate-200 bg-white px-4 py-3 sm:px-6">
                <button type="button" x-on:click="historyOpen = true" class="rounded-lg p-2 text-slate-500 hover:bg-slate-100 lg:hidden" aria-label="Riwayat chat">
                    @svg('lucide-history', 'h-5 w-5')
                </button>
                <div class="min-w-0 flex-1">
                    <h2 class="truncate text-sm font-semibold text-slate-900">{{ $activeSession?->title ?? 'Percakapan baru' }}</h2>
                    <p class="text-xs text-slate-500">Jawaban disusun dari dokumen berstatus siap milikmu.</p>
                </div>
                <label class="flex items-center gap-2 text-sm">
                    <span class="hidden text-slate-500 sm:inline">Materi:</span>
                    <select name="course_id" form="chat-form" class="form-control form-control-sm w-48 py-1.5" aria-label="Filter mata kuliah"
                            @disabled($activeSession !== null)>
                        <option value="">Semua mata kuliah</option>
                        @foreach ($courses as $course)
                            <option value="{{ $course->id }}" @selected($selectedCourseId == $course->id)>{{ $course->name }}</option>
                        @endforeach
                    </select>
                    @if ($activeSession?->course_id)
                        <input type="hidden" name="course_id" form="chat-form" value="{{ $activeSession->course_id }}">
                    @endif
                </label>
            </div>

            {{-- Pesan --}}
            <div x-ref="messages" class="scrollbar-thin flex-1 overflow-y-auto px-4 py-6 sm:px-6">
                <div class="mx-auto max-w-3xl space-y-5">
                    @if ($activeSession && $activeSession->messages->isNotEmpty())
                        @foreach ($activeSession->messages as $message)
                            @include('mahasiswa.assistant.partials.message', ['message' => $message])
                        @endforeach
                    @else
                        <div x-show="! sending" class="flex flex-col items-center py-8 text-center sm:py-14">
                            <span class="grid h-14 w-14 place-items-center rounded-2xl bg-ai-600 text-white shadow-lg shadow-ai-600/20">@svg('lucide-sparkles', 'h-7 w-7')</span>
                            <h3 class="mt-4 text-lg font-semibold text-slate-900">Mau belajar apa hari ini?</h3>
                            <p class="mt-1 max-w-md text-sm text-slate-500">Tanyakan apa pun tentang materi kuliahmu. Asisten akan menjawab berdasarkan dokumen yang sudah kamu unggah, lengkap dengan sumbernya.</p>

                            @unless ($hasReadyDocuments)
                                <x-ui.alert variant="warning" class="mt-5 max-w-md text-left">
                                    Belum ada dokumen berstatus siap. <a href="{{ route('mahasiswa.documents.index', ['upload' => 1]) }}" class="font-semibold underline">Unggah materi</a> dulu agar jawaban lebih akurat.
                                </x-ui.alert>
                            @endunless

                            <div class="mt-6 grid w-full max-w-2xl gap-2 sm:grid-cols-2">
                                @foreach ($examples as $example)
                                    <button type="button" x-on:click="ask(@js($example))"
                                            class="flex items-start gap-2.5 rounded-xl border border-slate-200 bg-white p-3.5 text-left text-sm text-slate-700 shadow-sm transition hover:border-ai-600/40 hover:bg-ai-50/50">
                                        @svg('lucide-lightbulb', 'mt-0.5 h-4 w-4 shrink-0 text-ai-600')
                                        <span>{{ $example }}</span>
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @include('mahasiswa.assistant.partials.typing')
                </div>
            </div>

            {{-- Input --}}
            <div class="border-t border-slate-200 bg-white px-4 py-3 sm:px-6">
                <div class="mx-auto max-w-3xl">
                    @include('mahasiswa.assistant.partials.composer', [
                        'formId' => 'chat-form',
                        'sessionId' => $activeSession?->id,
                        'taskId' => null,
                        'courseId' => null,
                        'placeholder' => 'Tanyakan materi kuliah, mis. "Jelaskan normalisasi 3NF"…',
                    ])
                </div>
            </div>
        </section>
    </div>
</x-app-layout>
