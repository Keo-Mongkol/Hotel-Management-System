<?php
$prefix = strpos($_SERVER['PHP_SELF'], '/modules/') !== false ? '../' : '';
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<nav id="sidebarMenu" class="col-md-3 col-lg-2 d-md-block sidebar collapse">
    <div class="position-sticky">
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link <?php echo $currentPage === 'dashboard.php' ? 'active' : ''; ?>" href="<?php echo $prefix . 'dashboard.php'; ?>">
                    <i class="fas fa-tachometer-alt" aria-hidden="true"></i>Dashboard
                </a>
            </li>

            <?php if(hasAnyRole(['Admin', 'Manager', 'Receptionist'])): ?>
            <li class="sidebar-section">Front Desk</li>
            <li class="nav-item">
                <a class="nav-link <?php echo $currentPage === 'availability.php' ? 'active' : ''; ?>" href="<?php echo $prefix . 'modules/availability.php'; ?>">
                    <i class="fas fa-search" aria-hidden="true"></i>Availability
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $currentPage === 'booking.php' ? 'active' : ''; ?>" href="<?php echo $prefix . 'modules/booking.php'; ?>">
                    <i class="fas fa-calendar-check" aria-hidden="true"></i>Bookings
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $currentPage === 'customer.php' ? 'active' : ''; ?>" href="<?php echo $prefix . 'modules/customer.php'; ?>">
                    <i class="fas fa-user" aria-hidden="true"></i>Customers
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo in_array($currentPage, ['checkin.php', 'confirm_booking.php'], true) ? 'active' : ''; ?>" href="<?php echo $prefix . 'modules/checkin.php'; ?>">
                    <i class="fas fa-sign-in-alt" aria-hidden="true"></i>Check In
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $currentPage === 'checkout.php' ? 'active' : ''; ?>" href="<?php echo $prefix . 'modules/checkout.php'; ?>">
                    <i class="fas fa-sign-out-alt" aria-hidden="true"></i>Check Out
                </a>
            </li>
            <?php endif; ?>

            <?php if(hasAnyRole(['Admin', 'Manager', 'Cashier'])): ?>
            <li class="sidebar-section">Billing</li>
            <li class="nav-item">
                <a class="nav-link <?php echo $currentPage === 'payment.php' ? 'active' : ''; ?>" href="<?php echo $prefix . 'modules/payment.php'; ?>">
                    <i class="fas fa-credit-card" aria-hidden="true"></i>Payments
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $currentPage === 'receipt.php' ? 'active' : ''; ?>" href="<?php echo $prefix . 'modules/receipt.php'; ?>">
                    <i class="fas fa-receipt" aria-hidden="true"></i>Receipts
                </a>
            </li>
            <?php endif; ?>

            <?php if(isManager()): ?>
            <li class="sidebar-section">Management</li>
            <li class="nav-item">
                <a class="nav-link <?php echo $currentPage === 'report.php' ? 'active' : ''; ?>" href="<?php echo $prefix . 'modules/report.php'; ?>">
                    <i class="fas fa-chart-line" aria-hidden="true"></i>Daily Report
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $currentPage === 'rooms.php' ? 'active' : ''; ?>" href="<?php echo $prefix . 'modules/rooms.php'; ?>">
                    <i class="fas fa-door-open" aria-hidden="true"></i>Rooms
                </a>
            </li>
            <?php endif; ?>

            <?php if(isAdmin()): ?>
            <li class="nav-item">
                <a class="nav-link <?php echo $currentPage === 'users.php' ? 'active' : ''; ?>" href="<?php echo $prefix . 'modules/users.php'; ?>">
                    <i class="fas fa-users" aria-hidden="true"></i>Users
                </a>
            </li>
            <?php endif; ?>
        </ul>

        <div class="sidebar-user">
            <div class="sidebar-user-name">
                <i class="fas fa-user-circle me-1" aria-hidden="true"></i><?php echo htmlspecialchars($_SESSION['user_name'] ?? ''); ?>
            </div>
            <span class="sidebar-user-role"><?php echo htmlspecialchars($_SESSION['user_role'] ?? ''); ?></span>
        </div>
    </div>
</nav>
