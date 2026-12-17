<?php
require_once __DIR__ . '/../../includes/init.php';

$authUser = requireAdmin();

$searchKeyword = $_GET['q'] ?? '';
$searchKeyword = is_string($searchKeyword) && mb_check_encoding($searchKeyword, 'UTF-8') ? mb_substr(trim($searchKeyword), 0, 100) : '';
$postState = $_GET['state'] ?? 'active';
$postState = in_array($postState, ['active', 'deleted', 'all'], true) ? $postState : 'active';
$currentPage = toPositiveInt($_GET['page'] ?? 1) ?: 1;
$postsPerPage = 25;

$whereParts = [];
$queryParams = [];

if ($postState === 'active') {
    $whereParts[] = 'posts.deleted_at IS NULL';
} elseif ($postState === 'deleted') {
    $whereParts[] = 'posts.deleted_at IS NOT NULL';
}

if ($searchKeyword !== '') {
    $whereParts[] = '(posts.title LIKE :keyword_title OR owners.username LIKE :keyword_username)';
    $likeKeyword = '%' . escapeLike($searchKeyword) . '%';
    $queryParams['keyword_title'] = $likeKeyword;
    $queryParams['keyword_username'] = $likeKeyword;
}

$whereSql = count($whereParts) > 0 ? implode(' AND ', $whereParts) : '1 = 1';

$statement = $pdo->prepare("SELECT COUNT(*) FROM posts JOIN users AS owners ON owners.id = posts.user_id WHERE {$whereSql}");
$statement->execute($queryParams);
$totalPosts = (int) $statement->fetchColumn();
$totalPages = max(1, (int) ceil($totalPosts / $postsPerPage));
$currentPage = min($currentPage, $totalPages);

$statement = $pdo->prepare(
    "SELECT posts.id, posts.type, posts.title, posts.status, posts.created_at, posts.deleted_at,
            owners.username, deleters.username AS deleted_by_username
       FROM posts
       JOIN users AS owners ON owners.id = posts.user_id
       LEFT JOIN users AS deleters ON deleters.id = posts.deleted_by
      WHERE {$whereSql}
      ORDER BY posts.id DESC
      LIMIT :limit OFFSET :offset"
);
foreach ($queryParams as $paramName => $paramValue) {
    $statement->bindValue(':' . $paramName, $paramValue);
}
$statement->bindValue(':limit', $postsPerPage, PDO::PARAM_INT);
$statement->bindValue(':offset', ($currentPage - 1) * $postsPerPage, PDO::PARAM_INT);
$statement->execute();
$posts = $statement->fetchAll();

$paginationParams = array_filter(['q' => $searchKeyword, 'state' => $postState === 'active' ? '' : $postState], function ($value) {
    return $value !== '';
});
$activeAdminTab = 'posts';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Postingan - <?php echo e(APP_NAME); ?></title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/vendor/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/app.css">
</head>
<body>
    <?php require __DIR__ . '/../../includes/navbar.php'; ?>

    <main class="container py-4">
        <?php require __DIR__ . '/../../includes/alerts.php'; ?>
        <?php require __DIR__ . '/../../includes/admin_tabs.php'; ?>

        <form action="<?php echo BASE_URL; ?>/admin/posts.php" method="GET" class="row g-2 mb-3" role="search">
            <div class="col-sm-6 col-lg-4">
                <label for="q" class="visually-hidden">Cari postingan</label>
                <input type="search" class="form-control" id="q" name="q" value="<?php echo e($searchKeyword); ?>" maxlength="100" placeholder="Cari judul atau username">
            </div>
            <div class="col-sm-4 col-lg-2">
                <label for="state" class="visually-hidden">Status</label>
                <select class="form-select" id="state" name="state">
                    <option value="active" <?php echo $postState === 'active' ? 'selected' : ''; ?>>Belum dihapus</option>
                    <option value="deleted" <?php echo $postState === 'deleted' ? 'selected' : ''; ?>>Sudah dihapus</option>
                    <option value="all" <?php echo $postState === 'all' ? 'selected' : ''; ?>>Semua</option>
                </select>
            </div>
            <div class="col-auto"><button class="btn btn-outline-primary" type="submit">Filter</button></div>
        </form>

        <div class="table-responsive card shadow-sm">
            <table class="table align-middle mb-0">
                <thead><tr><th>Postingan</th><th>Pemilik</th><th>Status</th><th>Dibuat</th><th>Aksi</th></tr></thead>
                <tbody>
                    <?php foreach ($posts as $post): ?>
                        <?php $isDeleted = $post['deleted_at'] !== null; ?>
                        <tr>
                            <td>
                                <?php echo postTypeBadge($post['type']); ?>
                                <a class="ms-1" href="<?php echo BASE_URL; ?>/post.php?id=<?php echo (int) $post['id']; ?>"><?php echo e($post['title']); ?></a>
                            </td>
                            <td>@<?php echo e($post['username']); ?></td>
                            <td>
                                <?php if ($isDeleted): ?>
                                    <span class="badge text-bg-danger">Dihapus</span>
                                    <div class="small text-body-secondary"><?php echo e(formatDateTime($post['deleted_at'])); ?> oleh @<?php echo e($post['deleted_by_username'] ?? '-'); ?></div>
                                <?php else: ?>
                                    <?php echo postStatusBadge($post['status']); ?>
                                <?php endif; ?>
                            </td>
                            <td class="small text-nowrap"><?php echo e(formatDateTime($post['created_at'])); ?></td>
                            <td>
                                <form action="<?php echo BASE_URL; ?>/admin/actions/doPostAction.php" method="POST" data-confirm="<?php echo $isDeleted ? 'Pulihkan postingan ini?' : 'Hapus postingan ini?'; ?>">
                                    <?php echo csrfInput(); ?>
                                    <input type="hidden" name="post-id" value="<?php echo (int) $post['id']; ?>">
                                    <input type="hidden" name="admin-action" value="<?php echo $isDeleted ? 'restore' : 'delete'; ?>">
                                    <input type="hidden" name="return-to" value="list">
                                    <button type="submit" class="btn btn-sm <?php echo $isDeleted ? 'btn-outline-success' : 'btn-outline-danger'; ?>"><?php echo $isDeleted ? 'Pulihkan' : 'Hapus'; ?></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (count($posts) === 0): ?>
                        <tr><td colspan="5" class="text-center text-body-secondary py-4">Tidak ada postingan.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="mt-3">
            <?php echo paginationLinks($currentPage, $totalPages, 'admin/posts.php', $paginationParams); ?>
        </div>
    </main>

    <?php require __DIR__ . '/../../includes/footer.php'; ?>
</body>
</html>
