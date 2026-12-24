<?php
declare(strict_types=1);

namespace CipherLab;

/**
 * Playfair Cipher (matriks 5x5, J digabung dengan I).
 *
 * Aturan:
 *  - Plainteks dipecah menjadi bigram. Huruf kembar dalam satu bigram disisipi X
 *    (bila hurufnya sendiri X, disisipi Q). Panjang ganjil ditambah X di akhir.
 *  - Baris sama   -> geser 1 ke kanan (dekripsi: kiri)
 *  - Kolom sama   -> geser 1 ke bawah (dekripsi: atas)
 *  - Persegi      -> tukar kolom
 * Catatan: huruf pengisi (X/Q) tidak dihapus otomatis saat dekripsi, karena
 * tidak bisa dibedakan secara pasti dari huruf asli (sifat Playfair standar).
 */
final class PlayfairCipher extends Cipher
{
    private const LIMIT_PAIRS = 12;

    public function id(): string
    {
        return 'playfair';
    }

    /** @return string 25 huruf matriks (baris demi baris) */
    public static function buildMatrix(string $key): string
    {
        $key = str_replace('J', 'I', self::lettersOnly($key));
        $seen = [];
        $m = '';
        foreach (str_split($key . 'ABCDEFGHIKLMNOPQRSTUVWXYZ') as $ch) {
            if (!isset($seen[$ch])) {
                $seen[$ch] = true;
                $m .= $ch;
            }
        }
        return $m;
    }

    /** Bagi plainteks menjadi bigram (digabung jadi satu string agar hemat memori). */
    public static function makeDigraphs(string $plain): array
    {
        return str_split(self::digraphString($plain), 2);
    }

    private static function digraphString(string $plain): string
    {
        $plain = str_replace('J', 'I', $plain);
        $n = strlen($plain);
        $pairs = '';
        $i = 0;
        while ($i < $n) {
            $a = $plain[$i];
            $b = $i + 1 < $n ? $plain[$i + 1] : null;
            $filler = $a === 'X' ? 'Q' : 'X';
            if ($b === null) {
                $pairs .= $a . $filler;
                $i += 1;
            } elseif ($a === $b) {
                $pairs .= $a . $filler;
                $i += 1;
            } else {
                $pairs .= $a . $b;
                $i += 2;
            }
        }
        return $pairs;
    }

    public function encrypt(string $data, array $params): array
    {
        $matrix = $this->matrixFrom($params);
        $plain = self::requireLetters($data, 'Plainteks');
        $pairs = self::digraphString($plain);
        return $this->run($pairs, $matrix, true, strlen($plain));
    }

    public function decrypt(string $data, array $params): array
    {
        $matrix = $this->matrixFrom($params);
        $cipher = str_replace('J', 'I', self::requireLetters($data, 'Cipherteks'));
        if (strlen($cipher) % 2 !== 0) {
            throw new CipherException('Panjang cipherteks Playfair harus genap (setiap bigram = 2 huruf).');
        }
        for ($i = 0, $n = strlen($cipher); $i < $n; $i += 2) {
            if ($cipher[$i] === $cipher[$i + 1]) {
                throw new CipherException('Cipherteks tidak valid: ditemukan bigram dengan huruf kembar (' . $cipher[$i] . $cipher[$i] . ').');
            }
        }
        return $this->run($cipher, $matrix, false, strlen($cipher));
    }

    private function matrixFrom(array $params): string
    {
        $key = self::requireLetterKey($params['key'] ?? '');
        return self::buildMatrix($key);
    }

    /** @param string $pairs deretan bigram */
    private function run(string $pairs, string $matrix, bool $encrypt, int $letters): array
    {
        $pos = [];
        for ($i = 0; $i < 25; $i++) {
            $pos[$matrix[$i]] = [intdiv($i, 5), $i % 5];
        }
        $d = $encrypt ? 1 : 4; // +1 atau -1 (mod 5)

        $out = '';
        $steps = [];
        for ($idx = 0, $total = strlen($pairs) >> 1; $idx < $total; $idx++) {
            $pr = $pairs[2 * $idx] . $pairs[2 * $idx + 1];
            [$r1, $c1] = $pos[$pr[0]];
            [$r2, $c2] = $pos[$pr[1]];
            if ($r1 === $r2) {
                $x = $matrix[$r1 * 5 + ($c1 + $d) % 5];
                $y = $matrix[$r2 * 5 + ($c2 + $d) % 5];
                $rule = 'Baris sama';
            } elseif ($c1 === $c2) {
                $x = $matrix[(($r1 + $d) % 5) * 5 + $c1];
                $y = $matrix[(($r2 + $d) % 5) * 5 + $c2];
                $rule = 'Kolom sama';
            } else {
                $x = $matrix[$r1 * 5 + $c2];
                $y = $matrix[$r2 * 5 + $c1];
                $rule = 'Persegi';
            }
            $o = $x . $y;
            $out .= $o;
            if ($idx < self::LIMIT_PAIRS) {
                $steps[] = ['in' => $pr, 'out' => $o, 'rule' => $rule];
            }
        }

        return [
            'output' => $out,
            'unit'   => 'huruf',
            'count'  => $letters,
            'extra'  => $total . ' bigram',
            'steps'  => [
                'type'     => 'bigrams',
                'subtitle' => $encrypt
                    ? 'Plainteks dipecah menjadi bigram, lalu tiap pasangan dienkripsi menurut posisinya di matriks.'
                    : 'Cipherteks dipecah menjadi bigram, lalu tiap pasangan didekripsi dengan geser berlawanan arah.',
                'matrix'   => $matrix,
                'items'    => $steps,
                'truncated' => $total > self::LIMIT_PAIRS ? self::LIMIT_PAIRS : 0,
            ],
        ];
    }

    public function preview(array $params): array
    {
        $raw = self::lettersOnly((string) ($params['key'] ?? ''));
        if ($raw === '') {
            return ['valid' => false, 'message' => 'Kunci wajib berisi minimal 1 huruf (A–Z).', 'length' => 0, 'matrix' => self::buildMatrix(''), 'keyCells' => 0];
        }
        $uniq = count(array_unique(str_split(str_replace('J', 'I', $raw))));
        return [
            'valid'    => true,
            'length'   => $uniq,
            'matrix'   => self::buildMatrix($raw),
            'keyCells' => $uniq,
        ];
    }
}
