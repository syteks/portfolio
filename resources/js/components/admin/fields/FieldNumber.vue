<script setup>
defineProps({
  modelValue: { type: [Number, null], default: null },
  label: { type: String, default: '' },
  min: { type: Number, default: null },
  max: { type: Number, default: null },
});
const emit = defineEmits(['update:modelValue']);

const onInput = (event) => {
  const raw = event.target.value;
  emit('update:modelValue', raw === '' ? null : Number(raw));
};
</script>

<template>
  <label class="block">
    <span v-if="label" class="mb-1 block text-xs text-[#565f89]">{{ label }}</span>
    <input
      type="number"
      :value="modelValue"
      :min="min ?? undefined"
      :max="max ?? undefined"
      class="w-full rounded-lg border border-white/10 bg-[#16161e] px-3 py-2 text-sm text-[#c0caf5] outline-none transition-colors focus:border-[#7aa2f7]/60"
      @input="onInput"
    />
  </label>
</template>
