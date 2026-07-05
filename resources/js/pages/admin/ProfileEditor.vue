<script setup>
import { onMounted, ref } from 'vue';
import AdminLayout from '@components/admin/AdminLayout.vue';
import FieldText from '@components/admin/fields/FieldText.vue';
import FieldNumber from '@components/admin/fields/FieldNumber.vue';
import BilingualText from '@components/admin/fields/BilingualText.vue';
import BilingualTags from '@components/admin/fields/BilingualTags.vue';
import AvatarManager from '@components/admin/AvatarManager.vue';
import SaveBar from '@components/admin/SaveBar.vue';
import { useAdminApi } from '@composables/admin/useAdminApi';
import { useContentStore } from '@composables/admin/useContentStore';

const api = useAdminApi();
const { state, load, setProfile } = useContentStore();

const draft = ref(null);
const saving = ref(false);
const error = ref('');
const saved = ref(false);

const fields = [
  { name: 'name', label: 'Name' },
  { name: 'handle', label: 'Handle' },
  { name: 'host', label: 'Host' },
  { name: 'avatar', label: 'Fallback avatar URL (used when no photos are uploaded)' },
  { name: 'email', label: 'Email' },
  { name: 'location', label: 'Location' },
  { name: 'timezone', label: 'Timezone' },
];

onMounted(async () => {
  await load();
  draft.value = JSON.parse(JSON.stringify(state.profile));
});

const onAvatars = (list) => {
  draft.value.avatars = list;
  if (state.profile) state.profile.avatars = list;
};

const save = async () => {
  saving.value = true;
  error.value = '';
  saved.value = false;
  try {
    const { data } = await api.put('/profile', draft.value);
    setProfile(data);
    saved.value = true;
  } catch (e) {
    const errors = e?.response?.data?.errors;
    error.value = errors ? Object.values(errors)[0][0] : 'Save failed. Please try again.';
  } finally {
    saving.value = false;
  }
};
</script>

<template>
  <AdminLayout>
    <section v-if="draft">
      <h1 class="mb-5 font-mono text-xl font-bold text-[#c0caf5]">Profile</h1>

      <div class="space-y-4">
        <FieldText
          v-for="field in fields"
          :key="field.name"
          :label="field.label"
          :model-value="draft[field.name]"
          @update:model-value="draft[field.name] = $event"
        />
        <FieldNumber
          label="Experience since (year)"
          :min="1990"
          :max="new Date().getFullYear()"
          :model-value="draft.experience_since"
          @update:model-value="draft.experience_since = $event"
        />
        <BilingualText
          label="Bio"
          type="textarea"
          :model-value="draft.bio"
          @update:model-value="draft.bio = $event"
        />
        <BilingualTags
          label="Hero roles"
          :model-value="draft.roles"
          @update:model-value="draft.roles = $event"
        />

        <AvatarManager :avatars="draft.avatars ?? []" @update:avatars="onAvatars" />

        <FieldNumber
          label="Photo rotation interval (seconds)"
          :min="1"
          :max="60"
          :model-value="draft.avatar_interval"
          @update:model-value="draft.avatar_interval = $event"
        />
      </div>

      <p v-if="saved" class="mt-3 text-xs text-[#9ece6a]">Saved.</p>
      <SaveBar :saving="saving" :error="error" @save="save" @cancel="saved = false" />
    </section>
  </AdminLayout>
</template>
