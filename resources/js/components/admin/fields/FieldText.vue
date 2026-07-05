<script setup>
defineProps({
  modelValue: { type: [String, Number], default: '' },
  label: { type: String, default: '' },
  type: { type: String, default: 'text' },
  placeholder: { type: String, default: '' },
});
defineEmits(['update:modelValue']);
</script>

<template>
  <label class="block">
    <span v-if="label" class="mb-1 block text-xs text-[#565f89]">{{ label }}</span>
    <input
      :type="type"
      :value="modelValue"
      :placeholder="placeholder"
      class="w-full rounded-lg border border-white/10 bg-[#16161e] px-3 py-2 text-sm text-[#c0caf5] outline-none transition-colors focus:border-[#7aa2f7]/60"
      @input="$emit('update:modelValue', $event.target.value)"
    />
  </label>
</template>
