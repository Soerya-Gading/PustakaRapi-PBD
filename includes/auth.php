<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE && !headers_sent()) {
    session_start();
}

function auth_check(): bool
{
    return !empty($_SESSION['auth_user']['iduser']);
}

function auth_user(): ?array
{
    return $_SESSION['auth_user'] ?? null;
}

function auth_id(): ?int
{
    return isset($_SESSION['auth_user']['iduser']) ? (int)$_SESSION['auth_user']['iduser'] : null;
}

function auth_username(): string
{
    return (string)($_SESSION['auth_user']['username'] ?? 'Tamu');
}

function auth_role_id(): ?int
{
    return isset($_SESSION['auth_user']['idrole']) ? (int)$_SESSION['auth_user']['idrole'] : null;
}

function auth_role_name(): string
{
    return (string)($_SESSION['auth_user']['nama_role'] ?? 'Pengunjung');
}

function auth_has_permission(string $page): bool
{
    if (!auth_check()) {
        return false;
    }

    $role = auth_role_name();
    if ($role === 'Administrator') {
        return true;
    }

    $permissions = [
        'Kasir' => [
            'dashboard', 'penjualan', 'laporan-penjualan', 'buku'
        ],
        'Gudang' => [
            'dashboard', 'penerimaan', 'kartu-stok', 'buku'
        ],
        'Purchasing' => [
            'dashboard', 'pengadaan', 'penerimaan', 'vendor', 'satuan', 'buku'
        ],
        'Supervisor' => [
            'dashboard', 'laporan-penjualan', 'kartu-stok', 'pengadaan', 'penerimaan', 'penjualan', 'margin', 'buku'
        ],
    ];

    $allowedPages = $permissions[$role] ?? [];
    return in_array($page, $allowedPages, true);
}

function auth_can_manage(string $page): bool
{
    if (!auth_check()) {
        return false;
    }

    $role = auth_role_name();
    if ($role === 'Administrator') {
        return true;
    }

    $writePermissions = [
        'Kasir' => ['penjualan'],
        'Gudang' => ['penerimaan'],
        'Purchasing' => ['pengadaan', 'penerimaan', 'vendor', 'satuan'],
        'Supervisor' => ['margin'],
    ];

    $allowed = $writePermissions[$role] ?? [];
    return in_array($page, $allowed, true);
}

function auth_require_page(string $page): void
{
    if (!auth_check()) {
        if (session_status() !== PHP_SESSION_ACTIVE && !headers_sent()) {
            session_start();
        }
        $_SESSION['flash_notification'] = [
            'type'    => 'warning',
            'message' => 'Silakan masuk terlebih dahulu untuk mengakses sistem.',
        ];
        header('Location: ?page=login');
        exit;
    }

    if (!auth_has_permission($page)) {
        http_response_code(403);
        include __DIR__ . '/layout-header.php';
        ?>
        <div class="content-container">
            <div class="error-forbidden-card">
                <div class="error-forbidden-icon">
                    <svg viewBox="0 0 24 24" width="48" height="48" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"></circle>
                        <line x1="4.93" y1="4.93" x2="19.07" y2="19.07"></line>
                    </svg>
                </div>
                <h2>Akses Ditolak (403 Forbidden)</h2>
                <p>Role Anda saat ini (<strong><?= htmlspecialchars(auth_role_name(), ENT_QUOTES, 'UTF-8') ?></strong>) tidak memiliki otorisasi untuk mengakses halaman <strong><?= htmlspecialchars($page, ENT_QUOTES, 'UTF-8') ?></strong>.</p>
                <div style="margin-top: 24px;">
                    <a href="?page=dashboard" class="btn btn-primary">Kembali ke Dashboard</a>
                </div>
            </div>
        </div>
        <?php
        include __DIR__ . '/layout-footer.php';
        exit;
    }
}

function auth_login(PDO $pdo, string $username, string $password): array
{
    $username = trim($username);
    if ($username === '' || $password === '') {
        return ['ok' => false, 'pesan' => 'Username dan password wajib diisi.'];
    }

    $stmt = $pdo->prepare('SELECT iduser, password FROM `user` WHERE username = ? LIMIT 1');
    $stmt->execute([$username]);
    $akun = $stmt->fetch();

    if (!$akun || !password_verify($password, $akun['password'])) {
        return ['ok' => false, 'pesan' => 'Username atau password salah.'];
    }

    // Data username dan nama role diambil dari view v_user
    $stmt = $pdo->prepare('SELECT iduser, username, idrole, nama_role FROM v_user WHERE iduser = ?');
    $stmt->execute([$akun['iduser']]);
    $user = $stmt->fetch();

    $_SESSION['auth_user'] = [
        'iduser'    => (int)$user['iduser'],
        'username'  => (string)$user['username'],
        'idrole'    => (int)$user['idrole'],
        'nama_role' => (string)($user['nama_role'] ?? 'Pengguna'),
        'login_at'  => date('Y-m-d H:i:s'),
    ];

    if (session_status() === PHP_SESSION_ACTIVE && !headers_sent()) {
        session_regenerate_id(true);
    }

    return ['ok' => true, 'user' => $_SESSION['auth_user']];
}

function auth_logout(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    unset($_SESSION['auth_user']);
    session_destroy();
}