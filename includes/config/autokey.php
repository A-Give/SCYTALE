<?php include __DIR__ . '/_head.php'; ?>
  <div class="cfg-grid">
    <div class="field">
      <label for="key">Kunci awal (primer)</label>
      <div class="input-wrap"><input type="text" id="key" class="mono-in" value="KUNCI" autocomplete="off" spellcheck="false"><span class="suffix" id="keyCount">5 huruf</span></div>
      <small class="hint" id="keyHint">Setelah kunci habis, plainteks itu sendiri dipakai sebagai lanjutan kunci.</small>
    </div>
    <div class="field">
      <label>Aliran kunci (keystream)</label>
      <div class="readout mono" id="keyPreview"><span class="k-primer">KUNCI</span><span>SERANGAN…</span></div>
    </div>
    <div class="formula" id="formula" data-enc="K = kunci ‖ P<br>C = (P + K) mod 26" data-dec="K = kunci ‖ P (P hasil dekripsi)<br>P = (C − K) mod 26">
      <span class="eyebrow">Rumus</span><div id="formulaBody"></div>
    </div>
  </div>
</section>
