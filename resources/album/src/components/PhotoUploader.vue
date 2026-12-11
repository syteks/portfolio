<script setup>
import Icon from './Icon.vue';
import { reactive, ref } from 'vue';
import { shrinkImage, upload } from '../api.js';
import { burst, toast } from '../store.js';

// The <input> sits inside the <label>, so a tap opens the picker directly (iOS needs that).
const props = defineProps({ albumKey: { type: String, required: true }, variant: { type: String, default: 'dropzone' } });
const emit = defineEmits(['uploaded']);
const queue = ref([]); // { name, progress, error }
const over = ref(false);
const busy = ref(false);

async function add(files) {
    const list = [...files].filter(f => f.type.startsWith('image/') || /\.(heic|heif)$/i.test(f.name));
    if (!list.length) return;
    // Reactive, so progress written by the upload callback reaches the template.
    const items = list.map(file => reactive({ name: file.name, progress: 0, error: '', file }));
    queue.value.push(...items);
    busy.value = true;
    let ok = 0;
    for (const item of items) {
        try {
            const form = new FormData();
            form.append('photo', await shrinkImage(item.file));
            if (item.file.lastModified) form.append('taken_at', new Date(item.file.lastModified).toISOString());
            await upload(`/albums/${props.albumKey}/photos`, form, p => (item.progress = p));
            item.progress = 1;
            ok++;
        } catch (e) {
            item.error = e.message;
        }
        item.file = null;
    }
    busy.value = false;
    queue.value = queue.value.filter(q => q.error);
    if (ok) {
        burst(12);
        toast(`${ok} ${ok === 1 ? 'photo' : 'photos'} added ♥`);
        emit('uploaded', ok);
    }
}

function drop(e) {
    over.value = false;
    add(e.dataTransfer.files);
}
</script>

<template>
    <div :class="variant === 'polaroid' ? 'contents' : 'grid gap-3'">
        <label v-if="variant === 'polaroid'" class="polaroid-add" @dragover.prevent @drop.prevent="drop">
            <span class="polaroid-add__plus">{{ busy ? '…' : '+' }}</span>
            <span class="polaroid-add__label">{{ busy ? 'uploading…' : 'add photos' }}</span>
            <input type="file" accept="image/*" multiple class="sr-only" @change="add($event.target.files); $event.target.value = ''">
        </label>
        <label v-else :class="['dropzone', { 'is-over': over }]" @dragover.prevent="over = true" @dragleave="over = false" @drop.prevent="drop">
            <span class="grid h-14 w-14 place-items-center rounded-full bg-blush text-berry-deep"><Icon name="camera" :size="26" /></span>
            <span class="font-hand text-2xl text-berry-deep">{{ busy ? 'Uploading…' : 'Tap to add photos' }}</span>
            <span class="ui-hint">or drop them here · location data is removed</span>
            <input type="file" accept="image/*" multiple class="sr-only" @change="add($event.target.files); $event.target.value = ''">
        </label>

        <ul v-if="queue.length" class="m-0 grid list-none gap-2 p-0" :class="{ 'col-span-full': variant === 'polaroid' }">
            <li v-for="(q, i) in queue" :key="i" class="grid gap-1 text-sm">
                <span class="flex justify-between gap-2"><span class="truncate">{{ q.name }}</span><span :class="q.error ? 'text-berry-deep' : 'text-ink-soft'">{{ q.error || Math.round(q.progress * 100) + '%' }}</span></span>
                <span v-if="!q.error" class="ui-progress"><span :style="{ width: q.progress * 100 + '%' }"></span></span>
            </li>
        </ul>
    </div>
</template>
