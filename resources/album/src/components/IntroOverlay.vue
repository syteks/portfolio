<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue';
import SnowCanvas from './SnowCanvas.vue';
import { burst, overlayClosed, overlayOpened, state } from '../store.js';

const props = defineProps({ greeting: { type: String, default: 'Hola, mi amor ♥' } });
const emit = defineEmits(['done']);

const envelope = ref(null);
const phase = ref('closed'); // closed → open → reading
const leaving = ref(false);
let started = false;

function finish() {
    leaving.value = true;
    setTimeout(() => emit('done'), 1000);
}

function open() {
    if (started) return;
    started = true;
    if (state.reduced) return finish();
    phase.value = 'open';
    setTimeout(() => (phase.value = 'reading'), 750);
    setTimeout(() => burst(), 1500);
    setTimeout(finish, 4600);
}

function skip() {
    started = true;
    finish();
}

// Counts as an overlay, so the hidden home-page effects behind it don't animate too.
onMounted(() => {
    overlayOpened();
    envelope.value?.focus({ preventScroll: true });
});
onBeforeUnmount(overlayClosed);
</script>

<template>
    <div :class="['intro night', { 'is-open': phase !== 'closed', 'is-leaving': leaving }]">
        <div class="stars"></div>
        <SnowCanvas overlay />
        <div class="intro__stage">
            <p class="intro__hint">A little something for you…</p>
            <button ref="envelope" type="button" aria-label="Open the envelope"
                    :class="['envelope', phase === 'closed' ? 'is-closed' : 'is-open', { 'is-reading': phase === 'reading' }]"
                    @click="open">
                <span class="envelope__back"></span>
                <span class="envelope__letter"><span class="intro__greeting hand">{{ props.greeting }}</span></span>
                <span class="envelope__front"></span>
                <span class="envelope__flap"></span>
                <span class="seal">♥</span>
            </button>
            <p class="intro__tap">tap the seal</p>
        </div>
        <button class="intro__skip" type="button" @click="skip">skip →</button>
    </div>
</template>
