/* Waiter dashboard: every order is approved here before kitchen or bar sees it. */
Store.start(async () => {
  const user = staffPage('waiter', 'Waiter Dashboard');
  let filter = 'active', seen = null, seenReady = null;

  const find = id => Store.db().orders.find(o => o.id === id);
  const run = (action, data, msg) => attempt(() => Store.call(action, data), msg);
  // Waiters need the manager PIN for some changes; the server checks it. null = cancelled.
  const askPin = what => user.role !== 'waiter' ? '' : prompt(`Manager PIN required to ${what}:`);

  function card(o, d) {
    const st = Store.status(o);
    const closed = ['rejected','cancelled'].includes(o.state);
    const unsent = Store.liveLines(o).filter(l => !l.kot);
    const total = Store.liveLines(o).reduce((t, l) => t + (l.price || 0) * l.qty, 0);
    const lines = Store.liveLines(o).map(l => `<div class="border-bottom py-2">
        <div class="d-flex justify-content-between gap-2">
          <div><span class="badge ${l.section === 'bar' ? 'bg-teal' : 'text-bg-light border'}">${l.section === 'bar' ? 'Bar' : 'Food'}</span>
            <strong>${esc(l.name)}</strong> ${l.brand ? `<small>(${esc(l.brand)})</small>` : ''}
            <div class="small text-muted">${lineExtras(l)}</div></div>
          <div class="text-end">${l.price === null ? `<button class="btn btn-sm btn-gold" data-act="price" data-id="${o.id}" data-line="${l.lid}">Set price</button>` : money(l.price * l.qty)}</div>
        </div>
        ${closed ? `<small>Qty ${l.qty}</small>` : `<div class="d-flex align-items-center gap-2 mt-1">
          <span class="qty"><button data-act="qty" data-id="${o.id}" data-line="${l.lid}" data-step="-1">−</button>${l.qty}<button data-act="qty" data-id="${o.id}" data-line="${l.lid}" data-step="1" ${l.kot ? 'disabled title="Already sent: add a new item instead"' : ''}>+</button></span>
          ${l.kot ? badge(l.kot) : `<button class="btn btn-sm btn-link" data-act="customise" data-id="${o.id}" data-line="${l.lid}">Modify</button>`}
          <button class="btn btn-sm btn-link text-red ms-auto" data-act="remove" data-id="${o.id}" data-line="${l.lid}">Remove</button></div>`}
      </div>`).join('');
    const needsAge = !o.ageVerified && unsent.some(l => l.alcohol);
    const btn = (act, label, cls, extra = '') => `<button class="btn btn-sm ${cls}" data-act="${act}" data-id="${o.id}" ${extra}>${label}</button>`;
    let buttons = '';
    if (o.state === 'pending') buttons = btn('accept', 'Accept', 'btn-teal') + btn('sendAll', 'Confirm &amp; Send All', 'btn-red') + btn('reject', 'Reject', 'btn-outline-danger');
    else if (!closed) {
      if (unsent.some(l => l.section === 'food')) buttons += btn('sendFood', 'Send to Kitchen', 'btn-red');
      if (unsent.some(l => l.section === 'bar')) buttons += btn('sendBar', 'Send to Bar', 'btn-teal');
      if (st !== 'served' && Store.liveLines(o).some(l => l.kot === 'ready')) buttons += btn('served', 'Mark Ready as Served', 'btn-success');
    }
    return `<div class="col-md-6 col-xxl-4"><div class="card order h-100 ${st === 'pending' ? 'is-pending' : ''}"><div class="card-body">
      <div class="d-flex justify-content-between align-items-start"><div><h3 class="h4 mb-0">Table ${esc(o.tableNo)}</h3><small>${o.no} · ${time(o.createdAt)}</small></div>${badge(st)}</div>
      ${lines || '<p class="small">No items.</p>'}
      <div class="d-flex justify-content-between fw-bold my-2"><span>Total (before tax)</span><span>${money(total)}</span></div>
      ${o.waiterNote ? `<div class="alert alert-warning py-1 small">Waiter note: ${esc(o.waiterNote)}</div>` : ''}
      ${o.reason ? `<div class="alert alert-danger py-1 small">${esc(o.reason)}</div>` : ''}
      ${needsAge && !closed ? `<div class="form-check mb-2"><input type="checkbox" class="form-check-input" id="age-${o.id}"><label class="form-check-label small" for="age-${o.id}">Age verified with ID</label></div>` : ''}
      <div class="d-flex flex-wrap gap-2">${buttons}
        ${closed ? '' : btn('addItem', '+ Item', 'btn-outline-teal') + btn('note', 'Note', 'btn-outline-teal')}
        ${btn('history', 'History', 'btn-light')}</div>
    </div></div></div>`;
  }

  function draw() {
    const d = Store.db();
    const ticked = $$('#orders input[type=checkbox]:checked').map(c => c.id);
    const pending = d.orders.filter(o => o.state === 'pending').length;
    const open = d.requests.filter(r => !r.doneAt);
    if (seen !== null && pending + open.length > seen) { beep(); toast('New order or table request', 'warning'); }
    seen = pending + open.length;
    const readyN = d.orders.filter(o => o.state === 'accepted' && Store.liveLines(o).some(l => l.kot === 'ready')).length;
    if (seenReady !== null && readyN > seenReady) { beep('ping'); toast('Order ready in kitchen', 'success'); }
    seenReady = readyN;
    document.title = (seen ? `(${seen}) ` : '') + 'Waiter · Pratap';

    $('#requests').innerHTML = open.map(r => `<div class="col-sm-6 col-lg-3"><div class="card alert-card p-3">
        <strong>Table ${esc(r.tableNo)}</strong><div>${esc(r.type)}${r.type === 'Request Bill' && r.method ? ' · ' + esc(r.method) : ''}</div><small class="text-muted">${time(r.at)}</small>
        <button class="btn btn-sm btn-teal mt-2" data-act="done" data-id="${r.id}">Completed</button></div></div>`).join('');

    const sessions = d.sessions.filter(s => !s.closedAt);
    $('#sessions').innerHTML = sessions.map(s => {
      const t = d.tables.find(x => x.id === s.tableId), b = Store.bill(s.id, d);
      return `<button class="btn btn-sm ${s.billRequested ? 'btn-gold' : 'btn-outline-teal'}" data-act="bill" data-id="${s.id}">Table ${esc(t?.number)} · ${money(b.total)} · ${b.payStatus}</button>`;
    }).join('') || '<span class="small text-muted">No open tables.</span>';

    const test = { active: o => !['served','rejected','cancelled'].includes(Store.status(o)), pending: o => o.state === 'pending', served: o => Store.status(o) === 'served', all: () => true };
    const list = d.orders.filter(test[filter]).reverse().slice(0, 60);
    $('#orders').innerHTML = list.map(o => card(o, d)).join('') || '<p class="text-muted">No orders here.</p>';
    ticked.forEach(id => { const c = document.getElementById(id); if (c) c.checked = true; });
    $$('[data-act="filter"]').forEach(b => b.classList.toggle('active', b.dataset.id === filter));
  }

  function billModal(sid) {
    const d = Store.db(), s = d.sessions.find(x => x.id === sid), b = Store.bill(sid, d);
    const t = d.tables.find(x => x.id === s.tableId);
    const row = (a, v) => `<div class="d-flex justify-content-between"><span>${a}</span><span>${money(v)}</span></div>`;
    const methods = Object.keys(d.settings.payments).filter(m => d.settings.payments[m]);
    modal(`Bill · Table ${t?.number}`, `${b.lines.map(l => row(`${l.qty} × ${esc(l.name)}`, l.price * l.qty)).join('')}<hr>
      ${row('Subtotal', b.subtotal)}${row('Service charge', b.service)}${row('Food tax', b.foodTax)}${row('Liquor tax', b.liquorTax)}
      <div class="fw-bold fs-5">${row('Total', b.total)}</div>${row('Paid', b.paid)}${row('Due', b.due)}
      <p class="small">Status: <strong>${b.payStatus}</strong>${s.payMethod ? ' · Guest prefers ' + esc(s.payMethod) : ''}</p>
      <div class="input-group"><select class="form-select" id="pMethod">${methods.map(m => `<option ${m === s.payMethod ? 'selected' : ''}>${esc(m)}</option>`).join('')}</select>
      <input type="number" class="form-control" id="pAmount" value="${b.due}" min="0" step="0.01"></div>`,
      `<button class="btn btn-light" onclick="window.print()">Print</button>
       <button class="btn btn-outline-danger" data-act="refund" data-id="${sid}">Refund</button>
       <button class="btn btn-teal" data-act="pay" data-id="${sid}">Record Payment</button>
       <button class="btn btn-red" data-act="close" data-id="${sid}">Close Table</button>`);
  }

  async function payment(sid, refund, pin) {
    const amount = Number($('#pAmount').value), method = $('#pMethod').value;
    if (await run('pay', { id: sid, amount, method, refund, pin }, refund ? 'Refund recorded' : 'Payment recorded')) billModal(sid);
  }

  actions({
    filter: f => { filter = f; draw(); },
    done: id => run('done', { id }),
    accept: id => run('accept', { id }, 'Accepted. Send it when ready.'),
    sendAll: id => run('send', { id, ageVerified: !!$('#age-' + id)?.checked }, 'Sent'),
    sendFood: id => run('send', { id, section: 'food' }, 'Sent to kitchen'),
    sendBar: id => run('send', { id, section: 'bar', ageVerified: !!$('#age-' + id)?.checked }, 'Sent to bar'),
    served: id => run('served', { id }),
    reject: id => {
      const reason = prompt('Reason for rejecting this order:')?.trim();
      if (reason) run('reject', { id, reason });
    },
    qty: (id, el) => {
      const step = +el.dataset.step, line = find(id).items.find(l => l.lid === el.dataset.line);
      if (line.qty + step < 1) return;
      const pin = line.kot ? askPin('reduce a sent item') : '';
      if (pin !== null) run('qty', { id, line: line.lid, step, pin });
    },
    remove: (id, el) => {
      const pin = askPin('remove an item');
      if (pin !== null) run('remove', { id, line: el.dataset.line, pin });
    },
    price: (id, el) => {
      const price = Number(prompt('Price per portion (₹):'));
      if (price > 0) run('price', { id, line: el.dataset.line, price });
    },
    customise: (id, el) => {
      const l = find(id).items.find(x => x.lid === el.dataset.line);
      const item = Store.db().items.find(i => i.id === l.itemId) || { spiceOptions: [], custom: [] };
      modal('Modify ' + l.name, `
        ${item.spiceOptions.length ? `<label>Spice level</label><select class="form-select mb-2" id="mSpice"><option value="">—</option>${item.spiceOptions.map(s => `<option ${s === l.spice ? 'selected' : ''}>${esc(s)}</option>`).join('')}</select>` : ''}
        ${item.custom.map((c, n) => `<div class="form-check"><input class="form-check-input mCustom" type="checkbox" id="m${n}" value="${esc(c)}" ${l.custom.includes(c) ? 'checked' : ''}><label class="form-check-label" for="m${n}">${esc(c)}</label></div>`).join('')}
        <textarea class="form-control mt-2" id="mNote" placeholder="Instructions">${esc(l.note)}</textarea>`,
        `<button class="btn btn-red" data-act="saveCustom" data-id="${id}" data-line="${l.lid}">Save</button>`);
    },
    saveCustom: async (id, el) => {
      const ok = await run('customise', { id, line: el.dataset.line, spice: $('#mSpice')?.value || '', custom: $$('.mCustom:checked').map(c => c.value), note: $('#mNote').value }, 'Saved');
      if (ok) closeModal();
    },
    addItem: id => {
      const items = Store.db().items.filter(i => i.available);
      const opts = items.flatMap(i => i.sizes.map(s => `<option value="${i.id}|${esc(s.label)}">${esc(i.name)} — ${esc(s.label)} — ${money(s.price)}</option>`)).join('');
      const m = modal('Add item', `<input class="form-control mb-2" id="aSearch" placeholder="Search dish or drink"><select class="form-select" id="aItem" size="8">${opts}</select>
        <input type="number" class="form-control mt-2" id="aQty" value="1" min="1" max="50"><input class="form-control mt-2" id="aNote" placeholder="Instructions">`,
        `<button class="btn btn-red" data-act="saveItem" data-id="${id}">Add</button>`);
      const all = $$('#aItem option', m);
      $('#aSearch', m).oninput = e => { const q = e.target.value.toLowerCase(); $('#aItem').replaceChildren(...all.filter(o => o.textContent.toLowerCase().includes(q))); };
    },
    saveItem: async id => {
      if (!$('#aItem').value) return toast('Choose an item', 'warning');
      const [itemId, size] = $('#aItem').value.split('|');
      if (await run('addItem', { id, itemId, size, qty: $('#aQty').value, note: $('#aNote').value }, 'Item added')) closeModal();
    },
    note: id => {
      const text = prompt('Waiter note:', find(id).waiterNote);
      if (text !== null) run('note', { id, note: text });
    },
    history: id => modal('History · ' + find(id).no, find(id).history.map(h => `<div class="border-bottom py-1 small"><strong>${dateTime(h.at)}</strong> · ${esc(h.by)}<br>${esc(h.text)}</div>`).join('')),
    bill: billModal,
    pay: sid => payment(sid, false),
    refund: sid => { const pin = askPin('issue a refund'); if (pin !== null) payment(sid, true, pin); },
    close: async sid => { if (await run('closeTable', { id: sid }, 'Table closed')) closeModal(); }
  });

  Store.onChange(draw);
  setInterval(() => { if (!document.hidden && !$('.modal.show')) draw(); }, 15000);
  draw();
});
