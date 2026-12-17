<?php
$adminTabs = [
    'dashboard' => ['index.php', 'Ringkasan'],
    'users' => ['users.php', 'Pengguna'],
    'posts' => ['posts.php', 'Postingan'],
    'logs' => ['logs.php', 'Log aktivitas'],
];
?>
<h1 class="h3 mb-3">Panel admin</h1>
<ul class="nav nav-tabs mb-4">
    <?php foreach ($adminTabs as $tabKey => $tab): ?>
        <li class="nav-item">
            <a class="nav-link<?php echo $tabKey === $activeAdminTab ? ' active' : ''; ?>" href="<?php echo BASE_URL; ?>/admin/<?php echo $tab[0]; ?>"><?php echo e($tab[1]); ?></a>
        </li>
    <?php endforeach; ?>
</ul>
