<?php include __DIR__ . '/_head.php'; ?>
  <div class="cfg-grid">
    <div class="field">
      <label for="key">Kunci (panjang bebas)</label>
      <div class="input-wrap"><input type="text" id="key" class="mono-in" value="SANDI" autocomplete="off" spellcheck="false"><span class="suffix" id="keyCount">5 huruf</span></div>
      <small class="hint" id="keyHint">Hanya huruf A–Z yang dipakai. Spasi &amp; simbol pada kunci diabaikan.</small>
    </div>
    <div class="field">
      <label>Pratinjau kunci berulang</label>
      <div class="readout mono" id="keyPreview">SANDISANDISAND…</div>
    </div>
    <div class="formula" id="formula" data-enc="C = (P + K) mod 26" data-dec="P = (C − K) mod 26">
      <span class="eyebrow">Rumus</span><div id="formulaBody"></div>
    </div>
  </div>
</section>
