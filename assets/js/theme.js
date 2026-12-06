// Eye-comfort controls: theme (light / comfort / dark), text size, collapsible menu. Saved per browser.
(function () {
  const d = document.documentElement;
  const save = (k, v) => { try { window.localStorage.setItem(k, v); } catch (e) {} };
  const setTheme = t => {
    d.dataset.theme = t; save('cs-theme', t);
    document.querySelectorAll('[data-theme-set]').forEach(b => b.classList.toggle('on', b.dataset.themeSet === t));
  };
  setTheme(d.dataset.theme || 'light');
  document.querySelectorAll('[data-theme-set]').forEach(b => b.addEventListener('click', () => setTheme(b.dataset.themeSet)));
  const size = document.getElementById('sizeBtn');
  if (size) size.addEventListener('click', () => {
    const order = ['m', 'l', 's'], n = order[(order.indexOf(d.dataset.size || 'm') + 1) % 3];
    d.dataset.size = n; save('cs-size', n);
  });
  const burger = document.getElementById('burger');
  if (burger) burger.addEventListener('click', () => { d.classList.toggle('collapsed'); save('cs-side', d.classList.contains('collapsed') ? '1' : '0'); });
})();
