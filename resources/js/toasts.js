const VALID_TYPES = ['success', 'error', 'warning', 'info'];
const LABELS = { success: 'Success', error: 'Error', warning: 'Warning', info: 'Info' };
const ALIASES = { danger: 'error', warn: 'warning', notice: 'info' };

const pending = [];

const normalize = (input) => {
  const payload = typeof input === 'string' ? { message: input } : (input ?? {});
  const requested = String(payload.type ?? 'info').toLowerCase();
  const type = ALIASES[requested] ?? requested;
  const safeType = VALID_TYPES.includes(type) ? type : 'info';

  return {
    id: `toast-${Date.now()}-${Math.random().toString(36).slice(2, 8)}`,
    type: safeType,
    title: payload.title ?? LABELS[safeType] ?? 'Notice',
    message: String(payload.message ?? ''),
    duration: Number.isFinite(payload.duration) ? payload.duration : (safeType === 'error' ? 6000 : 4000),
    actionLabel: payload.actionLabel ?? null,
    actionUrl: payload.actionUrl ?? null,
  };
};

const createToastStore = () => ({
  current: null,
  queue: [],
  timer: null,

  push(input) {
    const toast = normalize(input);

    if (this.current) {
      if (this.queue.length >= 4) this.queue.shift();
      this.queue.push(toast);

      return toast.id;
    }

    this.show(toast);

    return toast.id;
  },

  show(toast) {
    this.current = toast;
    clearTimeout(this.timer);

    if (toast.duration > 0) {
      this.timer = setTimeout(() => this.dismiss(toast.id), toast.duration);
    }
  },

  dismiss(id) {
    if (!this.current || (id && this.current.id !== id)) return;

    clearTimeout(this.timer);
    this.current = null;

    const next = this.queue.shift();
    if (next) setTimeout(() => this.show(next), 150);
  },

  clear() {
    clearTimeout(this.timer);
    this.current = null;
    this.queue = [];
  },
});

const store = () => (window.Alpine ? window.Alpine.store('toasts') : null);

const deliver = (input) => {
  const toasts = store();

  if (toasts) {
    toasts.push(input);
  } else {
    pending.push(input);
  }
};

window.toast = (message, options = {}) => {
  const payload = { ...options, message };
  window.dispatchEvent(new CustomEvent('toast-shown', { detail: normalize(payload) }));

  return deliver(payload);
};

document.addEventListener('alpine:init', () => {
  window.Alpine.store('toasts', createToastStore());

  const toasts = window.Alpine.store('toasts');
  pending.splice(0).forEach((input) => toasts.push(input));
});
