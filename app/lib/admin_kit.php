<?php
declare(strict_types=1);

/* =====================================================================
   Perkakas bersama panel admin: migrasi ringan, menu, paginasi, CSV,
   kredensial. Dipakai oleh admin.php, admin_orang.php, cpns_admin.php.
   ===================================================================== */

const ADMIN_SKEMA = '1';

/** Indeks dan tabel tambahan panel admin. Dipasang sekali saat admin pertama membuka panel setelah pembaruan. */
function admin_siap(): void
{
    static $siap = false;
    if ($siap) return;
    if (setting('admin_skema') === ADMIN_SKEMA) { $siap = true; return; }
    $kunci = is_mysql() && (int)val("SELECT GET_LOCK('ml_admin_skema', 30)") === 1;
    try {
        if ((string)val('SELECT nilai FROM pengaturan WHERE kunci=?', ['admin_skema']) !== ADMIN_SKEMA) {
            $pk = is_mysql() ? 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
            $e = is_mysql() ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4' : '';
            if (!tabel_ada('cpns_bayar')) {
                db()->exec("CREATE TABLE cpns_bayar (
  id $pk,
  user_id INT NOT NULL,
  nominal INT NOT NULL DEFAULT 0,
  sampai DATE NOT NULL,
  catatan VARCHAR(160) NOT NULL DEFAULT '',
  admin_id INT NULL,
  waktu DATETIME NOT NULL
)$e");
            }
            $idx = [
                'idx_users_peran' => 'users (peran)',
                'idx_pendaftaran_paket' => 'pendaftaran (paket_id)',
                'idx_pendaftaran_hp' => 'pendaftaran (hp)',
                'idx_pendaftaran_user' => 'pendaftaran (user_id)',
                'idx_percobaan_user' => 'percobaan (user_id)',
                'idx_percobaan_tes' => 'percobaan (tes_id)',
                'idx_soal_topik' => 'soal (topik_id)',
                'idx_pertemuan_paket' => 'pertemuan (paket_id)',
                'idx_berkas_pertemuan' => 'berkas (pertemuan_id)',
                'idx_audit_waktu' => 'audit (waktu)',
                'idx_cpns_bayar_user' => 'cpns_bayar (user_id)',
            ];
            foreach ($idx as $n => $on) {
                try { db()->exec("CREATE INDEX $n ON $on"); } catch (Throwable $x) { /* sudah ada */ }
            }
            set_setting('admin_skema', ADMIN_SKEMA);
        }
        $siap = true;
    } finally {
        if ($kunci) val("SELECT RELEASE_LOCK('ml_admin_skema')");
    }
}

/** Jumlah item yang menunggu tindakan admin, untuk badge menu dan inbox. Dihitung sekali per permintaan. */
function admin_hitung(): array
{
    static $c = null;
    if ($c !== null) return $c;
    $c = ['bayar' => (int)val("SELECT COUNT(*) FROM pendaftaran WHERE status='menunggu_konfirmasi'")];
    return $c;
}

/**
 * Menu panel admin: [judul grup ('' = tanpa judul), [[path, label, ikon, badge, alias path lain yang ikut menyorot item ini], ...]].
 */
function admin_menu(): array
{
    $n = admin_hitung();
    return [
        ['', [
            ['/admin', 'Ringkasan', 'home', 0, []],
            ['/admin/pendaftaran', 'Pembayaran', 'wallet', $n['bayar'], []],
            ['/admin/siswa', 'Pengguna', 'users', 0, ['/admin/cpns/peserta', '/admin/tunggu', '/admin/orang']],
        ]],
        ['Bimbel SMP', [
            ['/admin/paket', 'Paket & kelas', 'layers', 0, ['/admin/pertemuan']],
            ['/admin/soal', 'Bank soal', 'db', 0, []],
            ['/admin/tes', 'Tes', 'clipboard', 0, []],
        ]],
        ['CPNS', [
            ['/admin/cpns/tryout', 'Tryout', 'timer', 0, []],
            ['/admin/cpns/soal', 'Bank soal', 'db', 0, []],
            ['/admin/cpns/bab', 'Materi', 'bookopen', 0, []],
        ]],
        ['ASAS', [
            ['/admin/asas', 'IPS 7', 'monitor', 0, []],
            ['/admin/kka', 'Koding & KA', 'monitor', 0, []],
        ]],
        ['Sistem', [
            ['/admin/pratinjau', 'Pratinjau & cek konten', 'eye', 0, []],
            ['/admin/pengaturan', 'Pengaturan', 'gear', 0, []],
            ['/admin/audit', 'Log aktivitas', 'history', 0, []],
        ]],
    ];
}

