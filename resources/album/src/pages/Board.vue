<script setup>
import { computed, nextTick, onMounted, reactive, ref, watch } from 'vue';
import { api } from '../api.js';
import { burst, state, toast } from '../store.js';
import JuntosHeader from '../components/JuntosHeader.vue';
import HowToPlay from '../components/HowToPlay.vue';

const data = ref(null);
const tab = ref('play');
const answer = ref('');
const result = ref(null); // { grade, answers, position, winner }
const form = reactive({ question: '', answers: [''] });
const questionInput = ref(null);
const busy = ref(false);

const me = computed(() => state.me);
const other = computed(() => state.other);
const otherName = computed(() => other.value?.name ?? 'them');
const game = computed(() => data.value?.game);
const myTurn = computed(() => game.value?.turn === me.value.id && !game.value?.winner);
const pos = uid => game.value?.positions?.[uid] ?? 0;
const token = user => user?.flag || (user?.name ?? '?').slice(0, 1);

// Snake layout, 5 per row, square 1 bottom-left.
const cells = computed(() => {
    const n = data.value?.squares ?? 20;
    const rows = Math.ceil(n / 5);
    return Array.from({ length: n }, (_, i) => {
        const row = Math.floor(i / 5);
        const col = row % 2 === 0 ? i % 5 : 4 - (i % 5);
        return { n: i + 1, row: rows - row, col: col + 1 };
    });
});

// Grid slot (0-based column / row from the top) for square n, for the gliding tokens.
const slot = n => {
    const rows = Math.ceil((data.value?.squares ?? 20) / 5);
    const i = n - 1, fromBottom = Math.floor(i / 5);
    return { c: fromBottom % 2 === 0 ? i % 5 : 4 - (i % 5), r: rows - 1 - fromBottom };
};
const tokens = computed(() => [me.value, other.value].filter(u => u && pos(u.id) > 0).map((u, k) => ({ user: u, other: k === 1 || u.id !== me.value.id, ...slot(pos(u.id)) })));

const gradeText = { correct: '✓', close: '≈ close', wrong: '✗' };

async function load() {
    try { data.value = await api('GET', '/board'); } catch (e) { toast(e.message); }
}

async function submit() {
    if (!answer.value.trim() || busy.value) return;
    busy.value = true;
    try {
        const r = await api('POST', '/board/answer', { question: data.value.question.id, answer: answer.value });
        result.value = { grade: r.grade, answers: r.answers, winner: r.winner };
        data.value = r;
        answer.value = '';
        if (r.grade === 'correct') burst(r.winner ? 60 : 18);
    } catch (e) { toast(e.message); load(); } finally { busy.value = false; }
}

async function accept(m) {
    if (busy.value) return;
    busy.value = true;
    try {
        data.value = await api('POST', `/board/moves/${m.id}/accept`);
        toast(`Accepted, ${otherName.value} moves forward ♥`, 2200);
    } catch (e) { toast(e.message); } finally { busy.value = false; }
}

async function newGame() {
    if (busy.value) return;
    busy.value = true;
    try { data.value = await api('POST', '/board/new'); result.value = null; } catch (e) { toast(e.message); } finally { busy.value = false; }
}

async function add() {
    const answers = form.answers.map(a => a.trim()).filter(Boolean);
    if (!form.question.trim() || !answers.length) return toast('Write the question and its answer');
    try {
        data.value = await api('POST', '/board/questions', { question: form.question, answers });
        Object.assign(form, { question: '', answers: [''] });
        toast('Added ♥', 1800);
    } catch (e) { toast(e.message); }
}

async function remove(q) {
    if (!confirm('Delete this question?')) return;
    try { data.value = await api('DELETE', `/board/questions/${q.id}`); } catch (e) { toast(e.message); }
}

async function suggest(text) {
    form.question = text;
    await nextTick();
    questionInput.value?.focus();
    questionInput.value?.scrollIntoView({ block: 'center', behavior: state.reduced ? 'auto' : 'smooth' });
}

onMounted(load);
watch(() => state.version, () => !result.value && load());
</script>

