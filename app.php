<?php
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/shell.php';

use CipherLab\Registry;

$id = (string) ($_GET['c'] ?? 'vigenere');
if (!Registry::has($id)) {
    $id = 'vigenere';
}
$meta = Registry::meta();
$m = $meta[$id];
$initMode = (($_GET['mode'] ?? '') === 'decrypt') ? 'decrypt' : 'encrypt';
$alpha = $id !== 'extended';

app_open($m['title'], $id, [['Beranda', 'index.php'], ['Cipher', 'app.php'], [$m['name'], '#']], 'app', $initMode);
?>
<div class="workspace" id="workspace" data-cipher="<?= e($id) ?>" data-alpha="<?= $alpha ? '1' : '0' ?>" data-init-mode="<?= $initMode ?>" data-max-mb="<?= MAX_UPLOAD_MB ?>">

  <div class="page-head">
    <div>
      <h1><?= e($m['title']) ?></h1>
      <p class="lead"><?= e($m['desc']) ?></p>
      <div class="tags">
        <?php foreach ($m['tags'] as $i => $t): ?>
          <span class="pill<?= $i === 0 ? ' pill-green' : '' ?>"><?= $t === 'Teks & File' || $t === 'File biner' ? icon('file', 13) : '' ?><?= e($t) ?></span>
        <?php endforeach; ?>
      </div>
    </div>
    <div class="seg seg-lg" id="modeToggle" role="tablist">
      <button type="button" class="active" data-mode="encrypt"><?= icon('lock', 16) ?> Enkripsi <small>P → C</small></button>
      <button type="button" data-mode="decrypt"><?= icon('lock-open', 16) ?> Dekripsi <small>C → P</small></button>
    </div>
  </div>

  <div class="machine">
    <!-- INPUT -->
    <section class="card io-card" id="inCard">
      <div class="card-head">
        <h3 id="inTitle">Plainteks</h3>
        <div class="seg sm" id="sourceToggle">
          <button type="button" class="active" data-source="text"><?= icon('text-align-start', 14) ?> Ketik Teks</button>
          <button type="button" data-source="file"><?= icon('upload', 14) ?> Unggah File</button>
        </div>
      </div>

      <div id="textPane">
        <?php if (!$alpha): ?>
        <div class="fmt-row" id="inFormat">
          <span>Format input:</span>
          <label><input type="radio" name="in_format" value="text" checked> Teks</label>
          <label><input type="radio" name="in_format" value="hex"> Hex</label>
          <label><input type="radio" name="in_format" value="base64"> Base64</label>
        </div>
        <?php endif; ?>
        <div class="textarea-wrap">
          <textarea id="inText" spellcheck="false" placeholder="Ketik plainteks di sini…"></textarea>
          <div class="ta-meta"><span id="inMeta">0 karakter</span><span id="inCount">0 / ∞</span></div>
        </div>
      </div>

      <div id="filePane" hidden>
        <input type="file" id="fileInput" hidden>
        <div class="dropzone" id="dropzone" tabindex="0">
          <?= icon('file-up', 28) ?>
          <p><strong>Tarik &amp; lepas file</strong>, atau klik untuk memilih</p>
          <small>Semua jenis file (teks maupun biner) · maks <?= MAX_UPLOAD_MB ?> MB</small>
        </div>
        <div class="filecard" id="fileCard" hidden>
          <span class="file-ext" id="fileExt">FILE</span>
          <div class="file-info"><strong id="fileName">-</strong><small id="fileMeta">-</small></div>
          <button type="button" class="icon-btn sm" id="fileRemove" aria-label="Hapus file"><?= icon('x', 16) ?></button>
        </div>
      </div>

      <div class="notice warn" id="inNotice">
        <?= icon('info', 16) ?>
        <span><?= $alpha ? 'Angka, spasi &amp; tanda baca otomatis dibuang (hanya A–Z diproses).' : 'Extended Vigenère memproses SEMUA byte, termasuk spasi &amp; simbol.' ?></span>
      </div>

      <div class="actions-row">
        <button type="button" class="btn btn-soft grow" id="resetBtn"><?= icon('rotate-ccw', 16) ?> Kosongkan</button>
      </div>
    </section>

    <!-- INTI MESIN: roda sandi -->
    <section class="core" aria-label="Roda sandi">
      <div class="disk-stage"><svg id="disk" viewBox="-160 -160 320 320" role="img" aria-label="Roda sandi"></svg></div>
      <div class="disk-keys" id="diskKeys"></div>
      <p class="disk-note" id="diskNote" aria-live="polite"></p>
      <button type="button" class="btn btn-primary run-core" id="runBtn"><?= icon('lock', 18) ?><span id="runLabel">Enkripsi Pesan</span></button>
    </section>

    <!-- OUTPUT -->
    <section class="card io-card out" id="outCard">
      <div class="card-head">
        <h3 id="outTitle">Cipherteks</h3>
        <span class="status ok" id="statusBadge" hidden><?= icon('check', 14) ?> Berhasil</span>
        <div class="seg sm push" id="viewToggle">
          <?php if ($alpha):
              $dv = $id === 'playfair' ? 'digraph' : ($id === 'hill' ? 'block' : 'group5'); ?>
            <button type="button" data-view="plain">Tanpa Spasi</button>
            <?php if ($id === 'playfair'): ?><button type="button" class="active" data-view="digraph">Bigram</button><?php endif; ?>
            <?php if ($id === 'hill'): ?><button type="button" class="active" data-view="block">Blok</button><?php endif; ?>
            <button type="button"<?= $dv === 'group5' ? ' class="active"' : '' ?> data-view="group5">Grup 5</button>
          <?php else: ?>
            <button type="button" class="active" data-view="hex">Hex</button>
            <button type="button" data-view="base64">Base64</button>
            <button type="button" data-view="text">Teks</button>
            <button type="button" data-view="file">File</button>
          <?php endif; ?>
        </div>
      </div>

      <div class="outbox" id="outBox" data-empty="Hasil akan muncul di sini setelah Anda menekan tombol proses."></div>
      <div class="notice err" id="errBox" hidden></div>

      <div class="statbar" id="statBar"><?= icon('clock', 15) ?><span id="statText">Belum ada proses.</span></div>

      <div class="actions-row multi">
        <button type="button" class="btn btn-soft" id="copyBtn" disabled><?= icon('copy', 16) ?> Salin</button>
        <a class="btn btn-soft disabled" id="dlBtn" href="#" aria-disabled="true"><?= icon('download', 16) ?><span id="dlLabel">Unduh .txt</span></a>
        <button type="button" class="btn btn-soft" id="reuseBtn" disabled><?= icon('repeat', 16) ?> Pakai sbg Input</button>
      </div>
    </section>
  </div>

  <?php include __DIR__ . '/includes/config/' . $id . '.php'; ?>

  <section class="card vis" id="visCard">
    <h3 class="card-title"><?= icon('eye', 18) ?> Visualisasi Proses</h3>
    <p class="muted" id="visSub">Jalankan proses untuk melihat langkah per langkah.</p>
    <div id="visBody" class="vis-body"></div>
  </section>

  <!-- bar aksi mobile -->
  <div class="mobile-bar"><button type="button" class="btn btn-primary grow" id="runBtnM"><?= icon('lock', 18) ?><span id="runLabelM">Enkripsi Pesan</span></button></div>
</div>

<script src="<?= asset('assets/js/disk.js') ?>" defer></script>
<?php app_close();
