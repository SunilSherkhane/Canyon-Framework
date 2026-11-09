<?php // resources/views/layouts/admin.php — Gentelella-style layout ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $this->yield('title', 'Admin') ?> — MinervaOne Admin</title>
    <link rel="stylesheet" href="/assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="/assets/css/font-awesome.min.css">
    <link rel="stylesheet" href="/assets/css/gentelella-theme.css">
    <?= $this->yield('head') ?>
</head>
<body>
<div class="admin-shell" id="adminShell">
    <!-- Sidebar -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <span class="brand-accent">Minerva</span>One
        </div>
        <ul class="sidebar-menu">
            <li><a href="/admin" class="<?= (($_SERVER['REQUEST_URI'] ?? '') === '/admin' || ($_SERVER['REQUEST_URI'] ?? '') === '/admin/') ? 'active' : '' ?>">
                <i class="fa fa-tachometer-alt icon"></i> <span class="label-text">Dashboard</span>
            </a></li>
            <li><a href="/admin/content" class="<?= str_contains($_SERVER['REQUEST_URI'] ?? '', '/admin/content') ? 'active' : '' ?>">
                <i class="fa fa-file-alt icon"></i> <span class="label-text">Content</span>
            </a></li>
            <li><a href="/admin/fields" class="<?= str_contains($_SERVER['REQUEST_URI'] ?? '', '/admin/fields') ? 'active' : '' ?>">
                <i class="fa fa-list icon"></i> <span class="label-text">Fields</span>
            </a></li>
            <li><a href="/admin/taxonomy" class="<?= str_contains($_SERVER['REQUEST_URI'] ?? '', '/admin/taxonomy') ? 'active' : '' ?>">
                <i class="fa fa-tags icon"></i> <span class="label-text">Taxonomy</span>
            </a></li>
            <li><a href="/admin/blocks" class="<?= str_contains($_SERVER['REQUEST_URI'] ?? '', '/admin/blocks') ? 'active' : '' ?>">
                <i class="fa fa-cubes icon"></i> <span class="label-text">Blocks</span>
            </a></li>
            <li><a href="/admin/search/rebuild" class="<?= str_contains($_SERVER['REQUEST_URI'] ?? '', '/admin/search') ? 'active' : '' ?>">
                <i class="fa fa-search icon"></i> <span class="label-text">Search</span>
            </a></li>
        </ul>
        <div class="sidebar-footer">
            v1.0.0
        </div>
    </aside>

    <!-- Content Area -->
    <div class="content-area">
        <!-- Top Navbar -->
        <header class="topbar">
            <button class="toggle-btn" id="sidebarToggle" aria-label="Toggle sidebar">
                <i class="fa fa-bars"></i>
            </button>
            <h1 class="page-title"><?= $this->yield('title', 'Dashboard') ?></h1>
            <div class="nav-right">
                <button class="icon-btn" aria-label="Notifications">
                    <i class="fa fa-bell"></i>
                </button>
                <div class="user-dropdown">
                    <button class="icon-btn" id="userMenuBtn">
                        <i class="fa fa-user-circle"></i> <?= e(auth()->name ?? 'Admin') ?>
                    </button>
                </div>
            </div>
        </header>

        <!-- Main Content -->
        <main class="main-content">
            <!-- Breadcrumbs -->
            <ul class="breadcrumb">
                <li><a href="/admin">Home</a></li>
                <?= $this->yield('breadcrumb') ?>
            </ul>

            <?php if ($message = flash('success')): ?>
                <div class="alert alert-success"><?= e($message) ?></div>
            <?php endif; ?>
            <?php if ($message = flash('error')): ?>
                <div class="alert alert-danger"><?= e($message) ?></div>
            <?php endif; ?>

            <?= $this->yield('content') ?>
        </main>

        <!-- Footer -->
        <footer class="admin-footer">
            &copy; <?= date('Y') ?> MinervaOne Admin. Powered by Canyon Framework.
        </footer>
    </div>
</div>

<!-- Scripts -->
<script src="/assets/js/gentelella.js"></script>
<?= $this->yield('scripts') ?>
</body>
</html>
