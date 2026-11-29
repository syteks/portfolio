<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { api, base, photoUrl } from '../api.js';
import { burst, loadHome, nameOf, state, toast } from '../store.js';
import { fmtDate, tilt, unlockText } from '../utils.js';
import NightHero from '../components/NightHero.vue';
import IntroOverlay from '../components/IntroOverlay.vue';
import Clocks from '../components/Clocks.vue';
import HeartCard from '../components/HeartCard.vue';
import CountdownCard from '../components/CountdownCard.vue';
import LetterDialog from '../components/LetterDialog.vue';
import NewAlbumDialog from '../components/NewAlbumDialog.vue';
import PresenceBadge from '../components/PresenceBadge.vue';
import MoodCard from '../components/MoodCard.vue';
import CardShelf from '../components/CardShelf.vue';

const showIntro = ref(state.justUnlocked || new URLSearchParams(location.search).has('replay'));
const letter = ref(null);
const newAlbum = ref(false);
const years = computed(() => (home.value?.albums ?? []).filter(a => a.kind === 'year'));
const collections = computed(() => (home.value?.albums ?? []).filter(a => a.kind === 'custom'));
const error = ref('');
const home = computed(() => state.home);
const settings = computed(() => home.value?.settings ?? {});
const csrf = window.__ALBUM__.csrf;

watch(showIntro, on => {
    document.body.classList.toggle('is-locked', on);
    document.body.classList.toggle('intro-done', !on);
}, { immediate: true });

function introDone() {
    showIntro.value = false;
    state.justUnlocked = false;
    history.replaceState(history.state, '', location.pathname);
}

async function load() {
    try { await loadHome(); error.value = ''; } catch (e) { error.value = e.message; }
}

onMounted(load);
watch(() => state.version, load);

const activities = computed(() => {
    const a = home.value?.activities;
    if (!a) return [];
    return [
        { to: '/juntos/daily', emoji: '💬', title: 'Pregunta del día', text: a.daily.answered ? (a.daily.they_answered ? 'You both answered, go read ♥' : `Waiting for ${state.other?.name ?? 'them'}…`) : a.daily.question, badge: a.daily.answered ? '' : 'new' },
        { to: '/juntos/coupons', emoji: '🎟️', title: 'Love coupons', text: a.coupons ? `${a.coupons} waiting for you` : 'Give one away ♥', badge: a.coupons ? String(a.coupons) : '' },
        { to: '/juntos/bucket', emoji: '🌍', title: 'Bucket list', text: `${a.bucket.done} of ${a.bucket.total} done together`, badge: '' },
        { to: '/juntos/quiz', emoji: '🧠', title: 'How well do you know me?', text: a.quiz ? `${a.quiz} questions to play` : 'Write questions about you', badge: a.quiz ? String(a.quiz) : '' },
    ];
});

async function openLetter(l) {
    if (l.locked) {
        toast(`Patience, mi amor… it ${unlockText(l.unlocks_on)} 🔒`);
        return;
    }
    try {
        const opened = await api('POST', `/letters/${l.id}/open`);
        if (!l.opened_at) burst(20);
        l.opened_at = opened.opened_at;
        letter.value = opened;
    } catch (e) {
        if (e.status === 423) l.locked = true;
        toast(e.message);
    }
}
</script>

