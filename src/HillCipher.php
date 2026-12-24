<?php
declare(strict_types=1);

namespace CipherLab;

/**
 * Hill Cipher (26 huruf), matriks kunci n×n (n = 2..4).
 *   Enkripsi: C = K · P  (mod 26)   (P, C vektor kolom berukuran n)
 *   Dekripsi: P = K⁻¹ · C (mod 26)
 * Matriks harus punya invers: gcd(det(K) mod 26, 26) = 1.
 * Plainteks diisi huruf X bila panjangnya bukan kelipatan n.
 */
final class HillCipher extends Cipher
{
    private const LIMIT_BLOCKS = 8;

    public function id(): string
    {
        return 'hill';
    }

    // ------------------------------------------------------------------
    // Parsing & aljabar matriks
    // ------------------------------------------------------------------

    /**
     * @return array{0:int,1:int[][]} [n, matriks]
     */
    public static function parseKey(array $params): array
    {
        $n = (int) ($params['n'] ?? 0);
        if ($n < 2 || $n > 4) {
            throw new CipherException('Ukuran matriks harus 2×2, 3×3, atau 4×4.');
        }

        $mode = (string) ($params['key_mode'] ?? 'matrix');
        $flat = [];
        if ($mode === 'text') {
            $letters = self::lettersOnly((string) ($params['key_text'] ?? ''));
            if (strlen($letters) !== $n * $n) {
                throw new CipherException(sprintf(
                    'Teks kunci harus tepat %d huruf untuk matriks %d×%d (sekarang %d huruf).',
                    $n * $n, $n, $n, strlen($letters)
                ));
            }
            $flat = self::toNumbers($letters);
        } else {
            $cells = $params['matrix'] ?? [];
            if (is_string($cells)) {
                $cells = array_map('trim', explode(',', $cells));
            }
            if (!is_array($cells) || count($cells) !== $n * $n) {
                throw new CipherException(sprintf('Matriks kunci harus berisi %d angka.', $n * $n));
            }
            foreach ($cells as $v) {
                if ($v === '' || $v === null || !is_numeric($v) || (string) (int) $v !== trim((string) $v)) {
                    throw new CipherException('Semua elemen matriks harus berupa bilangan bulat.');
                }
                $flat[] = self::mod((int) $v, 26);
            }
        }

        $K = [];
        for ($i = 0; $i < $n; $i++) {
            $K[] = array_slice($flat, $i * $n, $n);
        }
        return [$n, $K];
    }

    /** Determinan (bilangan bulat) via ekspansi kofaktor. @param int[][] $M */
    public static function det(array $M): int
    {
        $n = count($M);
        if ($n === 1) {
            return $M[0][0];
        }
        if ($n === 2) {
            return $M[0][0] * $M[1][1] - $M[0][1] * $M[1][0];
        }
        $d = 0;
        for ($c = 0; $c < $n; $c++) {
            $d += (($c % 2 === 0) ? 1 : -1) * $M[0][$c] * self::det(self::minor($M, 0, $c));
        }
        return $d;
    }

    /** @param int[][] $M @return int[][] */
    private static function minor(array $M, int $r, int $c): array
    {
        $out = [];
        foreach ($M as $i => $row) {
            if ($i === $r) {
                continue;
            }
            $nr = [];
            foreach ($row as $j => $v) {
                if ($j !== $c) {
                    $nr[] = $v;
                }
            }
            $out[] = $nr;
        }
        return $out;
    }

    /**
     * Invers matriks modulo 26 (adjugate × det⁻¹).
     * @param int[][] $M
     * @return array{0:int[][],1:int} [invers, det⁻¹ mod 26]
     */
    public static function inverse(array $M): array
    {
        $n = count($M);
        $det = self::mod(self::det($M), 26);
        $g = self::gcd($det, 26);
        if ($g !== 1) {
            throw new CipherException(sprintf(
                'Matriks Hill tidak punya invers (gcd(det mod 26, 26) = gcd(%d, 26) = %d ≠ 1).', $det, $g
            ));
        }
        $dinv = (int) self::modInverse($det, 26);

        $inv = array_fill(0, $n, array_fill(0, $n, 0));
        if ($n === 1) {
            $inv[0][0] = $dinv;
            return [$inv, $dinv];
        }
        for ($i = 0; $i < $n; $i++) {
            for ($j = 0; $j < $n; $j++) {
                $cof = (($i + $j) % 2 === 0 ? 1 : -1) * self::det(self::minor($M, $i, $j));
                // adjugate = transpose kofaktor
                $inv[$j][$i] = self::mod($cof * $dinv, 26);
            }
        }
        return [$inv, $dinv];
    }