/** Path menu yang sedang aktif: awalan terpanjang yang cocok (termasuk alias). */
function admin_menu_aktif(string $cp): string
{
    $best = '';
    $len = 0;
    foreach (admin_menu() as [, $items]) {
        foreach ($items as [$p, , , , $alias]) {
            foreach (array_merge([$p], $alias) as $x) {
                $cocok = $x === '/admin' ? $cp === '/admin' : ($cp === $x || str_starts_with($cp, $x . '/') || str_starts_with($cp, $x . '?'));
                if ($cocok && strlen($x) > $len) { $best = $p; $len = strlen($x); }
            }
        }
    }
    return $best;
}

/* ---------- ikon panel admin: satu gaya (grid 24, garis 1.75, ujung membulat) ---------- */
function ico(string $n, string $cls = ''): string
{
    static $p = [
        'home' => '<path d="M3.5 10.5 12 4l8.5 6.5"/><path d="M5.5 9v10.5h13V9"/><path d="M10 19.5v-5h4v5"/>',
        'wallet' => '<rect x="3" y="6" width="18" height="13.5" rx="2.5"/><path d="M3 10.5h18"/><path d="M15.5 15h2.5"/><path d="M6 6l9.5-2.5L17 6"/>',
        'users' => '<circle cx="9" cy="8.5" r="3.5"/><path d="M2.5 19.5c.6-3.3 3.2-5 6.5-5s5.9 1.7 6.5 5"/><path d="M15.5 5.2a3.5 3.5 0 0 1 0 6.6"/><path d="M18 14.6c1.8.6 3 2.2 3.4 4.9"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4.5 20c.8-3.8 3.7-6 7.5-6s6.7 2.2 7.5 6"/>',
        'layers' => '<path d="M12 3.5 3 8l9 4.5L21 8z"/><path d="m3 12 9 4.5 9-4.5"/><path d="m3 16 9 4.5 9-4.5"/>',
        'db' => '<ellipse cx="12" cy="5.8" rx="7.5" ry="2.8"/><path d="M4.5 5.8v6.2c0 1.5 3.4 2.8 7.5 2.8s7.5-1.3 7.5-2.8V5.8"/><path d="M4.5 12v6.2c0 1.5 3.4 2.8 7.5 2.8s7.5-1.3 7.5-2.8V12"/>',
        'clipboard' => '<rect x="5" y="4.5" width="14" height="16.5" rx="2.2"/><path d="M9 3h6v3H9z"/><path d="m9 13 2 2 4-4"/>',
        'timer' => '<circle cx="12" cy="13.5" r="7.5"/><path d="M12 9.5v4l2.5 1.6"/><path d="M9.5 2.5h5"/><path d="m18.5 6.5 1.3-1.3"/>',
        'bookopen' => '<path d="M12 6.5C10 5 7.5 4.5 3.5 4.5v14c4 0 6.5.5 8.5 2 2-1.5 4.5-2 8.5-2v-14c-4 0-6.5.5-8.5 2z"/><path d="M12 6.5v14"/>',
        'book' => '<path d="M5 4.5A1.5 1.5 0 0 1 6.5 3H19v14H6.5A1.5 1.5 0 0 0 5 18.5z"/><path d="M5 18.5A1.5 1.5 0 0 0 6.5 20H19"/><path d="M9 7h6"/>',
        'monitor' => '<rect x="3" y="4" width="18" height="12.5" rx="2.2"/><path d="M8.5 20.5h7M12 16.5v4"/>',
        'eye' => '<path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12z"/><circle cx="12" cy="12" r="3"/>',
        'gear' => '<circle cx="12" cy="12" r="3"/><circle cx="12" cy="12" r="7"/><path d="M12 2.5V5M12 19v2.5M21.5 12H19M5 12H2.5M18.7 5.3 17 7M7 17l-1.7 1.7M18.7 18.7 17 17M7 7 5.3 5.3"/>',
        'history' => '<path d="M3.5 12a8.5 8.5 0 1 0 2.5-6"/><path d="M3.5 4v4h4"/><path d="M12 8v4.5l3 1.8"/>',
        'search' => '<circle cx="11" cy="11" r="6.5"/><path d="m20 20-4.2-4.2"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'edit' => '<path d="M4 20h4L19 9a2.8 2.8 0 0 0-4-4L4 16z"/><path d="m13.5 6.5 4 4"/>',
        'trash' => '<path d="M4 7h16"/><path d="M9.5 7V4.5h5V7"/><path d="m6.5 7 .8 12.2A1.8 1.8 0 0 0 9.1 21h5.8a1.8 1.8 0 0 0 1.8-1.8L17.5 7"/><path d="M10 11v6M14 11v6"/>',
        'upload' => '<path d="M12 15V4M7.5 8.5 12 4l4.5 4.5"/><path d="M4 15v3.5A2.5 2.5 0 0 0 6.5 21h11a2.5 2.5 0 0 0 2.5-2.5V15"/>',
        'download' => '<path d="M12 4v11M7.5 10.5 12 15l4.5-4.5"/><path d="M4 15v3.5A2.5 2.5 0 0 0 6.5 21h11a2.5 2.5 0 0 0 2.5-2.5V15"/>',
        'filter' => '<path d="M4 5h16l-6.2 7.4V19l-3.6 1.5v-8.1z"/>',
        'down' => '<path d="m6 9 6 6 6-6"/>',
        'right' => '<path d="m9 6 6 6-6 6"/>',
        'left' => '<path d="m15 6-6 6 6 6"/>',
        'x' => '<path d="M6 6l12 12M18 6 6 18"/>',
        'check' => '<path d="m5 12.5 4.5 4.5L19 7.5"/>',
        'ok' => '<circle cx="12" cy="12" r="8.5"/><path d="m8.5 12.2 2.4 2.4 4.6-4.8"/>',
        'alert' => '<path d="M10.3 4.5a2 2 0 0 1 3.4 0l7.4 12.8a2 2 0 0 1-1.7 3H4.6a2 2 0 0 1-1.7-3z"/><path d="M12 10v4M12 17h.01"/>',
        'info' => '<circle cx="12" cy="12" r="8.5"/><path d="M12 11v5M12 8h.01"/>',
        'external' => '<path d="M14 4h6v6M20 4l-8.5 8.5"/><path d="M18 13.5V18a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4.5"/>',
        'file' => '<path d="M6.5 3h7L19 8.5V19a2 2 0 0 1-2 2H6.5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2z"/><path d="M13 3v6h6"/>',
        'link' => '<path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1"/><path d="M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/>',
        'image' => '<rect x="3.5" y="4.5" width="17" height="15" rx="2.5"/><circle cx="9" cy="10" r="1.8"/><path d="m20.5 16-4.5-4.5-8 8"/>',
        'key' => '<circle cx="8" cy="15.5" r="4.5"/><path d="m11.3 12.2 8.2-8.2M16.5 7l2.5 2.5M14.3 9.2l1.8 1.8"/>',
        'lock' => '<rect x="5" y="10.5" width="14" height="10" rx="2.2"/><path d="M8.5 10.5V7.5a3.5 3.5 0 0 1 7 0v3"/>',
        'logout' => '<path d="M14.5 4H18a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3.5"/><path d="M10 16.5 5.5 12 10 7.5M5.5 12H15"/>',
        'menu' => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'panel' => '<rect x="3.5" y="4.5" width="17" height="15" rx="2.5"/><path d="M9.5 4.5v15"/>',
        'chat' => '<path d="M20.5 11.5a8 8 0 0 1-11.8 7L4 19.8l1.3-4.4A8 8 0 1 1 20.5 11.5z"/><path d="M8.5 11.5h.01M12 11.5h.01M15.5 11.5h.01"/>',
        'calendar' => '<rect x="3.5" y="5" width="17" height="15.5" rx="2.5"/><path d="M3.5 10h17M8 3v4M16 3v4"/>',
        'clock' => '<circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/>',
        'crown' => '<path d="M4 8.5 8 12l4-6 4 6 4-3.5-1.5 9.5h-13z"/><path d="M6.5 21h11"/>',
        'more' => '<path d="M5.5 12h.01M12 12h.01M18.5 12h.01"/>',
        'refresh' => '<path d="M20 11.5A8 8 0 0 0 6 6.3L4 8.5"/><path d="M4 4v4.5h4.5"/><path d="M4 12.5a8 8 0 0 0 14 5.2l2-2.2"/><path d="M20 20v-4.5h-4.5"/>',
        'play' => '<path d="M7.5 5v14l11-7z"/>',
        'folder' => '<path d="M3.5 7a2 2 0 0 1 2-2h4l2 2.5h7a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2h-13a2 2 0 0 1-2-2z"/>',
        'tag' => '<path d="M3.5 12.5v-8h8l9 9-8 8z"/><path d="M8 9h.01"/>',
        'chart' => '<path d="M3.5 20.5h17"/><path d="M6.5 17v-5M11 17V7M15.5 17v-8M20 17v-3"/>',
        'shield' => '<path d="M12 3 19.5 6v5.5c0 4.4-3 8.2-7.5 9.5-4.5-1.3-7.5-5.1-7.5-9.5V6z"/><path d="m9 12 2.2 2.2L15.5 10"/>',
        'copy' => '<rect x="8.5" y="8.5" width="12" height="12" rx="2"/><path d="M15.5 8.5v-3a2 2 0 0 0-2-2h-8a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h3"/>',
        'sort' => '<path d="M8 4v16M4.5 16.5 8 20l3.5-3.5M16 20V4M12.5 7.5 16 4l3.5 3.5"/>',
        'power' => '<path d="M12 3.5V12"/><path d="M7 6.2a7.5 7.5 0 1 0 10 0"/>',
        'sigma' => '<path d="M18 5H6l6 7-6 7h12"/>',
        'save' => '<path d="M5 3.5h11L20.5 8v10.5a2 2 0 0 1-2 2h-13a2 2 0 0 1-2-2v-13a2 2 0 0 1 2-2z"/><path d="M8 3.5V8h7V3.5M7.5 20.5V14h9v6.5"/>',
        'grip' => '<path d="M9 6h.01M15 6h.01M9 12h.01M15 12h.01M9 18h.01M15 18h.01"/>',
    ];
    return '<svg class="i' . ($cls !== '' ? ' ' . $cls : '') . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($p[$n] ?? '') . '</svg>';
}

