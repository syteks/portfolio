<script setup>
import { computed, onBeforeUnmount, ref } from 'vue';
import PresenceBadge from './PresenceBadge.vue';
import { MOODS } from '../moods.js';
import { state } from '../store.js';

const props = defineProps({ me: Object, other: Object });
const now = ref(Date.now());
const timer = setInterval(() => (now.value = Date.now()), 15000);
onBeforeUnmount(() => clearInterval(timer));

function partsIn(tz) {
    const p = Object.fromEntries(new Intl.DateTimeFormat('en-US', {
        timeZone: tz, hour12: false, year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit', weekday: 'long',
    }).formatToParts(new Date(now.value)).map(x => [x.type, x.value]));
    return { ...p, hour: Number(p.hour) % 24, minute: Number(p.minute) };
}

const offset = tz => {
    const p = partsIn(tz);
    return Math.round((Date.UTC(+p.year, +p.month - 1, +p.day, p.hour, p.minute) - now.value) / 60000);
};

const mood = h => h < 6 ? 'probably dreaming 🌙' : h < 9 ? 'waking up ☕' : h < 12 ? 'good morning ☀️' : h < 14 ? 'lunch time 🍽'
    : h < 18 ? 'afternoon vibes 🌤' : h < 21 ? 'evening 🌆' : 'getting cozy 🛋';

const sky = h => h < 5 || h >= 21 ? ['linear-gradient(180deg,#141029,#2b2047)', 1]
    : h < 7 ? ['linear-gradient(180deg,#4b3a78,#f6a68f)', 0.35]
    : h < 17 ? ['linear-gradient(180deg,#7fbfff,#dff1ff)', 0]
    : h < 19 ? ['linear-gradient(180deg,#5b3f7a,#f7a072)', 0.2] : ['linear-gradient(180deg,#221a3f,#5b3f7a)', 0.7];

function clock(person, self) {
    const p = partsIn(person.timezone);
    const h = p.hour + p.minute / 60;
    const day = h >= 6 && h < 18;
    const t = day ? (h - 6) / 12 : ((h + 6) % 24) / 12;
    const [bg, stars] = sky(p.hour);
    return {
        person, self,
        time: String(p.hour).padStart(2, '0') + ':' + String(p.minute).padStart(2, '0'),
        weekday: p.weekday,
        mood: self ? '' : mood(p.hour),
        style: { '--sky': bg, '--stars': stars },
        orb: { cls: day ? 'is-sun' : 'is-moon', style: { left: 8 + t * 84 + '%', bottom: 18 + Math.sin(Math.PI * t) * 55 + '%' } },
    };
}

const clocks = computed(() => [clock(props.me, true), ...(props.other ? [clock(props.other, false)] : [])]);
const diff = computed(() => {
    if (!props.other) return '';
    const d = offset(props.other.timezone) - offset(props.me.timezone);
    if (d === 0) return 'same time, different sky';
    const hrs = Math.abs(d) / 60;
    const n = Number.isInteger(hrs) ? hrs : hrs.toFixed(1);
    return `${n} ${hrs === 1 ? 'hour' : 'hours'} ${d > 0 ? 'ahead' : 'behind'}`;
});
</script>

<template>
    <div class="clocks">
        <template v-for="(c, i) in clocks" :key="c.person.id">
            <div v-if="i === 1" class="clocks__between" aria-hidden="true">
                <span class="clocks__line"></span><b>♥</b><span>{{ diff }}</span><span class="clocks__line"></span>
            </div>
            <article class="card clock" :style="c.style">
                <div class="clock__sky"><span class="clock__stars"></span><span :class="['clock__orb', c.orb.cls]" :style="c.orb.style"></span><span class="clock__hill"></span></div>
                <div class="clock__body">
                    <p class="clock__who">{{ c.person.flag }} {{ c.self ? 'You' : c.person.name }}<template v-if="c.person.city"> · {{ c.person.city }}</template></p>
                    <p class="clock__time">{{ c.time }}</p>
                    <p class="clock__day">{{ c.weekday }}</p>
                    <p class="clock__mood">{{ c.mood || ' ' }}</p>
                    <p v-if="state.live?.moods?.[c.person.id]" class="m-0 mt-1 text-sm text-ink-soft">
                        {{ MOODS[state.live.moods[c.person.id].mood].emoji }} {{ c.self ? 'you feel' : 'feeling' }} {{ MOODS[state.live.moods[c.person.id].mood].label }}
                    </p>
                    <p v-if="!c.self" class="m-0 mt-3"><PresenceBadge tone="light" /></p>
                </div>
            </article>
        </template>
    </div>
</template>
