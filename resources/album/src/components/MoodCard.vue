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

const mine = computed(() => state.live?.moods?.[state.me.id] ?? null);
const theirs = computed(() => (state.other ? state.live?.moods?.[state.other.id] : null) ?? null);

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
            toast(`${MOODS[chosen.value].emoji} ${state.other ? `${state.other.name} can see it now` : 'Saved'}`, 2200);
        }
    } catch (e) {
        toast(e.message);
    } finally {
        saving.value = false;
    }
}
</script>

<template>
    <div class="card grid gap-4">
        <div class="text-center">
            <p class="kicker">¿Cómo estás hoy?</p>
            <p class="m-0 mt-1 font-hand text-3xl leading-none text-berry-deep">Today's mood</p>
        </div>
        <div class="grid grid-cols-2 gap-3">
            <button type="button" class="grid justify-items-center gap-1 rounded-2xl border-0 bg-cream p-4 text-inherit transition hover:-translate-y-0.5 hover:bg-[#f8ece3]" @click="open">
                <span class="text-5xl leading-none">{{ mine ? MOODS[mine.mood].emoji : '＋' }}</span>
                <span class="text-xs uppercase tracking-[.18em] text-ink-soft">You</span>
                <span class="font-hand text-xl leading-tight">{{ mine ? MOODS[mine.mood].label : 'set your mood' }}</span>
                <span v-if="mine?.note" class="text-sm italic text-ink-soft">“{{ mine.note }}”</span>
            </button>
            <div class="grid justify-items-center gap-1 rounded-2xl bg-blush/50 p-4 text-center">
                <span class="text-5xl leading-none">{{ theirs ? MOODS[theirs.mood].emoji : '💭' }}</span>
                <span class="text-xs uppercase tracking-[.18em] text-ink-soft">{{ state.other?.name ?? 'Them' }}</span>
                <span class="font-hand text-xl leading-tight">{{ theirs ? MOODS[theirs.mood].label : 'not set yet' }}</span>
                <span v-if="theirs?.note" class="text-sm italic text-ink-soft">“{{ theirs.note }}”</span>
            </div>
        </div>
    </div>

    <Sheet :open="picking" title="How are you today?" @close="picking = false">
        <form class="ui-stack" @submit.prevent="save()">
            <div class="grid grid-cols-3 gap-2 sm:grid-cols-4">
                <button v-for="(m, key) in MOODS" :key="key" type="button" :aria-pressed="String(chosen === key)"
                        :class="['grid justify-items-center gap-1 rounded-2xl border-0 p-3 text-sm transition', chosen === key ? 'bg-blush text-berry-deep ring-2 ring-berry/40' : 'bg-[#faf2ec] text-ink hover:bg-[#f4e5dc]']"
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
            <p class="m-0 ui-hint">It resets at midnight, so it's always about today.</p>
        </form>
    </Sheet>
</template>
