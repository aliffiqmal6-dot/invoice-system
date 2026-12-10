/* Sistem Invois — aplikasi satu halaman, data disimpan dalam localStorage. */
(function () {
  'use strict';

  const STORAGE_KEY = 'invoice-system-v1';
  const app = document.getElementById('app');

  // ---------- Data ----------
  const defaultData = () => ({
    settings: {
      companyName: 'Syarikat Anda Sdn Bhd',
      companyAddress: 'No. 1, Jalan Contoh\n50000 Kuala Lumpur',
      companyPhone: '',
      companyEmail: '',
      companyRegNo: '',
      bankDetails: 'Maybank\nNo. Akaun: 0000 0000 0000\nNama: Syarikat Anda Sdn Bhd',
      currency: 'RM',
      invoicePrefix: 'INV',
      defaultTax: 0,
      defaultDueDays: 14,
      defaultNotes: 'Terima kasih atas urusan anda.'
    },
    clients: [],
    invoices: [],
    counter: 0
  });

  let db = load();

  function load() {
    try {
      const raw = localStorage.getItem(STORAGE_KEY);
      if (!raw) return defaultData();
      const parsed = JSON.parse(raw);
      const base = defaultData();
      return {
        ...base,
        ...parsed,
        settings: { ...base.settings, ...(parsed.settings || {}) }
      };
    } catch (e) {
      console.error('Gagal baca data', e);
      return defaultData();
    }
  }

  function save() {
    localStorage.setItem(STORAGE_KEY, JSON.stringify(db));
  }

  const uid = () => Date.now().toString(36) + Math.random().toString(36).slice(2, 8);

  // ---------- Helpers ----------
  function esc(value) {
    return String(value ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function money(n) {
    const v = Number(n) || 0;
    return db.settings.currency + ' ' + v.toLocaleString('en-MY', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  }

  function round2(n) {
    return Math.round((Number(n) || 0) * 100) / 100;
  }

  function todayISO() {
    const d = new Date();
    d.setMinutes(d.getMinutes() - d.getTimezoneOffset());
    return d.toISOString().slice(0, 10);
  }

  function addDays(iso, days) {
    const d = new Date(iso + 'T00:00:00');
    d.setDate(d.getDate() + Number(days || 0));
    d.setMinutes(d.getMinutes() - d.getTimezoneOffset());
    return d.toISOString().slice(0, 10);
  }

  function fmtDate(iso) {
    if (!iso) return '-';
    const d = new Date(iso + 'T00:00:00');
    return d.toLocaleDateString('ms-MY', { day: '2-digit', month: 'short', year: 'numeric' });
  }

  function toast(msg) {
    const el = document.getElementById('toast');
    el.textContent = msg;
    el.classList.add('show');
    clearTimeout(toast._t);
    toast._t = setTimeout(() => el.classList.remove('show'), 2200);
  }

  function calc(inv) {
    const subtotal = round2((inv.items || []).reduce((s, it) => s + (Number(it.qty) || 0) * (Number(it.price) || 0), 0));
    const discount = round2(subtotal * (Number(inv.discount) || 0) / 100);
    const taxable = subtotal - discount;
    const tax = round2(taxable * (Number(inv.tax) || 0) / 100);
    const total = round2(taxable + tax);
    return { subtotal, discount, tax, total };
  }

  // Status sebenar: invois "sent" yang lepas tarikh akhir dikira tertunggak.
  function statusOf(inv) {
    if (inv.status === 'sent' && inv.dueDate && inv.dueDate < todayISO()) return 'overdue';
    return inv.status;
  }

  const STATUS_LABEL = { draft: 'Draf', sent: 'Dihantar', paid: 'Dibayar', overdue: 'Tertunggak' };

  function badge(inv) {
    const s = statusOf(inv);
    return `<span class="badge ${s}">${STATUS_LABEL[s]}</span>`;
  }

  function clientById(id) {
    return db.clients.find(c => c.id === id);
  }

  function nextInvoiceNo() {
    const year = new Date().getFullYear();
    return `${db.settings.invoicePrefix}-${year}-${String(db.counter + 1).padStart(4, '0')}`;
  }

  // ---------- Router ----------
  const routes = {
    dashboard: renderDashboard,
    invoices: renderInvoices,
    invoice: renderInvoiceView,
    edit: renderInvoiceEdit,
    new: renderInvoiceEdit,
    clients: renderClients,
    settings: renderSettings
  };

  function router() {
    const [, page = 'dashboard', param] = location.hash.split('/');
    const fn = routes[page] || renderDashboard;
    document.querySelectorAll('[data-nav]').forEach(a => {
      const nav = a.dataset.nav;
      const active = nav === page || (nav === 'invoices' && ['invoice', 'edit', 'new'].includes(page));
      a.classList.toggle('active', active);
    });
    document.getElementById('brandName').textContent = db.settings.companyName || 'Sistem Invois';
    fn(param);
    window.scrollTo(0, 0);
  }

  window.addEventListener('hashchange', router);

  // ---------- Dashboard ----------
  function renderDashboard() {
    const totals = { all: 0, paid: 0, outstanding: 0, overdue: 0 };
    const counts = { all: 0, paid: 0, outstanding: 0, overdue: 0 };
    db.invoices.forEach(inv => {
      if (inv.status === 'draft') return;
      const t = calc(inv).total;
      const s = statusOf(inv);
      totals.all += t; counts.all++;
      if (s === 'paid') { totals.paid += t; counts.paid++; }
      else { totals.outstanding += t; counts.outstanding++; }
      if (s === 'overdue') { totals.overdue += t; counts.overdue++; }
    });

    const recent = [...db.invoices].sort((a, b) => (b.createdAt || 0) - (a.createdAt || 0)).slice(0, 5);

    app.innerHTML = `
      <div class="page-head">
        <h1>Dashboard</h1>
        <a class="btn primary" href="#/new">+ Invois Baru</a>
      </div>
      <div class="stats">
        <div class="stat"><div class="label">Jumlah Dibilkan</div><div class="value">${money(totals.all)}</div><div class="sub">${counts.all} invois (tidak termasuk draf)</div></div>
        <div class="stat"><div class="label">Sudah Dibayar</div><div class="value" style="color:var(--green)">${money(totals.paid)}</div><div class="sub">${counts.paid} invois</div></div>
        <div class="stat"><div class="label">Belum Dibayar</div><div class="value" style="color:var(--amber)">${money(totals.outstanding)}</div><div class="sub">${counts.outstanding} invois</div></div>
        <div class="stat"><div class="label">Tertunggak</div><div class="value" style="color:var(--red)">${money(totals.overdue)}</div><div class="sub">${counts.overdue} invois lepas tarikh akhir</div></div>
      </div>
      <div class="card">
        <h2>Invois Terkini</h2>
        ${invoiceTable(recent, false)}
      </div>`;
  }

  function invoiceTable(list, withActions) {
    if (!list.length) {
      return `<div class="empty">Tiada invois lagi. <a href="#/new">Cipta invois pertama</a>.</div>`;
    }
    return `
      <div class="table-wrap"><table>
        <thead><tr>
          <th>No. Invois</th><th>Pelanggan</th><th>Tarikh</th><th>Tarikh Akhir</th>
          <th class="num">Jumlah</th><th>Status</th>${withActions ? '<th></th>' : ''}
        </tr></thead>
        <tbody>
          ${list.map(inv => {
            const c = clientById(inv.clientId);
            return `<tr>
              <td><a href="#/invoice/${inv.id}"><strong>${esc(inv.number)}</strong></a></td>
              <td>${esc(c ? c.name : '(pelanggan dipadam)')}</td>
              <td>${fmtDate(inv.date)}</td>
              <td>${fmtDate(inv.dueDate)}</td>
              <td class="num">${money(calc(inv).total)}</td>
              <td>${badge(inv)}</td>
              ${withActions ? `<td class="num"><div class="actions" style="justify-content:flex-end">
                <a class="btn sm" href="#/invoice/${inv.id}">Lihat</a>
                <a class="btn sm" href="#/edit/${inv.id}">Edit</a>
                <button class="btn sm" data-dup="${inv.id}">Salin</button>
                <button class="btn sm danger" data-del="${inv.id}">Padam</button>
              </div></td>` : ''}
            </tr>`;
          }).join('')}
        </tbody>
      </table></div>`;
  }

  // ---------- Invoice list ----------
  function renderInvoices() {
    app.innerHTML = `
      <div class="page-head">
        <h1>Invois</h1>
        <a class="btn primary" href="#/new">+ Invois Baru</a>
      </div>
      <div class="card">
        <div class="filters">
          <input id="q" type="search" placeholder="Cari no. invois / pelanggan...">
          <select id="st">
            <option value="">Semua status</option>
            <option value="draft">Draf</option>
            <option value="sent">Dihantar</option>
            <option value="overdue">Tertunggak</option>
            <option value="paid">Dibayar</option>
          </select>
        </div>
        <div id="list"></div>
      </div>`;

    const q = document.getElementById('q');
    const st = document.getElementById('st');
    const list = document.getElementById('list');

    function draw() {
      const term = q.value.trim().toLowerCase();
      const status = st.value;
      const rows = [...db.invoices]
        .sort((a, b) => (b.createdAt || 0) - (a.createdAt || 0))
        .filter(inv => {
          const c = clientById(inv.clientId);
          const hay = (inv.number + ' ' + (c ? c.name : '')).toLowerCase();
          return (!term || hay.includes(term)) && (!status || statusOf(inv) === status);
        });
      list.innerHTML = invoiceTable(rows, true);
    }

    q.addEventListener('input', draw);
    st.addEventListener('change', draw);
    list.addEventListener('click', e => {
      const del = e.target.closest('[data-del]');
      const dup = e.target.closest('[data-dup]');
      if (del) {
        const inv = db.invoices.find(i => i.id === del.dataset.del);
        if (inv && confirm(`Padam invois ${inv.number}?`)) {
          db.invoices = db.invoices.filter(i => i.id !== inv.id);
          save(); draw(); toast('Invois dipadam');
        }
      }
      if (dup) {
        const copy = duplicateInvoice(dup.dataset.dup);
        if (copy) location.hash = '#/edit/' + copy.id;
      }
    });
    draw();
  }

  function duplicateInvoice(id) {
    const src = db.invoices.find(i => i.id === id);
    if (!src) return null;
    const copy = JSON.parse(JSON.stringify(src));
    copy.id = uid();
    copy.number = nextInvoiceNo();
    db.counter++;
    copy.status = 'draft';
    copy.date = todayISO();
    copy.dueDate = addDays(copy.date, db.settings.defaultDueDays);
    copy.createdAt = Date.now();
    copy.paidAt = null;
    db.invoices.push(copy);
    save();
    toast('Invois disalin sebagai ' + copy.number);
    return copy;
  }

  // ---------- Invoice editor ----------
  function renderInvoiceEdit(id) {
    const existing = id ? db.invoices.find(i => i.id === id) : null;
    if (id && !existing) { app.innerHTML = notFound(); return; }

    const s = db.settings;
    const inv = existing ? JSON.parse(JSON.stringify(existing)) : {
      id: null,
      number: nextInvoiceNo(),
      clientId: db.clients[0] ? db.clients[0].id : '',
      date: todayISO(),
      dueDate: addDays(todayISO(), s.defaultDueDays),
      items: [{ desc: '', qty: 1, price: 0 }],
      discount: 0,
      tax: s.defaultTax,
      notes: s.defaultNotes,
      status: 'draft'
    };

    app.innerHTML = `
      <div class="page-head">
        <h1>${existing ? 'Edit Invois ' + esc(inv.number) : 'Invois Baru'}</h1>
        <div class="actions">
          <a class="btn" href="${existing ? '#/invoice/' + inv.id : '#/invoices'}">Batal</a>
          <button class="btn primary" id="saveBtn">Simpan</button>
        </div>
      </div>

      <div class="card">
        <div class="grid-3">
          <div class="field"><label>No. Invois</label><input id="f-number" value="${esc(inv.number)}"></div>
          <div class="field"><label>Tarikh</label><input id="f-date" type="date" value="${esc(inv.date)}"></div>
          <div class="field"><label>Tarikh Akhir Bayaran</label><input id="f-due" type="date" value="${esc(inv.dueDate)}"></div>
        </div>
        <div class="grid-2">
          <div class="field">
            <label>Pelanggan</label>
            <div style="display:flex;gap:8px">
              <select id="f-client">
                <option value="">— Pilih pelanggan —</option>
                ${db.clients.map(c => `<option value="${c.id}" ${c.id === inv.clientId ? 'selected' : ''}>${esc(c.name)}</option>`).join('')}
              </select>
              <button class="btn" id="quickClient" type="button" title="Tambah pelanggan baru">+</button>
            </div>
          </div>
          <div class="field">
            <label>Status</label>
            <select id="f-status">
              ${['draft', 'sent', 'paid'].map(k => `<option value="${k}" ${inv.status === k ? 'selected' : ''}>${STATUS_LABEL[k]}</option>`).join('')}
            </select>
          </div>
        </div>
      </div>

      <div class="card">
        <h2>Item</h2>
        <div class="table-wrap"><table class="items-table">
          <thead><tr><th style="width:52%">Keterangan</th><th class="num" style="width:12%">Kuantiti</th><th class="num" style="width:16%">Harga Seunit</th><th class="num" style="width:15%">Jumlah</th><th></th></tr></thead>
          <tbody id="items"></tbody>
        </table></div>
        <button class="btn" id="addItem" type="button" style="margin-top:10px">+ Tambah Item</button>

        <div class="totals" style="margin-top:20px">
          <div class="row"><span>Subjumlah</span><span id="t-sub"></span></div>
          <div class="row"><span>Diskaun (%) <input id="f-discount" type="number" min="0" max="100" step="0.01" value="${esc(inv.discount)}"></span><span id="t-disc"></span></div>
          <div class="row"><span>Cukai / SST (%) <input id="f-tax" type="number" min="0" max="100" step="0.01" value="${esc(inv.tax)}"></span><span id="t-tax"></span></div>
          <div class="row grand"><span>Jumlah Besar</span><span id="t-total"></span></div>
        </div>
      </div>

      <div class="card">
        <div class="field"><label>Nota / Terma</label><textarea id="f-notes">${esc(inv.notes)}</textarea></div>
      </div>`;

    const itemsEl = document.getElementById('items');

    function drawItems() {
      itemsEl.innerHTML = inv.items.map((it, i) => `
        <tr data-i="${i}">
          <td><input data-k="desc" value="${esc(it.desc)}" placeholder="Contoh: Servis rekaan grafik"></td>
          <td><input data-k="qty" type="number" min="0" step="any" value="${esc(it.qty)}" style="text-align:right"></td>
          <td><input data-k="price" type="number" min="0" step="0.01" value="${esc(it.price)}" style="text-align:right"></td>
          <td class="num" data-line>${money((Number(it.qty) || 0) * (Number(it.price) || 0))}</td>
          <td class="num"><button class="btn sm danger" data-rm="${i}" type="button" title="Buang">✕</button></td>
        </tr>`).join('');
      drawTotals();
    }

    function drawTotals() {
      inv.discount = Number(document.getElementById('f-discount').value) || 0;
      inv.tax = Number(document.getElementById('f-tax').value) || 0;
      const t = calc(inv);
      document.getElementById('t-sub').textContent = money(t.subtotal);
      document.getElementById('t-disc').textContent = '- ' + money(t.discount);
      document.getElementById('t-tax').textContent = money(t.tax);
      document.getElementById('t-total').textContent = money(t.total);
    }

    itemsEl.addEventListener('input', e => {
      const tr = e.target.closest('tr');
      const k = e.target.dataset.k;
      if (!tr || !k) return;
      const it = inv.items[Number(tr.dataset.i)];
      it[k] = k === 'desc' ? e.target.value : e.target.value;
      tr.querySelector('[data-line]').textContent = money((Number(it.qty) || 0) * (Number(it.price) || 0));
      drawTotals();
    });

    itemsEl.addEventListener('click', e => {
      const rm = e.target.closest('[data-rm]');
      if (!rm) return;
      inv.items.splice(Number(rm.dataset.rm), 1);
      if (!inv.items.length) inv.items.push({ desc: '', qty: 1, price: 0 });
      drawItems();
    });

    document.getElementById('addItem').addEventListener('click', () => {
      inv.items.push({ desc: '', qty: 1, price: 0 });
      drawItems();
      const inputs = itemsEl.querySelectorAll('input[data-k="desc"]');
      inputs[inputs.length - 1].focus();
    });

    document.getElementById('f-discount').addEventListener('input', drawTotals);
    document.getElementById('f-tax').addEventListener('input', drawTotals);

    document.getElementById('f-date').addEventListener('change', e => {
      if (!existing && e.target.value) {
        document.getElementById('f-due').value = addDays(e.target.value, s.defaultDueDays);
      }
    });

    document.getElementById('quickClient').addEventListener('click', () => {
      const name = prompt('Nama pelanggan baru:');
      if (!name || !name.trim()) return;
      const c = { id: uid(), name: name.trim(), email: '', phone: '', address: '' };
      db.clients.push(c);
      save();
      const sel = document.getElementById('f-client');
      sel.insertAdjacentHTML('beforeend', `<option value="${c.id}">${esc(c.name)}</option>`);
      sel.value = c.id;
      toast('Pelanggan ditambah — lengkapkan butiran di tab Pelanggan');
    });

    document.getElementById('saveBtn').addEventListener('click', () => {
      inv.number = document.getElementById('f-number').value.trim();
      inv.date = document.getElementById('f-date').value;
      inv.dueDate = document.getElementById('f-due').value;
      inv.clientId = document.getElementById('f-client').value;
      inv.status = document.getElementById('f-status').value;
      inv.notes = document.getElementById('f-notes').value;
      inv.items = inv.items
        .filter(it => String(it.desc).trim() || Number(it.price))
        .map(it => ({ desc: String(it.desc).trim(), qty: Number(it.qty) || 0, price: Number(it.price) || 0 }));

      if (!inv.number) return toast('No. invois diperlukan');
      if (!inv.clientId) return toast('Sila pilih pelanggan');
      if (!inv.date) return toast('Sila isi tarikh invois');
      if (!inv.items.length) return toast('Tambah sekurang-kurangnya satu item');
      if (db.invoices.some(i => i.number === inv.number && i.id !== inv.id)) return toast('No. invois sudah digunakan');

      if (inv.status === 'paid' && !inv.paidAt) inv.paidAt = todayISO();
      if (inv.status !== 'paid') inv.paidAt = null;

      if (existing) {
        Object.assign(existing, inv, { updatedAt: Date.now() });
      } else {
        inv.id = uid();
        inv.createdAt = Date.now();
        db.invoices.push(inv);
        db.counter++;
      }
      save();
      toast('Invois disimpan');
      location.hash = '#/invoice/' + inv.id;
    });

    drawItems();
  }

  // ---------- Invoice view / print ----------
  function renderInvoiceView(id) {
    const inv = db.invoices.find(i => i.id === id);
    if (!inv) { app.innerHTML = notFound(); return; }
    const s = db.settings;
    const c = clientById(inv.clientId) || { name: '(pelanggan dipadam)' };
    const t = calc(inv);
    const st = statusOf(inv);

    app.innerHTML = `
      <div class="page-head no-print">
        <h1>${esc(inv.number)} ${badge(inv)}</h1>
        <div class="actions">
          <a class="btn" href="#/invoices">← Kembali</a>
          <a class="btn" href="#/edit/${inv.id}">Edit</a>
          ${inv.status === 'draft' ? `<button class="btn" data-status="sent">Tanda Dihantar</button>` : ''}
          ${inv.status !== 'paid' ? `<button class="btn" data-status="paid">Tanda Dibayar</button>` : `<button class="btn" data-status="sent">Batal Bayaran</button>`}
          <button class="btn" id="dupBtn">Salin</button>
          <button class="btn primary" onclick="window.print()">Cetak / PDF</button>
        </div>
      </div>

      <div class="invoice-doc">
        <div class="doc-head">
          <div>
            <h2>${esc(s.companyName)}</h2>
            ${s.companyRegNo ? `<div class="muted">${esc(s.companyRegNo)}</div>` : ''}
            <div class="pre">${esc(s.companyAddress)}</div>
            ${s.companyPhone ? `<div>Tel: ${esc(s.companyPhone)}</div>` : ''}
            ${s.companyEmail ? `<div>${esc(s.companyEmail)}</div>` : ''}
          </div>
          <div class="doc-title">
            <div class="big">INVOIS</div>
            <div><strong>${esc(inv.number)}</strong></div>
            ${st === 'paid' ? `<div style="color:var(--green);font-weight:700;margin-top:6px">DIBAYAR${inv.paidAt ? ' · ' + fmtDate(inv.paidAt) : ''}</div>` : ''}
          </div>
        </div>

        <div class="doc-meta">
          <div class="block">
            <h4>Dibilkan Kepada</h4>
            <div><strong>${esc(c.name)}</strong></div>
            ${c.address ? `<div class="pre">${esc(c.address)}</div>` : ''}
            ${c.phone ? `<div>Tel: ${esc(c.phone)}</div>` : ''}
            ${c.email ? `<div>${esc(c.email)}</div>` : ''}
          </div>
          <div class="block" style="text-align:right">
            <h4>Tarikh Invois</h4><div>${fmtDate(inv.date)}</div>
            <h4 style="margin-top:10px">Tarikh Akhir</h4><div>${fmtDate(inv.dueDate)}</div>
          </div>
        </div>

        <div class="table-wrap"><table>
          <thead><tr><th>#</th><th>Keterangan</th><th class="num">Kuantiti</th><th class="num">Harga Seunit</th><th class="num">Jumlah</th></tr></thead>
          <tbody>
            ${inv.items.map((it, i) => `<tr>
              <td>${i + 1}</td>
              <td>${esc(it.desc)}</td>
              <td class="num">${esc(it.qty)}</td>
              <td class="num">${money(it.price)}</td>
              <td class="num">${money(it.qty * it.price)}</td>
            </tr>`).join('')}
          </tbody>
        </table></div>

        <div class="totals" style="margin-top:16px">
          <div class="row"><span>Subjumlah</span><span>${money(t.subtotal)}</span></div>
          ${inv.discount ? `<div class="row"><span>Diskaun (${esc(inv.discount)}%)</span><span>- ${money(t.discount)}</span></div>` : ''}
          ${inv.tax ? `<div class="row"><span>Cukai / SST (${esc(inv.tax)}%)</span><span>${money(t.tax)}</span></div>` : ''}
          <div class="row grand"><span>Jumlah Besar</span><span>${money(t.total)}</span></div>
        </div>

        <div class="doc-foot">
          <div>${s.bankDetails ? `<h4>Maklumat Pembayaran</h4><div class="pre">${esc(s.bankDetails)}</div>` : ''}</div>
          <div>${inv.notes ? `<h4>Nota</h4><div class="pre">${esc(inv.notes)}</div>` : ''}</div>
        </div>
      </div>`;

    app.querySelectorAll('[data-status]').forEach(btn => btn.addEventListener('click', () => {
      inv.status = btn.dataset.status;
      inv.paidAt = inv.status === 'paid' ? todayISO() : null;
      inv.updatedAt = Date.now();
      save();
      toast('Status dikemas kini: ' + STATUS_LABEL[inv.status]);
      renderInvoiceView(id);
    }));

    document.getElementById('dupBtn').addEventListener('click', () => {
      const copy = duplicateInvoice(inv.id);
      if (copy) location.hash = '#/edit/' + copy.id;
    });
  }

  // ---------- Clients ----------
  function renderClients() {
    app.innerHTML = `
      <div class="page-head"><h1>Pelanggan</h1></div>
      <div class="card">
        <h2 id="formTitle">Tambah Pelanggan</h2>
        <form id="clientForm">
          <input type="hidden" id="c-id">
          <div class="grid-3">
            <div class="field"><label>Nama *</label><input id="c-name" required></div>
            <div class="field"><label>E-mel</label><input id="c-email" type="email"></div>
            <div class="field"><label>Telefon</label><input id="c-phone"></div>
          </div>
          <div class="field"><label>Alamat</label><textarea id="c-address"></textarea></div>
          <div class="actions">
            <button class="btn primary" type="submit">Simpan</button>
            <button class="btn" type="button" id="c-reset">Kosongkan</button>
          </div>
        </form>
      </div>
      <div class="card"><div id="clientList"></div></div>`;

    const form = document.getElementById('clientForm');
    const f = k => document.getElementById('c-' + k);

    function resetForm() {
      form.reset();
      f('id').value = '';
      document.getElementById('formTitle').textContent = 'Tambah Pelanggan';
    }

    function draw() {
      const el = document.getElementById('clientList');
      if (!db.clients.length) { el.innerHTML = '<div class="empty">Tiada pelanggan lagi.</div>'; return; }
      el.innerHTML = `<div class="table-wrap"><table>
        <thead><tr><th>Nama</th><th>E-mel</th><th>Telefon</th><th class="num">Invois</th><th class="num">Belum Dibayar</th><th></th></tr></thead>
        <tbody>${db.clients.map(c => {
          const invs = db.invoices.filter(i => i.clientId === c.id);
          const owed = invs.filter(i => i.status === 'sent').reduce((s, i) => s + calc(i).total, 0);
          return `<tr>
            <td><strong>${esc(c.name)}</strong></td>
            <td>${esc(c.email) || '-'}</td>
            <td>${esc(c.phone) || '-'}</td>
            <td class="num">${invs.length}</td>
            <td class="num">${money(owed)}</td>
            <td class="num"><div class="actions" style="justify-content:flex-end">
              <button class="btn sm" data-edit="${c.id}">Edit</button>
              <button class="btn sm danger" data-del="${c.id}">Padam</button>
            </div></td>
          </tr>`;
        }).join('')}</tbody></table></div>`;
    }

    form.addEventListener('submit', e => {
      e.preventDefault();
      const data = {
        name: f('name').value.trim(),
        email: f('email').value.trim(),
        phone: f('phone').value.trim(),
        address: f('address').value.trim()
      };
      if (!data.name) return toast('Nama diperlukan');
      const id = f('id').value;
      if (id) {
        Object.assign(clientById(id), data);
        toast('Pelanggan dikemas kini');
      } else {
        db.clients.push({ id: uid(), ...data });
        toast('Pelanggan ditambah');
      }
      save(); resetForm(); draw();
    });

    document.getElementById('c-reset').addEventListener('click', resetForm);

    document.getElementById('clientList').addEventListener('click', e => {
      const ed = e.target.closest('[data-edit]');
      const del = e.target.closest('[data-del]');
      if (ed) {
        const c = clientById(ed.dataset.edit);
        f('id').value = c.id; f('name').value = c.name; f('email').value = c.email || '';
        f('phone').value = c.phone || ''; f('address').value = c.address || '';
        document.getElementById('formTitle').textContent = 'Edit Pelanggan';
        window.scrollTo({ top: 0, behavior: 'smooth' });
      }
      if (del) {
        const c = clientById(del.dataset.del);
        const used = db.invoices.some(i => i.clientId === c.id);
        if (used) return toast('Pelanggan ini ada invois — tidak boleh dipadam');
        if (confirm(`Padam pelanggan ${c.name}?`)) {
          db.clients = db.clients.filter(x => x.id !== c.id);
          save(); draw(); toast('Pelanggan dipadam');
        }
      }
    });

    draw();
  }

  // ---------- Settings ----------
  function renderSettings() {
    const s = db.settings;
    const field = (k, label, type = 'text') =>
      `<div class="field"><label>${label}</label><input id="s-${k}" type="${type}" value="${esc(s[k])}"></div>`;
    const area = (k, label) =>
      `<div class="field"><label>${label}</label><textarea id="s-${k}">${esc(s[k])}</textarea></div>`;

    app.innerHTML = `
      <div class="page-head"><h1>Tetapan</h1><button class="btn primary" id="saveSettings">Simpan Tetapan</button></div>
      <div class="card">
        <h2>Maklumat Syarikat</h2>
        <div class="grid-2">${field('companyName', 'Nama Syarikat')}${field('companyRegNo', 'No. Pendaftaran (SSM)')}</div>
        <div class="grid-2">${field('companyPhone', 'Telefon')}${field('companyEmail', 'E-mel', 'email')}</div>
        ${area('companyAddress', 'Alamat')}
        ${area('bankDetails', 'Maklumat Bank / Pembayaran')}
      </div>
      <div class="card">
        <h2>Lalai Invois</h2>
        <div class="grid-3">
          ${field('currency', 'Simbol Mata Wang')}
          ${field('invoicePrefix', 'Prefiks No. Invois')}
          ${field('defaultDueDays', 'Tempoh Bayaran (hari)', 'number')}
        </div>
        <div class="grid-3">${field('defaultTax', 'Cukai Lalai (%)', 'number')}</div>
        ${area('defaultNotes', 'Nota Lalai')}
      </div>
      <div class="card">
        <h2>Sandaran Data</h2>
        <p class="muted">Data disimpan dalam pelayar ini sahaja. Eksport secara berkala untuk sandaran atau pindah ke komputer lain.</p>
        <div class="actions">
          <button class="btn" id="exportBtn">Eksport JSON</button>
          <label class="btn" style="margin:0;color:var(--text)">Import JSON<input type="file" id="importFile" accept="application/json" hidden></label>
          <button class="btn danger" id="resetBtn">Padam Semua Data</button>
        </div>
      </div>`;

    document.getElementById('saveSettings').addEventListener('click', () => {
      Object.keys(s).forEach(k => {
        const el = document.getElementById('s-' + k);
        if (!el) return;
        s[k] = el.type === 'number' ? (Number(el.value) || 0) : el.value;
      });
      save(); router(); toast('Tetapan disimpan');
    });

    document.getElementById('exportBtn').addEventListener('click', () => {
      const blob = new Blob([JSON.stringify(db, null, 2)], { type: 'application/json' });
      const a = document.createElement('a');
      a.href = URL.createObjectURL(blob);
      a.download = `invois-backup-${todayISO()}.json`;
      a.click();
      URL.revokeObjectURL(a.href);
    });

    document.getElementById('importFile').addEventListener('change', e => {
      const file = e.target.files[0];
      if (!file) return;
      const reader = new FileReader();
      reader.onload = () => {
        try {
          const data = JSON.parse(reader.result);
          if (!Array.isArray(data.invoices) || !Array.isArray(data.clients)) throw new Error('format');
          if (!confirm('Import akan menggantikan semua data sedia ada. Teruskan?')) return;
          const base = defaultData();
          db = { ...base, ...data, settings: { ...base.settings, ...(data.settings || {}) } };
          save(); router(); toast('Data diimport');
        } catch (err) {
          toast('Fail tidak sah');
        }
      };
      reader.readAsText(file);
    });

    document.getElementById('resetBtn').addEventListener('click', () => {
      if (!confirm('Padam SEMUA invois, pelanggan dan tetapan? Tindakan ini tidak boleh dibatalkan.')) return;
      db = defaultData();
      save(); router(); toast('Semua data dipadam');
    });
  }

  function notFound() {
    return `<div class="card empty">Invois tidak dijumpai. <a href="#/invoices">Kembali ke senarai</a></div>`;
  }

  router();
})();
