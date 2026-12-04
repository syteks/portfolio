// v-reveal: fade/drop elements in as they scroll into view (polaroids settle afterwards).
const io = new IntersectionObserver(entries => {
    for (const e of entries) {
        if (!e.isIntersecting) continue;
        const el = e.target;
        el.classList.add('in');
        io.unobserve(el);
        // Drop the GPU layer once settled; hundreds of promoted photos cost memory and scroll smoothness.
        const done = ev => { if (ev.target === el && ev.propertyName === 'transform') { el.classList.add('is-done'); el.removeEventListener('transitionend', done); } };
        el.addEventListener('transitionend', done);
        if (el.classList.contains('polaroid') || el.classList.contains('cover')) {
            const delay = parseInt(getComputedStyle(el).getPropertyValue('--d')) || 0;
            setTimeout(() => el.classList.add('is-settled'), 750 + delay);
        }
    }
}, { rootMargin: '0px 0px -8% 0px', threshold: 0.12 });

export const vReveal = {
    mounted(el) {
        el.classList.add('reveal');
        io.observe(el);
    },
    unmounted(el) {
        io.unobserve(el);
    },
};
