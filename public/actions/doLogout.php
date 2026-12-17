<?php
require_once __DIR__ . '/../../includes/init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/index.php');
    exit();
}

$authUser = getAuthUser();

if ($authUser !== null) {
    writeActivityLog('auth.logout', '', (int) $authUser['id']);
}

logoutUser();

session_start();
session_regenerate_id(true);
$_SESSION['success_message'] = 'Kamu sudah keluar.';

header('Location: ' . BASE_URL . '/login.php');
exit();
