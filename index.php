<?php
// index.php - Guest Home Page
require_once 'config/database.php';

$booking_info = null;
$check_error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['check_booking'])) {
    $booking_no = trim($_POST['booking_no']);
    $email = trim($_POST['email']);

    if (!empty($booking_no) && !empty($email)) {
        try {
            $stmt = $pdo->prepare("
                SELECT
                    b.*,
                    c.full_name,
                    c.email,
                    c.phone,
                    r.room_number,
                    rt.type_name as room_type,
                    rt.price_usd as price_per_night
                FROM bookings b
                JOIN customers c ON b.customer_id = c.id
                JOIN rooms r ON b.room_id = r.id
                JOIN room_types rt ON r.room_type_id = rt.id
                WHERE b.booking_no = ? AND c.email = ?
            ");
            $stmt->execute([$booking_no, $email]);
            $booking_info = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$booking_info) {
                $check_error = "No booking found with these details. Please check your booking number and email.";
            }
        } catch (PDOException $e) {
            $check_error = "Error checking booking. Please try again later.";
        }
    } else {
        $check_error = "Please enter both booking number and email.";
    }
}

$available_rooms = [];
try {
    $stmt = $pdo->prepare("
        SELECT
            rt.*,
            rt.description as room_description,
            COUNT(DISTINCT r.id) as total_rooms,
            SUM(CASE WHEN r.status = 'available' THEN 1 ELSE 0 END) as available_count
        FROM room_types rt
        LEFT JOIN rooms r ON r.room_type_id = rt.id
        WHERE rt.status = 'active'
        GROUP BY rt.id
        ORDER BY rt.price_usd ASC
    ");
    $stmt->execute();
    $available_rooms = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
}

$stats = ['available_rooms' => 0, 'room_types' => 0, 'customers' => 0];
try {
    $stats['available_rooms'] = (int)$pdo->query("SELECT COUNT(*) FROM rooms WHERE status = 'available'")->fetchColumn();
    $stats['room_types'] = (int)$pdo->query("SELECT COUNT(*) FROM room_types WHERE status = 'active'")->fetchColumn();
    $stats['customers'] = (int)$pdo->query("SELECT COUNT(*) FROM customers")->fetchColumn();
} catch (PDOException $e) {
}

$room_type_images = [
    'Standard' => 'images/room-standard.jpg',
    'VIP'      => 'images/room-vip.jpg',
    'Family'   => 'images/room-family.jpg',
    'Suite'    => 'images/room-suite.jpg',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Luxury Hotel Cambodia — Phnom Penh</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="css/guest.css?v=<?php echo @filemtime('css/guest.css') ?: time(); ?>" rel="stylesheet">
</head>
<body>

<?php include 'includes/guest_nav.php'; ?>

<!-- Editorial Hero -->
<section class="hero-editorial">
    <div class="container">
        <span class="eyebrow">Phnom Penh &middot; Sisowath Quay</span>
        <h1>Quiet Mekong Luxury,<br>Rooted in Khmer Hospitality.</h1>
        <p class="lead mb-4">Thoughtfully designed rooms, riverfront dining, and warm personal service in the heart of Cambodia's capital.</p>
        <div class="d-flex flex-wrap gap-2">
            <a href="guest_booking.php" class="btn-hotel-primary">
                <i class="fas fa-calendar-check" aria-hidden="true"></i> Reserve Your Stay
            </a>
            <a href="guest_rooms.php" class="btn-hotel-light-outline">
                Explore Rooms
            </a>
        </div>
    </div>
</section>

<!-- Horizontal Availability Bar -->
<div class="container">
    <form action="guest_booking.php" method="GET" class="booking-bar">
        <div class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="form-label" for="heroCheckIn">Check-In</label>
                <input type="date" id="heroCheckIn" name="check_in" class="form-control" min="<?php echo date('Y-m-d'); ?>" required>
            </div>
            <div class="col-md-3">
                <label class="form-label" for="heroCheckOut">Check-Out</label>
                <input type="date" id="heroCheckOut" name="check_out" class="form-control" min="<?php echo date('Y-m-d'); ?>" required>
            </div>
            <div class="col-md-3">
                <label class="form-label" for="heroGuests">Guests</label>
                <select id="heroGuests" name="adults" class="form-select">
                    <?php for ($i = 1; $i <= 6; $i++): ?>
                        <option value="<?php echo $i; ?>"><?php echo $i; ?> Guest<?php echo $i > 1 ? 's' : ''; ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn-hotel-dark w-100">
                    <i class="fas fa-search" aria-hidden="true"></i> Check Availability
                </button>
            </div>
        </div>
    </form>
</div>

<!-- Rooms Collection -->
<section class="py-5 mt-4">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-end mb-4 gap-3">
            <div>
                <span class="eyebrow">Accommodations</span>
                <h2 class="mb-0">Rooms &amp; Suites</h2>
            </div>
            <a href="guest_rooms.php" class="btn-hotel-outline">View All Rooms</a>
        </div>

        <div class="row g-4">
            <?php if (count($available_rooms) > 0): ?>
                <?php foreach ($available_rooms as $room):
                    $image_url = $room_type_images[$room['type_name']] ?? $room_type_images['Standard'];
                    $amenities = array_slice(array_filter(array_map('trim', explode(',', $room['amenities'] ?? ''))), 0, 3);
                    $avail = (int)($room['available_count'] ?? 0);
                ?>
                <div class="col-md-6 col-lg-3">
                    <article class="hotel-card d-flex flex-column">
                        <div class="room-photo" style="background-image: url('<?php echo $image_url; ?>');">
                            <div class="room-price-tag">$<?php echo number_format($room['price_usd'], 0); ?> <small class="fw-normal opacity-75">/ night</small></div>
                        </div>
                        <div class="p-4 d-flex flex-column flex-grow-1">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <h3 class="h5 mb-0"><?php echo htmlspecialchars($room['type_name']); ?></h3>
                                <span class="room-avail-pill <?php echo $avail > 0 ? 'avail-high' : 'avail-low'; ?>">
                                    <?php echo $avail > 0 ? $avail . ' open' : 'Full'; ?>
                                </span>
                            </div>
                            <p class="small text-secondary mb-3"><?php echo htmlspecialchars($room['room_description']); ?></p>
                            <div class="d-flex flex-wrap gap-1 mb-3">
                                <span class="amenity-chip">Up to <?php echo (int)$room['capacity']; ?> guests</span>
                                <?php foreach ($amenities as $am): ?>
                                    <span class="amenity-chip"><?php echo htmlspecialchars($am); ?></span>
                                <?php endforeach; ?>
                            </div>
                            <a href="guest_booking.php?room_type_id=<?php echo (int)$room['id']; ?>" class="btn-hotel-dark w-100 mt-auto">
                                Reserve Room
                            </a>
                        </div>
                    </article>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12"><p class="text-secondary">Rooms are currently being updated. Please check back shortly.</p></div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- Hotel Snapshot Strip -->
<section class="stats-strip">
    <div class="container">
        <div class="row text-center g-4">
            <div class="col-4">
                <div class="stat-metric"><?php echo $stats['room_types']; ?></div>
                <div class="stat-caption">Room Categories</div>
            </div>
            <div class="col-4">
                <div class="stat-metric"><?php echo $stats['available_rooms']; ?></div>
                <div class="stat-caption">Rooms Ready Today</div>
            </div>
            <div class="col-4">
                <div class="stat-metric"><?php echo number_format($stats['customers']); ?>+</div>
                <div class="stat-caption">Welcomed Guests</div>
            </div>
        </div>
    </div>
</section>

<!-- Services Highlight -->
<section class="py-5">
    <div class="container">
        <div class="row g-4 align-items-center">
            <div class="col-lg-5">
                <span class="eyebrow">At the Hotel</span>
                <h2 class="mb-3">Dining, Spa &amp; Riverfront Calm</h2>
                <p class="text-secondary mb-4">From Mekong-view Khmer dining and traditional herbal spa treatments to seamless airport transfers, every detail of your stay is handled in-house.</p>
                <a href="services.php" class="btn-hotel-outline">Explore Services</a>
            </div>
            <div class="col-lg-7">
                <div class="row g-3">
                    <div class="col-sm-6">
                        <div class="section-panel h-100">
                            <i class="fas fa-utensils mb-2" style="color: var(--brand-gold);" aria-hidden="true"></i>
                            <h3 class="h6 mb-1">Mekong Dining</h3>
                            <p class="small text-secondary mb-0">Khmer &amp; international cuisine from 6:00 AM to 10:00 PM.</p>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="section-panel h-100">
                            <i class="fas fa-spa mb-2" style="color: var(--brand-gold);" aria-hidden="true"></i>
                            <h3 class="h6 mb-1">Traditional Khmer Spa</h3>
                            <p class="small text-secondary mb-0">Herbal compress, aromatherapy, and private wellness suites.</p>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="section-panel h-100">
                            <i class="fas fa-swimmer mb-2" style="color: var(--brand-gold);" aria-hidden="true"></i>
                            <h3 class="h6 mb-1">Rooftop Pool &amp; Gym</h3>
                            <p class="small text-secondary mb-0">Sunset infinity pool and 24-hour fitness center.</p>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="section-panel h-100">
                            <i class="fas fa-car mb-2" style="color: var(--brand-gold);" aria-hidden="true"></i>
                            <h3 class="h6 mb-1">Private Transfers</h3>
                            <p class="small text-secondary mb-0">Airport pickup and guided Phnom Penh city excursions.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Booking Status Lookup -->
<section id="booking-check" class="py-5" style="background: var(--surface-muted); border-top: 1px solid var(--border);">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="section-panel">
                    <span class="eyebrow">Already Reserved?</span>
                    <h2 class="h3 mb-2">Check Your Booking Status</h2>
                    <p class="small text-secondary mb-4">Enter your booking number and the email address used at reservation.</p>

                    <?php if ($check_error): ?>
                        <div class="alert alert-danger" role="alert"><?php echo htmlspecialchars($check_error); ?></div>
                    <?php endif; ?>

                    <?php if ($booking_info): ?>
                        <div class="alert alert-success">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <strong>Booking #<?php echo htmlspecialchars($booking_info['booking_no']); ?></strong>
                                <span class="badge bg-dark"><?php echo htmlspecialchars(strtoupper(str_replace('_', ' ', $booking_info['status']))); ?></span>
                            </div>
                            <div class="row small">
                                <div class="col-sm-6">
                                    <div><strong>Guest:</strong> <?php echo htmlspecialchars($booking_info['full_name']); ?></div>
                                    <div><strong>Room:</strong> <?php echo htmlspecialchars($booking_info['room_type']); ?> (Room <?php echo htmlspecialchars($booking_info['room_number']); ?>)</div>
                                </div>
                                <div class="col-sm-6">
                                    <div><strong>Check-in:</strong> <?php echo date('M d, Y', strtotime($booking_info['check_in_date'])); ?></div>
                                    <div><strong>Check-out:</strong> <?php echo date('M d, Y', strtotime($booking_info['check_out_date'])); ?></div>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="#booking-check">
                        <div class="row g-3 align-items-end">
                            <div class="col-md-5">
                                <label class="form-label" for="lookupNo">Booking Number</label>
                                <input type="text" id="lookupNo" name="booking_no" class="form-control" placeholder="e.g., BK2026121312345" required>
                            </div>
                            <div class="col-md-5">
                                <label class="form-label" for="lookupEmail">Email Address</label>
                                <input type="email" id="lookupEmail" name="email" class="form-control" placeholder="you@example.com" required>
                            </div>
                            <div class="col-md-2">
                                <button type="submit" name="check_booking" class="btn-hotel-primary w-100">Check</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include 'includes/guest_footer.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
