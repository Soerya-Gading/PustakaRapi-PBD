<?php
declare(strict_types=1);

if (auth_role_name() !== 'Administrator') {
    $_SESSION['flash_notification'] = [
        'type'    => 'gagal',
        'message' => 'Hanya Administrator yang memiliki wewenang menghapus pengguna.',
    ];
    header('Location: ?page=user');
    exit;
}

$iduser = (int)($_POST['iduser'] ?? 0);
if ($iduser <= 0) {
    $_SESSION['flash_notification'] = [
        'type'    => 'gagal',
        'message' => 'ID pengguna tidak valid.',
    ];
    header('Location: ?page=user');
    exit;
}

if ($iduser === auth_id()) {
    $_SESSION['flash_notification'] = [
        'type'    => 'gagal',
        'message' => 'Anda tidak dapat menghapus akun Anda sendiri saat sedang masuk.',
    ];
    header('Location: ?page=user');
    exit;
}

try {
    $stmt = $pdo->prepare('DELETE FROM `user` WHERE iduser = ?');
    $stmt->execute([$iduser]);
    $_SESSION['flash_notification'] = [
        'type'    => 'ok',
        'message' => 'Pengguna berhasil dihapus.',
    ];
} catch (PDOException $ex) {
    $kode = (int)($ex->errorInfo[1] ?? 0);
    if ($kode === 1451) {
        $_SESSION['flash_notification'] = [
            'type'    => 'gagal',
            'message' => 'Pengguna tidak dapat dihapus karena telah tercatat dalam histori transaksi sistem.',
        ];
    } else {
        error_log('[User Hapus Error] ' . $ex->getMessage());
        $_SESSION['flash_notification'] = [
            'type'    => 'gagal',
            'message' => 'Terjadi kesalahan sistem saat menghapus data pengguna.',
        ];
    }
}

header('Location: ?page=user');
exit;