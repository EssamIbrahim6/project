<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

// Load featured properties
$properties = [];
$favorited = [];
$totalFavoritesCount = 0;

try {
    $stmt = $pdo->query('SELECT id, title, location, price, property_type, status, beds, baths, sqft, image_url, price_period, featured FROM properties WHERE featured = 1 ORDER BY created_at DESC');
    $properties = $stmt->fetchAll();

    // Favorite state for the current user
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
} catch (Exception $e) {
    $properties = [];
    $favorited = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo e(generate_csrf_token()); ?>">
    <title>Relocate - Find Your Dream Home</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&family=Yellowtail&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg fixed-top bg-white shadow-sm">
        <div class="container">
            <a class="navbar-brand" href="index.php">Relocate</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse justify-content-end" id="navbarNav">
                <ul class="navbar-nav align-items-center">
                    <li class="nav-item"><a class="nav-link active" href="index.php">Home</a></li>
                    <li class="nav-item"><a class="nav-link" href="search.php">Search</a></li>
                 
                    <?php if (is_logged_in()): ?>
                        <li class="nav-item"><a class="nav-link" href="favorites.php">Favorites <span class="badge bg-primary ms-1" id="navFavoritesCount"><?php echo $totalFavoritesCount; ?></span></a></li>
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

    <!-- Hero Search Section -->
    <section class="hero-section mt-5 pt-5">
        <div class="hero-overlay"></div>
        <div class="container hero-content text-center pt-5">
            <div class="cursive-text hero-cursive mb-0">find your perfect</div>
            <div class="hero-title mb-4">home.</div>
            
            <!-- Search Bar -->
            <div class="search-box p-4 bg-white rounded-4 shadow-lg mx-auto" style="max-width: 800px;">
                <form class="row g-3" action="search.php" method="get">
                    <div class="col-md-4 text-start">
                        <label class="form-label text-muted small fw-bold">Location</label>
                        <input type="text" name="search" class="form-control border-0 bg-light" placeholder="City or Neighborhood">
                    </div>
                    <div class="col-md-3 text-start">
                        <label class="form-label text-muted small fw-bold">Property Type</label>
                        <select name="property_type" class="form-select border-0 bg-light">
                            <option value="">Any Type</option>
                            <option value="Apartment">Apartment</option>
                            <option value="Villa">Villa</option>
                            <option value="House">House</option>
                        </select>
                    </div>
                    <div class="col-md-3 text-start">
                        <label class="form-label text-muted small fw-bold">Status</label>
                        <select name="status" class="form-select border-0 bg-light">
                            <option value="">Any Status</option>
                            <option value="For Sale">For Sale</option>
                            <option value="For Rent">For Rent</option>
                        </select>
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100 py-2"><i class="fa-solid fa-magnifying-glass"></i></button>
                    </div>
                </form>
            </div>
        </div>
    </section>

    <!-- Featured Properties -->
    <section class="top-destinations py-5">
        <div class="container py-5">
            <div class="section-header text-center mb-5">
                <span class="cursive-text cursive">featured</span>
                <h2>properties</h2>
                <p>Discover handpicked properties that match your lifestyle and budget.</p>
            </div>
            
            <div class="row g-4">
                <?php if (empty($properties)): ?>
                    <div class="col-12 text-center text-white py-5">
                        <p class="fs-5">No featured properties available at the moment.</p>
                        <a href="search.php" class="btn btn-outline-light rounded-pill px-4">Browse All Listings</a>
                    </div>
                <?php else: ?>
                    <?php foreach ($properties as $prop): ?>
                        <?php 
                            $isFav = in_array((int)$prop['id'], $favorited, true);
                            $img = estate_image_path($prop['image_url']);
                        ?>
                        <div class="col-lg-4 col-md-6">
                            <div class="card property-card h-100 border-0 shadow-sm rounded-4 overflow-hidden position-relative">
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
                                        <?php if ($prop['price_period'] === 'monthly'): ?>
                                            $<?php echo number_format($prop['price']); ?>/mo
                                        <?php else: ?>
                                            $<?php echo number_format($prop['price']); ?>
                                        <?php endif; ?>
                                    </span>

                                    <!-- Favorite Button: Top-Right (Non-overlapping) -->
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
            
            <div class="text-center mt-5">
                <a href="search.php" class="btn btn-outline-light rounded-pill px-5 py-3 fw-semibold">
                    <i class="fa-solid fa-building me-2"></i>View All Properties
                </a>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer>
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 320" style="background: #15d1c2;">
            <path fill="#073b3a" fill-opacity="1" d="M0,192L48,186.7C96,181,192,171,288,181.3C384,192,480,224,576,229.3C672,235,768,213,864,186.7C960,160,1056,128,1152,122.7C1248,117,1344,139,1392,149.3L1440,160L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z"></path>
        </svg>
        <div class="footer-content pt-0 pb-5">
            <div class="container">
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
