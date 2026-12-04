<script setup>
import { ref } from 'vue';
import { base } from '../api.js';
import { toast } from '../store.js';
import { canShareFiles, copyCard, downloadCard, shareCard } from '../cardArt.js';
import Icon from './Icon.vue';

// Download / copy / share the full-resolution postcard (for sending to family).
const props = defineProps({ card: { type: Object, required: true } });
const busy = ref('');
const shareable = canShareFiles();
const photoSrc = () => (props.card.has_photo ? `${base}/card-photo/${props.card.year}?v=${encodeURIComponent(props.card.updated_at ?? '')}` : '');

async function run(kind, fn, done) {
    busy.value = kind;
    try {
        await fn();
        if (done) toast(done, 2000);
    } catch (e) {
        if (e?.name !== 'AbortError') toast(e.message || 'Something went wrong');
    } finally {
        busy.value = '';
    }
}
</script>

<template>
    <div class="flex flex-wrap justify-center gap-2">
        <button type="button" class="ui-btn ui-btn--primary ui-btn--sm" :disabled="!!busy" @click="run('png', () => downloadCard(card, photoSrc(), 'image/png'), 'Downloaded ✓')">
            <Icon name="cloud" :size="16" /> {{ busy === 'png' ? 'Preparing…' : 'PNG' }}
        </button>
        <button type="button" class="ui-btn ui-btn--soft ui-btn--sm" :disabled="!!busy" @click="run('jpg', () => downloadCard(card, photoSrc(), 'image/jpeg'), 'Downloaded ✓')">
            <Icon name="cloud" :size="16" /> {{ busy === 'jpg' ? 'Preparing…' : 'JPG' }}
        </button>
        <button type="button" class="ui-btn ui-btn--soft ui-btn--sm" :disabled="!!busy" @click="run('copy', () => copyCard(card, photoSrc()), 'Copied, paste it anywhere ✓')">
            <Icon name="image" :size="16" /> {{ busy === 'copy' ? 'Copying…' : 'Copy image' }}
        </button>
        <button v-if="shareable" type="button" class="ui-btn ui-btn--soft ui-btn--sm" :disabled="!!busy" @click="run('share', () => shareCard(card, photoSrc()))">
            <Icon name="arrow-right" :size="16" /> Share
        </button>
    </div>
</template>
