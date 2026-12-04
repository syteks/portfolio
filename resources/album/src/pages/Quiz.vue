<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue';
import { api } from '../api.js';
import { burst, state, toast } from '../store.js';
import JuntosHeader from '../components/JuntosHeader.vue';
import HowToPlay from '../components/HowToPlay.vue';

const quiz = ref({ mine: [], play: [], played: [], my_score: { correct: 0, total: 0 }, their_score: { correct: 0, total: 0 } });
const tab = ref('play');
const result = ref(null); // { id, chosen, was_correct, correct }
const form = reactive({ question: '', options: ['', '', '', ''], correct: 0 });

const current = computed(() => quiz.value.play[0] ?? null);
const mistakes = computed(() => quiz.value.played.filter(q => !q.was_correct));
const other = computed(() => state.other?.name ?? 'them');

async function load() {
    try { quiz.value = await api('GET', '/quiz'); } catch (e) { toast(e.message); }
}

async function choose(q, i) {
    if (result.value) return;
    try {
        const r = await api('POST', `/quiz/${q.id}/answer`, { chosen: i });
        result.value = { id: q.id, chosen: i, ...r };
        if (r.was_correct) burst(18);
    } catch (e) { toast(e.message); }
}

async function next() {
    result.value = null;
    await load();
}

async function add() {
    const options = form.options.map(o => o.trim()).filter(Boolean);
    if (options.length < 2) return toast('Add at least two answers');
    if (!form.options[form.correct]?.trim()) return toast('Mark which answer is right');
    const correct = options.indexOf(form.options[form.correct].trim());
    try {
        quiz.value = await api('POST', '/quiz', { question: form.question, options, correct });
        Object.assign(form, { question: '', options: ['', '', '', ''], correct: 0 });
        toast(`Added! ${other.value} can play it now ♥`);
    } catch (e) { toast(e.message); }
}

async function remove(q) {
    if (!confirm('Delete this question?')) return;
    try { quiz.value = await api('DELETE', `/quiz/${q.id}`); } catch (e) { toast(e.message); }
}

const optionClass = (q, i) => {
    if (!result.value || result.value.id !== q.id) return 'border-[#e3cfc4] bg-white hover:border-berry';
    if (i === result.value.correct) return 'border-pine bg-[#e6f2ec]';
    if (i === result.value.chosen) return 'border-berry bg-blush';
    return 'border-[#e3cfc4] bg-white opacity-60';
};

onMounted(load);
watch(() => state.version, () => !result.value && load());
</script>

<template>
    <JuntosHeader title="¿Me conoces?" es="how well do you know me?" />

    <main class="paper page-pad">
        <section class="section !pt-10" style="max-width: 44rem">
            <HowToPlay game="quiz">
                <li><b>Write questions about yourself</b> in <i>About me</i>: 2 to 4 possible answers, and tick the right one.</li>
                <li><b>Play</b> {{ other }}'s questions whenever you like. Pick an answer and you'll see right away if you got it.</li>
                <li>The scores at the top show how well you know each other. Every wrong guess is saved in <i>Favourite mistakes</i> 😂</li>
            </HowToPlay>

            <div class="mb-6 grid grid-cols-2 gap-4">
                <div class="card !p-4 text-center">
                    <p class="kicker">You know {{ other }}</p>
                    <p class="big-number">{{ quiz.my_score.correct }}<small>/{{ quiz.my_score.total }}</small></p>
                </div>
                <div class="card !p-4 text-center">
                    <p class="kicker">{{ other }} knows you</p>
                    <p class="big-number">{{ quiz.their_score.correct }}<small>/{{ quiz.their_score.total }}</small></p>
                </div>
            </div>

            <div class="mb-6 flex flex-wrap justify-center gap-2">
                <button v-for="[key, label] in [['play', `Play (${quiz.play.length})`], ['mine', 'About me'], ['mistakes', `Favourite mistakes (${mistakes.length})`]]" :key="key"
                        type="button" :class="['btn', tab === key ? '' : 'btn--ghost']" @click="tab = key">{{ label }}</button>
            </div>

            <template v-if="tab === 'play'">
                <div v-if="current" class="card grid gap-4">
                    <p class="kicker">Question about {{ other }}</p>
                    <h2 class="m-0 font-hand text-4xl leading-tight text-berry-deep">{{ current.question }}</h2>
                    <div class="grid gap-2">
                        <button v-for="(o, i) in current.options" :key="i" type="button" :class="['rounded-xl border-2 p-3 text-left text-lg transition', optionClass(current, i)]" @click="choose(current, i)">{{ o }}</button>
                    </div>
                    <template v-if="result">
                        <p class="m-0 font-hand text-3xl" :class="result.was_correct ? 'text-pine' : 'text-berry-deep'">{{ result.was_correct ? '¡Sí! You know me ♥' : 'Nope! 😂 Now you know' }}</p>
                        <button class="btn justify-self-start" type="button" @click="next">Next →</button>
                    </template>
                </div>
                <p v-else class="empty">You've answered everything! Ask {{ other }} to write more questions 💭</p>
            </template>

            <template v-else-if="tab === 'mine'">
                <form class="card mb-6 grid gap-3" @submit.prevent="add">
                    <p class="kicker">Write a question about yourself for {{ other }}</p>
                    <input v-model="form.question" class="ui-input" maxlength="200" required placeholder="What's my favourite…?">
                    <label v-for="(o, i) in form.options" :key="i" class="flex items-center gap-2">
                        <input v-model="form.correct" type="radio" :value="i" name="correct" class="h-5 w-5 accent-[#c8424d]" :aria-label="`Answer ${i + 1} is correct`">
                        <input v-model="form.options[i]" class="ui-input min-w-0 flex-1" maxlength="120" :placeholder="`Answer ${i + 1}${i > 1 ? ' (optional)' : ''}`">
                    </label>
                    <p class="m-0 text-sm text-ink-soft">Tick the right answer. {{ other }} only finds out after choosing.</p>
                    <button class="btn justify-self-start">Add question</button>
                </form>
                <article v-for="q in quiz.mine" :key="q.id" class="card mb-3 !p-4">
                    <div class="flex items-start justify-between gap-3">
                        <p class="m-0 font-medium">{{ q.question }}</p>
                        <button type="button" class="linkish" @click="remove(q)">delete</button>
                    </div>
                    <p class="m-0 mt-1 text-sm text-ink-soft">
                        Answer: <b>{{ q.options[q.correct] }}</b> ·
                        <template v-if="q.their_answer === null">{{ other }} hasn't played it yet</template>
                        <template v-else-if="q.their_answer === q.correct">{{ other }} got it ✓</template>
                        <template v-else>{{ other }} said "{{ q.options[q.their_answer] }}" 😂</template>
                    </p>
                </article>
            </template>

            <template v-else>
                <p v-if="!mistakes.length" class="empty">No mistakes yet… impressive 👀</p>
                <article v-for="q in mistakes" :key="q.id" v-reveal class="card mb-3 grid gap-1">
                    <p class="m-0 font-hand text-2xl text-berry-deep">{{ q.question }}</p>
                    <p class="m-0">You said <s>{{ q.options[q.chosen] }}</s> — it's <b>{{ q.options[q.correct] }}</b></p>
                </article>
            </template>
        </section>
    </main>
</template>
