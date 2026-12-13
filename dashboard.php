<?php
require_once 'config/database.php';

if (!isLoggedIn()) redirect('login.php');

// Operational metrics
$roomCounts = ['available' => 0, 'reserved' => 0, 'occupied' => 0, 'maintenance' => 0];
$stmt = $pdo->query("SELECT status, COUNT(*) as cnt FROM rooms GROUP BY status");
foreach ($stmt->fetchAll() as $r) {
    if (isset($roomCounts[$r['status']])) {
        $roomCounts[$r['status']] = (int)$r['cnt'];
    }
}
$totalRooms = array_sum($roomCounts);
$occupancyPct = $totalRooms > 0 ? round(($roomCounts['occupied'] / $totalRooms) * 100) : 0;

$todayCheckins = (int)$pdo->query("SELECT COUNT(*) FROM bookings WHERE check_in_date = CURDATE() AND status IN ('pending','confirmed','checked_in')")->fetchColumn();
$todayCheckouts = (int)$pdo->query("SELECT COUNT(*) FROM bookings WHERE check_out_date = CURDATE() AND status IN ('checked_in','checked_out')")->fetchColumn();
$todayRevenue = (float)($pdo->query("SELECT SUM(amount_usd) FROM payments WHERE DATE(payment_date) = CURDATE()")->fetchColumn() ?? 0);
$pendingWebsite = (int)$pdo->query("SELECT COUNT(*) FROM bookings WHERE status = 'pending'")->fetchColumn();

