<script setup>
import { computed, ref } from 'vue';
import { burst, nameOf, state } from '../store.js';
import { fmtDate, unlockText } from '../utils.js';

// "Open when…" letters wrapped in a gift: tap it a few times to unwrap, then pick a letter.
const props = defineProps({ letters: { type: Array, default: () => [] } });
const emit = defineEmits(['open']);

const TAPS = state.reduced ? 1 : 3;
const KEY = 'album-gift-open';
const remembered = () => { try { return sessionStorage.getItem(KEY) === '1'; } catch { return false; } };

const taps = ref(0);
const opened = ref(remembered());
const shaking = ref(false);
const shakeKey = ref(0);

const fresh = computed(() => props.letters.filter(l => !l.locked && !l.opened_at).length);
const hint = computed(() => {
    if (!props.letters.length) return 'Empty for now… but not for long ♥';
    if (taps.value === 0) return fresh.value ? `${fresh.value} new ${fresh.value === 1 ? 'letter' : 'letters'} inside · tap to open` : 'Tap to open';
    return ['Keep going…', 'Almost there!', ''][taps.value - 1] ?? '';
});

function tap() {
    if (opened.value) return;
    taps.value++;
    shakeKey.value++; // restarts the wiggle on every tap
    shaking.value = true;
    if (taps.value >= TAPS) {
        opened.value = true;
        burst(28);
        try { sessionStorage.setItem(KEY, '1'); } catch { /* opens again next time */ }
    }
}

function wrapAgain() {
    opened.value = false;
    taps.value = 0;
    try { sessionStorage.removeItem(KEY); } catch { /* nothing to forget */ }
}

const noteState = l => (l.locked ? `🔒 ${unlockText(l.unlocks_on)}`
    : l.opened_at ? `opened ${fmtDate(l.opened_at, { day: 'numeric', month: 'short' })}`
        : `from ${nameOf(l.from)} · new`);
</script>

<template>
    <div class="gift" :class="{ 'is-open': opened }">
        <button type="button" class="gift__stage" :disabled="opened" :aria-label="opened ? 'Gift opened' : `Open the gift, ${TAPS - taps} more ${TAPS - taps === 1 ? 'tap' : 'taps'}`" @click="tap">
            <span :key="shakeKey" class="gift__box" :class="[`is-tap-${Math.min(taps, 3)}`, { 'is-shaking': shaking && !opened }]" @animationend="shaking = false">
                <span class="gift__lid"><span class="gift__bow"></span></span>
                <span class="gift__base"></span>
                <span v-if="fresh && !opened" class="gift__badge">{{ fresh }}</span>
            </span>
            <span class="gift__glow" aria-hidden="true"></span>
        </button>
        <p v-if="!opened" class="gift__hint">{{ hint }}</p>

        <div v-if="opened" class="gift__notes">
            <button v-for="(l, i) in letters" :key="l.id" type="button" class="gift-note"
                    :class="{ 'is-locked': l.locked, 'is-new': !l.locked && !l.opened_at }"
                    :style="{ '--i': i, '--tilt': [-3, 2, -1.5, 3, -2.5, 1.5][i % 6] + 'deg' }" @click="emit('open', l)">
                <span class="gift-note__seal">{{ l.locked ? '🔒' : l.opened_at ? '💌' : '♥' }}</span>
                <span class="gift-note__title">{{ l.title }}</span>
                <span class="gift-note__state">{{ noteState(l) }}</span>
            </button>
            <RouterLink class="gift-note gift-note--add no-underline" to="/admin/letters?new=1" :style="{ '--i': letters.length, '--tilt': '1deg' }">
                <span class="gift-note__seal">✎</span>
                <span class="gift-note__title">Write one for {{ state.other?.name ?? 'your person' }}</span>
                <span class="gift-note__state">it goes into the gift</span>
            </RouterLink>
        </div>
        <button v-if="opened" type="button" class="linkish mt-4" @click="wrapAgain">wrap it up again 🎀</button>
        <RouterLink v-else-if="!letters.length" class="btn btn--ghost mt-2" to="/admin/letters?new=1">Write the first letter ✎</RouterLink>
    </div>