/* ---------- komponen tampilan admin ---------- */
/** Kepala halaman: remah roti, judul, keterangan, tombol aksi. $crumbs = [[label, path], ...]. */
function ui_head(string $judul, array $crumbs = [], string $aksi = '', string $sub = ''): string
{
    $c = '';
    if ($crumbs) {
        $c = '<nav class="crumb" aria-label="Lokasi">';
        foreach ($crumbs as [$l, $p]) $c .= '<a href="' . h(url($p)) . '">' . h($l) . '</a>' . ico('right');
        $c .= '</nav>';
    }
    return '<div class="ph"><div class="ph-t">' . $c . '<h1>' . $judul . '</h1>' . ($sub !== '' ? '<p>' . $sub . '</p>' : '') . '</div>' . ($aksi !== '' ? '<div class="ph-a">' . $aksi . '</div>' : '') . '</div>';
}

/** Tab bergaris bawah. $tabs = [key => [label, href, jumlah|null]]. */
function ui_tabs(array $tabs, string $aktif): string
{
    $o = '<nav class="tabs" aria-label="Bagian">';
    foreach ($tabs as $k => $t) {
        $o .= '<a href="' . h($t[1]) . '"' . ((string)$k === $aktif ? ' aria-current="page"' : '') . '>' . h($t[0]) . (isset($t[2]) && $t[2] !== null ? '<span class="n">' . (int)$t[2] . '</span>' : '') . '</a>';
    }
    return $o . '</nav>';
}

