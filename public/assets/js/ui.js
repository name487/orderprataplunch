/* Shared helpers, login guard and staff layout. */
const $ = (s, el = document) => el.querySelector(s);
const $$ = (s, el = document) => [...el.querySelectorAll(s)];
const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[c]));
const money = n => n === null ? 'APC' : '₹' + Number(n).toLocaleString('en-IN', { maximumFractionDigits: 2 });
const time = t => new Date(t).toLocaleTimeString('en-IN', { hour: '2-digit', minute: '2-digit' });
const dateTime = t => new Date(t).toLocaleString('en-IN', { day: '2-digit', month: 'short', hour: '2-digit', minute: '2-digit' });
const ymd = t => new Date(t).toLocaleDateString('en-CA');
const badge = s => `<span class="badge status s-${s}">${s === 'sent' ? 'in progress' : s}</span>`;
const lineExtras = l => [l.size !== 'Regular' ? l.size : '', l.spice, ...l.custom, l.note].filter(Boolean).map(esc).join(' · ');

function toast(msg, type = 'dark') {
  let box = $('#toasts');
  if (!box) {
    box = document.createElement('div');
    box.id = 'toasts';
    box.className = 'toasts';
    box.setAttribute('aria-live', 'polite');
    document.body.appendChild(box);
  }
  const el = document.createElement('div');
  el.className = `toast toast-${type}`;
  el.textContent = msg;
  box.appendChild(el);
  setTimeout(() => el.remove(), 2800);
}

/* Run an action and show any rule violation as a message. */
async function attempt(fn, okMsg) {
  try { const r = await fn(); if (okMsg) toast(okMsg, 'success'); return r ?? true; }
  catch (e) { toast(e.message, 'danger'); return false; }
}

/* <button data-act="name" data-id="x"> calls actions.name(id, element) */
function actions(map) {
  document.addEventListener('click', e => {
    const el = e.target.closest('[data-act]');
    if (el && map[el.dataset.act]) { e.preventDefault(); map[el.dataset.act](el.dataset.id, el); }
  });
}

/* One reusable popup. Closes with its X, any [data-close] button, the backdrop or Escape. */
function modal(title, body, footer = '', size = '') {
  let m = $('#appModal');
  if (!m) {
    document.body.insertAdjacentHTML('beforeend', '<div class="modal" id="appModal" role="dialog" aria-modal="true" tabindex="-1"><div class="modal-dialog"><div class="modal-content"></div></div></div>');
    m = $('#appModal');
    m.addEventListener('click', e => { if (e.target === m || e.target.closest('[data-close]')) closeModal(); });
    document.addEventListener('keydown', e => { if (e.key === 'Escape') closeModal(); });
  }
  $('.modal-dialog', m).className = `modal-dialog ${size}`;
  $('.modal-content', m).innerHTML = `<div class="modal-header"><h5 class="modal-title">${esc(title)}</h5><button type="button" class="btn-close" data-close aria-label="Close"></button></div><div class="modal-body">${body}</div>${footer ? `<div class="modal-footer">${footer}</div>` : ''}`;
  m.setAttribute('aria-label', title);
  if (!m.classList.contains('show')) { m.classList.add('show'); m.focus(); }
  document.body.classList.add('modal-open');
  return m;
}
function closeModal() {
  $('#appModal')?.classList.remove('show');
  document.body.classList.remove('modal-open');
}

function beep(kind) {
  try {
    const a = beep.ctx || (beep.ctx = new AudioContext());
    if (a.state === 'suspended') a.resume();
    // "ping" = two rising tones for a ready order; default = triple alert for new orders. Loud on purpose.
    const notes = kind === 'ping' ? [[988, 0], [1319, .22]] : [[880, 0], [880, .3], [880, .6]];
    notes.forEach(([f, at]) => {
      const o = a.createOscillator(), g = a.createGain(), t = a.currentTime + at;
      o.type = 'square'; o.frequency.value = f;
      o.connect(g); g.connect(a.destination);
      g.gain.setValueAtTime(.9, t); g.gain.exponentialRampToValueAtTime(.001, t + .25);
      o.start(t); o.stop(t + .26);
    });
  } catch (e) { /* sound not allowed until the page is clicked */ }
}

/* ---------- Staff pages. Laravel (Blade) draws the header and sidebar and checks the sign-in. ---------- */
function staffPage(page) {
  const user = Store.db().user;
  if (!user) { location.reload(); throw new Error('Not signed in'); }   // Laravel then redirects to the login page
  actions({ logout: async () => {
    await attempt(() => Store.call('logout'));
    sessionStorage.removeItem('plh_role');
    location.href = `/login-${user.role}`;
  } });
  return user;
}
