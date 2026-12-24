<?php
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';

use CipherLab\CipherException;
use CipherLab\FileCodec;
use CipherLab\Registry;

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
@set_time_limit(120);

function out(array $data, int $code = 200): never
{
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_PARTIAL_OUTPUT_ON_ERROR);
    exit;
}

function hexdump_rows(string $bin, int $limit = 256): string
{
    $bin = substr($bin, 0, $limit);
    $lines = [];
    foreach (str_split($bin, 16) as $i => $chunk) {
        $lines[] = sprintf('%04X  %s', $i * 16, strtoupper(implode(' ', str_split(bin2hex($chunk), 2))));
    }
    return implode("\n", $lines);
}

/** Teks aman-tampil dari byte: UTF-8 valid ditampilkan apa adanya, selain itu ganti byte non-cetak dengan titik. */
function text_view(string $bin, int $limit = 200000): string
{
    $bin = substr($bin, 0, $limit);
    if (mb_check_encoding($bin, 'UTF-8') && !preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', $bin)) {
        return $bin;
    }
    return (string) preg_replace('/[^\x20-\x7E\n]/', '·', $bin);
}

function parse_input(string $raw, string $fmt): string
{
    if ($fmt === 'hex') {
        $h = preg_replace('/0x|\s+|[,:\-]/i', '', $raw);
        if ($h === '' || strlen($h) % 2 !== 0 || !ctype_xdigit($h)) {
            throw new CipherException('Input hex tidak valid (harus pasangan digit 0–9 / A–F).');
        }
        return (string) hex2bin($h);
    }
    if ($fmt === 'base64') {
        $b = preg_replace('/\s+/', '', $raw);
        $d = base64_decode((string) $b, true);
        if ($b === '' || $d === false) {
            throw new CipherException('Input Base64 tidak valid.');
        }
        return $d;
    }
    return $raw;
}

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        out(['ok' => false, 'error' => 'Gunakan metode POST.'], 405);
    }
    $action = (string) ($_POST['action'] ?? 'process');
    $id = (string) ($_POST['cipher'] ?? '');
    if (!Registry::has($id)) {
        out(['ok' => false, 'error' => 'Algoritma tidak dikenal.'], 400);
    }
    $cipher = Registry::make($id);

    // parameter kunci
    $params = [
        'key'      => (string) ($_POST['key'] ?? ''),
        'a'        => $_POST['a'] ?? null,
        'b'        => $_POST['b'] ?? null,
        'n'        => $_POST['n'] ?? null,
        'key_mode' => (string) ($_POST['key_mode'] ?? 'matrix'),
        'key_text' => (string) ($_POST['key_text'] ?? ''),
        'matrix'   => (string) ($_POST['matrix'] ?? ''),
        'sample'   => (string) ($_POST['sample'] ?? ''),
    ];

    if ($action === 'preview') {
        out(['ok' => true, 'preview' => $cipher->preview($params)]);
    }

    cleanup_storage();
    $mode = ($_POST['mode'] ?? 'encrypt') === 'decrypt' ? 'decrypt' : 'encrypt';
    $source = ($_POST['source'] ?? 'text') === 'file' ? 'file' : 'text';
    $fmt = (string) ($_POST['in_format'] ?? 'text');
    $origName = 'pesan';

    if ($source === 'file') {
        $f = $_FILES['file'] ?? null;
        if (!$f || $f['error'] === UPLOAD_ERR_NO_FILE) {
            throw new CipherException('Belum ada file yang dipilih.');
        }
        if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE || $f['size'] > MAX_UPLOAD_BYTES) {
            throw new CipherException('Ukuran file melebihi batas (' . MAX_UPLOAD_MB . ' MB). Cek juga upload_max_filesize di php.ini.');
        }
        if ($f['error'] !== UPLOAD_ERR_OK) {
            throw new CipherException('Upload file gagal (kode ' . $f['error'] . ').');
        }
        $data = (string) file_get_contents($f['tmp_name']);
        $origName = basename((string) $f['name']);
        $fmt = 'text'; // file selalu diproses sebagai byte mentah
    } else {
        $text = (string) ($_POST['text'] ?? '');
        if ($text === '') {
            throw new CipherException($mode === 'encrypt' ? 'Plainteks masih kosong.' : 'Cipherteks masih kosong.');
        }
        $data = $cipher->isAlphabetic() ? $text : parse_input($text, in_array($fmt, ['hex', 'base64'], true) ? $fmt : 'text');
    }

    // file biner pada cipher 26 huruf: ubah byte menjadi huruf agar bisa dipulihkan utuh
    $encodedFile = false;
    if ($source === 'file' && $mode === 'encrypt' && $cipher->isAlphabetic() && $data !== ''
        && !FileCodec::isPlainText($data, $origName)) {
        if (strlen($data) > FileCodec::MAX_BYTES) {
            throw new CipherException('File biner untuk cipher 26 huruf maksimal 20 MB. Gunakan Extended Vigenere untuk file lebih besar.');
        }
        $data = FileCodec::encode($data);
        $encodedFile = true;
    }

    $t0 = hrtime(true);
    $res = $mode === 'encrypt' ? $cipher->encrypt($data, $params) : $cipher->decrypt($data, $params);
    $ms = (hrtime(true) - $t0) / 1e6;
    $output = $res['output'];

    // simpan hasil sementara untuk diunduh
    $alpha = $cipher->isAlphabetic();
    $restored = ($source === 'file' && $mode === 'decrypt' && $alpha) ? FileCodec::decode($output) : null;
    if ($source === 'file') {
        $dl = $alpha
            ? $origName . ($mode === 'encrypt' ? '.enc.txt' : '.dec.txt')
            : ($mode === 'encrypt' ? $origName . '.enc' : (preg_match('/\.enc$/i', $origName) ? substr($origName, 0, -4) : $origName . '.dec'));
    } else {
        $dl = $mode === 'encrypt'
            ? ($alpha ? 'cipherteks.txt' : 'cipherteks.enc')
            : ($alpha ? 'plainteks.txt' : 'plainteks.bin');
    }
    if ($restored !== null) {
        // nama asli: buang akhiran .enc.txt
        $dl = preg_match('/\.enc(\s*\(\d+\))?\.txt$/i', $origName)
            ? (string) preg_replace('/\.enc(\s*\(\d+\))?\.txt$/i', '', $origName)
            : 'file_asli.bin';
    }
    $token = bin2hex(random_bytes(8));
    file_put_contents(APP_ROOT . '/storage/' . $token . '.bin', $restored ?? $output);
    file_put_contents(APP_ROOT . '/storage/' . $token . '.bin.json', json_encode(['name' => $dl]));

    $resp = [
        'ok'       => true,
        'mode'     => $mode,
        'source'   => $source,
        'ms'       => round($ms, 2),
        'unit'     => $res['unit'],
        'count'    => $res['count'],
        'extra'    => $res['extra'] ?? '',
        'size'     => strlen($restored ?? $output),
        'steps'    => $res['steps'],
        'download' => ['url' => 'download.php?id=' . $token, 'name' => $dl],
        'input'    => ['name' => $origName, 'size' => strlen($data)],
    ];

    if ($restored !== null) {
        $resp['extra'] = 'file asli dipulihkan, klik unduh';
    } elseif ($encodedFile) {
        $resp['extra'] = 'file biner disandikan ke huruf';
    }

    if ($alpha) {
        $resp['text'] = substr($output, 0, 200000);
        $resp['truncated'] = strlen($output) > 200000;
    } else {
        $resp['hex'] = hexdump_rows($output, strlen($output) <= 4096 ? 4096 : 512);
        $resp['hexTruncated'] = strlen($output) > (strlen($output) <= 4096 ? 4096 : 512);
        $resp['base64'] = base64_encode(substr($output, 0, 150000));
        $resp['base64Truncated'] = strlen($output) > 150000;
        $resp['rawHex'] = strlen($output) <= 150000 ? bin2hex($output) : '';
        $resp['textView'] = text_view($output);
    }
    out($resp);
} catch (CipherException $e) {
    out(['ok' => false, 'error' => $e->getMessage()], 422);
} catch (Throwable $e) {
    out(['ok' => false, 'error' => 'Terjadi kesalahan di server: ' . $e->getMessage()], 500);
}