<template>
    <JuntosHeader title="Juego de parejas" es="answer right, move forward" />

    <main class="paper page-pad">
        <section v-if="data" class="section board-page !pt-10">
            <HowToPlay class="board-page__how" game="board">
                <li><b>Write questions about yourself</b> in <i>My questions</i>, things only you know the answer to. Stuck? Pick one from <i>Need ideas?</i></li>
                <li><b>On your turn</b>, answer one of {{ otherName }}'s questions about them. You'll see 🎲 <i>Your turn!</i> on the home page.</li>
                <li><b>Right answer</b>: you move 1 square and play again. <b>Wrong</b>: it's {{ otherName }}'s turn.</li>
                <li>Accents, capitals and small typos don't matter. For long answers, the main words are enough: "arvi medellin" counts for "Parque Arví in Medellín".</li>
                <li><b>Marked wrong but you were right?</b> {{ otherName }} can tap <i>That's right, actually ✓</i> under <i>This game</i> and you get the square back.</li>
                <li><b>First to square {{ data.squares }} wins ♥</b> The loser starts the next game.</li>
            </HowToPlay>

            <div class="board-page__board">
                <p v-if="pos(me.id) === 0 || (other && pos(other.id) === 0)" class="m-0 mb-2 flex items-center gap-2 text-sm text-ink-soft">
                    Start
                    <span v-if="pos(me.id) === 0" class="board__token" :title="me.name">{{ token(me) }}</span>
                    <span v-if="other && pos(other.id) === 0" class="board__token board__token--other" :title="other.name">{{ token(other) }}</span>
                </p>
                <div class="board card !p-3" :style="{ '--rows': Math.ceil(data.squares / 5) }" aria-label="Board">
                    <div v-for="c in cells" :key="c.n" class="board__cell" :class="{ 'board__cell--goal': c.n === data.squares }" :style="{ gridRow: c.row, gridColumn: c.col }">
                        <span class="board__n">{{ c.n === data.squares ? '♥' : c.n }}</span>
                    </div>
                    <span v-for="t in tokens" :key="t.user.id" class="board__slot" :class="t.other ? 'board__slot--other' : ''" :style="{ '--c': t.c, '--r': t.r }">
                        <span :class="['board__token', t.other ? 'board__token--other' : '']" :title="t.user.name">{{ token(t.user) }}</span>
                    </span>
                </div>
                <p class="m-0 mt-2 text-center text-sm text-ink-soft">
                    {{ token(me) }} You: {{ pos(me.id) }}/{{ data.squares }}
                    <template v-if="other"> · {{ token(other) }} {{ otherName }}: {{ pos(other.id) }}/{{ data.squares }}</template>
                </p>
            </div>

            <div class="board-page__play">
                <div class="my-6 flex flex-wrap justify-center gap-2">
                    <button v-for="[key, label] in [['play', 'Play'], ['mine', `My questions (${data.mine.length})`], ['moves', 'This game']]" :key="key"
                            type="button" :class="['btn', tab === key ? '' : 'btn--ghost']" @click="tab = key">{{ label }}</button>
                </div>

                <template v-if="tab === 'play'">
                    <div v-if="game.winner" class="card grid justify-items-center gap-3 text-center">
                        <p class="m-0 font-hand text-4xl text-berry-deep">{{ game.winner === me.id ? '¡Ganaste! You won ♥' : `${otherName} won this one ♥` }}</p>
                        <button class="btn" type="button" :disabled="busy" @click="newGame">New game</button>
                    </div>

                    <div v-else-if="result" class="card grid gap-3">
                        <p v-if="result.grade === 'correct'" class="m-0 font-hand text-4xl text-pine">¡Sí! +1, go again ♥</p>
                        <template v-else>
                            <p class="m-0 font-hand text-4xl text-berry-deep">{{ result.grade === 'close' ? 'So close!' : 'Nope! 😂' }}</p>
                            <p class="m-0">It was <b>{{ result.answers[0] }}</b>. Now it's {{ otherName }}'s turn.<template v-if="result.grade === 'close'"> {{ otherName }} can still accept your answer.</template></p>
                        </template>
                        <button class="btn justify-self-start" type="button" @click="result = null; load()">Continue →</button>
                    </div>

                    <form v-else-if="myTurn && data.question" class="card grid gap-4" @submit.prevent="submit">
                        <p class="kicker">Your turn · question about {{ otherName }}</p>
                        <h2 class="m-0 font-hand text-4xl leading-tight text-berry-deep">{{ data.question.question }}</h2>
                        <input v-model="answer" class="ui-input" maxlength="200" autocomplete="off" required
                               :placeholder="data.question.words > 1 ? `Your answer (${data.question.words} words)` : 'Your answer'">
                        <p class="m-0 text-sm text-ink-soft">Spelling, accents and small typos don't matter.</p>
                        <button class="btn justify-self-start" :disabled="busy">Answer</button>
                    </form>

                    <p v-else-if="myTurn" class="empty">It's your turn, but {{ otherName }} has no new questions for you. Ask them to write some 💭</p>
                    <p v-else class="empty">Waiting for {{ otherName }} to play… 🎲<br><small>You'll see the board move when they do.</small></p>
                </template>

                <template v-else-if="tab === 'mine'">
                    <form class="card mb-6 grid gap-3" @submit.prevent="add">
                        <p class="kicker">A question about you for {{ otherName }}</p>
                        <input ref="questionInput" v-model="form.question" class="ui-input" maxlength="200" required placeholder="What's my favourite…?">
                        <input v-for="(a, i) in form.answers" :key="i" v-model="form.answers[i]" class="ui-input" maxlength="120"
                               :placeholder="i === 0 ? 'The answer' : 'Another way to say it (optional)'">
                        <button v-if="form.answers.length < 5" type="button" class="linkish justify-self-start" @click="form.answers.push('')">+ another accepted answer</button>
                        <p class="m-0 text-sm text-ink-soft">Key words are enough: for "Parque Arví in Medellín", "arvi medellin" counts.</p>
                        <button class="btn justify-self-start">Add question</button>
                    </form>

                    <details v-if="data.suggestions.length" class="card mb-6">
                        <summary class="cursor-pointer font-medium">Need ideas? {{ data.suggestions.length }} couple questions</summary>
                        <div class="mt-3 flex flex-wrap gap-2">
                            <button v-for="s in data.suggestions" :key="s" type="button" class="suggestion" @click="suggest(s)">{{ s }}</button>
                        </div>
                    </details>

                    <p v-if="!data.mine.length" class="empty">No questions yet. Write a few so {{ otherName }} can play ♥</p>
                    <article v-for="q in data.mine" :key="q.id" class="card mb-3 !p-4">
                        <div class="flex items-start justify-between gap-3">
                            <p class="m-0 font-medium">{{ q.question }}</p>
                            <button type="button" class="linkish" @click="remove(q)">delete</button>
                        </div>
                        <p class="m-0 mt-1 text-sm text-ink-soft">
                            {{ q.answers.join(' · ') }}<template v-if="q.asked"> · asked this game</template>
                        </p>
                    </article>
                </template>

                <template v-else>
                    <p v-if="!data.moves.length" class="empty">No moves yet this game.</p>
                    <article v-for="m in data.moves" :key="m.id" class="card mb-3 grid gap-1 !p-4">
                        <p class="m-0 text-sm text-ink-soft">{{ m.player === me.id ? 'You' : otherName }} · {{ m.question }}</p>
                        <p class="m-0">
                            "{{ m.given }}"
                            <b :class="m.grade === 'correct' || m.overruled ? 'text-pine' : 'text-berry-deep'">{{ m.overruled ? '✓ accepted' : gradeText[m.grade] }}</b>
                            <span v-if="m.grade !== 'correct'" class="text-ink-soft"> — {{ m.answers[0] }}</span>
                        </p>
                        <button v-if="m.can_overrule" type="button" class="btn btn--ghost justify-self-start !py-1" :disabled="busy" @click="accept(m)">That's right, actually ✓</button>
                    </article>
                </template>
            </div>
        </section>
    </main>
