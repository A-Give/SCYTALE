<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/shell.php';

use CipherLab\Registry;

page_head('Enkripsi klasik', 'landing');
$meta = Registry::meta();
?>
<header class="lp-nav">
  <div class="wrap lp-nav-in">
    <a class="brand" href="index.php"><?= logo(36) ?><strong class="wordmark"><?= APP_NAME ?></strong></a>
    <nav class="lp-links" id="lpLinks">
      <a href="#algoritma">Algoritma</a><a href="panduan.php">Panduan</a>
    </nav>
    <a class="btn btn-primary sm" href="app.php"><?= icon('arrow-right', 16) ?> Buka Workspace</a>
  </div>
</header>

<section class="wrap hero">
  <div class="hero-text">
    <h1>Enkripsi klasik.</h1>
    <p class="lead">Enkripsi dan dekripsi pesan teks maupun file dengan Vigenère, Auto-Key, Extended, Playfair, Affine, dan Hill — lengkap dengan visualisasi langkah per langkah.</p>
    <div class="hero-cta">
      <a class="btn btn-primary" href="app.php"><?= icon('lock', 18) ?> Mulai Enkripsi</a>
      <a class="btn btn-soft" href="panduan.php"><?= icon('book-open', 18) ?> Pelajari Algoritma</a>
    </div>
  </div>

  <div class="demo card" aria-hidden="true">
    <div class="demo-bar"><i style="background:#FF6B7A"></i><i style="background:#FFC56B"></i><i style="background:#2EE6A8"></i><span>scytale.app / vigenere</span></div>
    <div class="demo-body">
      <div class="demo-top"><div class="seg sm"><button class="active"><?= icon('lock', 13) ?> Enkripsi</button><button><?= icon('lock-open', 13) ?> Dekripsi</button></div><span class="pill"><?= icon('grid-2x2', 12) ?> Vigenère</span></div>
      <span class="eyebrow">Plainteks</span><div class="demo-box">Serang saat fajar</div>
      <span class="eyebrow">Kunci</span><div class="demo-box focus mono"><?= icon('key', 15) ?> SANDI</div>
      <div class="demo-arrow"><?= icon('chevron-down', 18) ?></div>
      <span class="eyebrow">Cipherteks</span><div class="demo-box out mono"><?= e(implode(' ', str_split((new \CipherLab\VigenereCipher())->encrypt('Serang saat fajar', ['key' => 'SANDI'])['output'], 5))) ?></div>
      <small class="muted"><?= icon('check', 12) ?> Selesai dalam 0,08 ms · hasil nyata algoritma Vigenère</small>
    </div>
  </div>
</section>

<section class="wrap sec" id="algoritma">
  <span class="eyebrow">Algoritma</span>
  <h2>Enam cipher klasik.</h2>
  <p class="muted">Setiap algoritma punya panel kunci &amp; visualisasi yang disesuaikan.</p>
  <div class="algo-grid">
    <?php foreach ($meta as $id => $m): ?>
    <div class="card algo-card<?= $id === 'vigenere' ? ' featured' : '' ?>">
      <span class="chip-ico lg<?= $id === 'vigenere' ? ' on' : '' ?>"><?= e($m['short']) ?></span>
      <h3><a class="algo-title" href="app.php?c=<?= $id ?>"><?= e($m['name']) ?></a></h3>
      <p><?= e($m['card']) ?></p>
      <div class="algo-foot"><span class="tags"><?php foreach ($m['cardTags'] as $i => $t): ?><span class="pill<?= (!empty($m['hot'])) ? ' pill-green' : '' ?>"><?= e($t) ?></span><?php endforeach; ?></span></div>
      <div class="algo-actions" style="margin-top:16px"><a href="app.php?c=<?= $id ?>&amp;mode=encrypt"><?= icon('lock', 14) ?> Enkripsi</a><a href="app.php?c=<?= $id ?>&amp;mode=decrypt"><?= icon('lock-open', 14) ?> Dekripsi</a></div>
    </div>
    <?php endforeach; ?>
  </div>
</section>

<footer class="lp-foot"><div class="wrap lp-foot-in"><span class="brand"><?= logo(28) ?><span class="wordmark">Scytale</span></span><span class="term">root@scytale:~$ <b>status --local</b> [ SECURE ] data tidak keluar dari perangkat<i></i></span></div></footer>
<script src="<?= asset('assets/js/app.js') ?>" defer></script>
<script src="<?= asset('assets/js/theme.js') ?>"></script>
</body>
</html>
