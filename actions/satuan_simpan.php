<?php
declare(strict_types=1);

if (!auth_can_manage('satuan')) {
    $_SESSION['flash_notification'] = [
        'type'    => 'gagal',
        'message' => 'Anda tidak memiliki hak akses untuk memodifikasi satuan.',
    ];
    header('Location: ?page=satuan');
    exit;
}

$idsatuan    = (int)($_POST['idsatuan'] ?? 0);
$nama_satuan = trim((string)($_POST['nama_satuan'] ?? ''));
$status      = (int)($_POST['status'] ?? 1) === 1 ? 1 : 0;

if ($nama_satuan === '') {
    $_SESSION['flash_notification'] = [
        'type'    => 'gagal',
        'message' => 'Nama satuan wajib diisi.',
    ];
    header('Location: ?page=satuan');
    exit;
}

try {
    if ($idsatuan > 0) {
        $stmt = $pdo->prepare('UPDATE satuan SET nama_satuan = ?, status = ? WHERE idsatuan = ?');
        $stmt->execute([$nama_satuan, $status, $idsatuan]);
        $_SESSION['flash_notification'] = [
            'type'    => 'ok',
            'message' => 'Satuan "' . $nama_satuan . '" berhasil diperbarui.',
        ];
    } else {
        $stmt = $pdo->prepare('INSERT INTO satuan (nama_satuan, status) VALUES (?, ?)');
        $stmt->execute([$nama_satuan, $status]);
        $_SESSION['flash_notification'] = [
            'type'    => 'ok',
            'message' => 'Satuan baru "' . $nama_satuan . '" berhasil ditambahkan.',
        ];
    }
} catch (PDOException $ex) {
    error_log('[Satuan Simpan Error] ' . $ex->getMessage());
    $_SESSION['flash_notification'] = [
        'type'    => 'gagal',
        'message' => 'Gagal menyimpan data satuan.',
    ];
}

header('Location: ?page=satuan');
exit;