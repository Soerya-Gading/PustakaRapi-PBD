<?php
declare(strict_types=1);

if (!auth_can_manage('margin')) {
    $_SESSION['flash_notification'] = [
        'type'    => 'gagal',
        'message' => 'Anda tidak memiliki hak akses untuk menghapus margin penjualan.',
    ];
    header('Location: ?page=margin');
    exit;
}

$idmargin = (int)($_POST['idmargin_penjualan'] ?? 0);
if ($idmargin <= 0) {
    $_SESSION['flash_notification'] = [
        'type'    => 'gagal',
        'message' => 'ID margin tidak valid.',
    ];
    header('Location: ?page=margin');
    exit;
}

$cek = $pdo->prepare('SELECT COUNT(*) FROM penjualan WHERE idmargin_penjualan = ?');
$cek->execute([$idmargin]);
$terpakai = (int)$cek->fetchColumn();

if ($terpakai > 0) {
    $_SESSION['flash_notification'] = [
        'type'    => 'gagal',
        'message' => 'Margin penjualan tidak dapat dihapus karena tercatat dalam ' . $terpakai . ' transaksi penjualan.',
    ];
    header('Location: ?page=margin');
    exit;
}

try {
    $stmt = $pdo->prepare('DELETE FROM margin_penjualan WHERE idmargin_penjualan = ?');
    $stmt->execute([$idmargin]);
    $_SESSION['flash_notification'] = [
        'type'    => 'ok',
        'message' => 'Margin penjualan berhasil dihapus.',
    ];
} catch (PDOException $ex) {
    error_log('[Margin Hapus Error] ' . $ex->getMessage());
    $_SESSION['flash_notification'] = [
        'type'    => 'gagal',
        'message' => 'Terjadi kesalahan sistem saat menghapus margin.',
    ];
}

header('Location: ?page=margin');
exit;