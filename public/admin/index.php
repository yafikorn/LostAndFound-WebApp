<?php
require_once __DIR__ . '/../../includes/init.php';

$authUser = requireAdmin();

$statement = $pdo->query(
    "SELECT
        (SELECT COUNT(*) FROM users) AS users_total,
        (SELECT COUNT(*) FROM users WHERE is_active = 0) AS users_inactive,
        (SELECT COUNT(*) FROM posts WHERE deleted_at IS NULL AND status = 'open') AS posts_open,
        (SELECT COUNT(*) FROM posts WHERE deleted_at IS NULL AND status = 'resolved') AS posts_resolved,
        (SELECT COUNT(*) FROM posts WHERE deleted_at IS NOT NULL) AS posts_deleted,
        (SELECT COUNT(*) FROM conversations WHERE claim_status = 'pending') AS claims_pending,
        (SELECT COUNT(*) FROM activity_logs WHERE action = 'auth.login_failed' AND created_at > NOW() - INTERVAL 1 DAY) AS failed_logins,
        (SELECT COUNT(*) FROM activity_logs WHERE action LIKE 'security.%' AND created_at > NOW() - INTERVAL 1 DAY) AS security_events"
);
$stats = $statement->fetch();

$statement = $pdo->query(
    "SELECT activity_logs.created_at, activity_logs.action, activity_logs.detail, activity_logs.ip_address, users.username
       FROM activity_logs
       LEFT JOIN users ON users.id = activity_logs.user_id
      WHERE activity_logs.action LIKE 'security.%' OR activity_logs.action IN ('auth.login_failed', 'auth.login_throttled')
      ORDER BY activity_logs.id DESC
      LIMIT 10"
);
$securityLogs = $statement->fetchAll();

$statCards = [
    ['Pengguna', $stats['users_total'], $stats['users_inactive'] . ' nonaktif'],
    ['Postingan aktif', $stats['posts_open'], $stats['posts_resolved'] . ' selesai · ' . $stats['posts_deleted'] . ' dihapus'],
    ['Klaim menunggu', $stats['claims_pending'], 'belum diputuskan penemu'],
    ['Login gagal (24 jam)', $stats['failed_logins'], $stats['security_events'] . ' kejadian keamanan lain'],
];
$activeAdminTab = 'dashboard';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Admin - <?php echo e(APP_NAME); ?></title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/vendor/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/app.css">
</head>
<body>
    <?php require __DIR__ . '/../../includes/navbar.php'; ?>

    <main class="container py-4">
        <?php require __DIR__ . '/../../includes/alerts.php'; ?>
        <?php require __DIR__ . '/../../includes/admin_tabs.php'; ?>

        <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-4 g-3 mb-4">
            <?php foreach ($statCards as $statCard): ?>
                <div class="col">
                    <div class="card shadow-sm h-100">
                        <div class="card-body">
                            <div class="small text-body-secondary"><?php echo e($statCard[0]); ?></div>
                            <div class="fs-2 fw-semibold"><?php echo e($statCard[1]); ?></div>
                            <div class="small text-body-secondary"><?php echo e($statCard[2]); ?></div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="d-flex justify-content-between align-items-center mb-2">
            <h2 class="h5 mb-0">Kejadian keamanan terbaru</h2>
            <a class="small" href="<?php echo BASE_URL; ?>/admin/logs.php?group=security">Lihat semua</a>
        </div>

        <?php if (count($securityLogs) === 0): ?>
            <p class="text-body-secondary">Belum ada kejadian.</p>
        <?php else: ?>
            <div class="table-responsive card shadow-sm">
                <table class="table table-sm align-middle mb-0">
                    <thead><tr><th>Waktu</th><th>Aksi</th><th>User</th><th>IP</th><th>Detail</th></tr></thead>
                    <tbody>
                        <?php foreach ($securityLogs as $log): ?>
                            <tr>
                                <td class="text-nowrap small"><?php echo e(formatDateTime($log['created_at'])); ?></td>
                                <td><code><?php echo e($log['action']); ?></code></td>
                                <td><?php echo e($log['username'] ?? '-'); ?></td>
                                <td class="small"><?php echo e($log['ip_address']); ?></td>
                                <td class="small text-break"><?php echo e($log['detail']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </main>

    <?php require __DIR__ . '/../../includes/footer.php'; ?>
</body>
</html>
