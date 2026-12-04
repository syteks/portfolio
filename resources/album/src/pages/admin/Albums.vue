<script setup>
import Icon from '../../components/Icon.vue';
import { computed, onMounted, ref } from 'vue';
import { photoUrl } from '../../api.js';
import { loadHome, state, toast } from '../../store.js';
import { fmtDate } from '../../utils.js';
import NewAlbumDialog from '../../components/NewAlbumDialog.vue';

const creating = ref(false);
const years = computed(() => (state.home?.albums ?? []).filter(a => a.kind === 'year'));
const collections = computed(() => (state.home?.albums ?? []).filter(a => a.kind === 'custom'));

onMounted(() => loadHome().catch(e => toast(e.message)));
</script>

<template>
    <div class="ui-head">
        <div>
            <h1 class="ui-title">Albums &amp; photos</h1>
            <p class="ui-sub">A yearly album appears every 18 August. Make your own for trips, dates and little moments. You can both add photos to any album.</p>
        </div>
        <button class="ui-btn ui-btn--primary" type="button" @click="creating = true"><Icon name="plus" :size="18" /> New album</button>
    </div>

    <template v-for="[title, list] in [['Our years', years], ['Collections', collections]]" :key="title">
        <h2 class="mb-3 mt-8 text-sm font-semibold uppercase tracking-[.18em] text-ink-soft first:mt-0">{{ title }}</h2>
        <div v-if="!list.length" class="ui-empty"><b>No collections yet</b><button type="button" class="ui-btn ui-btn--soft ui-btn--sm" @click="creating = true">Create the first one</button></div>
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <RouterLink v-for="a in list" :key="a.key" :to="`/admin/albums/${a.key}`"
                        class="ui-card group flex items-center gap-4 !p-3 text-inherit no-underline transition hover:-translate-y-0.5 hover:shadow-xl">
                <span class="grid h-20 w-20 shrink-0 place-items-center overflow-hidden rounded-xl bg-blush">
                    <img v-if="a.cover" :src="photoUrl(a.cover, true)" alt="" class="h-full w-full object-cover transition group-hover:scale-105" loading="lazy">
                    <span v-else class="text-3xl">{{ a.emoji || '♥' }}</span>
                </span>
                <span class="grid min-w-0 gap-0.5">
                    <span class="truncate font-hand text-[1.75rem] leading-none text-berry-deep">{{ a.kind === 'custom' && a.emoji ? a.emoji + ' ' : '' }}{{ a.label }}</span>
                    <span v-if="a.title" class="truncate text-sm font-medium">{{ a.title }}</span>
                    <span class="ui-hint">
                        <template v-if="a.from">{{ fmtDate(a.from) }} – {{ a.current ? 'today' : fmtDate(a.to) }}</template>
                        <template v-else-if="a.date">{{ fmtDate(a.date) }}</template>
                    </span>
                    <span class="mt-1 flex flex-wrap gap-1">
                        <span class="ui-chip"><Icon name="image" :size="13" /> {{ a.count }}</span>
                        <span v-if="a.notes" class="ui-chip ui-chip--berry"><Icon name="mail" :size="13" /> {{ a.notes }}</span>
                        <span v-if="a.current" class="ui-chip ui-chip--pine">now</span>
                    </span>
                </span>
            </RouterLink>
        </div>
    </template>

    <NewAlbumDialog :open="creating" @close="creating = false" />
</template>