</template>

<style scoped>
.board-page { max-width: 44rem; }
/* Laptops: the board on the left, how-to and the question (or your list) beside it. */
@media (min-width: 1024px) {
    .board-page { max-width: 72rem; display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); grid-template-rows: auto 1fr; column-gap: 3rem; align-items: start; }
    .board-page__how { grid-area: 1 / 2; }
    .board-page__board { grid-area: 1 / 1 / 3; }
    .board-page__play { grid-area: 2 / 2; }
    .board-page__play > :first-child { margin-top: 0; }
}
@media (min-width: 1024px) and (min-height: 700px) { .board-page__board { position: sticky; top: 1.5rem; } }
.board {
    --gap: .4rem;
    position: relative;
    display: grid;
    grid-template-columns: repeat(5, 1fr);
    grid-template-rows: repeat(var(--rows), 1fr);
    gap: var(--gap);
}
.board__cell {
    position: relative;
    aspect-ratio: 1;
    border-radius: .8rem;
    background: #fbf1ea;
    border: 2px solid #ecd9cd;
    display: grid;
    place-items: center;
}
.board__cell:nth-child(odd) { background: #f6e3d8; }
.board__cell--goal { background: #f6d6d0 !important; border-color: #c8424d; }
.board__n { position: absolute; top: .25rem; left: .45rem; font-size: .75rem; color: #a08a80; }
.board__cell--goal .board__n { font-size: 1rem; color: #c8424d; }
.board__slot {
    position: absolute;
    top: .75rem;
    left: .75rem;
    width: calc((100% - 1.5rem - 4 * var(--gap)) / 5);
    aspect-ratio: 1;
    display: flex;
    align-items: center;
    justify-content: center;
    padding-right: 1.1rem;
    pointer-events: none;
    transform: translate(calc(var(--c) * (100% + var(--gap))), calc(var(--r) * (100% + var(--gap))));
}
.board__slot--other { padding: 0 0 0 1.1rem; }
.board__token {
    display: grid;
    place-items: center;
    width: 2rem;
    height: 2rem;
    border-radius: 999px;
    background: #fff;
    box-shadow: 0 2px 6px rgba(80, 30, 30, .25);
    font-size: 1.1rem;
    border: 2px solid #c8424d;
}
.board__token--other { border-color: #3d7a5f; }
.suggestion {
    border: 1px solid #e3cfc4;
    border-radius: 999px;
    background: #fff;
    padding: .35rem .8rem;
    font-size: .9rem;
    text-align: left;
}
.suggestion:hover { border-color: #c8424d; }
@media (prefers-reduced-motion: no-preference) {
    .board__slot { transition: transform .6s cubic-bezier(.2, .8, .2, 1); will-change: transform; }
}
</style>
