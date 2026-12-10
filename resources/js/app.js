import './bootstrap';
import Alpine from 'alpinejs';

/**
 * Theme controller: light | dark | system. Applies instantly, persists
 * server-side (user profile + cookie) so the first paint is correct.
 */
Alpine.data('themeSwitcher', (initial = 'system') => ({
    theme: initial,
    apply() {
        const dark =
            this.theme === 'dark' ||
            (this.theme === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
        document.documentElement.classList.toggle('dark', dark);
    },
    set(value) {
        this.theme = value;
        this.apply();
        const token = document.querySelector('meta[name="csrf-token"]')?.content;
        window.axios.post('/theme', { theme: value }, { headers: { 'X-CSRF-TOKEN': token } }).catch(() => {});
    },
}));

window.Alpine = Alpine;
Alpine.start();
