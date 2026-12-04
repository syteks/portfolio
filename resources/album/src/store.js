import { reactive } from 'vue';
import { api, base } from './api.js';
import { MOODS } from './moods.js';

const boot = window.__ALBUM__;
const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;

export const state = reactive({
    me: boot.me,
    other: boot.other,
    isOwner: boot.isOwner,
    // Today's greeting + background effect (birthday, Christmas, Valentine's…), from the server.
    occasion: boot.occasion,
    justUnlocked: boot.justUnlocked,
    reduced,
    home: null,
    live: null,
    // Bumped whenever the other person changes something; pages watch it to refetch.
    version: 0,
    toast: { text: '', shown: false },
    snow: localStorage.getItem('album-snow') !== 'off' && !reduced,
    where: 'home',
    // Open sheets/dialogs; background effects pause while > 0 so the overlay animates smoothly.
    overlays: 0,
});

export const overlayOpened = () => state.overlays++;
export const overlayClosed = () => (state.overlays = Math.max(0, state.overlays - 1));

const placeFor = path => path.startsWith('/album') ? 'album' : path.startsWith('/admin') ? 'edit'
    : (path.match(/^\/juntos\/(daily|coupons|bucket|quiz|board|calendar|help)/) ?? [])[1] ?? 'home';

export const nameOf = uid => (uid === state.me?.id ? 'you' : uid === state.other?.id ? state.other.name : 'someone');

let toastTimer = 0;
export function toast(text, ms = 4200) {
    state.toast.text = text;
    state.toast.shown = true;
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => (state.toast.shown = false), ms);
}

let heartsEl = null;
export const setHeartsLayer = el => (heartsEl = el);

export function burst(count = 26) {
    if (reduced || !heartsEl) return;
    const colors = ['#ff8fa0', '#ffb3c1', '#e0b46a', '#ffd6dc', '#c8424d'];
    for (let i = 0; i < count; i++) {
        const h = document.createElement('span');
        h.className = 'heart-pop';
        h.textContent = '♥';
        h.style.left = Math.random() * 100 + 'vw';
        h.style.setProperty('--s', Math.random() * 1.6 + 0.8 + 'rem');
        h.style.setProperty('--c', colors[i % colors.length]);
        h.style.setProperty('--t', Math.random() * 1.6 + 2.4 + 's');
        h.style.setProperty('--d', Math.random() * 0.9 + 's');
        h.style.setProperty('--x', Math.random() * 30 - 15 + 'vw');
        h.style.setProperty('--r', Math.random() * 60 - 30 + 'deg');
        h.addEventListener('animationend', () => h.remove());
        heartsEl.appendChild(h);
    }
}

export async function loadHome() {
    state.home = await api('GET', '/home');
    state.occasion = state.home.occasion;
    applyLive(state.home.live, false);
    return state.home;
}

const seenKey = () => 'album-seen-hearts-' + state.other?.id;

/** Toasts when the other person sent hearts (now, or while you were away) or just came in. */
function applyLive(live, fresh) {
    const previous = state.live;
    state.live = live;

    // Only for real arrivals, not a quick tab switch: away for at least 5 minutes before.
    const before = previous?.presence?.[state.other?.id];
    const awayLong = !before?.at || Date.now() - new Date(before.at) > 5 * 60 * 1000;
    if (previous && fresh && state.other && !before?.online && awayLong && live?.presence?.[state.other.id]?.online) {
        toast(`💚 ${state.other.name} just came in`, 4200);
    }

    const newMood = live?.moods?.[state.other?.id];
    if (previous && fresh && newMood && newMood.at !== previous.moods?.[state.other.id]?.at) {
        toast(`${MOODS[newMood.mood]?.emoji ?? '💭'} ${state.other.name} is ${MOODS[newMood.mood]?.label ?? 'sharing a mood'} today`, 4500);
    }

    const theirs = live?.hearts?.[state.other?.id]?.count ?? 0;
    const seen = Number(localStorage.getItem(seenKey()) ?? theirs);
    if (state.other && theirs > seen) {
        const n = theirs - seen;
        toast(fresh ? `💌 ${state.other.name} is thinking of you right now`
            : `💌 ${state.other.name} sent you ${n} ${n === 1 ? 'heart' : 'hearts'} while you were away`, 5200);
        burst(18);
    }
    if (state.other) localStorage.setItem(seenKey(), String(theirs));

    if (previous && live.version !== previous.version) state.version++;
}

export function setLive(live) {
    applyLive(live, true);
}

// Idle lock: after album.idle_minutes without taps, keys or scrolling the page locks itself.
// The server enforces the same limit; polls only count as activity when they say "active".
const idleMs = (boot.idleMinutes ?? 60) * 60000;
let lastInput = Date.now();
let reported = lastInput;
['pointerdown', 'keydown', 'wheel', 'touchstart', 'scroll'].forEach(type =>
    addEventListener(type, () => (lastInput = Date.now()), { passive: true, capture: true }));

function lock() {
    clearInterval(timer);
    const form = new FormData();
    form.append('_token', boot.csrf);
    fetch(`${base}/lock`, { method: 'POST', body: form, credentials: 'same-origin' }).finally(() => location.reload());
}

let timer = 0;
const tick = async () => {
    if (Date.now() - lastInput > idleMs) return lock();
    if (document.hidden) return;
    const active = lastInput > reported;
    try {
        applyLive(await api('POST', '/live', { where: state.where, active }), true);
        if (active) reported = lastInput;
    } catch (e) {
        if (e.status === 404 || e.status === 419) location.reload(); // session ended: show the lock page
    }
};

/** Poll + presence heartbeat every 30s while the tab is visible; say goodbye when it closes. */
export function startLive() {
    clearInterval(timer);
    timer = setInterval(tick, 30000);
    document.addEventListener('visibilitychange', () => (document.hidden ? goodbye() : tick()));
    window.addEventListener('pagehide', goodbye);
    return tick();
}

let lastWhere = '';
export function setPlace(path) {
    state.where = placeFor(path);
    if (lastWhere && lastWhere !== state.where) tick();
    lastWhere = state.where;
}

function goodbye() {
    const form = new FormData();
    form.append('_token', window.__ALBUM__.csrf);
    navigator.sendBeacon?.(`${base}/api/presence/leave`, form);
}
