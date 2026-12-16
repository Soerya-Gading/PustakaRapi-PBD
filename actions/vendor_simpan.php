<?php
declare(strict_types=1);

if (!auth_can_manage('vendor')) {
    $_SESSION['flash_notification'] = [
        'type'    => 'gagal',
        'message' => 'Anda tidak memiliki hak akses untuk memodifikasi vendor.',
    ];
    header('Location: ?page=vendor');
    exit;
}

$idvendor    = (int)($_POST['idvendor'] ?? 0);
$nama_vendor = trim((string)($_POST['nama_vendor'] ?? ''));
$badan_hukum = trim((string)($_POST['badan_hukum'] ?? 'P'));
$status      = trim((string)($_POST['status'] ?? 'A'));

if ($nama_vendor === '') {
    $_SESSION['flash_notification'] = [
        'type'    => 'gagal',
        'message' => 'Nama vendor / penerbit wajib diisi.',
    ];
    header('Location: ?page=vendor');
    exit;
}

if (!in_array($badan_hukum, ['P', 'C', 'U'], true)) {
    $_SESSION['flash_notification'] = [
        'type'    => 'gagal',
        'message' => 'Bentuk badan hukum tidak valid.',
    ];
    header('Location: ?page=vendor');
    exit;
}

if (!in_array($status, ['A', 'N'], true)) {
    $status = 'A';
}

try {
    if ($idvendor > 0) {
        $stmt = $pdo->prepare('UPDATE vendor SET nama_vendor = ?, badan_hukum = ?, status = ? WHERE idvendor = ?');
        $stmt->execute([$nama_vendor, $badan_hukum, $status, $idvendor]);
        $_SESSION['flash_notification'] = [
            'type'    => 'ok',
            'message' => 'Data vendor "' . $nama_vendor . '" berhasil diperbarui.',
        ];
    } else {
        $stmt = $pdo->prepare('INSERT INTO vendor (nama_vendor, badan_hukum, status) VALUES (?, ?, ?)');
        $stmt->execute([$nama_vendor, $badan_hukum, $status]);
        $_SESSION['flash_notification'] = [
            'type'    => 'ok',
            'message' => 'Vendor baru "' . $nama_vendor . '" berhasil ditambahkan.',
        ];
    }
} catch (PDOException $ex) {
    error_log('[Vendor Simpan Error] ' . $ex->getMessage());
    $_SESSION['flash_notification'] = [
        'type'    => 'gagal',
        'message' => 'Gagal menyimpan vendor ke database.',
    ];
}

header('Location: ?page=vendor');
exit;
