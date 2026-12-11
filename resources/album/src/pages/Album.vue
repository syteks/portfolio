<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { api, photoUrl } from '../api.js';
import { state } from '../store.js';
import { fmtDate, tape, tilt } from '../utils.js';
import NightHero from '../components/NightHero.vue';
import Lightbox from '../components/Lightbox.vue';
import PhotoUploader from '../components/PhotoUploader.vue';

const props = defineProps({ albumKey: String });
const album = ref(null);
const error = ref('');
const open = ref(null);

document.body.classList.add('intro-done');

async function load() {
    try { album.value = await api('GET', `/albums/${props.albumKey}`); error.value = ''; } catch (e) { error.value = e.message; }
}

watch(() => props.albumKey, load, { immediate: true });
watch(() => state.version, load);

const notes = computed(() => (album.value?.notes ?? []).filter(n => n.html));
const wroteMine = computed(() => notes.value.some(n => n.user === state.me.id));
const fmt = d => fmtDate(d, { day: 'numeric', month: 'long', year: 'numeric' });

// As many 250px+ columns as fit, at most three.
const grid = ref(null);
const perRow = ref(1);
const ro = new ResizeObserver(([e]) => {
    const gap = parseFloat(getComputedStyle(e.target).columnGap) || 0;
    perRow.value = Math.max(1, Math.min(3, Math.floor((e.contentRect.width + gap) / (250 + gap))));
});
watch(grid, (el, old) => { if (old) ro.unobserve(old); if (el) ro.observe(el); }, { flush: 'post' });
onBeforeUnmount(() => ro.disconnect());

// Masonry in reading order: each photo joins the shortest column so far, so 1, 2, 3 run across the top.
// The add tile counts as one more item and ends whichever column is shortest after the photos.
const shortest = cols => cols.reduce((a, b) => (b.h < a.h ? b : a));
const columns = computed(() => {
    const photos = album.value?.photos ?? [];
    const cols = Array.from({ length: Math.min(perRow.value, photos.length + 1) }, () => ({ h: 0, items: [] }));
    photos.forEach((p, i) => {
        const col = shortest(cols);
        col.items.push({ p, i });
        // Photo height plus frame, caption and gap, in column widths.
        col.h += (p.width && p.height ? p.height / p.width : 1) + (p.caption ? 0.3 : 0.25);
    });
    return cols;
});
const addCol = computed(() => columns.value.indexOf(shortest(columns.value)));
</script>

<template>
    <NightHero small :trees="false">
        <template #corner><RouterLink class="back" to="/#albums">← all albums</RouterLink></template>
        <template v-if="album">
            <p class="album-hero__label">{{ album.kind === 'custom' && album.emoji ? album.emoji + ' ' : '' }}{{ album.label }}</p>
            <h1 v-if="album.kind === 'year' && album.title" class="hero__title" style="font-size: clamp(2.2rem, 8vw, 4.2rem)">{{ album.title }}</h1>
            <p v-if="album.from" class="album-hero__dates">{{ fmt(album.from) }} – {{ album.current ? 'today' : fmt(album.to) }}</p>
            <p v-else-if="album.date" class="album-hero__dates">{{ fmt(album.date) }}</p>
            <p v-if="album.subtitle" class="hero__sub">{{ album.subtitle }}</p>
        </template>
    </NightHero>

    <main class="paper page-pad">
        <p v-if="error" class="empty">{{ error }}</p>
        <section v-if="album" class="chapter">
            <div ref="grid" class="polaroids" :style="{ '--cols': perRow }">
                <div v-for="(col, c) in columns" :key="c" class="polaroids__col">
                    <div v-for="{ p, i } in col.items" :key="p.id" v-reveal class="polaroid"
                         :style="{ '--r': tilt(i) + 'deg', '--d': c * 120 + 'ms', '--tape': tape(i) }">
                        <figure class="polaroid__paper">
                            <button class="polaroid__btn" type="button" @click="open = i">
                                <img :src="photoUrl(p.id, true)" :alt="p.caption || `A memory from ${album.label}`" :width="p.width" :height="p.height" loading="lazy" decoding="async">
                            </button>
                            <figcaption v-if="p.caption">{{ p.caption }}</figcaption>
                        </figure>
                    </div>
                    <div :id="`polaroids-end-${c}`"></div>
                </div>
                <!-- Teleported, so moving the tile to another column keeps a running upload and its errors. -->
                <Teleport defer :to="`#polaroids-end-${addCol}`">
                    <PhotoUploader :album-key="album.key" variant="polaroid" @uploaded="load" />
                </Teleport>
            </div>

            <details v-for="note in notes" :key="note.user" v-reveal class="letter">
                <summary>
                    <span class="mini-envelope" aria-hidden="true"><span class="seal">♥</span></span>
                    <span class="letter__label">{{ note.user === state.me.id ? 'Your letter' : `A letter from ${note.name}` }}<small>tap to open</small></span>
                </summary>
                <div class="letter__paper" v-html="note.html"></div>
            </details>

            <div class="mt-10 flex flex-wrap justify-center gap-3">
                <RouterLink v-if="!wroteMine" class="ui-btn ui-btn--soft" :to="`/admin/albums/${album.key}#letter`">✍️ Write your letter for this album</RouterLink>
                <RouterLink class="ui-btn ui-btn--ghost" :to="`/admin/albums/${album.key}`">Edit captions &amp; order</RouterLink>
            </div>
        </section>

        <nav v-if="album && (album.previous || album.next)" class="pager" aria-label="Albums">
            <span><RouterLink v-if="album.previous" :to="`/album/${album.previous}`">← previous year</RouterLink></span>
            <span><RouterLink v-if="album.next" :to="`/album/${album.next}`">next year →</RouterLink></span>
        </nav>
    </main>

    <Lightbox v-if="album" v-model:index="open" :photos="album.photos" />
</template>
