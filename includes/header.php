<?php
$prefix = strpos($_SERVER['PHP_SELF'], '/modules/') !== false ? '../' : '';
?>
<header class="navbar navbar-light sticky-top pms-navbar px-3">
    <div class="d-flex align-items-center gap-2">
        <button class="navbar-toggler d-md-none border-0 p-1" type="button" data-bs-toggle="collapse" data-bs-target="#sidebarMenu" aria-controls="sidebarMenu" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <a class="navbar-brand mb-0" href="<?php echo $prefix . 'dashboard.php'; ?>">
            <i class="fas fa-hotel brand-mark" aria-hidden="true"></i>Luxury Hotel Cambodia
        </a>
    </div>
    <div class="d-flex align-items-center gap-3">
        <a class="nav-link d-none d-sm-inline" href="<?php echo $prefix . 'index.php'; ?>" target="_blank" rel="noopener">
            <i class="fas fa-external-link-alt me-1" aria-hidden="true"></i>Guest Site
        </a>
        <a class="nav-link" href="<?php echo $prefix . 'logout.php'; ?>">
            <i class="fas fa-sign-out-alt me-1" aria-hidden="true"></i>Logout
        </a>
    </div>
</header>
