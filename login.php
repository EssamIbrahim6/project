<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

$redirect = $_GET['redirect'] ?? $_POST['redirect'] ?? 'profile.php';
$allowed_redirects = ['index.php', 'search.php', 'details.php', 'profile.php', 'favorites.php', 'admin.php'];
$redirect_path = parse_url($redirect, PHP_URL_PATH);
$redirect_file = basename($redirect_path);
if (!in_array($redirect_file, $allowed_redirects, true)) {
    $redirect = 'profile.php';
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid request.';
    } else {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($email === '' || $password === '') {
            $errors[] = 'Email and password are required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Invalid email format.';
        } else {
            $stmt = $pdo->prepare('SELECT id, password FROM users WHERE email = ?');
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            if ($user && password_verify($password, $user['password'])) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = $user['id'];
                header('Location: ' . $redirect);
                exit;
            } else {
                $errors[] = 'Invalid email or password.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Relocate - Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;700&family=Yellowtail&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="bg-light auth-page">
    
    <div class="container h-100 d-flex justify-content-center align-items-center py-5">
        <div class="card border-0 shadow-lg rounded-4 overflow-hidden" style="max-width: 900px; width: 100%;">
            <div class="row g-0 h-100">
                <!-- Image Side -->
                <div class="col-md-6 d-none d-md-block bg-primary text-center position-relative">
                    <img src="https://images.unsplash.com/photo-1560518883-ce09059eeffa?auto=format&fit=crop&w=600&q=80" class="img-fluid h-100 object-fit-cover opacity-75" alt="Login Image">
                    <div class="position-absolute top-50 start-50 translate-middle w-100 p-4">
                        <h2 class="font-yellowtail text-white mb-0" style="font-size: 3rem;">Welcome back</h2>
                        <p class="text-white fw-light fs-5">Let'"'"'s find your next home.</p>
                    </div>
                </div>
                <!-- Form Side -->
                <div class="col-md-6 p-5 bg-white d-flex flex-column justify-content-center">
                    <div class="text-center mb-4">
                        <a href="index.php" class="navbar-brand fs-1 text-primary d-block mb-2">Relocate</a>
                        <h4 class="fw-bold">Sign In</h4>
                        <p class="text-muted small">Please login to your account</p>
                    </div>
                    
                    <?php if (!empty($_SESSION['flash_info'])): ?>
                        <div class="alert alert-info">
                            <i class="fa-solid fa-circle-info me-1"></i><?php echo e($_SESSION['flash_info']); unset($_SESSION['flash_info']); ?>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($_SESSION['flash_error'])): ?>
                        <div class="alert alert-danger">
                            <i class="fa-solid fa-circle-exclamation me-1"></i><?php echo e($_SESSION['flash_error']); unset($_SESSION['flash_error']); ?>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger">
                            <?php foreach ($errors as $err): ?>
                                <div><?php echo e($err); ?></div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    
                    <form action="login.php" method="post">
                        <?php csrf_field(); ?>
                        <input type="hidden" name="redirect" value="<?php echo e($redirect); ?>">
                        <div class="mb-3">
                            <label class="form-label small fw-bold">Email address</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-0"><i class="fas fa-envelope text-muted"></i></span>
                                <input type="email" name="email" class="form-control bg-light border-0 py-2" placeholder="name@example.com" required>
                            </div>
                        </div>
                        <div class="mb-4">
                            <label class="form-label small fw-bold">Password</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-0"><i class="fas fa-lock text-muted"></i></span>
                                <input type="password" name="password" class="form-control bg-light border-0 py-2" placeholder="••••••••" required>
                            </div>
                            <div class="text-end mt-1">
                                <a href="#" class="text-decoration-none small text-primary">Forgot password?</a>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary w-100 rounded-pill py-2 fw-bold mb-3">Login</button>
                        
                        <div class="text-center mt-3">
                            <p class="small text-muted">Don'"'"'t have an account? <a href="signup.php" class="text-primary fw-bold text-decoration-none">Sign Up</a></p>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

</body>
</html>
