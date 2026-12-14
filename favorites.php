<?php
// favorites.php - Manage and display user's favorite properties.
// Supports:
// 1. GET: Render the dedicated Favorites page for authenticated users.
// 2. POST (AJAX/Fetch & form): Add, remove, or toggle a favorite with CSRF protection and duplicate prevention.
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

$isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') 
       || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false)
       || isset($_POST['ajax']);

// -------------------------------------------------------------
// POST Request: Toggle, Add, or Remove Favorite
// -------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!is_logged_in()) {
        if ($isAjax) {
            http_response_code(401);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => false,
                'logged_in' => false,
                'message' => 'Please log in to save properties to your favorites.',
                'login_url' => 'login.php'
            ]);
            exit;
        }
        $_SESSION['flash_info'] = 'Please log in to save properties to your favorites.';
        header('Location: login.php');
        exit;
    }

    $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!verify_csrf_token($token)) {
        if ($isAjax) {
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'message' => 'Invalid security token. Please refresh the page.']);
            exit;
        }
        $_SESSION['flash_error'] = 'Invalid security token.';
        header('Location: ' . ($_POST['return_url'] ?? 'favorites.php'));
        exit;
    }

    $user_id = (int)current_user_id();
    $property_id = isset($_POST['property_id']) ? (int)$_POST['property_id'] : 0;
    $action = $_POST['action'] ?? 'toggle';
    $return_url = $_POST['return_url'] ?? 'favorites.php';

    // Validate return URL to prevent open redirects
    $allowed_returns = ['index.php', 'search.php', 'details.php', 'profile.php', 'favorites.php'];
    $return_path = parse_url($return_url, PHP_URL_PATH);
    $return_file = basename($return_path);
    if (!in_array($return_file, $allowed_returns, true)) {
        $return_url = 'favorites.php';
    }

    if ($property_id <= 0) {
        if ($isAjax) {
            http_response_code(400);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'message' => 'Invalid property selected.']);
            exit;
        }
        $_SESSION['flash_error'] = 'Invalid property.';
        header('Location: ' . $return_url);
        exit;
    }

    // Verify property exists
    $stmt = $pdo->prepare('SELECT id, title FROM properties WHERE id = ?');
    $stmt->execute([$property_id]);
    $prop = $stmt->fetch();
    if (!$prop) {
        if ($isAjax) {
            http_response_code(404);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'message' => 'Property not found.']);
            exit;
        }
        $_SESSION['flash_error'] = 'Property not found.';
        header('Location: ' . $return_url);
        exit;
    }

    // Check current state in favorites
    $stmtCheck = $pdo->prepare('SELECT 1 FROM favorites WHERE user_id = ? AND property_id = ?');
    $stmtCheck->execute([$user_id, $property_id]);
    $isCurrentlyFav = (bool)$stmtCheck->fetchColumn();

    if ($action === 'toggle') {
        $action = $isCurrentlyFav ? 'remove' : 'add';
    }

    $isFavorited = false;
    $message = '';

    if ($action === 'add') {
        try {
            $stmt = $pdo->prepare('INSERT IGNORE INTO favorites (user_id, property_id) VALUES (?, ?)');
            $stmt->execute([$user_id, $property_id]);
            $isFavorited = true;
            $message = 'Added to favorites.';
        } catch (Exception $e) {
            if ($isAjax) {
                http_response_code(500);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['success' => false, 'message' => 'Could not save favorite.']);
                exit;
            }
            $_SESSION['flash_error'] = 'Could not save favorite.';
            header('Location: ' . $return_url);
            exit;
        }
    } elseif ($action === 'remove') {
        try {
            $stmt = $pdo->prepare('DELETE FROM favorites WHERE user_id = ? AND property_id = ?');
            $stmt->execute([$user_id, $property_id]);
            $isFavorited = false;
            $message = 'Removed from favorites.';
        } catch (Exception $e) {
            if ($isAjax) {
                http_response_code(500);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['success' => false, 'message' => 'Could not remove favorite.']);
                exit;
            }
            $_SESSION['flash_error'] = 'Could not remove favorite.';
            header('Location: ' . $return_url);
            exit;
        }
    } else {
        if ($isAjax) {
            http_response_code(400);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'message' => 'Invalid action.']);
            exit;
        }
        $_SESSION['flash_error'] = 'Invalid action.';
        header('Location: ' . $return_url);
        exit;
    }

    // Get updated total count for user
    $stmtCount = $pdo->prepare('SELECT COUNT(*) FROM favorites WHERE user_id = ?');
    $stmtCount->execute([$user_id]);
    $totalCount = (int)$stmtCount->fetchColumn();

    if ($isAjax) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => true,
            'favorited' => $isFavorited,
            'action' => $isFavorited ? 'added' : 'removed',
            'property_id' => $property_id,
            'total_favorites' => $totalCount,
            'message' => $message
        ]);
        exit;
    }

    $_SESSION['flash_success'] = $message;
    header('Location: ' . $return_url);
    exit;
}

