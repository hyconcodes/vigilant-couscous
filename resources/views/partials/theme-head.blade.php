<script>
(function () {
  var KEY = 'praxmind-theme', valid = ['light', 'dark', 'system'];
  var server = @json(auth()->user()?->profile?->theme);
  var mode = 'system';
  try {
    var stored = localStorage.getItem(KEY);
    if (server && valid.indexOf(server) > -1) { mode = server; localStorage.setItem(KEY, server); }
    else if (valid.indexOf(stored) > -1) { mode = stored; }
  } catch (e) {}
  var dark = mode === 'dark' || (mode === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
  var el = document.documentElement;
  el.classList.toggle('dark', dark);
  el.style.colorScheme = dark ? 'dark' : 'light';
  var m = document.querySelector('meta[name="theme-color"]');
  if (!m) { m = document.createElement('meta'); m.name = 'theme-color'; document.head.appendChild(m); }
  m.content = dark ? '#0E1020' : '#FFFFFF';
})();
</script>
