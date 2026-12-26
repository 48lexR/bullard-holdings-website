<?php
// Storing and serving property photos and lease PDFs on the static_data
// volume. Apache serves ASSETS_DIR at ASSETS_URL (see assets.conf).

const ASSETS_DIR = '/var/www/assets';
const ASSETS_URL = '/assets';

// Detected type => extension saved on disk. The type comes from the file's
// contents, never from the name or the browser's claim.
const IMAGE_TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
const PDF_TYPES = ['application/pdf' => 'pdf'];

const MAX_IMAGE_MB = 15;
const MAX_PDF_MB = 20;
const MAX_IMAGES = 10; // photos per property; every property also needs one lease PDF

class UploadError extends RuntimeException {}

/**
 * Validates one entry from $_FILES and moves it into ASSETS_DIR/$subdir under
 * a random name. Returns the stored path relative to ASSETS_DIR.
 */
function store_upload(array $file, string $subdir, array $types, int $maxMb): string {
    $name = (string)($file['name'] ?? 'file');

    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new UploadError(match ($file['error']) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => "$name is too large.",
            UPLOAD_ERR_NO_FILE => 'Choose a file to upload.',
            UPLOAD_ERR_PARTIAL => "$name only partly uploaded. Try again.",
            default => "$name couldn't be uploaded (error {$file['error']}).",
        });
    }
    if ($file['size'] > $maxMb * 1024 * 1024) {
        throw new UploadError("$name is larger than $maxMb MB.");
    }

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset($types[$mime])) {
        $allowed = strtoupper(implode(', ', array_unique(array_values($types))));
        throw new UploadError("$name isn't a supported file. Use $allowed.");
    }
    if (str_starts_with($mime, 'image/') && @getimagesize($file['tmp_name']) === false) {
        throw new UploadError("$name isn't a readable image.");
    }

    $dir = ASSETS_DIR . '/' . $subdir;
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
        throw new UploadError('The server can\'t save files right now (assets folder not writable).');
    }

    $relative = $subdir . '/' . bin2hex(random_bytes(16)) . '.' . $types[$mime];
    if (!move_uploaded_file($file['tmp_name'], ASSETS_DIR . '/' . $relative)) {
        throw new UploadError("$name couldn't be saved on the server.");
    }
    return $relative;
}

/** Turns a multi-file input ($_FILES['images'] with name="images[]") into a list of single files. */
function uploaded_files(string $field): array {
    $f = $_FILES[$field] ?? null;
    if (!$f || !is_array($f['name'])) {
        return $f ? [$f] : [];
    }
    $files = [];
    foreach (array_keys($f['name']) as $i) {
        if ($f['error'][$i] === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        $files[] = [
            'name' => $f['name'][$i],
            'tmp_name' => $f['tmp_name'][$i],
            'error' => $f['error'][$i],
            'size' => $f['size'][$i],
        ];
    }
    return $files;
}

function asset_url(string $relative): string {
    return ASSETS_URL . '/' . $relative;
}

/** Deletes a stored file. Only touches paths this file created. */
function delete_asset(?string $relative): void {
    if ($relative !== null && preg_match('#^(images|leases)/[0-9a-f]{32}\.(jpg|png|webp|pdf)$#', $relative)) {
        @unlink(ASSETS_DIR . '/' . $relative);
    }
}

/** True when a POST was dropped for exceeding post_max_size (PHP empties $_POST and $_FILES). */
function post_too_large(): bool {
    return $_SERVER['REQUEST_METHOD'] === 'POST'
        && empty($_POST) && empty($_FILES)
        && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0;
}
