<?php
// guest_booking.php - Guest Booking Page
require_once 'config/database.php';

$error = null;
$success = null;
$available_rooms = [];
$selected_room_type = filter_input(INPUT_GET, 'room_type_id', FILTER_VALIDATE_INT) ?: null;
$check_in = $_GET['check_in'] ?? '';
$check_out = $_GET['check_out'] ?? '';
$guests = filter_input(INPUT_GET, 'adults', FILTER_VALIDATE_INT) ?: 1;
$room_types = [];

try {
    $stmt = $pdo->prepare("
        SELECT DISTINCT
            rt.*,
            COUNT(r.id) as total_rooms,
            SUM(CASE WHEN r.status = 'available' THEN 1 ELSE 0 END) as available_rooms_count
        FROM room_types rt
        LEFT JOIN rooms r ON rt.id = r.room_type_id
        WHERE rt.status = 'active'
        GROUP BY rt.id
        ORDER BY rt.price_usd ASC
    ");
    $stmt->execute();
    $room_types = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (!$selected_room_type && !empty($_GET['room_type'])) {
        foreach ($room_types as $rt) {
            if (strcasecmp($rt['type_name'], $_GET['room_type']) === 0) {
                $selected_room_type = $rt['id'];
                break;
            }
        }
    }
} catch (PDOException $e) {
    $error = "Unable to load room information.";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['book_room'])) {
    $room_type_id = filter_input(INPUT_POST, 'room_type_id', FILTER_VALIDATE_INT);
    $selected_room_type = $room_type_id ?: $selected_room_type;
    $check_in = $_POST['check_in'] ?? '';
    $check_out = $_POST['check_out'] ?? '';
    $adults = filter_input(INPUT_POST, 'adults', FILTER_VALIDATE_INT) ?: 1;
    $children = filter_input(INPUT_POST, 'children', FILTER_VALIDATE_INT) ?: 0;
    $full_name = trim($_POST['full_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $passport_id = trim($_POST['passport_id'] ?? '');
    $khmer_id = trim($_POST['khmer_id'] ?? '');
    $nationality = trim($_POST['nationality'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $emergency_contact = trim($_POST['emergency_contact'] ?? '');
    $emergency_phone = trim($_POST['emergency_phone'] ?? '');
    $special_requests = trim($_POST['special_requests'] ?? '');

    if (empty($check_in) || empty($check_out)) {
        $error = "Please select check-in and check-out dates.";
    } elseif (strtotime($check_in) < strtotime(date('Y-m-d'))) {
        $error = "Check-in date cannot be in the past.";
    } elseif (strtotime($check_out) <= strtotime($check_in)) {
        $error = "Check-out date must be after check-in date.";
    }

    if (!$error) {
        if (empty($full_name)) {
            $error = "Please enter your full name.";
        } elseif (empty($phone)) {
            $error = "Please enter your phone number.";
        } elseif (empty($email)) {
            $error = "Please enter your email address.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Please enter a valid email address.";
        }
    }

    if (!$error) {
        try {
            $pdo->beginTransaction();

            $total_nights = (new DateTime($check_in))->diff(new DateTime($check_out))->days;

            $stmt = $pdo->prepare("SELECT * FROM room_types WHERE id = ? AND status = 'active'");
            $stmt->execute([$room_type_id]);
            $room_type = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$room_type) {
                throw new Exception("Invalid room type selected.");
            }

            $stmt = $pdo->prepare("
                SELECT r.*
                FROM rooms r
                LEFT JOIN bookings b ON r.id = b.room_id
                    AND b.status NOT IN ('cancelled', 'checked_out')
                    AND b.check_in_date < ? AND b.check_out_date > ?
                WHERE r.room_type_id = ?
                    AND r.status != 'maintenance'
                    AND b.id IS NULL
                LIMIT 1
            ");
            $stmt->execute([$check_out, $check_in, $room_type_id]);
            $available_room = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$available_room) {
                throw new Exception("No rooms available for the selected dates. Please try different dates.");
            }

            $stmt = $pdo->prepare("SELECT id FROM customers WHERE email = ? OR phone = ?");
            $stmt->execute([$email, $phone]);
            $customer = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($customer) {
                $customer_id = $customer['id'];
                $stmt = $pdo->prepare("
                    UPDATE customers
                    SET full_name = ?, phone = ?, passport_id = ?, khmer_id = ?,
                        nationality = ?, address = ?, emergency_contact = ?, emergency_phone = ?
                    WHERE id = ?
                ");
                $stmt->execute([
                    $full_name, $phone, $passport_id, $khmer_id,
                    $nationality, $address, $emergency_contact, $emergency_phone,
                    $customer_id
                ]);
            } else {
                $customer_code = 'CUST' . date('Ymd') . rand(1000, 9999);
                $stmt = $pdo->prepare("
                    INSERT INTO customers (customer_code, full_name, phone, email, passport_id, khmer_id, nationality, address, emergency_contact, emergency_phone)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $customer_code, $full_name, $phone, $email, $passport_id,
                    $khmer_id, $nationality, $address, $emergency_contact, $emergency_phone
                ]);
                $customer_id = $pdo->lastInsertId();
            }

            $booking_no = 'BK' . date('Ymd') . rand(10000, 99999);
            $total_amount_usd = $room_type['price_usd'] * $total_nights;
            $total_amount_khr = $room_type['price_khr'] * $total_nights;

            $stmt = $pdo->prepare("
                INSERT INTO bookings (
                    booking_no, customer_id, room_id, check_in_date, check_out_date,
                    adults, children, total_nights, room_price_usd, room_price_khr,
                    total_amount_usd, total_amount_khr, special_requests, status
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')
            ");
            $stmt->execute([
                $booking_no, $customer_id, $available_room['id'], $check_in, $check_out,
                $adults, $children, $total_nights, $room_type['price_usd'], $room_type['price_khr'],
                $total_amount_usd, $total_amount_khr, $special_requests
            ]);

            if ($check_in <= date('Y-m-d')) {
                $stmt = $pdo->prepare("UPDATE rooms SET status = 'reserved' WHERE id = ?");
                $stmt->execute([$available_room['id']]);
            }

            $pdo->commit();

            $_SESSION['last_booking'] = [
                'booking_no' => $booking_no,
                'customer_name' => $full_name,
                'room_type' => $room_type['type_name'],
                'room_number' => $available_room['room_number'],
                'check_in' => $check_in,
                'check_out' => $check_out,
                'total_nights' => $total_nights,
                'total_amount' => $total_amount_usd,
                'email' => $email
            ];

            $success = true;
        } catch (PDOException $e) {
            $pdo->rollBack();
            $error = "Database error occurred. Please try again later.";
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = $e->getMessage();
        }
    }
}

if (isset($_GET['check_availability']) && isset($_GET['room_type_id']) && isset($_GET['check_in']) && isset($_GET['check_out'])) {
    header('Content-Type: application/json');
    try {
        $room_type_id = filter_input(INPUT_GET, 'room_type_id', FILTER_VALIDATE_INT);
        $stmt = $pdo->prepare("
            SELECT COUNT(r.id) as available_count
            FROM rooms r
            LEFT JOIN bookings b ON r.id = b.room_id
                AND b.status NOT IN ('cancelled', 'checked_out')
                AND b.check_in_date < ? AND b.check_out_date > ?
            WHERE r.room_type_id = ?
                AND r.status != 'maintenance'
                AND b.id IS NULL
        ");
        $stmt->execute([$_GET['check_out'], $_GET['check_in'], $room_type_id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        echo json_encode(['available' => $result['available_count'] > 0, 'count' => $result['available_count']]);
    } catch (Exception $e) {
        echo json_encode(['available' => false, 'error' => $e->getMessage()]);
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reserve Your Stay — Luxury Hotel Cambodia</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="css/guest.css?v=<?php echo @filemtime('css/guest.css') ?: time(); ?>" rel="stylesheet">
</head>
<body>

<?php include 'includes/guest_nav.php'; ?>

<section class="page-banner">
    <div class="container">
        <span class="eyebrow">Direct Reservation</span>
        <h1>Book Your Stay</h1>
        <p class="lead">Select a room category, choose your dates, and confirm your reservation in minutes.</p>
    </div>
</section>

<div class="container py-5">
    <?php if ($success === true): ?>
        <div class="row justify-content-center">
            <div class="col-lg-7">
                <div class="section-panel text-center py-5">
                    <i class="fas fa-check-circle fa-3x mb-3" style="color: var(--success);" aria-hidden="true"></i>
                    <h2 class="mb-2">Reservation Received</h2>
                    <p class="text-secondary mb-4">Your booking is registered and awaiting front-desk confirmation.</p>
                    <div class="text-start p-4 rounded mb-4" style="background: var(--canvas); border: 1px solid var(--border);">
                        <div class="d-flex justify-content-between py-1 border-bottom">
                            <span class="text-secondary">Booking Number</span>
                            <strong><?php echo htmlspecialchars($_SESSION['last_booking']['booking_no']); ?></strong>
                        </div>
                        <div class="d-flex justify-content-between py-1 border-bottom">
                            <span class="text-secondary">Guest</span>
                            <span><?php echo htmlspecialchars($_SESSION['last_booking']['customer_name']); ?></span>
                        </div>
                        <div class="d-flex justify-content-between py-1 border-bottom">
                            <span class="text-secondary">Room</span>
                            <span><?php echo htmlspecialchars($_SESSION['last_booking']['room_type']); ?> (Room <?php echo htmlspecialchars($_SESSION['last_booking']['room_number']); ?>)</span>
                        </div>
                        <div class="d-flex justify-content-between py-1 border-bottom">
                            <span class="text-secondary">Dates</span>
                            <span><?php echo date('M d, Y', strtotime($_SESSION['last_booking']['check_in'])); ?> &ndash; <?php echo date('M d, Y', strtotime($_SESSION['last_booking']['check_out'])); ?> (<?php echo (int)$_SESSION['last_booking']['total_nights']; ?> nights)</span>
                        </div>
                        <div class="d-flex justify-content-between pt-2">
                            <span class="fw-semibold">Estimated Total</span>
                            <strong style="color: var(--brand-ink);">$<?php echo number_format($_SESSION['last_booking']['total_amount'], 2); ?> USD</strong>
                        </div>
                    </div>
                    <p class="small text-secondary mb-4">Please save your booking number above to check your booking status anytime.</p>
                    <div class="d-flex justify-content-center gap-2">
                        <a href="index.php" class="btn-hotel-dark">Return Home</a>
                        <a href="guest_booking.php" class="btn-hotel-outline">New Booking</a>
                    </div>
                </div>
            </div>
        </div>
    <?php else: ?>
        <form method="POST" action="" id="bookingForm" class="d-grid gap-4">
            <?php if ($error): ?>
                <div class="alert alert-danger" role="alert"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <!-- 1. Room Type -->
            <div class="section-panel">
                <h2 class="section-heading">1. Select Room Category</h2>
                <div class="row g-3">
                    <?php foreach ($room_types as $room_type): ?>
                    <div class="col-md-6 col-lg-3">
                        <label class="room-select-card d-block <?php echo ($selected_room_type == $room_type['id']) ? 'selected' : ''; ?>" onclick="selectRoom(<?php echo (int)$room_type['id']; ?>)">
                            <input type="radio" name="room_type_id" value="<?php echo (int)$room_type['id']; ?>" id="room_<?php echo (int)$room_type['id']; ?>" <?php echo ($selected_room_type == $room_type['id']) ? 'checked' : ''; ?> required>
                            <div class="d-flex justify-content-between align-items-baseline mb-1">
                                <span class="fw-bold" style="color: var(--brand-ink);"><?php echo htmlspecialchars($room_type['type_name']); ?></span>
                                <span class="fw-bold" style="color: var(--brand-gold);">$<?php echo number_format($room_type['price_usd'], 0); ?></span>
                            </div>
                            <p class="small text-secondary mb-2"><?php echo htmlspecialchars(substr($room_type['description'], 0, 75)); ?>...</p>
                            <span class="room-avail-pill <?php echo $room_type['available_rooms_count'] > 0 ? 'avail-high' : 'avail-low'; ?>">
                                <?php echo (int)$room_type['available_rooms_count']; ?> rooms open
                            </span>
                        </label>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- 2. Dates & Guests -->
            <div class="section-panel">
                <h2 class="section-heading">2. Dates &amp; Guests</h2>
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label" for="check_in">Check-in Date *</label>
                        <input type="date" name="check_in" id="check_in" class="form-control" value="<?php echo htmlspecialchars($check_in); ?>" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="check_out">Check-out Date *</label>
                        <input type="date" name="check_out" id="check_out" class="form-control" value="<?php echo htmlspecialchars($check_out); ?>" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="adults">Adults *</label>
                        <select id="adults" name="adults" class="form-select">
                            <?php for ($i = 1; $i <= 6; $i++): ?>
                                <option value="<?php echo $i; ?>" <?php echo ($guests == $i) ? 'selected' : ''; ?>><?php echo $i; ?> Adult<?php echo $i > 1 ? 's' : ''; ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="children">Children</label>
                        <select id="children" name="children" class="form-select">
                            <?php for ($i = 0; $i <= 4; $i++): ?>
                                <option value="<?php echo $i; ?>"><?php echo $i; ?> Child<?php echo $i != 1 ? 'ren' : ''; ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                </div>
            </div>

            <!-- 3. Guest Details -->
            <div class="section-panel">
                <h2 class="section-heading">3. Guest Details</h2>
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Full Name *</label>
                        <input type="text" name="full_name" class="form-control" value="<?php echo htmlspecialchars($_POST['full_name'] ?? ''); ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Phone Number *</label>
                        <input type="tel" name="phone" class="form-control" value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Email Address *</label>
                        <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Nationality</label>
                        <input type="text" name="nationality" class="form-control" value="<?php echo htmlspecialchars($_POST['nationality'] ?? ''); ?>" placeholder="Cambodian">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Passport ID</label>
                        <input type="text" name="passport_id" class="form-control" value="<?php echo htmlspecialchars($_POST['passport_id'] ?? ''); ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Khmer ID</label>
                        <input type="text" name="khmer_id" class="form-control" value="<?php echo htmlspecialchars($_POST['khmer_id'] ?? ''); ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Emergency Contact Name</label>
                        <input type="text" name="emergency_contact" class="form-control" value="<?php echo htmlspecialchars($_POST['emergency_contact'] ?? ''); ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Emergency Contact Phone</label>
                        <input type="text" name="emergency_phone" class="form-control" value="<?php echo htmlspecialchars($_POST['emergency_phone'] ?? ''); ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Address</label>
                        <textarea name="address" class="form-control" rows="2"><?php echo htmlspecialchars($_POST['address'] ?? ''); ?></textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Special Requests (Optional)</label>
                        <textarea name="special_requests" class="form-control" rows="2" placeholder="Late arrival, airport pickup, extra pillows..."><?php echo htmlspecialchars($_POST['special_requests'] ?? ''); ?></textarea>
                    </div>
                </div>
            </div>

            <div class="d-flex justify-content-end">
                <button type="submit" name="book_room" class="btn-hotel-primary px-5 py-3">
                    <i class="fas fa-check" aria-hidden="true"></i> Confirm Reservation
                </button>
            </div>
        </form>
    <?php endif; ?>
</div>

<?php include 'includes/guest_footer.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    function selectRoom(roomTypeId) {
        document.querySelectorAll('.room-select-card').forEach(c => c.classList.remove('selected'));
        const input = document.getElementById(`room_${roomTypeId}`);
        if (input) {
            input.checked = true;
            input.closest('.room-select-card').classList.add('selected');
        }
    }

    const today = new Date().toISOString().split('T')[0];
    const checkInEl = document.getElementById('check_in');
    const checkOutEl = document.getElementById('check_out');
    if (checkInEl && checkOutEl) {
        checkInEl.min = today;
        checkOutEl.min = today;
        checkInEl.addEventListener('change', function() {
            checkOutEl.min = this.value;
            if (checkOutEl.value && checkOutEl.value <= this.value) {
                checkOutEl.value = '';
            }
        });
    }
</script>
</body>
</html>
