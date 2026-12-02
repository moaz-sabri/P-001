import 'bootstrap/js/dist/collapse';

const root = document.documentElement;
const KEY = 'site-theme';

let saved = null;
try { saved = localStorage.getItem(KEY); } catch (e) { /* storage blocked */ }
if (saved) {
  root.setAttribute('data-bs-theme', saved);
} else if (root.dataset.themeMode === 'auto') {
  root.setAttribute('data-bs-theme', matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
}

document.querySelector('[data-theme-toggle]')?.addEventListener('click', () => {
  const next = root.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
  root.setAttribute('data-bs-theme', next);
  try { localStorage.setItem(KEY, next); } catch (e) { /* ignore */ }
});

document.querySelectorAll('form[data-confirm]').forEach((f) =>
  f.addEventListener('submit', (e) => { if (!confirm(f.dataset.confirm)) e.preventDefault(); }));
