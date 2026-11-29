<script setup>
import { ref } from 'vue';
import { api } from '../api.js';

const model = defineModel({ type: String, default: '' });
defineProps({ placeholder: String, rows: { type: Number, default: 10 } });

const preview = ref(false);
const html = ref('');

async function showPreview() {
    preview.value = !preview.value;
    if (preview.value) html.value = (await api('POST', '/markdown', { text: model.value }).catch(() => ({ html: '' }))).html;
}
</script>

<template>
    <div class="grid gap-2">
        <div class="flex items-center justify-between text-xs text-ink-soft">
            <span>**bold**, *italic*, blank line = new paragraph</span>
            <button type="button" class="linkish" @click="showPreview">{{ preview ? 'edit' : 'preview' }}</button>
        </div>
        <div v-if="preview" class="letter__paper !m-0" style="animation:none" v-html="html || '<p><em>Nothing yet…</em></p>'"></div>
        <textarea v-else v-model="model" :rows="rows" :placeholder="placeholder"
                  class="ui-textarea ui-textarea--hand"></textarea>
    </div>
</template>
