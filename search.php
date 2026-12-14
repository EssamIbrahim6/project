<?php
// search.php - Dedicated property search and results page.
// Searches title, address/location, and city. Supports status, property type, and price filters.
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

$search = trim($_GET['search'] ?? '');
$property_type = trim($_GET['property_type'] ?? '');
$status = trim($_GET['status'] ?? '');
$min_price = trim($_GET['min_price'] ?? '');
$max_price = trim($_GET['max_price'] ?? '');

$where = [];
$params = [];

if ($search !== '') {
    $where[] = '(title LIKE ? OR location LIKE ? OR city LIKE ?)';
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

if ($property_type !== '' && in_array($property_type, ['Apartment', 'Villa', 'House'], true)) {
    $where[] = 'property_type = ?';
    $params[] = $property_type;
}

if ($status !== '' && in_array($status, ['For Sale', 'For Rent'], true)) {
    $where[] = 'status = ?';
    $params[] = $status;
}

if ($min_price !== '' && is_numeric($min_price)) {
    $where[] = 'price >= ?';
    $params[] = (float)$min_price;
}

if ($max_price !== '' && is_numeric($max_price)) {
    $where[] = 'price <= ?';
    $params[] = (float)$max_price;
}

$sql = 'SELECT id, title, location, city, price, price_period, property_type, status, beds, baths, sqft, image_url, featured FROM properties';
if (!empty($where)) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY featured DESC, created_at DESC';

$properties = [];
try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $properties = $stmt->fetchAll();
} catch (Exception $e) {
    $properties = [];
}

$favorited = [];
$totalFavoritesCount = 0;
if (is_logged_in()) {
    $uid = (int)current_user_id();
    if (!empty($properties)) {
        $placeholders = implode(',', array_fill(0, count($properties), '?'));
        $stmtF = $pdo->prepare('SELECT property_id FROM favorites WHERE user_id = ? AND property_id IN (' . $placeholders . ')');
        $allParams = array_merge([$uid], array_column($properties, 'id'));
        $stmtF->execute($allParams);
        $favorited = array_map('intval', $stmtF->fetchAll(PDO::FETCH_COLUMN));
    }
    $stmtTotal = $pdo->prepare('SELECT COUNT(*) FROM favorites WHERE user_id = ?');
    $stmtTotal->execute([$uid]);
    $totalFavoritesCount = (int)$stmtTotal->fetchColumn();
}

