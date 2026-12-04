<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue';
import { api } from '../api.js';
import { burst, nameOf, state, toast } from '../store.js';
import { daysUntil, fmtDate } from '../utils.js';
import JuntosHeader from '../components/JuntosHeader.vue';
import HowToPlay from '../components/HowToPlay.vue';
import DatePicker from '../components/DatePicker.vue';

const items = ref([]);
const busy = ref(false);
const form = reactive({ title: '', note: '', due: '' });
const editing = ref(null);

const other = computed(() => state.other?.name ?? 'them');
const theirs = computed(() => items.value.filter(i => !i.done_at && i.by !== state.me.id));
const mine = computed(() => items.value.filter(i => !i.done_at && i.by === state.me.id));
const done = computed(() => items.value.filter(i => i.done_at));

const dueText = i => {
    if (!i.due) return '';
    const d = daysUntil(i.due);
    return d < 0 ? `⏰ was due ${fmtDate(i.due, { day: 'numeric', month: 'short' })}` : d === 0 ? '⏰ due today' : d === 1 ? '⏰ due tomorrow' : `due ${fmtDate(i.due, { day: 'numeric', month: 'short' })}`;
};

async function load() {
    try { items.value = (await api('GET', '/help')).items; } catch (e) { toast(e.message); }
}

async function act(method, path, body, after) {
    if (busy.value) return;
    busy.value = true;
    try {
        items.value = (await api(method, path, body)).items;
        after?.();
    } catch (e) { toast(e.message); } finally { busy.value = false; }
}

const add = () => act('POST', '/help', { title: form.title, note: form.note || null, due: form.due || null }, () => {
    Object.assign(form, { title: '', note: '', due: '' });
    toast(`Added. ${other.value} will see it ♥`, 2000);
});
const take = i => act('POST', `/help/${i.id}/take`, undefined, () => { burst(14); toast(`You're helping with "${i.title}" 💪`, 2200); });
const release = i => act('POST', `/help/${i.id}/release`);
const complete = i => act('POST', `/help/${i.id}/done`, undefined, () => { burst(30); toast('Done! Thank you, mi amor ♥', 2400); });
const reopen = i => act('POST', `/help/${i.id}/reopen`);
const remove = i => confirm(`Remove "${i.title}"?`) && act('DELETE', `/help/${i.id}`);

function startEdit(i) {
    editing.value = { id: i.id, title: i.title, note: i.note ?? '', due: i.due ?? '' };
}
const saveEdit = () => act('PUT', `/help/${editing.value.id}`, { title: editing.value.title, note: editing.value.note || null, due: editing.value.due || null }, () => (editing.value = null));

onMounted(load);
watch(() => state.version, () => !editing.value && load());
</script>

