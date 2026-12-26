<?php
require_once __DIR__ . '/session.php';
require_login();
require_once __DIR__ . '/layout.php';
require_once __DIR__ . '/uploads.php';

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
$property = null;
if ($id !== false) {
    $stmt = $pdo->prepare('SELECT id, name, summary, description, lease_filename FROM properties WHERE id = ?');
    $stmt->execute([$id]);
    $property = $stmt->fetch();
}
if (!$property) {
    set_flash('That property no longer exists.', 'alert');
    header('Location: /admin.php');
    exit;
}
$self = '/admin-property.php?id=' . (int)$property['id'];

// Handle the forms below, then redirect so a refresh doesn't resubmit.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (post_too_large()) {
        set_flash('That upload is over the ' . ini_get('post_max_size') . 'B limit for one go. Upload fewer or smaller files at a time.', 'alert');
        header("Location: $self");
        exit;
    }
    if (!csrf_check($_POST['csrf_token'] ?? null)) {
        http_response_code(400);
        exit('Invalid request. Go back, reload the page and try again.');
    }

    $pid = (int)$property['id'];
    $imageId = filter_var($_POST['image_id'] ?? null, FILTER_VALIDATE_INT);

    switch ($_POST['action'] ?? '') {
        case 'update':
            $name = trim((string)($_POST['name'] ?? ''));
            $summary = trim((string)($_POST['summary'] ?? ''));
            $description = trim((string)($_POST['description'] ?? ''));
            if ($name === '' || $summary === '' || $description === '') {
                set_flash('The name, summary and full description can\'t be empty.', 'alert');
                break;
            }
            $pdo->prepare('UPDATE properties SET name = ?, summary = ?, description = ? WHERE id = ?')
                ->execute([$name, $summary, $description, $pid]);
            set_flash('Details saved.');
            break;

        case 'upload_images':
            $files = uploaded_files('images');
            if (!$files) {
                set_flash('Choose one or more photos to upload.', 'alert');
                break;
            }
            $count = $pdo->prepare('SELECT COUNT(*), COALESCE(MAX(sort_order), 0) FROM property_images WHERE property_id = ?');
            $count->execute([$pid]);
            [$existing, $next] = array_map('intval', $count->fetch(PDO::FETCH_NUM));
            $room = MAX_IMAGES - $existing;
            if (count($files) > $room) {
                set_flash($room === 0
                    ? 'This property already has ' . MAX_IMAGES . ' photos, the most allowed. Delete one to add another.'
                    : 'This property has ' . $existing . ' of ' . MAX_IMAGES . " photos, so you can add $room more. You picked " . count($files) . '. Nothing was uploaded.', 'alert');
                break;
            }
            $insert = $pdo->prepare('INSERT INTO property_images (property_id, filename, sort_order) VALUES (?, ?, ?)');
            $saved = 0;
            $errors = [];
            foreach ($files as $file) {
                try {
                    $insert->execute([$pid, store_upload($file, 'images', IMAGE_TYPES, MAX_IMAGE_MB), ++$next]);
                    $saved++;
                } catch (UploadError $e) {
                    $errors[] = $e->getMessage();
                }
            }
            $message = $saved ? ($saved === 1 ? '1 photo uploaded.' : "$saved photos uploaded.") : 'No photos uploaded.';
            set_flash(trim($message . ' ' . implode(' ', $errors)), $errors ? 'alert' : 'status');
            break;

        case 'cover_image':
            if ($imageId !== false) {
                $min = $pdo->prepare('SELECT MIN(sort_order) FROM property_images WHERE property_id = ?');
                $min->execute([$pid]);
                $pdo->prepare('UPDATE property_images SET sort_order = ? WHERE id = ? AND property_id = ?')
                    ->execute([(int)$min->fetchColumn() - 1, $imageId, $pid]);
                set_flash('Cover photo changed.');
            }
            break;

        case 'delete_image':
            if ($imageId !== false) {
                $stmt = $pdo->prepare('SELECT filename FROM property_images WHERE id = ? AND property_id = ?');
                $stmt->execute([$imageId, $pid]);
                if ($file = $stmt->fetchColumn()) {
                    $pdo->prepare('DELETE FROM property_images WHERE id = ?')->execute([$imageId]);
                    delete_asset($file);
                    set_flash('Photo deleted.');
                }
            }
            break;

        case 'upload_lease':
            try {
                $file = store_upload($_FILES['lease'] ?? [], 'leases', PDF_TYPES, MAX_PDF_MB);
                $pdo->prepare('UPDATE properties SET lease_filename = ? WHERE id = ?')->execute([$file, $pid]);
                delete_asset($property['lease_filename']);
                set_flash($property['lease_filename'] ? 'Lease replaced.' : 'Lease uploaded.');
            } catch (UploadError $e) {
                set_flash($e->getMessage(), 'alert');
            }
            break;
    }

    header("Location: $self");
    exit;
}

