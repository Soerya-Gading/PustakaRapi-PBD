<?php
declare(strict_types=1);

if (auth_role_name() !== 'Administrator') {
    $_SESSION['flash_notification'] = [
        'type'    => 'gagal',
        'message' => 'Hanya Administrator yang memiliki akses menghapus role.',
    ];
    header('Location: ?page=role');
    exit;
}

$idrole = (int)($_POST['idrole'] ?? 0);
if ($idrole <= 0) {
    $_SESSION['flash_notification'] = [
        'type'    => 'gagal',
        'message' => 'ID role tidak valid.',
    ];
    header('Location: ?page=role');
    exit;
}

$cek = $pdo->prepare('SELECT COUNT(*) FROM `user` WHERE idrole = ?');
$cek->execute([$idrole]);
$terpakai = (int)$cek->fetchColumn();

if ($terpakai > 0) {
    $_SESSION['flash_notification'] = [
        'type'    => 'gagal',
        'message' => 'Role tidak dapat dihapus karena masih digunakan oleh ' . $terpakai . ' akun pengguna.',
    ];
    header('Location: ?page=role');
    exit;
}

try {
    $stmt = $pdo->prepare('DELETE FROM role WHERE idrole = ?');
    $stmt->execute([$idrole]);
    $_SESSION['flash_notification'] = [
        'type'    => 'ok',
        'message' => 'Role berhasil dihapus.',
    ];
} catch (PDOException $ex) {
    error_log('[Role Hapus Error] ' . $ex->getMessage());
    $_SESSION['flash_notification'] = [
        'type'    => 'gagal',
        'message' => 'Gagal menghapus role dari database.',
    ];
}

header('Location: ?page=role');
exit;