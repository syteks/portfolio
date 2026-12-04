<script setup>
import { computed, ref, watch } from 'vue';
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
            <div class="polaroids">
                <figure v-for="(p, i) in album.photos" :key="p.id" v-reveal class="polaroid"
                        :style="{ '--r': tilt(i) + 'deg', '--d': (i % 3) * 120 + 'ms', '--tape': tape(i) }">
                    <button class="polaroid__btn" type="button" @click="open = i">
                        <img :src="photoUrl(p.id, true)" :alt="p.caption || `A memory from ${album.label}`" :width="p.width" :height="p.height" loading="lazy" decoding="async">
                    </button>
                    <figcaption v-if="p.caption">{{ p.caption }}</figcaption>
                </figure>
                <PhotoUploader :album-key="album.key" variant="polaroid" @uploaded="load" />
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
