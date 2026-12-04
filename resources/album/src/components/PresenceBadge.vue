<script setup>
import { computed, onBeforeUnmount, ref } from 'vue';
import { state } from '../store.js';
import { ago } from '../utils.js';

// tone: "dark" on night backgrounds, "light" on paper.
defineProps({ tone: { type: String, default: 'dark' } });

const PLACES = {
    home: 'on the home page',
    album: 'looking at photos 📷',
    daily: "answering today's question 💬",
    coupons: 'looking at coupons 🎟️',
    bucket: 'on the bucket list 🌍',
    quiz: 'playing the quiz 🧠',
    board: 'on the board game 🎲',
    calendar: 'looking at our calendar 📅',
    help: 'on the help list 🤝',
    edit: 'adding something new ✎',
};

const now = ref(Date.now());
const timer = setInterval(() => (now.value = Date.now()), 30000);
onBeforeUnmount(() => clearInterval(timer));

const seen = computed(() => (state.other ? state.live?.presence?.[state.other.id] : null));
const text = computed(() => {
    now.value; // re-render "x minutes ago"
    if (!state.other) return '';
    if (seen.value?.online) return `${state.other.name} is here now · ${PLACES[seen.value.where] ?? PLACES.home}`;
    if (seen.value?.at) return `${state.other.name} was here ${ago(seen.value.at)}`;
    return `${state.other.name} hasn't visited yet`;
});
</script>

<template>
    <span v-if="state.other" :class="['presence', `presence--${tone}`, { 'is-online': seen?.online }]" role="status">
        <span class="presence__dot" aria-hidden="true"></span>{{ text }}
    </span>
</template>
