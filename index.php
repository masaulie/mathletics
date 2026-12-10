<?php
declare(strict_types=1);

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

require __DIR__ . '/app/lib/core.php';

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

boot();
foreach (['halaman', 'auth', 'ujian', 'siswa', 'admin_kit', 'admin', 'admin_orang', 'admin_pratinjau', 'cpns', 'cpns_jalur', 'cpns_admin', 'asas_admin', 'kka_admin'] as $f) require APP . '/lib/' . $f . '.php';
if (is_cpns_host()) cpns_host_guard();
dispatch();
