<script setup>
import Icon from './Icon.vue';
import { nextTick, ref, watch } from 'vue';
import { photoUrl } from '../api.js';
import { overlayClosed, overlayOpened } from '../store.js';

// photos: [{ id, caption }]; v-model:index opens it (null = closed)
const props = defineProps({ photos: Array, index: Number });
const emit = defineEmits(['update:index']);
const dialog = ref(null);
let touchX = null;

watch(() => props.index, async i => {
    await nextTick();
    if (i === null || i === undefined) {
        if (dialog.value?.open) dialog.value.close(); // fires @close → onClosed
    } else if (!dialog.value.open) {
        dialog.value.showModal();
        overlayOpened();
    }
    // Preload neighbours.
    if (i !== null && i !== undefined) {
        [i - 1, i + 1].forEach(n => props.photos[n] && (new Image().src = photoUrl(props.photos[n].id)));
    }
});

const step = d => emit('update:index', (props.index + d + props.photos.length) % props.photos.length);
const close = () => emit('update:index', null);

// Runs for every way of closing (button, backdrop, Escape, back gesture).
function onClosed() {
    overlayClosed();
    close();
}

function onKey(e) {
    if (e.key === 'ArrowRight') step(1);
    if (e.key === 'ArrowLeft') step(-1);
}
const onTouchStart = e => (touchX = e.touches[0].clientX);
function onTouchEnd(e) {
    if (touchX === null) return;
    const dx = e.changedTouches[0].clientX - touchX;
    if (Math.abs(dx) > 50) step(dx < 0 ? 1 : -1);
    touchX = null;
}
</script>

<template>
    <dialog ref="dialog" class="lightbox" aria-label="Photo" @close="onClosed" @click.self="close" @keydown="onKey"
            @touchstart.passive="onTouchStart" @touchend="onTouchEnd">
        <template v-if="index !== null && index !== undefined && photos[index]">
            <p v-if="photos.length > 1" class="lightbox__count">{{ index + 1 }} / {{ photos.length }}</p>
            <button class="lightbox__close" type="button" aria-label="Close" @click="close"><Icon name="x" /></button>
            <button v-if="photos.length > 1" class="lightbox__nav lightbox__nav--prev" type="button" aria-label="Previous photo" @click="step(-1)"><Icon name="chevron-left" :size="22" /></button>
            <figure>
                <img :key="photos[index].id" :src="photoUrl(photos[index].id)" :alt="photos[index].caption || 'A memory'">
                <figcaption>{{ photos[index].caption }}</figcaption>
            </figure>
            <button v-if="photos.length > 1" class="lightbox__nav lightbox__nav--next" type="button" aria-label="Next photo" @click="step(1)"><Icon name="chevron-right" :size="22" /></button>
        </template>
    </dialog>
</template>
