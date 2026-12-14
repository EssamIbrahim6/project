<?php
// admin_actions.php - Server-side Admin actions (Estates CRUD, local image uploads, Booking transitions).
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/image_upload.php';

require_admin($pdo);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: admin.php');
    exit;
}

if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    $_SESSION['flash_error'] = 'Invalid security token. Please refresh and try again.';
    header('Location: admin.php');
    exit;
}

$action = $_POST['action'] ?? '';

/**
 * Validate and sanitize estate form fields.
 */
function parse_estate_input(array $post): array {
    $errors = [];

    $title         = trim((string)($post['title'] ?? ''));
    $location      = trim((string)($post['location'] ?? ''));
    $city          = trim((string)($post['city'] ?? ''));
    $description   = trim((string)($post['description'] ?? ''));
    $priceRaw      = trim((string)($post['price'] ?? ''));
    $pricePeriod   = trim((string)($post['price_period'] ?? 'total'));
    $propertyType  = trim((string)($post['property_type'] ?? ''));
    $status        = trim((string)($post['status'] ?? ''));
    $bedsRaw       = trim((string)($post['beds'] ?? '0'));
    $bathsRaw      = trim((string)($post['baths'] ?? '0'));
    $sqftRaw       = trim((string)($post['sqft'] ?? '0'));
    $isAvailable   = isset($post['is_available']) ? 1 : 0;
    $isFurnished   = isset($post['is_furnished']) ? 1 : 0;
    $featured      = isset($post['featured']) ? 1 : 0;
    $virtualTour   = trim((string)($post['virtual_tour_url'] ?? ''));
    $latRaw        = trim((string)($post['latitude'] ?? ''));
    $lngRaw        = trim((string)($post['longitude'] ?? ''));

    if ($title === '' || mb_strlen($title) > 100) {
        $errors[] = 'Title is required and must be 100 characters or fewer.';
    }
    if ($location === '' || mb_strlen($location) > 100) {
        $errors[] = 'Location is required and must be 100 characters or fewer.';
    }
    if (mb_strlen($city) > 100) {
        $errors[] = 'City must be 100 characters or fewer.';
    }
    if (!is_numeric($priceRaw) || (float)$priceRaw <= 0) {
        $errors[] = 'Price must be a positive number.';
    }
    if (!in_array($pricePeriod, ['total', 'monthly'], true)) {
        $errors[] = 'Invalid price period.';
    }
    if (!in_array($propertyType, ['Apartment', 'Villa', 'House'], true)) {
        $errors[] = 'Invalid property type.';
    }
    if (!in_array($status, ['For Sale', 'For Rent'], true)) {
        $errors[] = 'Invalid listing status.';
    }
    if (!is_numeric($bedsRaw) || (int)$bedsRaw < 0) {
        $errors[] = 'Beds must be 0 or greater.';
    }
    if (!is_numeric($bathsRaw) || (int)$bathsRaw < 0) {
        $errors[] = 'Baths must be 0 or greater.';
    }
    if (!is_numeric($sqftRaw) || (int)$sqftRaw <= 0) {
        $errors[] = 'Square feet must be a positive integer.';
    }
    if ($virtualTour !== '' && !filter_var($virtualTour, FILTER_VALIDATE_URL)) {
        $errors[] = 'Virtual tour URL must be a valid URL.';
    }
    if ($latRaw !== '' && (!is_numeric($latRaw) || (float)$latRaw < -90 || (float)$latRaw > 90)) {
        $errors[] = 'Latitude must be between -90 and 90.';
    }
    if ($lngRaw !== '' && (!is_numeric($lngRaw) || (float)$lngRaw < -180 || (float)$lngRaw > 180)) {
        $errors[] = 'Longitude must be between -180 and 180.';
    }

    return [
        'errors' => $errors,
        'data'   => [
            'title'            => $title,
            'location'         => $location,
            'city'             => $city !== '' ? $city : null,
            'description'      => $description !== '' ? $description : null,
            'price'            => round((float)$priceRaw, 2),
            'price_period'     => $pricePeriod,
            'property_type'    => $propertyType,
            'status'           => $status,
            'beds'             => (int)$bedsRaw,
            'baths'            => (int)$bathsRaw,
            'sqft'             => (int)$sqftRaw,
            'is_available'     => $isAvailable,
            'is_furnished'     => $isFurnished,
            'featured'         => $featured,
            'virtual_tour_url' => $virtualTour !== '' ? $virtualTour : null,
            'latitude'         => $latRaw !== '' ? (float)$latRaw : null,
            'longitude'        => $lngRaw !== '' ? (float)$lngRaw : null,
        ],
    ];
}

