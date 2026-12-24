/* Roda sandi: cincin luar = input, cincin dalam = hasil substitusi. Hanya tampilan; kripto tetap di PHP. */
(() => {
  'use strict';
  const ws = document.getElementById('workspace');
  const svg = document.getElementById('disk');
  if (!ws || !svg) return;
  const $ = (s) => document.querySelector(s);
  const CIPHER = ws.dataset.cipher;
  const AZ = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
  const keysBox = $('#diskKeys'), note = $('#diskNote');
  let pick = 0, angle = 0;

  const decrypting = () => $('#modeToggle button.active')?.dataset.mode === 'decrypt';
  const ring = (items, r, cls) => items.map((c, i) =>
    `<text class="${cls}${i === 0 ? ' first' : ''}" transform="rotate(${(i * 360) / items.length}) translate(0 ${-r})">${c}</text>`).join('');
  const ticks = (n, r1, r2) => Array.from({ length: n }, (_, i) =>
    `<line x1="0" y1="${-r1}" x2="0" y2="${-r2}" transform="rotate(${((i + 0.5) * 360) / n})"/>`).join('');

  svg.innerHTML = '<circle class="d-outer" r="152"/><circle class="d-mid" r="120"/><g class="d-ticks"></g><g id="dOuter"></g>'
    + '<g id="dInner"></g><circle class="d-hub" r="66"/><text class="d-big" y="-6" id="dBig"></text><text class="d-sub" y="30" id="dSub"></text>'
    + '<path class="d-pointer" d="M-9 -160 L9 -160 L0 -146 Z"/>';
  const g = (id) => svg.querySelector(id);

  function draw(outer, inner, turn, big, sub) {
    g('#dOuter').innerHTML = ring(outer, 136, 'd-p');
    g('#dInner').innerHTML = ring(inner, 98, 'd-c');
    g('.d-ticks').innerHTML = ticks(outer.length, 120, 152) + ticks(inner.length, 76, 120);
    // ambil putaran terpendek agar animasinya halus
    angle += ((((turn - angle) % 360) + 540) % 360) - 180;
    g('#dInner').style.transform = `rotate(${angle}deg)`;
    g('#dBig').textContent = big;
    g('#dSub').textContent = sub;
  }

  function keyList() {
    const v = $('#key')?.value || '';
    if (CIPHER === 'extended') return [...new TextEncoder().encode(v)].map((b, i) => ({ v: b, ch: b > 32 && b < 127 ? String.fromCharCode(b) : '·', i }));
    return [...v.toUpperCase().replace(/[^A-Z]/g, '')].map((c, i) => ({ v: AZ.indexOf(c), ch: c, i }));
  }

  function chips(list) {
    const shown = list.slice(0, 12);
    keysBox.innerHTML = shown.map((k) => `<button type="button" data-i="${k.i}" class="${k.i === pick ? 'on' : ''}" aria-label="Huruf kunci ${k.i + 1}"></button>`).join('')
      + (list.length > 12 ? `<span>+${list.length - 12}</span>` : '');
    keysBox.querySelectorAll('button').forEach((b, i) => {
      b.textContent = shown[i].ch;
      b.addEventListener('click', () => { pick = Number(b.dataset.i); render(); });
    });
  }

  function render() {
    const dec = decrypting();
    const letters = [...AZ];
    if (CIPHER === 'vigenere' || CIPHER === 'autokey' || CIPHER === 'extended') {
      const list = keyList();
      if (pick >= list.length) pick = 0;
      chips(list);
      const k = list[pick];
      const ext = CIPHER === 'extended';
      const items = ext ? Array.from({ length: 16 }, (_, i) => i * 16) : letters;
      const shift = k ? k.v : 0, size = ext ? 256 : 26;
      // huruf di bawah penunjuk: cincin dalam diputar sehingga kunci sejajar dengan A luar
      draw(items, items, (-shift * 360) / size, k ? k.ch : '?', k ? (dec ? '−' : '+') + shift : 'isi kunci');
      if (!k) note.textContent = 'Ketik kunci di panel bawah.';
      else if (ext) note.textContent = `Byte ${pick + 1} dari kunci bernilai ${shift}: tiap byte ${dec ? 'dikurangi' : 'ditambah'} ${shift} (mod 256).`;
      else note.textContent = dec ? `Huruf kunci ${k.ch}: ${k.ch} kembali menjadi A.` : `Huruf kunci ${k.ch}: A menjadi ${k.ch}.`;
    } else if (CIPHER === 'affine') {
      keysBox.innerHTML = '';
      const a = Number($('#aManual').value.trim() || $('#aChips .active')?.dataset.a || 5);
      const b = Number($('#bNum').value) || 0;
      const ok = Number.isInteger(a) && [1, 3, 5, 7, 9, 11, 15, 17, 19, 21, 23, 25].includes(((a % 26) + 26) % 26);
      const map = letters.map((_, i) => AZ[(((a * i + b) % 26) + 26) % 26]);
      draw(letters, ok ? map : letters, 0, ok ? `${a},${b}` : '!', ok ? 'a, b' : 'a tidak valid');
      note.textContent = ok ? (dec ? 'Baca dari cincin dalam ke cincin luar.' : `Baca dari luar ke dalam: A menjadi ${map[0]}, B menjadi ${map[1]}.`) : 'Pilih nilai a yang relatif prima dengan 26.';
    } else if (CIPHER === 'playfair') {
      keysBox.innerHTML = '';
      const m = [...document.querySelectorAll('#pfMatrix span')].map((s) => s.textContent);
      draw(letters.filter((c) => c !== 'J'), m.length ? m : letters.filter((c) => c !== 'J'), 0, '5×5', 'matriks');
      note.textContent = 'Cincin dalam: urutan huruf matriks kunci, dibaca baris demi baris.';
    } else {
      keysBox.innerHTML = '';
      const n = $('#hillSize .active')?.dataset.n || 3;
      draw(letters, letters.map((_, i) => i), 0, `${n}×${n}`, 'matriks K');
      note.textContent = 'Hill mengubah huruf menjadi angka (A = 0 sampai Z = 25), lalu dikalikan matriks.';
    }
  }

  const later = () => requestAnimationFrame(render);
  $('#key')?.addEventListener('input', () => { pick = 0; render(); });
  ['#modeToggle', '#aChips', '#hillSize', '#bMinus', '#bPlus'].forEach((s) => $(s)?.addEventListener('click', later));
  ['#aManual', '#bNum', '#bRange'].forEach((s) => $(s)?.addEventListener('input', later));
  $('#reuseBtn')?.addEventListener('click', later);
  const pf = $('#pfMatrix');
  if (pf) new MutationObserver(render).observe(pf, { childList: true });

  // saat proses dijalankan, roda berputar mengikuti huruf-huruf kunci
  let timer = null;
  const spin = () => {
    if (matchMedia('(prefers-reduced-motion:reduce)').matches) return;
    const n = Math.min(keyList().length, 12);
    if (n < 2) return;
    clearInterval(timer);
    let i = 0;
    timer = setInterval(() => { pick = i % n; render(); if (++i > n) { clearInterval(timer); timer = null; } }, 260);
  };
  $('#runBtn').addEventListener('click', spin);
  $('#runBtnM')?.addEventListener('click', spin);
  render();
})();
