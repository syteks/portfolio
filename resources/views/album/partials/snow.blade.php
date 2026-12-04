@verbatim
<script>
(() => {
    const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
    const scenes = [];

    function scene(canvas) {
        const ctx = canvas.getContext('2d');
        let flakes = [], w = 0, h = 0, visible = true, raf = 0;

        function resize() {
            const dpr = Math.min(window.devicePixelRatio || 1, 2);
            w = canvas.clientWidth; h = canvas.clientHeight;
            canvas.width = w * dpr; canvas.height = h * dpr;
            ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
            const count = Math.min(160, Math.round((w * h) / 9000));
            flakes = Array.from({ length: count }, () => ({
                x: Math.random() * w, y: Math.random() * h,
                r: Math.random() * 2.4 + .6, vy: Math.random() * .6 + .25,
                sway: Math.random() * 1.5 + .5, phase: Math.random() * Math.PI * 2,
                a: Math.random() * .5 + .35,
            }));
            draw(0);
        }

        function draw(t) {
            ctx.clearRect(0, 0, w, h);
            for (const f of flakes) {
                ctx.beginPath();
                ctx.fillStyle = `rgba(255,255,255,${f.a})`;
                ctx.arc(f.x + Math.sin(t / 1600 + f.phase) * f.sway * 6, f.y, f.r, 0, Math.PI * 2);
                ctx.fill();
            }
        }

        function tick(t) {
            for (const f of flakes) {
                f.y += f.vy * (f.r / 1.6);
                if (f.y > h + 5) { f.y = -5; f.x = Math.random() * w; }
            }
            draw(t);
            raf = requestAnimationFrame(tick);
        }

        const api = {
            start() { if (!raf && visible && !reduced && api.enabled) raf = requestAnimationFrame(tick); },
            stop() { cancelAnimationFrame(raf); raf = 0; },
            enabled: true,
        };

        new ResizeObserver(resize).observe(canvas);
        new IntersectionObserver(([e]) => { visible = e.isIntersecting; visible ? api.start() : api.stop(); }).observe(canvas);
        return api;
    }

    document.querySelectorAll('canvas[data-snow]').forEach(c => scenes.push(scene(c)));
    document.addEventListener('visibilitychange', () => scenes.forEach(s => document.hidden ? s.stop() : s.start()));

    window.albumSnow = {
        set(on) {
            scenes.forEach(s => { s.enabled = on; on ? s.start() : s.stop(); });
            document.querySelectorAll('canvas[data-snow]').forEach(c => c.style.opacity = on ? '' : '0');
        },
    };
})();
</script>
@endverbatim
