<x-ui.modal name="task-delete" max-width="md" title="Hapus tugas?" icon="trash-2" icon-tone="danger"
            description="Subtugas, rencana belajar, dan chat khusus tugas ini ikut terhapus.">
    <form method="POST" :action="action" x-data="{ action: '', title: '' }"
          x-on:open-modal.window="if ($event.detail?.name === 'task-delete') { action = $event.detail.action; title = $event.detail.title }">
        @csrf @method('DELETE')
        <p class="px-6 pt-4 text-sm text-slate-600">Tugas <span class="font-semibold text-slate-900" x-text="title"></span> akan dihapus permanen.</p>
        <div class="mt-6 flex justify-end gap-2 rounded-b-2xl border-t border-slate-100 bg-slate-50 px-6 py-4">
            <x-ui.button variant="secondary" x-on:click="$dispatch('close-modal', 'task-delete')">Batal</x-ui.button>
            <x-ui.button type="submit" variant="danger" icon="trash-2">Hapus</x-ui.button>
        </div>
    </form>
</x-ui.modal>
