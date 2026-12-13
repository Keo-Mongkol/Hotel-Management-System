<?php
// guest_rooms.php - Guest Rooms Catalogue
require_once 'config/database.php';

$selected_type = $_GET['room_type'] ?? '';
$min_price = isset($_GET['min_price']) ? (float)$_GET['min_price'] : 0;
$max_price = isset($_GET['max_price']) ? (float)$_GET['max_price'] : 500;
$capacity = isset($_GET['capacity']) ? (int)$_GET['capacity'] : 0;
$check_in = $_GET['check_in'] ?? '';
$check_out = $_GET['check_out'] ?? '';

$conditions = ["rt.status = 'active'"];
$params = [];

if ($selected_type) {
    $conditions[] = "rt.type_name = ?";
    $params[] = $selected_type;
}
if ($min_price > 0) {
    $conditions[] = "rt.price_usd >= ?";
    $params[] = $min_price;
}
if ($max_price < 500) {
    $conditions[] = "rt.price_usd <= ?";
    $params[] = $max_price;
}
if ($capacity > 0) {
    $conditions[] = "rt.capacity >= ?";
    $params[] = $capacity;
}

$where_clause = implode(" AND ", $conditions);
$stmt = $pdo->prepare("
    SELECT
        rt.*,
        COUNT(DISTINCT r.id) as total_rooms,
        SUM(CASE WHEN r.status = 'available' THEN 1 ELSE 0 END) as available_count,
        GROUP_CONCAT(DISTINCT r.room_number ORDER BY r.room_number) as room_numbers
    FROM room_types rt
    LEFT JOIN rooms r ON rt.id = r.room_type_id
    WHERE $where_clause
    GROUP BY rt.id
    ORDER BY rt.price_usd ASC
");
$stmt->execute($params);
$room_types = $stmt->fetchAll(PDO::FETCH_ASSOC);

$all_room_types = $pdo->query("SELECT DISTINCT type_name FROM room_types WHERE status = 'active' ORDER BY type_name")->fetchAll(PDO::FETCH_COLUMN);
$price_range = $pdo->query("SELECT MIN(price_usd) as min_price, MAX(price_usd) as max_price FROM room_types WHERE status = 'active'")->fetch();
$min_available_price = $price_range['min_price'] ?? 0;
$max_available_price = $price_range['max_price'] ?? 500;

if (isset($_GET['book_id'])) {
    header("Location: guest_booking.php?room_type_id=" . (int)$_GET['book_id']);
    exit;
}

$images = [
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
    <title>Rooms &amp; Suites — Luxury Hotel Cambodia</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="css/guest.css?v=<?php echo @filemtime('css/guest.css') ?: time(); ?>" rel="stylesheet">
</head>
<body>

<?php include 'includes/guest_nav.php'; ?>

<section class="page-banner">
    <div class="container">
        <span class="eyebrow">Accommodations</span>
        <h1>Rooms &amp; Suites</h1>
        <p class="lead">Compare room categories, amenities, and real-time availability.</p>
    </div>
</section>

<div class="container py-5">
    <div class="row g-4">
        <!-- Filter Sidebar -->
        <aside class="col-lg-3">
            <div class="section-panel sticky-top" style="top: 90px;">
                <h2 class="section-heading">Filter Rooms</h2>
                <form method="GET" action="">
                    <div class="mb-3">
                        <label class="form-label" for="filterType">Room Type</label>
                        <select id="filterType" name="room_type" class="form-select">
                            <option value="">All Room Types</option>
                            <?php foreach ($all_room_types as $type): ?>
                                <option value="<?php echo htmlspecialchars($type); ?>" <?php echo $selected_type === $type ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($type); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="filterPrice">Max Price: $<span id="priceValue"><?php echo $max_price; ?></span> / night</label>
                        <input id="filterPrice" type="range" class="form-range" name="max_price" min="<?php echo $min_available_price; ?>" max="<?php echo $max_available_price; ?>" step="10" value="<?php echo $max_price; ?>" oninput="document.getElementById('priceValue').textContent = this.value">
                    </div>
                    <div class="mb-4">
                        <label class="form-label" for="filterCap">Guest Capacity</label>
                        <select id="filterCap" name="capacity" class="form-select">
                            <option value="0">Any</option>
                            <option value="2" <?php echo $capacity == 2 ? 'selected' : ''; ?>>2+ Guests</option>
                            <option value="4" <?php echo $capacity == 4 ? 'selected' : ''; ?>>4+ Guests</option>
                            <option value="6" <?php echo $capacity == 6 ? 'selected' : ''; ?>>6+ Guests</option>
                        </select>
                    </div>
                    <button type="submit" class="btn-hotel-dark w-100 mb-2">Apply Filters</button>
                    <a href="guest_rooms.php" class="btn-hotel-outline w-100">Reset</a>
                </form>
            </div>
        </aside>

        <!-- Room List -->
        <div class="col-lg-9">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <p class="mb-0 small text-secondary fw-semibold"><?php echo count($room_types); ?> room categories shown</p>
                <span class="small text-secondary"><i class="fas fa-circle me-1" style="font-size: 0.5rem; color: var(--success);" aria-hidden="true"></i>Live availability</span>
            </div>

            <?php if (count($room_types) > 0): ?>
                <div class="d-grid gap-4">
                    <?php foreach ($room_types as $room_type):
                        $available_percentage = $room_type['total_rooms'] > 0 ? ($room_type['available_count'] / $room_type['total_rooms']) * 100 : 0;
                        $avail_class = $available_percentage >= 50 ? 'avail-high' : ($available_percentage >= 20 ? 'avail-mid' : 'avail-low');
                        $amenities_array = array_filter(array_map('trim', explode(',', $room_type['amenities'] ?? '')));
                        $img = $images[$room_type['type_name']] ?? $images['Standard'];
                    ?>
                    <article class="hotel-card">
                        <div class="row g-0">
                            <div class="col-md-5">
                                <div class="room-photo h-100" style="min-height: 250px; background-image: url('<?php echo $img; ?>');">
                                    <div class="room-price-tag">$<?php echo number_format($room_type['price_usd'], 2); ?> <small class="fw-normal opacity-75">/ night</small></div>
                                </div>
                            </div>
                            <div class="col-md-7 p-4 d-flex flex-column">
                                <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                    <h3 class="h4 mb-0"><?php echo htmlspecialchars($room_type['type_name']); ?> Room</h3>
                                    <span class="room-avail-pill <?php echo $avail_class; ?>">
                                        <?php echo (int)$room_type['available_count']; ?> of <?php echo (int)$room_type['total_rooms']; ?> open
                                    </span>
                                </div>
                                <p class="small text-secondary mb-3"><?php echo htmlspecialchars($room_type['description']); ?></p>
                                <div class="d-flex flex-wrap gap-3 small text-secondary mb-3 pb-3 border-bottom">
                                    <span><i class="fas fa-users me-1" style="color: var(--brand-gold);" aria-hidden="true"></i>Max <?php echo (int)$room_type['capacity']; ?> guests</span>
                                    <span><i class="fas fa-door-open me-1" style="color: var(--brand-gold);" aria-hidden="true"></i>Rooms: <?php echo htmlspecialchars($room_type['room_numbers'] ?? '—'); ?></span>
                                </div>
                                <div class="d-flex flex-wrap gap-1 mb-4">
                                    <?php foreach ($amenities_array as $amenity): ?>
                                        <span class="amenity-chip"><?php echo htmlspecialchars($amenity); ?></span>
                                    <?php endforeach; ?>
                                </div>
                                <form action="guest_booking.php" method="GET" class="mt-auto">
                                    <input type="hidden" name="room_type_id" value="<?php echo (int)$room_type['id']; ?>">
                                    <?php if ($check_in): ?><input type="hidden" name="check_in" value="<?php echo htmlspecialchars($check_in); ?>"><?php endif; ?>
                                    <?php if ($check_out): ?><input type="hidden" name="check_out" value="<?php echo htmlspecialchars($check_out); ?>"><?php endif; ?>
                                    <button type="submit" class="btn-hotel-primary w-100" <?php echo $room_type['available_count'] == 0 ? 'disabled' : ''; ?>>
                                        <?php echo $room_type['available_count'] > 0 ? 'Reserve This Room' : 'Currently Full'; ?>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </article>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="section-panel text-center py-5">
                    <h3 class="h5 mb-2">No matching rooms</h3>
                    <p class="small text-secondary mb-3">Try broadening your price range or guest capacity.</p>
                    <a href="guest_rooms.php" class="btn-hotel-outline">Reset Filters</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include 'includes/guest_footer.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
