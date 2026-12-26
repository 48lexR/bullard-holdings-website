<?php
// Shared page chrome: <head>, nav bar and footer. Every page calls
// render_header() before its content and render_footer() after it.

require_once __DIR__ . '/database.php';

const SITE_NAME = 'Bullard Holdings, LLC';
const SITE_DESCRIPTION = 'Bullard Holdings, LLC is a family-owned real estate business in Duplin County, North Carolina.';

function render_header(string $title = ''): void {
    global $pdo;
    $fullTitle = $title === '' ? SITE_NAME : "$title - " . SITE_NAME;
    ?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="description" content="<?= htmlspecialchars(SITE_DESCRIPTION) ?>" />
    <title><?= htmlspecialchars($fullTitle) ?></title>
    <link rel="stylesheet" href="/style.css" />
    <link rel="icon" href="/favicon.ico" sizes="any" />
    <link rel="icon" href="/favicon.svg" type="image/svg+xml" />
  </head>
  <body>
    <header>
      <nav>
        <a href="/" class="logo"><img src="/favicon.svg" alt="<?= htmlspecialchars(SITE_NAME) ?> home" /></a>
        <div class="nav-links">
          <?php renderPageLinks($pdo); ?>
        </div>
      </nav>
    </header>
    <main>
      <aside class="sidebar"></aside>
      <section class="content">
<?php
}

/** Prints the one-time message from set_flash(), if there is one. */
function render_flash(): void {
    $flash = take_flash();
    if ($flash) {
        printf('<p role="%s">%s</p>' . "\n", $flash['kind'] === 'alert' ? 'alert' : 'status', htmlspecialchars($flash['text']));
    }
}

/** "Logged in as ..." line with a log-out button, for admin pages. */
function render_account_bar(): void {
    ?>
        <div class="account-bar">
          <p>Logged in as <?= htmlspecialchars($_SESSION['username']) ?>.</p>
          <form action="/logout.php" method="post">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>" />
            <input type="submit" value="Log out" />
          </form>
        </div>
    <?php
}

/** Prints plain text as paragraphs: blank lines split paragraphs, single newlines become <br>. */
function render_paragraphs(string $text): void {
    foreach (preg_split('/\R\s*\R/', trim($text)) as $para) {
        if ($para !== '') {
            echo '<p>', nl2br(htmlspecialchars(trim($para))), "</p>\n";
        }
    }
}

function render_footer(): void {
    ?>
      </section>
    </main>
    <footer>
      <p>This website maintained by Micajah Bullard</p>
      <p><a href="https://www.cagebullard.net/">You can find my main website here.</a></p>
      <p><a href="mailto:cage@cagebullard.net">cage@cagebullard.net</a></p>
    </footer>
  </body>
</html>
<?php
}
