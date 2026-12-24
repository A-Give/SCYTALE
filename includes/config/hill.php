<?php include __DIR__ . '/_head.php'; ?>
  <div class="cfg-grid hl">
    <div>
      <div class="field">
        <label>Ukuran matriks</label>
        <div class="seg" id="hillSize"><button type="button" data-n="2">2 × 2</button><button type="button" class="active" data-n="3">3 × 3</button><button type="button" data-n="4">4 × 4</button></div>
      </div>
      <div class="field">
        <label>Input kunci</label>
        <div class="seg" id="hillMode"><button type="button" class="active" data-km="matrix">Matriks</button><button type="button" data-km="text">Teks kunci</button></div>
      </div>
      <div class="field" id="hillTextWrap" hidden>
        <input type="text" id="hillText" class="mono-in" value="GYBNQKURP" autocomplete="off" spellcheck="false">
      </div>
      <small class="hint" id="hillEq">Teks setara: GYBNQKURP</small>
      <small class="hint">Plainteks diisi X bila panjang bukan kelipatan n.</small>
    </div>
    <div class="matrix-wrap" id="hillMatrixWrap">
      <span class="eyebrow">Matriks kunci K</span>
      <div class="hl-matrix" id="hillMatrix"></div>
    </div>
    <div class="matrix-wrap">
      <span class="eyebrow">Invers K⁻¹ (mod 26)</span>
      <div class="hl-matrix inv" id="hillInverse"><span class="muted">—</span></div>
    </div>
    <div class="validity" id="hillValid"></div>
  </div>
</section>
