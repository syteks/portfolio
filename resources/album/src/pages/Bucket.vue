<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { api, bucketPhotoUrl, shrinkImage, upload } from '../api.js';
import { burst, nameOf, state, toast } from '../store.js';
import { fmtDate } from '../utils.js';
import JuntosHeader from '../components/JuntosHeader.vue';

const items = ref([]);
const title = ref('');
const completing = ref(null);
const note = ref('');
const file = ref(null);
const progress = ref(0);

const done = computed(() => items.value.filter(i => i.done_at).length);

async function load() {
    try { items.value = (await api('GET', '/bucket')).items; } catch (e) { toast(e.message); }
}

async function add() {
    try { items.value = (await api('POST', '/bucket', { title: title.value })).items; title.value = ''; } catch (e) { toast(e.message); }
}

function startComplete(item) {
    completing.value = item;
    note.value = item.note ?? '';
    file.value = null;
}

async function complete() {
    const form = new FormData();
    if (note.value) form.append('note', note.value);
    if (file.value) form.append('photo', await shrinkImage(file.value));
    try {
        items.value = (await upload(`/bucket/${completing.value.id}/done`, form, p => (progress.value = p))).items;
        completing.value = null;
        burst(30);
        toast('Done together! ✨');
    } catch (e) { toast(e.message); } finally { progress.value = 0; }
}

async function reopen(item) {
    try { items.value = (await api('POST', `/bucket/${item.id}/reopen`)).items; } catch (e) { toast(e.message); }
}

async function remove(item) {
    if (!confirm(`Remove "${item.title}"?`)) return;
    try { items.value = (await api('DELETE', `/bucket/${item.id}`)).items; } catch (e) { toast(e.message); }
}

onMounted(load);
watch(() => state.version, load);
</script>

<template>
    <JuntosHeader title="Bucket list" es="todo lo que vamos a hacer juntos" />

    <main class="paper page-pad">
        <section class="section !pt-10" style="max-width: 48rem">
            <div class="card mb-6 grid gap-3">
                <div class="flex items-baseline justify-between">
                    <p class="kicker">{{ done }} of {{ items.length }} done</p>
                    <p class="m-0 font-hand text-2xl text-berry-deep">{{ items.length ? Math.round(done / items.length * 100) : 0 }}%</p>
                </div>
                <div class="h-3 overflow-hidden rounded-full bg-blush/60"><div class="h-full rounded-full bg-berry transition-all duration-700" :style="{ width: (items.length ? done / items.length * 100 : 0) + '%' }"></div></div>
                <form class="flex gap-2" @submit.prevent="add">
                    <input v-model="title" class="ui-input min-w-0 flex-1" maxlength="160" required placeholder="Something to do together…">
                    <button class="btn">Add</button>
                </form>
            </div>

            <ul class="m-0 grid list-none gap-3 p-0">
                <li v-for="item in items" :key="item.id" v-reveal class="card !p-4">
                    <div class="flex items-start gap-3">
                        <button type="button" :aria-label="item.done_at ? 'Mark as not done' : 'Mark as done'" @click="item.done_at ? reopen(item) : startComplete(item)"
                                :class="['mt-1 grid h-7 w-7 shrink-0 place-items-center rounded-full border-2 text-sm', item.done_at ? 'border-berry bg-berry text-white' : 'border-[#e3cfc4] bg-white']">{{ item.done_at ? '✓' : '' }}</button>
                        <div class="min-w-0 flex-1">
                            <p :class="['m-0 text-lg', item.done_at ? 'text-ink-soft line-through decoration-berry/50' : '']">{{ item.title }}</p>
                            <p class="m-0 text-xs text-ink-soft">
                                added by {{ nameOf(item.added_by) }}<template v-if="item.done_at"> · done {{ fmtDate(item.done_at) }}</template>
                            </p>
                            <p v-if="item.done_at && item.note" class="m-0 mt-2 font-hand text-xl">{{ item.note }}</p>
                            <img v-if="item.done_at && item.has_photo" :src="bucketPhotoUrl(item.id, true)" alt="" class="mt-3 max-h-64 rounded-lg shadow" loading="lazy">
                        </div>
                        <button v-if="item.can_delete" type="button" class="linkish shrink-0" @click="remove(item)">remove</button>
                    </div>

                    <form v-if="completing?.id === item.id" class="mt-4 grid gap-3 rounded-xl bg-cream p-3" @submit.prevent="complete">
                        <p class="kicker">You did it! Add a memory (optional)</p>
                        <textarea v-model="note" rows="2" maxlength="500" class="ui-textarea ui-textarea--hand" placeholder="How was it?"></textarea>
                        <input type="file" accept="image/*" @change="file = $event.target.files[0]">
                        <div v-if="progress" class="h-2 overflow-hidden rounded-full bg-blush"><div class="h-full bg-berry" :style="{ width: progress * 100 + '%' }"></div></div>
                        <div class="flex gap-2"><button class="btn">Mark done ✨</button><button type="button" class="btn btn--ghost" @click="completing = null">Cancel</button></div>
                    </form>
                </li>
            </ul>
        </section>
    </main>
</template>
