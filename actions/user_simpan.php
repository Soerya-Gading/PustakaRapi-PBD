<?php
declare(strict_types=1);

if (auth_role_name() !== 'Administrator') {
    $_SESSION['flash_notification'] = [
        'type'    => 'gagal',
        'message' => 'Hanya Administrator yang memiliki wewenang mengelola pengguna.',
    ];
    header('Location: ?page=user');
    exit;
}

$iduser   = (int)($_POST['iduser'] ?? 0);
$username = strtolower(trim((string)($_POST['username'] ?? '')));
$password = (string)($_POST['password'] ?? '');
$idrole   = (int)($_POST['idrole'] ?? 0);

if ($username === '') {
    $_SESSION['flash_notification'] = [
        'type'    => 'gagal',
        'message' => 'Username wajib diisi.',
    ];
    header('Location: ?page=user');
    exit;
}

if ($idrole <= 0) {
    $_SESSION['flash_notification'] = [
        'type'    => 'gagal',
        'message' => 'Role otorisasi wajib dipilih.',
    ];
    header('Location: ?page=user');
    exit;
}

$cekRole = $pdo->prepare('SELECT 1 FROM role WHERE idrole = ?');
$cekRole->execute([$idrole]);
if (!$cekRole->fetchColumn()) {
    $_SESSION['flash_notification'] = [
        'type'    => 'gagal',
        'message' => 'Role yang dipilih tidak valid.',
    ];
    header('Location: ?page=user');
    exit;
}

if ($iduser > 0) {
    $cekUser = $pdo->prepare('SELECT iduser FROM `user` WHERE username = ? AND iduser != ?');
    $cekUser->execute([$username, $iduser]);
} else {
    $cekUser = $pdo->prepare('SELECT iduser FROM `user` WHERE username = ?');
    $cekUser->execute([$username]);
}
if ($cekUser->fetchColumn()) {
    $_SESSION['flash_notification'] = [
        'type'    => 'gagal',
        'message' => 'Username "' . $username . '" sudah digunakan. Gunakan username lain.',
    ];
    header('Location: ?page=user');
    exit;
}

try {
    if ($iduser > 0) {
        if ($password !== '') {
            if (strlen($password) < 6) {
                $_SESSION['flash_notification'] = [
                    'type'    => 'gagal',
                    'message' => 'Password minimal 6 karakter.',
                ];
                header('Location: ?page=user');
                exit;
            }
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare('UPDATE `user` SET username = ?, password = ?, idrole = ? WHERE iduser = ?');
            $stmt->execute([$username, $hash, $idrole, $iduser]);
        } else {
            $stmt = $pdo->prepare('UPDATE `user` SET username = ?, idrole = ? WHERE iduser = ?');
            $stmt->execute([$username, $idrole, $iduser]);
        }
        $_SESSION['flash_notification'] = [
            'type'    => 'ok',
            'message' => 'Akun pengguna "' . $username . '" berhasil diperbarui.',
        ];
    } else {
        if ($password === '') {
            $_SESSION['flash_notification'] = [
                'type'    => 'gagal',
                'message' => 'Password wajib diisi untuk pengguna baru.',
            ];
            header('Location: ?page=user');
            exit;
        }
        if (strlen($password) < 6) {
            $_SESSION['flash_notification'] = [
                'type'    => 'gagal',
                'message' => 'Password minimal 6 karakter.',
            ];
            header('Location: ?page=user');
            exit;
        }
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare('INSERT INTO `user` (username, password, idrole) VALUES (?, ?, ?)');
        $stmt->execute([$username, $hash, $idrole]);
        $_SESSION['flash_notification'] = [
            'type'    => 'ok',
            'message' => 'Pengguna baru "' . $username . '" berhasil ditambahkan.',
        ];
    }
} catch (PDOException $ex) {
    error_log('[User Simpan Error] ' . $ex->getMessage());
    $_SESSION['flash_notification'] = [
        'type'    => 'gagal',
        'message' => 'Gagal menyimpan data pengguna ke database.',
    ];
}

header('Location: ?page=user');
exit;