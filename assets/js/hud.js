/* Latar HUD sirkuit "sistem hacker" (orange) — canvas, tanpa library */
(function () {
  var cv = document.getElementById('hud');
  if (!cv) return;
  var x = cv.getContext('2d');
  var reduce = matchMedia('(prefers-reduced-motion:reduce)').matches;
  var O = '255,138,31', A = '255,194,75', R = '255,94,30', W = '255,236,214';
  var land = document.body.classList.contains('landing');
  var W_, H_, traces, chips, widgets, rings, rnd, small;
  var parts, glyphs, objs, mx = 0, my = 0, px_ = 0, py_ = 0;
  var T = '95,212,208';
  var MONO = '"Courier Prime",ui-monospace,monospace';

  function seed(a) { return function () { a |= 0; a = a + 0x6D2B79F5 | 0; var t = Math.imul(a ^ a >>> 15, 1 | a); t = t + Math.imul(t ^ t >>> 7, 61 | t) ^ t; return ((t ^ t >>> 14) >>> 0) / 4294967296; }; }
  function rr(a, b) { return a + rnd() * (b - a); }
  var D8 = [[1, 0], [1, 1], [0, 1], [-1, 1], [-1, 0], [-1, -1], [0, -1], [1, -1]];

  function makeTrace(sx, sy, dir) {
    var pts = [[sx, sy]], px = sx, py = sy, d = dir, n = (small ? 3 : 4) + (rnd() * 4 | 0);
    for (var i = 0; i < n; i++) {
      var L = rr(26, small ? 90 : 150), v = D8[d], k = (v[0] && v[1]) ? 0.7071 : 1;
      px += v[0] * L * k; py += v[1] * L * k; pts.push([px, py]);
      if (px < -20 || py < -20 || px > W_ + 20 || py > H_ + 20) break;
      var t = rnd(); d = (d + (t < .4 ? 1 : t < .8 ? 7 : t < .9 ? 2 : 6)) % 8;
    }
    var cum = [0], tot = 0;
    for (var j = 1; j < pts.length; j++) { tot += Math.hypot(pts[j][0] - pts[j - 1][0], pts[j][1] - pts[j - 1][1]); cum.push(tot); }
    var pulses = [], np = rnd() < .75 ? 1 + (rnd() < .3) : 0;
    for (var p = 0; p < np; p++) pulses.push({ d: rnd() * tot, v: rr(50, 140) });
    return { pts: pts, cum: cum, tot: tot, pulses: pulses, end: rnd() < .5 ? 0 : 1, a: rr(.25, .6) };
  }
  function pointAt(t, d) {
    for (var i = 1; i < t.cum.length; i++) if (d <= t.cum[i]) {
      var f = (d - t.cum[i - 1]) / (t.cum[i] - t.cum[i - 1] || 1), a = t.pts[i - 1], b = t.pts[i];
      return [a[0] + (b[0] - a[0]) * f, a[1] + (b[1] - a[1]) * f];
    }
    return t.pts[t.pts.length - 1];
  }

  function build() {
    var dpr = Math.min(devicePixelRatio || 1, 2);
    W_ = innerWidth; H_ = innerHeight; small = W_ < 900;
    cv.width = W_ * dpr; cv.height = H_ * dpr; x.setTransform(dpr, 0, 0, dpr, 0, 0);
    rnd = seed(20261230);
    traces = []; chips = []; widgets = []; rings = [];
    var spots = [[.5, .5, 22, 1]];
    if (!small) spots.push([.07, .2, 14, 0], [.84, .74, 15, 0], [.12, .9, 12, 0], [.82, .2, 12, 0], [.66, .12, 10, 0]);
    spots.forEach(function (s) {
      var cx = W_ * s[0], cy = H_ * s[1], h = s[2];
      chips.push({ x: cx, y: cy, h: h, main: s[3] });
      var per = s[3] ? (small ? 8 : 14) : 7;
      for (var i = 0; i < per; i++) {
        var side = i % 4, off = rr(-h * .8, h * .8), sx, sy, dir;
        if (side === 0) { sx = cx + h; sy = cy + off; dir = [0, 1, 7][rnd() * 3 | 0]; }
        else if (side === 1) { sx = cx + off; sy = cy + h; dir = [2, 1, 3][rnd() * 3 | 0]; }
        else if (side === 2) { sx = cx - h; sy = cy + off; dir = [4, 3, 5][rnd() * 3 | 0]; }
        else { sx = cx + off; sy = cy - h; dir = [6, 5, 7][rnd() * 3 | 0]; }
        traces.push(makeTrace(sx, sy, dir));
      }
    });
    var cm = chips[0];
    rings.push({ x: cm.x, y: cm.y, r: 70, w: 1.4, sp: .5, seg: 3, dash: 0 }, { x: cm.x, y: cm.y, r: 98, w: 1, sp: -.3, seg: 5, dash: 4 }, { x: cm.x, y: cm.y, r: 128, w: 1.2, sp: .18, seg: 2, dash: 0 });
    if (!small) rings.push({ x: W_ * .66, y: H_ * .12, r: 34, w: 2.5, sp: -.9, seg: 3, dash: 0 }, { x: W_ * .66, y: H_ * .12, r: 46, w: 1, sp: .4, seg: 4, dash: 3 });
    var kinds = ['bars', 'load', 'buffer', 'hex', 'text', 'flick', 'icon', 'bars', 'load', 'text', 'flick', 'hex'];
    var cnt = small ? 5 : kinds.length;
    for (var i = 0; i < cnt; i++) {
      var wx, wy, ok, tries = 0;
      do { wx = (land || small ? rr(.04, .94) : rnd() < .5 ? rr(.02, .1) : rr(.86, .94)) * W_; wy = rr(.06, .92) * H_; ok = Math.hypot(wx - cm.x, wy - cm.y) > 170;
        if (land && wx < W_ * .56 && wy > H_ * .14 && wy < H_ * .8) ok = false; tries++; } while (!ok && tries < 20);
      widgets.push({ k: kinds[i], x: wx, y: wy, w: rr(60, 130), h: rr(60, 150), ph: rnd() * 10, sp: rr(.3, 1), txt: [] });
    }
    for (var f = 0; f < (small ? 6 : 14); f++) widgets.push({ k: 'block', x: (land ? rr(.5, 1) : rr(0, 1)) * W_, y: rr(0, 1) * H_, w: rr(30, 110), h: rr(20, 70), ph: rnd() * 20, sp: rr(.2, .8) });
  }

  /* ---------- lapisan baru: partikel, huruf sandi, objek melayang ---------- */
  function buildExtra() {
    parts = []; glyphs = []; objs = [];
    var n = small ? 36 : Math.min(110, Math.round(W_ * H_ / 15000));
    for (var i = 0; i < n; i++) parts.push({ x: rnd() * W_, y: rnd() * H_, vx: rr(-9, 9), vy: rr(-12, 5), r: rr(.8, 2.4), c: rnd() < .18 ? T : rnd() < .5 ? A : O, ph: rnd() * 6 });
    for (var g = 0; g < (small ? 8 : 20); g++) glyphs.push({ x: rnd() * W_, y: rnd() * H_, v: rr(7, 18), s: rr(13, 26) | 0, ph: rnd() * 9, p: rnd() * 26 | 0, c: rnd() * 26 | 0 });
    // [jenis, posisi x, posisi y, ukuran, kedalaman]
    var list = land
      ? [['wheel', .99, .2, 170, 1], ['cube', .5, .13, 34, 1.6], ['lock', .045, .82, 40, 1.2], ['key', .53, .84, 46, 1.4], ['cube', .95, .76, 52, .8], ['hexes', .03, .24, 30, .6], ['orbit', .47, .6, 28, 1.8]]
      : [['wheel', 0, .93, 180, .7], ['wheel', 1.0, .3, 140, 1], ['cube', .045, .34, 36, 1.5], ['lock', .955, .8, 40, 1.3], ['key', .6, .17, 40, 1.7], ['cube', .72, .93, 28, 1], ['hexes', .97, .55, 26, .6], ['orbit', .035, .6, 26, 1.2]];
    if (small) list = list.filter(function (o, i) { return i % 2 === 0; });
    list.forEach(function (o, i) { objs.push({ k: o[0], x: W_ * o[1], y: H_ * o[2], s: small ? o[3] * .6 : o[3], d: o[4], ph: i * 1.7 }); });
  }
  function drawParticles(t, dt) {
    var i, j, a, b, d;
    for (i = 0; i < parts.length; i++) {
      a = parts[i]; a.x = (a.x + a.vx * dt + W_) % W_; a.y = (a.y + a.vy * dt + H_) % H_;
    }
    x.lineWidth = 1;
    for (i = 0; i < parts.length; i++) {
      a = parts[i];
      for (j = i + 1; j < parts.length; j++) {
        b = parts[j]; d = Math.hypot(a.x - b.x, a.y - b.y);
        if (d < 110) { x.strokeStyle = 'rgba(' + O + ',' + (1 - d / 110) * .28 + ')'; x.beginPath(); x.moveTo(a.x, a.y); x.lineTo(b.x, b.y); x.stroke(); }
      }
      var tw = .55 + .45 * Math.sin(t * 2 + a.ph);
      x.fillStyle = 'rgba(' + a.c + ',' + tw * .14 + ')'; x.beginPath(); x.arc(a.x, a.y, a.r * 3.5, 0, 6.3); x.fill();
      x.fillStyle = 'rgba(' + a.c + ',' + tw + ')'; x.beginPath(); x.arc(a.x, a.y, a.r, 0, 6.3); x.fill();
    }
  }
  // huruf yang melayang naik dan berganti dari "plainteks" menjadi "cipherteks"
  function drawGlyphs(t, dt) {
    x.textAlign = 'center';
    glyphs.forEach(function (g) {
      g.y -= g.v * dt; if (g.y < -30) g.y = H_ + 30;
      var enc = Math.sin(t * .7 + g.ph) > 0;
      x.font = '600 ' + g.s + 'px ' + MONO;
      x.fillStyle = 'rgba(' + (enc ? A : W) + ',' + (enc ? .5 : .22) + ')';
      x.fillText(String.fromCharCode(65 + (enc ? g.c : g.p)), g.x, g.y);
    });
    x.textAlign = 'left';
  }
  function line(pts, close) { x.beginPath(); pts.forEach(function (p, i) { i ? x.lineTo(p[0], p[1]) : x.moveTo(p[0], p[1]); }); if (close) x.closePath(); x.stroke(); }
  function drawObject(o, t) {
    var s = o.s, i, a;
    x.save();
    x.translate(o.x + px_ * o.d * 18, o.y + py_ * o.d * 18 + Math.sin(t * .6 + o.ph) * 10);
    x.lineJoin = 'round'; x.lineCap = 'round';
    x.shadowColor = 'rgba(' + O + ',.9)'; x.shadowBlur = 14;
    if (o.k === 'wheel') {
      [[1, .55, 2], [.8, .4, 1], [.56, .3, 1]].forEach(function (r) { x.strokeStyle = 'rgba(' + A + ',' + r[1] + ')'; x.lineWidth = r[2]; x.beginPath(); x.arc(0, 0, s * r[0], 0, 6.3); x.stroke(); });
      x.shadowBlur = 0; x.textAlign = 'center'; x.textBaseline = 'middle'; x.font = '600 ' + Math.round(s * .09) + 'px ' + MONO;
      for (i = 0; i < 26; i++) {
        [[.9, t * .05, W, .5], [.68, -t * .08, O, .65]].forEach(function (r) {
          a = i * 6.2832 / 26 + r[1];
          x.save(); x.rotate(a); x.fillStyle = 'rgba(' + r[2] + ',' + r[3] + ')'; x.fillText(String.fromCharCode(65 + i), 0, -s * r[0]); x.restore();
        });
      }
    } else if (o.k === 'cube') {
      var ry = t * .45 + o.ph, rx = t * .3 + o.ph, v = [];
      for (i = 0; i < 8; i++) {
        var X = i & 1 ? 1 : -1, Y = i & 2 ? 1 : -1, Z = i & 4 ? 1 : -1;
        var X1 = X * Math.cos(ry) - Z * Math.sin(ry), Z1 = X * Math.sin(ry) + Z * Math.cos(ry);
        var Y1 = Y * Math.cos(rx) - Z1 * Math.sin(rx), Z2 = Y * Math.sin(rx) + Z1 * Math.cos(rx);
        var k = s * 3.2 / (4 + Z2); v.push([X1 * k, Y1 * k]);
      }
      x.fillStyle = 'rgba(' + O + ',.09)'; [[0, 1, 3, 2], [4, 5, 7, 6], [0, 1, 5, 4]].forEach(function (f) { line(f.map(function (n) { return v[n]; }), true); x.fill(); });
      x.strokeStyle = 'rgba(' + A + ',.75)'; x.lineWidth = 1.5;
      [[0, 1], [0, 2], [1, 3], [2, 3], [4, 5], [4, 6], [5, 7], [6, 7], [0, 4], [1, 5], [2, 6], [3, 7]].forEach(function (e) { line([v[e[0]], v[e[1]]]); });
    } else if (o.k === 'lock') {
      x.rotate(Math.sin(t * .4 + o.ph) * .18); x.strokeStyle = 'rgba(' + A + ',.85)'; x.lineWidth = 3;
      x.fillStyle = 'rgba(' + O + ',.14)'; x.fillRect(-s * .7, -s * .1, s * 1.4, s * 1.1); x.strokeRect(-s * .7, -s * .1, s * 1.4, s * 1.1);
      x.beginPath(); x.moveTo(-s * .42, -s * .1); x.lineTo(-s * .42, -s * .45); x.arc(0, -s * .45, s * .42, Math.PI, 0); x.lineTo(s * .42, -s * .1); x.stroke();
      x.beginPath(); x.arc(0, s * .35, s * .14, 0, 6.3); x.moveTo(0, s * .49); x.lineTo(0, s * .7); x.stroke();
    } else if (o.k === 'key') {
      x.rotate(-.6 + Math.sin(t * .5 + o.ph) * .25); x.strokeStyle = 'rgba(' + A + ',.85)'; x.lineWidth = 3;
      x.beginPath(); x.arc(-s * .7, 0, s * .4, 0, 6.3); x.stroke(); x.beginPath(); x.arc(-s * .7, 0, s * .15, 0, 6.3); x.stroke();
      line([[-s * .3, 0], [s, 0], [s, s * .32]]); line([[s * .65, 0], [s * .65, s * .25]]);
    } else if (o.k === 'hexes') {
      [[0, 0], [1.75, 0], [.875, 1.5], [.875, -1.5]].forEach(function (c, n) {
        var pts = []; for (i = 0; i < 6; i++) { a = i * 1.0472 + .5236; pts.push([c[0] * s + Math.cos(a) * s * .92, c[1] * s + Math.sin(a) * s * .92]); }
        x.strokeStyle = 'rgba(' + O + ',.55)'; x.lineWidth = 1.3; line(pts, true);
        x.fillStyle = 'rgba(' + A + ',' + Math.max(0, Math.sin(t + n * 1.6)) * .2 + ')'; x.fill();
      });
    } else {
      x.strokeStyle = 'rgba(' + T + ',.6)'; x.lineWidth = 1.2;
      for (i = 0; i < 3; i++) {
        var rot = i * 1.047 + t * .15;
        x.beginPath(); x.ellipse(0, 0, s * 1.5, s * .55, rot, 0, 6.3); x.stroke();
        a = t * (1 + i * .3) + i;
        var ex = Math.cos(a) * s * 1.5, ey = Math.sin(a) * s * .55;
        x.fillStyle = 'rgba(' + W + ',.9)'; x.beginPath(); x.arc(ex * Math.cos(rot) - ey * Math.sin(rot), ex * Math.sin(rot) + ey * Math.cos(rot), 3, 0, 6.3); x.fill();
      }
    }
    x.restore();
  }

  function hex(n) { var s = ''; for (var i = 0; i < n; i++) s += '0123456789ABCDEF'[Math.random() * 16 | 0]; return s; }

  function drawFrame(t) {
    x.setLineDash([2, 6]); x.strokeStyle = 'rgba(' + O + ',.28)'; x.lineWidth = 1;
    x.strokeRect(14.5, 14.5, W_ - 29, H_ - 29); x.setLineDash([]);
    x.strokeStyle = 'rgba(' + A + ',.7)';
    [[14, 14], [W_ - 14, 14], [14, H_ - 14], [W_ - 14, H_ - 14]].forEach(function (p) {
      x.beginPath(); x.moveTo(p[0] - 6, p[1]); x.lineTo(p[0] + 6, p[1]); x.moveTo(p[0], p[1] - 6); x.lineTo(p[0], p[1] + 6); x.stroke();
    });
  }
  function drawTraces(t, dt) {
    traces.forEach(function (tr) {
      x.strokeStyle = 'rgba(' + O + ',' + tr.a * .55 + ')'; x.lineWidth = 1; x.beginPath();
      tr.pts.forEach(function (p, i) { i ? x.lineTo(p[0], p[1]) : x.moveTo(p[0], p[1]); }); x.stroke();
      var e = tr.pts[tr.pts.length - 1];
      x.fillStyle = 'rgba(' + A + ',' + (tr.a + .2) + ')';
      if (tr.end) { x.beginPath(); x.arc(e[0], e[1], 2.4, 0, 6.3); x.stroke(); } else x.fillRect(e[0] - 2, e[1] - 2, 4, 4);
      tr.pulses.forEach(function (p) {
        p.d += p.v * dt; if (p.d > tr.tot + 40) p.d = -30;
        for (var k = 0; k < 7; k++) {
          var d = p.d - k * 5; if (d < 0 || d > tr.tot) continue; var q = pointAt(tr, d);
          x.fillStyle = 'rgba(' + (k ? O : W) + ',' + (1 - k / 7) * .9 + ')'; x.fillRect(q[0] - 1.5 + 0, q[1] - 1.5, 3, 3);
        }
      });
    });
  }
  function drawChips(t) {
    chips.forEach(function (c) {
      var g = .5 + .5 * Math.sin(t * 2 + c.x);
      if (c.main) { var gr = x.createRadialGradient(c.x, c.y, 0, c.x, c.y, 170); gr.addColorStop(0, 'rgba(' + O + ',' + (.16 + .1 * g) + ')'); gr.addColorStop(1, 'rgba(' + O + ',0)'); x.fillStyle = gr; x.fillRect(c.x - 170, c.y - 170, 340, 340); }
      x.strokeStyle = 'rgba(' + A + ',.9)'; x.lineWidth = 1.4; x.strokeRect(c.x - c.h, c.y - c.h, c.h * 2, c.h * 2);
      x.strokeStyle = 'rgba(' + O + ',.8)'; x.lineWidth = 1;
      for (var i = -3; i <= 3; i++) { var o = i * c.h / 4;
        x.beginPath(); x.moveTo(c.x + o, c.y - c.h); x.lineTo(c.x + o, c.y - c.h - 5); x.moveTo(c.x + o, c.y + c.h); x.lineTo(c.x + o, c.y + c.h + 5);
        x.moveTo(c.x - c.h, c.y + o); x.lineTo(c.x - c.h - 5, c.y + o); x.moveTo(c.x + c.h, c.y + o); x.lineTo(c.x + c.h + 5, c.y + o); x.stroke(); }
      x.fillStyle = 'rgba(' + W + ',' + (.5 + .5 * g) + ')'; x.fillRect(c.x - 3, c.y - 3, 6, 6);
      x.strokeRect(c.x - c.h * .5, c.y - c.h * .5, c.h, c.h);
    });
  }
  function drawRings(t) {
    rings.forEach(function (r) {
      x.lineWidth = r.w; x.strokeStyle = 'rgba(' + A + ',.75)'; x.setLineDash(r.dash ? [r.dash, 5] : []);
      var n = r.seg, a0 = t * r.sp;
      for (var i = 0; i < n; i++) { var s = a0 + i * 6.283 / n; x.beginPath(); x.arc(r.x, r.y, r.r, s, s + 6.283 / n * .62); x.stroke(); }
      x.setLineDash([]);
    });
  }
  function drawWidget(w, t) {
    var p = t * w.sp + w.ph;
    if (w.k === 'bars') {
      x.strokeStyle = 'rgba(' + O + ',.5)'; x.strokeRect(w.x, w.y, w.w, w.h);
      var n = 8, bw = (w.w - 12) / n;
      for (var i = 0; i < n; i++) { var hh = (.15 + .8 * Math.abs(Math.sin(p * 1.3 + i * 1.7))) * (w.h - 14); x.fillStyle = 'rgba(' + (i % 3 ? O : A) + ',.55)'; x.fillRect(w.x + 6 + i * bw, w.y + w.h - 7 - hh, bw - 3, hh); }
    } else if (w.k === 'load') {
      var f = (p * .25) % 1;
      x.strokeStyle = 'rgba(' + O + ',.5)'; x.strokeRect(w.x, w.y, 9, w.h);
      x.fillStyle = 'rgba(' + A + ',.85)'; x.fillRect(w.x + 2, w.y + w.h - 2 - f * (w.h - 4), 5, f * (w.h - 4));
      x.save(); x.translate(w.x + 20, w.y + w.h); x.rotate(-1.5708); x.fillStyle = 'rgba(' + O + ',.7)'; x.font = '9px ' + MONO; x.fillText('LOADING... ' + (f * 100 | 0) + '%', 0, 0); x.restore();
    } else if (w.k === 'buffer') {
      x.save(); x.beginPath(); x.rect(w.x, w.y, 8, w.h); x.clip();
      x.strokeStyle = 'rgba(' + R + ',.9)'; x.lineWidth = 4;
      for (var s = -w.h; s < w.h * 2; s += 11) { x.beginPath(); x.moveTo(w.x - 4, w.y + s + (p * 12 % 11)); x.lineTo(w.x + 12, w.y + s + 16 + (p * 12 % 11)); x.stroke(); }
      x.restore(); x.lineWidth = 1;
      x.save(); x.translate(w.x - 6, w.y); x.rotate(1.5708); x.fillStyle = 'rgba(' + W + ',.75)'; x.font = '10px ' + MONO; x.fillText('BUFFERING' + '...'.slice(0, 1 + (p * 2 | 0) % 3), 0, 0); x.restore();
    } else if (w.k === 'hex') {
      var r = 20; x.strokeStyle = 'rgba(' + A + ',.8)'; x.lineWidth = 1.3; x.beginPath();
      for (var k = 0; k < 6; k++) { var a = k * 1.0472 + .5236; x.lineTo(w.x + Math.cos(a) * r, w.y + Math.sin(a) * r); } x.closePath(); x.stroke();
      x.fillStyle = 'rgba(' + W + ',.85)'; x.font = '12px ' + MONO; x.textAlign = 'center'; x.fillText((p * 6 % 100 | 0), w.x, w.y + 4); x.textAlign = 'left';
      x.strokeStyle = 'rgba(' + O + ',.4)'; x.beginPath(); x.moveTo(w.x + r, w.y); x.lineTo(w.x + r + 40, w.y - 20); x.stroke();
    } else if (w.k === 'text') {
      if (!w.txt.length || (Math.random() < .03)) { w.txt = []; for (var l = 0; l < 6; l++) w.txt.push('0x' + hex(4) + ' ' + hex(6) + ' ' + hex(2)); }
      x.fillStyle = 'rgba(' + O + ',.55)'; x.font = '9px ' + MONO; w.txt.forEach(function (s, i) { x.fillText(s, w.x, w.y + i * 12); });
    } else if (w.k === 'flick') {
      var on = Math.sin(p * 9) > .2; x.fillStyle = 'rgba(' + A + ',' + (on ? .85 : .12) + ')'; x.fillRect(w.x, w.y, 12, 12);
      x.strokeStyle = 'rgba(' + O + ',.5)'; x.strokeRect(w.x - 5.5, w.y - 5.5, 23, 23);
    } else if (w.k === 'icon') {
      x.strokeStyle = 'rgba(' + A + ',.8)'; x.strokeRect(w.x, w.y, 24, 24); x.strokeRect(w.x + 7, w.y + 7, 10, 10);
      for (var q = 0; q < 4; q++) { x.fillRect(w.x + 3 + q * 6, w.y - 3, 2, 3); x.fillRect(w.x + 3 + q * 6, w.y + 24, 2, 3); }
    } else if (w.k === 'block') {
      var al = Math.max(0, Math.sin(p * 1.4) * .5 + .1) * .22; x.fillStyle = 'rgba(' + O + ',' + al + ')'; x.fillRect(w.x, w.y, w.w, w.h);
    }
  }
  function drawScan(t) {
    var y = ((t * 90) % (H_ + 400)) - 200, g = x.createLinearGradient(0, y - 60, 0, y + 2);
    g.addColorStop(0, 'rgba(' + O + ',0)'); g.addColorStop(1, 'rgba(' + O + ',.10)'); x.fillStyle = g; x.fillRect(0, y - 60, W_, 62);
    x.fillStyle = 'rgba(' + A + ',.25)'; x.fillRect(0, y, W_, 1);
  }

  addEventListener('pointermove', function (e) { mx = e.clientX / W_ - .5; my = e.clientY / H_ - .5; }, { passive: true });
  var last = 0, t0 = performance.now();
  function frame(now) {
    if (!reduce) requestAnimationFrame(frame);
    if (now - last < 33) return; var dt = Math.min((now - last) / 1000, .1); last = now;
    var t = (now - t0) / 1000; x.clearRect(0, 0, W_, H_);
    x.globalCompositeOperation = 'lighter';
    px_ += (mx - px_) * .06; py_ += (my - py_) * .06;
    widgets.forEach(function (w) { drawWidget(w, t); });
    drawTraces(t, dt); drawChips(t); drawRings(t); drawFrame(t); drawScan(t);
    drawParticles(t, dt); drawGlyphs(t, dt); objs.forEach(function (o) { drawObject(o, t); });
    x.globalCompositeOperation = 'source-over';
  }
  function init() { build(); buildExtra(); if (reduce) { last = 0; frame(performance.now()); } }
  init();
  addEventListener('resize', function () { clearTimeout(init._t); init._t = setTimeout(init, 200); });
  if (!reduce) requestAnimationFrame(frame);
})();
