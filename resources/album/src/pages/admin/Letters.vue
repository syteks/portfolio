<script setup>
import Icon from '../../components/Icon.vue';
import { onMounted, reactive, ref } from 'vue';
import { api } from '../../api.js';
import { burst, state, toast } from '../../store.js';
import { fmtDate, todayYmd } from '../../utils.js';
import MarkdownField from '../../components/MarkdownField.vue';
import DatePicker from '../../components/DatePicker.vue';

const outbox = ref([]);
const editing = ref(null); // null | 'new' | letter id
const form = reactive({ title: '', body: '', unlocks_on: '' });
const IDEAS = {
    Feelings: [
        'Open when you miss me', "Open when you can't sleep", 'Open when you had a bad day', 'Open when you feel lonely',
        'Open when you need a hug', 'Open when you are stressed', 'Open when you feel insecure', 'Open when you are sad',
        'Open when you are angry at me', 'Open when you need to cry', 'Open when you feel homesick', 'Open when you need motivation',
    ],
    Moments: [
        'Open when it rains', 'Open on a lazy Sunday', 'Open before a big exam', 'Open on your first day at a new job',
        'Open when you are on a plane to see me', 'Open when you land', 'Open when you are sick in bed', 'Open when you can\'t stop smiling',
        'Open with your morning coffee ☕', 'Open when you hear our song', 'Open when you are cooking', 'Open when you see the sunset',
    ],
    Milestones: [
        'Open on your birthday 🎂', 'Open on our anniversary', 'Open on Christmas morning 🎄', 'Open on New Year\'s Eve ✨',
        'Open on Valentine\'s Day 💘', 'Open when we have been together 1000 days', 'Open the night before we meet', 'Open after our goodbye at the airport',
        'Open when you finish something big', 'Open when we move in together',
    ],
    'Just because': [
        'Open when you need to laugh', 'Open when you want to know how much I love you', 'Open when you are proud of yourself',
        'Open when you forgot why you love me 😏', 'Open when you are bored', 'Open when you want a secret', 'Open when you want a date idea',
        'Open when you are thinking of me', 'Open for no reason at all', 'Open when you want to remember our first date',
    ],
};
const group = ref('Feelings');
const prompts = ref([]);

function surprise() {
    const all = [...Object.values(IDEAS).flat(), ...prompts.value.map(p => p.text)];
    form.title = all[Math.floor(Math.random() * all.length)];
}

async function saveIdea() {
    const text = form.title.trim();
    if (!text) return toast('Type an idea first ♥', 1600);
    try { prompts.value = (await api('POST', '/letter-prompts', { text })).prompts; toast('Saved to your ideas ♥', 1600); } catch (e) { toast(e.message); }
}

async function removeIdea(p) {
    try { prompts.value = (await api('DELETE', `/letter-prompts/${p.id}`)).prompts; } catch (e) { toast(e.message); }
}

async function load() {
    try {
        const data = await api('GET', '/letters');
        outbox.value = data.outbox;
        prompts.value = data.prompts ?? [];
    } catch (e) { toast(e.message); }
}

