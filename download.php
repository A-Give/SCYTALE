<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

$id = (string) ($_GET['id'] ?? '');
$file = APP_ROOT . '/storage/' . $id . '.bin';
if (!preg_match('/^[a-f0-9]{16}$/', $id) || !is_file($file)) {
    http_response_code(404);
    exit('Hasil tidak ditemukan atau sudah kedaluwarsa.');
}
$meta = json_decode((string) @file_get_contents($file . '.json'), true) ?: [];
$name = preg_replace('/[^\p{L}\p{N} ._\-]/u', '_', (string) ($meta['name'] ?? 'hasil.bin'));
header('Content-Type: application/octet-stream');
header('Content-Length: ' . filesize($file));
header("Content-Disposition: attachment; filename=\"" . $name . "\"; filename*=UTF-8''" . rawurlencode($name));
header('Cache-Control: no-store');
readfile($file);
