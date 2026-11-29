<script setup>
import Icon from './Icon.vue';
import { nextTick, ref, watch } from 'vue';
import { overlayClosed, overlayOpened } from '../store.js';

// letter: { title, html } | null
const props = defineProps({ letter: Object });
const emit = defineEmits(['close']);
const dialog = ref(null);

function onClosed() {
    overlayClosed();
    emit('close');
}

watch(() => props.letter, async l => {
    await nextTick();
    if (l && !dialog.value.open) { dialog.value.showModal(); overlayOpened(); }
    if (!l && dialog.value?.open) dialog.value.close(); // fires @close → onClosed
});
</script>

<template>
    <dialog ref="dialog" class="letter-dialog" @close="onClosed" @click.self="emit('close')">
        <template v-if="letter">
            <button class="letter-dialog__close" type="button" aria-label="Close" @click="emit('close')"><Icon name="x" :size="18" /></button>
            <div class="letter__paper">
                <h3>{{ letter.title }}</h3>
                <div v-html="letter.html"></div>
            </div>
        </template>
    </dialog>
</template>
