<script setup>
import Icon from './Icon.vue';
import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue';

// v-model is a "YYYY-MM-DD" string ('' = none). Bottom sheet on phones, popover on desktop.
const model = defineModel({ type: String, default: '' });
const props = defineProps({
    min: { type: String, default: '' },
    max: { type: String, default: '' },
    placeholder: { type: String, default: 'Pick a date' },
    clearable: { type: Boolean, default: true },
    label: { type: String, default: 'Date' },
    // Birthdays: open on the year grid around startYear instead of this month, no "Today" button.
    startView: { type: String, default: 'days' },
    startYear: { type: Number, default: 0 },
    showToday: { type: Boolean, default: true },
});

const MONTHS = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
const pad = n => String(n).padStart(2, '0');
const toYmd = d => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
const parse = ymd => (/^\d{4}-\d{2}-\d{2}$/.test(ymd || '') ? new Date(+ymd.slice(0, 4), +ymd.slice(5, 7) - 1, +ymd.slice(8, 10)) : null);
const todayYmd = toYmd(new Date());

const open = ref(false);
const view = ref('days'); // days | months | years
const cursor = ref(new Date()); // first of the visible month
const focused = ref(''); // ymd with keyboard focus
const trigger = ref(null);
const panel = ref(null);
const sheet = ref(false);
const pos = ref({});

const display = computed(() => {
    const d = parse(model.value);
    return d ? d.toLocaleDateString('en-GB', { weekday: 'short', day: 'numeric', month: 'long', year: 'numeric' }) : '';
});

// Always a real boolean: an empty string here would render disabled="" and block every day.
const disabled = ymd => Boolean((props.min && ymd < props.min) || (props.max && ymd > props.max));

const days = computed(() => {
    const y = cursor.value.getFullYear(), m = cursor.value.getMonth();
    const first = new Date(y, m, 1);
    const offset = (first.getDay() + 6) % 7; // Monday first
    return Array.from({ length: 42 }, (_, i) => {
        const d = new Date(y, m, 1 - offset + i);
        const ymd = toYmd(d);
        return { ymd, day: d.getDate(), outside: d.getMonth() !== m, today: ymd === todayYmd, selected: ymd === model.value, disabled: disabled(ymd) };
    });
});

const yearStart = computed(() => cursor.value.getFullYear() - (cursor.value.getFullYear() % 12));
const years = computed(() => Array.from({ length: 12 }, (_, i) => yearStart.value + i));
const minYear = computed(() => (props.min ? +props.min.slice(0, 4) : -Infinity));
const maxYear = computed(() => (props.max ? +props.max.slice(0, 4) : Infinity));
const monthDisabled = m => {
    const y = cursor.value.getFullYear();
    const last = toYmd(new Date(y, m + 1, 0)), first = toYmd(new Date(y, m, 1));
    return Boolean((props.min && last < props.min) || (props.max && first > props.max));
};
const canPrev = computed(() => {
    if (view.value === 'years') return yearStart.value > minYear.value;
    if (view.value === 'months') return cursor.value.getFullYear() > minYear.value;
    return !props.min || toYmd(new Date(cursor.value.getFullYear(), cursor.value.getMonth(), 0)) >= props.min;
});
const canNext = computed(() => {
    if (view.value === 'years') return yearStart.value + 11 < maxYear.value;
    if (view.value === 'months') return cursor.value.getFullYear() < maxYear.value;
    return !props.max || toYmd(new Date(cursor.value.getFullYear(), cursor.value.getMonth() + 1, 1)) <= props.max;
});
const title = computed(() => view.value === 'days' ? `${MONTHS[cursor.value.getMonth()]} ${cursor.value.getFullYear()}`
    : view.value === 'months' ? String(cursor.value.getFullYear()) : `${yearStart.value} – ${yearStart.value + 11}`);

function step(dir) {
    const c = cursor.value;
    if (view.value === 'days') cursor.value = new Date(c.getFullYear(), c.getMonth() + dir, 1);
    else if (view.value === 'months') cursor.value = new Date(c.getFullYear() + dir, c.getMonth(), 1);
    else cursor.value = new Date(c.getFullYear() + dir * 12, c.getMonth(), 1);
}

function zoomOut() {
    view.value = view.value === 'days' ? 'months' : 'years';
}

function pickMonth(m) {
    cursor.value = new Date(cursor.value.getFullYear(), m, 1);
    view.value = 'days';
}

function pickYear(y) {
    cursor.value = new Date(y, cursor.value.getMonth(), 1);
    view.value = 'months';
}

function select(ymd) {
    if (disabled(ymd)) return;
    model.value = ymd;
    close();
}

function place() {
    sheet.value = window.matchMedia('(max-width: 639px)').matches;
    if (sheet.value) return (pos.value = {});
    const r = trigger.value.getBoundingClientRect();
    const height = 420, width = Math.min(352, window.innerWidth - 24);
    const top = r.bottom + 8 + height > window.innerHeight && r.top - 8 - height > 0 ? r.top - 8 - height : r.bottom + 8;
    pos.value = { top: top + 'px', left: Math.max(12, Math.min(r.left, window.innerWidth - width - 12)) + 'px' };
}

async function show() {
    const empty = !parse(model.value);
    const d = parse(model.value) || parse(props.min && todayYmd < props.min ? props.min : todayYmd);
    cursor.value = new Date(empty && props.startYear ? props.startYear : d.getFullYear(), d.getMonth(), 1);
    focused.value = toYmd(d);
    view.value = empty && props.startView === 'years' ? 'years' : 'days';
    place();
    open.value = true;
    await nextTick();
    focusDay();
}

