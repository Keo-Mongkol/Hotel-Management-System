<footer class="guest-footer">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-4">
                <h4><i class="fas fa-hotel me-2" style="color: var(--brand-gold);" aria-hidden="true"></i>Luxury Hotel Cambodia</h4>
                <p class="mb-0">Boutique Cambodian hospitality along the Mekong riverfront in Phnom Penh.</p>
            </div>
            <div class="col-6 col-lg-2">
                <h5>Explore</h5>
                <ul class="list-unstyled mb-0 d-grid gap-2">
                    <li><a href="index.php">Home</a></li>
                    <li><a href="guest_rooms.php">Rooms &amp; Suites</a></li>
                    <li><a href="services.php">Services</a></li>
                    <li><a href="guest_booking.php">Book a Stay</a></li>
                </ul>
            </div>
            <div class="col-6 col-lg-3">
                <h5>Guest Help</h5>
                <ul class="list-unstyled mb-0 d-grid gap-2">
                    <li><a href="index.php#booking-check">Check Booking Status</a></li>
                    <li><a href="services.php#inquiry">Service Inquiries</a></li>
                    <li><a href="login.php">Staff Portal</a></li>
                </ul>
            </div>
            <div class="col-lg-3">
                <h5>Contact</h5>
                <p class="mb-1"><i class="fas fa-map-marker-alt me-2" aria-hidden="true"></i>123 Sisowath Quay, Phnom Penh</p>
                <p class="mb-1"><i class="fas fa-phone me-2" aria-hidden="true"></i>+855 23 123 456</p>
                <p class="mb-0"><i class="fas fa-envelope me-2" aria-hidden="true"></i>reservations@luxuryhotel.com</p>
            </div>
        </div>
        <div class="guest-footer-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span>&copy; <?php echo date('Y'); ?> Luxury Hotel Cambodia. All rights reserved.</span>
            <span>Phnom Penh, Kingdom of Cambodia</span>
        </div>
    </div>
</footer>
<script src="js/guest.js?v=<?php echo @filemtime(__DIR__ . '/../js/guest.js') ?: 1; ?>"></script>