// =========================================================================
// CREATE ESTATE
// =========================================================================
if ($action === 'create_estate') {
    $parsed = parse_estate_input($_POST);
    $errors = $parsed['errors'];
    $data   = $parsed['data'];

    $uploadedFiles = isset($_FILES['images']) ? normalize_image_files($_FILES['images']) : [];
    $savedFilenames = [];

    if (empty($errors) && !empty($uploadedFiles)) {
        foreach ($uploadedFiles as $file) {
            $res = upload_estate_image($file);
            if (!$res['success']) {
                $errors[] = $res['error'];
                break;
            }
            $savedFilenames[] = $res['filename'];
        }
    }

    if (!empty($errors)) {
        foreach ($savedFilenames as $fname) {
            delete_local_image_if_unused($pdo, $fname);
        }
        $_SESSION['flash_error'] = implode(' ', $errors);
        header('Location: admin.php?tab=estates');
        exit;
    }

    $coverFilename = !empty($savedFilenames) ? $savedFilenames[0] : '';
    $sourceRef = 'admin_' . bin2hex(random_bytes(8));

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare('
            INSERT INTO properties (
                title, location, city, description, price, price_period,
                property_type, status, is_available, is_furnished, featured,
                source_ref, beds, baths, sqft, image_url, virtual_tour_url,
                latitude, longitude
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ');
        $stmt->execute([
            $data['title'],
            $data['location'],
            $data['city'],
            $data['description'],
            $data['price'],
            $data['price_period'],
            $data['property_type'],
            $data['status'],
            $data['is_available'],
            $data['is_furnished'],
            $data['featured'],
            $sourceRef,
            $data['beds'],
            $data['baths'],
            $data['sqft'],
            $coverFilename,
            $data['virtual_tour_url'],
            $data['latitude'],
            $data['longitude'],
        ]);

        $newPropertyId = (int)$pdo->lastInsertId();

        if (!empty($savedFilenames)) {
            $stmtImg = $pdo->prepare('
                INSERT INTO property_images (property_id, image_url, is_cover, sort_order)
                VALUES (?, ?, ?, ?)
            ');
            foreach ($savedFilenames as $idx => $fname) {
                $stmtImg->execute([
                    $newPropertyId,
                    $fname,
                    $idx === 0 ? 1 : 0,
                    $idx,
                ]);
            }
        }

        $pdo->commit();
        $_SESSION['flash_success'] = 'Estate "' . $data['title'] . '" created successfully.';
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        foreach ($savedFilenames as $fname) {
            delete_local_image_if_unused($pdo, $fname);
        }
        $_SESSION['flash_error'] = 'Failed to create estate. Please try again.';
    }

    header('Location: admin.php?tab=estates');
    exit;
}

// =========================================================================
// UPDATE ESTATE
// =========================================================================
if ($action === 'update_estate') {
    $propertyId = isset($_POST['property_id']) ? (int)$_POST['property_id'] : 0;
    if ($propertyId <= 0) {
        $_SESSION['flash_error'] = 'Invalid estate ID.';
        header('Location: admin.php?tab=estates');
        exit;
    }

    $parsed = parse_estate_input($_POST);
    $errors = $parsed['errors'];
    $data   = $parsed['data'];

    $uploadedFiles = isset($_FILES['images']) ? normalize_image_files($_FILES['images']) : [];
    $savedFilenames = [];

    if (empty($errors) && !empty($uploadedFiles)) {
        foreach ($uploadedFiles as $file) {
            $res = upload_estate_image($file);
            if (!$res['success']) {
                $errors[] = $res['error'];
                break;
            }
            $savedFilenames[] = $res['filename'];
        }
    }

    if (!empty($errors)) {
        foreach ($savedFilenames as $fname) {
            delete_local_image_if_unused($pdo, $fname);
        }
        $_SESSION['flash_error'] = implode(' ', $errors);
        header('Location: admin.php?tab=estates&edit_id=' . $propertyId);
        exit;
    }

    $removeIds = [];
    if (!empty($_POST['remove_image_ids']) && is_array($_POST['remove_image_ids'])) {
        foreach ($_POST['remove_image_ids'] as $rid) {
            if ((int)$rid > 0) {
                $removeIds[] = (int)$rid;
            }
        }
    }
    $coverImageId = isset($_POST['cover_image_id']) ? (int)$_POST['cover_image_id'] : 0;
    $removedFilenames = [];

    try {
        $pdo->beginTransaction();

        $stmtProp = $pdo->prepare('SELECT id, image_url FROM properties WHERE id = ? FOR UPDATE');
        $stmtProp->execute([$propertyId]);
        $existingProp = $stmtProp->fetch();
        if (!$existingProp) {
            $pdo->rollBack();
            foreach ($savedFilenames as $fname) {
                delete_local_image_if_unused($pdo, $fname);
            }
            $_SESSION['flash_error'] = 'Estate not found.';
            header('Location: admin.php?tab=estates');
            exit;
        }

        // Remove selected existing images
        if (!empty($removeIds)) {
            $placeholders = implode(',', array_fill(0, count($removeIds), '?'));
            $params = array_merge([$propertyId], $removeIds);
            $stmtFetchRem = $pdo->prepare("SELECT image_url FROM property_images WHERE property_id = ? AND id IN ($placeholders)");
            $stmtFetchRem->execute($params);
            $removedFilenames = $stmtFetchRem->fetchAll(PDO::FETCH_COLUMN);

            $stmtDelRem = $pdo->prepare("DELETE FROM property_images WHERE property_id = ? AND id IN ($placeholders)");
            $stmtDelRem->execute($params);
        }

        // Insert newly uploaded images
        if (!empty($savedFilenames)) {
            $stmtMaxOrder = $pdo->prepare('SELECT COALESCE(MAX(sort_order), -1) FROM property_images WHERE property_id = ?');
            $stmtMaxOrder->execute([$propertyId]);
            $nextOrder = (int)$stmtMaxOrder->fetchColumn() + 1;

            $stmtImg = $pdo->prepare('
                INSERT INTO property_images (property_id, image_url, is_cover, sort_order)
                VALUES (?, ?, 0, ?)
            ');
            foreach ($savedFilenames as $fname) {
                $stmtImg->execute([$propertyId, $fname, $nextOrder++]);
            }
        }

        // Determine cover image from remaining + newly added images
        $stmtAllImgs = $pdo->prepare('SELECT id, image_url, is_cover FROM property_images WHERE property_id = ? ORDER BY sort_order ASC, id ASC');
        $stmtAllImgs->execute([$propertyId]);
        $remainingImgs = $stmtAllImgs->fetchAll();

        $newCoverFilename = $existingProp['image_url'];
        if (in_array($newCoverFilename, $removedFilenames, true)) {
            $newCoverFilename = '';
        }

        if (!empty($remainingImgs)) {
            $chosenId = 0;
            foreach ($remainingImgs as $img) {
                if ($coverImageId > 0 && (int)$img['id'] === $coverImageId) {
                    $chosenId = (int)$img['id'];
                    $newCoverFilename = $img['image_url'];
                    break;
                }
            }
            if ($chosenId === 0) {
                foreach ($remainingImgs as $img) {
                    if ((int)$img['is_cover'] === 1) {
                        $chosenId = (int)$img['id'];
                        $newCoverFilename = $img['image_url'];
                        break;
                    }
                }
            }
            if ($chosenId === 0) {
                $chosenId = (int)$remainingImgs[0]['id'];
                $newCoverFilename = $remainingImgs[0]['image_url'];
            }

            $pdo->prepare('UPDATE property_images SET is_cover = 0 WHERE property_id = ?')->execute([$propertyId]);
            $pdo->prepare('UPDATE property_images SET is_cover = 1 WHERE id = ? AND property_id = ?')->execute([$chosenId, $propertyId]);
        }

        $stmtUpd = $pdo->prepare('
            UPDATE properties SET
                title = ?, location = ?, city = ?, description = ?, price = ?, price_period = ?,
                property_type = ?, status = ?, is_available = ?, is_furnished = ?, featured = ?,
                beds = ?, baths = ?, sqft = ?, image_url = ?, virtual_tour_url = ?,
                latitude = ?, longitude = ?
            WHERE id = ?
        ');
        $stmtUpd->execute([
            $data['title'],
            $data['location'],
            $data['city'],
            $data['description'],
            $data['price'],
            $data['price_period'],
            $data['property_type'],
            $data['status'],
            $data['is_available'],
            $data['is_furnished'],
            $data['featured'],
            $data['beds'],
            $data['baths'],
            $data['sqft'],
            $newCoverFilename,
            $data['virtual_tour_url'],
            $data['latitude'],
            $data['longitude'],
            $propertyId,
        ]);

        $pdo->commit();

        foreach ($removedFilenames as $remName) {
            delete_local_image_if_unused($pdo, $remName);
        }

        $_SESSION['flash_success'] = 'Estate "' . $data['title'] . '" updated successfully.';
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        foreach ($savedFilenames as $fname) {
            delete_local_image_if_unused($pdo, $fname);
        }
        $_SESSION['flash_error'] = 'Failed to update estate. Please try again.';
    }

    header('Location: admin.php?tab=estates');
    exit;
}

// =========================================================================
// DELETE ESTATE
// =========================================================================
if ($action === 'delete_estate') {
    $propertyId = isset($_POST['property_id']) ? (int)$_POST['property_id'] : 0;
    if ($propertyId <= 0) {
        $_SESSION['flash_error'] = 'Invalid estate ID.';
        header('Location: admin.php?tab=estates');
        exit;
    }

    $filesToCleanup = [];

    try {
        $pdo->beginTransaction();

        $stmtProp = $pdo->prepare('SELECT id, title, image_url FROM properties WHERE id = ? FOR UPDATE');
        $stmtProp->execute([$propertyId]);
        $prop = $stmtProp->fetch();
        if (!$prop) {
            $pdo->rollBack();
            $_SESSION['flash_error'] = 'Estate not found.';
            header('Location: admin.php?tab=estates');
            exit;
        }

        $stmtImgs = $pdo->prepare('SELECT image_url FROM property_images WHERE property_id = ?');
        $stmtImgs->execute([$propertyId]);
        $filesToCleanup = $stmtImgs->fetchAll(PDO::FETCH_COLUMN);
        if (!empty($prop['image_url'])) {
            $filesToCleanup[] = $prop['image_url'];
        }
        $filesToCleanup = array_unique($filesToCleanup);

        $pdo->prepare('DELETE FROM property_images WHERE property_id = ?')->execute([$propertyId]);
        $pdo->prepare('DELETE FROM property_amenities WHERE property_id = ?')->execute([$propertyId]);
        $pdo->prepare('DELETE FROM favorites WHERE property_id = ?')->execute([$propertyId]);
        $pdo->prepare('DELETE FROM bookings WHERE property_id = ?')->execute([$propertyId]);
        $pdo->prepare('DELETE FROM properties WHERE id = ?')->execute([$propertyId]);

        $pdo->commit();

        foreach ($filesToCleanup as $fname) {
            delete_local_image_if_unused($pdo, $fname);
        }

        $_SESSION['flash_success'] = 'Estate "' . $prop['title'] . '" deleted successfully.';
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $_SESSION['flash_error'] = 'Failed to delete estate.';
    }

    header('Location: admin.php?tab=estates');
    exit;
}

// =========================================================================
// APPROVE BOOKING
// =========================================================================
if ($action === 'approve_booking') {
    $bookingId = isset($_POST['booking_id']) ? (int)$_POST['booking_id'] : 0;
    if ($bookingId <= 0) {
        $_SESSION['flash_error'] = 'Invalid booking ID.';
        header('Location: admin.php?tab=bookings');
        exit;
    }

    try {
        $pdo->beginTransaction();

        $stmtB = $pdo->prepare('SELECT id, property_id, status FROM bookings WHERE id = ? FOR UPDATE');
        $stmtB->execute([$bookingId]);
        $booking = $stmtB->fetch();

        if (!$booking) {
            $pdo->rollBack();
            $_SESSION['flash_error'] = 'Booking not found.';
            header('Location: admin.php?tab=bookings');
            exit;
        }

        if ($booking['status'] !== 'pending') {
            $pdo->rollBack();
            $_SESSION['flash_error'] = 'Only pending bookings can be approved.';
            header('Location: admin.php?tab=bookings');
            exit;
        }

        $stmtP = $pdo->prepare('SELECT id, is_available FROM properties WHERE id = ? FOR UPDATE');
        $stmtP->execute([(int)$booking['property_id']]);
        $prop = $stmtP->fetch();

        if (!$prop || (int)$prop['is_available'] !== 1) {
            $pdo->rollBack();
            $_SESSION['flash_error'] = 'Cannot approve booking: this estate is no longer available.';
            header('Location: admin.php?tab=bookings');
            exit;
        }

        $stmtConflict = $pdo->prepare("SELECT id FROM bookings WHERE property_id = ? AND status = 'approved' AND id <> ? FOR UPDATE");
        $stmtConflict->execute([(int)$booking['property_id'], $bookingId]);
        if ($stmtConflict->fetch()) {
            $pdo->rollBack();
            $_SESSION['flash_error'] = 'Cannot approve booking: another approved booking already exists for this estate.';
            header('Location: admin.php?tab=bookings');
            exit;
        }

        $pdo->prepare("UPDATE bookings SET status = 'approved' WHERE id = ?")->execute([$bookingId]);
        $pdo->prepare('UPDATE properties SET is_available = 0 WHERE id = ?')->execute([(int)$booking['property_id']]);

        $pdo->commit();
        $_SESSION['flash_success'] = 'Booking #' . $bookingId . ' approved and estate marked unavailable.';
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $_SESSION['flash_error'] = 'Failed to approve booking.';
    }

    header('Location: admin.php?tab=bookings');
    exit;
}

// =========================================================================
// REJECT BOOKING
// =========================================================================
if ($action === 'reject_booking') {
    $bookingId = isset($_POST['booking_id']) ? (int)$_POST['booking_id'] : 0;
    if ($bookingId <= 0) {
        $_SESSION['flash_error'] = 'Invalid booking ID.';
        header('Location: admin.php?tab=bookings');
        exit;
    }

    try {
        $pdo->beginTransaction();

        $stmtB = $pdo->prepare('SELECT id, status FROM bookings WHERE id = ? FOR UPDATE');
        $stmtB->execute([$bookingId]);
        $booking = $stmtB->fetch();

        if (!$booking) {
            $pdo->rollBack();
            $_SESSION['flash_error'] = 'Booking not found.';
            header('Location: admin.php?tab=bookings');
            exit;
        }

        if ($booking['status'] !== 'pending') {
            $pdo->rollBack();
            $_SESSION['flash_error'] = 'Only pending bookings can be rejected.';
            header('Location: admin.php?tab=bookings');
            exit;
        }

        $pdo->prepare("UPDATE bookings SET status = 'rejected' WHERE id = ?")->execute([$bookingId]);
        $pdo->commit();
        $_SESSION['flash_success'] = 'Booking #' . $bookingId . ' rejected.';
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $_SESSION['flash_error'] = 'Failed to reject booking.';
    }

    header('Location: admin.php?tab=bookings');
    exit;
}

$_SESSION['flash_error'] = 'Unknown admin action.';
header('Location: admin.php');
exit;
