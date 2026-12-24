<?php include __DIR__ . '/_head.php'; ?>
  <div class="cfg-grid af">
    <div>
      <div class="field">
        <label>Kunci a (harus relatif prima dengan 26)</label>
        <div class="chips" id="aChips">
          <?php foreach (\CipherLab\AffineCipher::VALID_A as $a): ?>
            <button type="button" class="chip-num<?= $a === 5 ? ' active' : '' ?>" data-a="<?= $a ?>"><?= $a ?></button>
          <?php endforeach; ?>
        </div>
        <small class="hint">Nilai lain (mis. 13 atau 2) dinonaktifkan karena tidak punya invers modulo 26.</small>
      </div>
      <div class="field">
        <label for="bNum">Kunci b (pergeseran 0–25)</label>
        <div class="b-row">
          <div class="stepper">
            <button type="button" id="bMinus" aria-label="Kurangi"><?= icon('minus', 16) ?></button>
            <input type="number" id="bNum" min="0" max="25" value="8">
            <button type="button" id="bPlus" aria-label="Tambah"><?= icon('plus', 16) ?></button>
          </div>
          <div class="range-wrap"><input type="range" id="bRange" min="0" max="25" value="8"><div class="range-lab"><span>0</span><span>25</span></div></div>
        </div>
      </div>
      <div class="field">
        <label for="aManual">Atau ketik a manual (untuk uji validasi)</label>
        <input type="text" id="aManual" class="plain-in" inputmode="numeric" placeholder="mis. 13" autocomplete="off">
      </div>
    </div>
    <div>
      <div class="formula tall" id="formula" data-enc="" data-dec="">
        <span class="eyebrow">Rumus</span><div id="formulaBody"></div>
      </div>
      <div class="notice err" id="keyError" hidden></div>
    </div>
  </div>
</section>
