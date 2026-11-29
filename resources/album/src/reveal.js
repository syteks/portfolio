// v-reveal: fade/drop elements in as they scroll into view (polaroids settle afterwards).
const io = new IntersectionObserver(entries => {
    for (const e of entries) {
        if (!e.isIntersecting) continue;
        const el = e.target;
        el.classList.add('in');
        io.unobserve(el);
        if (el.classList.contains('polaroid') || el.classList.contains('cover')) {
            const delay = parseInt(getComputedStyle(el).getPropertyValue('--d')) || 0;
            setTimeout(() => el.classList.add('is-settled'), 1100 + delay);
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
