<script setup>
import { computed } from 'vue';
import { useContentStore } from '@composables/admin/useContentStore';
import FieldText from '@components/admin/fields/FieldText.vue';
import FieldTextarea from '@components/admin/fields/FieldTextarea.vue';
import FieldNumber from '@components/admin/fields/FieldNumber.vue';
import FieldSelect from '@components/admin/fields/FieldSelect.vue';
import FieldToggle from '@components/admin/fields/FieldToggle.vue';
import BilingualText from '@components/admin/fields/BilingualText.vue';
import BilingualTags from '@components/admin/fields/BilingualTags.vue';

/**
 * Renders a single schema field by type and resolves dynamic select options
 * (`optionsFrom`) from another resource loaded in the store.
 */
const props = defineProps({
  field: { type: Object, required: true },
  modelValue: { type: [String, Number, Object, Array, Boolean, null], default: null },
});
defineEmits(['update:modelValue']);

const { state } = useContentStore();

const options = computed(() => {
  if (!props.field.optionsFrom) return props.field.options ?? [];
  return (state.resources[props.field.optionsFrom] ?? []).map((item) => ({
    value: item.id,
    label: item.label?.en ?? item.name ?? item.slug ?? String(item.id),
  }));
});
</script>

<template>
  <FieldText
    v-if="field.type === 'text'"
    :label="field.label"
    :model-value="modelValue"
    @update:model-value="$emit('update:modelValue', $event)"
  />
  <FieldTextarea
    v-else-if="field.type === 'textarea'"
    :label="field.label"
    :model-value="modelValue"
    @update:model-value="$emit('update:modelValue', $event)"
  />
  <FieldNumber
    v-else-if="field.type === 'number'"
    :label="field.label"
    :min="field.min ?? null"
    :max="field.max ?? null"
    :model-value="modelValue"
    @update:model-value="$emit('update:modelValue', $event)"
  />
  <FieldSelect
    v-else-if="field.type === 'select'"
    :label="field.label"
    :options="options"
    :model-value="modelValue"
    @update:model-value="$emit('update:modelValue', $event)"
  />
  <FieldToggle
    v-else-if="field.type === 'toggle'"
    :label="field.label"
    :model-value="modelValue"
    @update:model-value="$emit('update:modelValue', $event)"
  />
  <BilingualText
    v-else-if="field.type === 'bilingual-text'"
    :label="field.label"
    type="text"
    :model-value="modelValue"
    @update:model-value="$emit('update:modelValue', $event)"
  />
  <BilingualText
    v-else-if="field.type === 'bilingual-textarea'"
    :label="field.label"
    type="textarea"
    :model-value="modelValue"
    @update:model-value="$emit('update:modelValue', $event)"
  />
  <BilingualTags
    v-else-if="field.type === 'bilingual-tags'"
    :label="field.label"
    :model-value="modelValue"
    @update:model-value="$emit('update:modelValue', $event)"
  />
</template>
