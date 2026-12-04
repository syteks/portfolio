<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { base } from '../api.js';
import { drawCard, fontsReady, loadImage } from '../cardArt.js';

// A one-sided Christmas postcard, painted on canvas exactly like the downloaded image.
const props = defineProps({
    card: { type: Object, required: true },
    photo: { type: String, default: '' }, // optional override (e.g. a just-picked local file)
});

const canvas = ref(null);
const src = computed(() => props.photo || (props.card.has_photo ? `${base}/card-photo/${props.card.year}?thumb=1&v=${encodeURIComponent(props.card.updated_at ?? '')}` : ''));
let img = null, ro;
const ratio = ref(''); // a finished card keeps its own shape

function paint() {
    const el = canvas.value;
    if (!el) return;
    const { width, height } = el.getBoundingClientRect();
    if (!width) return;
    const dpr = Math.min(window.devicePixelRatio || 1, 2);
    el.width = Math.round(width * dpr);
    el.height = Math.round(height * dpr);
    const ctx = el.getContext('2d');
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    drawCard(ctx, width, height, props.card, img);
}

async function loadPhoto() {
    img = await loadImage(src.value);
    ratio.value = img ? `${img.naturalWidth} / ${img.naturalHeight}` : '';
    paint();
}

onMounted(async () => {
    ro = new ResizeObserver(paint);
    ro.observe(canvas.value);
    await fontsReady();
    await loadPhoto();
});
onBeforeUnmount(() => ro?.disconnect());
watch(() => [props.card.design, props.card.format, props.card.title, props.card.subtitle, props.card.signature, props.card.year], () => requestAnimationFrame(paint));
watch(src, loadPhoto);
</script>

<template>
    <div :class="['xcard', `xcard--${card.format === 'landscape' ? 'landscape' : 'portrait'}`, { 'xcard--ready': card.design === 'ready' }]"
         :style="card.design === 'ready' && ratio ? { aspectRatio: ratio } : null">
        <canvas ref="canvas" class="xcard__canvas" role="img" :aria-label="`Christmas card ${card.year}: ${card.title}`"></canvas>
    </div>
</template>
