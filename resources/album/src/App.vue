<script setup>
import Icon from './components/Icon.vue';
import { computed, onMounted, ref, watch } from 'vue';
import { useRoute } from 'vue-router';
import { setHeartsLayer, setPlace, startLive, state, toast } from './store.js';

const route = useRoute();
const hearts = ref(null);
const effectIcon = computed(() => ({ snow: '❄', hearts: '💗', confetti: '🎉', petals: '🌸' })[state.occasion?.effect] ?? '❄');

function toggleSnow() {
    state.snow = !state.snow;
    localStorage.setItem('album-snow', state.snow ? 'on' : 'off');
    toast(state.snow ? `${effectIcon.value} on` : 'Effects off', 1400);
}

watch(() => route.path, setPlace, { immediate: true });

onMounted(() => {
    setHeartsLayer(hearts.value);
    startLive();
});
</script>

<template>
    <RouterView />

    <nav class="topnav" aria-label="Main">
        <RouterLink to="/" :class="{ 'is-active': route.path === '/' }" active-class="" exact-active-class=""><Icon name="home" />Home</RouterLink>
        <RouterLink to="/juntos/daily" :class="{ 'is-active': route.path.startsWith('/juntos') }" active-class="" exact-active-class=""><Icon name="sparkles" />Juntos</RouterLink>
        <RouterLink to="/admin" :class="{ 'is-active': route.path.startsWith('/admin') }" active-class="" exact-active-class=""><Icon name="pencil" />Edit</RouterLink>
    </nav>

    <button class="snow-toggle" type="button" :aria-pressed="String(state.snow)" aria-label="Toggle background effects" @click="toggleSnow">{{ effectIcon }}</button>
    <div :class="['toast', { 'is-shown': state.toast.shown }]" role="status" aria-live="polite">{{ state.toast.text }}</div>
    <div ref="hearts" class="hearts" aria-hidden="true"></div>
</template>
