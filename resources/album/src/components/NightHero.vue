<script setup>
import SnowCanvas from './SnowCanvas.vue';

// compact: shorter header on tablets and up (activity pages), see .album-hero--compact.
defineProps({ small: Boolean, compact: Boolean, trees: { type: Boolean, default: true } });
</script>

<template>
    <header :class="['night', small ? 'album-hero' : 'hero', { 'album-hero--compact': compact }]">
        <div class="stars"></div>
        <SnowCanvas />
        <slot name="corner" />
        <div class="hero__inner"><slot /></div>
        <svg class="hero__ground" viewBox="0 0 1440 220" preserveAspectRatio="none" aria-hidden="true">
            <path fill="#e9ddd6" opacity=".35" d="M0 120 C 240 60 420 150 720 110 S 1200 50 1440 110 V220 H0 Z" />
            <g v-if="trees" fill="#2f5d50" opacity=".9">
                <path d="M190 128 l26 -70 26 70 z M200 104 l16 -46 16 46 z" />
                <path d="M1210 112 l22 -62 22 62 z M1218 92 l14 -40 14 40 z" />
                <path d="M1262 124 l16 -44 16 44 z" />
            </g>
            <path fill="#fbf4ea" d="M0 160 C 300 110 520 190 760 160 S 1180 110 1440 150 V220 H0 Z" />
        </svg>
    </header>
</template>
