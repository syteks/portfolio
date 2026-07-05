<script setup>
import { computed, onBeforeUnmount, onMounted } from 'vue';
import { useConfirm } from '@composables/admin/useConfirm';

/**
 * Single, app-wide confirmation modal driven by useConfirm(). Mounted once in
 * AdminApp so any editor can trigger it via `await confirm({ ... })`.
 */
const { state, accept, cancel } = useConfirm();

const confirmClass = computed(() =>
  state.tone === 'danger'
    ? 'border-[#f7768e]/50 bg-[#f7768e]/10 text-[#f7768e] hover:bg-[#f7768e]/20'
    : 'border-[#9ece6a]/50 bg-[#9ece6a]/10 text-[#9ece6a] hover:bg-[#9ece6a]/20',
);

const onKeydown = (event) => {
  if (!state.open) return;
  if (event.key === 'Escape') cancel();
  if (event.key === 'Enter') accept();
};

onMounted(() => window.addEventListener('keydown', onKeydown));
onBeforeUnmount(() => window.removeEventListener('keydown', onKeydown));
</script>

<template>
  <Teleport to="body">
    <Transition name="confirm">
      <div v-if="state.open" class="fixed inset-0 z-[100] flex items-center justify-center p-4 font-mono">
        <div class="absolute inset-0 bg-black/60 backdrop-blur-sm" @click="cancel" />
        <div class="relative w-full max-w-sm rounded-2xl border border-white/10 bg-[#1f2335] p-5 shadow-2xl">
          <h2 class="text-base font-semibold text-[#c0caf5]">{{ state.title }}</h2>
          <p v-if="state.message" class="mt-2 text-sm leading-relaxed text-[#a9b1d6]">{{ state.message }}</p>
          <div class="mt-6 flex justify-end gap-2">
            <button
              type="button"
              class="rounded-lg border border-white/10 px-4 py-2 text-sm text-[#a9b1d6] transition-colors hover:border-white/25"
              @click="cancel"
            >
              Cancel
            </button>
            <button
              type="button"
              class="rounded-lg border px-4 py-2 text-sm transition-colors"
              :class="confirmClass"
              @click="accept"
            >
              {{ state.confirmLabel }}
            </button>
          </div>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>

<style scoped>
.confirm-enter-active,
.confirm-leave-active {
  transition: opacity 0.15s ease;
}
.confirm-enter-from,
.confirm-leave-to {
  opacity: 0;
}
</style>
