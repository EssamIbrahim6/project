<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid request.';
    } else {
        $first_name = trim($_POST['first_name'] ?? '');
        $last_name  = trim($_POST['last_name'] ?? '');
        $email      = trim($_POST['email'] ?? '');
        $password   = $_POST['password'] ?? '';
        $terms      = isset($_POST['terms']);

        if ($first_name === '' || $last_name === '' || $email === '' || $password === '') {
            $errors[] = 'All fields are required.';
        }
        if (!$terms) {
            $errors[] = 'You must agree to the Terms and Conditions.';
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Invalid email format.';
        }
        if (empty($errors)) {
            // check duplicate
            $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $errors[] = 'Email already registered.';
            }
        }
        if (empty($errors)) {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare('INSERT INTO users (first_name, last_name, email, password) VALUES (?, ?, ?, ?)');
            try {
                $stmt->execute([$first_name, $last_name, $email, $hash]);
                $success = true;
            } catch (Exception $e) {
                $errors[] = 'Registration failed.';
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
    <title>Relocate - Sign Up</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;700&family=Yellowtail&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="bg-light auth-page">
    
    <div class="container h-100 d-flex justify-content-center align-items-center py-5">
        <div class="card border-0 shadow-lg rounded-4 overflow-hidden" style="max-width: 900px; width: 100%;">
            <div class="row g-0 h-100">
                <!-- Form Side -->
                <div class="col-md-6 p-5 bg-white d-flex flex-column justify-content-center order-2 order-md-1">
                    <div class="text-center mb-4">
                        <a href="index.php" class="navbar-brand fs-1 text-primary d-block mb-2">Relocate</a>
                        <h4 class="fw-bold">Create Account</h4>
                        <p class="text-muted small">Join us to find your dream property</p>
                    </div>
                    
                    <?php if ($success): ?>
                        <div class="alert alert-success">Registration successful. <a href="login.php">Login here</a>.</div>
                    <?php endif; ?>
                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger">
                            <?php foreach ($errors as $err): ?>
                                <div><?php echo e($err); ?></div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    
                    <form action="signup.php" method="post">
                        <?php csrf_field(); ?>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label small fw-bold">First Name</label>
                                <input type="text" name="first_name" class="form-control bg-light border-0 py-2" placeholder="John" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-bold">Last Name</label>
                                <input type="text" name="last_name" class="form-control bg-light border-0 py-2" placeholder="Doe" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-bold">Email address</label>
                            <input type="email" name="email" class="form-control bg-light border-0 py-2" placeholder="name@example.com" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-bold">Password</label>
                            <input type="password" name="password" class="form-control bg-light border-0 py-2" placeholder="••••••••" required>
                        </div>
                        <div class="mb-4 form-check">
                            <input type="checkbox" class="form-check-input" id="terms" name="terms" required>
                            <label class="form-check-label small text-muted" for="terms">I agree to the Terms and Conditions</label>
                        </div>
                        <button type="submit" class="btn btn-primary w-100 rounded-pill py-2 fw-bold mb-3">Sign Up</button>
                        
                        <div class="text-center mt-3">
                            <p class="small text-muted">Already have an account? <a href="login.php" class="text-primary fw-bold text-decoration-none">Login</a></p>
                        </div>
                    </form>
                </div>
                <!-- Image Side -->
                <div class="col-md-6 d-none d-md-block bg-primary text-center position-relative order-1 order-md-2">
                    <img src="https://images.unsplash.com/photo-1512917774080-9991f1c4c750?auto=format&fit=crop&w=600&q=80" class="img-fluid h-100 object-fit-cover opacity-75" alt="Signup Image">
                    <div class="position-absolute top-50 start-50 translate-middle w-100 p-4">
                        <h2 class="font-yellowtail text-white mb-0" style="font-size: 3rem;">Start journey</h2>
                        <p class="text-white fw-light fs-5">Unlock exclusive properties.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

</body>
</html>