function ui_empty(string $ikon, string $judul, string $teks = '', string $aksi = ''): string
{
    return '<div class="empty">' . ico($ikon) . '<b>' . h($judul) . '</b>' . ($teks !== '' ? '<p>' . $teks . '</p>' : '') . $aksi . '</div>';
}

/** Tombol/tautan berikon. $jenis: '' (utama), ghost, flat, danger, dark. */
function ui_btn(string $href, string $label, string $ikon = '', string $jenis = 'ghost', string $attr = ''): string
{
    return '<a class="btn ' . h($jenis) . ' sm' . ($label === '' ? ' icon' : '') . '" href="' . h($href) . '"' . ($attr !== '' ? ' ' . $attr : '') . '>' . ($ikon !== '' ? ico($ikon) : '') . h($label) . '</a>';
}

/** Tombol POST satu klik (form kecil). */
function ui_post(string $path, string $label, string $ikon = '', string $jenis = 'ghost', string $konfirmasi = '', array $hidden = [], string $tip = ''): string
{
    $o = '<form method="post" action="' . h(url($path)) . '" class="inline"' . ($konfirmasi !== '' ? ' data-confirm="' . h($konfirmasi) . '"' : '') . '>' . csrf_field();
    foreach ($hidden as $k => $v) $o .= '<input type="hidden" name="' . h($k) . '" value="' . h($v) . '">';
    return $o . '<button class="btn ' . h($jenis) . ' sm' . ($label === '' ? ' icon' : '') . '" type="submit"' . ($tip !== '' ? ' title="' . h($tip) . '" aria-label="' . h($tip) . '"' : '') . '>' . ($ikon !== '' ? ico($ikon) : '') . h($label) . '</button></form>';
}

