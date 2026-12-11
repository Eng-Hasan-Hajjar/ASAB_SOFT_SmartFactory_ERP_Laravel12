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

/**
 * Loading state: while a POST/PUT/PATCH/DELETE form submits, its submit
 * buttons are disabled (prevents double submission) and marked busy.
 */
document.addEventListener('submit', (event) => {
    const form = event.target;
    if (event.defaultPrevented || !(form instanceof HTMLFormElement) || form.method.toLowerCase() === 'get') {
        return;
    }
    form.setAttribute('aria-busy', 'true');
    form.querySelectorAll('button[type="submit"], button:not([type])').forEach((button) => {
        button.disabled = true;
        button.classList.add('is-loading');
    });
});

window.Alpine = Alpine;
Alpine.start();
