<script setup>
defineProps({
  modelValue: { type: [String, Number, null], default: '' },
  label: { type: String, default: '' },
  options: { type: Array, default: () => [] },
});
defineEmits(['update:modelValue']);
</script>

<template>
  <label class="block">
    <span v-if="label" class="mb-1 block text-xs text-[#565f89]">{{ label }}</span>
    <select
      :value="modelValue"
      class="w-full rounded-lg border border-white/10 bg-[#16161e] px-3 py-2 text-sm text-[#c0caf5] outline-none transition-colors focus:border-[#7aa2f7]/60"
      @change="$emit('update:modelValue', $event.target.value)"
    >
      <option v-for="option in options" :key="option.value" :value="option.value">
        {{ option.label }}
      </option>
    </select>
  </label>
</template>
