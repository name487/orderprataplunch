/* Menu management: dishes, drinks, photos, sizes, customisations. */
Store.start(async () => {
  staffPage('admin-menu', 'Menu Management');
  let photos = [];
  const PAGE_SIZE = 75;
  let page = 1;

  const catName = (d, id) => d.categories.find(c => c.id === id)?.name || '—';
  const list = v => v.split(',').map(s => s.trim()).filter(Boolean);

  function draw() {
    const d = Store.db();
    const q = $('#q').value.toLowerCase(), sec = $('#fSection').value;
    const items = d.items.filter(i => (!sec || i.section === sec) && (i.name + ' ' + catName(d, i.cat)).toLowerCase().includes(q));
    const pages = Math.max(1, Math.ceil(items.length / PAGE_SIZE));
    page = Math.min(page, pages);                       // e.g. after a search or a delete shortens the list
    const from = (page - 1) * PAGE_SIZE;
    const shown = items.slice(from, from + PAGE_SIZE);
    $('#count').textContent = items.length ? `Showing ${from + 1}–${from + shown.length} of ${items.length} item(s)` : 'No items found.';
    drawPager(pages);
    $('#rows').innerHTML = shown.map(i => `<tr>
      <td>${i.photos[0] ? `<img src="${esc(i.photos[0])}" width="56" height="42" class="rounded object-fit-cover" alt="">` : '<i class="bi bi-image text-muted"></i>'}</td>
      <td><span class="${i.veg ? 'veg' : 'nonveg'} me-1"></span>${esc(i.name)}${i.best ? ' <span class="tag tag-best">Best</span>' : ''}${i.chef ? ' <span class="tag tag-chef">Chef</span>' : ''}</td>
      <td>${esc(catName(d, i.cat))}</td>
      <td>${i.sizes.map(s => money(s.price)).join(' / ')}</td>
      <td><div class="form-check form-switch"><input class="form-check-input avail" type="checkbox" data-item="${i.id}" ${i.available ? 'checked' : ''} aria-label="Available"></div></td>
      <td class="text-nowrap"><button class="btn btn-sm btn-outline-teal" data-act="edit" data-id="${i.id}"><i class="bi bi-pencil"></i></button>
        <button class="btn btn-sm btn-outline-danger" data-act="del" data-id="${i.id}"><i class="bi bi-trash"></i></button></td></tr>`).join('');
  }

  /* Page buttons under the table: « Previous 1 2 3 … Next » */
  function drawPager(pages) {
    const button = (n, label, current = false, disabled = false) => `<button type="button" class="btn btn-sm ${current ? 'btn-teal' : 'btn-outline-teal'}"
      data-act="page" data-id="${n}" ${disabled ? 'disabled' : ''} ${current ? 'aria-current="page"' : ''}>${label}</button>`;
    $('#pager').innerHTML = pages < 2 ? '' : `<div class="d-flex flex-wrap gap-1 justify-content-center">
      ${button(page - 1, '« Previous', false, page === 1)}
      ${Array.from({ length: pages }, (_, n) => button(n + 1, n + 1, n + 1 === page)).join('')}
      ${button(page + 1, 'Next »', false, page === pages)}</div>`;
  }

  const drawPhotos = () => {
    $('#photoList').innerHTML = photos.map((p, n) => `<div class="position-relative"><img src="${esc(p)}" width="90" height="68" class="rounded object-fit-cover" alt="">
      <button type="button" class="btn btn-sm btn-danger position-absolute top-0 end-0 py-0 px-1" data-act="delPhoto" data-id="${n}">×</button>
      ${n ? `<button type="button" class="btn btn-sm btn-light position-absolute bottom-0 start-0 py-0 px-1" data-act="mainPhoto" data-id="${n}" title="Make main">★</button>` : ''}</div>`).join('') || '<small class="text-muted">No photos. The first photo is the main one.</small>';
  };

  /* Shrink uploads so they fit in browser storage. */
  const resize = file => new Promise((ok, fail) => {
    const img = new Image();
    img.onload = () => {
      const k = Math.min(1, 800 / img.width), c = document.createElement('canvas');
      c.width = img.width * k; c.height = img.height * k;
      c.getContext('2d').drawImage(img, 0, 0, c.width, c.height);
      URL.revokeObjectURL(img.src);
      ok(c.toDataURL('image/jpeg', .75));
    };
    img.onerror = () => fail(new Error('Not a readable image'));
    img.src = URL.createObjectURL(file);
  });

  function form(id) {
    const d = Store.db();
    const i = d.items.find(x => x.id === id) || { section: 'food', cat: '', name: '', brand: '', veg: true, sizes: [{ label: 'Regular', price: '' }], desc: '', ingredients: '', prep: '', style: '', serving: '', spice: 0, spiceOptions: [], custom: [], photos: [], best: false, chef: false, available: true, alcohol: false, minAge: 0 };
    photos = [...i.photos];
    const input = (name, label, value, col = 6) => `<div class="col-md-${col}"><label class="form-label small mb-0">${label}</label><input class="form-control" name="${name}" value="${esc(value)}"></div>`;
    const area = (name, label, value) => `<div class="col-12"><label class="form-label small mb-0">${label}</label><textarea class="form-control" name="${name}" rows="2">${esc(value)}</textarea></div>`;
    const check = (name, label, on) => `<div class="form-check form-check-inline"><input class="form-check-input" type="checkbox" name="${name}" id="c_${name}" ${on ? 'checked' : ''}><label class="form-check-label" for="c_${name}">${label}</label></div>`;
    const sizes = i.sizes.map(s => `${s.label}:${s.price === null ? 'APC' : s.price}`).join(', ');
    modal(id ? 'Edit item' : 'Add item', `<form id="itemForm" class="row g-2">
        ${input('name', 'Name', i.name)}
        <div class="col-md-6"><label class="form-label small mb-0">Category</label><select class="form-select" name="cat">${['food','bar'].map(s => `<optgroup label="${s === 'food' ? 'Food Menu' : 'Bar & Beverage'}">${d.categories.filter(c => c.section === s).sort((a, b) => a.order - b.order).map(c => `<option value="${c.id}" ${c.id === i.cat ? 'selected' : ''}>${esc(c.name)}</option>`).join('')}</optgroup>`).join('')}</select></div>
        ${input('sizes', 'Serving sizes and prices (Label:Price, …; APC = as per catch)', sizes, 12)}
        ${input('brand', 'Brand (beverages)', i.brand)}${input('serving', 'Serving size description', i.serving)}
        ${area('desc', 'Description', i.desc)}${area('ingredients', 'Ingredients', i.ingredients)}${area('prep', 'Preparation method', i.prep)}
        ${input('style', 'Cooking style', i.style)}
        <div class="col-md-6"><label class="form-label small mb-0">Spice level</label><select class="form-select" name="spice">${['None','Mild','Medium','Hot'].map((t, n) => `<option value="${n}" ${n === i.spice ? 'selected' : ''}>${t}</option>`).join('')}</select></div>
        ${input('spiceOptions', 'Spice choices (comma separated)', i.spiceOptions.join(', '), 12)}
        ${input('custom', 'Customisation options (comma separated)', i.custom.join(', '), 12)}
        <div class="col-12">${check('veg', 'Vegetarian', i.veg)}${check('best', 'Bestseller', i.best)}${check('chef', "Chef's Special", i.chef)}${check('available', 'Available', i.available)}${check('alcohol', 'Contains alcohol', i.alcohol)}</div>
        ${input('minAge', 'Minimum age (alcohol)', i.minAge || '')}
        <div class="col-12"><label class="form-label small mb-0">Photos (Width: 404px, Height: 246px)</label><input type="file" class="form-control" id="upload" accept="image/*" multiple><div id="photoList" class="d-flex flex-wrap gap-2 mt-2"></div></div>
      </form>`, `<button class="btn btn-red" data-act="save" data-id="${id || ''}">Save</button>`, 'modal-lg');
    drawPhotos();
    $('#upload').onchange = async e => {
      for (const f of e.target.files) {
        try { photos.push(await resize(f)); } catch (err) { toast(err.message, 'danger'); }
      }
      e.target.value = ''; drawPhotos();
    };
  }

  actions({
    page: n => { page = Number(n); draw(); $('#count').scrollIntoView({ behavior: 'smooth', block: 'start' }); },
    add: () => form(),
    edit: form,
    delPhoto: n => { photos.splice(n, 1); drawPhotos(); },
    mainPhoto: n => { photos.unshift(...photos.splice(n, 1)); drawPhotos(); },
    save: async id => {
      const f = new FormData($('#itemForm'));
      const sizes = list(f.get('sizes')).map(s => {
        const [label, p = ''] = s.split(':').map(x => x.trim());
        return { label, price: /^apc$/i.test(p) ? null : Number(p) || 0 };
      });
      const item = Object.fromEntries(['name','cat','brand','serving','desc','ingredients','prep','style','spice','minAge'].map(k => [k, f.get(k)]));
      ['veg','best','chef','available','alcohol'].forEach(k => item[k] = f.has(k));
      Object.assign(item, { sizes, spiceOptions: list(f.get('spiceOptions')), custom: list(f.get('custom')), photos });
      if (await attempt(() => Store.call('itemSave', { id: id || '', item }), 'Saved')) closeModal();
    },
    del: id => { if (confirm('Delete this item? Past orders keep their record.')) attempt(() => Store.call('itemDelete', { id })); }
  });

  document.addEventListener('change', e => {
    if (e.target.classList.contains('avail')) attempt(() => Store.call('itemAvailable', { id: e.target.dataset.item, available: e.target.checked }));
  });
  $('#q').oninput = () => { page = 1; draw(); };
  $('#fSection').onchange = () => { page = 1; draw(); };
  Store.onChange(draw);
  draw();
});
