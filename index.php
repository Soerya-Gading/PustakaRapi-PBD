<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/auth.php';

try {
    $pdo = get_db_connection();
} catch (Exception $ex) {
    http_response_code(503);
    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Database Offline · PustakaRapi</title>
        <link rel="stylesheet" href="public/css/app.css">
    </head>
    <body style="background:#f1f5f9; display:flex; align-items:center; justify-content:center; min-height:100vh;">
        <div class="card" style="max-width:520px; text-align:center; padding:48px 32px;">
            <div style="width:64px; height:64px; border-radius:50%; background:var(--danger-soft); color:var(--danger); display:flex; align-items:center; justify-content:center; margin:0 auto 20px;">
                <svg viewBox="0 0 24 24" width="32" height="32" fill="none" stroke="currentColor" stroke-width="2">
                    <ellipse cx="12" cy="5" rx="9" ry="3"></ellipse>
                    <path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"></path>
                    <path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"></path>
                </svg>
            </div>
            <h2>Layanan Database Tidak Terjangkau</h2>
            <p style="color:var(--text-muted); font-size:0.95rem; margin-top:8px;">
                Aplikasi tidak dapat terhubung ke MySQL pada port 3306. Pastikan Apache dan MySQL pada Laragon sudah dijalankan.
            </p>
            <div style="margin-top:24px;">
                <a href="" class="btn btn-primary">Muat Ulang Halaman</a>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit;
}

$action = trim((string)($_GET['action'] ?? ($_POST['action'] ?? '')));

if ($action !== '') {
    if (!csrf_verify()) {
        $_SESSION['flash_notification'] = [
            'type'    => 'gagal',
            'message' => 'Validasi token keamanan (CSRF) kedaluwarsa. Silakan muat ulang formulir.',
        ];
        $referer = $_SERVER['HTTP_REFERER'] ?? '?page=dashboard';
        header('Location: ' . $referer);
        exit;
    }

    $allowedActions = [
        'auth_login',
        'buku_simpan', 'buku_hapus',
        'satuan_simpan', 'satuan_hapus',
        'vendor_simpan', 'vendor_hapus',
        'role_simpan', 'role_hapus',
        'user_simpan', 'user_hapus',
        'margin_simpan', 'margin_hapus',
        'pengadaan_simpan',
        'penerimaan_simpan',
        'penjualan_simpan',
    ];

    if (in_array($action, $allowedActions, true)) {
        require __DIR__ . '/actions/' . $action . '.php';
        exit;
    } else {
        $_SESSION['flash_notification'] = [
            'type'    => 'gagal',
            'message' => 'Aksi yang diminta tidak dikenali oleh sistem.',
        ];
        header('Location: ?page=dashboard');
        exit;
    }
}

$page = trim((string)($_GET['page'] ?? ''));

if ($page === 'logout') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify()) {
        header('Location: ?page=dashboard');
        exit;
    }
    auth_logout();
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    $_SESSION['flash_notification'] = [
        'type'    => 'ok',
        'message' => 'Anda telah berhasil keluar dari akun.',
    ];
    header('Location: ?page=login');
    exit;
}

if ($page === 'login') {
    require __DIR__ . '/pages/login.php';
    exit;
}

if (!auth_check()) {
    header('Location: ?page=login');
    exit;
}

if ($page === '') {
    $page = 'dashboard';
}

$allowedPages = [
    'dashboard',
    'buku',
    'satuan',
    'vendor',
    'role',
    'user',
    'margin',
    'pengadaan',
    'penerimaan',
    'penjualan',
    'laporan-penjualan',
    'kartu-stok',
];

if (!in_array($page, $allowedPages, true)) {
    $page = 'dashboard';
}

$pageFile = __DIR__ . '/pages/' . $page . '.php';
if (is_file($pageFile)) {
    require $pageFile;
} else {
    $_SESSION['flash_notification'] = [
        'type'    => 'gagal',
        'message' => 'Halaman tidak ditemukan.',
    ];
    header('Location: ?page=dashboard');
    exit;
}