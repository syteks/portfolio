<script setup>
defineProps({
  modelValue: { type: String, default: '' },
  label: { type: String, default: '' },
  rows: { type: Number, default: 4 },
});
defineEmits(['update:modelValue']);
</script>

<template>
  <label class="block">
    <span v-if="label" class="mb-1 block text-xs text-[#565f89]">{{ label }}</span>
    <textarea
      :value="modelValue"
      :rows="rows"
      class="w-full resize-y rounded-lg border border-white/10 bg-[#16161e] px-3 py-2 text-sm leading-relaxed text-[#c0caf5] outline-none transition-colors focus:border-[#7aa2f7]/60"
      @input="$emit('update:modelValue', $event.target.value)"
    />
  </label>
</template>
