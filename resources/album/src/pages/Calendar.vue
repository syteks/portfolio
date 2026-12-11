<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue';
import { api } from '../api.js';
import { burst, nameOf, state, toast } from '../store.js';
import { fmtDate, todayYmd } from '../utils.js';
import JuntosHeader from '../components/JuntosHeader.vue';
import Sheet from '../components/Sheet.vue';
import DatePicker from '../components/DatePicker.vue';

const KINDS = {
    together: { emoji: '🫶', label: 'Together' },
    date: { emoji: '💕', label: 'Date' },
    call: { emoji: '📞', label: 'Call' },
    trip: { emoji: '✈️', label: 'Trip' },
    moment: { emoji: '✨', label: 'Moment' },
    plan: { emoji: '📌', label: 'Plan' },
};
const AUTO = { birthday: '🎂', anniversary: '💍', help: '🤝' };
const REPEATS = { none: "Doesn't repeat", weekly: 'Every week', monthly: 'Every month', yearly: 'Every year' };
const WEEKDAYS = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];

const pad = n => String(n).padStart(2, '0');
const ymd = d => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
const parse = s => new Date(+s.slice(0, 4), +s.slice(5, 7) - 1, +s.slice(8, 10));

const today = todayYmd();
const month = ref(today.slice(0, 7));
const selected = ref(today);
const data = ref({ events: [], upcoming: [] });
const editing = ref(null); // null | 'new' | event id
const busy = ref(false);
const form = reactive({ title: '', kind: 'moment', date: today, end: '', time: '', repeat: 'none', until: '', important: false, note: '' });