$roomList = $pdo->query("SELECT r.room_number, r.status, rt.type_name FROM rooms r JOIN room_types rt ON r.room_type_id = rt.id ORDER BY r.room_number")->fetchAll();
$recentBookings = $pdo->query("SELECT b.*, c.full_name, r.room_number FROM bookings b JOIN customers c ON b.customer_id = c.id JOIN rooms r ON b.room_id = r.id ORDER BY b.booking_date DESC LIMIT 6")->fetchAll();
$cssVer = @filemtime('css/style.css') ?: time();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard — Luxury Hotel Cambodia</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="css/style.css?v=<?php echo $cssVer; ?>" rel="stylesheet">
    <style>
        .room-tile {
            border: 1px solid var(--border);
            border-radius: var(--radius-sm);
            padding: 10px 12px;
            background: var(--surface);
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: border-color 0.15s ease, background-color 0.15s ease;
        }
        .room-tile:hover {
            border-color: var(--brand-gold);
            background: #FCF9F4;
        }
        .room-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 6px;
        }
        .dot-available   { background: var(--success); }
        .dot-reserved    { background: var(--warning); }
        .dot-occupied    { background: var(--info); }
        .dot-maintenance { background: var(--danger); }
        .occ-bar {
            height: 6px;
            background: var(--surface-muted);
            border-radius: 99px;
            overflow: hidden;
            margin-top: 10px;
        }
        @keyframes occFill {
            from { transform: scaleX(0); }
            to   { transform: scaleX(1); }
        }
        .occ-fill {
            height: 100%;
            background: var(--brand-gold);
            transform-origin: left;
            animation: occFill 0.7s cubic-bezier(0.22, 1, 0.36, 1) forwards;
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <div class="container-fluid">
        <div class="row">
            <?php include 'includes/sidebar.php'; ?>

            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-end page-title-bar">
                    <div>
                        <span class="text-uppercase small fw-bold" style="letter-spacing: 0.12em; color: var(--brand-gold);">Front Desk Overview</span>
                        <h1 class="mt-1">Good <?php echo date('H') < 12 ? 'morning' : (date('H') < 18 ? 'afternoon' : 'evening'); ?>, <?php echo htmlspecialchars(explode(' ', $_SESSION['user_name'] ?? 'Staff')[0]); ?></h1>
                        <small class="text-secondary"><?php echo date('l, F j, Y'); ?></small>
                    </div>
                    <div class="d-flex gap-2 mt-2 mt-md-0">
                        <?php if(hasAnyRole(['Admin', 'Manager', 'Receptionist'])): ?>
                            <a href="modules/booking.php" class="btn btn-gold btn-sm">
                                <i class="fas fa-plus me-1" aria-hidden="true"></i>New Booking
                            </a>
                        <?php endif; ?>
                        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="window.location.reload()">
                            <i class="fas fa-sync-alt me-1" aria-hidden="true"></i>Refresh
                        </button>
                    </div>
                </div>

                <?php if ($pendingWebsite > 0 && hasAnyRole(['Admin', 'Manager', 'Receptionist'])): ?>
                <div class="alert alert-warning d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
                    <div>
                        <i class="fas fa-globe me-2" aria-hidden="true"></i>
                        <strong><?php echo $pendingWebsite; ?> website booking<?php echo $pendingWebsite > 1 ? 's' : ''; ?></strong> awaiting confirmation.
                    </div>
                    <a href="modules/checkin.php" class="btn btn-sm btn-primary">Review Pending</a>
                </div>
                <?php endif; ?>

                <!-- KPI Strip -->
                <div class="row g-3 mb-4">
                    <div class="col-sm-6 col-xl-3">
                        <div class="stat-card">
                            <div class="stat-icon"><i class="fas fa-bed" aria-hidden="true"></i></div>
                            <div class="stat-label">Occupancy</div>
                            <div class="stat-value"><?php echo $occupancyPct; ?>%</div>
                            <div class="occ-bar"><div class="occ-fill" style="width: <?php echo $occupancyPct; ?>%;"></div></div>
                            <small class="text-secondary d-block mt-1"><?php echo $roomCounts['available']; ?> of <?php echo $totalRooms; ?> rooms available</small>
                        </div>
                    </div>

                    <div class="col-sm-6 col-xl-3">
                        <div class="stat-card stat-success">
                            <div class="stat-icon"><i class="fas fa-sign-in-alt" aria-hidden="true"></i></div>
                            <div class="stat-label">Arrivals Today</div>
                            <div class="stat-value"><?php echo $todayCheckins; ?></div>
                            <small class="text-secondary d-block mt-2">Scheduled check-ins</small>
                        </div>
                    </div>

                    <div class="col-sm-6 col-xl-3">
                        <div class="stat-card stat-warning">
                            <div class="stat-icon"><i class="fas fa-sign-out-alt" aria-hidden="true"></i></div>
                            <div class="stat-label">Departures Today</div>
                            <div class="stat-value"><?php echo $todayCheckouts; ?></div>
                            <small class="text-secondary d-block mt-2">Scheduled check-outs</small>
                        </div>
                    </div>

                    <div class="col-sm-6 col-xl-3">
                        <div class="stat-card stat-info">
                            <div class="stat-icon"><i class="fas fa-dollar-sign" aria-hidden="true"></i></div>
                            <div class="stat-label">Today's Revenue</div>
                            <div class="stat-value">$<?php echo number_format($todayRevenue, 2); ?></div>
                            <small class="text-secondary d-block mt-2">Recorded payments (USD)</small>
                        </div>
                    </div>
                </div>

                <div class="row g-4">
                    <!-- Recent Bookings -->
                    <div class="col-lg-8">
                        <div class="card h-100">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5>Recent Bookings</h5>
                                <?php if(hasAnyRole(['Admin', 'Manager', 'Receptionist'])): ?>
                                    <a href="modules/booking.php" class="small text-decoration-none fw-semibold" style="color: var(--brand-gold);">View all &rarr;</a>
                                <?php endif; ?>
                            </div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr><th>Booking #</th><th>Guest</th><th>Room</th><th>Check In</th><th>Status</th></tr>
                                        </thead>
                                        <tbody>
                                            <?php if (empty($recentBookings)): ?>
                                                <tr><td colspan="5" class="text-center text-secondary py-4">No bookings yet.</td></tr>
                                            <?php endif; ?>
                                            <?php
                                            $statusColors = ['confirmed' => 'success', 'pending' => 'warning', 'checked_in' => 'info', 'checked_out' => 'secondary', 'cancelled' => 'danger'];
                                            foreach ($recentBookings as $row):
                                                $badgeClass = $statusColors[$row['status']] ?? 'secondary';
                                            ?>
                                            <tr>
                                                <td class="fw-semibold"><?php echo htmlspecialchars($row['booking_no']); ?></td>
                                                <td><?php echo htmlspecialchars($row['full_name']); ?></td>
                                                <td><?php echo htmlspecialchars($row['room_number']); ?></td>
                                                <td><?php echo htmlspecialchars($row['check_in_date']); ?></td>
                                                <td><span class="badge bg-<?php echo $badgeClass; ?>"><?php echo htmlspecialchars(ucfirst(str_replace('_', ' ', $row['status']))); ?></span></td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Live Room Board -->
                    <div class="col-lg-4">
                        <div class="card h-100">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5>Room Board</h5>
                                <?php if(isManager()): ?>
                                    <a href="modules/rooms.php" class="small text-decoration-none fw-semibold" style="color: var(--brand-gold);">Manage</a>
                                <?php endif; ?>
                            </div>
                            <div class="card-body">
                                <div class="d-flex flex-wrap gap-3 small text-secondary mb-3 pb-2 border-bottom">
                                    <span><span class="room-dot dot-available"></span><?php echo $roomCounts['available']; ?> Open</span>
                                    <span><span class="room-dot dot-reserved"></span><?php echo $roomCounts['reserved']; ?> Reserved</span>
                                    <span><span class="room-dot dot-occupied"></span><?php echo $roomCounts['occupied']; ?> Occupied</span>
                                </div>
                                <div class="row g-2">
                                    <?php foreach ($roomList as $rm): ?>
                                    <div class="col-6">
                                        <div class="room-tile">
                                            <div>
                                                <div class="fw-semibold small">Rm <?php echo htmlspecialchars($rm['room_number']); ?></div>
                                                <div style="font-size: 0.72rem; color: var(--text-secondary);"><?php echo htmlspecialchars($rm['type_name']); ?></div>
                                            </div>
                                            <span class="room-dot dot-<?php echo htmlspecialchars($rm['status']); ?>" title="<?php echo htmlspecialchars(ucfirst($rm['status'])); ?>"></span>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/script.js"></script>
</body>
</html>
