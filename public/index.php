<?php
require_once __DIR__ . '/../includes/init.php';

$authUser = requireLogin();

$searchKeyword = $_GET['q'] ?? '';
$searchKeyword = is_string($searchKeyword) && mb_check_encoding($searchKeyword, 'UTF-8') ? mb_substr(trim($searchKeyword), 0, 100) : '';

$filterType = $_GET['type'] ?? '';
$filterType = is_string($filterType) && array_key_exists($filterType, POST_TYPES) ? $filterType : '';

$filterCategory = $_GET['category'] ?? '';
$filterCategory = is_string($filterCategory) && array_key_exists($filterCategory, POST_CATEGORIES) ? $filterCategory : '';

$filterStatus = $_GET['status'] ?? 'open';
$filterStatus = in_array($filterStatus, ['open', 'resolved', 'all'], true) ? $filterStatus : 'open';

$currentPage = toPositiveInt($_GET['page'] ?? 1) ?: 1;
$postsPerPage = 12;

$whereParts = ['posts.deleted_at IS NULL', 'users.is_active = 1'];
$queryParams = [];

if ($searchKeyword !== '') {
    $whereParts[] = '(posts.title LIKE :keyword_title OR posts.description LIKE :keyword_description OR posts.location LIKE :keyword_location)';
    $likeKeyword = '%' . escapeLike($searchKeyword) . '%';
    $queryParams['keyword_title'] = $likeKeyword;
    $queryParams['keyword_description'] = $likeKeyword;
    $queryParams['keyword_location'] = $likeKeyword;
}

if ($filterType !== '') {
    $whereParts[] = 'posts.type = :type';
    $queryParams['type'] = $filterType;
}

if ($filterCategory !== '') {
    $whereParts[] = 'posts.category = :category';
    $queryParams['category'] = $filterCategory;
}

if ($filterStatus !== 'all') {
    $whereParts[] = 'posts.status = :status';
    $queryParams['status'] = $filterStatus;
}

$whereSql = implode(' AND ', $whereParts);

$statement = $pdo->prepare("SELECT COUNT(*) FROM posts JOIN users ON users.id = posts.user_id WHERE {$whereSql}");
$statement->execute($queryParams);
$totalPosts = (int) $statement->fetchColumn();

$totalPages = max(1, (int) ceil($totalPosts / $postsPerPage));
$currentPage = min($currentPage, $totalPages);

$statement = $pdo->prepare(
    "SELECT posts.id, posts.type, posts.title, posts.category, posts.location, posts.event_date, posts.status, posts.image_name,
            users.display_name,
            (SELECT COUNT(*) FROM comments WHERE comments.post_id = posts.id AND comments.deleted_at IS NULL) AS comment_count
       FROM posts
       JOIN users ON users.id = posts.user_id
      WHERE {$whereSql}
      ORDER BY posts.created_at DESC, posts.id DESC
      LIMIT :limit OFFSET :offset"
);
foreach ($queryParams as $paramName => $paramValue) {
    $statement->bindValue(':' . $paramName, $paramValue);
}
$statement->bindValue(':limit', $postsPerPage, PDO::PARAM_INT);
$statement->bindValue(':offset', ($currentPage - 1) * $postsPerPage, PDO::PARAM_INT);
$statement->execute();
$posts = $statement->fetchAll();

