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

function syncToggles() {
  const dark = isDark(current);

  document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
    button.setAttribute('aria-pressed', dark ? 'true' : 'false');
    button.setAttribute('aria-label', dark ? 'Switch to light theme' : 'Switch to dark theme');
    button.dataset.theme = dark ? 'dark' : 'light';
  });

  document.querySelectorAll('[data-theme-lamp]').forEach((lamp) => {
    lamp.dataset.lampOn = dark ? 'false' : 'true';

    lamp.querySelectorAll('[data-lamp-cord]').forEach((cord) => {
      const isLight = cord.dataset.lampCord === 'light';
      const pulled = isLight ? !dark : dark;
      cord.classList.toggle('is-pulled', pulled);
      cord.classList.toggle('is-pushed', !pulled);
    });

    lamp.querySelectorAll('[data-theme-lamp-pull]').forEach((button) => {
      const isLight = button.dataset.themeLampPull === 'light';
      const active = isLight ? !dark : dark;
      button.setAttribute('aria-pressed', active ? 'true' : 'false');
    });
  });

  document.querySelectorAll('[data-theme-celestial]').forEach((button) => {
    button.dataset.theme = dark ? 'dark' : 'light';
    button.setAttribute('aria-pressed', dark ? 'true' : 'false');
    button.setAttribute('aria-label', dark ? 'Switch to sunlight' : 'Switch to moonlight');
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
  syncToggles();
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
  sync: () => { syncSwitchers(); syncToggles(); },
};

document.addEventListener('click', (event) => {
  const lampPull = event.target.closest('[data-theme-lamp-pull]');
  if (lampPull) {
    event.preventDefault();
    event.stopPropagation();
    set(lampPull.dataset.themeLampPull);
    const lamp = lampPull.closest('[data-theme-lamp]');
    if (lamp) {
      lamp.classList.add('is-pulling');
      setTimeout(() => lamp.classList.remove('is-pulling'), 1200);
    }
    return;
  }

  const celestial = event.target.closest('[data-theme-celestial]');
  if (celestial) {
    event.preventDefault();
    set(isDark(current) ? 'light' : 'dark');
    celestial.classList.add('is-spinning');
    setTimeout(() => celestial.classList.remove('is-spinning'), 1000);
    return;
  }

  const toggle = event.target.closest('[data-theme-toggle]');
  if (toggle) {
    event.preventDefault();
    set(isDark(current) ? 'light' : 'dark');
    toggle.classList.add('is-celebrating');
    setTimeout(() => toggle.classList.remove('is-celebrating'), 1400);
    return;
  }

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
