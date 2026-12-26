<?php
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
    http_response_code(404);
    render_header('Property not found');
    ?>
        <h1>Property not found</h1>
        <p>This property may have been rented or removed. <a href="/properties.php">See all properties</a>.</p>
    <?php
    render_footer();
    exit;
}

$stmt = $pdo->prepare('SELECT filename FROM property_images WHERE property_id = ? ORDER BY sort_order, id');
$stmt->execute([$property['id']]);
$images = $stmt->fetchAll(PDO::FETCH_COLUMN);
$name = htmlspecialchars($property['name']);

render_header($property['name']);
?>
        <p class="back-link"><a href="/properties.php">All properties</a></p>
        <h1><?= $name ?></h1>
        <div class="lede"><?php render_paragraphs($property['summary']); ?></div>

        <?php if ($images): ?>
          <section class="gallery" aria-label="Photos">
            <a href="<?= htmlspecialchars(asset_url($images[0])) ?>" class="gallery-lead" target="_blank">
              <img src="<?= htmlspecialchars(asset_url($images[0])) ?>" alt="<?= $name ?>, photo 1 of <?= count($images) ?>" />
            </a>
            <?php if (count($images) > 1): ?>
              <ul class="gallery-thumbs">
                <?php foreach ($images as $i => $file): $src = htmlspecialchars(asset_url($file)); ?>
                  <li>
                    <a href="<?= $src ?>" target="_blank"<?= $i === 0 ? ' aria-current="true"' : '' ?>>
                      <img src="<?= $src ?>" alt="<?= $name ?>, photo <?= $i + 1 ?> of <?= count($images) ?>" />
                    </a>
                  </li>
                <?php endforeach; ?>
              </ul>
            <?php endif; ?>
          </section>
        <?php endif; ?>

        <section class="property-details">
          <h2>About this property</h2>
          <?php render_paragraphs($property['description']); ?>

          <?php if ($property['lease_filename']): ?>
            <h2>Lease</h2>
            <p>Read the lease before you apply.</p>
            <p><a href="<?= htmlspecialchars(asset_url($property['lease_filename'])) ?>" class="button-link" target="_blank">View the lease (PDF)</a></p>
          <?php endif; ?>
        </section>

        <script src="/gallery.js" defer></script>
<?php render_footer(); ?>
