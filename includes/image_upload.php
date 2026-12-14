<?php
// includes/image_upload.php - Simple, beginner-friendly local image upload & cleanup helpers.

define('ESTATE_IMAGE_DIR', __DIR__ . '/../image');
define('ESTATE_MAX_IMAGE_SIZE', 5 * 1024 * 1024); // 5 MB

/**
 * Validate and save one uploaded image file into the local image/ folder.
 * Returns ['success' => true, 'filename' => string] or ['success' => false, 'error' => string].
 */
function upload_estate_image(array $file): array {
    $errorCode = $file['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($errorCode !== UPLOAD_ERR_OK) {
        $messages = [
            UPLOAD_ERR_INI_SIZE   => 'Image exceeds server upload size limit.',
            UPLOAD_ERR_FORM_SIZE  => 'Image exceeds form upload size limit.',
            UPLOAD_ERR_PARTIAL    => 'Image was only partially uploaded.',
            UPLOAD_ERR_NO_FILE    => 'No image file was selected.',
            UPLOAD_ERR_NO_TMP_DIR => 'Server temporary folder is missing.',
            UPLOAD_ERR_CANT_WRITE => 'Failed to save image to disk.',
        ];
        return ['success' => false, 'error' => $messages[$errorCode] ?? 'Image upload failed.'];
    }

    $tmpPath = $file['tmp_name'] ?? '';
    if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
        return ['success' => false, 'error' => 'Invalid uploaded file.'];
    }

    $size = (int)($file['size'] ?? 0);
    if ($size <= 0 || $size > ESTATE_MAX_IMAGE_SIZE) {
        return ['success' => false, 'error' => 'Each image must be between 1 byte and 5 MB.'];
    }

    // Validate actual image content (never trust browser-supplied MIME type or filename)
    $imageInfo = @getimagesize($tmpPath);
    if ($imageInfo === false) {
        return ['success' => false, 'error' => 'Uploaded file is not a valid image.'];
    }

    $allowedTypes = [
        IMAGETYPE_JPEG => ['jpg', 'jpeg'],
        IMAGETYPE_PNG  => ['png'],
        IMAGETYPE_WEBP => ['webp'],
    ];

    $detectedType = $imageInfo[2] ?? 0;
    if (!isset($allowedTypes[$detectedType])) {
        return ['success' => false, 'error' => 'Only JPG, JPEG, PNG, and WEBP images are allowed.'];
    }

    $originalExt = strtolower(pathinfo((string)($file['name'] ?? ''), PATHINFO_EXTENSION));
    if (!in_array($originalExt, $allowedTypes[$detectedType], true)) {
        return ['success' => false, 'error' => 'Image file extension does not match its actual image format.'];
    }

    if (!is_dir(ESTATE_IMAGE_DIR)) {
        mkdir(ESTATE_IMAGE_DIR, 0755, true);
    }

    $newFilename = uniqid('estate_', true) . '.' . $originalExt;
    $destination = ESTATE_IMAGE_DIR . DIRECTORY_SEPARATOR . $newFilename;

    if (!move_uploaded_file($tmpPath, $destination)) {
        return ['success' => false, 'error' => 'Could not move uploaded image to the image/ folder.'];
    }

    return ['success' => true, 'filename' => $newFilename];
}

/**
 * Convert $_FILES['images'] (multiple file input) into a simple list of single-file arrays.
 */
function normalize_image_files(array $filesField): array {
    $files = [];
    if (!isset($filesField['name'])) {
        return $files;
    }

    if (!is_array($filesField['name'])) {
        if (($filesField['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $files[] = $filesField;
        }
        return $files;
    }

    $total = count($filesField['name']);
    for ($i = 0; $i < $total; $i++) {
        if (($filesField['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        $files[] = [
            'name'     => $filesField['name'][$i] ?? '',
            'type'     => $filesField['type'][$i] ?? '',
            'tmp_name' => $filesField['tmp_name'][$i] ?? '',
            'error'    => $filesField['error'][$i] ?? UPLOAD_ERR_NO_FILE,
            'size'     => $filesField['size'][$i] ?? 0,
        ];
    }

    return $files;
}

/**
 * Delete a local image file from image/ only if no estate or gallery row still uses it.
 */
function delete_local_image_if_unused(PDO $pdo, string $filename): void {
    $safeName = basename(trim($filename));
    if ($safeName === '' || strpos($safeName, '..') !== false) {
        return;
    }

    $stmt1 = $pdo->prepare('SELECT COUNT(*) FROM properties WHERE image_url = ?');
    $stmt1->execute([$safeName]);
    if ((int)$stmt1->fetchColumn() > 0) {
        return;
    }

    $stmt2 = $pdo->prepare('SELECT COUNT(*) FROM property_images WHERE image_url = ?');
    $stmt2->execute([$safeName]);
    if ((int)$stmt2->fetchColumn() > 0) {
        return;
    }

    $fullPath = ESTATE_IMAGE_DIR . DIRECTORY_SEPARATOR . $safeName;
    if (is_file($fullPath)) {
        @unlink($fullPath);
    }
}
