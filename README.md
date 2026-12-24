# Scytale — Project Akhir Kriptografi

Aplikasi web (PHP + HTML/CSS/JavaScript) untuk enkripsi & dekripsi klasik:

| No | Algoritma | Alfabet |
|----|-----------|---------|
| 1 | Vigenère Cipher standar | 26 huruf |
| 2 | Auto-Key Vigenère Cipher | 26 huruf |
| 3 | Extended Vigenère Cipher | 256 karakter ASCII (byte) |
| 4 | Playfair Cipher | 26 huruf (J = I) |
| 5 | Affine Cipher | 26 huruf |
| 6 | Hill Cipher (2×2 – 4×4) | 26 huruf |

Input bisa diketik atau berupa file sembarang (teks / biner, maks 50 MB). Kunci dimasukkan pengguna, panjang bebas.
Cipher 26 huruf hanya memproses A–Z; angka, spasi, dan tanda baca dibuang dari plainteks dan cipherteks.

Menu sidebar tersedia dalam dua kelompok: **Enkripsi (Plainteks → Cipherteks)** dan **Dekripsi (Cipherteks → Plainteks)** untuk keenam algoritma
(juga bisa lewat URL `app.php?c=hill&mode=decrypt`).

## Cara menjalankan

**Windows:** klik dua kali `start.bat` → browser terbuka di http://localhost:8000
**Linux / macOS:** `./start.sh`
**Manual:** `php -d upload_max_filesize=50M -d post_max_size=60M -S localhost:8000`

Syarat: PHP 8.0+ (tanpa composer, tanpa database, tanpa internet — font & ikon sudah disertakan).
Bisa juga disalin ke folder `htdocs` XAMPP lalu buka http://localhost/cipherlab/ (`.htaccess` sudah menaikkan batas upload).

## Struktur

```
index.php        halaman landing
app.php          workspace (?c=vigenere|autokey|extended|playfair|affine|hill)
panduan.php      panduan rumus
api.php          endpoint proses (enkripsi/dekripsi) & preview kunci
download.php     unduh hasil sementara
src/             implementasi algoritma (satu kelas per cipher)
includes/        bootstrap, layout, panel konfigurasi tiap cipher
assets/          css, js, font Alegreya Sans, Courier Prime & Cinzel, ikon
tests/run_tests.php   unit test (56 kasus) →  php tests/run_tests.php
```

## Pengujian

`php tests/run_tests.php` menjalankan 56 kasus uji: test vector klasik (LEMON, QUEENLY, PLAYFAIR EXAMPLE,
Affine a=5 b=8, Hill GYBNQKURP), round-trip semua 256 nilai byte, semua 12×26 kombinasi kunci Affine, dan validasi kunci tidak valid.
