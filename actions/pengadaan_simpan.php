<?php
declare(strict_types=1);

if (!auth_can_manage('pengadaan')) {
    $_SESSION['flash_notification'] = [
        'type'    => 'gagal',
        'message' => 'Anda tidak memiliki hak akses untuk membuat transaksi pengadaan.',
    ];
    header('Location: ?page=pengadaan');
    exit;
}

$idvendor = (int)($_POST['idvendor'] ?? 0);
$iduser   = auth_id() ?? 1;
$itemsRaw = $_POST['items'] ?? [];

if ($idvendor <= 0) {
    $_SESSION['flash_notification'] = [
        'type'    => 'gagal',
        'message' => 'Vendor pengadaan wajib dipilih.',
    ];
    header('Location: ?page=pengadaan');
    exit;
}

if (!is_array($itemsRaw) || empty($itemsRaw)) {
    $_SESSION['flash_notification'] = [
        'type'    => 'gagal',
        'message' => 'Pilih minimal satu buku dalam daftar pengadaan.',
    ];
    header('Location: ?page=pengadaan');
    exit;
}

$groupedItems = [];
foreach ($itemsRaw as $row) {
    $idbarang = (int)($row['idbarang'] ?? 0);
    $jumlah   = (int)($row['jumlah'] ?? 0);
    $hargaRaw = $row['harga_satuan'] ?? null;
    $harga    = ($hargaRaw !== null && $hargaRaw !== '' && (int)$hargaRaw > 0) ? (int)$hargaRaw : null;

    if ($idbarang <= 0 || $jumlah <= 0) {
        continue;
    }

    if (!isset($groupedItems[$idbarang])) {
        $groupedItems[$idbarang] = [
            'idbarang'     => $idbarang,
            'jumlah'       => 0,
            'harga_satuan' => $harga,
        ];
    }
    $groupedItems[$idbarang]['jumlah'] += $jumlah;
}

$validItems = array_values($groupedItems);

if (empty($validItems)) {
    $_SESSION['flash_notification'] = [
        'type'    => 'gagal',
        'message' => 'Baris rincian buku tidak valid atau jumlah bernilai 0.',
    ];
    header('Location: ?page=pengadaan');
    exit;
}

$pdo->beginTransaction();
try {
    $pdo->exec('SET @id_pengadaan = NULL');
    $stmtHeader = $pdo->prepare('CALL sp_buat_pengadaan(?, ?, @id_pengadaan)');
    $stmtHeader->execute([$idvendor, $iduser]);
    $stmtHeader->closeCursor();

    $idpengadaan = (int)$pdo->query('SELECT @id_pengadaan')->fetchColumn();
    if ($idpengadaan <= 0) {
        throw new Exception('Header pengadaan gagal dibuat. Pastikan vendor berstatus aktif.');
    }

    $stmtCek = $pdo->prepare('SELECT COUNT(*) FROM detail_pengadaan WHERE idpengadaan = ?');
    $stmtDetail = $pdo->prepare('CALL sp_tambah_detail_pengadaan(?, ?, ?, ?)');

    foreach ($validItems as $item) {
        $stmtCek->execute([$idpengadaan]);
        $jumlahSebelum = (int)$stmtCek->fetchColumn();
        $stmtCek->closeCursor();

        $stmtDetail->execute([
            $idpengadaan,
            $item['idbarang'],
            $item['jumlah'],
            $item['harga_satuan'],
        ]);
        $stmtDetail->closeCursor();

        $stmtCek->execute([$idpengadaan]);
        $jumlahSesudah = (int)$stmtCek->fetchColumn();
        $stmtCek->closeCursor();

        if ($jumlahSesudah <= $jumlahSebelum) {
            throw new Exception('Buku ID #' . $item['idbarang'] . ' gagal ditambahkan. Pastikan buku berstatus aktif.');
        }
    }

    $pdo->commit();
    $_SESSION['flash_notification'] = [
        'type'    => 'ok',
        'message' => 'Transaksi Pengadaan PO #' . $idpengadaan . ' berhasil dibuat dengan status Pending.',
    ];
} catch (Throwable $ex) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('[Pengadaan Simpan Error] ' . $ex->getMessage());
    $_SESSION['flash_notification'] = [
        'type'    => 'gagal',
        'message' => 'Gagal memproses pengadaan: ' . $ex->getMessage(),
    ];
}

header('Location: ?page=pengadaan');
exit;