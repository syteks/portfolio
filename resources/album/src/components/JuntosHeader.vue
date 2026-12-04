<script setup>
import NightHero from './NightHero.vue';

defineProps({ title: String, es: String });
document.body.classList.add('intro-done');

const tabs = [
    ['/juntos/daily', '💬', 'Daily'],
    ['/juntos/coupons', '🎟️', 'Coupons'],
    ['/juntos/bucket', '🌍', 'Bucket list'],
    ['/juntos/quiz', '🧠', 'Quiz'],
    ['/juntos/board', '🎲', 'Board game'],
    ['/juntos/calendar', '📅', 'Calendar'],
    ['/juntos/help', '🤝', 'Help list'],
];
</script>

<template>
    <NightHero small :trees="false">
        <template #corner><RouterLink class="back" to="/#juntos">← home</RouterLink></template>
        <p class="album-hero__label">{{ title }}</p>
        <p class="album-hero__dates">{{ es }}</p>
        <nav class="years" aria-label="Activities">
            <RouterLink v-for="[to, emoji, label] in tabs" :key="to" :to="to" :style="$route.path === to ? 'background: rgba(255,255,255,.2)' : ''">{{ emoji }} {{ label }}</RouterLink>
        </nav>
    </NightHero>
</template>
