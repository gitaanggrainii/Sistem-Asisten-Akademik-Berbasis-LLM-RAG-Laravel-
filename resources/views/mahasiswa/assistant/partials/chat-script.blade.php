{{-- Alpine data untuk kotak chat: tampilkan pesan user & indikator "mengetik" saat form dikirim. --}}
@once
    @push('scripts')
        <script>
            function chatBox(initialDraft = '') {
                return {
                    draft: initialDraft,
                    sending: false,
                    pending: '',
                    init() {
                        this.$nextTick(() => this.scrollToBottom());
                    },
                    ask(text) {
                        this.draft = text;
                        this.$nextTick(() => this.$refs.input?.focus());
                    },
                    send(event) {
                        if (this.draft.trim().length < 2) {
                            event.preventDefault();
                            return;
                        }
                        this.pending = this.draft.trim();
                        // Biarkan form terkirim; textarea hanya dibuat readonly (tetap ikut terkirim).
                        this.$nextTick(() => {
                            this.sending = true;
                            this.scrollToBottom();
                        });
                    },
                    scrollToBottom() {
                        const el = this.$refs.messages;
                        if (el) el.scrollTop = el.scrollHeight;
                    },
                };
            }
        </script>
    @endpush
@endonce
