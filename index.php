<?php
declare(strict_types=1);

/* Diagnosis sementara: ?jejak=<token> mencetak tiap tahap langsung (flush) agar terlihat di mana proses berhenti. */
if (is_string($_GET['jejak'] ?? null) && hash_equals('28f4cefcbc948efe25a8c168dba81ebf5a7e9c3b10768061bbe1ddbde8960d28', hash('sha256', $_GET['jejak']))) {
    define('JEJAK', true);
    ini_set('display_errors', '1'); error_reporting(E_ALL);
    while (ob_get_level()) ob_end_flush();
    header('Content-Type: text/plain; charset=utf-8'); header('Cache-Control: no-store'); header('X-Accel-Buffering: no');
    echo 'PHP ' . PHP_VERSION . ' | ' . PHP_SAPI . ' | mem ' . ini_get('memory_limit') . ' | opcache ' . (function_exists('opcache_get_status') && @opcache_get_status(false) ? 'on' : 'off') . "\n" . str_repeat(' ', 2048) . "\n"; flush();
}
function jejak(string $s): void { if (defined('JEJAK')) { echo '[' . round((microtime(true) - $_SERVER['REQUEST_TIME_FLOAT']) * 1000) . ' ms] ' . $s . ' | peak ' . memory_get_peak_usage(true) . "\n"; flush(); } }

/* Galat fatal (bukan exception) tidak ditangkap set_exception_handler dan membuat halaman kosong.
   Tampilkan halaman ramah; detail teknis hanya untuk pemegang token diagnosis. */
register_shutdown_function(function (): void {
    $e = error_get_last();
    if (!$e || !in_array($e['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR], true)) return;
    error_log('[mathletics] FATAL ' . $e['message'] . ' @ ' . $e['file'] . ':' . $e['line']);
    if (!headers_sent()) { http_response_code(500); header('Content-Type: text/html; charset=utf-8'); header('Cache-Control: no-store'); }
    $diag = is_string($_GET['diag'] ?? null) && hash_equals('b4cec77165d049ef14d04e0483efdd999b606a4c5d564a9f6ff6c1f2d634e6c2', hash('sha256', $_GET['diag']));
    echo '<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Terjadi masalah</title>'
        . '<body style="font-family:system-ui,sans-serif;max-width:560px;margin:12vh auto;padding:0 20px;color:#0f172a">'
        . '<h1 style="font-size:22px">Terjadi masalah di server</h1><p>Coba muat ulang beberapa saat lagi. Kalau berulang, hubungi admin.</p>'
        . ($diag ? '<pre style="white-space:pre-wrap;background:#fff1f2;padding:12px;border-radius:8px">' . htmlspecialchars($e['message'] . "\n" . basename(dirname($e['file'])) . '/' . basename($e['file']) . ':' . $e['line'] . "\nPHP " . PHP_VERSION . ' | mem ' . ini_get('memory_limit') . ' | peak ' . memory_get_peak_usage(true)) . '</pre>' : '')
        . '</body>';
});

jejak('mulai');
require __DIR__ . '/app/lib/core.php';
jejak('core dimuat');

if (!is_file(APP . '/config.php')) {
    header('Location: install.php');
    exit;
}

set_exception_handler(function (Throwable $e): void {
    if ($e->getMessage() === 'pratinjau') {
        if (!headers_sent()) http_response_code(403);
        echo '<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Mode pratinjau</title>'
            . '<body style="font-family:system-ui,sans-serif;max-width:480px;margin:12vh auto;padding:0 20px;color:#0f172a">'
            . '<h1 style="font-size:22px">Mode pratinjau</h1><p>Halaman ini perlu menyimpan data, jadi tidak dijalankan selama pratinjau admin.</p><p><a href="javascript:history.back()">Kembali</a></p></body>';
        return;
    }
    error_log('[mathletics] ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    if (!headers_sent()) http_response_code(500);
    echo '<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Terjadi masalah</title>'
        . '<body style="font-family:system-ui,sans-serif;max-width:480px;margin:12vh auto;padding:0 20px;color:#0f172a">'
        . '<h1 style="font-size:22px">Terjadi masalah di server</h1><p>Coba muat ulang beberapa saat lagi. Kalau berulang, hubungi admin.</p></body>';
});

jejak('config ada');
if (defined('JEJAK')) { $sp = session_save_path() ?: sys_get_temp_dir(); $tf = @tempnam(STORAGE, 'jj'); jejak('sesi di ' . $sp . ' tulis=' . (is_writable($sp) ? 'ya' : 'TIDAK') . ' | storage tulis=' . ($tf && @file_put_contents($tf, 'x') ? 'ya' : 'TIDAK') . ' | disk bebas ' . @disk_free_space(STORAGE)); if ($tf) @unlink($tf); }
boot();
jejak('sesi aktif');
foreach (['halaman', 'auth', 'ujian', 'siswa', 'admin_kit', 'admin', 'admin_orang', 'admin_pratinjau', 'cpns', 'cpns_jalur', 'cpns_admin', 'asas_admin', 'kka_admin'] as $f) { require APP . '/lib/' . $f . '.php'; jejak('lib ' . $f); }
if (is_cpns_host()) cpns_host_guard();
if (defined('JEJAK')) jejak('db ' . (function () { try { return 'ok, pengaturan ' . count(all('SELECT kunci FROM pengaturan')); } catch (Throwable $e) { return 'GAGAL ' . $e->getMessage(); } })());
jejak('dispatch');
dispatch();
jejak('selesai');
