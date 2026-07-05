<script setup>
import TagListField from './TagListField.vue';

/**
 * Edits a translatable list of tags as its {en, fr} pair.
 */
const props = defineProps({
  modelValue: { type: Object, default: () => ({ en: [], fr: [] }) },
  label: { type: String, default: '' },
});
const emit = defineEmits(['update:modelValue']);

const setLocale = (locale, value) => {
  emit('update:modelValue', { ...props.modelValue, [locale]: value });
};
</script>

<template>
  <div>
    <span v-if="label" class="mb-1 block text-xs font-semibold text-[#9ece6a]">{{ label }}</span>
    <div class="grid gap-2 sm:grid-cols-2">
      <TagListField label="EN" :model-value="modelValue.en" @update:model-value="(value) => setLocale('en', value)" />
      <TagListField label="FR" :model-value="modelValue.fr" @update:model-value="(value) => setLocale('fr', value)" />
    </div>
  </div>
</template>
