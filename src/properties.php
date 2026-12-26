<?php
require_once __DIR__ . '/layout.php';
require_once __DIR__ . '/uploads.php';

$query = trim((string)($_GET['q'] ?? ''));

// Each property with its cover photo (the first image by sort order), if any.
$sql = 'SELECT p.id, p.name, p.summary,
               (SELECT i.filename FROM property_images i
                WHERE i.property_id = p.id
                ORDER BY i.sort_order, i.id LIMIT 1) AS cover
        FROM properties p';

if ($query !== '') {
    // Escape LIKE wildcards so a search for "50%" matches literally. SQLite has
    // no default escape character, hence the ESCAPE '\' clauses below.
    $like = '%' . addcslashes($query, '\\%_') . '%';
    $stmt = $pdo->prepare($sql . " WHERE p.name LIKE ? ESCAPE '\\' OR p.summary LIKE ? ESCAPE '\\' OR p.description LIKE ? ESCAPE '\\' ORDER BY p.name");
    $stmt->execute([$like, $like, $like]);
} else {
    $stmt = $pdo->query($sql . ' ORDER BY p.name');
}
$properties = $stmt->fetchAll();
render_header('Properties');
?>
        <h1>Properties</h1>
        <form action="/properties.php" method="get" role="search">
          <label for="q">Search properties</label>
          <input type="search" id="q" name="q" value="<?= htmlspecialchars($query) ?>" />
          <input type="submit" value="Search" />
        </form>

        <?php if (!$properties): ?>
          <p><?= $query !== '' ? 'No properties match your search. Try a different word, or clear the search to see everything.' : 'No properties are listed right now.' ?></p>
        <?php endif; ?>

        <?php foreach ($properties as $i => $property):
            $url = '/property.php?id=' . (int)$property['id']; ?>
          <article class="listing">
            <a href="<?= $url ?>" class="listing-photo" tabindex="-1" aria-hidden="true">
              <?php if ($property['cover']): ?>
                <img src="<?= htmlspecialchars(asset_url($property['cover'])) ?>" alt=""<?= $i >= 3 ? ' loading="lazy"' : '' ?> />
              <?php else: ?>
                <span class="no-photo">Photos coming soon</span>
              <?php endif; ?>
            </a>
            <div class="listing-text">
              <h2><a href="<?= $url ?>"><?= htmlspecialchars($property['name']) ?></a></h2>
              <?php render_paragraphs($property['summary']); ?>
              <p><a href="<?= $url ?>">View property</a></p>
            </div>
          </article>
        <?php endforeach; ?>
<?php render_footer(); ?>