const emojiOf = e => (e.auto ? AUTO[e.kind] ?? '⭐' : KINDS[e.kind]?.emoji ?? '✨');
const timeOf = e => (e.starts_at ? new Date(e.starts_at).toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' }) : '');
const monthLabel = computed(() => parse(month.value + '-01').toLocaleDateString('en-GB', { month: 'long', year: 'numeric' }));

// 6-week grid starting on the Monday on or before the 1st.
const grid = computed(() => {
    const first = parse(month.value + '-01');
    const start = new Date(first);
    start.setDate(1 - ((first.getDay() + 6) % 7));
    return Array.from({ length: 42 }, (_, i) => {
        const d = new Date(start);
        d.setDate(start.getDate() + i);
        return { ymd: ymd(d), day: d.getDate(), inMonth: d.getMonth() === first.getMonth() };
    });
});

// Every day an entry covers (trips span several), for the grid and the day list.
const byDay = computed(() => {
    const map = {};
    for (const e of data.value.events) {
        const d = parse(e.date), last = e.end ?? e.date;
        for (let i = 0; i < 62 && ymd(d) <= last; i++, d.setDate(d.getDate() + 1)) (map[ymd(d)] ??= []).push(e);
    }
    return map;
});
const dayEvents = computed(() => byDay.value[selected.value] ?? []);

async function load() {
    try { data.value = await api('GET', `/calendar?month=${month.value}`); } catch (e) { toast(e.message); }
}

function shift(n) {
    const d = parse(month.value + '-01');
    d.setMonth(d.getMonth() + n);
    month.value = ymd(d).slice(0, 7);
}

function goToday() {
    month.value = today.slice(0, 7);
    selected.value = today;
}

function pick(cell) {
    selected.value = cell.ymd;
    if (!cell.inMonth) month.value = cell.ymd.slice(0, 7);
}

function startNew() {
    Object.assign(form, { title: '', kind: 'moment', date: selected.value, end: '', time: '', repeat: 'none', until: '', important: false, note: '' });
    editing.value = 'new';
}

function startEdit(e) {
    Object.assign(form, {
        title: e.title, kind: e.kind, date: e.first_date, end: e.first_end ?? '', time: e.time ?? '',
        repeat: e.repeat, until: e.until ?? '', important: e.important, note: e.note ?? '',
    });
    editing.value = e.id;
}

async function save() {
    if (busy.value) return;
    busy.value = true;
    const body = { ...form, end: form.end || null, time: form.time || null, until: form.repeat !== 'none' ? form.until || null : null, note: form.note || null };
    try {
        data.value = editing.value === 'new'
            ? await api('POST', `/calendar?month=${month.value}`, body)
            : await api('PUT', `/calendar/${editing.value}?month=${month.value}`, body);
        if (editing.value === 'new') burst(form.important ? 24 : 10);
        editing.value = null;
        toast('Saved to our calendar ♥', 1800);
    } catch (e) { toast(e.message); } finally { busy.value = false; }
}

async function remove() {
    if (busy.value || !confirm(form.repeat !== 'none' ? 'Delete this and every repeat?' : 'Delete this?')) return;
    busy.value = true;
    try {
        data.value = await api('DELETE', `/calendar/${editing.value}?month=${month.value}`);
        editing.value = null;
    } catch (e) { toast(e.message); } finally { busy.value = false; }
}

onMounted(load);
watch(month, load);
watch(() => state.version, () => !editing.value && load());
</script>

<template>
    <JuntosHeader title="Nuestro calendario" es="todos nuestros momentos" />

    <main class="paper page-pad">
        <section class="section cal-page !pt-10">
            <div class="card cal !p-4 sm:!p-6">
                <div class="cal__head">
                    <button type="button" class="cal__nav" aria-label="Previous month" @click="shift(-1)">‹</button>
                    <h2 class="cal__title">{{ monthLabel }}</h2>
                    <button type="button" class="cal__nav" aria-label="Next month" @click="shift(1)">›</button>
                </div>
                <div class="mb-3 flex justify-center gap-2">
                    <button type="button" class="btn btn--ghost !py-1 !text-sm" @click="goToday">Today</button>
                    <button type="button" class="btn !py-1 !text-sm" @click="startNew">+ Add</button>
                </div>

                <div class="cal__grid" role="grid" :aria-label="monthLabel">
                    <span v-for="w in WEEKDAYS" :key="w" class="cal__wd">{{ w }}</span>
                    <button v-for="c in grid" :key="c.ymd" type="button" role="gridcell"
                            :class="['cal__day', { 'is-out': !c.inMonth, 'is-today': c.ymd === today, 'is-selected': c.ymd === selected, 'is-important': byDay[c.ymd]?.some(e => e.important) }]"
                            :aria-label="`${fmtDate(c.ymd)}${byDay[c.ymd] ? `, ${byDay[c.ymd].length} planned` : ''}`" @click="pick(c)">
                        <span class="cal__n">{{ c.day }}</span>
                        <span class="cal__dots">
                            <span v-for="e in (byDay[c.ymd] ?? []).slice(0, 3)" :key="e.id + e.date">{{ emojiOf(e) }}</span>
                            <small v-if="(byDay[c.ymd] ?? []).length > 3">+{{ byDay[c.ymd].length - 3 }}</small>
                        </span>
                    </button>
                </div>
            </div>

            <div class="cal-page__side">
                <div class="mt-6 grid gap-3">
                    <div class="flex items-baseline justify-between gap-3">
                        <h3 class="m-0 font-hand text-3xl text-berry-deep">{{ selected === today ? 'Today' : fmtDate(selected, { weekday: 'long', day: 'numeric', month: 'long' }) }}</h3>
                        <button type="button" class="linkish" @click="startNew">+ add on this day</button>
                    </div>
                    <p v-if="!dayEvents.length" class="m-0 text-ink-soft">Nothing yet. A good day for a call? 📞</p>
                    <article v-for="e in dayEvents" :key="e.id + e.date" class="event card !p-4" :class="{ 'is-important': e.important }">
                        <span class="event__emoji">{{ emojiOf(e) }}</span>
                        <div class="min-w-0 flex-1">
                            <p class="m-0 font-medium">{{ e.important ? '⭐ ' : '' }}{{ e.title }}</p>
                            <p class="m-0 text-sm text-ink-soft">
                                <template v-if="timeOf(e)">{{ timeOf(e) }} your time · </template>
                                <template v-if="e.end">{{ fmtDate(e.date, { day: 'numeric', month: 'short' }) }} – {{ fmtDate(e.end, { day: 'numeric', month: 'short' }) }} · </template>
                                <template v-if="e.repeat !== 'none'">{{ REPEATS[e.repeat].toLowerCase() }} · </template>
                                {{ e.auto ? 'automatic' : `added by ${nameOf(e.added_by)}` }}
                            </p>
                            <p v-if="e.note" class="m-0 mt-1 text-sm">{{ e.note }}</p>
                        </div>
                        <button v-if="e.can_edit" type="button" class="linkish" @click="startEdit(e)">edit</button>
                    </article>
                </div>

                <div v-if="data.upcoming.length" class="mt-10 grid gap-2">
                    <h3 class="m-0 font-hand text-3xl text-berry-deep">Coming up</h3>
                    <button v-for="e in data.upcoming" :key="e.id + e.date" type="button" class="upcoming" :class="{ 'is-important': e.important }"
                            @click="month = e.date.slice(0, 7); selected = e.date">
                        <span class="text-2xl">{{ emojiOf(e) }}</span>
                        <span class="min-w-0 flex-1 text-left">{{ e.title }}</span>
                        <span class="text-sm text-ink-soft">{{ e.date === today ? 'today' : fmtDate(e.date, { weekday: 'short', day: 'numeric', month: 'short' }) }}</span>
                    </button>
                </div>
            </div>
        </section>
    </main>

    <Sheet :open="!!editing" :title="editing === 'new' ? 'Add to our calendar' : 'Edit'" @close="editing = null">
        <form class="ui-stack" @submit.prevent="save">
            <label class="ui-field"><span class="ui-label">What</span>
                <input v-model="form.title" class="ui-input" maxlength="120" required placeholder="Video call, trip to Medellín, our first kiss…">
            </label>
            <div class="flex flex-wrap gap-2">
                <button v-for="(k, key) in KINDS" :key="key" type="button" :aria-pressed="String(form.kind === key)"
                        :class="['kind', { 'is-chosen': form.kind === key }]" @click="form.kind = key">{{ k.emoji }} {{ k.label }}</button>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div class="ui-field"><span class="ui-label">Date</span><DatePicker v-model="form.date" label="Date" :clearable="false" /></div>
                <div class="ui-field"><span class="ui-label">Until <span class="ui-hint">(trips)</span></span><DatePicker v-model="form.end" :min="form.date" label="End date" placeholder="One day" /></div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <label class="ui-field"><span class="ui-label">Time <span class="ui-hint">(optional)</span></span><input v-model="form.time" type="time" class="ui-input"></label>
                <label class="ui-field"><span class="ui-label">Repeats</span>
                    <select v-model="form.repeat" class="ui-select"><option v-for="(label, key) in REPEATS" :key="key" :value="key">{{ label }}</option></select>
                </label>
            </div>
            <div v-if="form.repeat !== 'none'" class="ui-field"><span class="ui-label">Repeat until <span class="ui-hint">(optional)</span></span>
                <DatePicker v-model="form.until" :min="form.date" label="Repeat until" placeholder="Forever ♥" />
            </div>
            <label class="flex items-center gap-2"><input v-model="form.important" type="checkbox" class="h-5 w-5 accent-[#c8424d]"> ⭐ Important date</label>
            <label class="ui-field"><span class="ui-label">Note <span class="ui-hint">(optional)</span></span>
                <textarea v-model="form.note" class="ui-textarea" rows="2" maxlength="500"></textarea>
            </label>
            <p v-if="form.time" class="m-0 ui-hint">Times are in your timezone; {{ state.other?.name ?? 'they' }} will see it in theirs.</p>
            <div class="ui-actions">
                <button class="ui-btn ui-btn--primary flex-1" :disabled="busy || !form.title.trim() || !form.date">Save</button>
                <button v-if="editing !== 'new'" type="button" class="ui-btn ui-btn--ghost" :disabled="busy" @click="remove">Delete</button>
            </div>
        </form>
    </Sheet>
</template>

<style scoped>
.cal-page { max-width: 52rem; }
/* Laptops: the month on the left, the chosen day and what's coming up beside it. */
@media (min-width: 1024px) {
    .cal-page { max-width: 72rem; display: grid; grid-template-columns: minmax(0, 3fr) minmax(0, 2fr); gap: 2.5rem; align-items: start; }
    .cal-page__side > :first-child { margin-top: 0; }
}
@media (min-width: 1024px) and (min-height: 760px) { .cal { position: sticky; top: 1.5rem; } }
.cal__head { display: flex; align-items: center; justify-content: space-between; gap: 1rem; margin-bottom: .5rem; }
.cal__title { margin: 0; font-family: var(--hand); font-size: 2.2rem; color: var(--berry-deep); text-transform: capitalize; }
.cal__nav { width: 2.6rem; height: 2.6rem; border: 0; border-radius: 999px; background: #fbf1ea; font-size: 1.6rem; line-height: 1; color: var(--berry-deep); }
.cal__nav:hover { background: #f6e3d8; }
.cal__grid { display: grid; grid-template-columns: repeat(7, 1fr); gap: .3rem; }
.cal__wd { padding: .2rem 0; text-align: center; font-size: .7rem; letter-spacing: .12em; text-transform: uppercase; color: var(--ink-soft); }
.cal__day {
    position: relative; display: grid; align-content: start; justify-items: center; gap: .15rem;
    min-height: 4.2rem; padding: .35rem .15rem; border: 0; border-radius: .8rem;
    background: #fdf8f3; color: var(--ink); transition: background .15s, transform .15s;
}
.cal__day:hover { background: #f8ebe2; }
.cal__day.is-out { opacity: .4; }
.cal__day.is-today .cal__n { background: var(--berry); color: #fff; }
.cal__day.is-selected { box-shadow: inset 0 0 0 2px rgba(200, 66, 77, .6); background: #fff; }
.cal__day.is-important { background: linear-gradient(160deg, #fff, #fde6c9); }
.cal__n { display: grid; place-items: center; min-width: 1.7rem; height: 1.7rem; border-radius: 999px; font-size: .85rem; }
.cal__dots { display: flex; flex-wrap: wrap; justify-content: center; gap: 1px; font-size: .9rem; line-height: 1.1; }
.cal__dots small { font-size: .65rem; color: var(--ink-soft); }
.event { display: flex; align-items: flex-start; gap: .9rem; }
.event.is-important { box-shadow: inset 4px 0 0 #e9bf57, 0 18px 40px rgba(59, 43, 43, .1); }
.event__emoji { font-size: 1.8rem; line-height: 1; }
.upcoming { display: flex; align-items: center; gap: .8rem; padding: .7rem 1rem; border: 0; border-radius: 1rem; background: #fdf8f3; color: var(--ink); }
.upcoming:hover { background: #f8ebe2; }
.upcoming.is-important { background: linear-gradient(90deg, #fdf0d8, #fdf8f3); }
.kind { padding: .4rem .8rem; border: 0; border-radius: 999px; background: #faf2ec; font-size: .9rem; color: var(--ink); }
.kind.is-chosen { background: var(--blush); color: var(--berry-deep); box-shadow: inset 0 0 0 2px rgba(200, 66, 77, .45); }
@media (max-width: 480px) {
    .cal__day { min-height: 3.4rem; }
    .cal__dots { font-size: .75rem; }
}
</style>
