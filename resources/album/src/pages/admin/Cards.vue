<script setup>
import { computed, reactive, ref, watch } from 'vue';
import { useRouter } from 'vue-router';
import { api, shrinkImage, upload } from '../../api.js';
import { burst, nameOf, state, toast } from '../../store.js';
import { defaultsFor } from '../../cardArt.js';
import ChristmasCard from '../../components/ChristmasCard.vue';
import CardActions from '../../components/CardActions.vue';
import Icon from '../../components/Icon.vue';

const props = defineProps({ year: Number });
const router = useRouter();
const DESIGNS = [['classic', 'Classic'], ['snow', 'Snowy'], ['gold', 'Red & gold'], ['pine', 'Pine'], ['velitas', 'Velitas'], ['ready', 'Finished card']];

const years = ref([]);
const current = ref(null);
const form = reactive({ design: 'classic', format: 'portrait', title: '', subtitle: '', signature: '' });
const localPhoto = ref('');
const saving = ref(false);
const uploading = ref(0);

const entry = computed(() => years.value.find(y => y.year === props.year) ?? null);
const card = computed(() => entry.value?.card ?? null);
const othersCard = computed(() => card.value && !card.value.mine);
const names = computed(() => [state.me.name, state.other?.name].filter(Boolean).join(' & '));
const preview = computed(() => ({ ...(card.value ?? {}), year: props.year, ...form }));

function fill() {
    const d = defaultsFor(props.year, names.value);
    if (card.value?.mine) {
        Object.assign(form, { design: card.value.design, format: card.value.format, title: card.value.title, subtitle: card.value.subtitle, signature: card.value.signature });
    } else if (!card.value) {
        Object.assign(form, { design: 'classic', format: 'portrait', ...d });
    }
}

async function load() {
    try {
        const data = await api('GET', '/cards');
        years.value = data.years;
        current.value = data.current_year;
        if (props.year) fill();
    } catch (e) { toast(e.message); }
}
watch(() => props.year, () => { localPhoto.value = ''; load(); }, { immediate: true });

async function save(quiet = false) {
    saving.value = true;
    try {
        const isNew = !card.value;
        years.value = (await api('PUT', `/cards/${props.year}`, { ...form })).years;
        if (!quiet) {
            if (isNew) burst(16);
            toast('Card saved ♥', 1800);
        }
        return true;
    } catch (e) {
        toast(e.message);
        return false;
    } finally {
        saving.value = false;
    }
}

async function pickPhoto(file) {
    if (!file) return;
    localPhoto.value = URL.createObjectURL(file);
    if (!card.value && !(await save(true))) return;
    const body = new FormData();
    body.append('photo', await shrinkImage(file));
    try {
        years.value = (await upload(`/cards/${props.year}/photo`, body, p => (uploading.value = p))).years;
        toast('Photo added ♥', 1500);
    } catch (e) {
        toast(e.message);
        localPhoto.value = '';
    } finally {
        uploading.value = 0;
    }
}

async function remove() {
    if (!confirm(`Delete the ${props.year} card?`)) return;
    try { await api('DELETE', `/cards/${props.year}`); toast('Card deleted'); router.push('/admin/cards'); } catch (e) { toast(e.message); }
}
</script>

