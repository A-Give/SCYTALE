<?php
declare(strict_types=1);

namespace CipherLab;

/**
 * Affine Cipher (26 huruf).
 *   E(x) = (a·x + b) mod 26
 *   D(y) = a⁻¹·(y − b) mod 26
 * Syarat: gcd(a, 26) = 1 agar a punya invers modulo 26.
 */
final class AffineCipher extends Cipher
{
    /** Nilai a yang valid. */
    public const VALID_A = [1, 3, 5, 7, 9, 11, 15, 17, 19, 21, 23, 25];

    public function id(): string
    {
        return 'affine';
    }

    /** @return array{0:int,1:int,2:int} [a, b, aInverse] */
    private function keys(array $params): array
    {
        $a = $params['a'] ?? null;
        $b = $params['b'] ?? null;
        if ($a === null || $a === '' || !is_numeric($a) || (string) (int) $a !== trim((string) $a)) {
            throw new CipherException('Kunci a harus berupa bilangan bulat.');
        }
        if ($b === null || $b === '' || !is_numeric($b) || (string) (int) $b !== trim((string) $b)) {
            throw new CipherException('Kunci b harus berupa bilangan bulat 0–25.');
        }
        $a = (int) $a;
        $b = (int) $b;
        if ($b < 0 || $b > 25) {
            throw new CipherException('Kunci b harus berada pada rentang 0–25.');
        }
        $g = self::gcd($a, 26);
        if ($g !== 1) {
            throw new CipherException(sprintf('a = %d tidak valid: gcd(%d, 26) = %d ≠ 1, sehingga tidak punya invers modulo 26.', $a, $a, $g));
        }
        $a = self::mod($a, 26);
        return [$a, $b, (int) self::modInverse($a, 26)];
    }

    public function encrypt(string $data, array $params): array
    {
        [$a, $b] = $this->keys($params);
        $plain = self::requireLetters($data, 'Plainteks');
        $n = strlen($plain);
        $out = '';
        for ($i = 0; $i < $n; $i++) {
            $out .= chr(65 + ($a * (ord($plain[$i]) - 65) + $b) % 26);
        }
        return $this->result($out, $plain, $a, $b, true);
    }

    public function decrypt(string $data, array $params): array
    {
        [$a, $b, $inv] = $this->keys($params);
        $cipher = self::requireLetters($data, 'Cipherteks');
        $n = strlen($cipher);
        $out = '';
        for ($i = 0; $i < $n; $i++) {
            $out .= chr(65 + self::mod($inv * ((ord($cipher[$i]) - 65) - $b), 26));
        }
        return $this->result($out, $cipher, $a, $b, false);
    }

    private function result(string $out, string $in, int $a, int $b, bool $encrypt): array
    {
        $inv = (int) self::modInverse($a, 26);
        // tabel substitusi lengkap
        $top = $bottom = [];
        for ($x = 0; $x < 26; $x++) {
            if ($encrypt) {
                $top[] = chr(65 + $x);
                $bottom[] = chr(65 + ($a * $x + $b) % 26);
            } else {
                // baris atas = huruf cipherteks, bawah = hasil dekripsi
                $top[] = chr(65 + $x);
                $bottom[] = chr(65 + self::mod($inv * ($x - $b), 26));
            }
        }
        $used = array_values(array_unique(str_split($in)));
        sort($used);

        return [
            'output' => $out,
            'unit'   => 'huruf',
            'count'  => strlen($in),
            'steps'  => [
                'type'     => 'table',
                'subtitle' => sprintf('Tabel substitusi lengkap untuk a = %d, b = %d. Huruf yang muncul di pesan disorot.', $a, $b),
                'top'      => $top,
                'bottom'   => $bottom,
                'used'     => $used,
                'topLabel' => $encrypt ? 'Plain' : 'Cipher',
                'bottomLabel' => $encrypt ? 'Cipher' : 'Plain',
            ],
        ];
    }

    public function preview(array $params): array
    {
        try {
            [$a, $b, $inv] = $this->keys($params);
        } catch (CipherException $e) {
            return ['valid' => false, 'message' => $e->getMessage(), 'validA' => self::VALID_A];
        }
        return [
            'valid'  => true,
            'a'      => $a,
            'b'      => $b,
            'inv'    => $inv,
            'enc'    => sprintf('E(x) = (%d·x + %d) mod 26', $a, $b),
            'dec'    => sprintf('D(x) = %d·(x − %d) mod 26', $inv, $b),
            'invMsg' => sprintf('a⁻¹ = %d karena %d·%d ≡ 1 (mod 26)', $inv, $a, $inv),
            'validA' => self::VALID_A,
        ];
    }
}
