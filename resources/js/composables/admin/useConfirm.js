import { reactive } from 'vue';

/**
 * Promise-based confirmation, a themed replacement for window.confirm(). A single
 * <ConfirmDialog> (mounted in AdminApp) renders this shared state; callers simply
 * `await confirm({ ... })` and get true/false.
 */
const state = reactive({
  open: false,
  title: 'Are you sure?',
  message: '',
  confirmLabel: 'Confirm',
  tone: 'danger',
  resolve: null,
});

export function useConfirm() {
  const confirm = (options = {}) =>
    new Promise((resolve) => {
      state.title = options.title ?? 'Are you sure?';
      state.message = options.message ?? '';
      state.confirmLabel = options.confirmLabel ?? 'Confirm';
      state.tone = options.tone ?? 'danger';
      state.resolve = resolve;
      state.open = true;
    });

  const respond = (value) => {
    if (!state.open) return;
    state.open = false;
    const { resolve } = state;
    state.resolve = null;
    resolve?.(value);
  };

  return {
    state,
    confirm,
    accept: () => respond(true),
    cancel: () => respond(false),
  };
}
