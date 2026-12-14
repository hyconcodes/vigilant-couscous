const KEY = 'praxcamp-theme', VALID = ['light', 'dark', 'system'];
const media = window.matchMedia('(prefers-color-scheme: dark)');
const read = () => { try { const v = localStorage.getItem(KEY); return VALID.includes(v) ? v : 'system'; } catch { return 'system'; } };
const isDark = (m) => m === 'dark' || (m === 'system' && media.matches);
function apply(mode, animate = false) {
  const el = document.documentElement;
  if (animate) { el.classList.add('theme-transition'); setTimeout(() => el.classList.remove('theme-transition'), 250); }
  const dark = isDark(mode);
  el.classList.toggle('dark', dark);
  el.style.colorScheme = dark ? 'dark' : 'light';
  let meta = document.querySelector('meta[name="theme-color"]');
  if (!meta) { meta = document.createElement('meta'); meta.name = 'theme-color'; document.head.appendChild(meta); }
  meta.content = dark ? '#11100F' : '#FFFFFF';
}
document.addEventListener('alpine:init', () => {
  window.Alpine.store('theme', {
    mode: read(),
    get dark() { return isDark(this.mode); },
    set(mode) { if (!VALID.includes(mode)) return; this.mode = mode;
      try { localStorage.setItem(KEY, mode); } catch {} apply(mode, true); },
  });
});
media.addEventListener('change', () => { if (read() === 'system') apply('system'); });
document.addEventListener('livewire:navigated', () => apply(read()));
