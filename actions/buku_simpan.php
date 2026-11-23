<?php
declare(strict_types=1);

if (!auth_can_manage('buku')) {
    $_SESSION['flash_notification'] = [
        'type'    => 'gagal',
        'message' => 'Anda tidak memiliki hak akses untuk memodifikasi data buku.',
    ];
    header('Location: ?page=buku');
    exit;
}

$idbarang = (int)($_POST['idbarang'] ?? 0);
$nama     = trim((string)($_POST['nama'] ?? ''));
$jenis    = trim((string)($_POST['jenis'] ?? 'F'));
$idsatuan = (int)($_POST['idsatuan'] ?? 0);
$harga    = (int)($_POST['harga'] ?? 0);
$status   = (int)($_POST['status'] ?? 1) === 1 ? 1 : 0;

if ($nama === '') {
    $_SESSION['flash_notification'] = [
        'type'    => 'gagal',
        'message' => 'Judul buku wajib diisi.',
    ];
    header('Location: ?page=buku');
    exit;
}

if (!in_array($jenis, ['F', 'P', 'N', 'R'], true)) {
    $_SESSION['flash_notification'] = [
        'type'    => 'gagal',
        'message' => 'Kategori buku tidak valid.',
    ];
    header('Location: ?page=buku');
    exit;
}

if ($idsatuan <= 0) {
    $_SESSION['flash_notification'] = [
        'type'    => 'gagal',
        'message' => 'Satuan buku wajib dipilih.',
    ];
    header('Location: ?page=buku');
    exit;
}

if ($harga < 0) {
    $_SESSION['flash_notification'] = [
        'type'    => 'gagal',
        'message' => 'Harga buku tidak boleh negatif.',
    ];
    header('Location: ?page=buku');
    exit;
}

$cekSatuan = $pdo->prepare('SELECT 1 FROM satuan WHERE idsatuan = ?');
$cekSatuan->execute([$idsatuan]);
if (!$cekSatuan->fetchColumn()) {
    $_SESSION['flash_notification'] = [
        'type'    => 'gagal',
        'message' => 'Satuan yang dipilih tidak valid dalam sistem.',
    ];
    header('Location: ?page=buku');
    exit;
}

try {
    if ($idbarang > 0) {
        $stmt = $pdo->prepare('
            UPDATE barang 
            SET nama = ?, jenis = ?, idsatuan = ?, harga = ?, status = ? 
            WHERE idbarang = ?
        ');
        $stmt->execute([$nama, $jenis, $idsatuan, $harga, $status, $idbarang]);
        $_SESSION['flash_notification'] = [
            'type'    => 'ok',
            'message' => 'Buku "' . $nama . '" berhasil diperbarui.',
        ];
    } else {
        $stmt = $pdo->prepare('
            INSERT INTO barang (nama, jenis, idsatuan, harga, status) 
            VALUES (?, ?, ?, ?, ?)
        ');
        $stmt->execute([$nama, $jenis, $idsatuan, $harga, $status]);
        $_SESSION['flash_notification'] = [
            'type'    => 'ok',
            'message' => 'Buku "' . $nama . '" berhasil ditambahkan ke katalog.',
        ];
    }
} catch (PDOException $ex) {
    error_log('[Buku Simpan Error] ' . $ex->getMessage());
    $_SESSION['flash_notification'] = [
        'type'    => 'gagal',
        'message' => 'Gagal menyimpan buku ke database.',
    ];
}

header('Location: ?page=buku');
exit;