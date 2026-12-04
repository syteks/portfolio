<script setup>
import { onMounted, ref } from 'vue';

// Covers the slot with a golden foil you rub off; emits "revealed" once ~35% is scratched
// (checked on every lift of the finger, so a quick scratch always counts).
const emit = defineEmits(['revealed']);
const wrap = ref(null);
const canvas = ref(null);
const done = ref(false);
let ctx, drawing = false, moves = 0;

onMounted(() => {
    const el = canvas.value;
    const { width, height } = wrap.value.getBoundingClientRect();
    const dpr = Math.min(window.devicePixelRatio || 1, 2);
    el.width = Math.max(1, width * dpr);
    el.height = Math.max(1, height * dpr);
    ctx = el.getContext('2d', { willReadFrequently: true });
    ctx.scale(dpr, dpr);

    const g = ctx.createLinearGradient(0, 0, width, height);
    g.addColorStop(0, '#e9c98b');
    g.addColorStop(0.5, '#f7e2b0');
    g.addColorStop(1, '#d9a85b');
    ctx.fillStyle = g;
    ctx.fillRect(0, 0, width, height);
    for (let i = 0; i < 40; i++) {
        ctx.fillStyle = `rgba(255,255,255,${Math.random() * 0.25})`;
        ctx.beginPath();
        ctx.arc(Math.random() * width, Math.random() * height, Math.random() * 3, 0, Math.PI * 2);
        ctx.fill();
    }
    ctx.fillStyle = 'rgba(120, 80, 30, .55)';
    ctx.font = '600 24px Caveat, cursive';
    ctx.textAlign = 'center';
    ctx.fillText('scratch me ♥', width / 2, height / 2 + 8);
    ctx.globalCompositeOperation = 'destination-out';
});

function point(e) {
    const r = canvas.value.getBoundingClientRect();
    return [e.clientX - r.left, e.clientY - r.top];
}

function scratch(e) {
    if (!drawing || done.value) return;
    const [x, y] = point(e);
    ctx.beginPath();
    ctx.arc(x, y, 24, 0, Math.PI * 2);
    ctx.fill();
    if (++moves % 6 === 0) check();
}

function cleared() {
    const { width, height } = canvas.value;
    const data = ctx.getImageData(0, 0, width, height).data;
    let clear = 0, total = 0;
    for (let i = 3; i < data.length; i += 64) {
        total++;
        if (data[i] === 0) clear++;
    }
    return total ? clear / total : 0;
}

function check() {
    if (!done.value && cleared() > 0.35) reveal();
}

function reveal() {
    if (done.value) return;
    done.value = true;
    emit('revealed');
}

function down(e) {
    drawing = true;
    canvas.value.setPointerCapture?.(e.pointerId);
    scratch(e);
}

function up() {
    if (!drawing) return;
    drawing = false;
    check();
}
</script>

<template>
    <div ref="wrap" class="scratch">
        <slot />
        <transition name="fade">
            <canvas v-show="!done" ref="canvas" aria-label="Scratch to reveal"
                    @pointerdown="down" @pointermove="scratch" @pointerup="up" @pointercancel="up" @pointerleave="up"></canvas>
        </transition>
        <button v-if="!done" type="button" class="scratch__skip" @click="reveal">or tap to reveal</button>
    </div>
</template>