function edit(letter = null) {
    editing.value = letter ? letter.id : 'new';
    Object.assign(form, { title: letter?.title ?? '', body: letter?.body ?? '', unlocks_on: letter?.unlocks_on ?? '' });
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

async function save() {
    const payload = { ...form, unlocks_on: form.unlocks_on || null };
    try {
        editing.value === 'new' ? await api('POST', '/letters', payload) : await api('PUT', `/letters/${editing.value}`, payload);
        editing.value = null;
        burst(12);
        toast(`Sealed and sent to ${state.other?.name ?? 'them'} 💌`);
        await load();
    } catch (e) { toast(e.message); }
}

async function remove(letter) {
    if (!confirm(`Delete "${letter.title}"?`)) return;
    try { await api('DELETE', `/letters/${letter.id}`); await load(); } catch (e) { toast(e.message); }
}

onMounted(async () => {
    await load();
    if (new URLSearchParams(location.search).has('new')) edit();
});
</script>

<template>
    <div class="ui-head">
        <div>
            <h1 class="ui-title">Open-when letters</h1>
            <p class="ui-sub">Sealed letters for {{ state.other?.name ?? 'your person' }}. Add a date to keep one closed until that day (midnight in their timezone).</p>
        </div>
        <button v-if="!editing" class="ui-btn ui-btn--primary" type="button" @click="edit()"><Icon name="pencil" :size="18" /> New letter</button>
    </div>

    <form v-if="editing" class="ui-card ui-stack mb-8" @submit.prevent="save">
        <h2 class="ui-card__title">{{ editing === 'new' ? 'A new letter' : 'Edit letter' }}</h2>
        <label class="ui-field">
            <span class="ui-label">Title on the envelope</span>
            <input v-model="form.title" class="ui-input ui-input--hand" maxlength="120" required placeholder="Open when…">
        </label>
        <div class="grid gap-3 rounded-2xl bg-[#fdf8f4] p-3 sm:p-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="ui-tabs !bg-white">
                    <button v-for="g in [...Object.keys(IDEAS), ...(prompts.length ? ['Ours'] : [])]" :key="g" type="button" :class="{ 'is-active': group === g }" @click="group = g">{{ g === 'Ours' ? '♥ Ours' : g }}</button>
                </div>
                <span class="ui-actions">
                    <button type="button" class="ui-btn ui-btn--soft ui-btn--sm" @click="surprise"><Icon name="sparkles" :size="16" /> Surprise me</button>
                    <button type="button" class="ui-btn ui-btn--ghost ui-btn--sm" :disabled="!form.title.trim()" @click="saveIdea"><Icon name="plus" :size="16" /> Save as idea</button>
                </span>
            </div>
            <div class="flex flex-wrap gap-1.5">
                <template v-if="group === 'Ours'">
                    <span v-for="p in prompts" :key="p.id" class="ui-chip ui-chip--berry !pr-1">
                        <button type="button" class="cursor-pointer border-0 bg-transparent p-0 text-inherit" @click="form.title = p.text">{{ p.text }}</button>
                        <button v-if="p.by === state.me.id" type="button" class="grid h-5 w-5 cursor-pointer place-items-center rounded-full border-0 bg-transparent text-inherit hover:bg-white/70" :aria-label="`Remove idea ${p.text}`" @click="removeIdea(p)"><Icon name="x" :size="12" /></button>
                    </span>
                </template>
                <template v-else>
                    <button v-for="i in IDEAS[group] ?? []" :key="i" type="button" class="ui-chip cursor-pointer border-0 bg-white hover:bg-blush" @click="form.title = i">{{ i }}</button>
                </template>
            </div>
            <p class="m-0 ui-hint">Tap an idea to use it, or type your own and save it, so you both can use it later.</p>
        </div>
        <div class="ui-field"><span class="ui-label">The letter</span><MarkdownField v-model="form.body" :rows="12" placeholder="Write it from the heart…" /></div>
        <div class="ui-field">
            <span class="ui-label">Keep it sealed until <span class="ui-hint">(optional)</span></span>
            <DatePicker v-model="form.unlocks_on" :min="todayYmd()" placeholder="Can be opened any time" label="Unlock date" />
        </div>
        <div class="ui-actions"><button class="ui-btn ui-btn--primary">Seal it 💌</button><button type="button" class="ui-btn ui-btn--ghost" @click="editing = null">Cancel</button></div>
    </form>

    <div v-if="!outbox.length && !editing" class="ui-empty"><b>No letters yet</b><button type="button" class="ui-btn ui-btn--soft ui-btn--sm" @click="edit()">Write the first one ♥</button></div>
    <div class="grid gap-3">
        <article v-for="l in outbox" :key="l.id" class="ui-card flex flex-wrap items-center justify-between gap-3 !p-4">
            <div class="flex min-w-0 items-center gap-3">
                <span :class="['grid h-11 w-11 shrink-0 place-items-center rounded-full', l.opened_at ? 'bg-[#e3f0ea] text-pine' : 'bg-blush text-berry-deep']"><Icon :name="l.opened_at ? 'check' : l.unlocks_on ? 'lock' : 'mail'" /></span>
                <div class="min-w-0">
                    <p class="m-0 truncate font-hand text-2xl leading-tight text-berry-deep">{{ l.title }}</p>
                    <p class="m-0 ui-hint">
                        <template v-if="l.opened_at">opened {{ fmtDate(l.opened_at) }} ♥</template>
                        <template v-else-if="l.unlocks_on">sealed until {{ fmtDate(l.unlocks_on) }}</template>
                        <template v-else>not opened yet</template>
                    </p>
                </div>
            </div>
            <div class="ui-actions"><button type="button" class="ui-btn ui-btn--ghost ui-btn--sm" @click="edit(l)">Edit</button><button type="button" class="ui-btn ui-btn--danger ui-btn--sm" @click="remove(l)">Delete</button></div>
        </article>
    </div>
</template>
