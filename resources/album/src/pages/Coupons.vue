<script setup>
import { onMounted, reactive, ref, watch } from 'vue';
import { api } from '../api.js';
import { burst, state, toast } from '../store.js';
import { fmtDate } from '../utils.js';
import JuntosHeader from '../components/JuntosHeader.vue';
import ScratchCard from '../components/ScratchCard.vue';

const data = ref({ received: [], given: [] });
const tab = ref('received');
const form = reactive({ emoji: '🎟️', title: '', description: '' });
const emojis = ['🎟️', '🎬', '🥞', '💆', '🍳', '🌹', '🍷', '🛁', '🎮', '💃', '🧁', '✈️'];

async function load() {
    try { data.value = await api('GET', '/coupons'); } catch (e) { toast(e.message); }
}

async function revealed(c) {
    try {
        const full = await api('POST', `/coupons/${c.id}/scratch`);
        Object.assign(c, full);
        burst(16);
    } catch (e) { toast(e.message); }
}

async function redeem(c) {
    try {
        data.value = await api('POST', `/coupons/${c.id}/redeem`);
        burst(24);
        toast(`Redeemed! ${state.other?.name ?? ''} has been told ♥`.trim());
    } catch (e) { toast(e.message); }
}

async function give() {
    try {
        data.value = await api('POST', '/coupons', { ...form });
        Object.assign(form, { emoji: '🎟️', title: '', description: '' });
        tab.value = 'given';
        toast(`Coupon sent to ${state.other?.name ?? 'them'} 🎟️`);
    } catch (e) { toast(e.message); }
}

async function remove(c) {
    if (!confirm('Take this coupon back?')) return;
    try { data.value = await api('DELETE', `/coupons/${c.id}`); } catch (e) { toast(e.message); }
}

onMounted(load);
watch(() => state.version, load);
</script>

<template>
    <JuntosHeader title="Love coupons" es="vales de amor, para canjear cuando quieras" />

    <main class="paper page-pad">
        <section class="section !pt-10">
            <div class="mb-8 flex flex-wrap justify-center gap-2">
                <button v-for="[key, label] in [['received', `For you (${data.received.length})`], ['given', `You gave (${data.given.length})`], ['new', '+ Give one']]" :key="key"
                        type="button" :class="['btn', tab === key ? '' : 'btn--ghost']" @click="tab = key">{{ label }}</button>
            </div>

            <div v-if="tab === 'received'" class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                <p v-if="!data.received.length" class="empty sm:col-span-2 lg:col-span-3">No coupons yet… maybe drop a hint 😉</p>
                <article v-for="c in data.received" :key="c.id" v-reveal class="card !p-0 overflow-hidden" :class="{ 'opacity-60': c.redeemed_at }">
                    <ScratchCard v-if="!c.scratched_at" class="m-4 min-h-44" @revealed="revealed(c)">
                        <div class="grid min-h-44 place-items-center text-6xl">{{ c.emoji }}</div>
                    </ScratchCard>
                    <div v-else class="grid gap-2 p-5 text-center">
                        <span class="text-5xl">{{ c.emoji }}</span>
                        <h3 class="m-0 font-hand text-3xl leading-tight text-berry-deep">{{ c.title }}</h3>
                        <p v-if="c.description" class="m-0 italic text-ink-soft">{{ c.description }}</p>
                        <p v-if="c.redeemed_at" class="badge justify-self-center">redeemed {{ fmtDate(c.redeemed_at, { day: 'numeric', month: 'short' }) }}</p>
                        <button v-else class="btn mt-2 justify-self-center" type="button" @click="redeem(c)">Redeem ♥</button>
                    </div>
                </article>
            </div>

            <div v-else-if="tab === 'given'" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <p v-if="!data.given.length" class="empty sm:col-span-2 lg:col-span-3">You haven't given any yet.</p>
                <article v-for="c in data.given" :key="c.id" class="card grid gap-1 text-center">
                    <span class="text-4xl">{{ c.emoji }}</span>
                    <h3 class="m-0 font-hand text-2xl text-berry-deep">{{ c.title }}</h3>
                    <p class="m-0 text-sm text-ink-soft">
                        {{ c.redeemed_at ? `redeemed ${fmtDate(c.redeemed_at)}` : c.scratched_at ? 'revealed, not redeemed yet' : 'still a surprise 🤫' }}
                    </p>
                    <button v-if="!c.redeemed_at" class="linkish justify-self-center" type="button" @click="remove(c)">take back</button>
                </article>
            </div>

            <form v-else class="card mx-auto grid max-w-lg gap-4" @submit.prevent="give">
                <p class="kicker">A coupon for {{ state.other?.name ?? 'them' }}</p>
                <div class="flex flex-wrap gap-2">
                    <button v-for="e in emojis" :key="e" type="button" :class="['rounded-xl border p-2 text-2xl', form.emoji === e ? 'border-berry bg-blush' : 'border-transparent']" @click="form.emoji = e">{{ e }}</button>
                </div>
                <input v-model="form.title" class="ui-input" maxlength="80" required placeholder="e.g. One movie night, your pick">
                <textarea v-model="form.description" class="ui-textarea" rows="3" maxlength="300" placeholder="Details (optional)"></textarea>
                <button class="btn justify-self-start">Give it 🎁</button>
                <p class="m-0 text-sm text-ink-soft">It stays hidden under a scratch card until they reveal it.</p>
            </form>
        </section>
    </main>
</template>
