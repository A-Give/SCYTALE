<?php
declare(strict_types=1);

namespace CipherLab;

/**
 * Extended Vigenere Cipher (256 karakter ASCII / byte).
 *   C_i = (P_i + K_(i mod m)) mod 256
 *   P_i = (C_i - K_(i mod m)) mod 256
 * Bekerja di level byte sehingga mendukung file teks maupun biner.
 */
final class ExtendedVigenereCipher extends Cipher
{
    public function id(): string
    {
        return 'extended';
    }

    public function isAlphabetic(): bool
    {
        return false;
    }

    public function encrypt(string $data, array $params): array
    {
        return $this->run($data, $this->keyBytes($params), true);
    }

    public function decrypt(string $data, array $params): array
    {
        return $this->run($data, $this->keyBytes($params), false);
    }

    /** @return int[] */
    private function keyBytes(array $params): array
    {
        $key = (string) ($params['key'] ?? '');
        if ($key === '') {
            throw new CipherException('Kunci wajib diisi (minimal 1 karakter).');
        }
        return array_values(unpack('C*', $key));
    }

    /** @param int[] $kb */
    private function run(string $data, array $kb, bool $encrypt): array
    {
        $n = strlen($data);
        if ($n === 0) {
            throw new CipherException($encrypt ? 'Plainteks kosong.' : 'Cipherteks kosong.');
        }
        $m = count($kb);
        $sign = $encrypt ? 1 : -1;

        // tabel ord/chr agar loop cepat (penting untuk file besar)
        $chr = [];
        for ($i = 0; $i < 256; $i++) {
            $chr[$i] = chr($i);
        }
        $shift = array_map(static fn(int $k): int => $sign * $k, $kb);

        $out = $data; // salin; dimodifikasi in-place per byte
        $j = 0;
        for ($i = 0; $i < $n; $i++) {
            $out[$i] = $chr[(ord($data[$i]) + $shift[$j] + 256) & 255];
            if (++$j === $m) {
                $j = 0;
            }
        }

        return [
            'output' => $out,
            'unit'   => 'byte',
            'count'  => $n,
            'steps'  => $this->steps($data, $out, $kb, $encrypt),
        ];
    }

    /** @param int[] $kb */
    private function steps(string $in, string $out, array $kb, bool $encrypt): array
    {
        $N = 16;
        $m = count($kb);
        $len = min($N, strlen($in));
        $offset = $hexIn = $chars = $keyRow = $hexOut = [];
        for ($i = 0; $i < $len; $i++) {
            $b = ord($in[$i]);
            $offset[] = strtoupper(str_pad(dechex($i), 2, '0', STR_PAD_LEFT));
            $hexIn[] = strtoupper(str_pad(dechex($b), 2, '0', STR_PAD_LEFT));
            $chars[] = ($b >= 32 && $b < 127) ? chr($b) : '·';
            $keyRow[] = strtoupper(str_pad(dechex($kb[$i % $m]), 2, '0', STR_PAD_LEFT));
            $hexOut[] = strtoupper(str_pad(dechex(ord($out[$i])), 2, '0', STR_PAD_LEFT));
        }
        $p0 = ord($in[0]);
        $k0 = $kb[0];
        $o0 = ord($out[0]);
        $note = $encrypt
            ? sprintf('Contoh: 0x%02X(%d) + 0x%02X(%d) = %d mod 256 = %d → 0x%02X', $p0, $p0, $k0, $k0, $p0 + $k0, $o0, $o0)
            : sprintf('Contoh: 0x%02X(%d) − 0x%02X(%d) = %d mod 256 = %d → 0x%02X', $p0, $p0, $k0, $k0, $p0 - $k0, $o0, $o0);

        return [
            'type'     => 'rows',
            'mono'     => 'hex',
            'subtitle' => 'Operasi per byte pada ' . $len . ' byte pertama. Nilai ditampilkan dalam heksadesimal.',
            'rows'     => [
                ['label' => 'Offset', 'cells' => $offset, 'kind' => 'head'],
                ['label' => $encrypt ? 'Plain' : 'Cipher', 'cells' => $hexIn, 'kind' => 'base'],
                ['label' => 'Char', 'cells' => $chars, 'kind' => 'dim'],
                ['label' => 'Kunci', 'cells' => $keyRow, 'kind' => 'key'],
                ['label' => $encrypt ? 'Cipher' : 'Plain', 'cells' => $hexOut, 'kind' => 'out'],
            ],
            'note'     => $note,
            'truncated' => 0,
        ];
    }

    public function preview(array $params): array
    {
        $key = (string) ($params['key'] ?? '');
        if ($key === '') {
            return ['valid' => false, 'message' => 'Kunci wajib diisi (minimal 1 karakter).', 'length' => 0, 'hex' => ''];
        }
        $bytes = array_values(unpack('C*', $key));
        $hex = [];
        foreach (array_slice($bytes, 0, 8) as $b) {
            $hex[] = str_pad(dechex($b), 2, '0', STR_PAD_LEFT);
        }
        return [
            'valid'  => true,
            'length' => count($bytes),
            'hex'    => implode(' ', $hex) . (count($bytes) > 8 ? '…' : ''),
        ];
    }
}