    // ------------------------------------------------------------------

    public function encrypt(string $data, array $params): array
    {
        [$n, $K] = self::parseKey($params);
        self::inverse($K); // validasi: matriks harus invertible
        $plain = self::requireLetters($data, 'Plainteks');
        $pad = (-strlen($plain)) % $n;
        $pad = $pad < 0 ? $pad + $n : $pad;
        $plain .= str_repeat('X', $pad);
        return $this->run($plain, $K, $n, true, $pad);
    }

    public function decrypt(string $data, array $params): array
    {
        [$n, $K] = self::parseKey($params);
        [$Kinv] = self::inverse($K);
        $cipher = self::requireLetters($data, 'Cipherteks');
        if (strlen($cipher) % $n !== 0) {
            throw new CipherException(sprintf(
                'Panjang cipherteks (%d huruf) harus kelipatan %d untuk matriks %d×%d.', strlen($cipher), $n, $n, $n
            ));
        }
        return $this->run($cipher, $Kinv, $n, false, 0);
    }

    /** @param int[][] $M */
    private function run(string $text, array $M, int $n, bool $encrypt, int $pad): array
    {
        $out = '';
        $blocks = [];
        $total = strlen($text) / $n;
        for ($b = 0; $b < $total; $b++) {
            $chunk = substr($text, $b * $n, $n);
            $vec = self::toNumbers($chunk);
            $res = [];
            for ($i = 0; $i < $n; $i++) {
                $s = 0;
                for ($j = 0; $j < $n; $j++) {
                    $s += $M[$i][$j] * $vec[$j];
                }
                $res[] = $s % 26;
            }
            $o = self::toLetters($res);
            $out .= $o;
            if ($b < self::LIMIT_BLOCKS) {
                $blocks[] = ['in' => $chunk, 'vec' => $vec, 'out' => $o, 'vecOut' => $res];
            }
        }

        return [
            'output' => $out,
            'unit'   => 'huruf',
            'count'  => strlen($text),
            'extra'  => (int) $total . ' blok' . ($pad > 0 ? ' · ' . $pad . ' huruf pengisi X' : ''),
            'steps'  => [
                'type'     => 'blocks',
                'subtitle' => $encrypt
                    ? sprintf('Setiap blok %d huruf diubah ke vektor angka, dikalikan matriks K, lalu mod 26.', $n)
                    : sprintf('Setiap blok %d huruf diubah ke vektor angka, dikalikan matriks K⁻¹, lalu mod 26.', $n),
                'items'    => $blocks,
                'op'       => $encrypt ? '× K →' : '× K⁻¹ →',
                'truncated' => $total > self::LIMIT_BLOCKS ? self::LIMIT_BLOCKS : 0,
            ],
        ];
    }

    public function preview(array $params): array
    {
        try {
            [$n, $K] = self::parseKey($params);
        } catch (CipherException $e) {
            return ['valid' => false, 'message' => $e->getMessage()];
        }
        $det = self::det($K);
        $dm = self::mod($det, 26);
        $g = self::gcd($dm, 26);
        $flat = array_merge(...$K);
        $res = [
            'n'     => $n,
            'matrix' => $K,
            'text'  => self::toLetters($flat),
            'det'   => $det,
            'detMod' => $dm,
            'gcd'   => $g,
        ];
        if ($g !== 1) {
            return $res + [
                'valid'   => false,
                'message' => sprintf('Matriks Hill tidak punya invers (gcd(%d, 26) = %d ≠ 1).', $dm, $g),
            ];
        }
        [$inv, $dinv] = self::inverse($K);
        return $res + ['valid' => true, 'inverse' => $inv, 'detInv' => $dinv];
    }
}
