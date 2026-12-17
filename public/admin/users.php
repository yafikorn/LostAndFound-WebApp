<?php
require_once __DIR__ . '/../../includes/init.php';

$authUser = requireAdmin();
$adminId = (int) $authUser['id'];

$searchKeyword = $_GET['q'] ?? '';
$searchKeyword = is_string($searchKeyword) && mb_check_encoding($searchKeyword, 'UTF-8') ? mb_substr(trim($searchKeyword), 0, 100) : '';
$currentPage = toPositiveInt($_GET['page'] ?? 1) ?: 1;
$usersPerPage = 20;

$whereSql = '1 = 1';
$queryParams = [];

if ($searchKeyword !== '') {
    $whereSql = '(username LIKE :keyword_username OR display_name LIKE :keyword_name OR email LIKE :keyword_email)';
    $likeKeyword = '%' . escapeLike($searchKeyword) . '%';
    $queryParams = ['keyword_username' => $likeKeyword, 'keyword_name' => $likeKeyword, 'keyword_email' => $likeKeyword];
}

$statement = $pdo->prepare("SELECT COUNT(*) FROM users WHERE {$whereSql}");
$statement->execute($queryParams);
$totalUsers = (int) $statement->fetchColumn();
$totalPages = max(1, (int) ceil($totalUsers / $usersPerPage));
$currentPage = min($currentPage, $totalPages);

$statement = $pdo->prepare(
    "SELECT users.id, users.username, users.display_name, users.email, users.role, users.is_active, users.created_at,
            (SELECT COUNT(*) FROM posts WHERE posts.user_id = users.id AND posts.deleted_at IS NULL) AS post_count
       FROM users
      WHERE {$whereSql}
      ORDER BY users.created_at DESC, users.id DESC
      LIMIT :limit OFFSET :offset"
);
foreach ($queryParams as $paramName => $paramValue) {
    $statement->bindValue(':' . $paramName, $paramValue);
}
$statement->bindValue(':limit', $usersPerPage, PDO::PARAM_INT);
$statement->bindValue(':offset', ($currentPage - 1) * $usersPerPage, PDO::PARAM_INT);
$statement->execute();
$users = $statement->fetchAll();

$activeAdminTab = 'users';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Pengguna - <?php echo e(APP_NAME); ?></title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/vendor/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/app.css">
</head>
<body>
    <?php require __DIR__ . '/../../includes/navbar.php'; ?>

    <main class="container py-4">
        <?php require __DIR__ . '/../../includes/alerts.php'; ?>
        <?php require __DIR__ . '/../../includes/admin_tabs.php'; ?>

        <form action="<?php echo BASE_URL; ?>/admin/users.php" method="GET" class="row g-2 mb-3" role="search">
            <div class="col-sm-8 col-lg-5">
                <label for="q" class="visually-hidden">Cari pengguna</label>
                <input type="search" class="form-control" id="q" name="q" value="<?php echo e($searchKeyword); ?>" maxlength="100" placeholder="Cari username, nama, atau email">
            </div>
            <div class="col-auto"><button class="btn btn-outline-primary" type="submit">Cari</button></div>
        </form>

        <div class="table-responsive card shadow-sm">
            <table class="table align-middle mb-0">
                <thead>
                    <tr><th>Pengguna</th><th>Email</th><th>Role</th><th>Status</th><th class="text-end">Postingan</th><th>Bergabung</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td>
                                <a href="<?php echo BASE_URL; ?>/profile.php?u=<?php echo e(urlencode($user['username'])); ?>"><?php echo e($user['display_name']); ?></a>
                                <div class="small text-body-secondary">@<?php echo e($user['username']); ?></div>
                            </td>
                            <td class="small"><?php echo e($user['email']); ?></td>
                            <td><?php echo $user['role'] === 'admin' ? '<span class="badge text-bg-primary">Admin</span>' : '<span class="badge text-bg-light border">User</span>'; ?></td>
                            <td><?php echo (int) $user['is_active'] === 1 ? '<span class="badge text-bg-success">Aktif</span>' : '<span class="badge text-bg-danger">Nonaktif</span>'; ?></td>
                            <td class="text-end"><?php echo (int) $user['post_count']; ?></td>
                            <td class="small text-nowrap"><?php echo e(formatDate($user['created_at'])); ?></td>
                            <td>
                                <?php if ((int) $user['id'] === $adminId): ?>
                                    <span class="small text-body-secondary">Akun kamu</span>
                                <?php else: ?>
                                    <div class="d-flex flex-wrap gap-1">
                                        <form action="<?php echo BASE_URL; ?>/admin/actions/doUserAction.php" method="POST" data-confirm="<?php echo (int) $user['is_active'] === 1 ? 'Nonaktifkan akun ini? User akan langsung logout.' : 'Aktifkan kembali akun ini?'; ?>">
                                            <?php echo csrfInput(); ?>
                                            <input type="hidden" name="target-user-id" value="<?php echo (int) $user['id']; ?>">
                                            <input type="hidden" name="admin-action" value="<?php echo (int) $user['is_active'] === 1 ? 'deactivate' : 'activate'; ?>">
                                            <button type="submit" class="btn btn-sm <?php echo (int) $user['is_active'] === 1 ? 'btn-outline-danger' : 'btn-outline-success'; ?>"><?php echo (int) $user['is_active'] === 1 ? 'Nonaktifkan' : 'Aktifkan'; ?></button>
                                        </form>
                                        <form action="<?php echo BASE_URL; ?>/admin/actions/doUserAction.php" method="POST" data-confirm="<?php echo $user['role'] === 'admin' ? 'Cabut hak admin dari akun ini?' : 'Beri hak admin ke akun ini?'; ?>">
                                            <?php echo csrfInput(); ?>
                                            <input type="hidden" name="target-user-id" value="<?php echo (int) $user['id']; ?>">
                                            <input type="hidden" name="admin-action" value="<?php echo $user['role'] === 'admin' ? 'make_user' : 'make_admin'; ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-secondary"><?php echo $user['role'] === 'admin' ? 'Jadikan user' : 'Jadikan admin'; ?></button>
                                        </form>
                                    </div>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="mt-3">
            <?php echo paginationLinks($currentPage, $totalPages, 'admin/users.php', $searchKeyword !== '' ? ['q' => $searchKeyword] : []); ?>
        </div>
    </main>

    <?php require __DIR__ . '/../../includes/footer.php'; ?>
</body>
</html>
