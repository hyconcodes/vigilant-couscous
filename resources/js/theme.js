const KEY = 'praxcamp-theme', VALID = ['light', 'dark', 'system'];
const media = window.matchMedia('(prefers-color-scheme: dark)');
const read = () => { try { const v = localStorage.getItem(KEY); return VALID.includes(v) ? v : 'system'; } catch { return 'system'; } };
const isDark = (m) => m === 'dark' || (m === 'system' && media.matches);

let current = read();

function syncSwitchers() {
  document.querySelectorAll('[data-theme-set]').forEach((button) => {
    const active = button.dataset.themeSet === current;
    button.setAttribute('aria-pressed', active ? 'true' : 'false');
  });
}

function apply(mode = current, animate = false) {
  const el = document.documentElement;
  if (animate) { el.classList.add('theme-transition'); setTimeout(() => el.classList.remove('theme-transition'), 250); }
  const dark = isDark(mode);
  el.classList.toggle('dark', dark);
  el.style.colorScheme = dark ? 'dark' : 'light';
  let meta = document.querySelector('meta[name="theme-color"]');
  if (!meta) { meta = document.createElement('meta'); meta.name = 'theme-color'; document.head.appendChild(meta); }
  meta.content = dark ? '#11100F' : '#FFFFFF';
  syncSwitchers();
}

function set(mode, animate = true) {
  if (!VALID.includes(mode)) return;
  current = mode;
  try { localStorage.setItem(KEY, mode); } catch {}
  apply(mode, animate);
  if (window.Alpine && window.Alpine.store('theme')) {
    window.Alpine.store('theme').mode = mode;
  }
}

window.appTheme = {
  get mode() { return current; },
  get dark() { return isDark(current); },
  read,
  set,
  apply: (animate = false) => apply(current, animate),
  sync: syncSwitchers,
};

document.addEventListener('click', (event) => {
  const trigger = event.target.closest('[data-theme-set]');
  if (!trigger) return;
  event.preventDefault();
  set(trigger.dataset.themeSet);
});

document.addEventListener('alpine:init', () => {
  window.Alpine.store('theme', {
    mode: current,
    get dark() { return isDark(this.mode); },
    set(mode) { set(mode); this.mode = current; },
  });
  syncSwitchers();
});

media.addEventListener('change', () => { if (current === 'system') apply('system'); });
document.addEventListener('livewire:navigated', () => { current = read(); apply(current); });
document.addEventListener('DOMContentLoaded', () => { apply(current); });
