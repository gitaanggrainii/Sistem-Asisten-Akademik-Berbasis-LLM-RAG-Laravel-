import './bootstrap';

import Alpine from 'alpinejs';

window.Alpine = Alpine;

/**
 * Tampilkan toast dari JavaScript:
 *   window.toast('Tersimpan', 'success')
 * Tipe: success | info | warning | error
 */
window.toast = (message, type = 'info') => {
    window.dispatchEvent(new CustomEvent('toast', { detail: { message, type } }));
};

/**
 * Daftar toast di pojok kanan atas. Dipakai oleh resources/views/partials/flash-toasts.blade.php.
 */
Alpine.data('toastList', (initial = []) => ({
    toasts: [],
    nextId: 1,
    init() {
        initial.forEach((t) => this.push(t));
    },
    push({ message, type = 'info' }) {
        const id = this.nextId++;
        this.toasts.push({ id, message, type, visible: true });
        setTimeout(() => this.dismiss(id), type === 'error' ? 7000 : 4500);
    },
    dismiss(id) {
        const toast = this.toasts.find((t) => t.id === id);
        if (toast) toast.visible = false;
        setTimeout(() => (this.toasts = this.toasts.filter((t) => t.id !== id)), 300);
    },
}));

Alpine.start();