<template>
    <JuntosHeader title="¿Me ayudas?" es="lo que hacemos el uno por el otro" />

    <main class="paper page-pad">
        <section class="section !pt-10" style="max-width: 46rem">
            <HowToPlay game="help">
                <li><b>Need a hand?</b> Add it below: a form to fill, a call to make, a recipe to find, a hug when you get home…</li>
                <li>{{ other }} sees it and taps <b>I'll help 🙋</b>, so you both know who's on it.</li>
                <li>When it's done, either of you taps <b>Done ✓</b>. Finished things stay here for a month as a little record of love.</li>
            </HowToPlay>

            <form class="card mb-8 grid gap-3" @submit.prevent="add">
                <p class="kicker">I could use help with…</p>
                <input v-model="form.title" class="ui-input" maxlength="160" required placeholder="Finding a dentist near me, my CV, choosing a gift for mom…">
                <div class="grid gap-3 sm:grid-cols-[1fr_12rem]">
                    <input v-model="form.note" class="ui-input" maxlength="500" placeholder="Details (optional)">
                    <DatePicker v-model="form.due" label="Due date" placeholder="By when? (optional)" />
                </div>
                <button class="btn justify-self-start" :disabled="busy || !form.title.trim()">Ask for help</button>
            </form>

            <h2 class="help__h">{{ state.other?.flag }} {{ other }} needs</h2>
            <p v-if="!theirs.length" class="m-0 mb-6 text-ink-soft">Nothing right now. All good on {{ other }}'s side ♥</p>
            <article v-for="i in theirs" :key="i.id" class="help card" :class="{ 'is-taken': i.helper }">
                <div class="min-w-0 flex-1">
                    <p class="m-0 font-medium">{{ i.title }}</p>
                    <p v-if="i.note" class="m-0 mt-1 text-sm">{{ i.note }}</p>
                    <p class="m-0 mt-1 text-sm text-ink-soft">
                        <span v-if="i.due">{{ dueText(i) }} · </span>
                        <template v-if="i.helper === state.me.id">you're on it 💪</template>
                        <template v-else-if="i.helper">{{ nameOf(i.helper) }} is on it</template>
                        <template v-else>asked {{ fmtDate(i.created_at, { day: 'numeric', month: 'short' }) }}</template>
                    </p>
                </div>
                <div class="help__actions">
                    <button v-if="i.can_take" type="button" class="btn !py-1" :disabled="busy" @click="take(i)">I'll help 🙋</button>
                    <button v-if="i.can_complete" type="button" class="btn !py-1" :disabled="busy" @click="complete(i)">Done ✓</button>
                    <button v-if="i.can_release" type="button" class="linkish" :disabled="busy" @click="release(i)">can't after all</button>
                </div>
            </article>

            <h2 class="help__h mt-10">You need</h2>
            <p v-if="!mine.length" class="m-0 mb-6 text-ink-soft">Nothing yet. Don't be shy, that's what we're here for ♥</p>
            <article v-for="i in mine" :key="i.id" class="help card" :class="{ 'is-taken': i.helper }">
                <template v-if="editing?.id === i.id">
                    <form class="grid flex-1 gap-2" @submit.prevent="saveEdit">
                        <input v-model="editing.title" class="ui-input" maxlength="160" required>
                        <input v-model="editing.note" class="ui-input" maxlength="500" placeholder="Details (optional)">
                        <DatePicker v-model="editing.due" label="Due date" placeholder="By when? (optional)" />
                        <div class="flex gap-2"><button class="btn !py-1" :disabled="busy">Save</button><button type="button" class="linkish" @click="editing = null">cancel</button></div>
                    </form>
                </template>
                <template v-else>
                    <div class="min-w-0 flex-1">
                        <p class="m-0 font-medium">{{ i.title }}</p>
                        <p v-if="i.note" class="m-0 mt-1 text-sm">{{ i.note }}</p>
                        <p class="m-0 mt-1 text-sm text-ink-soft">
                            <span v-if="i.due">{{ dueText(i) }} · </span>
                            {{ i.helper ? `${nameOf(i.helper)} is helping 🥰` : `waiting for ${other}` }}
                        </p>
                    </div>
                    <div class="help__actions">
                        <button v-if="i.can_complete" type="button" class="btn btn--ghost !py-1" :disabled="busy" @click="complete(i)">Done ✓</button>
                        <button type="button" class="linkish" @click="startEdit(i)">edit</button>
                        <button type="button" class="linkish" :disabled="busy" @click="remove(i)">remove</button>
                    </div>
                </template>
            </article>

            <template v-if="done.length">
                <h2 class="help__h mt-10">Done with love ✨</h2>
                <article v-for="i in done" :key="i.id" class="help help--done card">
                    <div class="min-w-0 flex-1">
                        <p class="m-0"><s>{{ i.title }}</s></p>
                        <p class="m-0 mt-1 text-sm text-ink-soft">
                            {{ i.helper ? `${nameOf(i.helper) === 'you' ? 'You' : nameOf(i.helper)} helped ${nameOf(i.by)}` : `${nameOf(i.done_by) === 'you' ? 'You' : nameOf(i.done_by)} finished it` }}
                            · {{ fmtDate(i.done_at, { day: 'numeric', month: 'short' }) }}
                        </p>
                    </div>
                    <button v-if="i.can_edit" type="button" class="linkish" :disabled="busy" @click="reopen(i)">reopen</button>
                </article>
            </template>
        </section>
    </main>
</template>

<style scoped>
.help__h { margin: 0 0 .8rem; font-family: var(--hand); font-size: 2rem; color: var(--berry-deep); }
.help { display: flex; flex-wrap: wrap; align-items: flex-start; gap: .8rem 1rem; margin-bottom: .8rem; padding: 1rem 1.2rem; }
.help.is-taken { box-shadow: inset 4px 0 0 #7fc2a3, 0 18px 40px rgba(59, 43, 43, .1); }
.help--done { opacity: .75; }
.help__actions { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem .8rem; }
</style>
