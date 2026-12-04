<script setup>
import { computed, onBeforeUnmount, ref } from 'vue';
import { api } from '../api.js';
import { burst, nameOf, setLive, state, toast } from '../store.js';
import { fmtDate, todayYmd } from '../utils.js';
import DatePicker from './DatePicker.vue';

const props = defineProps({ since: String });
const now = ref(Date.now());
const timer = setInterval(() => (now.value = Date.now()), 1000);
onBeforeUnmount(() => clearInterval(timer));

const editing = ref(false);
const date = ref('');
const label = ref('');
const countdown = computed(() => state.live?.countdown);

const together = computed(() => {
    if (!props.since) return null;
    const start = new Date(props.since + 'T00:00:00');
    const today = new Date(now.value);
    let y = today.getFullYear() - start.getFullYear(), m = today.getMonth() - start.getMonth(), d = today.getDate() - start.getDate();
    if (d < 0) { m--; d += new Date(today.getFullYear(), today.getMonth(), 0).getDate(); }
    if (m < 0) { y--; m += 12; }
    const bits = [[y, 'year'], [m, 'month'], [d, 'day']].filter(([v]) => v > 0).map(([v, u]) => `${v} ${u}${v === 1 ? '' : 's'}`);
    return { days: Math.floor((now.value - start) / 86400000), detail: bits.join(', ') };
});

const remaining = computed(() => {
    const c = countdown.value;
    if (!c) return null;
    const target = new Date(c.date + 'T00:00:00');
    const ms = target - now.value;
    if (new Date(now.value).toDateString() === target.toDateString()) return { today: true };
    if (ms < 0) return { past: true };
    return { d: Math.floor(ms / 86400000), h: Math.floor(ms / 3600000) % 24, m: Math.floor(ms / 60000) % 60, s: Math.floor(ms / 1000) % 60 };
});

function edit() {
    date.value = countdown.value?.date ?? '';
    label.value = countdown.value?.label ?? '';
    editing.value = true;
}

async function save(clear = false) {
    if (!clear && !date.value) return toast('Pick a day first ♥', 1800);
    try {
        setLive(await api('PUT', '/countdown', clear ? { date: null, label: null } : { date: date.value, label: label.value || null }));
        editing.value = false;
        if (!clear) { burst(16); toast('Counting down with you ♥', 2400); }
    } catch (e) {
        toast(e.message);
    }
}
</script>

<template>
    <div class="card count-card">
        <div v-if="together">
            <p class="kicker">Together for</p>
            <p class="big-number">{{ together.days.toLocaleString() }} <small>days</small></p>
            <p class="count-card__by">{{ together.detail ? together.detail + ' · ' : '' }}since {{ fmtDate(since, { day: 'numeric', month: 'long', year: 'numeric' }) }}</p>
        </div>
        <hr v-if="together">

        <div v-if="!editing">
            <p class="kicker">Hasta verte · until I see you</p>
            <p class="big-number">
                <small v-if="!countdown">no date yet</small>
                <template v-else-if="remaining.today">Today!! 🥰</template>
                <small v-else-if="remaining.past">hope it was wonderful ♥</small>
                <template v-else>{{ remaining.d }} <small>days</small> {{ remaining.h }} <small>h</small> {{ String(remaining.m).padStart(2, '0') }} <small>m</small> {{ String(remaining.s).padStart(2, '0') }} <small>s</small></template>
            </p>
            <p class="count-card__label">{{ countdown ? (countdown.label || fmtDate(countdown.date, { weekday: 'long', day: 'numeric', month: 'long' })) : 'Tell me when ♥' }}</p>
            <p class="count-card__by" v-if="countdown?.set_by">set by {{ nameOf(countdown.set_by) }}</p>
            <p class="mt-2"><button class="linkish" type="button" @click="edit">{{ countdown ? 'change the date' : 'set the date' }}</button></p>
        </div>

        <form v-else class="count-form" @submit.prevent="save()">
            <p class="kicker">When do we see each other?</p>
            <div class="w-full max-w-xs text-left"><DatePicker v-model="date" :min="todayYmd()" :clearable="false" placeholder="Pick the day" label="Visit date" /></div>
            <input v-model="label" class="ui-input max-w-xs" type="text" maxlength="80" placeholder="what's the plan? (optional)" aria-label="Plan">
            <div class="row">
                <button class="btn" type="submit">Save ♥</button>
                <button class="btn btn--ghost" type="button" @click="editing = false">Cancel</button>
                <button v-if="countdown" class="btn btn--ghost" type="button" @click="save(true)">Clear</button>
            </div>
        </form>
    </div>
</template>