</template>

<style scoped>
.gift { display: grid; justify-items: center; text-align: center; }
.gift__stage { position: relative; padding: 2.5rem 2rem 1rem; border: 0; background: none; cursor: pointer; -webkit-tap-highlight-color: transparent; }
.gift__stage:disabled { cursor: default; }
.gift__stage:focus-visible { outline: 3px solid rgba(200, 66, 77, .35); outline-offset: 4px; border-radius: 1rem; }

.gift__box { position: relative; display: block; width: 180px; height: 170px; transform-origin: 50% 100%; }
.gift__base, .gift__lid { position: absolute; left: 0; right: 0; display: block; border-radius: 10px; }
.gift__base {
    bottom: 0; height: 125px; margin: 0 10px;
    background:
        linear-gradient(90deg, transparent calc(50% - 14px), #f3d27a calc(50% - 14px), #e6b94f calc(50% + 14px), transparent calc(50% + 14px)),
        linear-gradient(160deg, #e45d6a, #b8384a);
    box-shadow: 0 18px 30px rgba(158, 47, 58, .28), inset 0 -10px 18px rgba(0, 0, 0, .12);
}
.gift__lid {
    top: 18px; height: 42px; z-index: 2;
    background:
        linear-gradient(90deg, transparent calc(50% - 15px), #f6da8a calc(50% - 15px), #e9bf57 calc(50% + 15px), transparent calc(50% + 15px)),
        linear-gradient(170deg, #ee6f7b, #c8424d);
    box-shadow: 0 6px 12px rgba(120, 30, 40, .22);
    transform-origin: 20% 100%;
}
/* Bow: two loops and a knot, all pseudo-elements, so only transforms ever animate. */
.gift__bow { position: absolute; left: 50%; top: -30px; width: 0; height: 0; transition: transform .35s cubic-bezier(.2, .8, .2, 1); }
.gift__bow::before, .gift__bow::after {
    content: ''; position: absolute; top: 0; width: 46px; height: 34px;
    border: 9px solid #f0c95f; border-radius: 50% 50% 45% 45%;
    background: transparent;
}
.gift__bow::before { right: 2px; transform: rotate(-22deg); }
.gift__bow::after { left: 2px; transform: rotate(22deg); }
.gift__badge {
    position: absolute; top: 4px; right: -6px; z-index: 3;
    display: grid; place-items: center; min-width: 1.8rem; height: 1.8rem; padding: 0 .4rem;
    border-radius: 999px; background: #fff; color: var(--berry-deep); font-weight: 700; font-size: .9rem;
    box-shadow: 0 4px 10px rgba(158, 47, 58, .25);
}
.gift__glow {
    position: absolute; left: 50%; top: 55%; width: 260px; height: 260px; margin: -130px 0 0 -130px; z-index: -1;
    border-radius: 50%; background: radial-gradient(circle, rgba(255, 214, 140, .55), transparent 65%);
    opacity: 0; transform: scale(.6); pointer-events: none;
}
.gift__hint { margin: .6rem 0 0; font-family: var(--hand); font-size: 1.6rem; color: var(--berry-deep); min-height: 2rem; }

/* Each tap loosens the bow a bit more. */
.is-tap-1 .gift__bow { transform: scale(.85) rotate(-8deg); }
.is-tap-2 .gift__bow { transform: scale(.65) rotate(14deg) translateY(4px); }

.gift__notes {
    display: flex; flex-wrap: wrap; justify-content: center; gap: 1.9rem 1.25rem;
    max-width: 52rem; margin-top: 1.5rem;
}
.gift-note {
    position: relative;
    display: grid; justify-items: center; gap: .35rem; width: 168px; padding: 1.1rem .9rem 1rem;
    border: 0; border-radius: 6px; color: var(--ink); text-align: center;
    background: linear-gradient(180deg, #fffdf8, #fbf1e6);
    box-shadow: 0 10px 22px rgba(59, 43, 43, .12);
    transform: rotate(var(--tilt));
}
@media (hover: hover) {
    .gift-note:hover { transform: rotate(0) translateY(-4px); }
    /* Keeps covering the spot it left, so the pointer doesn't flicker in and out of :hover. */
    .gift-note:hover::after { content: ''; position: absolute; inset: -10px; }
}
.gift-note__seal {
    display: grid; place-items: center; width: 2.4rem; height: 2.4rem; margin-top: -2.1rem;
    border-radius: 50%; color: #fff; font-size: 1rem;
    background: radial-gradient(circle at 35% 30%, #e46a74, var(--berry) 45%, var(--berry-deep));
    box-shadow: 0 3px 0 #7f2430;
}
.gift-note__title { font-family: var(--hand); font-size: 1.45rem; line-height: 1.05; }
.gift-note__state { font-size: .68rem; letter-spacing: .12em; text-transform: uppercase; color: var(--ink-soft); }
.gift-note.is-new .gift-note__state { color: var(--berry-deep); }
.gift-note.is-locked { background: linear-gradient(180deg, #f6f1ee, #ece4df); }
.gift-note.is-locked .gift-note__seal { background: radial-gradient(circle at 35% 30%, #c9bfb7, #9c8f86 60%, #7d7069); box-shadow: 0 3px 0 #61564f; }
.gift-note--add { background: repeating-linear-gradient(135deg, #fdf8f4 0 10px, #faf1ea 10px 20px); box-shadow: none; outline: 2px dashed #ead8cd; outline-offset: -2px; }
.gift-note--add:focus-visible { outline: 2px solid #e05d6f; outline-offset: 3px; }
.gift-note--add .gift-note__seal { background: var(--blush); color: var(--berry-deep); box-shadow: none; font-size: 1.2rem; }

@media (prefers-reduced-motion: no-preference) {
    .gift__box:not(.is-shaking) { animation: gift-idle 3.2s ease-in-out infinite; }
    .gift.is-open .gift__box { animation: none; }
    .gift__box.is-shaking { animation: gift-shake .45s cubic-bezier(.36, .07, .19, .97); }
    .gift.is-open .gift__lid { animation: gift-lid .7s cubic-bezier(.2, .8, .2, 1) forwards; }
    .gift.is-open .gift__glow { animation: gift-glow 1.2s ease-out forwards; }
    .gift.is-open .gift-note { animation: note-out .55s cubic-bezier(.2, .9, .25, 1.15) backwards; animation-delay: calc(.25s + var(--i) * 70ms); }
    .gift-note { transition: transform .25s cubic-bezier(.2, .8, .2, 1); }
}
@media (prefers-reduced-motion: reduce) {
    .gift.is-open .gift__lid { transform: translate(40px, -60px) rotate(25deg); opacity: 0; }
}
@keyframes gift-idle { 0%, 100% { transform: none; } 50% { transform: translateY(-4px) rotate(-1deg); } }
@keyframes gift-shake {
    15% { transform: rotate(-7deg) scale(1.03); } 35% { transform: rotate(6deg); }
    55% { transform: rotate(-4deg); } 75% { transform: rotate(2deg); } 100% { transform: none; }
}
@keyframes gift-lid { 40% { transform: translate(10px, -70px) rotate(-12deg); } 100% { transform: translate(70px, -40px) rotate(28deg); opacity: 0; } }
@keyframes gift-glow { 30% { opacity: 1; transform: scale(1.05); } 100% { opacity: .35; transform: scale(1); } }
@keyframes note-out { from { opacity: 0; transform: translateY(-60px) scale(.5) rotate(0); } to { opacity: 1; transform: rotate(var(--tilt)); } }
</style>