/** Saklar yang langsung menyimpan saat diubah. */
function ui_switch(string $path, bool $on, string $label = '', string $nama = 'nilai'): string
{
    return '<form method="post" action="' . h(url($path)) . '" class="inline">' . csrf_field() . '<input type="hidden" name="' . h($nama) . '" value="' . ($on ? '0' : '1') . '"><label class="sw"><input type="checkbox" ' . ($on ? 'checked ' : '') . 'data-autosubmit aria-label="' . h($label ?: 'Ubah status') . '">' . ($label !== '' ? '<span>' . h($label) . '</span>' : '') . '</label></form>';
}

/** Tingkat kesulitan sebagai titik 1-3. */
function ui_tingkat(int $t): string
{
    $nm = [1 => 'Mudah', 2 => 'Sedang', 3 => 'Sulit'][$t] ?? 'Sedang';
    return '<span class="lvl l' . $t . '" title="' . $nm . '"><i></i><i></i><i></i><em>' . $nm . '</em></span>';
}

/** Potongan teks soal untuk daftar: tanpa tag, rumus tidak terpotong di tengah. */
function soal_cuplik(string $t, int $n = 150): string
{
    // teks soal disimpan sebagai teks biasa (bukan HTML); jangan strip_tags karena "x<13" akan terpotong
    $t = trim((string)preg_replace('/\s+/', ' ', (string)preg_replace('/\[(img|up):[^\]]+\]/', ' [gambar] ', $t)));
    if (mb_strlen($t) <= $n) return $t;
    $c = mb_substr($t, 0, $n);
    if (substr_count($c, '$') % 2 === 1) $c = mb_substr($c, 0, (int)mb_strrpos($c, '$'));
    return rtrim($c) . ' …';
}

/* ---------- pratinjau dashboard peserta ---------- */
const PRATINJAU_EMAIL = 'pratinjau-%@mathletics.local';

/** Syarat SQL untuk menyembunyikan akun pratinjau dari daftar dan statistik. */
function bukan_pratinjau(string $alias = 'u'): string
{
    return "COALESCE($alias.email,'') NOT LIKE '" . PRATINJAU_EMAIL . "'";
}

/** Akun bayangan untuk pratinjau (nonaktif, tidak bisa dipakai masuk). */
function pratinjau_akun(string $peran): array
{
    $email = 'pratinjau-' . $peran . '@mathletics.local';
    $u = one('SELECT * FROM users WHERE email=?', [$email]);
    if (!$u) {
        ins('INSERT INTO users (peran, nama, hp, email, sandi, harus_ganti, aktif, dibuat) VALUES (?,?,?,?,?,0,0,?)',
            [$peran, $peran === 'siswa' ? 'Pratinjau Siswa' : 'Pratinjau Peserta', null, $email, password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT), now()]);
        $u = one('SELECT * FROM users WHERE email=?', [$email]);
    }
    return $u;
}

/** Bilah penanda mode pratinjau di halaman siswa/peserta. */
function pratinjau_bar(): string
{
    if (!pratinjau_ro()) return '';
    $p = $_SESSION['pratinjau'];
    return '<div class="pv-bar" role="status"><span class="pv-dot"></span><span><b>Mode pratinjau</b> &middot; ' . h($p['label'] ?? '') . '. Aksi apa pun tidak disimpan.</span>'
        . '<a href="' . h(url('admin/pratinjau')) . '">Ganti</a>'
        . '<form method="post" action="' . h(url('admin/pratinjau/keluar')) . '">' . csrf_field() . '<button type="submit">Kembali ke admin</button></form></div>'
        . '<style>.pv-bar{position:fixed;left:50%;bottom:16px;transform:translateX(-50%);z-index:9999;display:flex;align-items:center;gap:12px;flex-wrap:nowrap;justify-content:center;width:max-content;max-width:calc(100% - 24px);background:#111827;color:#fff;font:500 13px/1.4 "Plus Jakarta Sans",system-ui,sans-serif;padding:10px 12px 10px 16px;border-radius:14px;box-shadow:0 12px 32px rgba(0,0,0,.28)}'
        . '.pv-bar b{font-weight:700}.pv-dot{width:8px;height:8px;border-radius:50%;background:#fbbf24;box-shadow:0 0 0 4px rgba(251,191,36,.25);flex:none}.pv-bar a,.pv-bar button{color:#fff;font:600 12.5px "Plus Jakarta Sans",system-ui,sans-serif;background:rgba(255,255,255,.12);border:0;border-radius:8px;padding:6px 10px;text-decoration:none;cursor:pointer}.pv-bar button{background:#e11d48}.pv-bar form{margin:0}.pv-bar a,.pv-bar button{white-space:nowrap}@media(max-width:760px){.pv-bar{flex-wrap:wrap;width:auto}}</style>';
}

