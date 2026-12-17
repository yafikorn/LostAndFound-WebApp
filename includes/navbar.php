<?php
$navUser = getAuthUser();
$navUnreadCount = $navUser !== null ? countUnreadMessages($navUser['id']) : 0;
$navPage = basename($_SERVER['SCRIPT_NAME'] ?? '');
$navInAdmin = str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/admin/');
?>
<nav class="navbar navbar-expand-lg border-bottom bg-body sticky-top">
    <div class="container">
        <a class="navbar-brand fw-semibold" href="<?php echo BASE_URL; ?>/index.php">
            <span class="brand-mark" aria-hidden="true">LF</span> <?php echo e(APP_NAME); ?>
        </a>

        <?php if ($navUser !== null): ?>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#main-nav" aria-controls="main-nav" aria-expanded="false" aria-label="Buka menu">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="main-nav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link<?php echo $navPage === 'index.php' && !$navInAdmin ? ' active' : ''; ?>" href="<?php echo BASE_URL; ?>/index.php">Cari barang</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link<?php echo $navPage === 'create_post.php' ? ' active' : ''; ?>" href="<?php echo BASE_URL; ?>/create_post.php">Buat postingan</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link<?php echo in_array($navPage, ['messages.php', 'conversation.php'], true) ? ' active' : ''; ?>" href="<?php echo BASE_URL; ?>/messages.php">
                            Pesan
                            <?php if ($navUnreadCount > 0): ?>
                                <span class="badge rounded-pill text-bg-danger"><?php echo e($navUnreadCount); ?><span class="visually-hidden"> pesan belum dibaca</span></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <?php if (isAdmin($navUser)): ?>
                        <li class="nav-item">
                            <a class="nav-link<?php echo $navInAdmin ? ' active' : ''; ?>" href="<?php echo BASE_URL; ?>/admin/index.php">Panel admin</a>
                        </li>
                    <?php endif; ?>
                </ul>
                <ul class="navbar-nav">
                    <li class="nav-item dropdown">
                        <button class="nav-link dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <?php echo e($navUser['display_name']); ?>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>/profile.php?u=<?php echo e(urlencode($navUser['username'])); ?>">Profil saya</a></li>
                            <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>/edit_profile.php">Edit profil</a></li>
                            <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>/change_password.php">Ganti password</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <form action="<?php echo BASE_URL; ?>/actions/doLogout.php" method="POST">
                                    <?php echo csrfInput(); ?>
                                    <button type="submit" class="dropdown-item">Keluar</button>
                                </form>
                            </li>
                        </ul>
                    </li>
                </ul>
            </div>
        <?php else: ?>
            <div class="d-flex gap-2">
                <a class="btn btn-outline-secondary btn-sm" href="<?php echo BASE_URL; ?>/login.php">Masuk</a>
                <a class="btn btn-primary btn-sm" href="<?php echo BASE_URL; ?>/register.php">Daftar</a>
            </div>
        <?php endif; ?>
    </div>
</nav>
