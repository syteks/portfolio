<script setup>
import { onMounted, ref } from 'vue';
import { api } from '../../api.js';
import { toast } from '../../store.js';
import { fmtDate } from '../../utils.js';

const questions = ref([]);
const text = ref('');

async function load() {
    try { questions.value = (await api('GET', '/daily/questions')).questions; } catch (e) { toast(e.message); }
}
async function add() {
    try { await api('POST', '/daily/questions', { text: text.value }); text.value = ''; toast('Added to the queue ♥', 1800); await load(); } catch (e) { toast(e.message); }
}
async function remove(q) {
    try { await api('DELETE', `/daily/questions/${q.id}`); await load(); } catch (e) { toast(e.message); }
}

onMounted(load);
</script>

<template>
    <div class="ui-head">
        <div>
            <h1 class="ui-title">Daily questions</h1>
            <p class="ui-sub">Your questions jump the queue. One is asked each day before the built-in ones, and the other person doesn't see them in advance.</p>
        </div>
    </div>

    <form class="ui-card mb-6 flex flex-col gap-3 sm:flex-row" @submit.prevent="add">
        <input v-model="text" class="ui-input flex-1" maxlength="300" required placeholder="What's a question you want us both to answer?">
        <button class="ui-btn ui-btn--primary">Add question</button>
    </form>

    <div v-if="!questions.length" class="ui-empty"><b>Queue is empty</b>The built-in questions will be used. Add your own anytime.</div>
    <div class="grid gap-2">
        <article v-for="q in questions" :key="q.id" class="ui-card flex items-center justify-between gap-3 !p-4">
            <div>
                <p class="m-0">{{ q.text }}</p>
                <p class="m-0 mt-1"><span :class="['ui-chip', q.used_on ? 'ui-chip--pine' : '']">{{ q.used_on ? `asked ${fmtDate(q.used_on)}` : 'waiting in the queue' }}</span></p>
            </div>
            <button v-if="!q.used_on" type="button" class="ui-btn ui-btn--danger ui-btn--sm" @click="remove(q)">Remove</button>
        </article>
    </div>
</template>
