<script setup>
import { ref } from 'vue';

/**
 * Edits an ordered list of short strings (tags, tech items, responsibilities)
 * as removable chips with an add-on-enter input.
 */
const props = defineProps({
  modelValue: { type: Array, default: () => [] },
  label: { type: String, default: '' },
  placeholder: { type: String, default: 'Add and press Enter' },
});
const emit = defineEmits(['update:modelValue']);

const draft = ref('');

const add = () => {
  const value = draft.value.trim();
  if (!value) return;
  emit('update:modelValue', [...props.modelValue, value]);
  draft.value = '';
};

const removeAt = (index) => {
  emit('update:modelValue', props.modelValue.filter((_, i) => i !== index));
};
</script>

<template>
  <div>
    <span v-if="label" class="mb-1 block text-xs text-[#565f89]">{{ label }}</span>
    <ul v-if="modelValue.length" class="mb-2 flex flex-wrap gap-1.5">
      <li
        v-for="(tag, index) in modelValue"
        :key="`${tag}-${index}`"
        class="inline-flex items-center gap-1.5 rounded-md border border-white/10 bg-[#1f2335] px-2 py-1 text-xs text-[#a9b1d6]"
      >
        {{ tag }}
        <button type="button" class="text-[#f7768e] hover:text-[#ff9aa8]" @click="removeAt(index)">×</button>
      </li>
    </ul>
    <input
      v-model="draft"
      :placeholder="placeholder"
      class="w-full rounded-lg border border-white/10 bg-[#16161e] px-3 py-2 text-sm text-[#c0caf5] outline-none focus:border-[#7aa2f7]/60"
      @keydown.enter.prevent="add"
    />
  </div>
</template>
