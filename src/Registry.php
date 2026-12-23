<?php
declare(strict_types=1);

namespace CipherLab;

/**
 * Daftar cipher + metadata tampilan.
 */
final class Registry
{
    /** @return array<string,array<string,mixed>> */
    public static function meta(): array
    {
        return [
            'vigenere' => [
                'class' => VigenereCipher::class,
                'short' => 'Vg',
                'name'  => 'Vigenère Standard',
                'title' => 'Vigenère Cipher',
                'badge' => 26,
                'desc'  => 'Cipher substitusi polialfabetik menggunakan kunci yang diulang sepanjang pesan.',
                'card'  => 'Substitusi polialfabetik dengan kunci berulang.',
                'tags'  => ['26 huruf alfabet', 'Polialfabetik', 'Teks & File'],
                'cardTags' => ['26 huruf', 'Teks & File'],
            ],
            'autokey' => [
                'class' => AutoKeyVigenereCipher::class,
                'short' => 'Ak',
                'name'  => 'Auto-Key Vigenère',
                'title' => 'Auto-Key Vigenère',
                'badge' => 26,
                'desc'  => 'Varian Vigenère: kunci diperpanjang dengan plainteks sehingga tidak berulang.',
                'card'  => 'Kunci diperpanjang dengan plainteks itu sendiri.',
                'tags'  => ['26 huruf alfabet', 'Varian Vigenère', 'Teks & File'],
                'cardTags' => ['26 huruf', 'Varian'],
            ],
            'extended' => [
                'class' => ExtendedVigenereCipher::class,
                'short' => 'Ex',
                'name'  => 'Extended Vigenère',
                'title' => 'Extended Vigenère',
                'badge' => 256,
                'desc'  => 'Vigenère untuk 256 karakter ASCII — mendukung file teks maupun file biner apa pun.',
                'card'  => 'Bekerja di level byte, mendukung semua file biner.',
                'tags'  => ['256 karakter ASCII', 'File biner', 'Byte-level'],
                'cardTags' => ['256 ASCII', 'File biner'],
                'hot'   => true,
            ],
            'playfair' => [
                'class' => PlayfairCipher::class,
                'short' => 'Pf',
                'name'  => 'Playfair',
                'title' => 'Playfair Cipher',
                'badge' => 26,
                'desc'  => 'Cipher digraf berbasis matriks 5×5 — mengenkripsi dua huruf sekaligus.',
                'card'  => 'Enkripsi per bigram menggunakan matriks kunci 5×5.',
                'tags'  => ['26 huruf alfabet', 'Digraf', 'Teks & File'],
                'cardTags' => ['26 huruf', 'Digraf'],
            ],
            'affine' => [
                'class' => AffineCipher::class,
                'short' => 'Af',
                'name'  => 'Affine',
                'title' => 'Affine Cipher',
                'badge' => 26,
                'desc'  => 'Substitusi monoalfabetik dengan fungsi linear E(x) = (a·x + b) mod 26.',
                'card'  => 'Fungsi linear (a·x + b) mod 26 dengan validasi kunci.',
                'tags'  => ['26 huruf alfabet', 'Monoalfabetik', 'Teks & File'],
                'cardTags' => ['26 huruf', 'Monoalfabetik'],
            ],
            'hill' => [
                'class' => HillCipher::class,
                'short' => 'Hl',
                'name'  => 'Hill',
                'title' => 'Hill Cipher',
                'badge' => 26,
                'desc'  => 'Cipher poligrafik berbasis perkalian matriks n×n modulo 26.',
                'card'  => 'Perkalian matriks n×n dengan cek invers otomatis.',
                'tags'  => ['26 huruf alfabet', 'Poligrafik · matriks', 'Teks & File'],
                'cardTags' => ['26 huruf', 'Matriks'],
            ],
        ];
    }

    public static function has(string $id): bool
    {
        return isset(self::meta()[$id]);
    }

    public static function make(string $id): Cipher
    {
        $meta = self::meta();
        if (!isset($meta[$id])) {
            throw new CipherException('Algoritma tidak dikenal.');
        }
        $cls = $meta[$id]['class'];
        return new $cls();
    }
}