/* ---------- cek kelengkapan konten ---------- */
/**
 * Daftar konten yang belum lengkap, dipakai di Ringkasan dan halaman Pratinjau.
 * @return array<int, array{0: string, 1: string, 2: string, 3: string}> [tingkat bad|warn, grup, teks, path perbaikan]
 */
function konten_cek(): array
{
    $o = [];
    if (setting('wa') === '') $o[] = ['bad', 'Umum', 'Nomor WhatsApp admin belum diisi, tombol WA di situs tidak berfungsi', 'admin/pengaturan#bayar'];
    if (setting('qris') === '' && str_contains(setting('instruksi_bayar'), '(ubah di menu Pengaturan admin)')) $o[] = ['bad', 'Umum', 'Rekening atau QRIS pembayaran belum diisi', 'admin/pengaturan#bayar'];
    foreach (all("SELECT p.id, p.nama FROM paket p WHERE p.status='aktif' AND p.tipe='kelas' AND NOT EXISTS (SELECT 1 FROM pertemuan pt WHERE pt.paket_id=p.id)") as $r)
        $o[] = ['bad', 'Bimbel', 'Paket "' . $r['nama'] . '" aktif tapi belum punya pertemuan', 'admin/paket/' . $r['id'] . '?tab=materi'];
    foreach (all("SELECT pt.id, pt.judul, p.nama FROM pertemuan pt JOIN paket p ON p.id=pt.paket_id WHERE pt.terbuka=1 AND NOT EXISTS (SELECT 1 FROM berkas b WHERE b.pertemuan_id=pt.id AND b.tampil=1) ORDER BY pt.paket_id, pt.urut LIMIT 10") as $r)
        $o[] = ['bad', 'Bimbel', $r['judul'] . ' (' . $r['nama'] . ') sudah dibuka tapi belum ada berkas materi', 'admin/pertemuan/' . $r['id']];
    foreach (all("SELECT p.id, p.nama, COUNT(*) AS n FROM pertemuan pt JOIN paket p ON p.id=pt.paket_id WHERE p.status='aktif' AND pt.tanggal IS NULL GROUP BY p.id, p.nama") as $r)
        $o[] = ['warn', 'Bimbel', $r['n'] . ' pertemuan di "' . $r['nama'] . '" belum dijadwalkan', 'admin/paket/' . $r['id'] . '?tab=materi'];
    foreach (all("SELECT t.id, t.judul FROM tes t WHERE t.status='aktif' AND NOT EXISTS (SELECT 1 FROM tes_soal ts JOIN soal s ON s.id=ts.soal_id WHERE ts.tes_id=t.id AND s.aktif=1)") as $r)
        $o[] = ['bad', 'Bimbel', 'Tes "' . $r['judul'] . '" aktif tapi tidak berisi soal aktif', 'admin/tes/' . $r['id']];
    if (!val("SELECT COUNT(*) FROM tes WHERE publik=1 AND status='aktif' AND tipe='diagnostik'")) $o[] = ['warn', 'Bimbel', 'Belum ada tes diagnostik gratis yang aktif di situs', 'admin/tes'];
    $contoh = (int)val('SELECT COUNT(*) FROM tes_soal ts JOIN soal s ON s.id=ts.soal_id JOIN tes t ON t.id=ts.tes_id WHERE s.contoh=1 AND t.status=?', ['aktif']);
    if ($contoh) $o[] = ['warn', 'Bimbel', $contoh . ' soal contoh bawaan masih dipakai di tes aktif', 'admin/soal?status=contoh'];
    if (tabel_ada('cpns_bab')) {
        foreach (all("SELECT id, judul FROM cpns_bab WHERE aktif=1 AND (materi IS NULL OR materi='')") as $r)
            $o[] = ['warn', 'CPNS', 'Bab "' . $r['judul'] . '" tampil tapi materinya kosong', 'admin/cpns/bab/' . $r['id']];
        foreach (all("SELECT b.id, b.judul, (SELECT COUNT(*) FROM cpns_soal s WHERE s.bab_id=b.id AND s.aktif=1) AS n FROM cpns_bab b WHERE b.aktif=1") as $r)
            if ((int)$r['n'] < 5) $o[] = ['warn', 'CPNS', 'Bab "' . $r['judul'] . '" hanya punya ' . (int)$r['n'] . ' soal latihan aktif', 'admin/cpns/soal?bab=' . $r['id']];
        foreach (all("SELECT t.id, t.judul, t.jenis, (SELECT COUNT(*) FROM cpns_tryout_soal ts JOIN cpns_soal s ON s.id=ts.soal_id WHERE ts.tryout_id=t.id AND s.aktif=1) AS n FROM cpns_tryout t WHERE t.status='aktif'") as $r) {
            $std = $r['jenis'] === 'SKD' ? array_sum(CPNS_JUMLAH) : (CPNS_JUMLAH[$r['jenis']] ?? 0);
            if ((int)$r['n'] === 0) $o[] = ['bad', 'CPNS', 'Tryout "' . $r['judul'] . '" aktif tapi kosong', 'admin/cpns/tryout/' . $r['id']];
            elseif ((int)$r['n'] < $std) $o[] = ['warn', 'CPNS', 'Tryout "' . $r['judul'] . '" berisi ' . (int)$r['n'] . ' dari ' . $std . ' soal standar', 'admin/cpns/tryout/' . $r['id']];
        }
        if (!val("SELECT COUNT(*) FROM cpns_tryout WHERE status='aktif' AND premium=0")) $o[] = ['warn', 'CPNS', 'Belum ada tryout gratis untuk peserta baru', 'admin/cpns/tryout'];
    }
    usort($o, fn($a, $b) => ($a[0] === 'bad' ? 0 : 1) <=> ($b[0] === 'bad' ? 0 : 1));
    return $o;
}

