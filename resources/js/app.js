import './bootstrap';

import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.start();

// Mobile navigation drawer. (The toggle button existed but had no behaviour,
// so on phones the sidebar navigation could never be opened.)
function initSidebar() {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    const toggle = document.getElementById('sidebarToggle');
    if (!sidebar || !toggle) return;

    toggle.setAttribute('aria-controls', 'sidebar');
    toggle.setAttribute('aria-expanded', 'false');

    const setOpen = (open) => {
        sidebar.classList.toggle('-translate-x-full', !open);
        overlay?.classList.toggle('hidden', !open);
        toggle.setAttribute('aria-expanded', String(open));
        document.body.classList.toggle('overflow-hidden', open);
        if (open) sidebar.querySelector('a, button')?.focus();
    };

    toggle.addEventListener('click', () => setOpen(sidebar.classList.contains('-translate-x-full')));
    overlay?.addEventListener('click', () => setOpen(false));
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !sidebar.classList.contains('-translate-x-full') && window.innerWidth < 1024) {
            setOpen(false);
            toggle.focus();
        }
    });
}

document.addEventListener('DOMContentLoaded', initSidebar);

// Scroll reveal for public pages. Content is visible by default for people who
// prefer reduced motion and for browsers without IntersectionObserver.
function initReveal() {
    const items = document.querySelectorAll('.reveal');
    if (!items.length) return;
    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (reduce || !('IntersectionObserver' in window)) {
        items.forEach((el) => el.classList.add('is-visible'));
        return;
    }
    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-visible');
                observer.unobserve(entry.target);
            }
        });
    }, { rootMargin: '0px 0px -8% 0px', threshold: 0.08 });
    items.forEach((el) => observer.observe(el));
}

document.addEventListener('DOMContentLoaded', initReveal);

// Gradebook preview: shows the total and grade the server will compute.
window.gradebook = (config) => ({
    total(ca, exam) {
        if ((ca === null || ca === '') && (exam === null || exam === '')) return null;
        const t = (parseFloat(ca) || 0) + (parseFloat(exam) || 0);
        return Math.round(t * 100) / 100;
    },
    grade(ca, exam) {
        const t = this.total(ca, exam);
        if (t === null) return null;
        if ((parseFloat(ca) || 0) > config.ca || (parseFloat(exam) || 0) > config.exam) return 'Check';
        const band = config.bands.find(([min]) => t >= min);
        return band ? band[1] : '—';
    },
});
