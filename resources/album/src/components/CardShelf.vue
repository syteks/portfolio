<script setup>
import { onMounted, ref, watch } from 'vue';
import { api } from '../api.js';
import { nameOf, state, toast } from '../store.js';
import ChristmasCard from './ChristmasCard.vue';
import CardActions from './CardActions.vue';
import Sheet from './Sheet.vue';

const years = ref([]);
const current = ref(null);
const viewing = ref(null);

async function load() {
    try {
        const data = await api('GET', '/cards');
        years.value = data.years;
        current.value = data.current_year;
    } catch (e) { toast(e.message); }
}

onMounted(load);
watch(() => state.version, load);
</script>

<template>
    <div class="card-shelf">
        <div v-for="(entry, i) in years" :key="entry.year" v-reveal class="card-shelf__item" :style="{ '--d': (i % 4) * 90 + 'ms' }">
            <template v-if="entry.card">
                <button type="button" :aria-label="`Open the ${entry.year} Christmas card`" @click="viewing = entry.card">
                    <ChristmasCard :card="entry.card" />
                </button>
                <span class="card-shelf__label">Navidad {{ entry.year }}</span>
                <span class="card-shelf__meta">made by {{ nameOf(entry.card.by) }}</span>
            </template>
            <template v-else>
                <RouterLink :to="`/admin/cards/${entry.year}`" class="xcard xcard--empty no-underline">
                    <span class="polaroid-add__plus">+</span>
                    <span class="font-hand text-2xl text-berry-deep">{{ entry.year === current ? `Make our ${entry.year} card` : `Add our ${entry.year} card` }}</span>
                    <span class="ui-hint">a photo of us + a Christmas wish for the family</span>
                </RouterLink>
                <span class="card-shelf__label">Navidad {{ entry.year }}</span>
            </template>
        </div>
    </div>

    <Sheet :open="!!viewing" :title="viewing ? `Navidad ${viewing.year}` : ''" @close="viewing = null">
        <div v-if="viewing" class="card-stage">
            <ChristmasCard :card="viewing" />
            <CardActions :card="viewing" />
            <RouterLink v-if="viewing.mine" class="text-sm text-berry-deep" :to="`/admin/cards/${viewing.year}`" @click="viewing = null">edit this card</RouterLink>
        </div>
    </Sheet>
</template>
