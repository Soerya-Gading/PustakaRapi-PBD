<?php
declare(strict_types=1);

if (!auth_can_manage('vendor')) {
    $_SESSION['flash_notification'] = [
        'type'    => 'gagal',
        'message' => 'Anda tidak memiliki otorisasi untuk menghapus vendor.',
    ];
    header('Location: ?page=vendor');
    exit;
}

$idvendor = (int)($_POST['idvendor'] ?? 0);
if ($idvendor <= 0) {
    $_SESSION['flash_notification'] = [
        'type'    => 'gagal',
        'message' => 'ID vendor tidak valid.',
    ];
    header('Location: ?page=vendor');
    exit;
}

$cek = $pdo->prepare('SELECT COUNT(*) FROM pengadaan WHERE vendor_idvendor = ?');
$cek->execute([$idvendor]);
$terpakai = (int)$cek->fetchColumn();

if ($terpakai > 0) {
    $_SESSION['flash_notification'] = [
        'type'    => 'gagal',
        'message' => 'Vendor tidak dapat dihapus karena tercatat dalam ' . $terpakai . ' berkas pengadaan.',
    ];
    header('Location: ?page=vendor');
    exit;
}

try {
    $stmt = $pdo->prepare('DELETE FROM vendor WHERE idvendor = ?');
    $stmt->execute([$idvendor]);
    $_SESSION['flash_notification'] = [
        'type'    => 'ok',
        'message' => 'Vendor berhasil dihapus.',
    ];
} catch (PDOException $ex) {
    $kode = (int)($ex->errorInfo[1] ?? 0);
    if ($kode === 1451) {
        $_SESSION['flash_notification'] = [
            'type'    => 'gagal',
            'message' => 'Penghapusan ditolak database: Data vendor masih terhubung ke tabel relasional.',
        ];
    } else {
        error_log('[Vendor Hapus Error] ' . $ex->getMessage());
        $_SESSION['flash_notification'] = [
            'type'    => 'gagal',
            'message' => 'Terjadi kesalahan sistem saat menghapus vendor.',
        ];
    }
}

header('Location: ?page=vendor');
exit;