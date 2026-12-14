<?php
// includes/auth.php - session, auth helpers, single-admin authorization, CSRF
if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
        'use_strict_mode' => true,
    ]);
}

define('ADMIN_EMAIL', 'essamibrahim@fci.bu.edu.eg');

function is_logged_in(): bool {
    return isset($_SESSION['user_id']) && (int)$_SESSION['user_id'] > 0;
}

function require_login(): void {
    if (!is_logged_in()) {
        header('Location: login.php');
        exit;
    }
}

function current_user_id(): ?int {
    return isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
}

/**
 * Fetch the currently authenticated user record from the database.
 * Cached per request; never trusts session-stored email or role claims.
 */
function current_user(PDO $pdo): ?array {
    static $cachedUserId = null;
    static $cachedUser = null;

    $uid = current_user_id();
    if ($uid === null || $uid <= 0) {
        return null;
    }

    if ($cachedUserId === $uid && $cachedUser !== null) {
        return $cachedUser;
    }

    $stmt = $pdo->prepare('SELECT id, first_name, last_name, email, created_at FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$uid]);
    $user = $stmt->fetch();

    if (!$user) {
        // Session references a deleted/non-existent user
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
        return null;
    }

    $cachedUserId = $uid;
    $cachedUser = $user;
    return $cachedUser;
}

/**
 * Strictly verify on the server whether the authenticated user is the sole administrator.
 */
function is_admin(?PDO $pdo = null): bool {
    if (!is_logged_in()) {
        return false;
    }
    if ($pdo === null) {
        if (isset($GLOBALS['pdo']) && $GLOBALS['pdo'] instanceof PDO) {
            $pdo = $GLOBALS['pdo'];
        } else {
            return false;
        }
    }
    $user = current_user($pdo);
    if (!$user || empty($user['email'])) {
        return false;
    }
    return hash_equals(strtolower(ADMIN_EMAIL), strtolower(trim((string)$user['email'])));
}

/**
 * Enforce single-admin authorization on every admin page and endpoint.
 */
function require_admin(PDO $pdo, bool $isJson = false): void {
    if (!is_logged_in()) {
        if ($isJson) {
            http_response_code(401);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'message' => 'Authentication required.']);
            exit;
        }
        $_SESSION['flash_error'] = 'Please log in to access the Admin Dashboard.';
        header('Location: login.php?redirect=admin.php');
        exit;
    }

    if (!is_admin($pdo)) {
        if ($isJson) {
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'message' => 'Access denied. Administrator privileges required.']);
            exit;
        }
        http_response_code(403);
        $_SESSION['flash_error'] = 'Access denied. Administrator privileges required.';
        header('Location: index.php');
        exit;
    }
}

function generate_csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf_token($token): bool {
    if (empty($_SESSION['csrf_token']) || empty($token) || !is_string($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

function csrf_field(): void {
    $token = generate_csrf_token();
    echo '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token, ENT_QUOTES, 'UTF-8') . '">';
}

function e($str): string {
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

/**
 * Build a safe local image path (image/<filename>) for an estate image filename.
 * Returns empty string if no filename is set.
 */
function estate_image_path(?string $filename): string {
    $name = basename(trim((string)$filename));
    if ($name === '') {
        return '';
    }
    return 'image/' . rawurlencode($name);
}
