<?php
// admin.php - Single-Admin Dashboard (Estates & Bookings Management with Local Images).
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

require_admin($pdo);

$activeTab = in_array($_GET['tab'] ?? '', ['estates', 'bookings'], true) ? $_GET['tab'] : 'estates';

// Dashboard Statistics
$stats = [
    'total_estates'      => 0,
    'total_users'        => 0,
    'total_bookings'     => 0,
    'pending_bookings'   => 0,
    'approved_bookings'  => 0,
    'rejected_bookings'  => 0,
    'cancelled_bookings' => 0,
];

try {
    $stats['total_estates']  = (int)$pdo->query('SELECT COUNT(*) FROM properties')->fetchColumn();
    $stats['total_users']    = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    $stats['total_bookings'] = (int)$pdo->query('SELECT COUNT(*) FROM bookings')->fetchColumn();

    $bookingCounts = $pdo->query('SELECT status, COUNT(*) AS cnt FROM bookings GROUP BY status')->fetchAll();
    foreach ($bookingCounts as $row) {
        $key = $row['status'] . '_bookings';
        if (array_key_exists($key, $stats)) {
            $stats[$key] = (int)$row['cnt'];
        }
    }
} catch (Exception $e) {
    // Keep defaults
}

// Estate Search & Filter
$q            = trim($_GET['q'] ?? '');
$filterType   = trim($_GET['property_type'] ?? '');
$filterStatus = trim($_GET['status'] ?? '');
$filterAvail  = trim($_GET['is_available'] ?? '');

$estateWhere  = [];
$estateParams = [];

if ($q !== '') {
    $estateWhere[] = '(title LIKE ? OR location LIKE ? OR city LIKE ?)';
    $like = '%' . $q . '%';
    $estateParams[] = $like;
    $estateParams[] = $like;
    $estateParams[] = $like;
}
if (in_array($filterType, ['Apartment', 'Villa', 'House'], true)) {
    $estateWhere[] = 'property_type = ?';
    $estateParams[] = $filterType;
}
if (in_array($filterStatus, ['For Sale', 'For Rent'], true)) {
    $estateWhere[] = 'status = ?';
    $estateParams[] = $filterStatus;
}
if ($filterAvail === '1' || $filterAvail === '0') {
    $estateWhere[] = 'is_available = ?';
    $estateParams[] = (int)$filterAvail;
}

$estateSql = 'SELECT * FROM properties';
if (!empty($estateWhere)) {
    $estateSql .= ' WHERE ' . implode(' AND ', $estateWhere);
}
$estateSql .= ' ORDER BY created_at DESC, id DESC';

$stmtEst = $pdo->prepare($estateSql);
$stmtEst->execute($estateParams);
$estates = $stmtEst->fetchAll();

// Edit Estate Mode
$editEstate = null;
$editImages = [];
$editId = isset($_GET['edit_id']) ? (int)$_GET['edit_id'] : 0;
if ($editId > 0) {
    $stmtEdit = $pdo->prepare('SELECT * FROM properties WHERE id = ?');
    $stmtEdit->execute([$editId]);
    $editEstate = $stmtEdit->fetch() ?: null;
    if ($editEstate) {
        $activeTab = 'estates';
        $stmtImgs = $pdo->prepare('SELECT id, image_url, is_cover, sort_order FROM property_images WHERE property_id = ? ORDER BY sort_order ASC, id ASC');
        $stmtImgs->execute([$editId]);
        $editImages = $stmtImgs->fetchAll();
    }
}

// Bookings Search & Filter
$bookingFilter = trim($_GET['booking_status'] ?? '');
$bookingQ      = trim($_GET['booking_q'] ?? '');
$bookingWhere  = [];
$bookingParams = [];

if (in_array($bookingFilter, ['pending', 'approved', 'rejected', 'cancelled'], true)) {
    $bookingWhere[] = 'b.status = ?';
    $bookingParams[] = $bookingFilter;
}
if ($bookingQ !== '') {
    $bookingWhere[] = '(u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ? OR p.title LIKE ?)';
    $bLike = '%' . $bookingQ . '%';
    $bookingParams[] = $bLike;
    $bookingParams[] = $bLike;
    $bookingParams[] = $bLike;
    $bookingParams[] = $bLike;
}

