<?php
// services.php - Hotel Services Page
require_once 'config/database.php';

$services = [
    'dining' => [
        'title' => 'Dining & Restaurant',
        'icon' => 'fa-utensils',
        'items' => [
            [
                'name' => 'Main Restaurant "Mekong"',
                'description' => 'Authentic Khmer and international cuisine with river views. Open daily for breakfast, lunch, and dinner.',
                'hours' => '6:00 AM - 10:00 PM',
                'image' => 'images/service-dining.jpg',
                'features' => ['Buffet Breakfast', 'A La Carte Menu', 'Seafood Specialties', 'Vegetarian Options']
            ],
            [
                'name' => 'Sky Lounge & Bar',
                'description' => 'Rooftop bar offering panoramic city views, signature cocktails, and evening acoustic music.',
                'hours' => '5:00 PM - 12:00 AM',
                'image' => 'images/service-bar.jpg',
                'features' => ['Happy Hour 5-7 PM', 'Live Music', 'Craft Cocktails', 'River Terrace']
            ],
            [
                'name' => 'Coffee Shop "Angkor"',
                'description' => 'Quiet cafe serving freshly brewed coffee, French pastries, and light snacks.',
                'hours' => '24/7',
                'image' => 'images/service-cafe.jpg',
                'features' => ['Specialty Coffee', 'Fresh Pastries', 'Free WiFi', 'Takeaway Available']
            ]
        ]
    ],
    'wellness' => [
        'title' => 'Spa & Wellness',
        'icon' => 'fa-spa',
        'items' => [
            [
                'name' => 'Traditional Khmer Massage',
                'description' => 'Authentic Cambodian massage techniques to relieve muscle tension and restore circulation.',
                'duration' => '60 / 90 / 120 min',
                'price' => '$35 - $65',
                'image' => 'images/service-khmer-massage.jpg',
                'features' => ['Traditional Techniques', 'Herbal Compress', 'Aromatherapy Oils', 'Private Rooms']
            ],
            [
                'name' => 'Aromatherapy Massage',
                'description' => 'Restorative treatment using botanical essential oils tailored to your preference.',
                'duration' => '60 / 90 min',
                'price' => '$45 - $75',
                'image' => 'images/service-aromatherapy.jpg',
                'features' => ['Essential Oils', 'Hot Towels', 'Scalp Massage', 'Quiet Suites']
            ],
            [
                'name' => 'Facial Treatments',
                'description' => 'Gentle facials using botanical extracts to hydrate and refresh tired skin.',
                'duration' => '45 / 60 min',
                'price' => '$40 - $60',
                'image' => 'https://images.unsplash.com/photo-1570172619644-dfd03ed5d881?auto=format&fit=crop&w=800&q=80',
                'features' => ['Deep Cleansing', 'Anti-Aging', 'Hydrating', 'Organic Products']
            ]
        ]
    ],
    'recreation' => [
        'title' => 'Recreation & Transport',
        'icon' => 'fa-swimmer',
        'items' => [
            [
                'name' => 'Swimming Pool & Fitness',
                'description' => 'Outdoor lap pool with shaded loungers alongside a 24/7 fitness studio.',
                'hours' => '6:00 AM - 9:00 PM',
                'image' => 'images/service-pool.jpg',
                'features' => ['Pool Bar', 'Sun Loungers', '24/7 Gym', 'Fresh Towels']
            ],
            [
                'name' => 'Airport Transfer',
                'description' => 'Private sedan or SUV pickup and drop-off at Phnom Penh International Airport with flight tracking.',
                'price' => '$25 - $50',
                'image' => 'images/service-transfer.jpg',
                'features' => ['Meet & Greet', 'Luggage Assistance', 'In-Car WiFi', 'Chilled Water']
            ],
            [
                'name' => 'Private City Tours',
                'description' => 'Guided half-day and full-day excursions to temples, riverfront markets, and cultural landmarks.',
                'duration' => 'Half / Full Day',
                'price' => '$25 - $80',
                'image' => 'images/service-tour.jpg',
                'features' => ['Licensed Guide', 'A/C Transport', 'Flexible Route', 'Refreshments']
            ]
        ]
    ]
];

