/* CipherLab — antarmuka. Semua kriptografi dijalankan oleh PHP (api.php); file ini hanya UI. */
(() => {
  'use strict';
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const esc = (s) => String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const fmtNum = (n) => Number(n).toLocaleString('id-ID');
  const fmtMs = (n) => Number(n).toLocaleString('id-ID', { maximumFractionDigits: 2 });
  const SVG = {
    ok: '<svg class="icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>',
    err: '<svg class="icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg>',
    file: '<svg class="icon" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="11" x="3" y="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>',
  };

  function toast(msg, type = 'ok') {
    const box = $('#toasts');
    if (!box) return;
    const t = document.createElement('div');
    t.className = 'toast' + (type === 'err' ? ' err' : '');
    t.innerHTML = (type === 'err' ? SVG.err : SVG.ok) + '<span>' + esc(msg) + '</span>';
    box.appendChild(t);
    setTimeout(() => t.remove(), 3200);
  }

  async function copyText(text) {
    try {
      await navigator.clipboard.writeText(text);
    } catch (e) {
      const ta = document.createElement('textarea');
      ta.value = text; ta.style.position = 'fixed'; ta.style.opacity = '0';
      document.body.appendChild(ta); ta.select(); document.execCommand('copy'); ta.remove();
    }
  }

  /* ============ Shell: sidebar, pencarian, riwayat ============ */
  const sidebar = $('#sidebar'), scrim = $('#scrim');
  const closeSide = () => { sidebar && sidebar.classList.remove('open'); scrim && scrim.classList.remove('show'); };
  $('#menuBtn')?.addEventListener('click', () => { sidebar.classList.add('open'); scrim.classList.add('show'); });
  scrim?.addEventListener('click', () => { closeSide(); closeHistory(); });

  const sInput = $('#searchInput'), sRes = $('#searchResults');
  if (sInput) {
    const filter = () => {
      const q = sInput.value.trim().toLowerCase();
      sRes.hidden = false;
      let n = 0;
      $$('a', sRes).forEach((a) => { const hit = !q || a.dataset.name.includes(q); a.hidden = !hit; if (hit) n++; });
      if (!n) sRes.hidden = true;
    };
    sInput.addEventListener('focus', filter);
    sInput.addEventListener('input', filter);
    sInput.addEventListener('keydown', (e) => {
      if (e.key === 'Enter') { const a = $$('a', sRes).find((x) => !x.hidden); if (a) location.href = a.href; }
      if (e.key === 'Escape') { sInput.blur(); sRes.hidden = true; }
    });
    document.addEventListener('click', (e) => { if (!e.target.closest('#searchBox')) sRes.hidden = true; });
    document.addEventListener('keydown', (e) => {
      if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); sInput.focus(); sInput.select(); }
    });
  }

  // ---- riwayat (localStorage) ----
  const HKEY = 'cipherlab.history';
  const drawer = $('#historyDrawer');
  const names = {};
  $$('.dock a[data-cipher]').forEach((a) => { names[a.dataset.cipher] = $('.nav-text', a).textContent; });
  const loadH = () => { try { return JSON.parse(localStorage.getItem(HKEY) || '[]'); } catch (e) { return []; } };
  const saveH = (h) => { try { localStorage.setItem(HKEY, JSON.stringify(h.slice(0, 30))); } catch (e) { /* abaikan */ } };
  function renderHistory() {
    const list = $('#historyList'); if (!list) return;
    const h = loadH();
    if (!h.length) { list.innerHTML = '<p class="muted">Belum ada riwayat. Proses pertama Anda akan muncul di sini.</p>'; return; }
    list.innerHTML = h.map((x) => `<div class="h-item"><div class="ht"><b>${esc(names[x.cipher] || x.cipher)} · ${x.mode === 'encrypt' ? 'Enkripsi' : 'Dekripsi'}</b><span>${esc(new Date(x.t).toLocaleString('id-ID', { dateStyle: 'short', timeStyle: 'short' }))}</span></div><p><span>in </span>${esc(x.input)}</p><p><span>out </span>${esc(x.output)}</p><a href="app.php?c=${esc(x.cipher)}">Buka algoritma →</a></div>`).join('');
  }
  function openHistory() { if (!drawer) return; renderHistory(); drawer.hidden = false; scrim.classList.add('show'); closeSideOnly(); }
  function closeSideOnly() { sidebar && sidebar.classList.remove('open'); }
  function closeHistory() { if (drawer) { drawer.hidden = true; if (!sidebar?.classList.contains('open')) scrim.classList.remove('show'); } }
  $$('[data-open-history]').forEach((b) => b.addEventListener('click', openHistory));
  $('#historyClose')?.addEventListener('click', closeHistory);
  $('#historyClear')?.addEventListener('click', () => { saveH([]); renderHistory(); });
  function pushHistory(item) { const h = loadH(); h.unshift(item); saveH(h); }

  /* ============ Workspace ============ */
  const ws = $('#workspace');
  if (!ws) return;

  const CIPHER = ws.dataset.cipher;
  const ALPHA = ws.dataset.alpha === '1';
  const MAXMB = Number(ws.dataset.maxMb || 50);
  const st = { mode: 'encrypt', source: 'text', file: null, res: null, view: ALPHA ? (CIPHER === 'playfair' ? 'digraph' : CIPHER === 'hill' ? 'block' : 'group5') : 'hex', valid: true, hillN: 3, hillMode: 'matrix', aVal: 5 };

  const el = {
    inText: $('#inText'), inMeta: $('#inMeta'), inCount: $('#inCount'), inTitle: $('#inTitle'), outTitle: $('#outTitle'),
    outBox: $('#outBox'), errBox: $('#errBox'), statText: $('#statText'), badge: $('#statusBadge'),
    run: $('#runBtn'), runM: $('#runBtnM'), runLabel: $('#runLabel'), runLabelM: $('#runLabelM'),
    copy: $('#copyBtn'), dl: $('#dlBtn'), dlLabel: $('#dlLabel'), reuse: $('#reuseBtn'),
    fileInput: $('#fileInput'), dropzone: $('#dropzone'), fileCard: $('#fileCard'),
    visBody: $('#visBody'), visSub: $('#visSub'), key: $('#key'),
  };

  /* ---------- mode & sumber ---------- */
  function setMode(mode) {
    st.mode = mode;
    $$('#modeToggle button').forEach((b) => b.classList.toggle('active', b.dataset.mode === mode));
    const enc = mode === 'encrypt';
    el.inTitle.textContent = enc ? 'Plainteks' : 'Cipherteks';
    el.outTitle.textContent = enc ? 'Cipherteks' : 'Plainteks';
    const label = enc ? 'Enkripsi Pesan' : 'Dekripsi Pesan';
    el.runLabel.textContent = label; el.runLabelM.textContent = label;
    el.inText.placeholder = enc ? 'Ketik plainteks di sini…' : 'Tempel cipherteks di sini…';
    if (!ALPHA) { /* teks default: input hex untuk dekripsi diset manual oleh pengguna */ }
    const f = $('#formula');
    if (f && f.dataset.enc !== undefined && CIPHER !== 'affine') $('#formulaBody').innerHTML = enc ? f.dataset.enc : f.dataset.dec;
    if (CIPHER === 'affine') renderAffineFormula();
    clearResult();
    updateInMeta();
    // sinkronkan menu sidebar + URL
    $$('.dock a[data-cipher]').forEach((a) => { a.classList.toggle('active', a.dataset.cipher === CIPHER); a.href = 'app.php?c=' + a.dataset.cipher + '&mode=' + mode; });
    $$('#algoSheet a').forEach((a) => { a.href = a.href.replace(/mode=\w+/, 'mode=' + mode); });
    try { history.replaceState(null, '', 'app.php?c=' + CIPHER + '&mode=' + mode); } catch (e) { /* abaikan */ }
  }
  $$('#modeToggle button').forEach((b) => b.addEventListener('click', () => setMode(b.dataset.mode)));

  function setSource(src) {
    st.source = src;
    $$('#sourceToggle button').forEach((b) => b.classList.toggle('active', b.dataset.source === src));
    $('#textPane').hidden = src !== 'text';
    $('#filePane').hidden = src !== 'file';
    $('#inNotice').hidden = false;
    if (!ALPHA && src === 'file') setView('file');
    else if (!ALPHA && st.view === 'file') setView('hex');
  }
  $$('#sourceToggle button').forEach((b) => b.addEventListener('click', () => setSource(b.dataset.source)));

  function updateInMeta() {
    const v = el.inText.value;
    if (ALPHA) {
      const letters = (v.match(/[A-Za-z]/g) || []).length;
      el.inMeta.textContent = `${fmtNum(v.length)} karakter · ${fmtNum(letters)} huruf akan diproses`;
    } else {
      el.inMeta.textContent = `${fmtNum(new TextEncoder().encode(v).length)} byte`;
    }
    el.inCount.textContent = `${fmtNum(v.length)} / ∞`;
  }
  el.inText.addEventListener('input', () => { updateInMeta(); if (CIPHER === 'autokey') schedulePreview(); });
  el.inText.addEventListener('keydown', (e) => { if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') run(); });

  /* ---------- file ---------- */
  const fmtSize = (n) => (n >= 1048576 ? (n / 1048576).toFixed(1) + ' MB' : n >= 1024 ? (n / 1024).toFixed(1) + ' KB' : n + ' byte');
  function setFile(f) {
    if (!f) { st.file = null; el.fileCard.hidden = true; el.dropzone.hidden = false; el.fileInput.value = ''; return; }
    if (f.size > MAXMB * 1048576) { toast(`File terlalu besar (maks ${MAXMB} MB).`, 'err'); return; }
    st.file = f;
    $('#fileName').textContent = f.name;
    $('#fileMeta').textContent = `${fmtSize(f.size)} · ${f.type || 'biner'}`;
    const ext = (f.name.split('.').pop() || 'file').slice(0, 4);
    $('#fileExt').textContent = ext;
    el.fileCard.hidden = false; el.dropzone.hidden = true;
  }
  el.dropzone.addEventListener('click', () => el.fileInput.click());
  el.dropzone.addEventListener('keydown', (e) => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); el.fileInput.click(); } });
  el.fileInput.addEventListener('change', () => setFile(el.fileInput.files[0]));
  $('#fileRemove').addEventListener('click', () => setFile(null));
  ['dragenter', 'dragover'].forEach((ev) => el.dropzone.addEventListener(ev, (e) => { e.preventDefault(); el.dropzone.classList.add('over'); }));
  ['dragleave', 'drop'].forEach((ev) => el.dropzone.addEventListener(ev, (e) => { e.preventDefault(); el.dropzone.classList.remove('over'); }));
  el.dropzone.addEventListener('drop', (e) => { if (e.dataTransfer.files[0]) setFile(e.dataTransfer.files[0]); });

  /* ---------- parameter kunci ---------- */
  function getParams() {
    const p = {};
    if (CIPHER === 'affine') {
      const manual = $('#aManual').value.trim();
      p.a = manual !== '' ? manual : st.aVal;
      p.b = $('#bNum').value;
    } else if (CIPHER === 'hill') {
      p.n = st.hillN; p.key_mode = st.hillMode;
      p.key_text = $('#hillText').value;
      p.matrix = $$('#hillMatrix input').map((i) => i.value).join(',');
    } else {
      p.key = el.key.value;
    }
    return p;
  }

  const abortable = { prev: null };
  async function post(action, extra = {}) {
    const fd = new FormData();
    fd.append('action', action); fd.append('cipher', CIPHER);
    Object.entries(getParams()).forEach(([k, v]) => fd.append(k, v));
    Object.entries(extra).forEach(([k, v]) => fd.append(k, v));
    const r = await fetch('api.php', { method: 'POST', body: fd });
    return r.json();
  }

  /* ---------- preview kunci (debounce) ---------- */
  let pt = null;
  function schedulePreview() { clearTimeout(pt); pt = setTimeout(doPreview, 160); }
  async function doPreview() {
    try {
      const extra = CIPHER === 'autokey' ? { sample: el.inText.value } : {};
      const j = await post('preview', extra);
      if (j.ok) applyPreview(j.preview);
    } catch (e) { /* abaikan jika server belum siap */ }
  }
  const setRunDisabled = (d) => { el.run.disabled = d; el.runM.disabled = d; };

  function applyPreview(p) {
    st.valid = !!p.valid;
    const kc = $('#keyCount'), kh = $('#keyHint'), kp = $('#keyPreview');
    if (CIPHER === 'vigenere') {
      kc.textContent = `${p.length} huruf`;
      kp.textContent = p.valid ? p.repeat : '—';
    } else if (CIPHER === 'autokey') {
      kc.textContent = `${p.length} huruf`;
      kp.innerHTML = p.valid ? `<span class="k-primer">${esc(p.primer)}</span><span>${esc(p.rest)}…</span>` : '—';
    } else if (CIPHER === 'extended') {
      kc.textContent = `${p.length} byte`;
      kp.textContent = p.valid ? p.hex : '—';
    } else if (CIPHER === 'playfair') {
      kc.textContent = `${p.length} huruf unik`;
      $('#pfMatrix').innerHTML = [...p.matrix].map((c, i) => `<span class="${i < p.keyCells ? 'k' : ''}">${c}</span>`).join('');
    }
    if (kh && p.valid !== undefined && CIPHER !== 'affine' && CIPHER !== 'hill') {
      const orig = kh.dataset.orig || (kh.dataset.orig = kh.innerHTML);
      kh.classList.toggle('bad', !p.valid);
      kh.innerHTML = p.valid ? orig : esc(p.message);
      el.key.classList.toggle('bad', !p.valid);
    }
    if (CIPHER === 'affine') applyAffine(p);
    if (CIPHER === 'hill') applyHill(p);
  }

  if (el.key) el.key.addEventListener('input', schedulePreview);

  /* ---------- Affine ---------- */
  let affinePrev = null;
  function renderAffineFormula() {
    const p = affinePrev; const body = $('#formulaBody');
    if (!p || !p.valid) { body.innerHTML = '<span class="muted">—</span>'; return; }
    body.innerHTML = `${esc(p.enc)}<br>${esc(p.dec)}<br><span class="g">${esc(p.invMsg)}</span>`;
  }
  function applyAffine(p) {
    affinePrev = p; renderAffineFormula();
    const err = $('#keyError'), man = $('#aManual');
    err.hidden = p.valid;
    man.classList.toggle('bad', !p.valid && man.value.trim() !== '');
    if (!p.valid) err.innerHTML = `<div><strong>Kunci tidak valid</strong><br><small>${esc(p.message)}<br>Tombol proses dinonaktifkan sampai a valid.</small></div>`;
    setRunDisabled(!p.valid);
  }
  $$('#aChips .chip-num').forEach((b) => b.addEventListener('click', () => {
    st.aVal = Number(b.dataset.a); $('#aManual').value = '';
    $$('#aChips .chip-num').forEach((x) => x.classList.toggle('active', x === b));
    schedulePreview();
  }));
  if (CIPHER === 'affine') {
    $('#aManual').addEventListener('input', () => {
      const v = $('#aManual').value.trim();
      $$('#aChips .chip-num').forEach((x) => x.classList.toggle('active', v === '' && Number(x.dataset.a) === st.aVal));
      schedulePreview();
    });
    const bN = $('#bNum'), bR = $('#bRange');
    const setB = (v) => { v = Math.max(0, Math.min(25, Math.round(Number(v) || 0))); bN.value = v; bR.value = v; schedulePreview(); };
    bN.addEventListener('input', () => { bR.value = bN.value; schedulePreview(); });
    bN.addEventListener('change', () => setB(bN.value));
    bR.addEventListener('input', () => setB(bR.value));
    $('#bMinus').addEventListener('click', () => setB(Number(bN.value) - 1));
    $('#bPlus').addEventListener('click', () => setB(Number(bN.value) + 1));
  }

  /* ---------- Hill ---------- */
  const HILL_DEFAULT = { 2: [3, 3, 2, 5], 3: [6, 24, 1, 13, 16, 10, 20, 17, 15], 4: [1, 2, 3, 4, 0, 1, 4, 5, 0, 0, 1, 6, 0, 0, 0, 1] };
  const toLetters = (arr) => arr.map((v) => String.fromCharCode(65 + (((Number(v) | 0) % 26) + 26) % 26)).join('');
  function buildHillInputs(vals) {
    const n = st.hillN, box = $('#hillMatrix');
    box.style.gridTemplateColumns = `repeat(${n}, 56px)`;
    box.innerHTML = vals.map((v) => `<input type="text" inputmode="numeric" value="${v}" aria-label="elemen matriks">`).join('');
    $$('input', box).forEach((i) => i.addEventListener('input', () => { syncHillText(); schedulePreview(); }));
    syncHillText();
  }
  function syncHillText() {
    const t = toLetters($$('#hillMatrix input').map((i) => i.value || 0));
    $('#hillEq').textContent = 'Teks setara: ' + t;
  }
  if (CIPHER === 'hill') {
    buildHillInputs(HILL_DEFAULT[3]);
    $$('#hillSize button').forEach((b) => b.addEventListener('click', () => {
      st.hillN = Number(b.dataset.n);
      $$('#hillSize button').forEach((x) => x.classList.toggle('active', x === b));
      buildHillInputs(HILL_DEFAULT[st.hillN]);
      $('#hillText').value = toLetters(HILL_DEFAULT[st.hillN]);
      schedulePreview();
    }));
    $$('#hillMode button').forEach((b) => b.addEventListener('click', () => {
      st.hillMode = b.dataset.km;
      $$('#hillMode button').forEach((x) => x.classList.toggle('active', x === b));
      $('#hillTextWrap').hidden = st.hillMode !== 'text';
      $('#hillMatrixWrap').style.opacity = st.hillMode === 'text' ? .55 : 1;
      schedulePreview();
    }));
    $('#hillText').addEventListener('input', schedulePreview);
  }
  function applyHill(p) {
    const inv = $('#hillInverse'), val = $('#hillValid');
    if (p.matrix && st.hillMode === 'text') {
      // tampilkan matriks hasil parsing teks kunci
      $$('#hillMatrix input').forEach((i, k) => { i.value = p.matrix[Math.floor(k / p.n)]?.[k % p.n] ?? i.value; });
      $('#hillEq').textContent = 'Teks setara: ' + p.text;
    }
    if (p.valid) {
      inv.style.gridTemplateColumns = `repeat(${p.n}, 56px)`;
      inv.innerHTML = p.inverse.flat().map((v) => `<span>${v}</span>`).join('');
      val.className = 'validity';
      val.innerHTML = `<h5>✓ Matriks valid</h5><dl><div><dt>det(K)</dt><dd>${p.det}</dd></div><div><dt>det mod 26</dt><dd>${p.detMod}</dd></div><div><dt>gcd(${p.detMod}, 26)</dt><dd>${p.gcd}</dd></div><div><dt>det⁻¹ mod 26</dt><dd>${p.detInv}</dd></div></dl>`;
    } else {
      inv.style.gridTemplateColumns = '1fr';
      inv.innerHTML = '<span class="muted" style="width:auto;border:0;background:none">—</span>';
      val.className = 'validity bad';
      val.innerHTML = `<h5>⚠ Matriks tidak valid</h5><p>${esc(p.message || 'Periksa kunci.')}</p>` + (p.det !== undefined ? `<dl><div><dt>det(K)</dt><dd>${p.det}</dd></div><div><dt>gcd(${p.detMod}, 26)</dt><dd>${p.gcd}</dd></div></dl>` : '');
    }
    setRunDisabled(!p.valid);
  }

  /* ---------- tampilan hasil ---------- */
  const group = (s, n) => s.replace(new RegExp(`(.{${n}})`, 'g'), '$1 ').trim();
  function setView(v) {
    st.view = v;
    $$('#viewToggle button').forEach((b) => b.classList.toggle('active', b.dataset.view === v));
    renderOutput();
  }
  $$('#viewToggle button').forEach((b) => b.addEventListener('click', () => setView(b.dataset.view)));

  let copyPayload = '';
  function renderOutput() {
    const r = st.res, box = el.outBox;
    box.classList.remove('hexv', 'textv', 'ready');
    if (!r) { box.textContent = ''; return; }
    box.classList.add('ready');
    if (ALPHA) {
      const t = r.text;
      let s = t;
      if (st.view === 'group5') s = group(t, 5);
      else if (st.view === 'digraph') s = group(t, 2);
      else if (st.view === 'block') s = group(t, st.hillN);
      box.textContent = s + (r.truncated ? '\n… (tampilan dipotong, unduh untuk hasil lengkap)' : '');
      copyPayload = s;
    } else if (st.view === 'hex') {
      box.classList.add('hexv');
      box.innerHTML = r.hex.split('\n').map((l) => { const [o, ...rest] = l.split('  '); return `<span class="off">${o}</span>${esc(rest.join('  '))}`; }).join('\n')
        + (r.hexTruncated ? `\n<span class="more">… menampilkan sebagian dari ${fmtNum(r.size)} byte — unduh file untuk hasil lengkap</span>` : '');
      copyPayload = r.rawHex ? r.rawHex.toUpperCase().replace(/(..)/g, '$1 ').trim() : r.hex;
    } else if (st.view === 'base64') {
      box.classList.add('hexv');
      box.textContent = r.base64 + (r.base64Truncated ? '\n… (dipotong)' : '');
      copyPayload = r.base64;
    } else if (st.view === 'text') {
      box.classList.add('textv');
      box.textContent = r.textView;
      copyPayload = r.textView;
    } else {
      const name = r.download.name;
      box.innerHTML = `<div class="fileout"><span class="fo-ico">${SVG.file}</span><div><strong>${esc(name)}</strong><small>${fmtSize(r.size)} · siap diunduh</small></div></div>`;
      copyPayload = r.base64;
    }
    el.copy.disabled = false;
  }

  function clearResult() {
    st.res = null; renderOutput();
    el.badge.hidden = true; el.errBox.hidden = true;
    el.copy.disabled = true; el.reuse.disabled = true;
    el.dl.classList.add('disabled'); el.dl.setAttribute('aria-disabled', 'true'); el.dl.removeAttribute('download');
    el.statText.textContent = 'Belum ada proses.';
    el.visBody.innerHTML = ''; el.visSub.textContent = 'Jalankan proses untuk melihat langkah per langkah.';
  }

  /* ---------- visualisasi ---------- */
  function renderVis(s) {
    el.visSub.textContent = s.subtitle || '';
    let h = '';
    if (s.type === 'rows') {
      h += `<div class="${s.mono === 'hex' ? 'hexmode' : ''}">`;
      s.rows.forEach((row) => {
        h += `<div class="vrow"><span class="vlabel">${esc(row.label)}</span>` + row.cells.map((c, i) => {
          let cls = 'cell ' + (row.kind === 'base' ? '' : row.kind);
          if (row.flags && row.flags[i] === 'primer') cls += ' primer';
          return `<span class="${cls}">${esc(c)}</span>`;
        }).join('') + '</div>';
      });
      h += '</div>';
      if (s.legend) h += '<div class="vlegend">' + s.legend.map((l) => `<span><i class="${l.cls === 'plain' ? 'plain' : ''}"></i>${esc(l.text)}</span>`).join('') + '</div>';
      if (s.note) h += `<p class="vnote">${esc(s.note)}</p>`;
    } else if (s.type === 'bigrams') {
      h += '<div class="bigrams">' + s.items.map((b) => `<div class="bigram"><b>${esc(b.in)}</b><div class="ar">↓</div><span class="o">${esc(b.out)}</span><small>${esc(b.rule)}</small></div>`).join('') + '</div>';
    } else if (s.type === 'blocks') {
      h += '<div class="blocks">' + s.items.map((b, i) => `<div class="blk"><div class="bh">Blok ${i + 1}</div><div class="row"><b>${esc(b.in)}</b><i>${esc(s.op)}</i><b class="o">${esc(b.out)}</b></div><div class="vec"><span>[${b.vec.join(', ')}]</span><span class="o">[${b.vecOut.join(', ')}]</span></div></div>`).join('') + '</div>';
    } else if (s.type === 'table') {
      const used = new Set(s.used);
      const usedTop = (c) => (s.topLabel === 'Plain' || s.topLabel === 'Cipher') && used.has(c);
      h += '<div class="alpha-table">';
      h += `<span class="lab">${esc(s.topLabel)}</span>` + s.top.map((c) => `<span class="cell ${usedTop(c) ? 'used' : ''}">${c}</span>`).join('');
      h += '<span></span>' + s.top.map((_, i) => `<span class="num">${i}</span>`).join('');
      h += `<span class="lab">${esc(s.bottomLabel)}</span>` + s.bottom.map((c, i) => `<span class="cell out ${used.has(s.top[i]) ? 'used' : ''}">${c}</span>`).join('');
      h += '</div>';
    }
    if (s.truncated) h += `<p class="vnote muted">Menampilkan ${s.truncated} langkah pertama.</p>`;
    el.visBody.innerHTML = h;
  }

  /* ---------- proses ---------- */
  let busy = false;
  async function run() {
    if (busy) return;
    el.errBox.hidden = true;
    const extra = { mode: st.mode, source: st.source };
    if (st.source === 'file') {
      if (!st.file) return showError('Belum ada file yang dipilih.');
    } else {
      if (!el.inText.value) return showError(st.mode === 'encrypt' ? 'Plainteks masih kosong.' : 'Cipherteks masih kosong.');
      extra.text = el.inText.value;
      if (!ALPHA) extra.in_format = ($('input[name="in_format"]:checked') || {}).value || 'text';
    }
    busy = true; setRunDisabled(true);
    try {
      const fd = new FormData();
      fd.append('action', 'process'); fd.append('cipher', CIPHER);
      Object.entries({ ...getParams(), ...extra }).forEach(([k, v]) => fd.append(k, v));
      if (st.source === 'file') fd.append('file', st.file, st.file.name);
      const r = await fetch('api.php', { method: 'POST', body: fd });
      let j;
      try { j = await r.json(); } catch (e) { throw new Error('Server mengembalikan respons tidak valid (cek batas upload PHP).'); }
      if (!j.ok) return showError(j.error || 'Terjadi kesalahan.');
      onResult(j);
    } catch (e) {
      showError(e.message || 'Gagal menghubungi server.');
    } finally {
      busy = false;
      if (CIPHER === 'affine' || CIPHER === 'hill') doPreview(); else setRunDisabled(false);
    }
  }
  function showError(msg) {
    el.errBox.hidden = false; el.errBox.innerHTML = SVG.err + '<span>' + esc(msg) + '</span>';
    toast(msg, 'err');
  }
  function onResult(j) {
    st.res = j;
    el.badge.hidden = false;
    if (!ALPHA) setView(j.source === 'file' ? 'file' : (st.view === 'file' ? 'hex' : st.view)); else renderOutput();
    el.statText.textContent = `Selesai dalam ${fmtMs(j.ms)} ms · ${fmtNum(j.count)} ${j.unit}${j.unit === 'byte' ? ' diproses' : ''}${j.extra ? ' · ' + j.extra : ''}` + (ALPHA && el.key ? ` · kunci ${el.key.value.replace(/[^A-Za-z]/g, '').length} huruf` : '');
    el.dl.href = j.download.url; el.dl.setAttribute('download', j.download.name);
    el.dl.classList.remove('disabled'); el.dl.removeAttribute('aria-disabled');
    el.dlLabel.textContent = ALPHA ? 'Unduh .txt' : 'Unduh File' + (j.mode === 'encrypt' ? ' .enc' : '');
    el.reuse.disabled = ALPHA ? !j.text : !j.rawHex;
    renderVis(j.steps);
    toast(j.mode === 'encrypt' ? 'Berhasil dienkripsi' : 'Berhasil didekripsi');
    pushHistory({
      t: Date.now(), cipher: CIPHER, mode: j.mode,
      input: j.source === 'file' ? '📄 ' + j.input.name : el.inText.value.slice(0, 70),
      output: ALPHA ? j.text.slice(0, 70) : (j.rawHex ? j.rawHex.slice(0, 48).toUpperCase() : '(file)'),
    });
    if (window.matchMedia('(max-width:900px)').matches) $('#outCard').scrollIntoView({ behavior: 'smooth', block: 'start' });
  }

  el.run.addEventListener('click', run);
  el.runM.addEventListener('click', run);
  $('#resetBtn').addEventListener('click', () => { el.inText.value = ''; setFile(null); updateInMeta(); clearResult(); schedulePreview(); });
  el.copy.addEventListener('click', async () => { await copyText(copyPayload); toast('Hasil disalin ke clipboard'); });
  el.reuse.addEventListener('click', () => {
    const r = st.res; if (!r) return;
    const nextMode = r.mode === 'encrypt' ? 'decrypt' : 'encrypt';
    setSource('text');
    if (ALPHA) { el.inText.value = r.text; }
    else { el.inText.value = r.rawHex.toUpperCase().replace(/(..)/g, '$1 ').trim(); const hx = $('input[name="in_format"][value="hex"]'); if (hx) hx.checked = true; }
    setMode(nextMode); updateInMeta(); schedulePreview();
    toast('Hasil dipindahkan ke input — mode ' + (nextMode === 'encrypt' ? 'enkripsi' : 'dekripsi'));
  });

  /* mobile: pemilih algoritma */
  const sheet = $('#algoSheet');
  $('#algoPicker')?.addEventListener('click', () => { sheet.hidden = false; });
  sheet?.addEventListener('click', (e) => { if (e.target === sheet) sheet.hidden = true; });

  // dock: gulir ke algoritma aktif (layar kecil)
  const act = $('.dock a.active');
  if (act) act.parentElement.scrollLeft = act.offsetLeft - 16;

  // init
  setMode(ws.dataset.initMode === 'decrypt' ? 'decrypt' : 'encrypt');
  setSource('text');
  updateInMeta();
  doPreview();
  window.CipherLab = { setMode, setSource, run, st }; // memudahkan pengujian otomatis
})();
