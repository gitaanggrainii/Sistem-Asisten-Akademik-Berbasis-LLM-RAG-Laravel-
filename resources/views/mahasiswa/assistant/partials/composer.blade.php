{{--
    Kotak input chat + indikator "mengetik".
    Variabel: $sessionId, $taskId (opsional), $courseId (opsional), $formId, $placeholder
    Dibungkus elemen dengan x-data="chatBox()" (lihat partials/chat-script).
--}}
<form id="{{ $formId }}" method="POST" action="{{ route('mahasiswa.assistant.messages.store') }}" x-on:submit="send($event)" class="relative">
    @csrf
    @if ($sessionId)<input type="hidden" name="chat_session_id" value="{{ $sessionId }}">@endif
    @if ($taskId ?? null)<input type="hidden" name="task_id" value="{{ $taskId }}">@endif
    @if (($courseId ?? null) && ! ($withCourseSelect ?? false))<input type="hidden" name="course_id" value="{{ $courseId }}">@endif

    <div class="flex items-end gap-2 rounded-2xl border border-slate-200 bg-white p-2 shadow-sm focus-within:border-primary-500 focus-within:ring-1 focus-within:ring-primary-500">
        <textarea name="message" x-ref="input" x-model="draft" rows="1" required maxlength="2000"
                  x-on:keydown.enter="if (! $event.shiftKey) { $event.preventDefault(); $refs.submit.click() }"
                  x-on:input="$el.style.height = 'auto'; $el.style.height = Math.min($el.scrollHeight, 160) + 'px'"
                  placeholder="{{ $placeholder ?? 'Tulis pertanyaan…' }}"
                  class="max-h-40 min-h-[40px] flex-1 resize-none border-0 bg-transparent px-2 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:ring-0"
                  :readonly="sending"></textarea>
        <button x-ref="submit" type="submit" :disabled="sending || draft.trim().length < 2"
                class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-primary-600 text-white transition hover:bg-primary-700 disabled:cursor-not-allowed disabled:bg-slate-200 disabled:text-slate-400"
                aria-label="Kirim">
            <span x-show="! sending">@svg('lucide-send', 'h-4 w-4')</span>
            <span x-show="sending" x-cloak>@svg('lucide-loader-circle', 'h-4 w-4 animate-spin')</span>
        </button>
    </div>
    @error('message')<p class="form-error px-2">{{ $message }}</p>@enderror
    <p class="mt-1.5 px-2 text-[11px] text-slate-400">Enter untuk kirim · Shift+Enter baris baru · Jawaban AI bisa keliru, cek kembali sumbernya.</p>
</form>
