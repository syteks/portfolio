<script setup>
import { ref } from 'vue';

// Open on the first visit, then remembered per game.
const props = defineProps({ game: { type: String, required: true } });
const key = `album-howto-${props.game}`;
// Storage can throw when site data is blocked; then it simply opens every time.
const seen = () => { try { return localStorage.getItem(key) === 'seen'; } catch { return false; } };
const open = ref(!seen());

function toggled(e) {
    open.value = e.target.open;
    if (!open.value) { try { localStorage.setItem(key, 'seen'); } catch { /* not remembered */ } }
}
</script>

<template>
    <details class="card howto mb-6" :open="open" @toggle="toggled">
        <summary class="cursor-pointer font-medium">📖 How to play</summary>
        <ol class="howto__steps">
            <slot />
        </ol>
        <button v-if="open" type="button" class="btn btn--ghost !py-1" @click="$el.open = false">Got it ♥</button>
    </details>
</template>

<style scoped>
.howto__steps {
    margin: .8rem 0 1rem;
    padding-left: 1.3rem;
    display: grid;
    gap: .5rem;
    line-height: 1.5;
}
.howto__steps :deep(li::marker) { color: #c8424d; font-weight: 600; }
</style>
