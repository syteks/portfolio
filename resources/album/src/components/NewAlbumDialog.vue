<script setup>
import { nextTick, reactive, ref, watch } from 'vue';
import { useRouter } from 'vue-router';
import { api } from '../api.js';
import { burst, toast } from '../store.js';
import { fmtDate } from '../utils.js';
import Sheet from './Sheet.vue';
import DatePicker from './DatePicker.vue';

const props = defineProps({ open: Boolean });
const emit = defineEmits(['close']);
const router = useRouter();
const EMOJIS = ['📸', '✈️', '🏖️', '🎄', '🎂', '💍', '🌸', '🍝', '⛰️', '🎡', '🏙️', '☕', '🎶', '🐶', '🌅', '💛'];
const form = reactive({ title: '', emoji: '📸', date: '', subtitle: '' });
const more = ref(false);
const saving = ref(false);
const titleInput = ref(null);

watch(() => props.open, async on => {
    if (!on) return;
    Object.assign(form, { title: '', emoji: '📸', date: '', subtitle: '' });
    more.value = false;
    // Only jump into the field where there's a real keyboard; on phones let them look first.
    if (matchMedia('(pointer: fine)').matches) {
        await nextTick();
        titleInput.value?.focus({ preventScroll: true });
    }
});

async function create() {
    if (!form.title.trim()) return toast('Give it a name first ♥', 1600);
    saving.value = true;
    try {
        const { key } = await api('POST', '/albums', { ...form, title: form.title.trim(), date: form.date || null, subtitle: form.subtitle || null });
        burst(16);
        toast('New album ready ♥ add some photos');
        emit('close');
        router.push(`/album/${key}`);
    } catch (e) {
        toast(e.message);
    } finally {
        saving.value = false;
    }
}
</script>

<template>
    <Sheet :open="open" title="A new album" @close="emit('close')">
        <form class="grid gap-5" @submit.prevent="create">
            <div class="flex items-center gap-4 rounded-2xl bg-[#fdf8f4] p-3">
                <div class="grid h-24 w-20 shrink-0 rotate-[-3deg] place-items-center rounded-sm bg-white pb-4 pt-2 shadow-md">
                    <span class="grid h-16 w-16 place-items-center rounded-sm bg-blush text-3xl">{{ form.emoji }}</span>
                </div>
                <div class="min-w-0">
                    <p class="m-0 truncate font-hand text-3xl leading-tight text-berry-deep">{{ form.title || 'Your album' }}</p>
                    <p class="m-0 ui-hint">{{ form.date ? fmtDate(form.date) : 'a trip, a date, a moment…' }}</p>
                </div>
            </div>

            <label class="ui-field">
                <span class="ui-label">Name</span>
                <input ref="titleInput" v-model="form.title" class="ui-input ui-input--hand" maxlength="80" enterkeyhint="done" placeholder="Cartagena trip, our first Christmas…">
            </label>

            <div class="ui-field">
                <span class="ui-label">Emoji</span>
                <div class="-mx-1 flex snap-x gap-1.5 overflow-x-auto px-1 pb-1" role="radiogroup" aria-label="Emoji">
                    <button v-for="e in EMOJIS" :key="e" type="button" role="radio" :aria-checked="String(form.emoji === e)"
                            :class="['grid h-12 w-12 shrink-0 snap-start place-items-center rounded-2xl border-0 text-2xl transition', form.emoji === e ? 'bg-blush shadow-inner' : 'bg-[#faf2ec] hover:bg-[#f4e5dc]']"
                            @click="form.emoji = e">{{ e }}</button>
                </div>
            </div>

            <button v-if="!more" type="button" class="linkish justify-self-start" @click="more = true">＋ add a date &amp; a line (optional)</button>
            <template v-else>
                <div class="ui-field">
                    <span class="ui-label">When was it?</span>
                    <DatePicker v-model="form.date" placeholder="Pick a date" label="Album date" />
                </div>
                <label class="ui-field">
                    <span class="ui-label">A little line under the title</span>
                    <input v-model="form.subtitle" class="ui-input" maxlength="300" placeholder="Sun, salt and the walled city.">
                </label>
            </template>

            <div class="sticky bottom-0 -mx-1 bg-white px-1 pb-1 pt-2">
                <button class="ui-btn ui-btn--primary ui-btn--block" :disabled="saving || !form.title.trim()">{{ saving ? 'Creating…' : 'Create album ♥' }}</button>
            </div>
        </form>
    </Sheet>
</template>
