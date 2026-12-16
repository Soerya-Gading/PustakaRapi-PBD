<?php
declare(strict_types=1);

if (!auth_can_manage('margin')) {
    $_SESSION['flash_notification'] = [
        'type'    => 'gagal',
        'message' => 'Anda tidak memiliki hak akses untuk memodifikasi margin penjualan.',
    ];
    header('Location: ?page=margin');
    exit;
}

$idmargin = (int)($_POST['idmargin_penjualan'] ?? 0);
$persen   = (float)($_POST['persen'] ?? 0);
$status   = (int)($_POST['status'] ?? 1) === 1 ? 1 : 0;
$iduser   = auth_id() ?? 1;

if ($persen < 0 || $persen > 100) {
    $_SESSION['flash_notification'] = [
        'type'    => 'gagal',
        'message' => 'Persentase margin harus di antara 0% hingga 100%.',
    ];
    header('Location: ?page=margin');
    exit;
}

if ($idmargin > 0) {
    $cek = $pdo->prepare('SELECT persen, total_transaksi FROM v_margin_penjualan WHERE idmargin_penjualan = ?');
    $cek->execute([$idmargin]);
    $lama = $cek->fetch();

    // Persen margin yang sudah dipakai transaksi tidak boleh diubah agar laporan lama tetap benar
    if ($lama && (int)$lama['total_transaksi'] > 0 && (float)$lama['persen'] !== $persen) {
        $_SESSION['flash_notification'] = [
            'type'    => 'gagal',
            'message' => 'Persen margin ini sudah dipakai di ' . (int)$lama['total_transaksi'] . ' transaksi dan tidak boleh diubah. Buat margin baru jika ingin persen yang berbeda.',
        ];
        header('Location: ?page=margin');
        exit;
    }
}

try {
    if ($idmargin > 0) {
        $stmt = $pdo->prepare('
            UPDATE margin_penjualan 
            SET persen = ?, status = ?, iduser = ?, updated_at = NOW() 
            WHERE idmargin_penjualan = ?
        ');
        $stmt->execute([$persen, $status, $iduser, $idmargin]);

        if ($status === 1) {
            $stmtSp = $pdo->prepare('CALL sp_aktifkan_margin(?)');
            $stmtSp->execute([$idmargin]);
            $stmtSp->closeCursor();
        }

        $_SESSION['flash_notification'] = [
            'type'    => 'ok',
            'message' => 'Margin penjualan ' . $persen . '% berhasil diperbarui.',
        ];
    } else {
        $stmt = $pdo->prepare('
            INSERT INTO margin_penjualan (created_at, persen, status, iduser, updated_at) 
            VALUES (NOW(), ?, 0, ?, NOW())
        ');
        $stmt->execute([$persen, $iduser]);
        $newId = (int)$pdo->lastInsertId();

        if ($status === 1 && $newId > 0) {
            $stmtSp = $pdo->prepare('CALL sp_aktifkan_margin(?)');
            $stmtSp->execute([$newId]);
            $stmtSp->closeCursor();
        }

        $_SESSION['flash_notification'] = [
            'type'    => 'ok',
            'message' => 'Margin penjualan baru ' . $persen . '% berhasil ditambahkan.',
        ];
    }
} catch (PDOException $ex) {
    error_log('[Margin Simpan Error] ' . $ex->getMessage());
    $_SESSION['flash_notification'] = [
        'type'    => 'gagal',
        'message' => 'Gagal menyimpan margin penjualan ke database.',
    ];
}

header('Location: ?page=margin');
exit;