$activeFilters = array_filter([
    'q' => $searchKeyword,
    'type' => $filterType,
    'category' => $filterCategory,
    'status' => $filterStatus === 'open' ? '' : $filterStatus,
], function ($value) {
    return $value !== '';
});
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cari Barang - <?php echo e(APP_NAME); ?></title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/vendor/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/app.css">
</head>
<body>
    <?php require __DIR__ . '/../includes/navbar.php'; ?>

    <main class="container py-4">
        <?php require __DIR__ . '/../includes/alerts.php'; ?>

        <div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4">
            <div>
                <h1 class="h3 mb-1">Barang hilang &amp; ditemukan</h1>
                <p class="text-body-secondary mb-0">
                    <?php echo e($totalPosts); ?> postingan<?php echo $searchKeyword !== '' ? ' untuk "' . e($searchKeyword) . '"' : ''; ?>
                </p>
            </div>
            <a class="btn btn-primary" href="<?php echo BASE_URL; ?>/create_post.php">Buat postingan</a>
        </div>

        <form action="<?php echo BASE_URL; ?>/index.php" method="GET" class="card card-body shadow-sm mb-4" role="search">
            <div class="row g-2 align-items-end">
                <div class="col-lg-4">
                    <label for="q" class="form-label small">Kata kunci</label>
                    <input type="search" class="form-control" id="q" name="q" value="<?php echo e($searchKeyword); ?>" maxlength="100" placeholder="Contoh: dompet, kunci motor, Gedung A">
                </div>
                <div class="col-6 col-lg-2">
                    <label for="type" class="form-label small">Jenis</label>
                    <select class="form-select" id="type" name="type">
                        <option value="">Semua</option>
                        <?php foreach (POST_TYPES as $typeValue => $typeLabel): ?>
                            <option value="<?php echo e($typeValue); ?>" <?php echo $filterType === $typeValue ? 'selected' : ''; ?>><?php echo e($typeLabel); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-6 col-lg-3">
                    <label for="category" class="form-label small">Kategori</label>
                    <select class="form-select" id="category" name="category">
                        <option value="">Semua kategori</option>
                        <?php foreach (POST_CATEGORIES as $categoryValue => $categoryLabel): ?>
                            <option value="<?php echo e($categoryValue); ?>" <?php echo $filterCategory === $categoryValue ? 'selected' : ''; ?>><?php echo e($categoryLabel); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-6 col-lg-2">
                    <label for="status" class="form-label small">Status</label>
                    <select class="form-select" id="status" name="status">
                        <option value="open" <?php echo $filterStatus === 'open' ? 'selected' : ''; ?>>Aktif</option>
                        <option value="resolved" <?php echo $filterStatus === 'resolved' ? 'selected' : ''; ?>>Selesai</option>
                        <option value="all" <?php echo $filterStatus === 'all' ? 'selected' : ''; ?>>Semua</option>
                    </select>
                </div>
                <div class="col-6 col-lg-1 d-grid">
                    <button type="submit" class="btn btn-outline-primary">Cari</button>
                </div>
            </div>
        </form>

        <?php if (count($posts) === 0): ?>
            <div class="empty-state text-center py-5">
                <h2 class="h5">Belum ada postingan yang cocok</h2>
                <p class="text-body-secondary">Coba kata kunci lain, ubah filter, atau buat postingan baru.</p>
                <?php if (count($activeFilters) > 0): ?>
                    <a class="btn btn-outline-secondary" href="<?php echo BASE_URL; ?>/index.php">Hapus filter</a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 g-4">
                <?php foreach ($posts as $post): ?>
                    <div class="col">
                        <article class="card h-100 shadow-sm post-card">
                            <div class="ratio ratio-4x3 post-thumb">
                                <?php if ($post['image_name'] !== null): ?>
                                    <img src="<?php echo BASE_URL; ?>/image.php?id=<?php echo (int) $post['id']; ?>" alt="" class="object-fit-cover rounded-top" loading="lazy">
                                <?php else: ?>
                                    <span class="post-thumb-empty"><?php echo e(POST_CATEGORIES[$post['category']] ?? 'Barang'); ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="card-body d-flex flex-column">
                                <div class="d-flex gap-2 mb-2">
                                    <?php echo postTypeBadge($post['type']); ?>
                                    <?php if ($post['status'] !== 'open'): ?>
                                        <?php echo postStatusBadge($post['status']); ?>
                                    <?php endif; ?>
                                </div>
                                <h2 class="h6 card-title mb-1">
                                    <a class="stretched-link text-decoration-none text-body" href="<?php echo BASE_URL; ?>/post.php?id=<?php echo (int) $post['id']; ?>"><?php echo e($post['title']); ?></a>
                                </h2>
                                <p class="small text-body-secondary mb-2"><?php echo e($post['location']); ?> · <?php echo e(formatDate($post['event_date'])); ?></p>
                                <p class="small text-body-secondary mt-auto mb-0">
                                    oleh <?php echo e($post['display_name']); ?> · <?php echo e($post['comment_count']); ?> komentar
                                </p>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="mt-4">
                <?php echo paginationLinks($currentPage, $totalPages, 'index.php', $activeFilters); ?>
            </div>
        <?php endif; ?>
    </main>

    <?php require __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