$bookingSql = '
    SELECT
        b.id, b.user_id, b.property_id, b.booking_date, b.message, b.status, b.created_at,
        u.first_name, u.last_name, u.email AS user_email,
        p.title AS property_title, p.location AS property_location, p.is_available AS property_available
    FROM bookings b
    JOIN users u ON u.id = b.user_id
    JOIN properties p ON p.id = b.property_id
';
if (!empty($bookingWhere)) {
    $bookingSql .= ' WHERE ' . implode(' AND ', $bookingWhere);
}
$bookingSql .= " ORDER BY FIELD(b.status, 'pending', 'approved', 'rejected', 'cancelled'), b.created_at DESC";

$stmtBook = $pdo->prepare($bookingSql);
$stmtBook->execute($bookingParams);
$bookings = $stmtBook->fetchAll();

$adminUser = current_user($pdo);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo e(generate_csrf_token()); ?>">
    <title>Relocate - Admin Dashboard</title>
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
                    <!-- <li class="nav-item"><a class="nav-link" href="map.php">Map View</a></li> -->
                    <li class="nav-item"><a class="nav-link" href="profile.php">Profile</a></li>
                    <li class="nav-item"><a class="nav-link active fw-semibold text-primary" href="admin.php"><i class="fa-solid fa-shield-halved me-1"></i>Admin</a></li>
                    <li class="nav-item ms-lg-3"><a class="btn btn-outline-danger rounded-pill px-4" href="logout.php">Logout</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <main class="mt-5 pt-5 pb-5">
        <div class="container pt-4">

            <!-- Header -->
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
                <div>
                    <span class="badge bg-primary text-dark rounded-pill px-3 py-2 mb-2">
                        <i class="fa-solid fa-shield-halved me-1"></i> Administrator Console
                    </span>
                    <h1 class="fw-bold mb-1 text-dark">Admin Dashboard</h1>
                    <p class="text-muted mb-0">Signed in as <strong><?php echo e($adminUser['email'] ?? ''); ?></strong></p>
                </div>
                <button type="button" class="btn btn-primary rounded-pill px-4 py-2 fw-semibold shadow-sm" data-bs-toggle="modal" data-bs-target="#createEstateModal">
                    <i class="fa-solid fa-plus me-2"></i>Add New Estate
                </button>
            </div>

            <!-- Flash Messages -->
            <?php if (!empty($_SESSION['flash_success'])): ?>
                <div class="alert alert-success alert-dismissible fade show rounded-4 shadow-sm">
                    <i class="fa-solid fa-circle-check me-2"></i><?php echo e($_SESSION['flash_success']); unset($_SESSION['flash_success']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            <?php if (!empty($_SESSION['flash_error'])): ?>
                <div class="alert alert-danger alert-dismissible fade show rounded-4 shadow-sm">
                    <i class="fa-solid fa-circle-exclamation me-2"></i><?php echo e($_SESSION['flash_error']); unset($_SESSION['flash_error']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Overview Statistics -->
            <div class="row g-3 mb-4">
                <div class="col-6 col-md-4 col-lg-2">
                    <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
                        <div class="text-muted small fw-semibold mb-1"><i class="fa-solid fa-building text-primary me-1"></i> Total Estates</div>
                        <div class="fs-3 fw-bold text-dark"><?php echo $stats['total_estates']; ?></div>
                    </div>
                </div>
                <div class="col-6 col-md-4 col-lg-2">
                    <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
                        <div class="text-muted small fw-semibold mb-1"><i class="fa-solid fa-users text-primary me-1"></i> Total Users</div>
                        <div class="fs-3 fw-bold text-dark"><?php echo $stats['total_users']; ?></div>
                    </div>
                </div>
                <div class="col-6 col-md-4 col-lg-2">
                    <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
                        <div class="text-muted small fw-semibold mb-1"><i class="fa-regular fa-calendar text-primary me-1"></i> Total Bookings</div>
                        <div class="fs-3 fw-bold text-dark"><?php echo $stats['total_bookings']; ?></div>
                    </div>
                </div>
                <div class="col-6 col-md-4 col-lg-2">
                    <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
                        <div class="text-muted small fw-semibold mb-1"><i class="fa-solid fa-clock text-warning me-1"></i> Pending</div>
                        <div class="fs-3 fw-bold text-warning"><?php echo $stats['pending_bookings']; ?></div>
                    </div>
                </div>
                <div class="col-6 col-md-4 col-lg-2">
                    <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
                        <div class="text-muted small fw-semibold mb-1"><i class="fa-solid fa-circle-check text-success me-1"></i> Approved</div>
                        <div class="fs-3 fw-bold text-success"><?php echo $stats['approved_bookings']; ?></div>
                    </div>
                </div>
                <div class="col-6 col-md-4 col-lg-2">
                    <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
                        <div class="text-muted small fw-semibold mb-1"><i class="fa-solid fa-circle-xmark text-danger me-1"></i> Rejected</div>
                        <div class="fs-3 fw-bold text-danger"><?php echo $stats['rejected_bookings']; ?></div>
                    </div>
                </div>
            </div>

            <!-- Tabs -->
            <ul class="nav nav-pills mb-4 gap-2" id="adminTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <a class="nav-link <?php echo $activeTab === 'estates' ? 'active' : ''; ?> rounded-pill px-4 py-2 fw-semibold" href="admin.php?tab=estates">
                        <i class="fa-solid fa-house-chimney me-2"></i>Estates Management
                        <span class="badge bg-dark ms-1"><?php echo count($estates); ?></span>
                    </a>
                </li>
                <li class="nav-item" role="presentation">
                    <a class="nav-link <?php echo $activeTab === 'bookings' ? 'active' : ''; ?> rounded-pill px-4 py-2 fw-semibold" href="admin.php?tab=bookings">
                        <i class="fa-regular fa-calendar-check me-2"></i>Bookings Management
                        <?php if ($stats['pending_bookings'] > 0): ?>
                            <span class="badge bg-warning text-dark ms-1"><?php echo $stats['pending_bookings']; ?> Pending</span>
                        <?php endif; ?>
                    </a>
                </li>
            </ul>

            <?php if ($activeTab === 'estates'): ?>
                <!-- Edit Estate Form Card (if editing) -->
                <?php if ($editEstate): ?>
                    <div class="card border-0 shadow-sm rounded-4 p-4 mb-4 bg-white">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h4 class="fw-bold mb-0"><i class="fa-solid fa-pen-to-square text-primary me-2"></i>Edit Estate #<?php echo (int)$editEstate['id']; ?></h4>
                            <a href="admin.php?tab=estates" class="btn btn-sm btn-outline-secondary rounded-pill px-3">Cancel Edit</a>
                        </div>
                        <form action="admin_actions.php" method="post" enctype="multipart/form-data">
                            <?php csrf_field(); ?>
                            <input type="hidden" name="action" value="update_estate">
                            <input type="hidden" name="property_id" value="<?php echo (int)$editEstate['id']; ?>">

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold">Title *</label>
                                    <input type="text" name="title" class="form-control" value="<?php echo e($editEstate['title']); ?>" required maxlength="100">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small fw-bold">Location *</label>
                                    <input type="text" name="location" class="form-control" value="<?php echo e($editEstate['location']); ?>" required maxlength="100">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small fw-bold">City</label>
                                    <input type="text" name="city" class="form-control" value="<?php echo e($editEstate['city'] ?? ''); ?>" maxlength="100">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small fw-bold">Property Type *</label>
                                    <select name="property_type" class="form-select" required>
                                        <?php foreach (['Apartment', 'Villa', 'House'] as $pt): ?>
                                            <option value="<?php echo $pt; ?>" <?php echo $editEstate['property_type'] === $pt ? 'selected' : ''; ?>><?php echo $pt; ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small fw-bold">Listing Status *</label>
                                    <select name="status" class="form-select" required>
                                        <?php foreach (['For Sale', 'For Rent'] as $st): ?>
                                            <option value="<?php echo $st; ?>" <?php echo $editEstate['status'] === $st ? 'selected' : ''; ?>><?php echo $st; ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small fw-bold">Price *</label>
                                    <input type="number" step="0.01" min="1" name="price" class="form-control" value="<?php echo e($editEstate['price']); ?>" required>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small fw-bold">Price Period *</label>
                                    <select name="price_period" class="form-select" required>
                                        <option value="total" <?php echo $editEstate['price_period'] === 'total' ? 'selected' : ''; ?>>Total</option>
                                        <option value="monthly" <?php echo $editEstate['price_period'] === 'monthly' ? 'selected' : ''; ?>>Monthly</option>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label small fw-bold">Beds *</label>
                                    <input type="number" min="0" name="beds" class="form-control" value="<?php echo (int)$editEstate['beds']; ?>" required>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label small fw-bold">Baths *</label>
                                    <input type="number" min="0" name="baths" class="form-control" value="<?php echo (int)$editEstate['baths']; ?>" required>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label small fw-bold">Sq Ft *</label>
                                    <input type="number" min="1" name="sqft" class="form-control" value="<?php echo (int)$editEstate['sqft']; ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold">Virtual Tour URL</label>
                                    <input type="url" name="virtual_tour_url" class="form-control" value="<?php echo e($editEstate['virtual_tour_url'] ?? ''); ?>" placeholder="https://...">
                                </div>
                                <div class="col-12">
                                    <label class="form-label small fw-bold">Description</label>
                                    <textarea name="description" class="form-control" rows="3"><?php echo e($editEstate['description'] ?? ''); ?></textarea>
                                </div>
                                <div class="col-md-12 d-flex flex-wrap gap-4 pt-1">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="is_available" id="editAvailable" <?php echo (int)$editEstate['is_available'] === 1 ? 'checked' : ''; ?>>
                                        <label class="form-check-label fw-semibold" for="editAvailable">Available for Booking</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="is_furnished" id="editFurnished" <?php echo (int)$editEstate['is_furnished'] === 1 ? 'checked' : ''; ?>>
                                        <label class="form-check-label fw-semibold" for="editFurnished">Furnished</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="featured" id="editFeatured" <?php echo (int)$editEstate['featured'] === 1 ? 'checked' : ''; ?>>
                                        <label class="form-check-label fw-semibold" for="editFeatured">Featured</label>
                                    </div>
                                </div>

                                <?php if (!empty($editImages)): ?>
                                    <div class="col-12">
                                        <label class="form-label small fw-bold">Existing Images (select Main Image or check to Remove)</label>
                                        <div class="row g-2">
                                            <?php foreach ($editImages as $img): ?>
                                                <?php $imgSrc = estate_image_path($img['image_url']); ?>
                                                <div class="col-6 col-md-3 col-lg-2">
                                                    <div class="border rounded-3 p-2 text-center bg-light">
                                                        <?php if ($imgSrc !== ''): ?>
                                                            <img src="<?php echo e($imgSrc); ?>" class="rounded-2 object-fit-cover w-100 mb-2" style="height: 80px;" alt="Estate photo">
                                                        <?php endif; ?>
                                                        <div class="form-check small text-start">
                                                            <input class="form-check-input" type="radio" name="cover_image_id" value="<?php echo (int)$img['id']; ?>" id="cover_<?php echo (int)$img['id']; ?>" <?php echo (int)$img['is_cover'] === 1 ? 'checked' : ''; ?>>
                                                            <label class="form-check-label" for="cover_<?php echo (int)$img['id']; ?>">Main</label>
                                                        </div>
                                                        <div class="form-check small text-start text-danger">
                                                            <input class="form-check-input" type="checkbox" name="remove_image_ids[]" value="<?php echo (int)$img['id']; ?>" id="rem_<?php echo (int)$img['id']; ?>">
                                                            <label class="form-check-label" for="rem_<?php echo (int)$img['id']; ?>">Remove</label>
                                                        </div>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                <?php endif; ?>

                                <div class="col-12">
                                    <label class="form-label small fw-bold">Upload Additional Images (saved to local image/ folder)</label>
                                    <input type="file" name="images[]" class="form-control" accept=".jpg,.jpeg,.png,.webp" multiple>
                                    <div class="form-text">Accepted: JPG, JPEG, PNG, WEBP (max 5 MB per image).</div>
                                </div>

                                <div class="col-12 pt-2">
                                    <button type="submit" class="btn btn-primary rounded-pill px-4 py-2 fw-semibold">
                                        <i class="fa-solid fa-floppy-disk me-2"></i>Save Changes
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                <?php endif; ?>

                <!-- Search & Filter Estates -->
                <div class="card border-0 shadow-sm rounded-4 p-3 mb-4 bg-white">
                    <form action="admin.php" method="get" class="row g-2 align-items-end">
                        <input type="hidden" name="tab" value="estates">
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-muted">Search</label>
                            <input type="text" name="q" class="form-control" placeholder="Title, location, or city..." value="<?php echo e($q); ?>">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small fw-bold text-muted">Type</label>
                            <select name="property_type" class="form-select">
                                <option value="">All Types</option>
                                <?php foreach (['Apartment', 'Villa', 'House'] as $pt): ?>
                                    <option value="<?php echo $pt; ?>" <?php echo $filterType === $pt ? 'selected' : ''; ?>><?php echo $pt; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small fw-bold text-muted">Status</label>
                            <select name="status" class="form-select">
                                <option value="">All Statuses</option>
                                <?php foreach (['For Sale', 'For Rent'] as $st): ?>
                                    <option value="<?php echo $st; ?>" <?php echo $filterStatus === $st ? 'selected' : ''; ?>><?php echo $st; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small fw-bold text-muted">Availability</label>
                            <select name="is_available" class="form-select">
                                <option value="">Any</option>
                                <option value="1" <?php echo $filterAvail === '1' ? 'selected' : ''; ?>>Available</option>
                                <option value="0" <?php echo $filterAvail === '0' ? 'selected' : ''; ?>>Unavailable</option>
                            </select>
                        </div>
                        <div class="col-md-2 d-flex gap-2">
                            <button type="submit" class="btn btn-primary rounded-pill flex-grow-1">Filter</button>
                            <a href="admin.php?tab=estates" class="btn btn-outline-secondary rounded-pill" title="Reset"><i class="fa-solid fa-rotate-left"></i></a>
                        </div>
                    </form>
                </div>

                <!-- Estates Table -->
                <div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th class="ps-4">Estate</th>
                                    <th>Type &amp; Status</th>
                                    <th>Price</th>
                                    <th>Specs</th>
                                    <th>Availability</th>
                                    <th class="text-end pe-4">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($estates)): ?>
                                    <tr>
                                        <td colspan="6" class="text-center py-5 text-muted">
                                            <i class="fa-regular fa-building fs-2 mb-2 d-block"></i>
                                            No estates found matching your filters.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($estates as $est): ?>
                                        <?php $thumb = estate_image_path($est['image_url']); ?>
                                        <tr>
                                            <td class="ps-4">
                                                <div class="d-flex align-items-center gap-3">
                                                    <?php if ($thumb !== ''): ?>
                                                        <img src="<?php echo e($thumb); ?>" class="rounded-3 object-fit-cover flex-shrink-0" style="width: 56px; height: 56px;" alt="<?php echo e($est['title']); ?>">
                                                    <?php else: ?>
                                                        <div class="rounded-3 bg-light border d-flex align-items-center justify-content-center flex-shrink-0 text-muted" style="width: 56px; height: 56px;">
                                                            <i class="fa-regular fa-image"></i>
                                                        </div>
                                                    <?php endif; ?>
                                                    <div>
                                                        <a href="details.php?id=<?php echo (int)$est['id']; ?>" class="fw-bold text-dark text-decoration-none hover-teal">
                                                            <?php echo e($est['title']); ?>
                                                        </a>
                                                        <div class="small text-muted">
                                                            <i class="fa-solid fa-location-dot text-primary me-1"></i><?php echo e($est['location']); ?>
                                                            <?php if (!empty($est['city'])): ?>
                                                                &middot; <?php echo e($est['city']); ?>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge bg-light text-dark border"><?php echo e($est['property_type']); ?></span>
                                                <span class="badge <?php echo $est['status'] === 'For Rent' ? 'bg-warning text-dark' : 'bg-primary text-dark'; ?>">
                                                    <?php echo e($est['status']); ?>
                                                </span>
                                                <?php if ((int)$est['featured'] === 1): ?>
                                                    <span class="badge bg-dark">Featured</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="fw-bold text-primary">
                                                $<?php echo number_format((float)$est['price']); ?><?php echo $est['price_period'] === 'monthly' ? '/mo' : ''; ?>
                                            </td>
                                            <td class="small text-muted">
                                                <?php echo (int)$est['beds']; ?> bd &middot; <?php echo (int)$est['baths']; ?> ba &middot; <?php echo number_format((int)$est['sqft']); ?> sqft
                                            </td>
                                            <td>
                                                <?php if ((int)$est['is_available'] === 1): ?>
                                                    <span class="badge bg-success-subtle text-success rounded-pill px-3 py-1">Available</span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary-subtle text-secondary rounded-pill px-3 py-1">Unavailable</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-end pe-4">
                                                <a href="admin.php?tab=estates&edit_id=<?php echo (int)$est['id']; ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3 me-1">
                                                    <i class="fa-solid fa-pen me-1"></i>Edit
                                                </a>
                                                <form action="admin_actions.php" method="post" class="d-inline" onsubmit="return confirm('Delete this estate and its associated bookings? This cannot be undone.');">
                                                    <?php csrf_field(); ?>
                                                    <input type="hidden" name="action" value="delete_estate">
                                                    <input type="hidden" name="property_id" value="<?php echo (int)$est['id']; ?>">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3">
                                                        <i class="fa-solid fa-trash-can me-1"></i>Delete
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            <?php else: ?>
                <!-- Bookings Search & Filter -->
                <div class="card border-0 shadow-sm rounded-4 p-3 mb-3 bg-white">
                    <form action="admin.php" method="get" class="row g-2 align-items-end">
                        <input type="hidden" name="tab" value="bookings">
                        <div class="col-md-5">
                            <label class="form-label small fw-bold text-muted">Search Bookings</label>
                            <input type="text" name="booking_q" class="form-control" placeholder="User name, email, or estate title..." value="<?php echo e($bookingQ); ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-bold text-muted">Status</label>
                            <select name="booking_status" class="form-select">
                                <option value="">All Statuses</option>
                                <?php foreach (['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'cancelled' => 'Cancelled'] as $val => $label): ?>
                                    <option value="<?php echo $val; ?>" <?php echo $bookingFilter === $val ? 'selected' : ''; ?>><?php echo $label; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4 d-flex gap-2">
                            <button type="submit" class="btn btn-primary rounded-pill px-4">Filter</button>
                            <a href="admin.php?tab=bookings" class="btn btn-outline-secondary rounded-pill px-3">Reset</a>
                        </div>
                    </form>
                </div>

                <!-- Bookings Table -->
                <div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th class="ps-4">ID</th>
                                    <th>User</th>
                                    <th>Estate</th>
                                    <th>Tour Date &amp; Notes</th>
                                    <th>Status</th>
                                    <th class="text-end pe-4">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($bookings)): ?>
                                    <tr>
                                        <td colspan="6" class="text-center py-5 text-muted">
                                            <i class="fa-regular fa-calendar fs-2 mb-2 d-block"></i>
                                            No bookings found.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($bookings as $bk): ?>
                                        <?php
                                            $bClass = 'secondary';
                                            if ($bk['status'] === 'pending') $bClass = 'warning text-dark';
                                            elseif ($bk['status'] === 'approved') $bClass = 'success';
                                            elseif ($bk['status'] === 'rejected') $bClass = 'danger';
                                        ?>
                                        <tr>
                                            <td class="ps-4 fw-bold text-muted">#<?php echo (int)$bk['id']; ?></td>
                                            <td>
                                                <div class="fw-bold text-dark"><?php echo e(trim($bk['first_name'] . ' ' . $bk['last_name'])); ?></div>
                                                <div class="small text-muted"><?php echo e($bk['user_email']); ?></div>
                                            </td>
                                            <td>
                                                <a href="details.php?id=<?php echo (int)$bk['property_id']; ?>" class="fw-bold text-dark text-decoration-none hover-teal">
                                                    <?php echo e($bk['property_title']); ?>
                                                </a>
                                                <div class="small text-muted"><?php echo e($bk['property_location']); ?></div>
                                                <?php if ((int)$bk['property_available'] !== 1): ?>
                                                    <span class="badge bg-secondary-subtle text-secondary small">Estate Unavailable</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="fw-semibold text-dark"><i class="fa-regular fa-calendar text-primary me-1"></i><?php echo e($bk['booking_date']); ?></div>
                                                <?php if (!empty($bk['message'])): ?>
                                                    <div class="small text-muted fst-italic">"<?php echo e($bk['message']); ?>"</div>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?php echo $bClass; ?> rounded-pill px-3 py-1">
                                                    <?php echo ucfirst(e($bk['status'])); ?>
                                                </span>
                                            </td>
                                            <td class="text-end pe-4">
                                                <?php if ($bk['status'] === 'pending'): ?>
                                                    <form action="admin_actions.php" method="post" class="d-inline">
                                                        <?php csrf_field(); ?>
                                                        <input type="hidden" name="action" value="approve_booking">
                                                        <input type="hidden" name="booking_id" value="<?php echo (int)$bk['id']; ?>">
                                                        <button type="submit" class="btn btn-sm btn-success rounded-pill px-3 me-1" <?php echo (int)$bk['property_available'] !== 1 ? 'disabled title="Estate unavailable"' : ''; ?>>
                                                            <i class="fa-solid fa-check me-1"></i>Approve
                                                        </button>
                                                    </form>
                                                    <form action="admin_actions.php" method="post" class="d-inline" onsubmit="return confirm('Reject this booking request?');">
                                                        <?php csrf_field(); ?>
                                                        <input type="hidden" name="action" value="reject_booking">
                                                        <input type="hidden" name="booking_id" value="<?php echo (int)$bk['id']; ?>">
                                                        <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3">
                                                            <i class="fa-solid fa-xmark me-1"></i>Reject
                                                        </button>
                                                    </form>
                                                <?php else: ?>
                                                    <span class="text-muted small">No actions</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <!-- Create Estate Modal -->
    <div class="modal fade" id="createEstateModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content rounded-4 border-0 shadow-lg">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold"><i class="fa-solid fa-plus-circle text-primary me-2"></i>Add New Estate</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="admin_actions.php" method="post" enctype="multipart/form-data">
                    <div class="modal-body">
                        <?php csrf_field(); ?>
                        <input type="hidden" name="action" value="create_estate">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-bold">Title *</label>
                                <input type="text" name="title" class="form-control" required maxlength="100" placeholder="Modern Villa in New Cairo">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-bold">Location *</label>
                                <input type="text" name="location" class="form-control" required maxlength="100" placeholder="5th Settlement">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-bold">City</label>
                                <input type="text" name="city" class="form-control" maxlength="100" placeholder="Cairo">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-bold">Property Type *</label>
                                <select name="property_type" class="form-select" required>
                                    <option value="Apartment">Apartment</option>
                                    <option value="Villa">Villa</option>
                                    <option value="House">House</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-bold">Listing Status *</label>
                                <select name="status" class="form-select" required>
                                    <option value="For Sale">For Sale</option>
                                    <option value="For Rent">For Rent</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-bold">Price *</label>
                                <input type="number" step="0.01" min="1" name="price" class="form-control" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-bold">Price Period *</label>
                                <select name="price_period" class="form-select" required>
                                    <option value="total">Total</option>
                                    <option value="monthly">Monthly</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small fw-bold">Beds *</label>
                                <input type="number" min="0" name="beds" class="form-control" value="3" required>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small fw-bold">Baths *</label>
                                <input type="number" min="0" name="baths" class="form-control" value="2" required>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small fw-bold">Sq Ft *</label>
                                <input type="number" min="1" name="sqft" class="form-control" value="1800" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold">Virtual Tour URL</label>
                                <input type="url" name="virtual_tour_url" class="form-control" placeholder="https://...">
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-bold">Description</label>
                                <textarea name="description" class="form-control" rows="3" placeholder="Describe the property..."></textarea>
                            </div>
                            <div class="col-12 d-flex flex-wrap gap-4">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="is_available" id="createAvail" checked>
                                    <label class="form-check-label fw-semibold" for="createAvail">Available</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="is_furnished" id="createFurnished">
                                    <label class="form-check-label fw-semibold" for="createFurnished">Furnished</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="featured" id="createFeatured">
                                    <label class="form-check-label fw-semibold" for="createFeatured">Featured</label>
                                </div>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-bold">Estate Images (uploaded to local image/ folder)</label>
                                <input type="file" name="images[]" class="form-control" accept=".jpg,.jpeg,.png,.webp" multiple>
                                <div class="form-text">First image becomes the main photo. Allowed: JPG, JPEG, PNG, WEBP (max 5 MB each).</div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-0 pt-0">
                        <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary rounded-pill px-4 fw-semibold">
                            <i class="fa-solid fa-upload me-2"></i>Create Estate
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