/* ---------- paginasi ---------- */
/**
 * Ambil satu halaman data. $dari berisi bagian "FROM ... WHERE ..." (tanpa GROUP BY).
 * @return array{rows: array, total: int, hal: int, maks: int, per: int}
 */
function paginate(string $pilih, string $dari, array $p, string $urut, int $per = 50): array
{
    $total = (int)val("SELECT COUNT(*) FROM $dari", $p);
    $maks = max(1, (int)ceil($total / $per));
    $hal = min($maks, max(1, (int)qs('hal', '1')));
    $rows = all("SELECT $pilih FROM $dari ORDER BY $urut LIMIT $per OFFSET " . (($hal - 1) * $per), $p);
    return ['rows' => $rows, 'total' => $total, 'hal' => $hal, 'maks' => $maks, 'per' => $per];
}

/** Tautan ke halaman ini dengan parameter GET yang diganti/ditambah. Nilai null menghapus parameter. */
function url_qs(array $ganti): string
{
    $q = array_filter($_GET, 'is_string');
    foreach ($ganti as $k => $v) {
        if ($v === null || $v === '') unset($q[$k]);
        else $q[$k] = (string)$v;
    }
    return url(ltrim(current_path(), '/')) . ($q ? '?' . http_build_query($q) : '');
}

function pager_html(array $pg): string
{
    $info = '<span class="mute">' . number_format($pg['total'], 0, ',', '.') . ' data'
        . ($pg['maks'] > 1 ? ' &middot; halaman ' . $pg['hal'] . ' dari ' . $pg['maks'] : '') . '</span>';
    if ($pg['maks'] <= 1) return '<div class="pager">' . $info . '</div>';
    $o = '<nav class="pager" aria-label="Halaman">';
    $o .= $pg['hal'] > 1 ? '<a class="btn ghost sm" href="' . h(url_qs(['hal' => $pg['hal'] - 1 > 1 ? $pg['hal'] - 1 : null])) . '">&larr; Sebelumnya</a>' : '';
    $o .= $info;
    $o .= $pg['hal'] < $pg['maks'] ? '<a class="btn ghost sm" href="' . h(url_qs(['hal' => $pg['hal'] + 1])) . '">Berikutnya &rarr;</a>' : '';
    return $o . '</nav>';
}

