<?php
require_once __DIR__ . '/session.php';
require_login();
require_once __DIR__ . '/layout.php';
require_once __DIR__ . '/uploads.php';

// Problems with a submitted "Add a property" form, and what was typed, so the
// form can be shown again filled in. (Browsers can't refill file inputs.)
$errors = [];
$old = ['name' => '', 'summary' => '', 'description' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (post_too_large()) {
        set_flash('That upload is over the ' . ini_get('post_max_size') . 'B limit. Use smaller photos or fewer at once.', 'alert');
        header('Location: /admin.php');
        exit;
    }
    if (!csrf_check($_POST['csrf_token'] ?? null)) {
        http_response_code(400);
        exit('Invalid request. Go back, reload the page and try again.');
    }

    $action = $_POST['action'] ?? '';
    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);

    if ($action === 'add') {
        foreach ($old as $field => $_) {
            $old[$field] = trim((string)($_POST[$field] ?? ''));
        }
        if ($old['name'] === '' || $old['summary'] === '' || $old['description'] === '') {
            $errors[] = 'Fill in the name, summary and full description.';
        }

        $images = uploaded_files('images');
        if (count($images) > MAX_IMAGES) {
            $errors[] = 'Choose up to ' . MAX_IMAGES . ' photos. You picked ' . count($images) . '.';
        }
        $lease = $_FILES['lease'] ?? null;
        if (!$lease || $lease['error'] === UPLOAD_ERR_NO_FILE) {
            $errors[] = 'Upload the lease PDF. Every property needs one.';
        }

        // Save the files only once everything else checks out. If any file
        // fails, remove the ones already saved so nothing is left half-added.
        $stored = [];
        if (!$errors) {
            try {
                $leaseFile = $stored[] = store_upload($lease, 'leases', PDF_TYPES, MAX_PDF_MB);
                $imageFiles = [];
                foreach ($images as $image) {
                    $imageFiles[] = $stored[] = store_upload($image, 'images', IMAGE_TYPES, MAX_IMAGE_MB);
                }
            } catch (UploadError $e) {
                array_map('delete_asset', $stored);
                $errors[] = $e->getMessage() . ' Nothing was saved, so choose your files again.';
            }
        }

        if (!$errors) {
            try {
                $pdo->beginTransaction();
                $pdo->prepare('INSERT INTO properties (name, summary, description, lease_filename) VALUES (?, ?, ?, ?)')
                    ->execute([$old['name'], $old['summary'], $old['description'], $leaseFile]);
                $newId = (int)$pdo->lastInsertId();
                $insert = $pdo->prepare('INSERT INTO property_images (property_id, filename, sort_order) VALUES (?, ?, ?)');
                foreach ($imageFiles as $i => $file) {
                    $insert->execute([$newId, $file, $i + 1]);
                }
                $pdo->commit();
            } catch (Throwable $e) {
                $pdo->rollBack();
                array_map('delete_asset', $stored);
                throw $e;
            }
            $photos = count($imageFiles);
            set_flash('Property added with the lease and ' . ($photos === 1 ? '1 photo' : "$photos photos") . '.');
            header('Location: /admin-property.php?id=' . $newId);
            exit;
        }
        // Fall through and show the form again with $errors.
        http_response_code(422);
    } else {
        if ($action === 'delete' && $id !== false) {
            // Collect the property's files first; the database rows go with it.
            $files = $pdo->prepare('SELECT filename FROM property_images WHERE property_id = ?');
            $files->execute([$id]);
            $toDelete = $files->fetchAll(PDO::FETCH_COLUMN);
            $lease = $pdo->prepare('SELECT lease_filename FROM properties WHERE id = ?');
            $lease->execute([$id]);
            $toDelete[] = $lease->fetchColumn() ?: null;

            $pdo->prepare('DELETE FROM properties WHERE id = ?')->execute([$id]);
            array_map('delete_asset', $toDelete);
            set_flash('Property deleted.');
        }
        header('Location: /admin.php');
        exit;
    }
}

