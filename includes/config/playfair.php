<?php include __DIR__ . '/_head.php'; ?>
  <div class="cfg-grid pf">
    <div>
      <div class="field">
        <label for="key">Kunci</label>
        <div class="input-wrap"><input type="text" id="key" class="mono-in" value="MONARCHY" autocomplete="off" spellcheck="false"><span class="suffix" id="keyCount">8 huruf unik</span></div>
        <small class="hint" id="keyHint">&nbsp;</small>
      </div>
      <div class="rules">
        <span class="eyebrow">Aturan</span>
        <ul>
          <li>Huruf J digabung menjadi I (matriks 25 huruf)</li>
          <li>Huruf kembar dalam satu bigram disisipi X</li>
          <li>Panjang ganjil ditambah X di akhir</li>
          <li>Persegi → tukar kolom · Baris → geser kanan · Kolom → geser bawah</li>
        </ul>
      </div>
    </div>
    <div class="matrix-wrap">
      <span class="eyebrow">Matriks kunci 5 × 5</span>
      <div class="pf-grid" id="pfMatrix"></div>
      <div class="pf-legend"><span><i class="lg-key"></i>Dari kunci</span><span><i class="lg-rest"></i>Sisa alfabet</span></div>
    </div>
  </div>
</section>
