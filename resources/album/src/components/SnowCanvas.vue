<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { state } from '../store.js';

// Background particles for the night headers: snow (December), hearts (Valentine's,
// anniversary), confetti (birthdays, New Year) or flower petals (everyday — Medellín ♥).
// overlay: true for the canvas inside an overlay itself (the intro), which must keep running.
const props = defineProps({ overlay: Boolean });
const canvas = ref(null);
const effect = computed(() => state.occasion?.effect ?? 'snow');
let ctx, flakes = [], w = 0, h = 0, dpr = 1, raf = 0, last = 0, visible = true, ro, io;
// Snow is drawn in a few alpha bands (one fill each) instead of one fill per flake.
const SNOW_ALPHAS = [0.4, 0.55, 0.7];

const PALETTES = {
    hearts: ['#ff8fa0', '#ffb3c1', '#ff6b81', '#ffd6dc'],
    confetti: ['#ff8fa0', '#e0b46a', '#7fd1b9', '#9bb5ff', '#ffd166', '#c8a2ff'],
    petals: ['#ffd1dc', '#ffe4ec', '#f9c5d1', '#fff0f4', '#f6d6a8'],
};

function makeFlake(randomY = true) {
    const kind = effect.value;
    const big = kind === 'snow' ? 1 : kind === 'hearts' ? 3.4 : 2.6;
    const palette = PALETTES[kind];
    return {
        x: Math.random() * w,
        y: randomY ? Math.random() * h : -12,
        r: (Math.random() * 2.4 + 0.8) * big,
        vy: Math.random() * 0.6 + (kind === 'confetti' ? 0.6 : 0.25),
        sway: Math.random() * 1.5 + 0.5,
        phase: Math.random() * Math.PI * 2,
        spin: (Math.random() - 0.5) * 0.04,
        angle: Math.random() * Math.PI * 2,
        a: kind === 'snow' ? Math.floor(Math.random() * SNOW_ALPHAS.length) : Math.random() * 0.4 + 0.5,
        color: palette ? palette[Math.floor(Math.random() * palette.length)] : '#ffffff',
    };
}

function resize(regenerate = false) {
    const el = canvas.value;
    // Tiny particles don't need retina resolution; 1.5× saves a lot of pixels per frame.
    dpr = Math.min(window.devicePixelRatio || 1, 1.5);
    const oldW = w, oldH = h;
    w = el.clientWidth; h = el.clientHeight;
    if (!w || !h) return;
    el.width = Math.round(w * dpr); el.height = Math.round(h * dpr);
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    if (regenerate || !flakes.length || !oldW) {
        const density = effect.value === 'snow' ? 9000 : 16000;
        flakes = Array.from({ length: Math.min(140, Math.round((w * h) / density)) }, () => makeFlake());
    } else {
        // Keep the same flakes (no visible "pop"), just stretch them to the new size.
        for (const f of flakes) { f.x *= w / oldW; f.y *= h / oldH; }
    }
    draw(0);
}

function heart(r) {
    ctx.beginPath();
    ctx.moveTo(0, r * 0.35);
    ctx.bezierCurveTo(-r, -r * 0.35, -r * 0.45, -r * 1.05, 0, -r * 0.45);
    ctx.bezierCurveTo(r * 0.45, -r * 1.05, r, -r * 0.35, 0, r * 0.35);
    ctx.fill();
}

function draw(t) {
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    ctx.clearRect(0, 0, w, h);
    const kind = effect.value;
    const swayScale = kind === 'petals' ? 14 : 6;
    const phaseT = t / 1600;

    if (kind === 'snow') {
        ctx.fillStyle = '#ffffff';
        SNOW_ALPHAS.forEach((alpha, band) => {
            ctx.globalAlpha = alpha;
            ctx.beginPath();
            for (const f of flakes) {
                if (f.a !== band) continue;
                const x = f.x + Math.sin(phaseT + f.phase) * f.sway * swayScale;
                ctx.moveTo(x + f.r, f.y);
                ctx.arc(x, f.y, f.r, 0, Math.PI * 2);
            }
            ctx.fill();
        });
        ctx.globalAlpha = 1;
        return;
    }

    for (const f of flakes) {
        const x = f.x + Math.sin(phaseT + f.phase) * f.sway * swayScale;
        const cos = Math.cos(f.angle) * dpr, sin = Math.sin(f.angle) * dpr;
        ctx.setTransform(cos, sin, -sin, cos, x * dpr, f.y * dpr);
        ctx.globalAlpha = f.a;
        ctx.fillStyle = f.color;
        if (kind === 'hearts') heart(f.r);
        else if (kind === 'confetti') ctx.fillRect(-f.r, -f.r * 0.4, f.r * 2, f.r * 0.8);
        else {
            ctx.beginPath();
            ctx.ellipse(0, 0, f.r, f.r * 0.55, 0, 0, Math.PI * 2);
            ctx.fill();
        }
    }
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    ctx.globalAlpha = 1;
}

// Movement is per 60 fps frame, scaled by real elapsed time: same speed at 30, 60 or 120 Hz,
// and no slow-motion when a frame is dropped.
function tick(t) {
    const step = last ? Math.min((t - last) / 16.667, 3) : 1;
    last = t;
    const snow = effect.value === 'snow';
    for (const f of flakes) {
        f.y += f.vy * (snow ? f.r / 1.6 : 1) * step;
        f.angle += f.spin * step;
        if (f.y > h + 14) Object.assign(f, makeFlake(false));
    }
    draw(t);
    raf = requestAnimationFrame(tick);
}

// state.snow already defaults to off for reduced motion; an explicit "on" is honoured.
const start = () => { if (!raf && visible && state.snow && (props.overlay || !state.overlays) && !document.hidden) raf = requestAnimationFrame(tick); };
const stop = () => { cancelAnimationFrame(raf); raf = 0; last = 0; };
const onVisibility = () => (document.hidden ? stop() : start());

onMounted(() => {
    ctx = canvas.value.getContext('2d');
    ro = new ResizeObserver(() => resize()); ro.observe(canvas.value);
    io = new IntersectionObserver(([e]) => { visible = e.isIntersecting; visible ? start() : stop(); }); io.observe(canvas.value);
    document.addEventListener('visibilitychange', onVisibility);
});
onBeforeUnmount(() => { stop(); ro?.disconnect(); io?.disconnect(); document.removeEventListener('visibilitychange', onVisibility); });
watch(() => state.snow, on => (on ? start() : stop()));
watch(effect, () => w && resize(true));
watch(() => state.overlays, open => (open && !props.overlay ? stop() : start()));
</script>

<template>
    <canvas ref="canvas" class="snow" :style="{ opacity: state.snow ? 1 : 0, transition: 'opacity .6s ease' }" aria-hidden="true"></canvas>
</template>
