<?php
declare(strict_types=1);

if (!auth_can_manage('penerimaan')) {
    $_SESSION['flash_notification'] = [
        'type'    => 'gagal',
        'message' => 'Anda tidak memiliki hak akses untuk memproses penerimaan barang.',
    ];
    header('Location: ?page=penerimaan');
    exit;
}

$idpengadaan = (int)($_POST['idpengadaan'] ?? 0);
$iduser      = auth_id() ?? 1;
$itemsRaw    = $_POST['items'] ?? [];

if ($idpengadaan <= 0) {
    $_SESSION['flash_notification'] = [
        'type'    => 'gagal',
        'message' => 'Nomor pengadaan wajib dipilih.',
    ];
    header('Location: ?page=penerimaan');
    exit;
}

if (!is_array($itemsRaw) || empty($itemsRaw)) {
    $_SESSION['flash_notification'] = [
        'type'    => 'gagal',
        'message' => 'Tidak ada data buku yang diterima.',
    ];
    header('Location: ?page=penerimaan');
    exit;
}

$groupedItems = [];
foreach ($itemsRaw as $row) {
    $idbarang = (int)($row['idbarang'] ?? 0);
    $qty      = (int)($row['jumlah_terima'] ?? 0);
    $hargaRaw = $row['harga_satuan_terima'] ?? null;
    $harga    = ($hargaRaw !== null && $hargaRaw !== '' && (int)$hargaRaw > 0) ? (int)$hargaRaw : null;

    if ($idbarang <= 0 || $qty <= 0) {
        continue;
    }

    if (!isset($groupedItems[$idbarang])) {
        $groupedItems[$idbarang] = [
            'idbarang'            => $idbarang,
            'jumlah_terima'       => 0,
            'harga_satuan_terima' => $harga,
        ];
    }
    $groupedItems[$idbarang]['jumlah_terima'] += $qty;
}

$itemsTerima = array_values($groupedItems);

if (empty($itemsTerima)) {
    $_SESSION['flash_notification'] = [
        'type'    => 'gagal',
        'message' => 'Jumlah barang yang diterima harus lebih dari 0.',
    ];
    header('Location: ?page=penerimaan');
    exit;
}

$pdo->beginTransaction();
try {
    $pdo->exec('SET @id_penerimaan = NULL');
    $stmtHeader = $pdo->prepare('CALL sp_buat_penerimaan(?, ?, @id_penerimaan)');
    $stmtHeader->execute([$idpengadaan, $iduser]);
    $stmtHeader->closeCursor();

    $idpenerimaan = (int)$pdo->query('SELECT @id_penerimaan')->fetchColumn();
    if ($idpenerimaan <= 0) {
        throw new Exception('Header penerimaan gagal dibuat oleh sp_buat_penerimaan.');
    }

    $stmtCek = $pdo->prepare('SELECT COUNT(*) FROM detail_penerimaan WHERE idpenerimaan = ?');
    $stmtDetail = $pdo->prepare('CALL sp_tambah_detail_penerimaan(?, ?, ?, ?)');

    foreach ($itemsTerima as $item) {
        $stmtCek->execute([$idpenerimaan]);
        $jumlahSebelum = (int)$stmtCek->fetchColumn();
        $stmtCek->closeCursor();

        $stmtDetail->execute([
            $idpenerimaan,
            $item['idbarang'],
            $item['jumlah_terima'],
            $item['harga_satuan_terima'],
        ]);
        $stmtDetail->closeCursor();

        $stmtCek->execute([$idpenerimaan]);
        $jumlahSesudah = (int)$stmtCek->fetchColumn();
        $stmtCek->closeCursor();

        if ($jumlahSesudah <= $jumlahSebelum) {
            throw new Exception('Buku ID #' . $item['idbarang'] . ' gagal diterima. Pastikan jumlah tidak melebihi sisa pesanan.');
        }
    }

    $pdo->commit();
    $_SESSION['flash_notification'] = [
        'type'    => 'ok',
        'message' => 'Penerimaan #RC-' . $idpenerimaan . ' berhasil disimpan dan stok otomatis bertambah.',
    ];
} catch (Throwable $ex) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('[Penerimaan Simpan Error] ' . $ex->getMessage());
    $_SESSION['flash_notification'] = [
        'type'    => 'gagal',
        'message' => 'Gagal memproses penerimaan: ' . $ex->getMessage(),
    ];
}

header('Location: ?page=penerimaan');
exit;