<?php
declare(strict_types=1);

if (!auth_can_manage('penjualan')) {
    $_SESSION['flash_notification'] = [
        'type'    => 'gagal',
        'message' => 'Anda tidak memiliki hak akses untuk memproses transaksi kasir.',
    ];
    header('Location: ?page=penjualan');
    exit;
}

$iduser   = auth_id() ?? 1;
$itemsRaw = $_POST['items'] ?? [];

if (!is_array($itemsRaw) || empty($itemsRaw)) {
    $_SESSION['flash_notification'] = [
        'type'    => 'gagal',
        'message' => 'Keranjang kasir kosong. Pilih minimal satu buku.',
    ];
    header('Location: ?page=penjualan');
    exit;
}

$groupedItems = [];
foreach ($itemsRaw as $row) {
    $idbarang = (int)($row['idbarang'] ?? 0);
    $qty      = (int)($row['jumlah'] ?? 0);

    if ($idbarang <= 0 || $qty <= 0) {
        continue;
    }

    if (!isset($groupedItems[$idbarang])) {
        $groupedItems[$idbarang] = [
            'idbarang' => $idbarang,
            'jumlah'   => 0,
        ];
    }
    $groupedItems[$idbarang]['jumlah'] += $qty;
}

$items = array_values($groupedItems);

if (empty($items)) {
    $_SESSION['flash_notification'] = [
        'type'    => 'gagal',
        'message' => 'Data keranjang kasir tidak valid.',
    ];
    header('Location: ?page=penjualan');
    exit;
}

$stmtStok = $pdo->prepare('SELECT judul_buku, sisa_stok, tercatat FROM v_ringkasan_stok WHERE id_buku = ?');
foreach ($items as $it) {
    $stmtStok->execute([$it['idbarang']]);
    $rowStok = $stmtStok->fetch();
    $stmtStok->closeCursor();

    if (!$rowStok || !(bool)$rowStok['tercatat'] || (int)$rowStok['sisa_stok'] < $it['jumlah']) {
        $judul = $rowStok['judul_buku'] ?? ('ID #' . $it['idbarang']);
        $_SESSION['flash_notification'] = [
            'type'    => 'gagal',
            'message' => 'Transaksi ditolak: Stok buku "' . $judul . '" tidak mencukupi.',
        ];
        header('Location: ?page=penjualan');
        exit;
    }
}

$pdo->beginTransaction();
try {
    $pdo->exec('SET @id_penjualan = NULL');
    $stmtHeader = $pdo->prepare('CALL sp_buat_penjualan(?, @id_penjualan)');
    $stmtHeader->execute([$iduser]);
    $stmtHeader->closeCursor();

    $idpenjualan = (int)$pdo->query('SELECT @id_penjualan')->fetchColumn();
    if ($idpenjualan <= 0) {
        throw new Exception('Header penjualan gagal dibuat. Pastikan ada margin penjualan yang aktif.');
    }

    $stmtCek = $pdo->prepare('SELECT COUNT(*) FROM detail_penjualan WHERE penjualan_idpenjualan = ?');
    $stmtDetail = $pdo->prepare('CALL sp_tambah_detail_penjualan(?, ?, ?)');

    foreach ($items as $it) {
        $stmtCek->execute([$idpenjualan]);
        $jumlahSebelum = (int)$stmtCek->fetchColumn();
        $stmtCek->closeCursor();

        $stmtDetail->execute([
            $idpenjualan,
            $it['idbarang'],
            $it['jumlah'],
        ]);
        $stmtDetail->closeCursor();

        $stmtCek->execute([$idpenjualan]);
        $jumlahSesudah = (int)$stmtCek->fetchColumn();
        $stmtCek->closeCursor();

        if ($jumlahSesudah <= $jumlahSebelum) {
            throw new Exception('Stok buku ID #' . $it['idbarang'] . ' tidak cukup atau buku tidak aktif.');
        }
    }

    $pdo->commit();
    $_SESSION['flash_notification'] = [
        'type'    => 'ok',
        'message' => 'Penjualan #' . $idpenjualan . ' berhasil disimpan; stok dan total otomatis diperbarui.',
    ];
    header('Location: ?page=penjualan&struk=' . $idpenjualan);
    exit;
} catch (Throwable $ex) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('[Penjualan Simpan Error] ' . $ex->getMessage());
    $_SESSION['flash_notification'] = [
        'type'    => 'gagal',
        'message' => 'Gagal memproses penjualan: ' . $ex->getMessage(),
    ];
    header('Location: ?page=penjualan');
    exit;
}   