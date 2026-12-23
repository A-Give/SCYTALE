<?php include __DIR__ . '/_head.php'; ?>
  <div class="cfg-grid">
    <div class="field">
      <label for="key">Kunci (semua karakter ASCII)</label>
      <div class="input-wrap"><input type="text" id="key" class="mono-in" value="Rahasia#2026" autocomplete="off" spellcheck="false"><span class="suffix" id="keyCount">12 byte</span></div>
      <small class="hint" id="keyHint">Huruf, angka, simbol &amp; spasi valid. Dihitung per byte (0–255).</small>
    </div>
    <div class="field">
      <label>Representasi kunci (hex)</label>
      <div class="readout mono" id="keyPreview">52 61 68 61 73 69 61 23…</div>
    </div>
    <div class="formula" id="formula" data-enc="C = (P + K) mod 256" data-dec="P = (C − K) mod 256">
      <span class="eyebrow">Rumus</span><div id="formulaBody"></div>
    </div>
  </div>
</section>
