<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/shell.php';

use CipherLab\Registry;

$guide = [
    'vigenere' => ['Cipher substitusi polialfabetik. Setiap huruf digeser sejauh huruf kunci yang diulang.',
        ['E: C = (P + K) mod 26', 'D: P = (C − K) mod 26'],
        'Plainteks ATTACKATDAWN, kunci LEMON → LXFOPVEFRNHR'],
    'autokey' => ['Varian Vigenère: aliran kunci = kunci awal diikuti plainteks, sehingga kunci tidak berulang.',
        ['K = kunci ‖ P', 'E: C = (P + K) mod 26', 'D: P = (C − K) mod 26 (K diambil dari P hasil dekripsi)'],
        'Plainteks ATTACKATDAWN, kunci QUEENLY → QNXEPVYTWTWP'],
    'extended' => ['Vigenère pada 256 nilai byte, sehingga dapat memproses teks apa pun dan file biner.',
        ['E: C = (P + K) mod 256', 'D: P = (C − K) mod 256'],
        'Byte 0x25 + kunci 0x52 = 0x77. Hasil enkripsi ditampilkan sebagai Hex / Base64 atau diunduh sebagai file.'],
    'playfair' => ['Cipher digraf dengan matriks kunci 5×5 (J digabung I). Pesan dipecah menjadi bigram.',
        ['Baris sama → geser 1 ke kanan', 'Kolom sama → geser 1 ke bawah', 'Persegi → tukar kolom', 'Dekripsi: arah geser dibalik'],
        'Kunci MONARCHY, plainteks "Rahasia negara ini" → MR BO XS RA FI RM BS AG'],
    'affine' => ['Substitusi monoalfabetik linear. Kunci a harus relatif prima dengan 26.',
        ['E: C = (a·P + b) mod 26', 'D: P = a⁻¹·(C − b) mod 26', 'a valid: 1, 3, 5, 7, 9, 11, 15, 17, 19, 21, 23, 25'],
        'a = 5, b = 8, plainteks AFFINECIPHER → IHHWVCSWFRCP'],
    'hill' => ['Cipher poligrafik: blok n huruf dikalikan matriks kunci n×n modulo 26. Matriks harus punya invers.',
        ['E: C = K·P mod 26', 'D: P = K⁻¹·C mod 26', 'Syarat: gcd(det(K) mod 26, 26) = 1'],
        'Kunci GYBNQKURP (3×3), plainteks ACT → POH'],
];

app_open('Panduan Algoritma', 'panduan', [['Beranda', 'index.php'], ['Panduan', '#']]);
?>
<div class="page-head"><div><h1>Panduan Algoritma</h1><p class="lead">Ringkasan rumus dan contoh untuk keenam cipher. Klik kartu untuk mencobanya.</p></div></div>
<div class="guide-grid">
<?php foreach (Registry::meta() as $id => $m): [$d, $f, $ex] = $guide[$id]; ?>
  <a class="card guide-card" href="app.php?c=<?= $id ?>">
    <div class="gc-top"><span class="chip-ico lg"><?= e($m['short']) ?></span><h3><?= e($m['name']) ?></h3></div>
    <p><?= e($d) ?></p>
    <div class="formula flat"><?php foreach ($f as $line): ?><div><?= e($line) ?></div><?php endforeach; ?></div>
    <div class="notice info"><?= icon('sparkles', 15) ?><span><?= e($ex) ?></span></div>
  </a>
<?php endforeach; ?>
</div>
<div class="card" style="margin-top:20px">
  <h3 class="card-title"><?= icon('info', 18) ?> Aturan umum untuk cipher 26 huruf</h3>
  <p class="muted">Hanya karakter A–Z yang dienkripsi. Angka, spasi, dan tanda baca dibuang dari plainteks dan cipherteks. Huruf kecil otomatis diubah menjadi kapital. Karena itu hasil dekripsi berupa huruf kapital tanpa spasi.</p>
</div>
<?php app_close();