/* ---------- CSV ---------- */
/** Kirim CSV ke peramban lalu berhenti. Titik koma agar langsung rapi di Excel berbahasa Indonesia. */
function csv_out(string $nama, array $head, iterable $rows, string $delim = ';'): never
{
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . preg_replace('/[^A-Za-z0-9._-]/', '_', $nama) . '"');
    header('Cache-Control: no-store');
    $o = fopen('php://output', 'w');
    fwrite($o, "\xEF\xBB\xBF");
    fputcsv($o, $head, $delim, '"', '');
    foreach ($rows as $r) fputcsv($o, array_map(fn($v) => (string)$v, array_values($r)), $delim, '"', '');
    fclose($o);
    exit;
}

/**
 * Baca CSV unggahan (pemisah koma atau titik koma dideteksi otomatis), lewati baris judul dan baris kosong.
 * @return array<int, array>|null  nomor baris di berkas => kolom yang sudah di-trim dan dipad; null kalau unggahan tidak valid.
 */
function csv_baca(?array $f, int $maks, int $kolom): ?array
{
    if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || $f['size'] > $maks || !is_uploaded_file($f['tmp_name'])) return null;
    $isi = (string)preg_replace('/^\xEF\xBB\xBF/', '', (string)file_get_contents($f['tmp_name']));
    $baris1 = strtok($isi, "\n") ?: '';
    $delim = substr_count($baris1, ';') > substr_count($baris1, ',') ? ';' : ',';
    $h = fopen('php://temp', 'r+');
    fwrite($h, $isi);
    rewind($h);
    fgetcsv($h, 0, $delim, '"', '');
    $out = [];
    $n = 1;
    while (($r = fgetcsv($h, 0, $delim, '"', '')) !== false) {
        $n++;
        if (count(array_filter($r, fn($x) => trim((string)$x) !== '')) === 0) continue;
        $out[$n] = array_pad(array_map(fn($x) => trim((string)$x), $r), $kolom, '');
    }
    fclose($h);
    return $out;
}

/* ---------- akun ---------- */
/** Kredensial sekali tampil + tautan WhatsApp, untuk siswa Bimbel maupun peserta CPNS. */
function buat_kredensial(string $nama, string $hp, string $pw, string $peran = 'siswa'): array
{
    $cpns = $peran === 'peserta';
    $masuk = $cpns ? rtrim(cpns_url(), '/') . '/masuk' : abs_url('masuk');
    $teks = 'Halo, akun ' . ($cpns ? 'CPNS' : 'belajar') . " {$nama} di Mathletics " . ($cpns ? 'sudah direset' : 'sudah aktif') . ".\nMasuk di {$masuk}\nNomor HP: {$hp}\nPassword " . ($cpns ? 'sementara' : 'awal') . ": {$pw}\n(Kamu akan diminta menggantinya saat masuk pertama.)";
    return ['nama' => $nama, 'hp' => $hp, 'pw' => $pw, 'wa' => $hp !== '' ? wa_link($hp, $teks) : ''];
}

/** Kata kunci untuk mencocokkan nomor HP: "0812-3456" dicari sebagai "8123456" agar cocok dengan 62812...; teks biasa dibiarkan. */
function hp_cari(string $q): string
{
    if (!preg_match('/^[\d\s+().-]{4,}$/', $q)) return $q;
    $d = normalize_hp($q);
    return str_starts_with($d, '62') ? substr($d, 2) : $d;
}

function peran_label(string $p): string
{
    return ['siswa' => 'Siswa Bimbel', 'peserta' => 'Peserta CPNS', 'admin' => 'Admin'][$p] ?? $p;
}

/* ---------- paket ---------- */
/** Kuota terpakai semua paket dalam satu kueri (pengganti kuota_terpakai() per paket). */
function kuota_terpakai_semua(): array
{
    $batas = date('Y-m-d H:i:s', time() - 48 * 3600);
    $o = [];
    foreach (all("SELECT paket_id, COUNT(*) AS n FROM pendaftaran WHERE status IN ('menunggu_konfirmasi','lunas') OR (status='menunggu_bayar' AND dibuat > ?) GROUP BY paket_id", [$batas]) as $r) {
        $o[(int)$r['paket_id']] = (int)$r['n'];
    }
    return $o;
}
