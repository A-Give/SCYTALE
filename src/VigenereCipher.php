<?php
declare(strict_types=1);

namespace CipherLab;

/**
 * Vigenere Cipher standar (26 huruf).
 *   C_i = (P_i + K_(i mod m)) mod 26
 *   P_i = (C_i - K_(i mod m)) mod 26
 */
final class VigenereCipher extends Cipher
{
    public function id(): string
    {
        return 'vigenere';
    }

    public function encrypt(string $data, array $params): array
    {
        $key = self::requireLetterKey($params['key'] ?? '');
        $plain = self::requireLetters($data, 'Plainteks');
        return $this->run($plain, $key, true);
    }

    public function decrypt(string $data, array $params): array
    {
        $key = self::requireLetterKey($params['key'] ?? '');
        $cipher = self::requireLetters($data, 'Cipherteks');
        return $this->run($cipher, $key, false);
    }

    private function run(string $text, string $key, bool $encrypt): array
    {
        $n = strlen($text);
        $m = strlen($key);
        $out = '';
        $keystream = '';
        for ($i = 0; $i < $n; $i++) {
            $t = ord($text[$i]) - 65;
            $k = ord($key[$i % $m]) - 65;
            $r = $encrypt ? ($t + $k) % 26 : ($t - $k + 26) % 26;
            $out .= chr(65 + $r);
            if ($i < self::VIS_LIMIT) {
                $keystream .= $key[$i % $m];
            }
        }

        return [
            'output' => $out,
            'unit'   => 'huruf',
            'count'  => $n,
            'steps'  => $this->steps($text, $keystream, $out, $encrypt),
        ];
    }

    /** @return array<string,mixed> */
    private function steps(string $text, string $keystream, string $out, bool $encrypt): array
    {
        $L = self::VIS_LIMIT;
        $t = substr($text, 0, $L);
        $o = substr($out, 0, $L);
        $tn = ord($t[0]) - 65;
        $kn = ord($keystream[0]) - 65;
        $on = ord($o[0]) - 65;
        $example = $encrypt
            ? sprintf('Contoh: %s(%d) + %s(%d) = %d mod 26 = %d → %s', $t[0], $tn, $keystream[0], $kn, $tn + $kn, $on, $o[0])
            : sprintf('Contoh: %s(%d) − %s(%d) = %d mod 26 = %d → %s', $t[0], $tn, $keystream[0], $kn, $tn - $kn, $on, $o[0]);

        return [
            'type'     => 'rows',
            'subtitle' => $encrypt
                ? 'Setiap huruf plainteks digeser sejauh huruf kunci pada posisi yang sama.'
                : 'Setiap huruf cipherteks digeser mundur sejauh huruf kunci pada posisi yang sama.',
            'rows'     => [
                ['label' => $encrypt ? 'Plainteks' : 'Cipherteks', 'cells' => str_split($t), 'kind' => 'base'],
                ['label' => 'Kunci', 'cells' => str_split($keystream), 'kind' => 'key'],
                ['label' => $encrypt ? 'Cipherteks' : 'Plainteks', 'cells' => str_split($o), 'kind' => 'out'],
            ],
            'note'     => $example,
            'truncated' => strlen($text) > $L ? $L : 0,
        ];
    }

    public function preview(array $params): array
    {
        $raw = (string) ($params['key'] ?? '');
        $key = self::lettersOnly($raw);
        if ($key === '') {
            return ['valid' => false, 'message' => 'Kunci wajib berisi minimal 1 huruf (A–Z).', 'length' => 0, 'repeat' => ''];
        }
        $rep = '';
        for ($i = 0; $i < 14; $i++) {
            $rep .= $key[$i % strlen($key)];
        }
        return ['valid' => true, 'length' => strlen($key), 'clean' => $key, 'repeat' => $rep . '…'];
    }
}
