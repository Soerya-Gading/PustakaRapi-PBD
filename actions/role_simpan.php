<?php
declare(strict_types=1);

if (auth_role_name() !== 'Administrator') {
    $_SESSION['flash_notification'] = [
        'type'    => 'gagal',
        'message' => 'Hanya Administrator yang memiliki akses mengubah role.',
    ];
    header('Location: ?page=role');
    exit;
}

$idrole    = (int)($_POST['idrole'] ?? 0);
$nama_role = trim((string)($_POST['nama_role'] ?? ''));

if ($nama_role === '') {
    $_SESSION['flash_notification'] = [
        'type'    => 'gagal',
        'message' => 'Nama role wajib diisi.',
    ];
    header('Location: ?page=role');
    exit;
}

try {
    if ($idrole > 0) {
        $stmt = $pdo->prepare('UPDATE role SET nama_role = ? WHERE idrole = ?');
        $stmt->execute([$nama_role, $idrole]);
        $_SESSION['flash_notification'] = [
            'type'    => 'ok',
            'message' => 'Role "' . $nama_role . '" berhasil diperbarui.',
        ];
    } else {
        $stmt = $pdo->prepare('INSERT INTO role (nama_role) VALUES (?)');
        $stmt->execute([$nama_role]);
        $_SESSION['flash_notification'] = [
            'type'    => 'ok',
            'message' => 'Role baru "' . $nama_role . '" berhasil ditambahkan.',
        ];
    }
} catch (PDOException $ex) {
    error_log('[Role Simpan Error] ' . $ex->getMessage());
    $_SESSION['flash_notification'] = [
        'type'    => 'gagal',
        'message' => 'Gagal menyimpan role ke database.',
    ];
}

header('Location: ?page=role');
exit;