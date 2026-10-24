/**
 * `v-reveal` directive: animates an element in as it scrolls into view
 * (opacity + rise + a slight scale, with a slow expo-out settle) and back out once
 * it has fully left the viewport, so the effect replays in both directions.
 *
 * Design notes:
 * - Only opacity/transform are used for the hidden state (GPU-composited, no
 *   blur filter, which is costly on many elements); clip-path was
 *   removed because it skews IntersectionObserver's ratio and breaks reveals.
 * - Elements that leave through the top hide upwards (`reveal-above`), so when
 *   scrolling back up they settle down into place instead of rising.
 * - Hysteresis: an element reveals once `threshold` of it is visible but only
 *   hides when it is completely out of view, so it never flickers at the edge.
 * - The stagger delay only applies on the way in; exits are immediate.
 * - prefers-reduced-motion: a plain opacity fade. No IO support: left visible.
 *
 * Usage: <div v-reveal> or <div v-reveal="{ delay: '120ms', threshold: 0.1 }">
 */
import { prefersReducedMotion } from '@/utils/media';

const DEFAULT_THRESHOLD = 0.08;

// One shared observer per threshold value instead of one per element.
const observers = new Map();

const handleEntry = (entry) => {
  const el = entry.target;
  const threshold = el._revealThreshold;

  if (entry.isIntersecting && entry.intersectionRatio >= threshold) {
    el.classList.remove('reveal-above');
    el.classList.add('reveal-visible');
  } else if (!entry.isIntersecting) {
    const leftThroughTop = entry.boundingClientRect.top < (entry.rootBounds?.top ?? 0);
    el.classList.toggle('reveal-above', leftThroughTop);
    el.classList.remove('reveal-visible');
  }
};

const getObserver = (threshold) => {
  if (!observers.has(threshold)) {
    observers.set(threshold, new IntersectionObserver(
      (entries) => entries.forEach(handleEntry),
      { threshold: [0, threshold], rootMargin: '0px 0px -8% 0px' },
    ));
  }

  return observers.get(threshold);
};

export const vReveal = {
  mounted(el, binding) {
    if (typeof IntersectionObserver === 'undefined') {
      return; // leave content visible as-is
    }

    const { delay, threshold } = binding.value ?? {};
    if (delay) el.style.setProperty('--reveal-delay', delay);
    // Reduced-motion users still get a plain opacity fade (no rise/scale, which
    // is what they're actually asking to avoid); everyone else gets the full
    // "compile" effect.
    el.classList.add(prefersReducedMotion() ? 'reveal-soft' : 'reveal');

    el._revealThreshold = threshold ?? DEFAULT_THRESHOLD;
    getObserver(el._revealThreshold).observe(el);
  },

  unmounted(el) {
    if (el._revealThreshold !== undefined) {
      observers.get(el._revealThreshold)?.unobserve(el);
    }
  },
};
