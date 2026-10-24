import { onMounted, onBeforeUnmount } from 'vue';
import Lenis from 'lenis';
import 'lenis/dist/lenis.css';
import { prefersReducedMotion, isTouchDevice } from '@/utils/media';

/**
 * Momentum ("inertia") scrolling for the editor's content area via Lenis: wheel
 * and trackpad input glides and eases out instead of jumping in steps.
 *
 * - Skipped on touch / no-hover devices (they already have native momentum) and
 *   for prefers-reduced-motion users, who get plain native scrolling.
 * - Lenis drives the container's real `scrollTop`, so native `scroll` events,
 *   IntersectionObserver reveals and scroll-driven CSS keep working unchanged.
 * - CSS `scroll-behavior: smooth` fights Lenis, so it is disabled while active.
 * - In-page `#anchor` links are routed through Lenis (`anchors`).
 *
 * Module-level singleton so `smoothScrollTo` can be used from anywhere.
 */
let lenis = null;

/**
 * Scrolls to `element` through Lenis when it is active.
 * @param {HTMLElement} element
 * @return {boolean} false when Lenis is not active (caller should fall back).
 */
export const smoothScrollTo = (element) => {
  if (!lenis || !element) return false;
  lenis.scrollTo(element);
  return true;
};

/**
 * @param {import('vue').Ref<HTMLElement|null>} wrapper the scrolling element
 * @param {import('vue').Ref<HTMLElement|null>} content its single content child
 */
export function useSmoothScroll(wrapper, content) {
  onMounted(() => {
    if (prefersReducedMotion() || isTouchDevice() || !wrapper.value || !content.value) return;

    wrapper.value.style.scrollBehavior = 'auto';
    lenis = new Lenis({
      wrapper: wrapper.value,
      content: content.value,
      lerp: 0.1,
      anchors: true,
      autoRaf: true,
    });
  });

  onBeforeUnmount(() => {
    lenis?.destroy();
    lenis = null;
    if (wrapper.value) wrapper.value.style.scrollBehavior = '';
  });
}
