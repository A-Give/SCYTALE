<?php
declare(strict_types=1);

namespace CipherLab;

/**
 * Kelas dasar semua cipher.
 *
 * Kontrak:
 *  - encrypt()/decrypt() menerima data mentah (string byte) + parameter kunci.
 *  - Mengembalikan array:
 *      'output' => string   hasil (huruf A-Z untuk cipher 26 huruf, byte mentah untuk Extended)
 *      'unit'   => string   satuan statistik ('huruf' | 'byte')
 *      'count'  => int      jumlah unit yang diproses
 *      'steps'  => array    data visualisasi untuk UI
 *  - preview() memvalidasi kunci & mengembalikan info ringkas untuk panel konfigurasi.
 *  - Kesalahan input/kunci dilempar sebagai CipherException.
 */
abstract class Cipher
{
    public const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';

    /** Batas jumlah sel pada visualisasi. */
    public const VIS_LIMIT = 30;

    abstract public function id(): string;

    /** @param array<string,mixed> $params */
    abstract public function encrypt(string $data, array $params): array;

    /** @param array<string,mixed> $params */
    abstract public function decrypt(string $data, array $params): array;

    /** @param array<string,mixed> $params */
    abstract public function preview(array $params): array;

    /** Apakah cipher ini bekerja pada 26 huruf (true) atau 256 byte (false). */
    public function isAlphabetic(): bool
    {
        return true;
    }

    // ------------------------------------------------------------------
    // Helper bersama
    // ------------------------------------------------------------------

    /**
     * Ambil hanya huruf A-Z (kapital). Angka, spasi, tanda baca, dan byte lain dibuang.
     * Spesifikasi tugas butir 2.
     */
    public static function lettersOnly(string $s): string
    {
        return strtoupper((string) preg_replace('/[^A-Za-z]/', '', $s));
    }

    /** Huruf kapital -> angka 0..25 (array). */
    public static function toNumbers(string $letters): array
    {
        $out = [];
        $n = strlen($letters);
        for ($i = 0; $i < $n; $i++) {
            $out[] = ord($letters[$i]) - 65;
        }
        return $out;
    }

    /** Angka 0..25 -> huruf kapital. */
    public static function toLetters(array $nums): string
    {
        $s = '';
        foreach ($nums as $v) {
            $s .= chr(65 + (((int) $v % 26) + 26) % 26);
        }
        return $s;
    }

    public static function mod(int $a, int $m): int
    {
        return (($a % $m) + $m) % $m;
    }

    public static function gcd(int $a, int $b): int
    {
        $a = abs($a);
        $b = abs($b);
        while ($b !== 0) {
            [$a, $b] = [$b, $a % $b];
        }
        return $a;
    }

    /** Invers perkalian modulo m, atau null bila tidak ada. */
    public static function modInverse(int $a, int $m): ?int
    {
        $a = self::mod($a, $m);
        for ($x = 1; $x < $m; $x++) {
            if (($a * $x) % $m === 1) {
                return $x;
            }
        }
        return null;
    }

    /** Kunci berupa huruf saja; wajib minimal 1 huruf. */
    protected static function requireLetterKey(mixed $raw, string $label = 'Kunci'): string
    {
        $key = self::lettersOnly((string) ($raw ?? ''));
        if ($key === '') {
            throw new CipherException($label . ' wajib berisi minimal 1 huruf (A–Z).');
        }
        return $key;
    }

    protected static function requireLetters(string $data, string $what = 'Pesan'): string
    {
        $letters = self::lettersOnly($data);
        if ($letters === '') {
            throw new CipherException($what . ' tidak mengandung huruf A–Z yang bisa diproses.');
        }
        return $letters;
    }
}