<template>
    <template v-if="!year">
        <div class="ui-head">
            <div>
                <h1 class="ui-title">Christmas cards</h1>
                <p class="ui-sub">Our tradition: every year one of us makes a postcard, a photo of the two of us with a Christmas wish, to send to the family.</p>
            </div>
        </div>
        <div class="grid gap-3">
            <RouterLink v-for="y in years" :key="y.year" :to="`/admin/cards/${y.year}`" class="ui-card flex items-center justify-between gap-3 !p-4 text-inherit no-underline transition hover:-translate-y-0.5">
                <span class="flex items-center gap-3">
                    <span :class="['grid h-11 w-11 place-items-center rounded-full', y.card ? 'bg-[#e3f0ea] text-pine' : 'bg-blush text-berry-deep']"><Icon :name="y.card ? 'check' : 'tree'" /></span>
                    <span>
                        <span class="block font-hand text-3xl leading-none text-berry-deep">Navidad {{ y.year }}</span>
                        <span class="ui-hint">{{ y.card ? `made by ${nameOf(y.card.by)}` : y.year === current ? 'nobody has started this year\'s card yet' : 'not added yet' }}</span>
                    </span>
                </span>
                <span class="ui-btn ui-btn--soft ui-btn--sm">{{ !y.card ? 'Make it' : y.card.mine ? 'Edit' : 'View' }}</span>
            </RouterLink>
        </div>
    </template>

    <template v-else>
        <div class="ui-head">
            <div>
                <RouterLink to="/admin/cards" class="inline-flex items-center gap-1 text-sm text-ink-soft no-underline hover:text-ink"><Icon name="arrow-left" :size="15" /> All cards</RouterLink>
                <h1 class="ui-title mt-1 font-hand !text-5xl !font-bold text-berry-deep">Navidad {{ year }}</h1>
            </div>
        </div>

        <div v-if="othersCard" class="grid items-start gap-6 lg:grid-cols-[1fr_22rem]">
            <div class="ui-empty"><b>{{ nameOf(card.by) }} made this one ♥</b>You can still download or share it.</div>
            <aside class="ui-card card-stage"><ChristmasCard :card="card" /><CardActions :card="card" /></aside>
        </div>

        <div v-else class="grid items-start gap-6 lg:grid-cols-[1fr_22rem]">
            <form class="ui-card ui-stack" @submit.prevent="save()">
                <div class="ui-field">
                    <span class="ui-label">{{ form.design === 'ready' ? '1. The finished card (image)' : '1. A photo of the two of you' }}</span>
                    <div class="ui-actions">
                        <label class="ui-btn ui-btn--primary cursor-pointer"><Icon name="camera" :size="18" /> {{ card?.has_photo || localPhoto ? 'Change photo' : 'Choose a photo' }}
                            <input type="file" accept="image/*" class="sr-only" @change="pickPhoto($event.target.files[0]); $event.target.value = ''">
                        </label>
                    </div>
                    <div v-if="uploading" class="ui-progress"><span :style="{ width: uploading * 100 + '%' }"></span></div>
                </div>

                <div class="ui-field">
                    <span class="ui-label">2. Style</span>
                    <div class="grid grid-cols-3 gap-3 sm:grid-cols-6">
                        <button v-for="[key, label] in DESIGNS" :key="key" type="button" :aria-pressed="String(form.design === key)"
                                :class="['grid gap-1.5 rounded-xl border-0 bg-transparent p-1.5 text-xs text-ink transition', form.design === key ? 'bg-blush/60 ring-2 ring-berry/60' : 'hover:bg-[#faf2ec]']"
                                @click="form.design = key">
                            <ChristmasCard :card="{ ...preview, design: key, format: 'portrait' }" :photo="localPhoto" />
                            {{ label }}
                        </button>
                    </div>
                </div>

                <p v-if="form.design === 'ready'" class="m-0 ui-hint">Shown exactly as you upload it: no frame, no text on top, in its own shape.</p>

                <div v-if="form.design !== 'ready'" class="ui-field">
                    <span class="ui-label">Shape</span>
                    <div class="ui-tabs self-start">
                        <button type="button" :class="{ 'is-active': form.format === 'portrait' }" @click="form.format = 'portrait'">Portrait</button>
                        <button type="button" :class="{ 'is-active': form.format === 'landscape' }" @click="form.format = 'landscape'">Landscape</button>
                    </div>
                </div>

                <template v-if="form.design !== 'ready'">
                <span class="ui-label">3. The wish</span>
                <label class="ui-field"><span class="ui-hint">Big text</span><input v-model="form.title" class="ui-input ui-input--hand" maxlength="60" placeholder="Feliz Navidad"></label>
                <label class="ui-field"><span class="ui-hint">Second line</span><input v-model="form.subtitle" class="ui-input" maxlength="80" :placeholder="defaultsFor(year).subtitle"></label>
                <label class="ui-field"><span class="ui-hint">From</span><input v-model="form.signature" class="ui-input ui-input--hand" maxlength="80" :placeholder="names"></label>
                </template>

                <div class="ui-actions justify-between">
                    <button class="ui-btn ui-btn--primary" :disabled="saving">{{ card ? 'Save card' : 'Create the card ♥' }}</button>
                    <button v-if="card" type="button" class="ui-btn ui-btn--danger" @click="remove">Delete card</button>
                </div>
            </form>

            <aside class="ui-card card-stage lg:sticky lg:top-6">
                <p class="kicker">Preview</p>
                <ChristmasCard :card="preview" :photo="localPhoto" />
                <CardActions v-if="card" :card="{ ...card, ...form }" />
                <p v-else class="m-0 ui-hint text-center">Save the card to download or share it.</p>
            </aside>
        </div>
    </template>
</template>