function close() {
    open.value = false;
    trigger.value?.focus({ preventScroll: true });
}

function focusDay() {
    panel.value?.querySelector(`[data-ymd="${focused.value}"]`)?.focus({ preventScroll: true });
}

async function onKey(e) {
    if (e.key === 'Escape') return close();
    if (view.value !== 'days' || !focused.value) return;
    const delta = { ArrowLeft: -1, ArrowRight: 1, ArrowUp: -7, ArrowDown: 7 }[e.key];
    if (delta === undefined) return;
    e.preventDefault();
    const d = parse(focused.value);
    d.setDate(d.getDate() + delta);
    focused.value = toYmd(d);
    if (d.getMonth() !== cursor.value.getMonth() || d.getFullYear() !== cursor.value.getFullYear()) cursor.value = new Date(d.getFullYear(), d.getMonth(), 1);
    await nextTick();
    focusDay();
}

// Stay attached to the field while the page scrolls; close once the field leaves the screen.
function onScroll() {
    if (!open.value || sheet.value) return;
    const r = trigger.value?.getBoundingClientRect();
    if (!r || r.bottom < 0 || r.top > window.innerHeight) {
        open.value = false;
        return;
    }
    place();
}

function onOutside(e) {
    if (open.value && !sheet.value && !panel.value?.contains(e.target) && !trigger.value?.contains(e.target)) open.value = false;
}

watch(open, on => {
    document[on ? 'addEventListener' : 'removeEventListener']('pointerdown', onOutside, true);
    window[on ? 'addEventListener' : 'removeEventListener']('resize', place);
    window[on ? 'addEventListener' : 'removeEventListener']('scroll', onScroll, true);
    document.body.style.overflow = on && sheet.value ? 'hidden' : '';
});
onBeforeUnmount(() => {
    document.removeEventListener('pointerdown', onOutside, true);
    window.removeEventListener('resize', place);
    window.removeEventListener('scroll', onScroll, true);
    document.body.style.overflow = '';
});
</script>

<template>
    <button ref="trigger" type="button" class="ui-input dp-trigger" :aria-label="`${label}: ${display || 'none'}`" aria-haspopup="dialog" :aria-expanded="String(open)" @click="open ? close() : show()">
        <Icon name="calendar" class="dp-trigger__icon" />
        <span :class="['dp-trigger__text', { 'is-empty': !display }]">{{ display || placeholder }}</span>
    </button>

    <Teleport to="body">
        <div v-if="open && sheet" class="dp-backdrop" @click="close"></div>
        <div v-if="open" ref="panel" :class="['dp-panel', { 'is-sheet': sheet }]" :style="pos" role="dialog" :aria-label="label" @keydown="onKey">
            <div v-if="sheet" class="dp-grabber" aria-hidden="true"></div>
            <div class="dp-head">
                <button type="button" class="dp-nav" :disabled="!canPrev" aria-label="Previous" @click="step(-1)"><Icon name="chevron-left" :size="18" /></button>
                <button type="button" class="dp-title" :disabled="view === 'years'" :aria-label="view === 'years' ? title : `${title}, choose ${view === 'days' ? 'month' : 'year'}`" @click="zoomOut">{{ title }}<span v-if="view !== 'years'" class="dp-title__more" aria-hidden="true"> ▾</span></button>
                <button type="button" class="dp-nav" :disabled="!canNext" aria-label="Next" @click="step(1)"><Icon name="chevron-right" :size="18" /></button>
            </div>

            <template v-if="view === 'days'">
                <div class="dp-week" aria-hidden="true"><span v-for="w in ['Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa', 'Su']" :key="w">{{ w }}</span></div>
                <div class="dp-days" role="grid">
                    <button v-for="d in days" :key="d.ymd" type="button" :data-ymd="d.ymd" :disabled="d.disabled"
                            :tabindex="d.ymd === focused ? 0 : -1" :aria-pressed="String(d.selected)" :aria-label="d.ymd"
                            :class="['dp-day', { 'is-outside': d.outside, 'is-today': d.today, 'is-selected': d.selected }]"
                            @click="select(d.ymd)" @focus="focused = d.ymd">{{ d.day }}</button>
                </div>
            </template>
            <div v-else-if="view === 'months'" class="dp-grid">
                <button v-for="(m, i) in MONTHS" :key="m" type="button" :disabled="monthDisabled(i)"
                        :class="['dp-cell', { 'is-selected': model && +model.slice(5, 7) - 1 === i && +model.slice(0, 4) === cursor.getFullYear() }]"
                        @click="pickMonth(i)">{{ m.slice(0, 3) }}</button>
            </div>
            <div v-else class="dp-grid">
                <button v-for="y in years" :key="y" type="button" :disabled="y < minYear || y > maxYear"
                        :class="['dp-cell', { 'is-selected': model && +model.slice(0, 4) === y }]" @click="pickYear(y)">{{ y }}</button>
            </div>

            <div class="dp-foot">
                <button v-if="showToday" type="button" class="ui-btn ui-btn--soft ui-btn--sm" :disabled="disabled(todayYmd)" @click="select(todayYmd)">Today</button>
                <span v-else></span>
                <span class="ui-actions">
                    <button v-if="clearable && model" type="button" class="ui-btn ui-btn--ghost ui-btn--sm" @click="model = ''; close()">Clear</button>
                    <button type="button" class="ui-btn ui-btn--ghost ui-btn--sm" @click="close">Close</button>
                </span>
            </div>
        </div>
    </Teleport>
</template>
