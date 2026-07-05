<script setup>
defineProps({
  modelValue: { type: Boolean, default: false },
  label: { type: String, default: '' },
});
defineEmits(['update:modelValue']);
</script>

<template>
  <label class="flex cursor-pointer items-center gap-3 py-1">
    <button
      type="button"
      role="switch"
      :aria-checked="modelValue"
      class="relative h-6 w-11 shrink-0 rounded-full border transition-colors"
      :class="modelValue ? 'border-[#9ece6a]/60 bg-[#9ece6a]/30' : 'border-white/10 bg-[#16161e]'"
      @click="$emit('update:modelValue', !modelValue)"
    >
      <span
        class="absolute top-0.5 h-4 w-4 rounded-full bg-[#c0caf5] transition-all"
        :class="modelValue ? 'left-6' : 'left-1'"
      />
    </button>
    <span v-if="label" class="text-xs text-[#565f89]">{{ label }}</span>
  </label>
</template>
