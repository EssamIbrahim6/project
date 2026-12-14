<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$property = null;
$images = [];
$amenities = [];
$isFavorited = false;
$propertyActiveBooking = null;
$userActiveBooking = null;

if ($id > 0) {
    try {
        $stmt = $pdo->prepare('SELECT * FROM properties WHERE id = ?');
        $stmt->execute([$id]);
        $property = $stmt->fetch();
        if ($property) {
            $stmt = $pdo->prepare('SELECT image_url, is_cover, sort_order FROM property_images WHERE property_id = ? ORDER BY sort_order ASC, id ASC');
            $stmt->execute([$id]);
            $images = $stmt->fetchAll();
            $stmt = $pdo->prepare('SELECT amenity FROM property_amenities WHERE property_id = ? ORDER BY amenity ASC');
            $stmt->execute([$id]);
            $amenities = $stmt->fetchAll();

            // Check if this property currently has an active booking
            $stmtPropB = $pdo->prepare("SELECT id, user_id, status, booking_date FROM bookings WHERE property_id = ? AND status IN ('pending', 'approved') LIMIT 1");
            $stmtPropB->execute([$id]);
            $propertyActiveBooking = $stmtPropB->fetch() ?: null;
        }

        // Favorite state and active booking state for current user
        if (is_logged_in() && $property) {
            $uid = (int)current_user_id();
            $stmt = $pdo->prepare('SELECT 1 FROM favorites WHERE user_id = ? AND property_id = ? LIMIT 1');
            $stmt->execute([$uid, $id]);
            $isFavorited = (bool) $stmt->fetchColumn();

            $stmtUserB = $pdo->prepare("SELECT b.id, b.property_id, b.status, b.booking_date, p.title AS property_title FROM bookings b JOIN properties p ON p.id = b.property_id WHERE b.user_id = ? AND b.status IN ('pending', 'approved') LIMIT 1");
            $stmtUserB->execute([$uid]);
            $userActiveBooking = $stmtUserB->fetch() ?: null;
        }
    } catch (Exception $e) {
        $property = null;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo e(generate_csrf_token()); ?>">
    <title><?php echo $property ? e($property['title']) . ' - Relocate' : 'Property Not Found - Relocate'; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&family=Yellowtail&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="bg-light">

    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg fixed-top bg-white shadow-sm">
        <div class="container">
            <a class="navbar-brand" href="index.php">Relocate</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse justify-content-end" id="navbarNav">
                <ul class="navbar-nav align-items-center">
                    <li class="nav-item"><a class="nav-link" href="index.php">Home</a></li>
                    <li class="nav-item"><a class="nav-link" href="search.php">Search</a></li>
   
                    <?php if (is_logged_in()): ?>
                        <li class="nav-item"><a class="nav-link" href="favorites.php">Favorites</a></li>
                        <li class="nav-item"><a class="nav-link" href="profile.php">Profile</a></li>
                        <?php if (is_admin($pdo)): ?>
                            <li class="nav-item"><a class="nav-link fw-semibold text-primary" href="admin.php"><i class="fa-solid fa-shield-halved me-1"></i>Admin</a></li>
                        <?php endif; ?>
                        <li class="nav-item ms-lg-3"><a class="btn btn-outline-danger rounded-pill px-4" href="logout.php">Logout</a></li>
                    <?php else: ?>
                        <li class="nav-item ms-lg-3">
                            <a class="btn btn-outline-primary rounded-pill px-4 me-2" href="login.php">Login</a>
                            <a class="btn btn-primary rounded-pill px-4" href="signup.php">Sign Up</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Flash messages -->
    <div class="container mt-5 pt-4">
        <?php if (!empty($_SESSION['flash_success'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="fa-solid fa-circle-check me-2"></i><?php echo e($_SESSION['flash_success']); unset($_SESSION['flash_success']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        <?php if (!empty($_SESSION['flash_error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="fa-solid fa-circle-exclamation me-2"></i><?php echo e($_SESSION['flash_error']); unset($_SESSION['flash_error']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
    </div>

    <?php if (!$property): ?>
        <section class="mt-4 pb-5">
            <div class="container">
                <div class="card border-0 shadow-sm rounded-4 p-5 text-center bg-white">
                    <div class="avatar-icon bg-light text-warning rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center" style="width: 72px; height: 72px; font-size: 2rem;">
                        <i class="fa-solid fa-triangle-exclamation"></i>
                    </div>
                    <h3 class="fw-bold mb-2">Property Not Found</h3>
                    <p class="text-muted mb-4">The property listing you are looking for may have been removed or is temporarily unavailable.</p>
                    <div>
                        <a href="index.php" class="btn btn-primary rounded-pill px-4 py-2 me-2">Return Home</a>
                        <a href="search.php" class="btn btn-outline-secondary rounded-pill px-4 py-2">Search Properties</a>
                    </div>
                </div>
            </div>
        </section>
    <?php else: ?>
        <?php
            $cover = estate_image_path($property['image_url']);
            $priceLabel = ($property['price_period'] === 'monthly') ? ('$' . number_format($property['price']) . '/mo') : ('$' . number_format($property['price']));
            $fullAddress = $property['location'];
        ?>

        <!-- Property Gallery -->
        <section class="pb-3">
            <div class="container">
                <div class="row g-3">
                    <div class="col-md-<?php echo empty($images) ? '12' : '8'; ?>">
                        <?php if ($cover !== ''): ?>
                            <img src="<?php echo e($cover); ?>" class="img-fluid rounded-4 w-100 object-fit-cover shadow-sm" style="height: 480px;" alt="<?php echo e($property['title']); ?>">
                        <?php else: ?>
                            <div class="rounded-4 w-100 bg-white border shadow-sm d-flex flex-column align-items-center justify-content-center text-muted" style="height: 480px;">
                                <i class="fa-regular fa-image fa-3x mb-2"></i>
                                <span>No image uploaded yet</span>
                            </div>
                        <?php endif; ?>
                    </div>
                    <?php if (!empty($images)): ?>
                        <div class="col-md-4 d-none d-md-flex flex-column gap-3">
                            <?php 
                            $galleryCount = 0;
                            foreach ($images as $img): 
                                if (!empty($img['is_cover'])) continue;
                                if ($galleryCount >= 2) break;
                                $gallerySrc = estate_image_path($img['image_url']);
                                if ($gallerySrc === '') continue;
                                $galleryCount++;
                            ?>
                                <img src="<?php echo e($gallerySrc); ?>" class="img-fluid rounded-4 w-100 object-fit-cover shadow-sm flex-fill" style="height: 232px;" alt="Gallery photo">
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <!-- Details Content -->
        <section class="py-4">
            <div class="container">
                <div class="row g-5">
                    <!-- Main column -->
                    <div class="col-lg-8">
                        <div class="d-flex flex-wrap justify-content-between align-items-start mb-4 gap-3">
                            <div>
                                <div class="d-flex flex-wrap gap-2 align-items-center mb-2">
                                    <span class="badge <?php echo ($property['status'] === 'For Rent') ? 'bg-warning text-dark' : 'bg-primary text-dark'; ?> px-3 py-2 rounded-pill">
                                        <?php echo e($property['status']); ?>
                                    </span>
                                    <?php if ($property['featured']): ?>
                                        <span class="badge bg-dark text-white px-3 py-2 rounded-pill">Featured</span>
                                    <?php endif; ?>
                                    <?php if (!$property['is_available']): ?>
                                        <span class="badge bg-secondary px-3 py-2 rounded-pill">Unavailable</span>
                                    <?php endif; ?>

                                    <!-- Favorite Button: Interactive Pill -->
                                    <button type="button" 
                                            class="btn-favorite-detail favorite-btn <?php echo $isFavorited ? 'is-favorited' : ''; ?>" 
                                            data-property-id="<?php echo (int)$id; ?>" 
                                            data-favorited="<?php echo $isFavorited ? '1' : '0'; ?>"
                                            aria-label="<?php echo $isFavorited ? 'Remove from favorites' : 'Add to favorites'; ?>" 
                                            title="<?php echo $isFavorited ? 'Remove from favorites' : 'Add to favorites'; ?>">
                                        <i class="<?php echo $isFavorited ? 'fa-solid fa-heart text-danger' : 'fa-regular fa-heart'; ?> me-2"></i>
                                        <span class="fav-label"><?php echo $isFavorited ? 'Saved to Favorites' : 'Save to Favorites'; ?></span>
                                    </button>
                                </div>
                                <h1 class="fw-bold mb-2 text-dark fs-2"><?php echo e($property['title']); ?></h1>
                                <p class="text-muted mb-0">
                                    <i class="fa-solid fa-location-dot text-primary me-2"></i><?php echo e($fullAddress); ?>
                                </p>
                            </div>
                            <div class="text-lg-end">
                                <div class="fw-bold text-primary display-6"><?php echo e($priceLabel); ?></div>
                                <span class="text-muted small"><?php echo ($property['price_period'] === 'monthly') ? 'Estimated monthly rent' : 'Total sale price'; ?></span>
                            </div>
                        </div>

                        <!-- Highlights Ribbon -->
                        <div class="d-flex gap-3 p-4 bg-white rounded-4 shadow-sm mb-5 justify-content-around text-center border">
                            <div>
                                <i class="fa-solid fa-bed fs-4 text-primary mb-2"></i>
                                <h5 class="fw-bold mb-0 text-dark"><?php echo (int)$property['beds']; ?></h5>
                                <span class="text-muted small">Beds</span>
                            </div>
                            <div class="vr my-auto" style="height: 40px; opacity: 0.15;"></div>
                            <div>
                                <i class="fa-solid fa-bath fs-4 text-primary mb-2"></i>
                                <h5 class="fw-bold mb-0 text-dark"><?php echo (int)$property['baths']; ?></h5>
                                <span class="text-muted small">Baths</span>
                            </div>
                            <div class="vr my-auto" style="height: 40px; opacity: 0.15;"></div>
                            <div>
                                <i class="fa-solid fa-vector-square fs-4 text-primary mb-2"></i>
                                <h5 class="fw-bold mb-0 text-dark"><?php echo number_format($property['sqft']); ?></h5>
                                <span class="text-muted small">Sq Ft</span>
                            </div>
                            <div class="vr my-auto" style="height: 40px; opacity: 0.15;"></div>
                            <div>
                                <i class="fa-solid fa-house fs-4 text-primary mb-2"></i>
                                <h5 class="fw-bold mb-0 text-dark"><?php echo e($property['property_type']); ?></h5>
                                <span class="text-muted small">Type</span>
                            </div>
                            <?php if ($property['is_furnished']): ?>
                                <div class="vr my-auto" style="height: 40px; opacity: 0.15;"></div>
                                <div>
                                    <i class="fa-solid fa-couch fs-4 text-primary mb-2"></i>
                                    <h5 class="fw-bold mb-0 text-dark">Furnished</h5>
                                    <span class="text-muted small">Interior</span>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Description -->
                        <div class="card border-0 shadow-sm rounded-4 p-4 mb-4 bg-white">
                            <h4 class="fw-bold mb-3 text-dark">About This Home</h4>
                            <p class="text-muted mb-0 lh-lg" style="white-space: pre-line;"><?php echo e($property['description'] ?: 'No detailed description provided for this property yet.'); ?></p>
                        </div>

                        <!-- Features & Amenities -->
                        <?php if (!empty($amenities)): ?>
                            <div class="card border-0 shadow-sm rounded-4 p-4 mb-4 bg-white">
                                <h4 class="fw-bold mb-3 text-dark">Features & Amenities</h4>
                                <div class="row g-3">
                                    <?php foreach ($amenities as $amenity): ?>
                                        <div class="col-md-4 col-6">
                                            <div class="d-flex align-items-center p-2 rounded-3 bg-light">
                                                <i class="fa-solid fa-circle-check text-primary me-2"></i>
                                                <span class="text-dark small fw-medium"><?php echo e(ucfirst($amenity['amenity'])); ?></span>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <!-- Virtual Tour Link -->
                        <?php if (!empty($property['virtual_tour_url'])): ?>
                            <div class="card border-0 shadow-sm rounded-4 p-4 mb-4 bg-white text-center">
                                <h5 class="fw-bold mb-2">Interactive 3D Virtual Tour</h5>
                                <p class="text-muted small mb-3">Explore every room from the comfort of your screen.</p>
                                <div>
                                    <a href="<?php echo e($property['virtual_tour_url']); ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline-primary rounded-pill px-4 py-2">
                                        <i class="fa-solid fa-vr-cardboard me-2"></i>Launch Virtual Tour
                                    </a>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Sidebar: Premium Tour Booking Card -->
                    <div class="col-lg-4">
                        <div class="card booking-card border-0 shadow-sm rounded-4 sticky-top bg-white" style="top: 100px;">
                            <div class="card-header bg-white border-0 pt-4 px-4 pb-2">
                                <div class="d-flex align-items-center justify-content-between mb-2">
                                    <span class="badge bg-primary text-dark px-3 py-2 rounded-pill fw-semibold">
                                        <i class="fa-regular fa-calendar-check me-1"></i> Private Tour
                                    </span>
                                    <span class="text-success small fw-semibold">
                                        <i class="fa-solid fa-circle-check me-1"></i> Free Booking
                                    </span>
                                </div>
                                <h4 class="fw-bold mb-1 text-dark">Schedule a Tour</h4>
                                <p class="text-muted small mb-0">Choose your preferred date for a private walkthrough.</p>
                            </div>

                            <!-- Mini Property Recap in Form Card -->
                            <div class="px-4 py-2" >
                                <div class="p-3 rounded-3 bg-light border d-flex align-items-center gap-3">
                                    <?php if ($cover !== ''): ?>
                                        <img src="<?php echo e($cover); ?>" class="rounded-3 object-fit-cover flex-shrink-0" style="width: 56px; height: 56px;" alt="Property thumbnail">
                                    <?php else: ?>
                                        <div class="rounded-3 bg-white border d-flex align-items-center justify-content-center text-muted flex-shrink-0" style="width: 56px; height: 56px;">
                                            <i class="fa-regular fa-image"></i>
                                        </div>
                                    <?php endif; ?>
                                   <div class="flex-grow-1 min-w-0">
    <div class="fw-bold text-dark small text-break">
        <?php echo e($property['title']); ?>
    </div>

    <div class="text-muted small text-break">
        <i class="fa-solid fa-location-dot me-1 text-primary"></i>
        <?php echo e($property['location']); ?>
    </div>

    <div class="fw-bold text-primary small mt-1">
        <?php echo e($priceLabel); ?>
    </div>
</div>
                                </div>
                            </div>

                            <div class="card-body p-4 pt-2">
                                <?php if (!is_logged_in()): ?>
                                    <div class="text-center py-4 px-2">
                                        <div class="avatar-icon bg-light text-primary rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center" style="width: 60px; height: 60px; font-size: 1.5rem;">
                                            <i class="fa-solid fa-lock"></i>
                                        </div>
                                        <h5 class="fw-bold mb-2">Sign in to Schedule</h5>
                                        <p class="text-muted small mb-4">Please log in to your account to select a date and book your private tour.</p>
                                        <a href="login.php?redirect=<?php echo urlencode('details.php?id=' . (int)$property['id']); ?>" class="btn btn-primary w-100 rounded-pill py-2 fw-semibold mb-2 shadow-sm">
                                            <i class="fa-solid fa-arrow-right-to-bracket me-2"></i>Log In to Continue
                                        </a>
                                        <div class="small text-muted">Don't have an account? <a href="signup.php" class="text-primary fw-semibold">Sign Up</a></div>
                                    </div>
                                <?php elseif ((int)$property['is_available'] !== 1): ?>
                                    <div class="text-center py-4 px-2">
                                        <div class="avatar-icon bg-light text-secondary rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center" style="width: 60px; height: 60px; font-size: 1.5rem;">
                                            <i class="fa-solid fa-ban"></i>
                                        </div>
                                        <h5 class="fw-bold mb-2">Currently Unavailable</h5>
                                        <p class="text-muted small mb-4">This property is no longer available for new tour bookings.</p>
                                        <a href="search.php" class="btn btn-outline-primary w-100 rounded-pill py-2 fw-semibold">Browse Available Homes</a>
                                    </div>
                                <?php elseif ($userActiveBooking && (int)$userActiveBooking['property_id'] === (int)$property['id']): ?>
                                    <div class="text-center py-4 px-2">
                                        <div class="avatar-icon bg-light text-success rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center" style="width: 60px; height: 60px; font-size: 1.5rem;">
                                            <i class="fa-solid fa-calendar-check"></i>
                                        </div>
                                        <h5 class="fw-bold mb-2">Tour Already Requested</h5>
                                        <p class="text-muted small mb-3">
                                            You have a <strong class="text-dark"><?php echo e(ucfirst($userActiveBooking['status'])); ?></strong> booking for this property on <strong><?php echo e($userActiveBooking['booking_date']); ?></strong>.
                                        </p>
                                        <a href="profile.php?tab=tours" class="btn btn-primary w-100 rounded-pill py-2 fw-semibold mb-2">Manage in My Bookings</a>
                                    </div>
                                <?php elseif ($userActiveBooking): ?>
                                    <div class="text-center py-4 px-2">
                                        <div class="avatar-icon bg-light text-warning rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center" style="width: 60px; height: 60px; font-size: 1.5rem;">
                                            <i class="fa-solid fa-clock"></i>
                                        </div>
                                        <h5 class="fw-bold mb-2">Active Booking Exists</h5>
                                        <p class="text-muted small mb-3">
                                            You already have a <strong><?php echo e(ucfirst($userActiveBooking['status'])); ?></strong> booking for <strong><?php echo e($userActiveBooking['property_title']); ?></strong>. Only one active booking is allowed at a time.
                                        </p>
                                        <a href="profile.php?tab=tours" class="btn btn-outline-primary w-100 rounded-pill py-2 fw-semibold">View My Bookings</a>
                                    </div>
                                <?php elseif ($propertyActiveBooking): ?>
                                    <div class="text-center py-4 px-2">
                                        <div class="avatar-icon bg-light text-warning rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center" style="width: 60px; height: 60px; font-size: 1.5rem;">
                                            <i class="fa-solid fa-house-lock"></i>
                                        </div>
                                        <h5 class="fw-bold mb-2">Property Reserved</h5>
                                        <p class="text-muted small mb-4">This property currently has an active booking and cannot accept additional reservations right now.</p>
                                        <a href="search.php" class="btn btn-outline-primary w-100 rounded-pill py-2 fw-semibold">Explore Other Homes</a>
                                    </div>
                                <?php else: ?>
                                    <?php 
                                        $todayStr = date('Y-m-d');
                                        $savedOldDate = $_SESSION['old_booking_date'] ?? $todayStr;
                                        $savedOldMsg = $_SESSION['old_message'] ?? '';
                                        $hasDateError = !empty($_SESSION['booking_date_error']);
                                        $dateErrorMsg = $_SESSION['booking_date_error'] ?? '';
                                        unset($_SESSION['booking_date_error'], $_SESSION['old_booking_date'], $_SESSION['old_message']);
                                    ?>
                                    <form id="bookingForm" action="booking.php" method="post" novalidate>
                                        <?php csrf_field(); ?>
                                        <input type="hidden" name="property_id" value="<?php echo (int)$property['id']; ?>">
                                        <input type="hidden" name="return_url" value="details.php?id=<?php echo (int)$property['id']; ?>">

                                        <!-- Date Field with Validation -->
                                        <div class="mb-3">
                                            <label for="booking_date" class="form-label d-flex justify-content-between align-items-center mb-1">
                                                <span><i class="fa-regular fa-calendar me-1 text-primary"></i> Tour Date <span class="text-danger">*</span></span>
                                                <span class="text-muted fw-normal" style="font-size: 0.75rem;">Today or later</span>
                                            </label>
                                            <input type="date" 
                                                   id="booking_date" 
                                                   name="booking_date" 
                                                   class="form-control <?php echo $hasDateError ? 'is-invalid' : ''; ?>" 
                                                   min="<?php echo $todayStr; ?>" 
                                                   value="<?php echo e($savedOldDate); ?>" 
                                                   required 
                                                   aria-describedby="bookingDateFeedback bookingDateHelp">
                                            <div id="bookingDateFeedback" class="invalid-feedback fw-semibold" aria-live="polite">
                                                <?php echo $hasDateError ? e($dateErrorMsg) : 'Please select today or a future date.'; ?>
                                            </div>
                                            <div id="bookingDateHelp" class="form-text text-muted small mt-1">
                                                <i class="fa-solid fa-circle-info me-1"></i> Tours available 7 days a week, 9:00 AM – 6:00 PM.
                                            </div>
                                        </div>

                                        <!-- Message Field -->
                                        <div class="mb-4">
                                            <label for="booking_message" class="form-label mb-1">
                                                <i class="fa-regular fa-message me-1 text-primary"></i> Message or Notes <span class="text-muted fw-normal">(Optional)</span>
                                            </label>
                                            <textarea id="booking_message" 
                                                      name="message" 
                                                      class="form-control" 
                                                      rows="3" 
                                                      placeholder="Preferred time of day, questions for the agent..."><?php echo e($savedOldMsg); ?></textarea>
                                        </div>

                                        <!-- Submit Button with Double-Submit Prevention -->
                                        <button type="submit" id="bookingSubmitBtn" class="btn btn-primary w-100 rounded-pill py-3 fw-bold shadow-sm d-flex align-items-center justify-content-center">
                                            <i class="fa-solid fa-calendar-plus me-2"></i>
                                            <span id="bookingBtnText">Schedule Tour</span>
                                        </button>
                                    </form>
                                <?php endif; ?>

                                <div class="border-top pt-3 mt-3 text-center">
                                    <span class="text-muted small">Have questions about this home?</span>
                                    <h6 class="fw-bold text-dark mt-1 mb-0">
                                        <i class="fa-solid fa-phone text-primary me-2"></i>+1 234 567 890
                                    </h6>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <!-- Toast Notification Container -->
    <div class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index: 1090;">
        <div id="relocateToast" class="toast align-items-center border-0 shadow-lg text-white bg-dark" role="alert" aria-live="polite" aria-atomic="true">
            <div class="d-flex align-items-center">
                <div id="toastMessage" class="toast-body py-3 px-4"></div>
                <button type="button" class="btn-close btn-close-white me-3 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
        </div>
    </div>

    <!-- Hidden CSRF reference -->
    <span style="display:none"><?php csrf_field(); ?></span>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        window.Relocate = {
            isLoggedIn: <?php echo is_logged_in() ? 'true' : 'false'; ?>,
            userId: <?php echo is_logged_in() ? (int)current_user_id() : 'null'; ?>,
            csrfToken: document.querySelector('meta[name="csrf-token"]')?.content || document.querySelector('input[name="csrf_token"]')?.value || ''
        };
    </script>
    <script src="js/favorites.js"></script>

    <!-- Client-side Booking Date Validation & Form Processing -->
    <script>
        (function() {
            const bookingForm = document.getElementById('bookingForm');
            if (!bookingForm) return;

            const dateInput = document.getElementById('booking_date');
            const feedbackEl = document.getElementById('bookingDateFeedback');
            const submitBtn = document.getElementById('bookingSubmitBtn');
            const btnText = document.getElementById('bookingBtnText');

            // Get local date YYYY-MM-DD
            function getTodayStr() {
                const now = new Date();
                const y = now.getFullYear();
                const m = String(now.getMonth() + 1).padStart(2, '0');
                const d = String(now.getDate()).padStart(2, '0');
                return `${y}-${m}-${d}`;
            }

            function validateBookingDate() {
                if (!dateInput) return true;
                const val = dateInput.value.trim();
                const todayStr = dateInput.getAttribute('min') || getTodayStr();

                if (!val) {
                    showDateError('Please select a booking date.');
                    return false;
                }

                // Check calendar date validity
                const parts = val.split('-');
                if (parts.length !== 3) {
                    showDateError('Please enter a valid date in YYYY-MM-DD format.');
                    return false;
                }

                const yr = parseInt(parts[0], 10);
                const mo = parseInt(parts[1], 10) - 1;
                const dy = parseInt(parts[2], 10);
                const testDate = new Date(yr, mo, dy);
                if (testDate.getFullYear() !== yr || testDate.getMonth() !== mo || testDate.getDate() !== dy) {
                    showDateError('Please select a valid calendar date.');
                    return false;
                }

                // Reject past dates: Date must not be earlier than today's date
                if (val < todayStr) {
                    showDateError('Please select today or a future date.');
                    return false;
                }

                // Valid! Clear any error
                clearDateError();
                return true;
            }

            function showDateError(message) {
                dateInput.classList.add('is-invalid');
                if (feedbackEl) {
                    feedbackEl.textContent = message;
                }
            }

            function clearDateError() {
                dateInput.classList.remove('is-invalid');
                if (feedbackEl) {
                    feedbackEl.textContent = '';
                }
            }

            // Real-time validation on user input / date picker change
            dateInput.addEventListener('change', validateBookingDate);
            dateInput.addEventListener('input', function() {
                if (dateInput.classList.contains('is-invalid')) {
                    validateBookingDate();
                }
            });

            // On submit: validate and prevent double submission
            bookingForm.addEventListener('submit', function(e) {
                if (!validateBookingDate()) {
                    e.preventDefault();
                    dateInput.focus();
                    return false;
                }

                // Prevent double submission
                submitBtn.disabled = true;
                submitBtn.classList.add('disabled');
                if (btnText) {
                    btnText.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Scheduling Tour...';
                }
            });
        })();
    </script>
</body>
</html>
