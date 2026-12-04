<script setup>
import { onMounted, ref, watch } from 'vue';
import { api } from '../api.js';
import { burst, state, toast } from '../store.js';
import { fmtDate } from '../utils.js';
import JuntosHeader from '../components/JuntosHeader.vue';

const today = ref(null);
const archive = ref([]);
const text = ref('');
const saving = ref(false);

async function load() {
    try {
        [today.value, archive.value] = await Promise.all([api('GET', '/daily'), api('GET', '/daily/archive').then(r => r.days)]);
        if (today.value.mine && !text.value) text.value = today.value.mine.text;
    } catch (e) { toast(e.message); }
}

async function answer() {
    saving.value = true;
    try {
        const wasNew = !today.value.mine;
        today.value = await api('POST', '/daily', { text: text.value });
        archive.value = (await api('GET', '/daily/archive')).days;
        if (wasNew) burst(14);
        toast(today.value.theirs ? 'Answers revealed ♥' : `Saved ♥ ${state.other?.name ?? ''} will see it after answering`.trim(), 3000);
    } catch (e) { toast(e.message); } finally { saving.value = false; }
}

onMounted(load);
watch(() => state.version, load);
</script>

<template>
    <JuntosHeader title="Pregunta del día" es="one question a day, for both of us" />

    <main class="paper page-pad">
        <section class="section !pt-10" style="max-width: 44rem">
            <div v-if="today" class="card grid gap-5">
                <p class="kicker">{{ fmtDate(today.date, { weekday: 'long', day: 'numeric', month: 'long' }) }}</p>
                <h2 class="m-0 font-hand text-4xl leading-tight text-berry-deep">{{ today.question }}</h2>

                <form class="grid gap-3" @submit.prevent="answer">
                    <textarea v-model="text" rows="4" maxlength="2000" required placeholder="Your answer…"
                              class="ui-textarea ui-textarea--hand"></textarea>
                    <button class="btn justify-self-start" :disabled="saving">{{ today.mine ? 'Update my answer' : 'Answer ♥' }}</button>
                </form>

                <div v-if="today.theirs" class="rounded-2xl bg-blush/60 p-4">
                    <p class="kicker !text-berry-deep">{{ state.other?.name }} said</p>
                    <p class="m-0 mt-1 whitespace-pre-line font-hand text-2xl">{{ today.theirs.text }}</p>
                </div>
                <p v-else-if="today.mine && !today.they_answered" class="m-0 italic text-ink-soft">Waiting for {{ state.other?.name ?? 'them' }} to answer… 💭</p>
                <p v-else-if="!today.mine && today.they_answered" class="m-0 italic text-ink-soft">🔒 {{ state.other?.name }} already answered. Answer to see what they said!</p>
            </div>
        </section>

        <section v-if="archive.length" class="section !pt-6" style="max-width: 44rem">
            <div class="section__head"><h2 class="section__title">Nuestras respuestas<span class="section__es">our answers, day by day</span></h2></div>
            <div class="grid gap-4">
                <article v-for="day in archive.filter(d => d.date !== today?.date)" :key="day.date" v-reveal class="card grid gap-3">
                    <p class="kicker">{{ fmtDate(day.date, { weekday: 'short', day: 'numeric', month: 'long', year: 'numeric' }) }}</p>
                    <h3 class="m-0 font-hand text-3xl leading-tight text-berry-deep">{{ day.question }}</h3>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div class="rounded-xl bg-cream p-3">
                            <p class="kicker">You</p>
                            <p class="m-0 whitespace-pre-line font-hand text-xl">{{ day.mine?.text ?? '— you skipped this one' }}</p>
                        </div>
                        <div class="rounded-xl bg-blush/50 p-3">
                            <p class="kicker">{{ state.other?.name }}</p>
                            <p class="m-0 whitespace-pre-line font-hand text-xl">{{ day.theirs?.text ?? (day.they_answered ? '🔒 answer it to see' : '— no answer') }}</p>
                        </div>
                    </div>
                </article>
            </div>
        </section>
    </main>
</template>
