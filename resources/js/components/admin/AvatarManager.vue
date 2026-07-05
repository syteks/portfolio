<script setup>
import { ref } from 'vue';
import { useAdminApi } from '@composables/admin/useAdminApi';
import { useConfirm } from '@composables/admin/useConfirm';

/**
 * Uploads, previews and deletes the rotating hero photos. Each operation hits
 * the versioned avatar API directly; the parent keeps its avatar list in sync
 * via update:avatars.
 */
const props = defineProps({
  avatars: { type: Array, default: () => [] },
});
const emit = defineEmits(['update:avatars']);

const api = useAdminApi();
const { confirm } = useConfirm();

const uploading = ref(false);
const error = ref('');
const fileInput = ref(null);

const upload = async (event) => {
  const file = event.target.files?.[0];
  if (!file) return;
  uploading.value = true;
  error.value = '';
  try {
    const form = new FormData();
    form.append('photo', file);
    const { data } = await api.post('/avatars', form, {
      headers: { 'Content-Type': 'multipart/form-data' },
    });
    emit('update:avatars', [...props.avatars, data]);
  } catch (e) {
    error.value = e?.response?.data?.errors?.photo?.[0] ?? 'Upload failed. Use an image under 4 MB.';
  } finally {
    uploading.value = false;
    if (fileInput.value) fileInput.value.value = '';
  }
};

const remove = async (photo) => {
  const confirmed = await confirm({ title: 'Delete this photo?', confirmLabel: 'Delete' });
  if (!confirmed) return;
  await api.delete(`/avatars/${photo.id}`);
  emit('update:avatars', props.avatars.filter((item) => item.id !== photo.id));
};
</script>

<template>
  <div>
    <span class="mb-1 block text-xs font-semibold text-[#9ece6a]">Hero photos</span>
    <p class="mb-3 text-xs text-[#565f89]">
      Upload one or more. Two or more rotate in the hero with a progress ring around the picture.
    </p>

    <div class="flex flex-wrap gap-3">
      <div v-for="photo in avatars" :key="photo.id" class="relative">
        <img :src="photo.url" alt="" class="h-24 w-16 rounded-lg border border-white/10 object-cover" />
        <button
          type="button"
          class="absolute -right-2 -top-2 flex h-6 w-6 items-center justify-center rounded-full border border-white/10 bg-[#16161e] text-sm text-[#f7768e] transition-colors hover:bg-[#f7768e]/15"
          aria-label="Delete photo"
          @click="remove(photo)"
        >×</button>
      </div>

      <label
        class="flex h-24 w-16 cursor-pointer items-center justify-center rounded-lg border border-dashed border-white/20 text-2xl text-[#565f89] transition-colors hover:border-[#7aa2f7]/50 hover:text-[#7aa2f7]"
      >
        <span v-if="!uploading">+</span>
        <span v-else class="text-xs">…</span>
        <input ref="fileInput" type="file" accept="image/*" class="hidden" @change="upload" />
      </label>
    </div>

    <p v-if="error" class="mt-2 text-xs text-[#f7768e]">{{ error }}</p>
  </div>
</template>
