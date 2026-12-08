/* Kitchen and Bar display. <body data-station="kitchen|bar"> */
Store.start(async () => {
  const station = document.body.dataset.station;
  const user = staffPage(station, station === 'bar' ? 'Bar Display' : 'Kitchen Display');
  const section = station === 'bar' ? 'bar' : 'food';
  const FLOW = station === 'bar' ? ['new','preparing','ready','served'] : ['new','accepted','preparing','ready'];
  const NEXT = { new: station === 'bar' ? 'Start' : 'Accept', accepted: 'Start Preparing', preparing: 'Ready' };
  let seen = null, seenReady = null;

  function draw() {
    // Only waiter-confirmed lines carry a kot status, so nothing unconfirmed can appear.
    const orders = Store.db().orders.filter(o => o.state === 'accepted');
    const tickets = orders.flatMap(o => FLOW.map(st => ({ o, st, lines: Store.liveLines(o).filter(l => l.section === section && l.kot === st) })))
      .filter(t => t.lines.length);
    const fresh = tickets.filter(t => t.st === 'new').length;
    if (seen !== null && fresh > seen) beep();
    seen = fresh;
    const ready = tickets.filter(t => t.st === 'ready').length;
    if (seenReady !== null && ready > seenReady) beep('ping');
    seenReady = ready;

    $('#board').innerHTML = FLOW.map(st => {
      let list = tickets.filter(t => t.st === st);
      if (st === 'served') list = list.slice(-6).reverse();
      return `<div class="col-12 col-md-6 col-xl"><div class="col-status"><h3 class="h5 text-uppercase text-gold">${st} (${list.length})</h3>
        ${list.map(({ o, lines }) => `<div class="card ticket mb-3"><div class="card-body p-3">
          <div class="d-flex justify-content-between"><span class="tno">T ${esc(o.tableNo)}</span><span class="text-end"><strong>${o.no}</strong><br><small>${time(o.createdAt)} · ${Math.round((Date.now() - o.createdAt) / 60000)} min</small></span></div>
          ${lines.map(l => `<div class="border-top py-2"><strong>${l.qty} × ${esc(l.name)}</strong>
              ${section === 'bar' ? `<div>${l.brand ? esc(l.brand) + ' · ' : ''}${esc(l.size)}</div>` : ''}
              ${lineExtras(l) ? `<div class="note">${lineExtras(l)}</div>` : ''}</div>`).join('')}
          ${o.waiterNote ? `<div class="note mb-2"><i class="bi bi-chat-left-text"></i> ${esc(o.waiterNote)}</div>` : ''}
          ${NEXT[st] ? `<button class="btn btn-lg w-100 ${st === 'preparing' ? 'btn-success' : 'btn-teal'}" data-act="next" data-id="${o.id}" data-st="${st}">${NEXT[st]}</button>` : ''}
        </div></div>`).join('')}</div></div>`;
    }).join('');
  }

  actions({
    next: (id, el) => attempt(() => Store.call('next', { id, station, from: el.dataset.st }))
  });

  document.body.classList.add('kds');
  Store.onChange(draw);
  setInterval(draw, 20000);
  draw();
});
