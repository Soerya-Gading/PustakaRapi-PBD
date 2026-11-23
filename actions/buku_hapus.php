<?php
declare(strict_types=1);

if (!auth_can_manage('buku')) {
    $_SESSION['flash_notification'] = [
        'type'    => 'gagal',
        'message' => 'Anda tidak memiliki otorisasi untuk menghapus buku.',
    ];
    header('Location: ?page=buku');
    exit;
}

$idbarang = (int)($_POST['idbarang'] ?? 0);
if ($idbarang <= 0) {$_SESSION['flash_notification'] = [
        'type'    => 'gagal',
        'message' => 'ID buku tidak valid.',
    ];
    header('Location: ?page=buku');
    exit;
}

try {
    $stmt = $pdo->prepare('DELETE FROM barang WHERE idbarang = ?');$stmt->execute([$idbarang]);$_SESSION['flash_notification'] = [
        'type'    => 'ok',
        'message' => 'Buku ID #' . $idbarang . ' berhasil dihapus.',
    ];
} catch (PDOException $ex) {
    $kode = (int)($ex->errorInfo[1] ?? 0);
    if ($kode === 1451) {$_SESSION['flash_notification'] = [
            'type'    => 'gagal',
            'message' => 'Buku tidak dapat dihapus karena telah terhubung ke transaksi pengadaan, penerimaan, atau penjualan.',
        ];
    } else {
        error_log('[Buku Hapus Error] ' . $ex->getMessage());$_SESSION['flash_notification'] = [
            'type'    => 'gagal',
            'message' => 'Terjadi kesalahan sistem saat menghapus data buku.',
        ];
    }
}

header('Location: ?page=buku');
exit;