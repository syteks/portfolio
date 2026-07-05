<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { prefersReducedMotion } from '@/utils/media';

/**
 * Hero avatar that cross-fades through a set of photos on a timer. A progress
 * ring hugging the picture fills over each interval so the countdown to the next
 * photo is visible. Falls back to a single static image when there's one photo
 * or the visitor prefers reduced motion.
 */
const props = defineProps({
  images: { type: Array, default: () => [] },
  interval: { type: Number, default: 5 }, // seconds per photo
  alt: { type: String, default: '' },
});

const index = ref(0);
const progress = ref(0); // 0..1 within the current interval

const rotates = computed(() => props.images.length > 1);
const current = computed(() => props.images[index.value] ?? props.images[0]);

let frame = null;
let startedAt = null;

const tick = (now) => {
  if (startedAt === null) startedAt = now;
  const durationMs = Math.max(1, props.interval) * 1000;
  progress.value = Math.min(1, (now - startedAt) / durationMs);

  if (progress.value >= 1) {
    index.value = (index.value + 1) % props.images.length;
    startedAt = now;
    progress.value = 0;
  }
  frame = requestAnimationFrame(tick);
};

onMounted(() => {
  if (rotates.value && !prefersReducedMotion()) {
    frame = requestAnimationFrame(tick);
  }
});
onBeforeUnmount(() => {
  if (frame) cancelAnimationFrame(frame);
});
</script>

<template>
  <div class="relative aspect-[9/16] w-40 sm:w-44">
    <transition name="avatar-fade" mode="out-in">
      <img
        :key="current"
        :src="current"
        :alt="alt"
        class="absolute inset-0 h-full w-full rounded-xl object-cover"
      />
    </transition>

    <svg
      v-if="rotates"
      class="pointer-events-none absolute -inset-1 h-[calc(100%+0.5rem)] w-[calc(100%+0.5rem)]"
      viewBox="0 0 100 100"
      preserveAspectRatio="none"
      fill="none"
    >
      <rect
        x="1.5" y="1.5" width="97" height="97" rx="7"
        stroke="#565f89" stroke-width="1.5" opacity="0.25"
        vector-effect="non-scaling-stroke"
      />
      <rect
        x="1.5" y="1.5" width="97" height="97" rx="7"
        stroke="#9ece6a" stroke-width="2"
        stroke-linecap="round"
        vector-effect="non-scaling-stroke"
        pathLength="1"
        stroke-dasharray="1"
        :stroke-dashoffset="1 - progress"
      />
    </svg>
  </div>
</template>

<style scoped>
.avatar-fade-enter-active,
.avatar-fade-leave-active {
  transition: opacity 0.6s ease;
}
.avatar-fade-enter-from,
.avatar-fade-leave-to {
  opacity: 0;
}
</style>
