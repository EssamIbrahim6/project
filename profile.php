<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_login();

$user_id = (int)current_user_id();

// Get user info
$stmt = $pdo->prepare('SELECT first_name, last_name, email FROM users WHERE id = ?');
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// Get favorites
$favorites = [];
try {
    $stmt = $pdo->prepare('
        SELECT p.*, f.created_at AS saved_at 
        FROM favorites f 
        JOIN properties p ON p.id = f.property_id 
        WHERE f.user_id = ? 
        ORDER BY f.created_at DESC
    ');
    $stmt->execute([$user_id]);
    $favorites = $stmt->fetchAll();
} catch (Exception $e) {
    $favorites = [];
}

// Get bookings
$bookings = [];
try {
    $stmt = $pdo->prepare('
        SELECT b.id, b.booking_date, b.message, b.status, b.created_at, p.id AS property_id, p.title, p.location, p.price, p.price_period, p.image_url 
        FROM bookings b 
        JOIN properties p ON p.id = b.property_id 
        WHERE b.user_id = ? 
        ORDER BY b.created_at DESC
    ');
    $stmt->execute([$user_id]);
    $bookings = $stmt->fetchAll();
} catch (Exception $e) {
    $bookings = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo e(generate_csrf_token()); ?>">
    <title>Relocate - My Profile</title>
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
                  
                    <li class="nav-item"><a class="nav-link" href="favorites.php">Favorites <span class="badge bg-primary ms-1" id="navFavoritesCount"><?php echo count($favorites); ?></span></a></li>
                    <li class="nav-item"><a class="nav-link active" href="profile.php">Profile</a></li>
                    <?php if (is_admin($pdo)): ?>
                        <li class="nav-item"><a class="nav-link fw-semibold text-primary" href="admin.php"><i class="fa-solid fa-shield-halved me-1"></i>Admin</a></li>
                    <?php endif; ?>
                    <li class="nav-item ms-lg-3"><a class="btn btn-outline-danger rounded-pill px-4" href="logout.php">Logout</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Profile Section -->
    <section class="mt-5 pt-5 pb-5">
        <div class="container pt-4">
            <!-- Flash messages -->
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

            <div class="row g-4">
                <!-- Sidebar Profile Card -->
                <div class="col-lg-4">
                    <div class="card border-0 shadow-sm rounded-4 text-center p-4 bg-white sticky-top" style="top: 90px;">
                        <div class="position-relative d-inline-block mx-auto mb-3">
                            <?php $full = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')); ?>
                            <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($full ?: 'User'); ?>&background=16c8b9&color=073b3a&size=140&bold=true" class="rounded-circle shadow-sm border border-3 border-white" alt="Profile Picture">
                        </div>
                        <h4 class="fw-bold mb-1 text-dark"><?php echo e($full ?: 'Valued Client'); ?></h4>
                        <p class="text-muted small mb-3"><?php echo e($user['email'] ?? ''); ?></p>
                        
                        <div class="d-flex justify-content-center gap-3 p-3 bg-light rounded-3 mb-3">
                            <div>
                                <div class="fw-bold text-dark fs-5" id="profileFavoritesCount"><?php echo count($favorites); ?></div>
                                <div class="text-muted small">Saved Homes</div>
                            </div>
                            <div class="vr my-auto" style="height: 30px; opacity: 0.15;"></div>
                            <div>
                                <div class="fw-bold text-dark fs-5"><?php echo count($bookings); ?></div>
                                <div class="text-muted small">Tour Bookings</div>
                            </div>
                        </div>

                        <a href="search.php" class="btn btn-outline-primary rounded-pill w-100 py-2 fw-semibold">
                            <i class="fa-solid fa-magnifying-glass me-2"></i>Browse Homes
                        </a>
                    </div>
                </div>

                <!-- Main Content Tabs -->
                <div class="col-lg-8">
                    <?php $activeTab = (($_GET['tab'] ?? '') === 'tours') ? 'tours' : 'saved'; ?>
                    <ul class="nav nav-pills mb-4 gap-2" id="profileTabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link <?php echo $activeTab === 'saved' ? 'active' : ''; ?> rounded-pill px-4 py-2" data-bs-toggle="pill" data-bs-target="#saved" type="button">
                                <i class="fa-solid fa-heart me-1 text-danger"></i> Favorites 
                                <span class="badge bg-primary text-dark ms-1"><?php echo count($favorites); ?></span>
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link <?php echo $activeTab === 'tours' ? 'active' : ''; ?> rounded-pill px-4 py-2" data-bs-toggle="pill" data-bs-target="#tours" type="button">
                                <i class="fa-regular fa-calendar-check me-1"></i> My Bookings 
                                <span class="badge bg-secondary ms-1"><?php echo count($bookings); ?></span>
                            </button>
                        </li>
                    </ul>

                    <div class="tab-content" id="profileTabsContent">
                        <!-- Favorites Tab -->
                        <div class="tab-pane fade <?php echo $activeTab === 'saved' ? 'show active' : ''; ?>" id="saved" role="tabpanel">
                            <div class="row g-4" id="favoritesContainer">
                                <?php if (empty($favorites)): ?>
                                    <div class="col-12" id="favoritesEmptyState">
                                        <div class="text-center py-5 px-3 bg-white rounded-4 border shadow-sm">
                                            <div class="avatar-icon bg-light text-muted rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center" style="width: 72px; height: 72px; font-size: 1.8rem;">
                                                <i class="fa-regular fa-heart"></i>
                                            </div>
                                            <h4 class="fw-bold mb-2 text-dark">No favorites yet</h4>
                                            <p class="text-muted mx-auto mb-4" style="max-width: 440px;">
                                                You haven't added any properties to your favorites. Explore properties and click the heart icon to save them.
                                            </p>
                                            <a href="search.php" class="btn btn-primary rounded-pill px-4 py-2 fw-semibold">
                                                Find Properties
                                            </a>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <?php foreach ($favorites as $prop): ?>
                                        <div class="col-md-6 property-card-col" id="fav-card-<?php echo (int)$prop['id']; ?>">
                                            <div class="card property-card h-100 border-0 shadow-sm rounded-4 overflow-hidden position-relative bg-white">
                                                <div class="position-relative overflow-hidden">
                                                    <?php $img = estate_image_path($prop['image_url']); ?>
                                                    <?php if ($img !== ''): ?>
                                                        <img src="<?php echo e($img); ?>" class="card-img-top property-img" style="height: 200px; object-fit: cover;" alt="<?php echo e($prop['title']); ?>">
                                                    <?php else: ?>
                                                        <div class="card-img-top property-img bg-light d-flex align-items-center justify-content-center text-muted" style="height: 200px;">
                                                            <i class="fa-regular fa-image fa-2x"></i>
                                                        </div>
                                                    <?php endif; ?>
                                                    
                                                    <!-- Badges: Top-Left -->
                                                    <span class="badge <?php echo ($prop['status'] === 'For Rent') ? 'bg-warning text-dark' : 'bg-primary text-dark'; ?> position-absolute top-0 start-0 m-3 px-3 py-2 rounded-pill shadow-sm z-1">
                                                        <?php echo e($prop['status']); ?>
                                                    </span>

                                                    <!-- Favorite Button: Top-Right -->
                                                    <button type="button" 
                                                            class="favorite-btn btn-favorite is-favorited position-absolute top-0 end-0 m-3 z-2" 
                                                            data-property-id="<?php echo (int)$prop['id']; ?>" 
                                                            data-favorited="1" 
                                                            aria-label="Remove from favorites" 
                                                            title="Remove from favorites">
                                                        <i class="fa-solid fa-heart text-danger"></i>
                                                    </button>
                                                </div>
                                                <div class="card-body p-4 d-flex flex-column">
                                                    <h5 class="card-title fw-bold mb-1">
                                                        <a href="details.php?id=<?php echo (int)$prop['id']; ?>" class="text-decoration-none text-dark hover-teal">
                                                            <?php echo e($prop['title']); ?>
                                                        </a>
                                                    </h5>
                                                    <p class="text-muted small mb-2"><i class="fa-solid fa-location-dot text-primary me-2"></i><?php echo e($prop['location']); ?></p>
                                                    <h6 class="fw-bold text-primary mb-3">
                                                        <?php if ($prop['status'] === 'For Rent'): ?>
                                                            $<?php echo number_format($prop['price']); ?>/mo
                                                        <?php else: ?>
                                                            $<?php echo number_format($prop['price']); ?>
                                                        <?php endif; ?>
                                                    </h6>
                                                    <div class="mt-auto pt-2 border-top d-flex gap-2">
                                                        <a href="details.php?id=<?php echo (int)$prop['id']; ?>" class="btn btn-sm btn-primary rounded-pill flex-grow-1 py-2 fw-semibold">
                                                            View Details
                                                        </a>
                                                        <form action="favorites.php" method="post" class="d-inline">
                                                            <?php csrf_field(); ?>
                                                            <input type="hidden" name="action" value="remove">
                                                            <input type="hidden" name="property_id" value="<?php echo (int)$prop['id']; ?>">
                                                            <input type="hidden" name="return_url" value="profile.php">
                                                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3 py-2" title="Remove">
                                                                <i class="fa-solid fa-trash-can"></i>
                                                            </button>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Tours Tab -->
                        <div class="tab-pane fade <?php echo $activeTab === 'tours' ? 'show active' : ''; ?>" id="tours" role="tabpanel">
                            <div class="card border-0 shadow-sm rounded-4 p-0 overflow-hidden bg-white">
                                <div class="list-group list-group-flush">
                                    <?php if (empty($bookings)): ?>
                                        <div class="p-5 text-center">
                                            <div class="avatar-icon bg-light text-muted rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center" style="width: 72px; height: 72px; font-size: 1.8rem;">
                                                <i class="fa-regular fa-calendar"></i>
                                            </div>
                                            <h4 class="fw-bold mb-2 text-dark">No tours scheduled yet</h4>
                                            <p class="text-muted mx-auto mb-4" style="max-width: 440px;">
                                                When you book a private walkthrough for any property, you can track its status and schedule right here.
                                            </p>
                                            <a href="search.php" class="btn btn-primary rounded-pill px-4 py-2 fw-semibold">
                                                Schedule a Tour
                                            </a>
                                        </div>
                                    <?php else: ?>
                                        <?php foreach ($bookings as $b): ?>
                                            <?php 
                                                $bImg = estate_image_path($b['image_url']);
                                                $statusClass = 'secondary';
                                                $statusIcon = 'circle-info';
                                                if ($b['status'] === 'pending') {
                                                    $statusClass = 'warning text-dark';
                                                    $statusIcon = 'clock';
                                                } elseif ($b['status'] === 'approved') {
                                                    $statusClass = 'success';
                                                    $statusIcon = 'circle-check';
                                                } elseif ($b['status'] === 'rejected') {
                                                    $statusClass = 'danger';
                                                    $statusIcon = 'circle-xmark';
                                                } elseif ($b['status'] === 'cancelled') {
                                                    $statusClass = 'secondary';
                                                    $statusIcon = 'ban';
                                                }
                                                // Pretty date formatting
                                                $dateObj = DateTime::createFromFormat('Y-m-d', $b['booking_date']);
                                                $prettyDate = $dateObj ? $dateObj->format('l, F j, Y') : $b['booking_date'];
                                            ?>
                                            <div class="list-group-item p-4 d-flex flex-column flex-md-row align-items-start align-items-md-center gap-4">
                                                <a href="details.php?id=<?php echo (int)$b['property_id']; ?>" class="flex-shrink-0">
                                                    <?php if ($bImg !== ''): ?>
                                                        <img src="<?php echo e($bImg); ?>" class="rounded-4 object-fit-cover shadow-sm" style="width: 100px; height: 100px;" alt="<?php echo e($b['title']); ?>">
                                                    <?php else: ?>
                                                        <div class="rounded-4 bg-light border d-flex align-items-center justify-content-center text-muted shadow-sm" style="width: 100px; height: 100px;">
                                                            <i class="fa-regular fa-image fa-lg"></i>
                                                        </div>
                                                    <?php endif; ?>
                                                </a>
                                                <div class="flex-grow-1">
                                                    <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                                        <span class="badge bg-<?php echo $statusClass; ?> px-3 py-1 rounded-pill">
                                                            <i class="fa-solid fa-<?php echo $statusIcon; ?> me-1"></i><?php echo ucfirst(e($b['status'])); ?>
                                                        </span>
                                                        <span class="text-muted small">
                                                            Booked on <?php echo date('M j, Y', strtotime($b['created_at'])); ?>
                                                        </span>
                                                    </div>
                                                    <h5 class="fw-bold mb-1">
                                                        <a href="details.php?id=<?php echo (int)$b['property_id']; ?>" class="text-dark text-decoration-none hover-teal">
                                                            <?php echo e($b['title']); ?>
                                                        </a>
                                                    </h5>
                                                    <p class="text-muted small mb-2"><i class="fa-solid fa-location-dot text-primary me-1"></i><?php echo e($b['location']); ?></p>
                                                    <div class="p-2 px-3 bg-light rounded-3 d-inline-block small mb-2">
                                                        <i class="fa-regular fa-calendar-days text-primary me-2"></i>Tour Date: <strong class="text-dark"><?php echo e($prettyDate); ?></strong>
                                                    </div>
                                                    <?php if (!empty($b['message'])): ?>
                                                        <div class="text-muted small fst-italic">Note: "<?php echo e($b['message']); ?>"</div>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="d-flex flex-column align-items-md-end gap-2 flex-shrink-0">
                                                    <a href="details.php?id=<?php echo (int)$b['property_id']; ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                                                        View Home
                                                    </a>
                                                    <?php if (in_array($b['status'], ['pending', 'approved'], true)): ?>
                                                        <form action="booking.php" method="post" class="d-inline">
                                                            <?php csrf_field(); ?>
                                                            <input type="hidden" name="action" value="cancel">
                                                            <input type="hidden" name="booking_id" value="<?php echo (int)$b['id']; ?>">
                                                            <input type="hidden" name="return_url" value="profile.php?tab=tours">
                                                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3" onclick="return confirm('Are you sure you want to cancel this <?php echo e($b['status']); ?> booking?')">
                                                                Cancel Booking
                                                            </button>
                                                        </form>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </section>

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
            isLoggedIn: true,
            userId: <?php echo (int)$user_id; ?>,
            csrfToken: document.querySelector('meta[name="csrf-token"]')?.content || document.querySelector('input[name="csrf_token"]')?.value || ''
        };
    </script>
    <script src="js/favorites.js"></script>
</body>
</html>
