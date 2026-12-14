<?php
// welcome.php - Separate welcome/landing screen. CTA leads to the home listings page.
require_once __DIR__ . '/includes/auth.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Relocate - Welcome</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;700;900&family=Yellowtail&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

    <nav class="navbar navbar-expand-lg fixed-top bg-white shadow-sm">
        <div class="container">
            <a class="navbar-brand" href="welcome.php">Relocate</a>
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

    <!-- Welcome hero -->
    <section class="welcome-hero position-relative" style="min-height: 90vh; display: flex; align-items: center;">
        <div class="welcome-bg" style="position:absolute; inset:0; background-image:url('https://images.unsplash.com/photo-1507525428034-b723cf961d3e?ixlib=rb-4.0.3&auto=format&fit=crop&w=1920&q=80'); background-size:cover; background-position:center;"></div>
        <div class="welcome-overlay" style="position:absolute; inset:0; background:linear-gradient(135deg, rgba(7,59,58,0.75) 0%, rgba(22,200,185,0.55) 100%);"></div>
        <div class="container position-relative z-3 text-center py-5">
            <div class="welcome-badge d-inline-block mb-3" style="background:rgba(255,255,255,0.15); backdrop-filter:blur(6px); border:1px solid rgba(255,255,255,0.3); color:#fff; padding:0.5rem 1rem; border-radius:50px; font-size:0.85rem; letter-spacing:0.12em; text-transform:uppercase; font-weight:600;">
                Premium Real Estate
            </div>
            <h1 class="fw-bold mb-4" style="font-size:3.5rem; color:#fff; line-height:1.15;">Find your<br><span style="color:#ffd700;">perfect home.</span></h1>
            <p class="lead mb-5" style="color:#e8f5f3; font-size:1.25rem; max-width:600px; margin:0 auto;">
                Discover handpicked villas, apartments, and homes. Browse verified listings, explore on the map, and book a tour in seconds.
            </p>
            <a href="index.php" class="btn btn-primary btn-lg px-5 py-3 rounded-pill fw-bold shadow-sm me-2" style="background:#16c8b9; border-color:#16c8b9; color:#073b3a;">
                <i class="fas fa-search me-2"></i>Browse Properties
            </a>
            <a href="search.php" class="btn btn-outline-light btn-lg px-5 py-3 rounded-pill fw-bold me-2">Advanced Search</a>
           
        </div>
    </section>

    <footer class="mt-auto">
        <div class="footer-content" style="background:#073b3a;">
            <div class="container py-4">
                <div class="row text-center text-md-start">
                    <div class="col-md-4 mb-3">
                        <h4 class="navbar-brand text-white mb-2" style="font-size:2rem;">Relocate</h4>
                        <p class="text-white-50 small">Making your real estate journey smooth and hassle-free.</p>
                    </div>
                    <div class="col-md-4 mb-3">
                        <h5 class="text-white">Quick Links</h5>
                        <ul class="list-unstyled small">
                            <li><a href="index.php" class="text-white-50 text-decoration-none">Home</a></li>
                            <li><a href="search.php" class="text-white-50 text-decoration-none">Search Properties</a></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
