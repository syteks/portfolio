<script setup>
import Icon from '../../components/Icon.vue';
import { computed, nextTick, reactive, ref, watch } from 'vue';
import { useRouter } from 'vue-router';
import { api, photoUrl } from '../../api.js';
import { state, toast } from '../../store.js';
import MarkdownField from '../../components/MarkdownField.vue';
import PhotoUploader from '../../components/PhotoUploader.vue';
import DatePicker from '../../components/DatePicker.vue';

const props = defineProps({ albumKey: String });
const router = useRouter();
const album = ref(null);
const meta = reactive({ title: '', subtitle: '', emoji: '', date: '' });
const note = ref('');
const saving = reactive({ meta: false, note: false });

const myNote = computed(() => album.value?.notes.find(n => n.user === state.me.id));
const theirNote = computed(() => album.value?.notes.find(n => n.user !== state.me.id && n.html));
const isCustom = computed(() => album.value?.kind === 'custom');

async function load(resetForms = true) {
    try {
        album.value = await api('GET', `/albums/${props.albumKey}`);
        if (resetForms) {
            Object.assign(meta, { title: album.value.title ?? '', subtitle: album.value.subtitle ?? '', emoji: album.value.emoji ?? '', date: album.value.date ?? '' });
            note.value = myNote.value?.body ?? '';
            if (location.hash === '#letter') { await nextTick(); document.getElementById('letter')?.scrollIntoView({ behavior: 'smooth' }); }
        }
    } catch (e) { toast(e.message); }
}
watch(() => props.albumKey, () => load(), { immediate: true });

async function saveMeta() {
    saving.meta = true;
    const payload = { title: meta.title || null, subtitle: meta.subtitle || null, ...(isCustom.value ? { emoji: meta.emoji || null, date: meta.date || null } : {}) };
    try { await api('PUT', `/albums/${props.albumKey}`, payload); toast('Saved ♥', 1800); await load(false); } catch (e) { toast(e.message); } finally { saving.meta = false; }
}

async function saveNote() {
    saving.note = true;
    try { await api('PUT', `/albums/${props.albumKey}/note`, { body: note.value }); toast('Your letter is saved ♥', 2000); } catch (e) { toast(e.message); } finally { saving.note = false; }
}

async function caption(p) {
    try { await api('PUT', `/photos/${p.id}`, { caption: p.caption || null }); toast('Caption saved', 1200); } catch (e) { toast(e.message); }
}
async function move(p, direction) {
    try { await api('POST', `/photos/${p.id}/move`, { direction }); await load(false); } catch (e) { toast(e.message); }
}
async function cover(p) {
    try { await api('PUT', `/albums/${props.albumKey}`, { cover: p.id }); album.value.cover = p.id; toast('Cover set ♥', 1500); } catch (e) { toast(e.message); }
}
async function remove(p) {
    if (!confirm('Delete this photo?')) return;
    try { await api('DELETE', `/photos/${p.id}`); await load(false); } catch (e) { toast(e.message); }
}
async function removeAlbum() {
    if (!confirm(`Delete "${album.value.label}" and its ${album.value.photos.length} photos? This can't be undone.`)) return;
    try { await api('DELETE', `/albums/${props.albumKey}`); toast('Album deleted'); router.push('/admin/albums'); } catch (e) { toast(e.message); }
}
const isCover = (p, i) => album.value.cover === p.id || (!album.value.cover && i === 0);
</script>

