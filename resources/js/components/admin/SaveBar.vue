<script setup>
defineProps({
  saving: { type: Boolean, default: false },
  error: { type: String, default: '' },
});
defineEmits(['save', 'cancel']);
</script>

<template>
  <div class="mt-5 flex flex-col gap-3 border-t border-white/10 pt-4 sm:flex-row sm:items-center sm:justify-end">
    <p v-if="error" class="flex-1 text-xs text-[#f7768e]">{{ error }}</p>
    <div class="flex gap-2">
      <button
        type="button"
        class="rounded-lg border border-white/10 px-4 py-2 text-sm text-[#a9b1d6] transition-colors hover:border-white/25"
        @click="$emit('cancel')"
      >
        Cancel
      </button>
      <button
        type="button"
        :disabled="saving"
        class="rounded-lg border border-[#9ece6a]/50 bg-[#9ece6a]/10 px-4 py-2 text-sm text-[#9ece6a] transition-colors hover:bg-[#9ece6a]/20 disabled:opacity-50"
        @click="$emit('save')"
      >
        {{ saving ? 'Saving…' : 'Save' }}
      </button>
    </div>
  </div>
</template>
