<?php
// booking.php - Create or cancel a property tour booking.
// Enforces Rules A, B, C, D with DB transactions, FOR UPDATE row locking, and unique constraints.
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

$isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
       || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false)
       || isset($_POST['ajax']);

if (!is_logged_in()) {
    if ($isAjax) {
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success'   => false,
            'logged_in' => false,
            'message'   => 'Please log in to book a tour.',
            'login_url' => 'login.php',
        ]);
        exit;
    }
    $_SESSION['flash_error'] = 'Please log in to book a tour.';
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$csrf_token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
if (!verify_csrf_token($csrf_token)) {
    if ($isAjax) {
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'message' => 'Invalid security token. Please refresh the page.']);
        exit;
    }
    $_SESSION['flash_error'] = 'Invalid security token. Please try again.';
    header('Location: ' . ($_POST['return_url'] ?? 'index.php'));
    exit;
}

$user_id = (int)current_user_id();
$action  = $_POST['action'] ?? 'create';
$return_url = $_POST['return_url'] ?? 'index.php';

// Always validate the return URL is a local page (no open redirect).
$allowed_returns = ['index.php', 'search.php', 'details.php', 'profile.php', 'favorites.php'];
$return_path = parse_url($return_url, PHP_URL_PATH);
$return_file = basename((string)$return_path);
if (!in_array($return_file, $allowed_returns, true)) {
    $return_url = 'index.php';
}

// =========================================================================
// CANCEL BOOKING (Rule D)
// =========================================================================
if ($action === 'cancel') {
    $booking_id = isset($_POST['booking_id']) ? (int)$_POST['booking_id'] : 0;
    if ($booking_id <= 0) {
        if ($isAjax) {
            http_response_code(400);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'message' => 'Invalid booking.']);
            exit;
        }
        $_SESSION['flash_error'] = 'Invalid booking.';
        header('Location: profile.php?tab=tours');
        exit;
    }

    try {
        $pdo->beginTransaction();

        // Lock booking row and verify ownership (IDOR protection)
        $stmt = $pdo->prepare('SELECT id, user_id, property_id, status FROM bookings WHERE id = ? AND user_id = ? FOR UPDATE');
        $stmt->execute([$booking_id, $user_id]);
        $booking = $stmt->fetch();

        if (!$booking) {
            $pdo->rollBack();
            if ($isAjax) {
                http_response_code(404);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['success' => false, 'message' => 'Booking not found.']);
                exit;
            }
            $_SESSION['flash_error'] = 'Booking not found.';
            header('Location: profile.php?tab=tours');
            exit;
        }

        // Eligible statuses: pending and approved
        if (!in_array($booking['status'], ['pending', 'approved'], true)) {
            $pdo->rollBack();
            if ($isAjax) {
                http_response_code(422);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['success' => false, 'message' => 'Only pending or approved bookings can be cancelled.']);
                exit;
            }
            $_SESSION['flash_error'] = 'Only pending or approved bookings can be cancelled.';
            header('Location: profile.php?tab=tours');
            exit;
        }

        // Lock associated property row
        $stmtProp = $pdo->prepare('SELECT id, is_available FROM properties WHERE id = ? FOR UPDATE');
        $stmtProp->execute([(int)$booking['property_id']]);
        $prop = $stmtProp->fetch();

        // Update status to cancelled (never delete booking record)
        $stmtUpd = $pdo->prepare("UPDATE bookings SET status = 'cancelled' WHERE id = ? AND user_id = ?");
        $stmtUpd->execute([$booking_id, $user_id]);

        // If an approved booking was cancelled, restore property availability
        // provided no other active booking exists for that property.
        if ($prop && $booking['status'] === 'approved') {
            $stmtOther = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE property_id = ? AND id <> ? AND status IN ('pending', 'approved')");
            $stmtOther->execute([(int)$booking['property_id'], $booking_id]);
            if ((int)$stmtOther->fetchColumn() === 0) {
                $stmtAvail = $pdo->prepare('UPDATE properties SET is_available = 1 WHERE id = ?');
                $stmtAvail->execute([(int)$booking['property_id']]);
            }
        }

        $pdo->commit();

        if ($isAjax) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => true, 'message' => 'Booking cancelled successfully.']);
            exit;
        }
        $_SESSION['flash_success'] = 'Booking cancelled successfully.';
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($isAjax) {
            http_response_code(500);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'message' => 'Cancellation failed. Please try again.']);
            exit;
        }
        $_SESSION['flash_error'] = 'Cancellation failed. Please try again.';
    }

    header('Location: profile.php?tab=tours');
    exit;
}

// =========================================================================
// CREATE BOOKING (Rules A, B, C + Concurrency Protection)
// =========================================================================
$property_id  = isset($_POST['property_id']) ? (int)$_POST['property_id'] : 0;
$booking_date = trim($_POST['booking_date'] ?? '');
$message      = trim($_POST['message'] ?? '');

