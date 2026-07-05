<script setup>
import FieldText from './FieldText.vue';
import FieldTextarea from './FieldTextarea.vue';

/**
 * Edits a translatable string as its {en, fr} pair. English and French sit
 * side by side on wide screens and stack on mobile, so both languages are
 * always visible and required together.
 */
const props = defineProps({
  modelValue: { type: Object, default: () => ({ en: '', fr: '' }) },
  label: { type: String, default: '' },
  type: { type: String, default: 'text' },
});
const emit = defineEmits(['update:modelValue']);

const field = props.type === 'textarea' ? FieldTextarea : FieldText;

const setLocale = (locale, value) => {
  emit('update:modelValue', { ...props.modelValue, [locale]: value });
};
</script>

<template>
  <div>
    <span v-if="label" class="mb-1 block text-xs font-semibold text-[#9ece6a]">{{ label }}</span>
    <div class="grid gap-2 sm:grid-cols-2">
      <component
        :is="field"
        label="EN"
        :model-value="modelValue.en"
        @update:model-value="(value) => setLocale('en', value)"
      />
      <component
        :is="field"
        label="FR"
        :model-value="modelValue.fr"
        @update:model-value="(value) => setLocale('fr', value)"
      />
    </div>
  </div>
</template>
