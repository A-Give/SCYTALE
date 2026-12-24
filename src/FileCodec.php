<?php
declare(strict_types=1);

namespace CipherLab;

/**
 * Cipher 26 huruf hanya bisa memproses A-Z. Agar file biner (gambar, PDF, dll.)
 * bisa dikembalikan utuh, tiap byte diubah menjadi dua huruf sebelum dienkripsi.
 * Huruf J dan X sengaja tidak dipakai: J digabung dengan I pada Playfair,
 * sedangkan X adalah huruf pengisi Playfair dan Hill sehingga aman dibuang.
 */
final class FileCodec
{
    private const HEX = '0123456789abcdef';
    private const ABC = 'ABCDEFGHIKLMNOPQ';
    private const MARK = 'FIKEBINAPO';
    public const MAX_BYTES = 20 * 1024 * 1024;

    public static function isPlainText(string $data, string $name): bool
    {
        return preg_match('/\.(txt|md|csv|log)$/i', $name) === 1
            && strpos($data, "\0") === false
            && mb_check_encoding($data, 'UTF-8');
    }

    public static function encode(string $data): string
    {
        return self::MARK . strtr(bin2hex($data), self::HEX, self::ABC);
    }

    /** Mengembalikan byte asli, atau null bila hasil dekripsi bukan file biner. */
    public static function decode(string $letters): ?string
    {
        if (strncmp(str_replace('X', '', substr($letters, 0, 40)), self::MARK, strlen(self::MARK)) !== 0) {
            return null;
        }
        $body = substr(str_replace('X', '', $letters), strlen(self::MARK));
        if ($body === '' || strlen($body) % 2 !== 0 || strspn($body, self::ABC) !== strlen($body)) {
            return null;
        }
        return (string) hex2bin(strtr($body, self::ABC, self::HEX));
    }
}
