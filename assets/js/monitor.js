const POLL = (window.POLL_SECONDS || 5) * 1000;
const csrf = document.querySelector('meta[name=csrf]').content;
const canDesk = window.CAN_DESK, canClean = window.CAN_CLEAN;
let filter = 'all', prev = {}, data = null;
const el = id => document.getElementById(id);
const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const LABEL = {available:'Available', occupied:'Occupied', cleaning:'Cleaning', maintenance:'Maintenance', reserved:'Reserved'};

function render() {
  if (!data) return;
  const s = data.stats;
  el('stats').innerHTML = [
    ['Occupancy', s.occupancy + '%', ''], ['Available', s.available, 'c-ok'], ['Occupied', s.occupied, 'c-busy'],
    ['Cleaning', s.cleaning, 'c-warn'], ['Maintenance', s.maintenance, 'c-grey'], ['Overdue checkout', s.overdue, 'c-busy'],
    ["Today's payments", '₱' + data.today_revenue.toLocaleString(undefined, {minimumFractionDigits: 2}), '']
  ].map(([l, v, c]) => `<div class="stat ${c}"><b>${v}</b><span>${l}</span></div>`).join('');

  const list = data.rooms.filter(r => filter === 'all' || (filter === 'overdue' ? r.overdue : r.status === filter));
  const floors = {};
  list.forEach(r => (floors[r.floor] ||= []).push(r));
  el('board').innerHTML = Object.keys(floors).map(f => `<div class="floor-row"><div class="floor-label">FLOOR ${esc(f)}</div><div class="rooms">${floors[f].map(card).join('')}</div></div>`).join('') || '<p class="muted">No rooms match this filter.</p>';

  el('feed').innerHTML = data.feed.map(f => `<div><b>${esc(f.time)}</b> · ${esc(f.details)} <span class="muted">${esc(f.full_name || '')}</span></div>`).join('');
  el('clock').textContent = data.server_time;
  data.rooms.forEach(r => prev[r.id] = r.status + '|' + r.stay_id);
}
function card(r) {
  const changed = prev[r.id] !== undefined && prev[r.id] !== r.status + '|' + r.stay_id;
  let body = `<span class="muted ell">${esc(r.type_name)}</span>`;
  let acts = '';
  if (r.status === 'occupied' && r.stay_id) {
    body += `<span class="ell"><b>${esc(r.guest)}</b></span><span class="ell">${r.overdue ? '<b class="err">Overdue</b>' : 'Out'} ${esc(r.due_fmt)}</span>`;
    if (canDesk) acts = `<a class="btn sm" href="stay.php?id=${r.stay_id}">Bill / Check-out</a>`;
  } else if (r.status === 'available') {
    body += `<span>₱${Number(r.base_rate).toLocaleString()} / night</span>`;
    acts = (canDesk ? `<a class="btn sm gold" href="checkin.php?room=${r.id}">Check-in</a>` : '') + `<button class="btn sm ghost" data-set="maintenance" data-id="${r.id}">Maint.</button>`;
  } else if (r.status === 'cleaning') {
    acts = `<button class="btn sm gold" data-set="available" data-id="${r.id}">Mark clean ✓</button>`;
  } else if (r.status === 'maintenance' || r.status === 'reserved') {
    if (r.notes) body += `<span class="ell">${esc(r.notes)}</span>`;
    acts = `<button class="btn sm ghost" data-set="available" data-id="${r.id}">Set available</button>`;
  }
  return `<div class="room ${r.status} ${r.overdue ? 'overdue' : ''} ${changed ? 'flash' : ''}">
    <div class="top"><span class="num">${esc(r.room_number)}</span><span class="badge s-${r.status}">${LABEL[r.status]}</span></div>${body}<div class="acts">${acts}</div></div>`;
}
async function load() {
  try {
    const res = await fetch('api/monitor.php', {cache: 'no-store'});
    if (res.status === 401) return location.href = 'login.php';
    data = await res.json();
    el('dot').className = 'dot'; el('conn').textContent = 'Live';
    render();
  } catch (e) { el('dot').className = 'dot off'; el('conn').textContent = 'Reconnecting…'; }
}
document.addEventListener('click', async e => {
  const chip = e.target.closest('[data-filter]');
  if (chip) { filter = chip.dataset.filter; document.querySelectorAll('.chip').forEach(c => c.classList.toggle('on', c === chip)); render(); return; }
  const b = e.target.closest('[data-set]');
  if (!b) return;
  if (!canClean && b.dataset.set !== 'available') return;
  const fd = new FormData(); fd.append('room_id', b.dataset.id); fd.append('status', b.dataset.set);
  try {
    const res = await fetch('api/room_status.php', {method: 'POST', body: fd, headers: {'X-CSRF-Token': csrf}});
    if (res.status === 401) { location.href = 'login.php'; return; }
    const r = await res.json();
    if (!r.ok) alert(r.error || 'Failed');
  } catch (err) { alert('Could not update the room. Reload the page and try again.'); }
  load();
});
load(); setInterval(load, POLL);
document.addEventListener('visibilitychange', () => { if (!document.hidden) load(); });
