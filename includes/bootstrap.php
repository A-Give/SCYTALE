<?php
declare(strict_types=1);

/**
 * Bootstrap bersama: autoload, konfigurasi, dan helper tampilan.
 */

mb_internal_encoding('UTF-8');
// Batas aman untuk file besar (Extended Vigenère memproses semua byte).
@ini_set('memory_limit', '512M');

define('APP_NAME', 'Scytale');
define('APP_ROOT', dirname(__DIR__));
define('MAX_UPLOAD_MB', 50);
define('MAX_UPLOAD_BYTES', MAX_UPLOAD_MB * 1024 * 1024);
define('TEMP_TTL', 900); // hasil sementara dihapus otomatis setelah 15 menit

spl_autoload_register(static function (string $class): void {
    $prefix = 'CipherLab\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
        return;
    }
    $file = APP_ROOT . '/src/' . substr($class, strlen($prefix)) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

/** Escape HTML. */
function e(mixed $v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Inline ikon SVG (Lucide) dari assets/icons. */
function icon(string $name, int $size = 18, string $class = ''): string
{
    static $cache = [];
    if (!isset($cache[$name])) {
        $f = APP_ROOT . '/assets/icons/' . preg_replace('/[^a-z0-9\-]/', '', $name) . '.svg';
        $svg = is_file($f) ? (string) file_get_contents($f) : '';
        $svg = (string) preg_replace('/<!--.*?-->/s', '', $svg);
        $cache[$name] = trim($svg);
    }
    $svg = $cache[$name];
    if ($svg === '') {
        return '';
    }
    $svg = preg_replace('/\sclass="[^"]*"/', '', $svg, 1);
    $svg = preg_replace('/\swidth="\d+"/', ' width="' . $size . '"', $svg, 1);
    $svg = preg_replace('/\sheight="\d+"/', ' height="' . $size . '"', $svg, 1);
    $svg = preg_replace('/<svg/', '<svg class="icon ' . e($class) . '" aria-hidden="true" focusable="false"', $svg, 1);
    return (string) preg_replace('/\s+/', ' ', $svg);
}

/** URL aset dengan cache-busting berdasarkan waktu modifikasi. */
function asset(string $path): string
{
    $f = APP_ROOT . '/' . ltrim($path, '/');
    $v = is_file($f) ? (string) filemtime($f) : '1';
    return $path . '?v=' . $v;
}

/** Hapus file hasil sementara yang sudah kedaluwarsa. */
function cleanup_storage(): void
{
    $dir = APP_ROOT . '/storage';
    foreach (glob($dir . '/*.bin') ?: [] as $f) {
        if (filemtime($f) < time() - TEMP_TTL) {
            @unlink($f);
            @unlink($f . '.json');
        }
    }
}
