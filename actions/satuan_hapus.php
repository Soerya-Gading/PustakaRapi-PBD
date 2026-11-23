<?php
declare(strict_types=1);

if (!auth_can_manage('satuan')) {
    $_SESSION['flash_notification'] = [
        'type'    => 'gagal',
        'message' => 'Anda tidak memiliki otorisasi untuk menghapus satuan.',
    ];
    header('Location: ?page=satuan');
    exit;
}

$idsatuan = (int)($_POST['idsatuan'] ?? 0);
if ($idsatuan <= 0) {
    $_SESSION['flash_notification'] = [
        'type'    => 'gagal',
        'message' => 'ID satuan tidak valid.',
    ];
    header('Location: ?page=satuan');
    exit;
}

$cek = $pdo->prepare('SELECT COUNT(*) FROM barang WHERE idsatuan = ?');
$cek->execute([$idsatuan]);
$terpakai = (int)$cek->fetchColumn();

if ($terpakai > 0) {
    $_SESSION['flash_notification'] = [
        'type'    => 'gagal',
        'message' => 'Satuan tidak dapat dihapus karena masih digunakan oleh ' . $terpakai . ' buku di katalog.',
    ];
    header('Location: ?page=satuan');
    exit;
}

try {
    $stmt = $pdo->prepare('DELETE FROM satuan WHERE idsatuan = ?');
    $stmt->execute([$idsatuan]);
    $_SESSION['flash_notification'] = [
        'type'    => 'ok',
        'message' => 'Satuan berhasil dihapus.',
    ];
} catch (PDOException $ex) {
    $kode = (int)($ex->errorInfo[1] ?? 0);
    if ($kode === 1451) {
        $_SESSION['flash_notification'] = [
            'type'    => 'gagal',
            'message' => 'Penghapusan ditolak database: Satuan ini memiliki keterkaitan dengan rekaman lain.',
        ];
    } else {
        error_log('[Satuan Hapus Error] ' . $ex->getMessage());
        $_SESSION['flash_notification'] = [
            'type'    => 'gagal',
            'message' => 'Terjadi kesalahan sistem saat menghapus satuan.',
        ];
    }
}

header('Location: ?page=satuan');
exit;