$sendError = function ($messageText, $statusCode = 422, $field = null) use ($isAjax, $return_url, $booking_date, $message) {
    $_SESSION['flash_error'] = $messageText;
    if ($field === 'booking_date') {
        $_SESSION['booking_date_error'] = $messageText;
    }
    $_SESSION['old_booking_date'] = $booking_date;
    $_SESSION['old_message']      = $message;

    if ($isAjax) {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => false,
            'message' => $messageText,
            'field'   => $field,
        ]);
        exit;
    }
    header('Location: ' . $return_url);
    exit;
};

if ($property_id <= 0) {
    $sendError('Invalid property.', 400, 'property_id');
}

// Mandatory Server-Side Date Validations
if ($booking_date === '') {
    $sendError('Please select a booking date.', 422, 'booking_date');
}
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $booking_date)) {
    $sendError('Invalid date format. Please select a valid date.', 422, 'booking_date');
}
$dt = DateTime::createFromFormat('Y-m-d', $booking_date);
$dtErrors = DateTime::getLastErrors();
if (!$dt || ($dtErrors && ($dtErrors['warning_count'] > 0 || $dtErrors['error_count'] > 0)) || $dt->format('Y-m-d') !== $booking_date) {
    $sendError('Invalid calendar date. Please select a valid date.', 422, 'booking_date');
}
$today = date('Y-m-d');
if ($booking_date < $today) {
    $sendError('Please select today or a future date.', 422, 'booking_date');
}
if (mb_strlen($message) > 1000) {
    $sendError('Message must not exceed 1000 characters.', 422, 'message');
}

try {
    $pdo->beginTransaction();

    // 1. Lock user row to serialize concurrent booking requests by the same user
    $stmtUser = $pdo->prepare('SELECT id FROM users WHERE id = ? FOR UPDATE');
    $stmtUser->execute([$user_id]);
    if (!$stmtUser->fetch()) {
        $pdo->rollBack();
        $sendError('User account not found.', 401);
    }

    // 2. Lock property row to serialize concurrent booking requests for the same estate
    $stmtProp = $pdo->prepare('SELECT id, is_available FROM properties WHERE id = ? FOR UPDATE');
    $stmtProp->execute([$property_id]);
    $property = $stmtProp->fetch();
    if (!$property) {
        $pdo->rollBack();
        $sendError('Property not found.', 404, 'property_id');
    }
    if ((int)$property['is_available'] !== 1) {
        $pdo->rollBack();
        $sendError('This property is currently unavailable for booking.', 422);
    }

    // 3. Rule A: One active booking per estate per user
    $stmtRuleA = $pdo->prepare(
        "SELECT id FROM bookings WHERE user_id = ? AND property_id = ? AND status IN ('pending', 'approved') LIMIT 1 FOR UPDATE"
    );
    $stmtRuleA->execute([$user_id, $property_id]);
    if ($stmtRuleA->fetch()) {
        $pdo->rollBack();
        $sendError('You already have an active booking for this property.', 422);
    }

    // 4. Rule B: One active booking per user across the entire system
    $stmtRuleB = $pdo->prepare(
        "SELECT id FROM bookings WHERE user_id = ? AND status IN ('pending', 'approved') LIMIT 1 FOR UPDATE"
    );
    $stmtRuleB->execute([$user_id]);
    if ($stmtRuleB->fetch()) {
        $pdo->rollBack();
        $sendError('You already have an active booking. Please cancel it or wait for a decision before booking another property.', 422);
    }

    // 5. Rule C: One active reservation per estate
    $stmtRuleC = $pdo->prepare(
        "SELECT id FROM bookings WHERE property_id = ? AND status IN ('pending', 'approved') LIMIT 1 FOR UPDATE"
    );
    $stmtRuleC->execute([$property_id]);
    if ($stmtRuleC->fetch()) {
        $pdo->rollBack();
        $sendError('This property already has an active booking and cannot be reserved right now.', 422);
    }

    // 6. Insert pending booking
    $stmtIns = $pdo->prepare(
        'INSERT INTO bookings (user_id, property_id, booking_date, message, status) VALUES (?, ?, ?, ?, ?)'
    );
    $stmtIns->execute([$user_id, $property_id, $booking_date, $message, 'pending']);

    $pdo->commit();

    unset($_SESSION['old_booking_date'], $_SESSION['old_message'], $_SESSION['booking_date_error']);
    $_SESSION['flash_success'] = 'Tour booked successfully.';

    if ($isAjax) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success'      => true,
            'message'      => 'Tour booked successfully.',
            'booking_date' => $booking_date,
        ]);
        exit;
    }
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    // Handle DB-level unique constraint violation (SQLSTATE 23000)
    if ((string)$e->getCode() === '23000') {
        $sendError('A conflicting active booking already exists for your account or this property.', 409);
    }
    $sendError('Booking could not be saved. Please try again later.', 500);
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $sendError('Booking could not be saved. Please try again later.', 500);
}

header('Location: ' . $return_url);
exit;