function priceLabel(array $p): string {
    return ($p['price_period'] === 'monthly') ? ('$' . number_format($p['price']) . '/mo') : ('$' . number_format($p['price']));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo e(generate_csrf_token()); ?>">
    <title>Relocate - Search Properties</title>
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
                    <li class="nav-item"><a class="nav-link active" href="search.php">Search</a></li>
                  
                    <?php if (is_logged_in()): ?>
                        <li class="nav-item"><a class="nav-link" href="favorites.php">Favorites <span class="badge bg-primary ms-1" id="navFavoritesCount"><?php echo $totalFavoritesCount; ?></span></a></li>
                        <li class="nav-item"><a class="nav-link" href="profile.php">Profile</a></li>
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

    <section class="py-4">
        <div class="container">
            <div class="row g-4">
                <!-- Search & Filters Column -->
                <div class="col-lg-4">
                    <div class="card border-0 shadow-sm rounded-4 p-4 sticky-top bg-white" style="top: 90px;">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h4 class="fw-bold text-dark mb-0">Filters</h4>
                            <?php if ($search !== '' || $property_type !== '' || $status !== '' || $min_price !== '' || $max_price !== ''): ?>
                                <a href="search.php" class="text-danger small fw-semibold text-decoration-none">
                                    <i class="fa-solid fa-rotate-left me-1"></i>Reset
                                </a>
                            <?php endif; ?>
                        </div>
                        <form action="search.php" method="get" class="row g-3">
                            <div class="col-12">
                                <label class="form-label small fw-bold text-muted">Keywords / Location</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-0"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                                    <input type="text" name="search" class="form-control bg-light border-0 rounded-end" placeholder="e.g. Cairo, Rehab, Villa" value="<?php echo e($search); ?>">
                                </div>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-bold text-muted">Property Type</label>
                                <select name="property_type" class="form-select bg-light border-0">
                                    <option value="">Any Type</option>
                                    <option value="Apartment" <?php echo $property_type === 'Apartment' ? 'selected' : ''; ?>>Apartment</option>
                                    <option value="Villa" <?php echo $property_type === 'Villa' ? 'selected' : ''; ?>>Villa</option>
                                    <option value="House" <?php echo $property_type === 'House' ? 'selected' : ''; ?>>House</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-bold text-muted">Listing Status</label>
                                <select name="status" class="form-select bg-light border-0">
                                    <option value="">Any Status</option>
                                    <option value="For Sale" <?php echo $status === 'For Sale' ? 'selected' : ''; ?>>For Sale</option>
                                    <option value="For Rent" <?php echo $status === 'For Rent' ? 'selected' : ''; ?>>For Rent</option>
                                </select>
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-bold text-muted">Min Price</label>
                                <input type="number" name="min_price" class="form-control bg-light border-0" placeholder="0" value="<?php echo e($min_price); ?>" min="0">
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-bold text-muted">Max Price</label>
                                <input type="number" name="max_price" class="form-control bg-light border-0" placeholder="Max" value="<?php echo e($max_price); ?>" min="0">
                            </div>
                            <div class="col-12 d-grid gap-2 mt-3">
                                <button type="submit" class="btn btn-primary rounded-pill py-3 fw-semibold">
                                    <i class="fa-solid fa-filter me-2"></i>Apply Filters
                                </button>
                                <a href="search.php" class="btn btn-outline-secondary rounded-pill py-2 small">Clear All Filters</a>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Results Column -->
                <div class="col-lg-8">
                    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
                        <div>
                            <h3 class="fw-bold mb-1 text-dark">Properties</h3>
                            <p class="text-muted small mb-0">
                                Showing <span class="fw-bold text-dark"><?php echo count($properties); ?></span> listing<?php echo count($properties) !== 1 ? 's' : ''; ?>
                                <?php if ($search !== '' || $property_type !== '' || $status !== ''): ?>
                                    matching your criteria
                                <?php endif; ?>
                            </p>
                        <!-- </div>
                        <a href="map.php<?php echo (($search !== '' || $property_type !== '' || $status !== '' || $min_price !== '' || $max_price !== '') ? '?' : '') . http_build_query(array_filter(['location'=>$search!==''?$search:null,'property_type'=>$property_type!==''?$property_type:null,'status'=>$status!==''?$status:null])); ?>" class="btn btn-outline-primary rounded-pill px-4">
                            <i class="fa-solid fa-map-location-dot me-2"></i>View on Map
                        </a>
                    </div> -->

                    <div class="row g-4">
                        <?php if (empty($properties)): ?>
                            <div class="col-12">
                                <div class="text-center py-5 px-3 bg-white rounded-4 border shadow-sm">
                                    <div class="avatar-icon bg-light text-muted rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center" style="width: 80px; height: 80px; font-size: 2rem;">
                                        <i class="fa-solid fa-magnifying-glass"></i>
                                    </div>
                                    <h4 class="fw-bold mb-2 text-dark">No properties found</h4>
                                    <p class="text-muted mx-auto mb-4" style="max-width: 480px;">
                                        We could not find any properties matching your current filter criteria. Try broadening your search or clearing price limits.
                                    </p>
                                    <a href="search.php" class="btn btn-primary rounded-pill px-5 py-3 fw-semibold">
                                        <i class="fa-solid fa-rotate-left me-2"></i>Clear Filters
                                    </a>
                                </div>
                            </div>
                        <?php else: ?>
                            <?php foreach ($properties as $prop): ?>
                                <?php 
                                    $isFav = in_array((int)$prop['id'], $favorited, true);
                                    $img = estate_image_path($prop['image_url']);
                                ?>
                                <div class="col-lg-6 col-md-6">
                                    <div class="card property-card h-100 border-0 shadow-sm rounded-4 overflow-hidden position-relative bg-white">
                                        <div class="position-relative overflow-hidden">
                                            <?php if ($img !== ''): ?>
                                                <img src="<?php echo e($img); ?>" class="card-img-top property-img" alt="<?php echo e($prop['title']); ?>">
                                            <?php else: ?>
                                                <div class="card-img-top property-img bg-light d-flex align-items-center justify-content-center text-muted" style="height: 220px;">
                                                    <i class="fa-regular fa-image fa-2x"></i>
                                                </div>
                                            <?php endif; ?>
                                            
                                            <!-- Badges: Top-Left (stacked) -->
                                            <div class="position-absolute top-0 start-0 m-3 d-flex flex-column gap-1 align-items-start z-1">
                                                <span class="badge <?php echo ($prop['status'] === 'For Rent') ? 'bg-warning text-dark' : 'bg-primary text-dark'; ?> px-3 py-2 rounded-pill shadow-sm">
                                                    <?php echo e($prop['status']); ?>
                                                </span>
                                                <?php if (!empty($prop['featured'])): ?>
                                                    <span class="badge bg-dark text-white px-3 py-2 rounded-pill shadow-sm">
                                                        Featured
                                                    </span>
                                                <?php endif; ?>
                                            </div>

                                            <!-- Price Badge: Bottom-Right -->
                                            <span class="badge bg-dark text-white position-absolute bottom-0 end-0 m-3 fs-6 px-3 py-2 shadow-sm z-1">
                                                <?php echo priceLabel($prop); ?>
                                            </span>

                                            <!-- Favorite Button: Top-Right -->
                                            <button type="button" 
                                                    class="favorite-btn btn-favorite <?php echo $isFav ? 'is-favorited' : ''; ?> position-absolute top-0 end-0 m-3 z-2" 
                                                    data-property-id="<?php echo (int)$prop['id']; ?>" 
                                                    data-favorited="<?php echo $isFav ? '1' : '0'; ?>"
                                                    aria-label="<?php echo $isFav ? 'Remove from favorites' : 'Add to favorites'; ?>" 
                                                    title="<?php echo $isFav ? 'Remove from favorites' : 'Add to favorites'; ?>">
                                                <i class="<?php echo $isFav ? 'fa-solid fa-heart text-danger' : 'fa-regular fa-heart'; ?>"></i>
                                            </button>
                                        </div>
                                        <div class="card-body p-4 d-flex flex-column">
                                            <h5 class="card-title fw-bold mb-1">
                                                <a href="details.php?id=<?php echo (int)$prop['id']; ?>" class="text-decoration-none text-dark hover-teal">
                                                    <?php echo e($prop['title']); ?>
                                                </a>
                                            </h5>
                                            <p class="text-muted small mb-3">
                                                <i class="fa-solid fa-location-dot text-primary me-2"></i><?php echo e($prop['location']); ?>
                                            </p>
                                            <div class="d-flex justify-content-between text-muted small border-top pt-3 mt-auto">
                                                <span><i class="fa-solid fa-bed me-1 text-primary"></i> <?php echo (int)$prop['beds']; ?> Beds</span>
                                                <span><i class="fa-solid fa-bath me-1 text-primary"></i> <?php echo (int)$prop['baths']; ?> Baths</span>
                                                <span><i class="fa-solid fa-vector-square me-1 text-primary"></i> <?php echo number_format($prop['sqft']); ?> sqft</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="mt-5">
        <div class="footer-content">
            <div class="container py-5">
                <div class="row text-center text-md-start">
                    <div class="col-md-4 mb-4">
                        <h4 class="navbar-brand text-white mb-3" style="font-size: 2rem;">Relocate</h4>
                        <p class="text-white-50">Making your real estate journey smooth and hassle-free. Find your dream home with us.</p>
                    </div>
                    <div class="col-md-4 mb-4">
                        <h5>Quick Links</h5>
                        <ul class="list-unstyled">
                            <li><a href="index.php" class="text-white-50 text-decoration-none">Home</a></li>
                            <li><a href="search.php" class="text-white-50 text-decoration-none">Search Properties</a></li>
                           
                        </ul>
                    </div>
                    <div class="col-md-4 mb-4">
                        <h5>Connect With Us</h5>
                        <div class="social-icons mt-3">
                            <a href="#" class="text-white me-3 fs-5"><i class="fa-brands fa-facebook-f"></i></a>
                            <a href="#" class="text-white me-3 fs-5"><i class="fa-brands fa-twitter"></i></a>
                            <a href="#" class="text-white me-3 fs-5"><i class="fa-brands fa-instagram"></i></a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </footer>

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
</body>
</html>
