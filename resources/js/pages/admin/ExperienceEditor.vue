<script setup>
import { computed, onMounted, ref } from 'vue';
import AdminLayout from '@components/admin/AdminLayout.vue';
import FieldText from '@components/admin/fields/FieldText.vue';
import FieldSelect from '@components/admin/fields/FieldSelect.vue';
import BilingualText from '@components/admin/fields/BilingualText.vue';
import BilingualTags from '@components/admin/fields/BilingualTags.vue';
import TagListField from '@components/admin/fields/TagListField.vue';
import SaveBar from '@components/admin/SaveBar.vue';
import { useContentStore } from '@composables/admin/useContentStore';
import { useResource } from '@composables/admin/useResource';
import { useConfirm } from '@composables/admin/useConfirm';

/**
 * Bespoke editor for experiences: a company with nested, reorderable roles
 * (bilingual title / description / responsibilities + dates) and technology
 * stacks. Roles and stacks are sent whole and replaced server-side on save.
 */
const ACCENTS = ['emerald', 'sky', 'violet', 'amber', 'rose'].map((v) => ({ value: v, label: v }));

const { state, load } = useContentStore();
const api = useResource('experiences');
const { confirm } = useConfirm();

const items = computed(() => state.resources.experiences ?? []);

const draft = ref(null);
const editingId = ref(null);
const saving = ref(false);
const error = ref('');

const blankRole = () => ({
  start_date: '',
  end_date: '',
  title: { en: '', fr: '' },
  description: { en: '', fr: '' },
  responsibilities: { en: [], fr: [] },
});
const blankStack = () => ({ category: '', accent: 'emerald', items: [] });
const blankExperience = () => ({ company: '', link: '', roles: [blankRole()], stacks: [blankStack()] });

const clone = (value) => JSON.parse(JSON.stringify(value));
const reset = () => {
  draft.value = null;
  editingId.value = null;
  error.value = '';
};

const startCreate = () => {
  error.value = '';
  editingId.value = null;
  draft.value = blankExperience();
};
const startEdit = (item) => {
  error.value = '';
  editingId.value = item.id;
  draft.value = clone(item);
};

const save = async () => {
  saving.value = true;
  error.value = '';
  const payload = clone(draft.value);
  payload.roles.forEach((role) => { role.end_date = role.end_date || null; });
  try {
    if (editingId.value === null) {
      await api.create(payload);
    } else {
      await api.update(editingId.value, payload);
    }
    reset();
  } catch (e) {
    const errors = e?.response?.data?.errors;
    error.value = errors ? Object.values(errors)[0][0] : 'Save failed. Please try again.';
  } finally {
    saving.value = false;
  }
};

const remove = async (item) => {
  const confirmed = await confirm({
    title: 'Delete this experience?',
    message: 'Its roles and stacks will be removed too. This is versioned — you can restore it from History.',
    confirmLabel: 'Delete',
  });
  if (!confirmed) return;
  await api.remove(item.id);
  if (editingId.value === item.id) reset();
};

const move = async (index, direction) => {
  const ids = items.value.map((item) => item.id);
  const target = index + direction;
  if (target < 0 || target >= ids.length) return;
  [ids[index], ids[target]] = [ids[target], ids[index]];
  await api.reorder(ids);
};

onMounted(() => load());
</script>

