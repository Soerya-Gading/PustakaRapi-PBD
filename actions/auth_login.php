<?php
declare(strict_types=1);

$username = trim((string)($_POST['username'] ?? ''));
$password = (string)($_POST['password'] ?? '');

$hasil = auth_login($pdo, $username, $password);

if ($hasil['ok']) {
    $_SESSION['flash_notification'] = [
        'type'    => 'ok',
        'message' => 'Selamat datang kembali, ' . $hasil['user']['username'] . ' (' . $hasil['user']['nama_role'] . ')!',
    ];
    header('Location: ?page=dashboard');
    exit;
}

$_SESSION['flash_notification'] = [
    'type'    => 'gagal',
    'message' => $hasil['pesan'],
];
header('Location: ?page=login');
exit;