$properties = $pdo->query(
    'SELECT p.id, p.name, p.lease_filename IS NOT NULL AS has_lease,
            (SELECT COUNT(*) FROM property_images i WHERE i.property_id = p.id) AS photos
     FROM properties p ORDER BY p.name'
)->fetchAll();
$missingLeases = count(array_filter($properties, fn($p) => !$p['has_lease']));
$token = htmlspecialchars(csrf_token());
render_header('Admin');
?>
        <h1>Manage properties</h1>
        <?php render_account_bar(); ?>
        <?php render_flash(); ?>

        <h2>Current properties</h2>
        <?php if (!$properties): ?>
          <p>No properties yet. Add your first one below.</p>
        <?php else: ?>
          <?php if ($missingLeases): ?>
            <p role="alert"><?= $missingLeases === 1 ? '1 property is' : "$missingLeases properties are" ?> missing a lease. Use Upload lease in the table to add one.</p>
          <?php endif; ?>
          <table class="admin-table">
            <thead>
              <tr><th scope="col">Property</th><th scope="col">Photos</th><th scope="col">Lease</th><th scope="col"><span class="visually-hidden">Actions</span></th></tr>
            </thead>
            <tbody>
              <?php foreach ($properties as $property): $pid = (int)$property['id']; $edit = "/admin-property.php?id=$pid"; ?>
                <tr>
                  <td><a href="/property.php?id=<?= $pid ?>"><?= htmlspecialchars($property['name']) ?></a></td>
                  <td><a href="<?= $edit ?>#photos"><?= (int)$property['photos'] ?> of <?= MAX_IMAGES ?></a></td>
                  <td>
                    <?php if ($property['has_lease']): ?>
                      Uploaded
                    <?php else: ?>
                      <a href="<?= $edit ?>#lease" class="missing">Upload lease</a>
                    <?php endif; ?>
                  </td>
                  <td>
                    <div class="actions">
                      <a href="<?= $edit ?>" class="button-link">Edit</a>
                      <form action="/admin.php" method="post">
                        <input type="hidden" name="csrf_token" value="<?= $token ?>" />
                        <input type="hidden" name="id" value="<?= $pid ?>" />
                        <button type="submit" name="action" value="delete" class="danger"
                                onclick="return confirm('Delete this property, its photos and its lease?');">Delete</button>
                      </form>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        <?php endif; ?>

        <h2 id="add">Add a property</h2>
        <?php if ($errors): ?>
          <div role="alert">
            <p>The property wasn't added:</p>
            <ul>
              <?php foreach ($errors as $error): ?>
                <li><?= htmlspecialchars($error) ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endif; ?>
        <form action="/admin.php#add" method="post" enctype="multipart/form-data">
          <input type="hidden" name="csrf_token" value="<?= $token ?>" />
          <input type="hidden" name="action" value="add" />
          <label for="new-name">Name</label>
          <input type="text" id="new-name" name="name" maxlength="255" required value="<?= htmlspecialchars($old['name']) ?>" />
          <label for="new-summary">Summary</label>
          <p class="hint" id="new-summary-hint">One or two sentences shown on the properties overview.</p>
          <textarea id="new-summary" name="summary" rows="2" maxlength="500" aria-describedby="new-summary-hint" required><?= htmlspecialchars($old['summary']) ?></textarea>
          <label for="new-description">Full description</label>
          <p class="hint" id="new-description-hint">Shown on the property's own page. Leave a blank line between paragraphs.</p>
          <textarea id="new-description" name="description" rows="8" aria-describedby="new-description-hint" required><?= htmlspecialchars($old['description']) ?></textarea>
          <label for="new-lease">Lease</label>
          <p class="hint" id="new-lease-hint">Required. One PDF, up to <?= MAX_PDF_MB ?> MB.</p>
          <input type="file" id="new-lease" name="lease" accept="application/pdf" required aria-describedby="new-lease-hint" />
          <label for="new-images">Photos</label>
          <p class="hint" id="new-images-hint">Optional. Up to <?= MAX_IMAGES ?> JPG, PNG or WebP photos, <?= MAX_IMAGE_MB ?> MB each. The first one becomes the cover.</p>
          <input type="file" id="new-images" name="images[]" accept="image/jpeg,image/png,image/webp" multiple
                 data-max-files="<?= MAX_IMAGES ?>" aria-describedby="new-images-hint" />
          <input type="submit" value="Add property" />
        </form>
        <script src="/admin.js" defer></script>
<?php render_footer(); ?>