<template>
  <AdminLayout>
    <section>
      <header class="mb-5 flex items-center justify-between gap-3">
        <h1 class="font-mono text-xl font-bold text-[#c0caf5]">Experience</h1>
        <button
          type="button"
          class="rounded-lg border border-[#7aa2f7]/50 bg-[#7aa2f7]/10 px-3 py-2 text-sm text-[#7aa2f7] hover:bg-[#7aa2f7]/20"
          @click="startCreate"
        >
          + Add
        </button>
      </header>

      <div v-if="draft" class="mb-6 rounded-xl border border-[#7aa2f7]/30 bg-[#1f2335]/50 p-4 sm:p-5">
        <div class="space-y-4">
          <FieldText label="Company" :model-value="draft.company" @update:model-value="draft.company = $event" />
          <FieldText label="Link" :model-value="draft.link" @update:model-value="draft.link = $event" />

          <!-- Roles -->
          <div>
            <div class="mb-2 flex items-center justify-between">
              <h3 class="font-mono text-sm text-[#9ece6a]">Roles</h3>
              <button type="button" class="text-xs text-[#7aa2f7] hover:underline" @click="draft.roles.push(blankRole())">+ role</button>
            </div>
            <div
              v-for="(role, index) in draft.roles"
              :key="index"
              class="mb-3 space-y-3 rounded-lg border border-white/10 bg-[#16161e]/60 p-3"
            >
              <div class="flex items-center justify-between">
                <span class="text-xs text-[#565f89]">Role {{ index + 1 }}</span>
                <button type="button" class="text-xs text-[#f7768e]" @click="draft.roles.splice(index, 1)">remove</button>
              </div>
              <div class="grid gap-2 sm:grid-cols-2">
                <FieldText type="date" label="Start" :model-value="role.start_date" @update:model-value="role.start_date = $event" />
                <FieldText type="date" label="End (blank = present)" :model-value="role.end_date" @update:model-value="role.end_date = $event" />
              </div>
              <BilingualText label="Title" :model-value="role.title" @update:model-value="role.title = $event" />
              <BilingualText label="Description" type="textarea" :model-value="role.description" @update:model-value="role.description = $event" />
              <BilingualTags label="Responsibilities" :model-value="role.responsibilities" @update:model-value="role.responsibilities = $event" />
            </div>
          </div>

          <!-- Stacks -->
          <div>
            <div class="mb-2 flex items-center justify-between">
              <h3 class="font-mono text-sm text-[#9ece6a]">Tech stacks</h3>
              <button type="button" class="text-xs text-[#7aa2f7] hover:underline" @click="draft.stacks.push(blankStack())">+ stack</button>
            </div>
            <div
              v-for="(stack, index) in draft.stacks"
              :key="index"
              class="mb-3 space-y-3 rounded-lg border border-white/10 bg-[#16161e]/60 p-3"
            >
              <div class="flex items-center justify-between">
                <span class="text-xs text-[#565f89]">Stack {{ index + 1 }}</span>
                <button type="button" class="text-xs text-[#f7768e]" @click="draft.stacks.splice(index, 1)">remove</button>
              </div>
              <div class="grid gap-2 sm:grid-cols-2">
                <FieldText label="Category" :model-value="stack.category" @update:model-value="stack.category = $event" />
                <FieldSelect label="Accent" :options="ACCENTS" :model-value="stack.accent" @update:model-value="stack.accent = $event" />
              </div>
              <TagListField label="Items" :model-value="stack.items" @update:model-value="stack.items = $event" />
            </div>
          </div>
        </div>

        <SaveBar :saving="saving" :error="error" @save="save" @cancel="reset" />
      </div>

      <ul class="space-y-2">
        <li
          v-for="(item, index) in items"
          :key="item.id"
          class="flex items-center gap-3 rounded-xl border border-white/[0.06] bg-[#1f2335]/40 px-3 py-2.5"
        >
          <div class="flex flex-col text-xs leading-none">
            <button type="button" class="px-1.5 py-1 text-[#565f89] hover:text-[#c0caf5] disabled:opacity-20" :disabled="index === 0" aria-label="Move up" @click="move(index, -1)">▲</button>
            <button type="button" class="px-1.5 py-1 text-[#565f89] hover:text-[#c0caf5] disabled:opacity-20" :disabled="index === items.length - 1" aria-label="Move down" @click="move(index, 1)">▼</button>
          </div>
          <span class="min-w-0 flex-1 truncate font-mono text-sm text-[#c0caf5]">{{ item.company }}</span>
          <button type="button" class="rounded-md border border-white/10 px-2.5 py-1 text-xs text-[#a9b1d6] hover:border-[#7aa2f7]/50 hover:text-[#7aa2f7]" @click="startEdit(item)">Edit</button>
          <button type="button" class="rounded-md border border-white/10 px-2.5 py-1 text-xs text-[#a9b1d6] hover:border-[#f7768e]/50 hover:text-[#f7768e]" @click="remove(item)">Delete</button>
        </li>
      </ul>
    </section>
  </AdminLayout>
</template>
