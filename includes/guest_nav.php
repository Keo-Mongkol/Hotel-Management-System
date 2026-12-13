<?php $currentPage = basename($_SERVER['PHP_SELF']); ?>
<nav class="navbar navbar-expand-lg guest-navbar fixed-top">
    <div class="container">
        <a class="navbar-brand" href="index.php">
            <i class="fas fa-hotel brand-mark" aria-hidden="true"></i>Luxury Hotel Cambodia
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#guestNav" aria-controls="guestNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="guestNav">
            <ul class="navbar-nav mx-auto mb-2 mb-lg-0">
                <li class="nav-item">
                    <a class="nav-link <?php echo $currentPage === 'index.php' ? 'active' : ''; ?>" href="index.php">Home</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $currentPage === 'guest_rooms.php' ? 'active' : ''; ?>" href="guest_rooms.php">Rooms</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $currentPage === 'services.php' ? 'active' : ''; ?>" href="services.php">Services</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="index.php#booking-check">Check Booking</a>
                </li>
            </ul>
            <div class="d-flex align-items-center gap-2">
                <a href="guest_booking.php" class="btn-hotel-primary">
                    <i class="fas fa-calendar-check" aria-hidden="true"></i> Book Stay
                </a>
                <a href="login.php" class="btn-hotel-outline">
                    <i class="fas fa-user" aria-hidden="true"></i> Staff
                </a>
            </div>
        </div>
    </div>
</nav>