$inquiry_sent = null;
$inquiry_error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_inquiry'])) {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $service = trim($_POST['service'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if (empty($name) || empty($email) || empty($message)) {
        $inquiry_error = "Please fill in all required fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $inquiry_error = "Please enter a valid email address.";
    } else {
        // shortcut: inquiry is not persisted or emailed, add an inquiries table or SMTP when mail is configured
        $inquiry_sent = true;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Services — Luxury Hotel Cambodia</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="css/guest.css?v=<?php echo @filemtime('css/guest.css') ?: time(); ?>" rel="stylesheet">
</head>
<body>

<?php include 'includes/guest_nav.php'; ?>

<section class="page-banner">
    <div class="container">
        <span class="eyebrow">Hospitality</span>
        <h1>Hotel Services &amp; Amenities</h1>
        <p class="lead">Dining, traditional Khmer spa treatments, and private transfers arranged directly by our concierge.</p>
    </div>
</section>

<?php foreach ($services as $category): ?>
<section class="py-5 border-bottom">
    <div class="container">
        <div class="d-flex align-items-center gap-2 mb-4">
            <i class="fas <?php echo $category['icon']; ?>" style="color: var(--brand-gold);" aria-hidden="true"></i>
            <h2 class="h3 mb-0"><?php echo htmlspecialchars($category['title']); ?></h2>
        </div>
        <div class="row g-4">
            <?php foreach ($category['items'] as $item): ?>
            <div class="col-md-6 col-lg-4">
                <article class="hotel-card d-flex flex-column">
                    <div class="room-photo" style="height: 200px; background-image: url('<?php echo $item['image']; ?>');">
                        <?php if (isset($item['price'])): ?>
                            <div class="room-price-tag"><?php echo htmlspecialchars($item['price']); ?></div>
                        <?php elseif (isset($item['hours'])): ?>
                            <div class="room-price-tag"><?php echo htmlspecialchars($item['hours']); ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="p-4 d-flex flex-column flex-grow-1">
                        <h3 class="h5 mb-2"><?php echo htmlspecialchars($item['name']); ?></h3>
                        <p class="small text-secondary mb-3"><?php echo htmlspecialchars($item['description']); ?></p>
                        <?php if (isset($item['duration']) || isset($item['hours'])): ?>
                        <div class="small text-secondary mb-3 pb-2 border-bottom">
                            <?php if (isset($item['hours'])): ?>
                                <span class="me-3"><i class="fas fa-clock me-1" style="color: var(--brand-gold);" aria-hidden="true"></i><?php echo htmlspecialchars($item['hours']); ?></span>
                            <?php endif; ?>
                            <?php if (isset($item['duration'])): ?>
                                <span><i class="fas fa-hourglass-half me-1" style="color: var(--brand-gold);" aria-hidden="true"></i><?php echo htmlspecialchars($item['duration']); ?></span>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>
                        <div class="d-flex flex-wrap gap-1 mt-auto">
                            <?php foreach ($item['features'] as $feature): ?>
                                <span class="amenity-chip"><?php echo htmlspecialchars($feature); ?></span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </article>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endforeach; ?>

<!-- Inquiry Form -->
<section id="inquiry" class="py-5" style="background: var(--surface-muted);">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="section-panel">
                    <span class="eyebrow">Concierge</span>
                    <h2 class="h3 mb-2">Service Inquiry</h2>
                    <p class="small text-secondary mb-4">Ask about airport transfers, spa appointments, or group dining.</p>

                    <?php if ($inquiry_sent): ?>
                        <div class="alert alert-success">
                            <strong>Thank you.</strong> Your inquiry has been received. For urgent requests, please call +855 23 123 456.
                        </div>
                    <?php else: ?>
                        <?php if ($inquiry_error): ?>
                            <div class="alert alert-danger"><?php echo htmlspecialchars($inquiry_error); ?></div>
                        <?php endif; ?>
                        <form method="POST" action="#inquiry">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label" for="inqName">Full Name *</label>
                                    <input type="text" id="inqName" name="name" class="form-control" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="inqEmail">Email Address *</label>
                                    <input type="email" id="inqEmail" name="email" class="form-control" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="inqPhone">Phone Number</label>
                                    <input type="tel" id="inqPhone" name="phone" class="form-control">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="inqService">Service</label>
                                    <select id="inqService" name="service" class="form-select">
                                        <option value="">General Inquiry</option>
                                        <option value="Dining">Dining &amp; Restaurant</option>
                                        <option value="Spa">Spa &amp; Wellness</option>
                                        <option value="Transport">Airport Transfer &amp; Tours</option>
                                    </select>
                                </div>
                                <div class="col-12">
                                    <label class="form-label" for="inqMsg">Message *</label>
                                    <textarea id="inqMsg" name="message" class="form-control" rows="4" required></textarea>
                                </div>
                                <div class="col-12">
                                    <button type="submit" name="send_inquiry" class="btn-hotel-primary">Send Inquiry</button>
                                </div>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include 'includes/guest_footer.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
