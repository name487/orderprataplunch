/* Customer menu: table session, browsing, cart, orders, assistance and bill. */
Store.start(async () => {
  const params = new URLSearchParams(location.search);
  const token = params.get('t');
  const read = (k, f) => JSON.parse(localStorage.getItem(k) || 'null') ?? f;

  // A QR token opens (or joins) the table session. ?table=NN alone is never trusted.
  let welcome = null;
  if (token) {
    try {
      const old = read('plh_ref', null);
      const ref = await Store.call('scan', { token });
      if (old && old.id !== ref.id) localStorage.removeItem('plh_cart');
      localStorage.setItem('plh_ref', JSON.stringify(ref));
      await Store.refresh(true);
      welcome = ['Welcome! You are at Table ' + ref.number, 'success'];
      history.replaceState(null, '', '/menu');
    } catch (e) {
      if (e.status === 422) { localStorage.removeItem('plh_ref'); history.replaceState(null, '', '/menu'); }
      welcome = [e.message, 'danger'];
    }
  }

  let cart = read('plh_cart', []);
  let section = 'food', category = 'all', query = '', vegOnly = false;
  let submitId = Store.uid('SUB'), busy = false;

  const guest = () => Store.validSession(read('plh_ref', null));
  const saveCart = () => { localStorage.setItem('plh_cart', JSON.stringify(cart)); submitId = Store.uid('SUB'); drawCartBar(); drawAddButtons(); };
  const inCart = id => cart.filter(c => c.itemId === id).reduce((n, c) => n + c.qty, 0);
  const needsChoice = i => i.sizes.length > 1 || i.spiceOptions.length > 0 || i.custom.length > 0;
  /* The same dish with the same choices is one line with a higher quantity. */
  function addLine(line) {
    const key = c => JSON.stringify([c.itemId, c.size, c.spice, [...c.custom].sort(), c.note]);
    const same = cart.find(c => key(c) === key(line));
    if (same) same.qty = Math.min(50, same.qty + line.qty);
    else cart.push(line);
    saveCart();
  }
  const findItem = id => Store.db().items.find(i => i.id === id);
  const minPrice = i => i.sizes[0].price === null ? 'As per catch' : (i.sizes.length > 1 ? 'from ' : '') + money(Math.min(...i.sizes.map(s => s.price)));
  const canOrder = (i, d) => i.available && (!i.alcohol || d.settings.alcoholOrdering);
  const mark = i => `<span class="${i.veg ? 'veg' : 'nonveg'}" title="${i.veg ? 'Veg' : 'Non-veg'}"></span>`;
  const tags = i => `${i.best ? '<span class="tag tag-best">Bestseller</span> ' : ''}${i.chef ? '<span class="tag tag-chef">Chef\'s Special</span>' : ''}`;
  const spice = i => i.spice ? `<span title="Spice level ${i.spice} of 3">${'🌶️'.repeat(i.spice)}</span>` : '';
  const photo = (i, cls) => i.photos[0]
    ? `<img src="${esc(i.photos[0])}" alt="${esc(i.name)}" class="${cls}" loading="lazy">`
    : `<div class="${cls} noimg"><i class="bi bi-water"></i><small>Photo coming soon</small></div>`;
  const addControl = (i, d) => {
    if (!i.available) return '<button class="btn btn-sm btn-secondary" disabled>Sold out</button>';
    if (!canOrder(i, d)) return '<span class="small fst-italic">Ask your waiter</span>';
    const n = inCart(i.id);
    if (n && !needsChoice(i)) return `<span class="qty"><button data-act="less" data-id="${i.id}" aria-label="Remove one">−</button><b>${n}</b><button data-act="add" data-id="${i.id}" aria-label="Add one">+</button></span>`;
    return `<button class="btn btn-sm btn-red" data-act="add" data-id="${i.id}">+ Add${n ? ` (${n})` : ''}</button>`;
  };
  const addBtn = (i, d) => `<span class="addslot" data-item="${i.id}">${addControl(i, d)}</span>`;
  function drawAddButtons() {
    const d = Store.db();
    $$('.addslot').forEach(el => { const i = d.items.find(x => x.id === el.dataset.item); if (i) el.innerHTML = addControl(i, d); });
  }

  const foodCard = (i, d) => `<div class="card dish">
      <div data-act="view" data-id="${i.id}" role="button">${photo(i, 'photo')}</div>
      <div class="card-body d-flex flex-column p-3">
        <div class="d-flex gap-2 align-items-start">${mark(i)}<h3 class="h6 mb-1">${esc(i.name)}</h3></div>
        <div class="mb-1">${tags(i)} ${spice(i)}</div>
        <p class="desc mb-2">${esc(i.desc)}</p>
        <div class="price mt-auto mb-2">${minPrice(i)}</div>
        <div class="d-flex justify-content-between gap-2">
          <button class="btn btn-sm btn-outline-teal" data-act="view" data-id="${i.id}">View Details</button>${addBtn(i, d)}
        </div>
      </div></div>`;

  const drinkCard = (i, d) => `<div class="drink">
      <div class="icon">${i.photos[0] ? `<img src="${esc(i.photos[0])}" alt="">` : '<i class="bi bi-cup-straw"></i>'}</div>
      <div class="flex-grow-1">
        <h3 class="h6 mb-0">${esc(i.name)}</h3>
        <div class="small opacity-75">${esc(i.brand)}${i.alcohol ? ` · ${i.minAge}+` : ''}</div>
        <div class="desc">${esc(i.desc)}</div>
        <div class="small my-1">${i.sizes.map(s => `${esc(s.label)} <span class="price">${money(s.price)}</span>`).join(' &nbsp; ')}</div>
        <div class="d-flex gap-2 align-items-center"><button class="btn btn-sm btn-link text-gold p-0 me-auto" data-act="view" data-id="${i.id}">Details</button>${addBtn(i, d)}</div>
      </div></div>`;

  function drawMenu() {
    const d = Store.db();
    const g = guest();
    const chip = $('#tableChip');
    chip.textContent = g ? 'Table ' + g.table.number : 'Select table';
    chip.dataset.act = 'table'; chip.setAttribute('role', 'button'); chip.tabIndex = 0;
    $('#notice').innerHTML = g ? '' : '<div class="alert alert-warning mt-3 mb-0">Scan the QR code on your table, or tap <b>Select table</b>, before placing your order.</div>';
    document.body.classList.toggle('bar-mode', section === 'bar');
    $$('[data-act="section"]').forEach(b => b.classList.toggle('active', b.dataset.id === section));

    const visible = d.items.filter(i => i.section === section && (!i.alcohol || d.settings.showAlcohol));
    const cats = d.categories.filter(c => c.section === section && visible.some(i => i.cat === c.id)).sort((a, b) => a.order - b.order);
    $('#cats').innerHTML = [{ id: 'all', name: 'All' }, ...cats]
      .map(c => `<button data-act="cat" data-id="${c.id}" class="${c.id === category ? 'active' : ''}">${esc(c.name)}</button>`).join('');
    $('#barNote').innerHTML = section === 'bar'
      ? `<p class="small fst-italic border-start border-warning border-3 ps-2">Alcohol is served only to guests of legal drinking age in Maharashtra (21+ for beer and wine, 25+ for spirits), with valid ID, subject to licence conditions and dry days.${d.settings.alcoholOrdering ? '' : ' Please order alcoholic drinks with your waiter.'}</p>` : '';
    $('#vegWrap').classList.toggle('d-none', section === 'bar');

    const q = query.toLowerCase();
    const match = i => (!q || (i.name + ' ' + i.brand).toLowerCase().includes(q)) && (!vegOnly || section === 'bar' || i.veg) && (category === 'all' || i.cat === category);
    const card = section === 'bar' ? drinkCard : foodCard;
    const featured = (title, list) => list.length ? `<h2 class="h4 mt-3 mb-0">${title}</h2><div class="rule"></div><div class="strip">${list.map(i => `<div>${foodCard(i, d)}</div>`).join('')}</div>` : '';
    $('#featured').innerHTML = section === 'food' && !q && category === 'all' && !vegOnly
      ? featured('Popular Dishes', visible.filter(i => i.best)) + featured("Chef's Special", visible.filter(i => i.chef)) : '';

    const cols = section === 'bar' ? 'col-12 col-md-6 col-xl-4' : 'col-6 col-md-4 col-xl-3';
    const blocks = cats.map(c => {
      // photographed dishes first
      const list = visible.filter(i => i.cat === c.id && match(i)).sort((a, b) => b.photos.length - a.photos.length);
      return list.length ? `<h2 class="h4 mt-4 mb-0">${esc(c.name)}</h2><div class="rule"></div><div class="row g-3">${list.map(i => `<div class="${cols}">${card(i, d)}</div>`).join('')}</div>` : '';
    }).join('');
    $('#list').innerHTML = blocks || '<p class="text-center py-5">No items match your search.</p>';
    drawCartBar();
  }

  /* ---------- Item detail + customisation ---------- */
  function openItem(id) {
    const d = Store.db(), i = findItem(id);
    const orderable = canOrder(i, d);
    const main = i.photos[0] ? `<img src="${esc(i.photos[0])}" id="mainPhoto" class="main-photo" alt="${esc(i.name)}">` : photo(i, 'main-photo');
    const thumbs = i.photos.length > 1 ? `<div class="thumbs d-flex gap-2 mt-2">${i.photos.map((p, n) => `<img src="${esc(p)}" data-act="thumb" class="${n ? '' : 'active'}" alt="Photo ${n + 1}">`).join('')}</div>` : '';
    const rows = [['Ingredients', i.ingredients], ['Preparation', i.prep], ['Cooking style', i.style], ['Serving size', i.serving], ['Spice level', i.spice ? '🌶️'.repeat(i.spice) : '']]
      .filter(r => r[1]).map(r => `<dt class="col-4">${r[0]}</dt><dd class="col-8">${esc(r[1])}</dd>`).join('');
    const form = !orderable ? '' : `<form id="itemForm">
        <label class="fw-semibold mb-1">Portion</label>
        <select class="form-select mb-2" name="size">${i.sizes.map(s => `<option value="${esc(s.label)}">${esc(s.label)} — ${money(s.price)}</option>`).join('')}</select>
        ${i.spiceOptions.length ? `<label class="fw-semibold d-block">Spice level</label>${i.spiceOptions.map((s, n) => `<div class="form-check form-check-inline"><input class="form-check-input" type="radio" name="spice" id="sp${n}" value="${esc(s)}" ${n === 1 ? 'checked' : ''}><label class="form-check-label" for="sp${n}">${esc(s)}</label></div>`).join('')}` : ''}
        ${i.custom.length ? `<label class="fw-semibold d-block mt-2">Customise</label>${i.custom.map((c, n) => `<div class="form-check form-check-inline"><input class="form-check-input" type="checkbox" name="custom" id="cu${n}" value="${esc(c)}"><label class="form-check-label" for="cu${n}">${esc(c)}</label></div>`).join('')}` : ''}
        <textarea class="form-control mt-2" name="note" rows="2" maxlength="200" placeholder="Special instructions"></textarea>
        <label class="fw-semibold mt-2">Quantity</label><input type="number" class="form-control" name="qty" value="1" min="1" max="50">
      </form>`;
    modal(i.name, `${main}${thumbs}
      <div class="d-flex gap-2 align-items-center mt-3 mb-2">${mark(i)} ${tags(i)}<span class="price ms-auto fs-5">${minPrice(i)}</span></div>
      <p>${esc(i.desc)}</p><dl class="row small">${rows}</dl>${form}`,
      orderable ? `<button class="btn btn-red w-100" data-act="confirmAdd" data-id="${i.id}">Add to Cart</button>` : '', 'modal-lg');
  }

  function drawCartBar() {
    const d = Store.db();
    const count = cart.reduce((n, c) => n + c.qty, 0);
    const total = cart.reduce((t, c) => {
      const i = d.items.find(x => x.id === c.itemId);
      const s = i && (i.sizes.find(x => x.label === c.size) || i.sizes[0]);
      return t + (s && s.price ? s.price * c.qty : 0);
    }, 0);
    $('#cartBar').classList.toggle('d-none', !count);
    $('#cartBar').innerHTML = `<span><i class="bi bi-bag"></i> ${count} item${count > 1 ? 's' : ''} · ${money(total)}</span><span class="fw-bold">View Cart <i class="bi bi-chevron-right"></i></span>`;
  }

  function openCart() {
    const d = Store.db();
    cart = cart.filter(c => d.items.some(i => i.id === c.itemId));
    if (!cart.length) { saveCart(); closeModal(); return; }
    let food = 0, liquor = 0, apc = false, alcohol = false;
    const rows = cart.map((c, n) => {
      const i = d.items.find(x => x.id === c.itemId);
      const s = i.sizes.find(x => x.label === c.size) || i.sizes[0];
      if (s.price === null) apc = true;
      else if (i.alcohol) liquor += s.price * c.qty;
      else food += s.price * c.qty;
      if (i.alcohol) alcohol = true;
      return `<div class="border-bottom py-2">
        <div class="d-flex justify-content-between gap-2"><strong>${esc(i.name)}</strong><span>${s.price === null ? 'APC' : money(s.price * c.qty)}</span></div>
        <div class="small text-muted">${money(s.price)} each ${lineExtras({ ...c, size: s.label }) ? '· ' + lineExtras({ ...c, size: s.label }) : ''}</div>
        <div class="d-flex justify-content-between mt-1">
          <span class="qty"><button data-act="dec" data-id="${n}" aria-label="Less">−</button>${c.qty}<button data-act="inc" data-id="${n}" aria-label="More">+</button></span>
          <button class="btn btn-sm btn-link text-red" data-act="del" data-id="${n}">Remove</button>
        </div></div>`;
    }).join('');
    const st = d.settings;
    const sub = food + liquor;
    const service = Store.round(sub * st.serviceCharge / 100);
    const tax = Store.round(food * st.foodTax / 100 + liquor * st.liquorTax / 100);
    const line = (a, b) => `<div class="d-flex justify-content-between"><span>${a}</span><span>${b}</span></div>`;
    const g = guest();
    modal('Order Summary' + (g ? ' · Table ' + g.table.number : ''), `${rows}<div class="mt-3">
        ${line('Subtotal', money(sub))}${service ? line(`Service charge (${st.serviceCharge}%)`, money(service)) : ''}${line('Taxes', money(tax))}
        <div class="fw-bold fs-5 border-top mt-2 pt-2">${line('Estimated total', money(Math.round(sub + service + tax)))}</div></div>
        ${apc ? '<p class="small text-red mb-0">"As per catch" items are priced by your waiter before confirmation.</p>' : ''}
        ${alcohol ? '<div class="form-check mt-2"><input class="form-check-input" type="checkbox" id="ageOk"><label class="form-check-label small" for="ageOk">I am of legal drinking age and will show valid ID.</label></div>' : ''}
        <p class="small text-muted mt-2 mb-0">Your waiter confirms the order before it is prepared.</p>`,
      `<button class="btn btn-light" data-act="clear">Clear cart</button>
       <button class="btn btn-red flex-grow-1" data-act="${g ? 'place' : 'table'}">${g ? 'Place Order' : 'Select table to order'}</button>`);
  }

  /* ---------- Table number ---------- */
  // Choosing by hand is for testing; switch it off in Settings so only a QR scan sets the table.
  function openTable() {
    const d = Store.db(), g = guest();
    if (d.settings.chooseTable === false) return toast('Please scan the QR code on your table.', 'warning');
    const tables = d.tables.filter(t => t.active);
    modal('Your table number', `<select class="form-select" id="tableSelect">${tables.map(t => `<option value="${t.id}" ${g && g.table.id === t.id ? 'selected' : ''}>Table ${esc(t.number)}</option>`).join('')}</select>`,
      '<button class="btn btn-red w-100" data-act="setTable">Confirm table</button>');
  }

  async function setTable() {
    const ref = await attempt(() => Store.call('chooseTable', { id: $('#tableSelect').value }));
    if (!ref) return;
    localStorage.setItem('plh_ref', JSON.stringify(ref));
    await Store.refresh(true);
    drawMenu();
    toast('Table ' + ref.number + ' selected', 'success');
    if (cart.length) openCart(); else closeModal();
  }

  /* ---------- My orders, bill, assistance ---------- */
  const orderBlock = o => `<div class="border rounded-3 p-2 mb-2">
      <div class="d-flex justify-content-between"><strong>${o.no}</strong>${badge(Store.status(o))}</div>
      <div class="small text-muted">${time(o.createdAt)} · Table ${esc(o.tableNo)}</div>
      ${Store.liveLines(o).map(l => `<div class="d-flex justify-content-between small"><span>${l.qty} × ${esc(l.name)}</span><span>${l.price === null ? 'APC' : money(l.price * l.qty)}</span></div>`).join('')}
      <div class="d-flex justify-content-between fw-semibold border-top mt-1 pt-1"><span>Items total</span><span>${money(Store.liveLines(o).reduce((t, l) => t + (l.price || 0) * l.qty, 0))}</span></div>
      ${o.reason ? `<div class="small text-red">Reason: ${esc(o.reason)}</div>` : ''}</div>`;

  function openOrders() {
    const g = guest();
    if (!g) return openTable();
    const d = Store.db();
    const mine = d.orders.filter(o => o.sessionId === g.session.id).reverse();
    const b = Store.bill(g.session.id, d);
    const row = (a, v) => v ? `<div class="d-flex justify-content-between"><span>${a}</span><span>${money(v)}</span></div>` : '';
    const methods = Object.keys(d.settings.payments).filter(m => d.settings.payments[m]);
    modal('My Orders · Table ' + g.table.number, (mine.map(orderBlock).join('') || '<p>No orders yet.</p>') + (b.total ? `
        <h6 class="mt-3">Bill (confirmed items)</h6>${row('Subtotal', b.subtotal)}${row('Service charge', b.service)}${row('Food tax', b.foodTax)}${row('Liquor tax', b.liquorTax)}
        <div class="fw-bold border-top mt-1 pt-1">${row('Payable', b.total)}</div><div class="small">Payment status: <strong>${b.payStatus}</strong></div>
        <label class="small mt-2">Preferred payment method</label><select class="form-select" id="payMethod">${methods.map(m => `<option>${esc(m)}</option>`).join('')}</select>` : ''),
      b.total ? `<button class="btn btn-teal w-100" data-act="request" data-id="Request Bill">${g.session.billRequested ? 'Bill requested — ask again' : 'Request Bill'}</button>` : '');
  }

  function openHelp() {
    const list = [['Call Waiter','bell'], ['Request Water','droplet'], ['Request Bill','receipt'], ['Need Assistance','question-circle'], ['Request Cutlery','cup-hot']];
    modal('How can we help?', `<div class="d-grid gap-2">${list.map(([t, i]) => `<button class="btn btn-outline-teal py-3 text-start" data-act="request" data-id="${t}"><i class="bi bi-${i} me-2"></i>${t}</button>`).join('')}</div>`);
  }

  async function request(type) {
    if (!guest()) return openTable();
    const method = $('#payMethod')?.value || '';
    closeModal();
    await attempt(async () => {
      const sent = await Store.call('request', { type, method });
      toast(sent ? `${type}: your waiter has been notified.` : 'Already requested. Your waiter is on the way.', 'success');
    });
  }

  actions({
    section: s => { section = s; category = 'all'; drawMenu(); },
    cat: c => { category = c; drawMenu(); $('#list').scrollIntoView({ behavior: 'smooth' }); },
    view: openItem,
    add: id => {
      const i = findItem(id);
      if (needsChoice(i)) return openItem(id);
      addLine({ itemId: id, size: i.sizes[0].label, qty: 1, spice: '', custom: [], note: '' });
      toast(i.name + ' added', 'success');
    },
    less: id => {
      const n = cart.map(c => c.itemId).lastIndexOf(id);
      if (n < 0) return;
      if (--cart[n].qty < 1) cart.splice(n, 1);
      saveCart();
    },
    clear: () => { cart = []; saveCart(); closeModal(); toast('Cart cleared', 'success'); },
    table: openTable,
    setTable,
    confirmAdd: id => {
      const f = new FormData($('#itemForm'));
      addLine({ itemId: id, size: f.get('size'), spice: f.get('spice') || '', custom: f.getAll('custom'), note: f.get('note').trim(), qty: Math.max(1, Math.min(50, parseInt(f.get('qty'), 10) || 1)) });
      closeModal(); toast('Added to cart', 'success');
    },
    thumb: (_, el) => { $('#mainPhoto').src = el.src; $$('.thumbs img').forEach(t => t.classList.toggle('active', t === el)); },
    cart: openCart,
    inc: n => { cart[n].qty = Math.min(50, cart[n].qty + 1); saveCart(); openCart(); },
    dec: n => { if (--cart[n].qty < 1) cart.splice(n, 1); saveCart(); openCart(); },
    del: n => { cart.splice(n, 1); saveCart(); openCart(); },
    place: async (_, btn) => {
      if (busy) return;
      busy = true; btn.disabled = true;
      // The same submitId is sent again if the reply is lost, so the order is never doubled.
      const order = await attempt(() => Store.call('place', { cart, submitId, ageDeclared: !!$('#ageOk')?.checked }));
      busy = false; btn.disabled = false;
      if (!order) return;
      cart = []; saveCart();
      modal('Order sent to your waiter', orderBlock(order) + '<p class="small text-muted mb-0">Track it any time under "My Orders". You can add more items whenever you like.</p>',
        '<button class="btn btn-red w-100" data-close>Continue</button>');
    },
    orders: openOrders,
    help: openHelp,
    request
  });

  $('#search').addEventListener('input', e => { query = e.target.value.trim(); category = 'all'; drawMenu(); });
  $('#vegOnly').addEventListener('change', e => { vegOnly = e.target.checked; drawMenu(); });
  Store.onChange(() => drawMenu());
  // keep the cart current when another tab changes it, or on browser Back
  const reloadCart = () => { cart = read('plh_cart', []); submitId = Store.uid('SUB'); drawMenu(); };
  window.addEventListener('storage', e => { if (e.key === 'plh_cart' || e.key === 'plh_ref') reloadCart(); });
  window.addEventListener('pageshow', e => { if (e.persisted) reloadCart(); });
  drawMenu();
  if (welcome) toast(...welcome);
  /* Category row: a mouse wheel scrolls it sideways (trackpads and phones already swipe). */
  $('#cats').addEventListener('wheel', e => {
    const row = e.currentTarget;
    if (Math.abs(e.deltaY) <= Math.abs(e.deltaX) || row.scrollWidth <= row.clientWidth) return;
    row.scrollLeft += e.deltaY;
    e.preventDefault();
  }, { passive: false });
});
