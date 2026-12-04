<script setup>
import { computed, ref } from 'vue';
import { api } from '../api.js';
import { burst, setLive, state, toast } from '../store.js';
import { ago } from '../utils.js';

const pressed = ref(false);
const other = computed(() => state.other);
const mine = computed(() => state.live?.hearts?.[state.me.id] ?? { count: 0, last_at: null });
const theirs = computed(() => (other.value ? state.live?.hearts?.[other.value.id] : null) ?? { count: 0, last_at: null });

async function send() {
    pressed.value = true;
    setTimeout(() => (pressed.value = false), 180);
    burst(14);
    try {
        setLive(await api('POST', '/hearts'));
        if (other.value) toast(`Sent to ${other.value.name} ♥`, 2200);
    } catch (e) {
        toast(e.message);
    }
}
</script>

<template>
    <div class="card heart-card">
        <button :class="['big-heart', { 'is-pressed': pressed }]" type="button" :aria-label="`Send ${other?.name ?? 'a'} heart`" @click="send">♥</button>
        <p class="heart-card__label">Pensando en ti<small>tap to send a heart</small></p>
        <p class="heart-card__status">
            <template v-if="!other">Invite your person to start ♥</template>
            <template v-else-if="theirs.last_at">{{ other.name }} last thought of you {{ ago(theirs.last_at) }}</template>
            <template v-else>No hearts from {{ other.name }} yet… send the first one!</template>
        </p>
        <p class="heart-card__totals" v-if="other">You've sent {{ mine.count.toLocaleString() }} · {{ other.name }} sent {{ theirs.count.toLocaleString() }}</p>
    </div>
</template>
