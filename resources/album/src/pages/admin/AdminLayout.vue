<script setup>
import Icon from '../../components/Icon.vue';
import { state } from '../../store.js';
import PresenceBadge from '../../components/PresenceBadge.vue';

document.body.classList.add('intro-done');

const links = [
    ['/admin/albums', 'image', 'Albums & photos'],
    ['/admin/letters', 'mail', 'Letters'],
    ['/admin/cards', 'tree', 'Christmas cards'],
    ['/admin/questions', 'message', 'Daily questions'],
    ['/admin/account', 'user', 'My account'],
    ...(state.isOwner ? [['/admin/settings', 'sliders', 'Settings']] : []),
];
</script>

<template>
    <div class="min-h-svh bg-cream page-pad">
        <header class="relative overflow-hidden bg-night text-[#fdf2e6]">
            <div class="stars"></div>
            <div class="relative mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 pb-6 pt-5 sm:px-6">
                <RouterLink to="/" class="flex items-center gap-3 text-inherit no-underline">
                    <span class="grid h-11 w-11 place-items-center rounded-full bg-white/10 text-[#ff9aa6]"><Icon name="heart" :size="22" /></span>
                    <span>
                        <span class="block font-hand text-3xl leading-none text-[#ff9aa6]">Our little space</span>
                        <span class="block text-xs uppercase tracking-[.2em] text-[#cdb7c9]">edit &amp; add</span>
                    </span>
                </RouterLink>
                <span class="flex items-center gap-2 rounded-full bg-white/10 py-1 pl-1 pr-3 text-sm">
                    <span class="grid h-8 w-8 place-items-center rounded-full bg-[#ff9aa6] font-semibold text-night">{{ state.me.name?.[0] ?? '♥' }}</span>
                    {{ state.me.name }}
                </span>
            </div>
            <div class="relative mx-auto max-w-6xl px-4 pb-5 sm:px-6"><PresenceBadge /></div>
        </header>

        <div class="mx-auto grid max-w-6xl gap-6 px-4 py-6 sm:px-6 lg:grid-cols-[15rem_1fr] lg:py-10">
            <nav class="-mx-4 flex gap-2 overflow-x-auto px-4 pb-1 lg:sticky lg:top-6 lg:mx-0 lg:flex-col lg:self-start lg:overflow-visible lg:px-0" aria-label="Edit">
                <RouterLink v-for="[to, icon, label] in links" :key="to" :to="to"
                            class="flex shrink-0 items-center gap-2.5 whitespace-nowrap rounded-full border border-[#f1e5dc] bg-white px-4 py-2.5 text-sm text-ink-soft no-underline shadow-sm transition hover:text-ink lg:rounded-xl lg:border-transparent lg:bg-transparent lg:shadow-none lg:hover:bg-white"
                            active-class="!border-berry/20 !bg-white !text-berry-deep lg:!shadow-sm">
                    <Icon :name="icon" :size="18" />{{ label }}
                </RouterLink>
            </nav>
            <main class="min-w-0"><RouterView /></main>
        </div>
    </div>
</template>
