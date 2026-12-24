<?php
declare(strict_types=1);

namespace CipherLab;

/**
 * Auto-Key Vigenere Cipher (26 huruf).
 * Aliran kunci = kunci awal || plainteks.
 *   Enkripsi: C_i = (P_i + S_i) mod 26,  S = K || P
 *   Dekripsi: P_i = (C_i - S_i) mod 26;  S_i untuk i >= m adalah P_(i-m) yang baru didapat.
 */
final class AutoKeyVigenereCipher extends Cipher
{
    public function id(): string
    {
        return 'autokey';
    }

    public function encrypt(string $data, array $params): array
    {
        $key = self::requireLetterKey($params['key'] ?? '', 'Kunci awal');
        $plain = self::requireLetters($data, 'Plainteks');

        $stream = substr($key . $plain, 0, strlen($plain));
        $n = strlen($plain);
        $out = '';
        for ($i = 0; $i < $n; $i++) {
            $out .= chr(65 + ((ord($plain[$i]) - 65) + (ord($stream[$i]) - 65)) % 26);
        }
        return $this->result($out, $plain, $stream, $key, true);
    }

    public function decrypt(string $data, array $params): array
    {
        $key = self::requireLetterKey($params['key'] ?? '', 'Kunci awal');
        $cipher = self::requireLetters($data, 'Cipherteks');

        $m = strlen($key);
        $n = strlen($cipher);
        $plain = '';
        $stream = '';
        for ($i = 0; $i < $n; $i++) {
            $s = $i < $m ? $key[$i] : $plain[$i - $m];
            $stream .= $s;
            $plain .= chr(65 + ((ord($cipher[$i]) - 65) - (ord($s) - 65) + 26) % 26);
        }
        return $this->result($plain, $cipher, $stream, $key, false);
    }

    private function result(string $out, string $in, string $stream, string $key, bool $encrypt): array
    {
        $L = self::VIS_LIMIT;
        $m = strlen($key);
        $inV = substr($in, 0, $L);
        $stV = substr($stream, 0, $L);
        $outV = substr($out, 0, $L);

        $tn = ord($inV[0]) - 65;
        $kn = ord($stV[0]) - 65;
        $on = ord($outV[0]) - 65;
        $example = $encrypt
            ? sprintf('Contoh: %s(%d) + %s(%d) = %d mod 26 = %d → %s', $inV[0], $tn, $stV[0], $kn, $tn + $kn, $on, $outV[0])
            : sprintf('Contoh: %s(%d) − %s(%d) = %d mod 26 = %d → %s', $inV[0], $tn, $stV[0], $kn, $tn - $kn, $on, $outV[0]);

        // tandai sel keystream yang berasal dari kunci awal (primer)
        $flags = [];
        for ($i = 0; $i < strlen($stV); $i++) {
            $flags[] = $i < $m ? 'primer' : 'plain';
        }

        return [
            'output' => $out,
            'unit'   => 'huruf',
            'count'  => strlen($in),
            'steps'  => [
                'type'     => 'rows',
                'subtitle' => 'Keystream = kunci awal diikuti plainteks. Tidak ada pola pengulangan kunci.',
                'rows'     => [
                    ['label' => $encrypt ? 'Plainteks' : 'Cipherteks', 'cells' => str_split($inV), 'kind' => 'base'],
                    ['label' => 'Keystream', 'cells' => str_split($stV), 'kind' => 'key', 'flags' => $flags],
                    ['label' => $encrypt ? 'Cipherteks' : 'Plainteks', 'cells' => str_split($outV), 'kind' => 'out'],
                ],
                'legend'   => [['cls' => 'primer', 'text' => 'Kunci primer'], ['cls' => 'plain', 'text' => 'Diambil dari plainteks']],
                'note'     => $example,
                'truncated' => strlen($in) > $L ? $L : 0,
            ],
        ];
    }

    public function preview(array $params): array
    {
        $key = self::lettersOnly((string) ($params['key'] ?? ''));
        if ($key === '') {
            return ['valid' => false, 'message' => 'Kunci awal wajib berisi minimal 1 huruf (A–Z).', 'length' => 0];
        }
        $sample = self::lettersOnly((string) ($params['sample'] ?? ''));
        if ($sample === '') {
            $sample = 'PLAINTEKSANDA';
        }
        $stream = substr($key . $sample, 0, max(strlen($key) + 8, 14));
        return [
            'valid'   => true,
            'length'  => strlen($key),
            'clean'   => $key,
            'primer'  => $key,
            'rest'    => substr($stream, strlen($key)),
        ];
    }
}
