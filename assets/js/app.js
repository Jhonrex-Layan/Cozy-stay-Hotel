// Confirm dialogs for dangerous actions
document.addEventListener('submit', e => {
  const m = e.target.dataset.confirm;
  if (m && !confirm(m)) e.preventDefault();
});
// Live-recalculate check-in totals
const ci = document.getElementById('ci-calc');
if (ci) {
  const upd = () => {
    const rate = parseFloat(document.getElementById('rate').value) || 0;
    const a = new Date(document.getElementById('check_in').value), b = new Date(document.getElementById('checkout').value);
    const n = Math.max(1, Math.round((new Date(b.toDateString()) - new Date(a.toDateString())) / 864e5) || 1);
    ci.textContent = n + ' night(s) × ₱' + rate.toLocaleString() + ' = ₱' + (n * rate).toLocaleString(undefined, {minimumFractionDigits: 2});
  };
  ['rate', 'check_in', 'checkout'].forEach(id => document.getElementById(id).addEventListener('input', upd));
  upd();
}
// Tabs (used on the stay/billing page)
const tabBtns = document.querySelectorAll('[data-tab]');
if (tabBtns.length) {
  const show = t => {
    tabBtns.forEach(b => b.classList.toggle('on', b.dataset.tab === t));
    document.querySelectorAll('[data-pane]').forEach(p => p.classList.toggle('on', p.dataset.pane === t));
  };
  tabBtns.forEach(b => b.addEventListener('click', () => show(b.dataset.tab)));
  const want = new URLSearchParams(location.search).get('tab');
  show([...tabBtns].some(b => b.dataset.tab === want) ? want : tabBtns[0].dataset.tab);
}
