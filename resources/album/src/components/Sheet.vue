<script setup>
import Icon from './Icon.vue';
import { nextTick, onBeforeUnmount, ref, watch } from 'vue';
import { overlayClosed, overlayOpened } from '../store.js';

// Bottom sheet on phones, centred dialog on desktop.
const props = defineProps({ open: Boolean, title: String });
const emit = defineEmits(['close']);
const panel = ref(null);

const onKey = e => e.key === 'Escape' && emit('close');

watch(() => props.open, async on => {
    on ? overlayOpened() : overlayClosed();
    document.body.style.overflow = on ? 'hidden' : '';
    document[on ? 'addEventListener' : 'removeEventListener']('keydown', onKey);
    if (on) {
        await nextTick();
        // Focus the sheet itself: auto-focusing a field pops the phone keyboard and shifts the sheet.
        panel.value?.focus({ preventScroll: true });
    }
});
onBeforeUnmount(() => {
    if (props.open) overlayClosed();
    document.body.style.overflow = '';
    document.removeEventListener('keydown', onKey);
});
</script>

<template>
    <Teleport to="body">
        <template v-if="open">
            <div class="sheet-backdrop" @click="emit('close')"></div>
            <div ref="panel" class="sheet-panel" role="dialog" aria-modal="true" :aria-label="title" tabindex="-1">
                <div class="dp-grabber sm:hidden" aria-hidden="true"></div>
                <div class="sheet-head">
                    <h2>{{ title }}</h2>
                    <button type="button" class="ui-icon-btn sheet-close" aria-label="Close" @click="emit('close')"><Icon name="x" :size="18" /></button>
                </div>
                <slot />
            </div>
        </template>
    </Teleport>
</template>