$stmt = $pdo->prepare('SELECT id, filename FROM property_images WHERE property_id = ? ORDER BY sort_order, id');
$stmt->execute([$property['id']]);
$images = $stmt->fetchAll();
$token = htmlspecialchars(csrf_token());
$hidden = '<input type="hidden" name="csrf_token" value="' . $token . '" />';
$room = MAX_IMAGES - count($images);

render_header('Edit ' . $property['name']);
?>
        <p class="back-link"><a href="/admin.php">All properties</a></p>
        <h1><?= htmlspecialchars($property['name']) ?></h1>
        <?php render_account_bar(); ?>
        <p><a href="/property.php?id=<?= (int)$property['id'] ?>">View the public page</a></p>
        <?php render_flash(); ?>

        <h2>Details</h2>
        <form action="<?= $self ?>" method="post">
          <?= $hidden ?>
          <input type="hidden" name="action" value="update" />
          <label for="name">Name</label>
          <input type="text" id="name" name="name" maxlength="255" required value="<?= htmlspecialchars($property['name']) ?>" />
          <label for="summary">Summary</label>
          <p class="hint" id="summary-hint">One or two sentences shown on the properties overview.</p>
          <textarea id="summary" name="summary" rows="2" maxlength="500" aria-describedby="summary-hint" required><?= htmlspecialchars($property['summary']) ?></textarea>
          <label for="description">Full description</label>
          <p class="hint" id="description-hint">Shown on the property's own page. Leave a blank line between paragraphs.</p>
          <textarea id="description" name="description" rows="10" aria-describedby="description-hint" required><?= htmlspecialchars($property['description']) ?></textarea>
          <input type="submit" value="Save details" />
        </form>

        <h2 id="photos">Photos (<?= count($images) ?> of <?= MAX_IMAGES ?>)</h2>
        <?php if (!$images): ?>
          <p>No photos yet. The first photo you upload becomes the cover shown on the overview.</p>
        <?php else: ?>
          <ul class="admin-photos">
            <?php foreach ($images as $i => $image): ?>
              <li>
                <img src="<?= htmlspecialchars(asset_url($image['filename'])) ?>" alt="Photo <?= $i + 1 ?>" />
                <form action="<?= $self ?>#photos" method="post" class="actions">
                  <?= $hidden ?>
                  <input type="hidden" name="image_id" value="<?= (int)$image['id'] ?>" />
                  <?php if ($i === 0): ?>
                    <span class="cover-badge">Cover photo</span>
                  <?php else: ?>
                    <button type="submit" name="action" value="cover_image" class="secondary">Make cover</button>
                  <?php endif; ?>
                  <button type="submit" name="action" value="delete_image" class="danger"
                          onclick="return confirm('Delete this photo?');">Delete</button>
                </form>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
        <?php if ($room > 0): ?>
          <form action="<?= $self ?>#photos" method="post" enctype="multipart/form-data">
            <?= $hidden ?>
            <input type="hidden" name="action" value="upload_images" />
            <label for="images">Add photos</label>
            <p class="hint" id="images-hint">Up to <?= $room ?> more (<?= MAX_IMAGES ?> per property). JPG, PNG or WebP, <?= MAX_IMAGE_MB ?> MB each.</p>
            <input type="file" id="images" name="images[]" accept="image/jpeg,image/png,image/webp" multiple required
                   data-max-files="<?= $room ?>" aria-describedby="images-hint" />
            <input type="submit" value="Upload photos" />
          </form>
        <?php else: ?>
          <p>This property has the most photos allowed. Delete one to add another.</p>
        <?php endif; ?>

        <h2 id="lease">Lease</h2>
        <?php if ($property['lease_filename']): ?>
          <p><a href="<?= htmlspecialchars(asset_url($property['lease_filename'])) ?>" target="_blank">View the current lease (PDF)</a></p>
        <?php else: ?>
          <p role="alert">This property has no lease. Every property needs one: upload the PDF below.</p>
        <?php endif; ?>
        <form action="<?= $self ?>#lease" method="post" enctype="multipart/form-data">
          <?= $hidden ?>
          <input type="hidden" name="action" value="upload_lease" />
          <label for="lease"><?= $property['lease_filename'] ? 'Replace the lease' : 'Upload a lease' ?></label>
          <p class="hint" id="lease-hint">PDF only, up to <?= MAX_PDF_MB ?> MB.</p>
          <input type="file" id="lease" name="lease" accept="application/pdf" required aria-describedby="lease-hint" />
          <input type="submit" value="<?= $property['lease_filename'] ? 'Replace lease' : 'Upload lease' ?>" />
        </form>
        <script src="/admin.js" defer></script>
<?php render_footer(); ?>
