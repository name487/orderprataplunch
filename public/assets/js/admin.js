/* Dashboard, categories, tables, orders, staff, reports and settings pages.
   <body data-page="..."> selects which one runs. */
Store.start(async () => {
  const page = document.body.dataset.page;
  const titles = { admin: 'Dashboard', 'admin-categories': 'Categories', 'admin-tables': 'Tables & QR Codes', 'admin-orders': 'Orders', 'admin-staff': 'Staff', 'admin-reports': 'Reports', 'admin-settings': 'Settings' };
  const user = staffPage(page, titles[page]);
  const el = $('#page');
  const stat = (label, value) => `<div class="col-6 col-lg-3"><div class="card stat"><span class="small text-muted">${label}</span><b>${value}</b></div></div>`;
  const orderValue = o => Store.liveLines(o).reduce((t, l) => t + (l.price || 0) * l.qty, 0);
  const table = (head, rows) => `<div class="table-wrap"><table class="table table-hover"><thead><tr>${head.map(h => `<th>${h}</th>`).join('')}</tr></thead><tbody>${rows || `<tr><td colspan="${head.length}" class="text-muted text-center py-4">Nothing to show.</td></tr>`}</tbody></table></div>`;
  const allPayments = d => d.sessions.flatMap(s => s.payments.map(p => ({ ...p, session: s, tableNo: d.tables.find(t => t.id === s.tableId)?.number || '—' })));
  let draw = () => {};

  /* ---------- Dashboard ---------- */
  if (page === 'admin') draw = () => {
    const d = Store.db(), today = ymd(Date.now());
    const orders = d.orders.filter(o => ymd(o.createdAt) === today);
    const sales = orders.filter(o => o.state === 'accepted').reduce((t, o) => t + orderValue(o), 0);
    const collected = allPayments(d).filter(p => ymd(p.at) === today).reduce((t, p) => t + p.amount, 0);
    el.innerHTML = `<div class="row g-3 mb-3">${stat("Today's sales (before tax)", money(sales))}${stat('Collected today', money(collected))}${stat('Orders today', orders.length)}${stat('Open tables', d.sessions.filter(s => !s.closedAt).length)}
      ${stat('Pending approval', d.orders.filter(o => o.state === 'pending').length)}${stat('Open requests', d.requests.filter(r => !r.doneAt).length)}${stat('Menu items', d.items.length)}${stat('Sold out', d.items.filter(i => !i.available).length)}</div>
      <h3 class="h5">Latest orders</h3>` + table(['Order','Table','Time','Amount','Status'],
      d.orders.slice(-10).reverse().map(o => `<tr><td>${o.no}</td><td>${esc(o.tableNo)}</td><td>${dateTime(o.createdAt)}</td><td>${money(orderValue(o))}</td><td>${badge(Store.status(o))}</td></tr>`).join(''));
  };

  /* ---------- Categories ---------- */
  if (page === 'admin-categories') {
    draw = () => {
      const d = Store.db();
      el.innerHTML = '<div class="row g-3">' + ['food','bar'].map(sec => {
        const cats = d.categories.filter(c => c.section === sec).sort((a, b) => a.order - b.order);
        return `<div class="col-lg-6"><div class="d-flex justify-content-between mb-2"><h3 class="h5">${sec === 'food' ? 'Food Menu' : 'Bar & Beverage Menu'}</h3><button class="btn btn-sm btn-red" data-act="add" data-id="${sec}">+ Category</button></div>` +
          table(['Category','Items',''], cats.map((c, n) => `<tr><td>${esc(c.name)}</td><td>${d.items.filter(i => i.cat === c.id).length}</td><td class="text-end text-nowrap">
            <button class="btn btn-sm btn-light" data-act="up" data-id="${c.id}" ${n ? '' : 'disabled'} aria-label="Move up">↑</button>
            <button class="btn btn-sm btn-light" data-act="down" data-id="${c.id}" ${n < cats.length - 1 ? '' : 'disabled'} aria-label="Move down">↓</button>
            <button class="btn btn-sm btn-outline-teal" data-act="rename" data-id="${c.id}">Rename</button>
            <button class="btn btn-sm btn-outline-danger" data-act="del" data-id="${c.id}">Delete</button></td></tr>`).join('')) + '</div>';
      }).join('') + '</div>';
    };
    const save = (action, data) => attempt(() => Store.call(action, data));
    actions({
      up: id => save('categoryMove', { id, step: -1 }), down: id => save('categoryMove', { id, step: 1 }),
      add: section => { const name = prompt('New category name:')?.trim(); if (name) save('categoryAdd', { section, name }); },
      rename: id => { const name = prompt('Category name:', Store.db().categories.find(c => c.id === id).name)?.trim(); if (name) save('categoryRename', { id, name }); },
      del: id => save('categoryDelete', { id })
    });
  }

  /* ---------- Tables & QR ---------- */
  if (page === 'admin-tables') {
    const stored = () => localStorage.getItem('plh_base')?.replace(/\.html$/, '.php') || location.href.replace(/[^/]*([?#].*)?$/, 'menu.php');
    const url = t => `${stored()}?table=${encodeURIComponent(t.number)}&t=${t.token}`;
    const svg = t => { const q = qrcode(0, 'M'); q.addData(url(t)); q.make(); return q.createSvgTag({ cellSize: 4, margin: 8, scalable: true }); };
    draw = () => {
      const d = Store.db();
      el.innerHTML = `<div class="no-print">
        <div class="input-group mb-3"><span class="input-group-text">Menu address in QR</span><input class="form-control" id="base" value="${esc(stored())}"><button class="btn btn-teal" data-act="base">Update QRs</button></div>
        <p class="small text-muted">Phones cannot open "localhost". Use this computer's network address or your live domain before printing.</p>
        <div class="d-flex gap-2 mb-3"><button class="btn btn-red" data-act="add">+ Add Table</button><button class="btn btn-outline-teal" onclick="window.print()">Print All Active QRs</button></div></div>
        <div class="row g-3">${d.tables.map(t => {
          const s = d.sessions.find(x => x.tableId === t.id && !x.closedAt);
          return `<div class="col-sm-6 col-lg-4 col-xxl-3 qr-col ${t.active ? '' : 'no-print'}" data-table="${t.id}"><div class="card qr-card h-100">
            <img src="assets/img/logo.png" class="img-fluid bg-teal rounded p-2 mb-2" alt="Pratap Lunch Home">
            <h3 class="h4 mb-0">Table ${esc(t.number)}</h3><div class="qr">${svg(t)}</div><div class="small">Scan to view the menu and order</div>
            <div class="no-print mt-2">
              <div class="small mb-2">${t.active ? (s ? `<span class="badge s-sent">Occupied since ${time(s.openedAt)}</span> ${money(Store.bill(s.id, d).total)}` : '<span class="badge s-ready">Free</span>') : '<span class="badge s-served">Inactive</span>'}</div>
              <div class="d-flex flex-wrap gap-1 justify-content-center">
                <a class="btn btn-sm btn-teal" href="menu.php?t=${t.token}" target="_blank">Open</a>
                <button class="btn btn-sm btn-outline-teal" data-act="download" data-id="${t.id}">Download</button>
                <button class="btn btn-sm btn-outline-teal" data-act="print" data-id="${t.id}">Print</button>
                <button class="btn btn-sm btn-light" data-act="rename" data-id="${t.id}">Edit</button>
                <button class="btn btn-sm btn-light" data-act="toggle" data-id="${t.id}">${t.active ? 'Deactivate' : 'Activate'}</button>
                <button class="btn btn-sm btn-light" data-act="regen" data-id="${t.id}">New code</button>
                <button class="btn btn-sm btn-outline-danger" data-act="del" data-id="${t.id}">Delete</button></div></div></div></div>`;
        }).join('')}</div>`;
    };
    const save = (action, data) => attempt(() => Store.call(action, data));
    actions({
      base: () => { localStorage.setItem('plh_base', $('#base').value.trim()); draw(); },
      add: () => { const v = prompt('Table number:'); if (v) save('tableSave', { number: v }); },
      rename: id => { const v = prompt('Table number:', Store.db().tables.find(t => t.id === id).number); if (v) save('tableSave', { id, number: v }); },
      toggle: id => save('tableToggle', { id }),
      regen: id => { if (confirm('The old printed QR will stop working. Continue?')) save('tableCode', { id }); },
      del: id => { if (confirm('Delete this table?')) save('tableDelete', { id }); },
      print: id => {
        $$('[data-table]').forEach(c => c.classList.toggle('no-print', c.dataset.table !== id));
        window.print(); draw();
      },
      download: id => {
        const t = Store.db().tables.find(x => x.id === id);
        const a = document.createElement('a');
        a.href = URL.createObjectURL(new Blob([svg(t)], { type: 'image/svg+xml' }));
        a.download = `table-${t.number}-qr.svg`;
        a.click();
        URL.revokeObjectURL(a.href);
      }
    });
  }

  /* ---------- Orders ---------- */
  if (page === 'admin-orders') {
    const d0 = Store.db();
    el.innerHTML = `<div class="row g-2 mb-3"><div class="col-md-3"><input type="date" class="form-control" id="fDate" aria-label="Date"></div>
      <div class="col-md-3"><select class="form-select" id="fTable"><option value="">All tables</option>${d0.tables.map(t => `<option>${esc(t.number)}</option>`).join('')}</select></div>
      <div class="col-md-3"><select class="form-select" id="fStatus"><option value="">All statuses</option>${['pending','accepted','sent','ready','served','rejected','cancelled'].map(s => `<option value="${s}">${s === 'sent' ? 'in progress' : s}</option>`).join('')}</select></div></div><div id="out"></div>`;
    draw = () => {
      const date = $('#fDate').value, tno = $('#fTable').value, st = $('#fStatus').value;
      const list = Store.db().orders.filter(o => (!date || ymd(o.createdAt) === date) && (!tno || o.tableNo === tno) && (!st || Store.status(o) === st)).reverse();
      $('#out').innerHTML = table(['Order','Table','Placed','Items','Amount','Status','Changes',''], list.map(o => `<tr><td>${o.no}</td><td>${esc(o.tableNo)}</td><td>${dateTime(o.createdAt)}</td>
        <td>${Store.liveLines(o).map(l => `${l.qty}× ${esc(l.name)}`).join('<br>')}</td><td>${money(orderValue(o))}</td><td>${badge(Store.status(o))}${o.reason ? `<div class="small">${esc(o.reason)}</div>` : ''}</td>
        <td>${o.history.length - 1}</td><td class="text-nowrap"><button class="btn btn-sm btn-outline-teal" data-act="view" data-id="${o.id}">History</button>
        ${['rejected','cancelled'].includes(o.state) ? '' : `<button class="btn btn-sm btn-outline-danger" data-act="cancel" data-id="${o.id}">Cancel</button>`}</td></tr>`).join(''));
    };
    el.addEventListener('change', draw);
    actions({
      view: id => { const o = Store.db().orders.find(x => x.id === id); modal('History · ' + o.no, o.history.map(h => `<div class="border-bottom py-1 small"><strong>${dateTime(h.at)}</strong> · ${esc(h.by)}<br>${esc(h.text)}</div>`).join('')); },
      cancel: id => {
        const reason = prompt('Cancellation reason:')?.trim();
        if (reason) attempt(() => Store.call('cancelOrder', { id, reason }), 'Order cancelled');
      }
    });
  }

  /* ---------- Staff ---------- */
  if (page === 'admin-staff') {
    const roles = ['admin','manager','waiter','kitchen','bar'];
    draw = () => {
      el.innerHTML = '<button class="btn btn-red mb-3" data-act="edit" data-id="">+ Add Staff</button>' + table(['Name','Username','Role','Status',''],
        Store.db().staff.map(s => `<tr><td>${esc(s.name)}</td><td>${esc(s.username)}</td><td class="text-capitalize">${s.role}</td><td>${s.active ? 'Active' : 'Disabled'}</td>
          <td class="text-end"><button class="btn btn-sm btn-outline-teal" data-act="edit" data-id="${s.id}">Edit</button></td></tr>`).join(''));
    };
    actions({
      edit: id => {
        const s = Store.db().staff.find(x => x.id === id) || { name: '', username: '', role: 'waiter', active: true };
        modal(id ? 'Edit staff' : 'Add staff', `<input class="form-control mb-2" id="sName" placeholder="Name" value="${esc(s.name)}">
          <input class="form-control mb-2" id="sUser" placeholder="Username" value="${esc(s.username)}">
          <input type="password" class="form-control mb-2" id="sPass" placeholder="${id ? 'New password (leave blank to keep)' : 'Password'}">
          <select class="form-select mb-2" id="sRole">${roles.map(r => `<option ${r === s.role ? 'selected' : ''}>${r}</option>`).join('')}</select>
          <div class="form-check"><input class="form-check-input" type="checkbox" id="sActive" ${s.active ? 'checked' : ''}><label class="form-check-label" for="sActive">Active</label></div>`,
          `<button class="btn btn-red" data-act="save" data-id="${id}">Save</button>`);
      },
      save: async id => {
        const ok = await attempt(() => Store.call('staffSave', {
          id, name: $('#sName').value, username: $('#sUser').value, role: $('#sRole').value,
          active: $('#sActive').checked, password: $('#sPass').value
        }), 'Saved');
        if (ok) closeModal();
      }
    });
  }

  /* ---------- Reports ---------- */
  if (page === 'admin-reports') {
    el.innerHTML = `<div class="d-flex flex-wrap gap-2 mb-3 no-print"><select class="form-select w-auto" id="mode"><option value="day">Daily</option><option value="month">Monthly</option></select>
      <input type="date" class="form-control w-auto" id="day" value="${ymd(Date.now())}" aria-label="Day"><input type="month" class="form-control w-auto d-none" id="month" value="${ymd(Date.now()).slice(0, 7)}" aria-label="Month">
      <button class="btn btn-outline-teal" data-act="csv">Export CSV</button><button class="btn btn-outline-teal" onclick="window.print()">Print</button></div><div id="out"></div>`;
    let rows = [];
    const bars = (title, map) => {
      const list = Object.entries(map).sort((a, b) => b[1] - a[1]).slice(0, 12), max = list[0]?.[1] || 1;
      return `<div class="col-lg-6"><div class="card p-3 h-100"><h3 class="h6">${title}</h3>${list.map(([k, v]) => `<div class="bar-row"><span>${esc(k)}</span><span><i style="width:${v / max * 100}%"></i></span><span>${v.toLocaleString('en-IN')}</span></div>`).join('') || '<small class="text-muted">No data.</small>'}</div></div>`;
    };
    const group = (list, key, val) => list.reduce((m, x) => { const k = key(x); m[k] = (m[k] || 0) + val(x); return m; }, {});
    draw = () => {
      const monthly = $('#mode').value === 'month';
      $('#day').classList.toggle('d-none', monthly); $('#month').classList.toggle('d-none', !monthly);
      const period = monthly ? $('#month').value : $('#day').value;
      const inPeriod = t => ymd(t).startsWith(period);
      const d = Store.db();
      const orders = d.orders.filter(o => inPeriod(o.createdAt));
      const sold = orders.filter(o => o.state === 'accepted');
      rows = sold.flatMap(o => Store.liveLines(o).map(l => ({ ...l, o, amount: (l.price || 0) * l.qty })));
      const total = list => list.reduce((t, l) => t + l.amount, 0);
      const cancelled = orders.filter(o => ['rejected','cancelled'].includes(o.state));
      const pays = allPayments(d).filter(p => inPeriod(p.at));
      const cat = id => d.categories.find(c => c.id === id)?.name || 'Other';
      $('#out').innerHTML = `<div class="row g-3 mb-3">${stat('Total sales (before tax)', money(total(rows)))}${stat('Food sales', money(total(rows.filter(l => l.section === 'food'))))}${stat('Beverage sales', money(total(rows.filter(l => l.section === 'bar'))))}${stat('Cancelled / rejected', cancelled.length)}</div>
        <div class="row g-3 mb-3">${bars('Category-wise sales (₹)', group(rows, l => cat(l.cat), l => l.amount))}${bars('Popular dishes (quantity)', group(rows, l => l.name, l => l.qty))}
        ${bars('Table-wise sales (₹)', group(rows, l => 'Table ' + l.o.tableNo, l => l.amount))}${bars('Payments by method (₹, net of refunds)', group(pays, p => p.method, p => p.amount))}</div>
        <h3 class="h5">Cancelled orders</h3>${table(['Order','Table','Time','Reason'], cancelled.map(o => `<tr><td>${o.no}</td><td>${esc(o.tableNo)}</td><td>${dateTime(o.createdAt)}</td><td>${esc(o.reason)}</td></tr>`).join(''))}
        <h3 class="h5 mt-3">Payment report</h3>${table(['Time','Table','Method','Amount','Recorded by'], pays.map(p => `<tr><td>${dateTime(p.at)}</td><td>${esc(p.tableNo)}</td><td>${esc(p.method)}</td><td>${money(p.amount)}</td><td>${esc(p.by)}</td></tr>`).join(''))}`;
    };
    el.addEventListener('change', draw);
    actions({
      csv: () => {
        // leading apostrophe stops spreadsheet formula injection
        const cell = v => { let s = String(v ?? ''); if (/^[=+\-@]/.test(s)) s = "'" + s; return `"${s.replace(/"/g, '""')}"`; };
        const csv = [['Order','Date','Table','Item','Section','Qty','Price','Amount'], ...rows.map(l => [l.o.no, ymd(l.o.createdAt), l.o.tableNo, l.name, l.section, l.qty, l.price, l.amount])].map(r => r.map(cell).join(',')).join('\r\n');
        const a = document.createElement('a');
        a.href = URL.createObjectURL(new Blob(['﻿' + csv], { type: 'text/csv' }));
        a.download = 'sales.csv'; a.click(); URL.revokeObjectURL(a.href);
      }
    });
  }

  /* ---------- Settings ---------- */
  if (page === 'admin-settings') {
    const s = Store.db().settings;
    const num = (id, label) => `<div class="col-md-4"><label class="form-label">${label}</label><input type="number" min="0" max="100" step="0.1" class="form-control" id="${id}" value="${s[id]}"></div>`;
    const sw = (id, label, on, cls = '') => `<div class="form-check form-switch"><input class="form-check-input ${cls}" type="checkbox" id="${id}" ${on ? 'checked' : ''}><label class="form-check-label" for="${id}">${label}</label></div>`;
    el.innerHTML = `<div class="card p-3 mb-3"><h3 class="h5">Taxes &amp; charges (%)</h3><div class="row g-2">${num('foodTax', 'GST on food and soft drinks')}${num('liquorTax', 'Tax on alcohol')}${num('serviceCharge', 'Service charge (optional)')}</div>
        <small class="text-muted mt-2">Confirm rates and the service charge rules with your accountant.</small></div>
      <div class="card p-3 mb-3"><h3 class="h5">Payment methods</h3>${Object.entries(s.payments).map(([m, on], n) => sw('pm' + n, m, on, 'pm')).join('')}
        <label class="form-label mt-2">UPI ID</label><input class="form-control" id="upiId" value="${esc(s.upiId)}">
        <small class="text-muted">An online gateway needs the server backend; payments here are recorded by staff.</small></div>
      <div class="card p-3 mb-3"><h3 class="h5">Bar &amp; alcohol</h3>${sw('showAlcohol', 'Show alcoholic items on the customer menu', s.showAlcohol)}${sw('alcoholOrdering', 'Allow alcohol to be ordered (only if your licence and Maharashtra rules permit)', s.alcoholOrdering)}</div>
      <div class="card p-3 mb-3"><h3 class="h5">Table selection</h3>${sw('chooseTable', 'Let guests choose the table number by hand (testing only; turn off for real use)', s.chooseTable !== false)}</div>
      <div class="card p-3 mb-3"><h3 class="h5">Authorisation</h3><label class="form-label">Manager PIN</label><input class="form-control" id="managerPin" value="${esc(s.managerPin)}" inputmode="numeric"></div>
      <button class="btn btn-red" data-act="save">Save Settings</button> ${user.role === 'admin' ? '<button class="btn btn-outline-danger float-end" data-act="reset">Clear all orders &amp; bills</button>' : ''}`;
    actions({
      save: () => attempt(() => Store.call('settingsSave', { settings: {
        foodTax: $('#foodTax').value, liquorTax: $('#liquorTax').value, serviceCharge: $('#serviceCharge').value,
        managerPin: $('#managerPin').value, upiId: $('#upiId').value,
        chooseTable: $('#chooseTable').checked, showAlcohol: $('#showAlcohol').checked, alcoholOrdering: $('#alcoholOrdering').checked,
        payments: Object.fromEntries(Object.keys(Store.db().settings.payments).map((m, n) => [m, $('#pm' + n).checked]))
      } }), 'Settings saved'),
      reset: () => { if (confirm('Permanently delete every order, bill and payment record?')) attempt(() => Store.call('clearOrders'), 'Cleared'); }
    });
  }

  draw();
  if (['admin','admin-categories','admin-tables','admin-orders','admin-staff','admin-reports'].includes(page)) Store.onChange(draw);
});
