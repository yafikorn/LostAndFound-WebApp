<?php
require_once __DIR__ . '/../../includes/init.php';

$authUser = requireAdmin();

$logGroups = [
    'auth' => 'Login & akun',
    'security' => 'Keamanan',
    'post' => 'Postingan',
    'claim' => 'Klaim',
    'conversation' => 'Percakapan',
    'admin' => 'Aksi admin',
    'profile' => 'Profil',
];

$selectedGroup = $_GET['group'] ?? '';
$selectedGroup = is_string($selectedGroup) && array_key_exists($selectedGroup, $logGroups) ? $selectedGroup : '';
$currentPage = toPositiveInt($_GET['page'] ?? 1) ?: 1;
$logsPerPage = 50;

$whereSql = '1 = 1';
$queryParams = [];

if ($selectedGroup !== '') {
    $whereSql = 'activity_logs.action LIKE :action_prefix';
    $queryParams['action_prefix'] = escapeLike($selectedGroup) . '.%';
}

$statement = $pdo->prepare("SELECT COUNT(*) FROM activity_logs WHERE {$whereSql}");
$statement->execute($queryParams);
$totalLogs = (int) $statement->fetchColumn();
$totalPages = max(1, (int) ceil($totalLogs / $logsPerPage));
$currentPage = min($currentPage, $totalPages);

$statement = $pdo->prepare(
    "SELECT activity_logs.created_at, activity_logs.action, activity_logs.detail, activity_logs.ip_address, users.username
       FROM activity_logs
       LEFT JOIN users ON users.id = activity_logs.user_id
      WHERE {$whereSql}
      ORDER BY activity_logs.id DESC
      LIMIT :limit OFFSET :offset"
);
foreach ($queryParams as $paramName => $paramValue) {
    $statement->bindValue(':' . $paramName, $paramValue);
}
$statement->bindValue(':limit', $logsPerPage, PDO::PARAM_INT);
$statement->bindValue(':offset', ($currentPage - 1) * $logsPerPage, PDO::PARAM_INT);
$statement->execute();
$logs = $statement->fetchAll();

$activeAdminTab = 'logs';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log Aktivitas - <?php echo e(APP_NAME); ?></title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/vendor/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/app.css">
</head>
<body>
    <?php require __DIR__ . '/../../includes/navbar.php'; ?>

    <main class="container py-4">
        <?php require __DIR__ . '/../../includes/alerts.php'; ?>
        <?php require __DIR__ . '/../../includes/admin_tabs.php'; ?>

        <div class="d-flex flex-wrap gap-2 mb-3">
            <a class="btn btn-sm <?php echo $selectedGroup === '' ? 'btn-primary' : 'btn-outline-secondary'; ?>" href="<?php echo BASE_URL; ?>/admin/logs.php">Semua</a>
            <?php foreach ($logGroups as $groupKey => $groupLabel): ?>
                <a class="btn btn-sm <?php echo $selectedGroup === $groupKey ? 'btn-primary' : 'btn-outline-secondary'; ?>" href="<?php echo BASE_URL; ?>/admin/logs.php?group=<?php echo e($groupKey); ?>"><?php echo e($groupLabel); ?></a>
            <?php endforeach; ?>
        </div>

        <p class="small text-body-secondary">
            <?php echo $totalLogs; ?> catatan. Log tidak menyimpan password, token, atau session ID. Karakter baris baru dibuang sebelum disimpan.
        </p>

        <div class="table-responsive card shadow-sm">
            <table class="table table-sm align-middle mb-0">
                <thead><tr><th>Waktu</th><th>Aksi</th><th>User</th><th>IP</th><th>Detail</th></tr></thead>
                <tbody>
                    <?php foreach ($logs as $log): ?>
                        <tr>
                            <td class="text-nowrap small"><?php echo e(formatDateTime($log['created_at'])); ?></td>
                            <td><code><?php echo e($log['action']); ?></code></td>
                            <td><?php echo e($log['username'] ?? '-'); ?></td>
                            <td class="small"><?php echo e($log['ip_address']); ?></td>
                            <td class="small text-break"><?php echo e($log['detail']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (count($logs) === 0): ?>
                        <tr><td colspan="5" class="text-center text-body-secondary py-4">Belum ada log.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="mt-3">
            <?php echo paginationLinks($currentPage, $totalPages, 'admin/logs.php', $selectedGroup !== '' ? ['group' => $selectedGroup] : []); ?>
        </div>
    </main>

    <?php require __DIR__ . '/../../includes/footer.php'; ?>
</body>
</html>
