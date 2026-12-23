<?php
declare(strict_types=1);

use CipherLab\Registry;

function page_head(string $title, string $bodyClass = ''): void
{
    ?>
<!DOCTYPE html>
<html lang="id">
<head>
<script>try{document.documentElement.dataset.theme=localStorage.getItem('theme')||'dark'}catch(e){}</script>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= e($title) ?> · <?= APP_NAME ?></title>
<meta name="description" content="Scytale — enkripsi & dekripsi klasik: Vigenère, Auto-Key, Extended, Playfair, Affine, Hill.">
<link rel="icon" href="assets/img/logo.png" type="image/png">
<link rel="apple-touch-icon" href="assets/img/logo.png">
<meta name="theme-color" content="#170D07">
<link rel="preload" href="assets/fonts/alegreya-sans-latin-400-normal.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= asset('assets/css/style.css') ?>">
<link rel="stylesheet" href="<?= asset('assets/css/studio.css') ?>">
</head>
<body class="<?= e($bodyClass) ?>">
<div class="bg-fx" aria-hidden="true"><i class="orb o1"></i><i class="orb o2"></i><i class="orb o3"></i><i class="orb o5"></i></div>
<canvas id="hud" aria-hidden="true"></canvas>
<script src="<?= asset('assets/js/hud.js') ?>" defer></script>
<?php
}

function logo(int $size = 40): string
{
    return '<img class="logo-mark" style="--s:' . $size . 'px" src="' . asset('assets/img/logo.png') . '" width="' . $size . '" height="' . $size . '" alt="">';
}

/** Sidebar + topbar untuk halaman workspace. $active = id cipher | 'panduan'. */
function app_open(string $title, string $active, array $crumb, string $bodyClass = 'app', string $activeMode = 'encrypt'): void
{
    page_head($title, $bodyClass);
    $meta = Registry::meta();
    ?>
<div class="scrim" id="scrim"></div>
<div class="content">
  <header class="topbar">
    <a class="brand" href="index.php"><?= logo(36) ?><strong class="wordmark"><?= APP_NAME ?></strong></a>
    <div class="searchbox" id="searchBox">
      <?= icon('search', 16) ?>
      <input type="text" id="searchInput" placeholder="Cari algoritma…" autocomplete="off" aria-label="Cari algoritma">
      <kbd>⌘K</kbd>
      <div class="search-results" id="searchResults" hidden>
        <?php foreach ($meta as $id => $m): ?>
          <a href="app.php?c=<?= $id ?>&amp;mode=<?= e($activeMode) ?>" data-name="<?= e(strtolower($m['name'] . ' ' . $m['desc'])) ?>"><span class="chip-ico"><?= e($m['short']) ?></span><?= e($m['name']) ?></a>
        <?php endforeach; ?>
      </div>
    </div>
    <a class="btn btn-ghost sm<?= $active === 'panduan' ? ' current' : '' ?>" href="panduan.php" aria-label="Panduan"><?= icon('book-open', 16) ?><span class="hide-sm">Panduan</span></a>
    <button class="btn btn-ghost sm" type="button" data-open-history aria-label="Riwayat"><?= icon('clock', 16) ?><span class="hide-sm">Riwayat</span></button>
  </header>
  <nav class="dock" aria-label="Pilih algoritma">
    <?php foreach ($meta as $id => $m): ?>
      <a class="dock-item<?= ($active === $id) ? ' active' : '' ?>" data-cipher="<?= $id ?>" href="app.php?c=<?= $id ?>&amp;mode=<?= e($activeMode) ?>"<?= ($active === $id) ? ' aria-current="page"' : '' ?>>
        <span class="dock-glyph"><?= e($m['short']) ?></span>
        <span class="dock-text"><span class="nav-text"><?= e($m['name']) ?></span><small><?= $id === 'extended' ? '256 byte' : '26 huruf' ?></small></span>
      </a>
    <?php endforeach; ?>
  </nav>
  <main class="main">
<?php
}

function app_close(): void
{
    ?>
    <p class="term">root@scytale:~$ <b>status --local</b> [ SECURE ] data tidak keluar dari perangkat<i></i></p>
  </main>
</div>

<aside class="drawer" id="historyDrawer" hidden>
  <div class="drawer-head"><h3><?= icon('history', 18) ?> Riwayat Proses</h3>
    <div><button class="btn btn-ghost sm danger-text" type="button" id="historyClear"><?= icon('trash-2', 14) ?> Hapus semua</button>
    <button class="icon-btn" type="button" id="historyClose" aria-label="Tutup"><?= icon('x', 18) ?></button></div></div>
  <div class="drawer-body" id="historyList"></div>
</aside>
<div class="toasts" id="toasts" aria-live="polite"></div>
<script src="<?= asset('assets/js/app.js') ?>" defer></script>
<script src="<?= asset('assets/js/theme.js') ?>"></script>
</body>
</html>
<?php
}
