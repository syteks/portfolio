<script setup>
import { computed, ref } from 'vue';
import { api } from '../api.js';
import { burst, setLive, state, toast } from '../store.js';
import { MOODS } from '../moods.js';
import Sheet from './Sheet.vue';

const picking = ref(false);
const chosen = ref('');
const note = ref('');
const saving = ref(false);
const hugging = ref(false);

const mine = computed(() => state.live?.moods?.[state.me.id] ?? null);
const theirs = computed(() => (state.other ? state.live?.moods?.[state.other.id] : null) ?? null);
const otherName = computed(() => state.other?.name ?? 'them');

// A sweet line under the two moods, depending on how you both feel.
const together = computed(() => {
    const a = mine.value?.mood, b = theirs.value?.mood;
    if (a && b && a === b) return `Same mood today ✨ You two are in sync`;
    if (b && MOODS[b]?.care) return `${otherName.value} could use a little love today`;
    if (b === 'missing' || a === 'missing') return 'Every day is one day closer ♥';
    if (a && b) return 'Near or far, side by side ♥';
    if (!a && b) return `${otherName.value} shared their mood. How about you?`;
    if (a && !b) return `Waiting to hear how ${otherName.value} feels…`;
    return 'Share how you feel, it only takes a second';
});

const since = m => (m?.at ? new Date(m.at).toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' }) : '');

function open() {
    chosen.value = mine.value?.mood ?? '';
    note.value = mine.value?.note ?? '';
    picking.value = true;
}

async function save(clear = false) {
    saving.value = true;
    try {
        setLive(await api('PUT', '/mood', clear ? { mood: null } : { mood: chosen.value, note: note.value || null }));
        picking.value = false;
        if (!clear) {
            burst(10);
            toast(`${MOODS[chosen.value].emoji} ${state.other ? `${otherName.value} can see it now` : 'Saved'}`, 2200);
        }
    } catch (e) {
        toast(e.message);
    } finally {
        saving.value = false;
    }
}

async function hug() {
    if (hugging.value) return;
    hugging.value = true;
    try {
        setLive(await api('POST', '/hearts'));
        burst(22);
        toast(`💌 Hug sent to ${otherName.value}`, 2200);
    } catch (e) {
        toast(e.message);
    } finally {
        hugging.value = false;
    }
}
</script>

<template>
    <div class="card mood grid gap-4">
        <div class="text-center">
            <p class="kicker">¿Cómo estás hoy?</p>
            <p class="m-0 mt-1 font-hand text-3xl leading-none text-berry-deep">Today's mood</p>
        </div>

        <div class="mood__pair">
            <button type="button" class="mood__side mood__side--mine" :style="{ '--tint': mine ? MOODS[mine.mood].tint : '#fbf1ea' }" @click="open">
                <span class="mood__emoji" :class="{ 'mood__emoji--empty': !mine }">{{ mine ? MOODS[mine.mood].emoji : '＋' }}</span>
                <span class="mood__who">You</span>
                <span class="mood__label">{{ mine ? MOODS[mine.mood].label : 'tap to share' }}</span>
                <span v-if="mine?.note" class="mood__note">“{{ mine.note }}”</span>
                <span v-if="mine" class="mood__since">since {{ since(mine) }}</span>
            </button>

            <span class="mood__heart" aria-hidden="true">♥</span>

            <div class="mood__side" :style="{ '--tint': theirs ? MOODS[theirs.mood].tint : '#f8e6e4' }">
                <span class="mood__emoji" :class="{ 'mood__emoji--empty': !theirs }">{{ theirs ? MOODS[theirs.mood].emoji : '💭' }}</span>
                <span class="mood__who">{{ state.other?.flag }} {{ state.other?.name ?? 'Them' }}</span>
                <span class="mood__label">{{ theirs ? MOODS[theirs.mood].label : 'not shared yet' }}</span>
                <span v-if="theirs?.note" class="mood__note">“{{ theirs.note }}”</span>
                <span v-if="theirs" class="mood__since">since {{ since(theirs) }}</span>
            </div>
        </div>

        <div class="grid justify-items-center gap-2 text-center">
            <p class="m-0 font-hand text-2xl leading-tight text-berry-deep">{{ together }}</p>
            <button v-if="theirs && MOODS[theirs.mood]?.care" type="button" class="ui-btn ui-btn--primary" :disabled="hugging" @click="hug">
                Send a hug 💌
            </button>
        </div>
    </div>

    <Sheet :open="picking" title="How are you today?" @close="picking = false">
        <form class="ui-stack" @submit.prevent="save()">
            <div class="grid grid-cols-3 gap-2 sm:grid-cols-4">
                <button v-for="(m, key) in MOODS" :key="key" type="button" :aria-pressed="String(chosen === key)"
                        :class="['mood__pick', chosen === key ? 'is-chosen' : '']" :style="{ '--tint': m.tint }"
                        @click="chosen = key"><span class="text-3xl leading-none">{{ m.emoji }}</span>{{ m.label }}</button>
            </div>
            <label class="ui-field">
                <span class="ui-label">A few words <span class="ui-hint">(optional)</span></span>
                <input v-model="note" class="ui-input" maxlength="80" placeholder="Long day, but thinking of you…">
            </label>
            <div class="ui-actions">
                <button class="ui-btn ui-btn--primary flex-1" :disabled="!chosen || saving">Share my mood</button>
                <button v-if="mine" type="button" class="ui-btn ui-btn--ghost" :disabled="saving" @click="save(true)">Clear</button>
            </div>
            <p class="m-0 ui-hint">It starts fresh every midnight, so it's always about today.</p>
        </form>
    </Sheet>
</template>

<style scoped>
.mood__pair {
    position: relative;
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: .75rem;
}
.mood__side {
    display: grid;
    justify-items: center;
    align-content: start;
    gap: .25rem;
    padding: 1.1rem .75rem 1rem;
    border: 0;
    border-radius: 1.25rem;
    color: inherit;
    text-align: center;
    background: linear-gradient(160deg, #fff 0%, var(--tint) 75%);
    box-shadow: inset 0 0 0 1px rgba(200, 66, 77, .08);
    transition: background .6s ease, transform .2s cubic-bezier(.2, .8, .2, 1);
}
.mood__side--mine { cursor: pointer; }
@media (hover: hover) { .mood__side--mine:hover { transform: translateY(-2px); } }
.mood__side--mine:focus-visible { outline: 3px solid rgba(200, 66, 77, .35); outline-offset: 2px; }
.mood__emoji { font-size: 3.2rem; line-height: 1; margin-bottom: .2rem; }
.mood__emoji--empty { opacity: .55; }
.mood__who { font-size: .7rem; letter-spacing: .18em; text-transform: uppercase; color: var(--ink-soft); }
.mood__label { font-family: var(--hand); font-size: 1.35rem; line-height: 1.1; }
.mood__note { font-size: .9rem; font-style: italic; color: var(--ink-soft); }
.mood__since { font-size: .72rem; color: #a89089; }
.mood__heart {
    position: absolute;
    left: 50%;
    top: 2.2rem;
    display: grid;
    place-items: center;
    width: 2rem;
    height: 2rem;
    margin-left: -1rem;
    border-radius: 999px;
    background: #fff;
    color: var(--berry);
    box-shadow: 0 4px 12px rgba(158, 47, 58, .18);
    font-size: 1rem;
}
.mood__pick {
    display: grid;
    justify-items: center;
    gap: .25rem;
    padding: .75rem .4rem;
    border: 0;
    border-radius: 1rem;
    font-size: .85rem;
    color: var(--ink);
    background: linear-gradient(160deg, #fff, var(--tint));
    box-shadow: inset 0 0 0 1px rgba(59, 43, 43, .06);
    transition: transform .15s cubic-bezier(.2, .8, .2, 1), box-shadow .15s;
}
@media (hover: hover) { .mood__pick:hover { transform: translateY(-2px); } }
.mood__pick.is-chosen { color: var(--berry-deep); box-shadow: inset 0 0 0 2px rgba(200, 66, 77, .55); transform: scale(1.04); }

@media (prefers-reduced-motion: no-preference) {
    .mood__emoji:not(.mood__emoji--empty) { animation: mood-float 4s ease-in-out infinite; }
    .mood__side + .mood__heart + .mood__side .mood__emoji { animation-delay: -2s; }
    .mood__heart { animation: mood-beat 2.4s ease-in-out infinite; }
}
@keyframes mood-float { 50% { transform: translateY(-5px) rotate(-3deg); } }
@keyframes mood-beat { 0%, 100% { transform: scale(1); } 15% { transform: scale(1.15); } 30% { transform: scale(1); } }
</style>
