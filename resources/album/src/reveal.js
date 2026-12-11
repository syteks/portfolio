// v-reveal: fade/drop elements in as they scroll into view.
// Once settled the classes come off again: the element is back to its own styles (no GPU layer kept,
// and hover transitions don't inherit the reveal's stagger delay).
const settle = el => el.classList.remove('reveal', 'in');

const io = new IntersectionObserver(entries => {
    const shown = entries.filter(e => e.isIntersecting).map(e => e.target);
    // Read every delay before changing classes: one style recalculation for the whole batch.
    const delays = shown.map(el => parseFloat(getComputedStyle(el).getPropertyValue('--d')) || 0);
    shown.forEach((el, i) => {
        io.unobserve(el);
        el.classList.add('in');
        let timer = 0;
        const done = ev => {
            if (ev && (ev.target !== el || ev.propertyName !== 'transform')) return;
            clearTimeout(timer);
            el.removeEventListener('transitionend', done);
            settle(el);
        };
        el.addEventListener('transitionend', done);
        // Fallback for when transitionend never comes (reduced motion, hidden tab, element removed mid-way).
        timer = setTimeout(done, 1000 + delays[i]);
    });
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
