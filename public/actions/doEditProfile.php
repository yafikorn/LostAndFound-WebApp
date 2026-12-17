<?php
require_once __DIR__ . '/../../includes/init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/edit_profile.php');
    exit();
}

$authUser = requireLogin();

$displayName = cleanText($_POST['display-name'] ?? '');
$userBio = cleanText($_POST['user-bio'] ?? '');

$errorMessage = null;

if (!isValidText($displayName, 2, 50)) {
    $errorMessage = 'Nama tampilan harus 2 sampai 50 karakter.';
} elseif (!isValidText($userBio, 0, 300, true)) {
    $errorMessage = 'Bio maksimal 300 karakter.';
}

if ($errorMessage !== null) {
    $_SESSION['error_message'] = $errorMessage;
    $_SESSION['old_input'] = [
        'display-name' => is_string($displayName) ? $displayName : '',
        'user-bio' => is_string($userBio) ? $userBio : '',
    ];
    header('Location: ' . BASE_URL . '/edit_profile.php');
    exit();
}

$statement = $pdo->prepare('UPDATE users SET display_name = :display_name, bio = :bio WHERE id = :id');
$statement->execute(['display_name' => $displayName, 'bio' => $userBio, 'id' => $authUser['id']]);

writeActivityLog('profile.update');

$_SESSION['success_message'] = 'Profil diperbarui.';
header('Location: ' . BASE_URL . '/profile.php?u=' . urlencode($authUser['username']));
exit();