// -------------------------------------------------------------
// GET Request: Render the Dedicated Favorites Page
// -------------------------------------------------------------
if (!is_logged_in()) {
    $_SESSION['flash_info'] = 'Please log in to view your favorite properties.';
    header('Location: login.php');
    exit;
}

$user_id = current_user_id();

// Fetch all saved properties for this user
$favorites = [];
try {
    $stmt = $pdo->prepare('
        SELECT p.id, p.title, p.location, p.city, p.price, p.price_period, p.property_type, p.status, p.beds, p.baths, p.sqft, p.image_url, p.featured, f.created_at AS saved_at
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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo e(generate_csrf_token()); ?>">
    <title>Relocate - My Favorites</title>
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
                    <li class="nav-item"><a class="nav-link active" href="favorites.php">Favorites <span class="badge bg-primary ms-1" id="navFavoritesCount"><?php echo count($favorites); ?></span></a></li>
                    <li class="nav-item"><a class="nav-link" href="profile.php">Profile</a></li>
                    <li class="nav-item ms-lg-3"><a class="btn btn-outline-danger rounded-pill px-4" href="logout.php">Logout</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Page Header -->
    <section class="mt-5 pt-5 pb-3">
        <div class="container pt-4">
            <!-- Flash messages -->
            <?php if (!empty($_SESSION['flash_success'])): ?>
                <div class="alert alert-success alert-dismissible fade show"><?php echo e($_SESSION['flash_success']); unset($_SESSION['flash_success']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
            <?php endif; ?>
            <?php if (!empty($_SESSION['flash_error'])): ?>
                <div class="alert alert-danger alert-dismissible fade show"><?php echo e($_SESSION['flash_error']); unset($_SESSION['flash_error']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
            <?php endif; ?>
            <?php if (!empty($_SESSION['flash_info'])): ?>
                <div class="alert alert-info alert-dismissible fade show"><?php echo e($_SESSION['flash_info']); unset($_SESSION['flash_info']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
            <?php endif; ?>

            <div class="d-flex flex-wrap justify-content-between align-items-end mb-4 border-bottom pb-3">
                <div>
                    <span class="text-uppercase tracking-wider small fw-bold text-primary">Saved Homes</span>
                    <h2 class="fw-bold text-dark mb-1">My Favorites</h2>
                    <p class="text-muted small mb-0">Browse and manage properties you have saved for quick access.</p>
                </div>
                <div class="mt-3 mt-md-0 d-flex gap-2">
                    <a href="search.php" class="btn btn-outline-primary rounded-pill px-4">
                        <i class="fa-solid fa-plus me-1"></i> Browse More
                    </a>
                    <a href="profile.php" class="btn btn-outline-secondary rounded-pill px-4">
                        <i class="fa-solid fa-user me-1"></i> Profile & Tours
                    </a>
                </div>
            </div>

            <!-- Favorites Grid -->
            <div id="favoritesContainer" class="row g-4">
                <?php if (empty($favorites)): ?>
                    <div class="col-12" id="favoritesEmptyState">
                        <div class="text-center py-5 px-3 bg-white rounded-4 border shadow-sm">
                            <div class="avatar-icon bg-light text-muted rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center" style="width: 80px; height: 80px; font-size: 2rem;">
                                <i class="fa-regular fa-heart"></i>
                            </div>
                            <h4 class="fw-bold mb-2 text-dark">No favorites saved yet</h4>
                            <p class="text-muted mx-auto mb-4" style="max-width: 480px;">
                                Click the heart icon on any property card or details page to bookmark your preferred listings here.
                            </p>
                            <a href="search.php" class="btn btn-primary rounded-pill px-5 py-3 fw-semibold">
                                <i class="fa-solid fa-magnifying-glass me-2"></i>Explore Properties
                            </a>
                        </div>
                    </div>
                <?php else: ?>
                    <?php foreach ($favorites as $prop): ?>
                        <div class="col-lg-4 col-md-6 property-card-col" id="fav-card-<?php echo (int)$prop['id']; ?>">
                            <div class="card property-card h-100 border-0 shadow-sm rounded-4 overflow-hidden position-relative">
                                <div class="position-relative overflow-hidden">
                                    <?php 
                                        $img = estate_image_path($prop['image_url']);
                                    ?>
                                    <?php if ($img !== ''): ?>
                                        <img src="<?php echo e($img); ?>" class="card-img-top property-img" alt="<?php echo e($prop['title']); ?>">
                                    <?php else: ?>
                                        <div class="card-img-top property-img bg-light d-flex align-items-center justify-content-center text-muted" style="height: 220px;">
                                            <i class="fa-regular fa-image fa-2x"></i>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <!-- Badges: Top-Left -->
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

                                    <!-- Price Tag: Bottom-End -->
                                    <span class="badge bg-dark text-white position-absolute bottom-0 end-0 m-3 fs-6 px-3 py-2 shadow-sm z-1">
                                        <?php if ($prop['price_period'] === 'monthly'): ?>
                                            $<?php echo number_format($prop['price']); ?>/mo
                                        <?php else: ?>
                                            $<?php echo number_format($prop['price']); ?>
                                        <?php endif; ?>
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
                                    <p class="text-muted small mb-3">
                                        <i class="fa-solid fa-location-dot text-primary me-2"></i><?php echo e($prop['location']); ?>
                                    </p>
                                    <div class="d-flex justify-content-between text-muted small border-top pt-3 mt-auto">
                                        <span><i class="fa-solid fa-bed me-1 text-primary"></i> <?php echo (int)$prop['beds']; ?> Beds</span>
                                        <span><i class="fa-solid fa-bath me-1 text-primary"></i> <?php echo (int)$prop['baths']; ?> Baths</span>
                                        <span><i class="fa-solid fa-vector-square me-1 text-primary"></i> <?php echo number_format($prop['sqft']); ?> sqft</span>
                                    </div>
                                    <div class="pt-3 mt-2 border-top d-flex gap-2">
                                        <a href="details.php?id=<?php echo (int)$prop['id']; ?>" class="btn btn-sm btn-primary rounded-pill flex-grow-1 py-2 fw-semibold">
                                            View Details
                                        </a>
                                        <form action="favorites.php" method="post" class="d-inline">
                                            <?php csrf_field(); ?>
                                            <input type="hidden" name="action" value="remove">
                                            <input type="hidden" name="property_id" value="<?php echo (int)$prop['id']; ?>">
                                            <input type="hidden" name="return_url" value="favorites.php">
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
    </section>

    <!-- Shared Toast Feedback Notification -->
    <div class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index: 1090;">
        <div id="relocateToast" class="toast align-items-center border-0 shadow-lg text-white bg-dark" role="alert" aria-live="polite" aria-atomic="true">
            <div class="d-flex align-items-center">
                <div id="toastMessage" class="toast-body py-3 px-4"></div>
                <button type="button" class="btn-close btn-close-white me-3 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
        </div>
    </div>

    <!-- Hidden form for CSRF token reference -->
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
