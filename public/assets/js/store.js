/* Data layer. The server (POST /api) owns the data and enforces every rule;
   this keeps a copy for drawing the screens and refreshes it every few seconds. */
const Store = (() => {
  const POLL_MS = 3000;
  const PAGE = (location.pathname.split('/').pop() || 'index').replace(/\.php$/, '') || 'index';
  if (document.body.dataset.userRole) sessionStorage.setItem('plh_role', document.body.dataset.userRole);
  let data = null, menu = null, rev = 0, menuRev = 0, who = '', snapshot = '';
  const listeners = [];

  const uid = p => p + Date.now().toString(36) + Math.random().toString(36).slice(2, 8);

  async function request(action, body = {}) {
    const ref = JSON.parse(localStorage.getItem('plh_ref') || 'null');
    let res, json;
    try {
      res = await fetch('/api?a=' + encodeURIComponent(action), {
        method: 'POST', credentials: 'same-origin', cache: 'no-store',
        headers: {
          'Content-Type': 'application/json', 'X-PLH': '1', 'X-Page': PAGE,
          'X-Role': sessionStorage.getItem('plh_role') || '',
          'X-Table-Ref': ref ? `${ref.id}:${ref.key}` : ''
        },
        body: JSON.stringify(body)
      });
      json = await res.json();
    } catch (e) { throw new Error('Cannot reach the restaurant server. Check the Wi-Fi and try again.'); }
    if (!res.ok || json.error) throw Object.assign(new Error(json.error || 'Server error'), { status: res.status });
    return json;
  }

  /* Copy a reply into the local data and tell the screen if anything changed. */
  function absorb(json) {
    if (!json.state || json.rev < rev) return;
    if (json.menu) { menu = json.menu; menuRev = json.menuRev; }
    rev = json.rev; who = json.who;
    const next = JSON.stringify([json.state, menuRev]);
    data = { ...json.state, ...menu };
    if (next !== snapshot) { const first = !snapshot; snapshot = next; if (!first) listeners.forEach(fn => fn()); }
  }

  async function refresh(force) {
    absorb(await request('state', force ? { menuRev } : { rev, menuRev, who }));
  }

  /* Run a change on the server, e.g. call('accept', { id }). */
  async function call(action, body) {
    let json;
    try { json = await request(action, body); }
    catch (e) {
      if (e.status === 401 && action !== 'login') setTimeout(() => location.reload(), 1200);
      refresh(true).catch(() => {});
      throw e;
    }
    absorb(json);
    return json.result;
  }

  /* Load the data, then run the page script. */
  async function start(page) {
    try { await refresh(true); }
    catch (e) {
      document.querySelector('#page, #list')?.insertAdjacentHTML('afterbegin', '<div class="alert alert-danger">Cannot reach the restaurant server. <a href="">Try again</a></div>');
      return console.error(e);
    }
    await page();
    let busy = false, offline = false;
    const poll = async () => {
      if (busy || document.hidden) return;
      busy = true;
      try { await refresh(); offline = false; }
      catch (e) { if (!offline) toast(e.message, 'danger'); offline = true; }
      busy = false;
    };
    setInterval(poll, POLL_MS);
    document.addEventListener('visibilitychange', poll);
  }

  const db = () => data;
  const onChange = fn => listeners.push(fn);

  function validSession(ref) {
    if (!ref || !data) return null;
    const session = data.sessions.find(x => x.id === ref.id && !x.closedAt);
    const table = session && data.tables.find(t => t.id === session.tableId);
    return table ? { session, table } : null;
  }

  const liveLines = o => o.items.filter(l => !l.removed);

  function status(o) {
    if (o.state !== 'accepted') return o.state;      // pending | rejected | cancelled
    const lines = liveLines(o);
    if (lines.length && lines.every(l => l.kot === 'served')) return 'served';
    if (lines.length && lines.every(l => l.kot === 'ready' || l.kot === 'served')) return 'ready';
    if (lines.some(l => l.kot)) return 'sent';
    return 'accepted';
  }

  /* Shown on screen only; the server works out the bill again before taking money. */
  function bill(sessionId, d = data) {
    const orders = d.orders.filter(o => o.sessionId === sessionId && o.state === 'accepted');
    const lines = orders.flatMap(liveLines);
    const sum = list => list.reduce((t, l) => t + (l.price || 0) * l.qty, 0);
    const food = sum(lines.filter(l => !l.alcohol)), liquor = sum(lines.filter(l => l.alcohol));
    const s = d.settings;
    const subtotal = food + liquor;
    const service = round(subtotal * s.serviceCharge / 100);
    const foodTax = round(food * s.foodTax / 100), liquorTax = round(liquor * s.liquorTax / 100);
    const total = Math.round(subtotal + service + foodTax + liquorTax);
    const session = d.sessions.find(x => x.id === sessionId);
    const pays = session ? session.payments : [];
    const received = pays.filter(p => p.amount > 0).reduce((t, p) => t + p.amount, 0);
    const refunded = -pays.filter(p => p.amount < 0).reduce((t, p) => t + p.amount, 0);
    const paid = received - refunded;
    const payStatus = refunded > 0 && paid <= 0 ? 'Refunded' : paid <= 0 ? 'Pending' : paid >= total ? 'Paid' : 'Partially Paid';
    return { orders, lines, subtotal, service, foodTax, liquorTax, total, paid, due: Math.max(0, round(total - paid)), payStatus };
  }
  const round = n => Math.round(n * 100) / 100;

  return { db, call, start, refresh, onChange, uid, validSession, liveLines, status, bill, round };
})();