<template>
    <IntroOverlay v-if="showIntro" :greeting="state.occasion.greeting" @done="introDone" />

    <NightHero>
        <p class="hero__kicker hand">{{ state.occasion.greeting }}</p>
        <h1 class="hero__title">{{ settings.title ?? 'Our little story' }}</h1>
        <p class="hero__sub">{{ settings.subtitle }}</p>
        <PresenceBadge />
        <nav class="years" aria-label="Sections">
            <a href="#now">Right now</a>
            <a href="#juntos">Juntos</a>
            <a href="#albums">Our albums</a>
            <a href="#letters">Open when…</a>
            <a href="#cards">Christmas cards</a>
        </nav>
        <a class="hero__scroll" href="#now"><b>♥</b>scroll</a>
    </NightHero>

    <main class="paper page-pad">
        <p v-if="error" class="empty">{{ error }}</p>
        <div v-if="settings.intro_html" v-reveal class="note" style="--r:-1deg" v-html="settings.intro_html"></div>

        <section id="now" class="section">
            <div v-reveal class="section__head"><h2 class="section__title">Right now<span class="section__es">aunque estemos lejos</span></h2></div>
            <Clocks v-reveal :me="state.me" :other="state.other" />
            <div class="mt-6"><MoodCard v-reveal /></div>
            <div class="duo">
                <HeartCard v-reveal />
                <CountdownCard v-reveal :since="settings.together_since" />
            </div>
        </section>

        <section id="juntos" class="section">
            <div v-reveal class="section__head"><h2 class="section__title">Juntos<span class="section__es">cosas para hacer juntos</span></h2></div>
            <div class="grid gap-5 sm:grid-cols-2">
                <RouterLink v-for="(a, i) in activities" :key="a.to" v-reveal :to="a.to" :style="{ '--d': i * 90 + 'ms' }"
                            class="card relative flex items-start gap-4 text-inherit no-underline transition hover:-translate-y-1 hover:shadow-2xl">
                    <span class="text-4xl leading-none">{{ a.emoji }}</span>
                    <span class="grid gap-1">
                        <span class="font-hand text-3xl leading-none text-berry-deep">{{ a.title }}</span>
                        <span class="italic text-ink-soft">{{ a.text }}</span>
                    </span>
                    <span v-if="a.badge" class="badge absolute right-4 top-4">{{ a.badge }}</span>
                </RouterLink>
            </div>
        </section>

        <section id="albums" class="section">
            <div v-reveal class="section__head"><h2 class="section__title">Our albums<span class="section__es">un año a la vez</span></h2></div>
            <div class="shelf">
                <RouterLink v-for="(a, i) in years" :key="a.key" v-reveal class="cover" :to="`/album/${a.key}`" :style="{ '--d': (i % 3) * 120 + 'ms' }">
                    <span class="cover__stack" :style="{ '--r': tilt(i) + 'deg' }">
                        <span class="cover__photo">
                            <img v-if="a.cover" :src="photoUrl(a.cover, true)" alt="" loading="lazy" decoding="async">
                            <span v-else class="cover__empty">♥</span>
                        </span>
                    </span>
                    <span class="cover__label">{{ a.label }}</span>
                    <span v-if="a.title" class="cover__title">{{ a.title }}</span>
                    <span v-if="a.from" class="cover__dates">{{ fmtDate(a.from) }} – {{ a.current ? 'today' : fmtDate(a.to) }} <span v-if="a.current" class="badge">so far</span></span>
                    <span class="cover__meta">{{ a.count }} {{ a.count === 1 ? 'photo' : 'photos' }}<template v-if="a.notes"> · {{ a.notes === 1 ? 'a letter' : 'letters' }} inside ♥</template></span>
                </RouterLink>
            </div>

            <div v-reveal class="section__head !mb-8 !mt-20"><h3 class="section__title !text-4xl">Little collections<span class="section__es">viajes, fechas y momentos</span></h3></div>
            <div class="shelf">
                <RouterLink v-for="(a, i) in collections" :key="a.key" v-reveal class="cover" :to="`/album/${a.key}`" :style="{ '--d': (i % 3) * 120 + 'ms' }">
                    <span class="cover__stack" :style="{ '--r': tilt(i + 2) + 'deg' }">
                        <span class="cover__photo">
                            <img v-if="a.cover" :src="photoUrl(a.cover, true)" alt="" loading="lazy" decoding="async">
                            <span v-else class="cover__empty">{{ a.emoji || '♥' }}</span>
                        </span>
                    </span>
                    <span class="cover__label">{{ a.emoji }} {{ a.label }}</span>
                    <span v-if="a.date" class="cover__dates">{{ fmtDate(a.date) }}</span>
                    <span class="cover__meta">{{ a.count }} {{ a.count === 1 ? 'photo' : 'photos' }}</span>
                </RouterLink>
                <button v-reveal type="button" class="cover cover--add border-0 bg-transparent p-0" @click="newAlbum = true">
                    <span class="cover__stack" style="--r: 2deg">
                        <span class="cover__photo"><span class="polaroid-add__plus">+</span></span>
                    </span>
                    <span class="cover__label">new album</span>
                    <span class="cover__meta">a trip, a date, a moment…</span>
                </button>
            </div>
        </section>

        <section id="letters" class="section">
            <div v-reveal class="section__head"><h2 class="section__title">Open when…<span class="section__es">para cuando me necesites</span></h2></div>
            <div class="ow-grid">
                <button v-for="(l, i) in home?.letters ?? []" :key="l.id" v-reveal type="button" :style="{ '--d': (i % 4) * 90 + 'ms' }"
                        :class="['ow', { 'is-locked': l.locked, 'is-opened': l.opened_at && !l.locked }]" @click="openLetter(l)">
                    <span class="mini-envelope" aria-hidden="true"><span class="seal">{{ l.locked ? '🔒' : '♥' }}</span></span>
                    <span class="ow__title">{{ l.title }}</span>
                    <span class="ow__state">
                        <template v-if="l.locked">🔒 {{ unlockText(l.unlocks_on) }}</template>
                        <template v-else-if="l.opened_at">opened {{ fmtDate(l.opened_at, { day: 'numeric', month: 'short' }) }}</template>
                        <template v-else>from {{ nameOf(l.from) }} · tap to open</template>
                    </span>
                </button>
                <RouterLink v-reveal class="ow ow--add no-underline" to="/admin/letters?new=1">
                    <span class="mini-envelope" aria-hidden="true"><span class="seal">✎</span></span>
                    <span class="ow__title">Write one for {{ state.other?.name ?? 'your person' }}</span>
                    <span class="ow__state">sealed until they need it</span>
                </RouterLink>
            </div>
        </section>

        <section id="cards" class="section">
            <div v-reveal class="section__head"><h2 class="section__title">Tarjetas de Navidad<span class="section__es">una tradición, cada diciembre</span></h2></div>
            <CardShelf />
        </section>

        <section class="ending">
            <h2 v-reveal class="ending__title">{{ settings.ending }}</h2>
            <span class="ending__heart" aria-hidden="true">♥</span>
            <p class="ending__sign">{{ settings.signature }}</p>
            <div class="ending__actions">
                <button class="btn btn--ghost" type="button" @click="showIntro = true">Open the envelope again</button>
                <RouterLink class="btn btn--ghost" to="/admin">Add photos &amp; letters</RouterLink>
                <form method="post" :action="`${base}/lock`">
                    <input type="hidden" name="_token" :value="csrf">
                    <button class="btn btn--ghost" type="submit">Seal the album</button>
                </form>
            </div>
        </section>
    </main>

    <LetterDialog :letter="letter" @close="letter = null" />
    <NewAlbumDialog :open="newAlbum" @close="newAlbum = false" />
</template>
