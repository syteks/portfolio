<script setup>
import { computed, ref, watch } from 'vue';
import { adminSchema } from '@/data/adminSchema';
import { useContentStore } from '@composables/admin/useContentStore';
import { useResource } from '@composables/admin/useResource';
import { useConfirm } from '@composables/admin/useConfirm';
import FieldRenderer from '@components/admin/FieldRenderer.vue';
import SaveBar from '@components/admin/SaveBar.vue';

/**
 * Generic list editor for any resource described in adminSchema. Renders the
 * list with add / edit / delete / reorder controls and a schema-driven form,
 * delegating persistence to the resource CRUD composable.
 */
const props = defineProps({ resource: { type: String, required: true } });

const { state } = useContentStore();

const schema = computed(() => adminSchema[props.resource]);
const items = computed(() => state.resources[props.resource] ?? []);
const api = computed(() => useResource(props.resource));
const { confirm } = useConfirm();

const draft = ref(null);
const editingId = ref(null);
const saving = ref(false);
const error = ref('');

const clone = (value) => JSON.parse(JSON.stringify(value));

const reset = () => {
  draft.value = null;
  editingId.value = null;
  error.value = '';
};

// Leaving one resource for another closes any open form.
watch(() => props.resource, reset);

const startCreate = () => {
  error.value = '';
  editingId.value = null;
  draft.value = schema.value.blank();
};

const startEdit = (item) => {
  error.value = '';
  editingId.value = item.id;
  draft.value = clone(item);
};

const firstError = (e) => {
  const errors = e?.response?.data?.errors;
  if (errors) return Object.values(errors)[0][0];
  return e?.response?.data?.message ?? 'Save failed. Please try again.';
};

const save = async () => {
  saving.value = true;
  error.value = '';
  try {
    if (editingId.value === null) {
      await api.value.create(draft.value);
    } else {
      await api.value.update(editingId.value, draft.value);
    }
    reset();
  } catch (e) {
    error.value = firstError(e);
  } finally {
    saving.value = false;
  }
};

const remove = async (item) => {
  const confirmed = await confirm({
    title: `Delete this ${schema.value.singular}?`,
    message: 'This is versioned — you can restore it from History.',
    confirmLabel: 'Delete',
  });
  if (!confirmed) return;
  await api.value.remove(item.id);
  if (editingId.value === item.id) reset();
};

const move = async (index, direction) => {
  const ids = items.value.map((item) => item.id);
  const target = index + direction;
  if (target < 0 || target >= ids.length) return;
  [ids[index], ids[target]] = [ids[target], ids[index]];
  await api.value.reorder(ids);
};
</script>

<template>
  <section>
    <header class="mb-5 flex items-center justify-between gap-3">
      <div>
        <h1 class="font-mono text-xl font-bold text-[#c0caf5]">{{ schema.title }}</h1>
        <p class="text-xs text-[#565f89]">{{ items.length }} {{ items.length === 1 ? schema.singular : `${schema.singular}s` }}</p>
      </div>
      <button
        type="button"
        class="rounded-lg border border-[#7aa2f7]/50 bg-[#7aa2f7]/10 px-3 py-2 text-sm text-[#7aa2f7] transition-colors hover:bg-[#7aa2f7]/20"
        @click="startCreate"
      >
        + Add
      </button>
    </header>

    <!-- Edit / create form -->
    <div v-if="draft" class="mb-6 rounded-xl border border-[#7aa2f7]/30 bg-[#1f2335]/50 p-4 sm:p-5">
      <h2 class="mb-4 font-mono text-sm text-[#7aa2f7]">
        {{ editingId === null ? `New ${schema.singular}` : `Editing ${schema.singular}` }}
      </h2>
      <div class="space-y-4">
        <FieldRenderer
          v-for="field in schema.fields"
          :key="field.name"
          :field="field"
          :model-value="draft[field.name]"
          @update:model-value="draft[field.name] = $event"
        />
      </div>
      <SaveBar :saving="saving" :error="error" @save="save" @cancel="reset" />
    </div>

    <!-- List -->
    <ul class="space-y-2">
      <li
        v-for="(item, index) in items"
        :key="item.id"
        class="flex items-center gap-3 rounded-xl border border-white/[0.06] bg-[#1f2335]/40 px-3 py-2.5"
      >
        <div class="flex flex-col text-xs leading-none">
          <button
            type="button"
            class="px-1.5 py-1 text-[#565f89] transition-colors hover:text-[#c0caf5] disabled:opacity-20"
            :disabled="index === 0"
            aria-label="Move up"
            @click="move(index, -1)"
          >▲</button>
          <button
            type="button"
            class="px-1.5 py-1 text-[#565f89] transition-colors hover:text-[#c0caf5] disabled:opacity-20"
            :disabled="index === items.length - 1"
            aria-label="Move down"
            @click="move(index, 1)"
          >▼</button>
        </div>

        <span class="min-w-0 flex-1 truncate font-mono text-sm text-[#c0caf5]">
          {{ schema.summary(item) }}
        </span>

        <button
          type="button"
          class="rounded-md border border-white/10 px-2.5 py-1 text-xs text-[#a9b1d6] transition-colors hover:border-[#7aa2f7]/50 hover:text-[#7aa2f7]"
          @click="startEdit(item)"
        >
          Edit
        </button>
        <button
          type="button"
          class="rounded-md border border-white/10 px-2.5 py-1 text-xs text-[#a9b1d6] transition-colors hover:border-[#f7768e]/50 hover:text-[#f7768e]"
          @click="remove(item)"
        >
          Delete
        </button>
      </li>
    </ul>
  </section>
</template>