<template>
    <div v-if="album" class="grid gap-6">
        <div class="ui-head !mb-0">
            <div>
                <RouterLink to="/admin/albums" class="inline-flex items-center gap-1 text-sm text-ink-soft no-underline hover:text-ink"><Icon name="arrow-left" :size="15" /> All albums</RouterLink>
                <h1 class="ui-title mt-1 font-hand !text-5xl !font-bold text-berry-deep">{{ isCustom && album.emoji ? album.emoji + ' ' : '' }}{{ album.label }}</h1>
            </div>
            <RouterLink class="ui-btn ui-btn--soft" :to="`/album/${album.key}`"><Icon name="eye" :size="18" /> View album</RouterLink>
        </div>

        <section class="ui-card ui-stack">
            <div>
                <h2 class="ui-card__title">Photos <span class="ui-chip ml-1">{{ album.photos.length }}</span></h2>
                <p class="ui-card__desc">Both of you can add photos. Tap a caption to edit it. Only the person who uploaded a photo can delete it.</p>
            </div>
            <PhotoUploader :album-key="album.key" @uploaded="load(false)" />

            <div v-if="album.photos.length" class="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-4">
                <figure v-for="(p, i) in album.photos" :key="p.id" class="group m-0 overflow-hidden rounded-2xl border border-[#f1e5dc] bg-white">
                    <div class="relative">
                        <img :src="photoUrl(p.id, true)" alt="" class="aspect-square w-full object-cover" loading="lazy">
                        <span v-if="isCover(p, i)" class="ui-chip ui-chip--berry absolute left-2 top-2 shadow"><Icon name="star" :size="13" /> cover</span>
                        <div class="absolute inset-x-2 bottom-2 flex justify-between gap-1">
                            <span class="flex gap-1">
                                <button type="button" class="ui-icon-btn" :disabled="i === 0" aria-label="Move earlier" @click="move(p, -1)"><Icon name="arrow-left" :size="17" /></button>
                                <button type="button" class="ui-icon-btn" :disabled="i === album.photos.length - 1" aria-label="Move later" @click="move(p, 1)"><Icon name="arrow-right" :size="17" /></button>
                            </span>
                            <span class="flex gap-1">
                                <button v-if="!isCover(p, i)" type="button" class="ui-icon-btn" aria-label="Use as cover" title="Use as cover" @click="cover(p)"><Icon name="star" :size="17" /></button>
                                <button v-if="p.can_delete" type="button" class="ui-icon-btn ui-icon-btn--danger" aria-label="Delete photo" @click="remove(p)"><Icon name="trash" :size="17" /></button>
                            </span>
                        </div>
                    </div>
                    <input v-model="p.caption" class="w-full border-0 border-t border-[#f4e8e0] bg-transparent px-3 py-2.5 font-hand text-xl outline-none focus:bg-[#fffaf6]" maxlength="200" placeholder="add a caption…" @change="caption(p)">
                </figure>
            </div>
        </section>

        <section id="letter" class="ui-card ui-stack scroll-mt-6">
            <div>
                <h2 class="ui-card__title inline-flex items-center gap-2"><Icon name="mail" :size="18" /> Your letter for this album</h2>
                <p class="ui-card__desc">It appears as a sealed envelope at the end of the album. {{ theirNote ? `${theirNote.name} has written theirs ♥` : `${state.other?.name ?? 'They'} can write one too.` }}</p>
            </div>
            <MarkdownField v-model="note" :placeholder="`Dear ${state.other?.name ?? 'you'},…`" />
            <div class="ui-actions"><button class="ui-btn ui-btn--primary" type="button" :disabled="saving.note" @click="saveNote">Save my letter</button></div>
        </section>

        <form class="ui-card ui-stack" @submit.prevent="saveMeta">
            <h2 class="ui-card__title">Details</h2>
            <div :class="isCustom ? 'grid gap-4 sm:grid-cols-[6rem_1fr]' : ''">
                <label v-if="isCustom" class="ui-field"><span class="ui-label">Emoji</span><input v-model="meta.emoji" class="ui-input text-center text-2xl" maxlength="16"></label>
                <label class="ui-field"><span class="ui-label">Title</span><input v-model="meta.title" class="ui-input" maxlength="120" :required="isCustom" :placeholder="isCustom ? 'Album title' : 'e.g. The year it all started (optional)'"></label>
            </div>
            <label class="ui-field"><span class="ui-label">Subtitle</span><input v-model="meta.subtitle" class="ui-input" maxlength="300" placeholder="A little line under the title (optional)"></label>
            <div v-if="isCustom" class="ui-field"><span class="ui-label">Date</span><DatePicker v-model="meta.date" label="Album date" placeholder="No date" /></div>
            <div class="ui-actions justify-between">
                <button class="ui-btn ui-btn--primary" :disabled="saving.meta">Save details</button>
                <button v-if="album.can_delete" type="button" class="ui-btn ui-btn--danger" @click="removeAlbum">Delete album</button>
            </div>
        </form>
    </div>
</template>
