<?php
require_once __DIR__ . '/session.php';

if (is_logged_in()) {
    header('Location: /admin.php');
    exit;
}

$error = isset($_GET['error']);
require_once __DIR__ . '/layout.php';
render_header('Log in');
?>
        <h1>Log in</h1>
        <p>Please input your username and password.</p>
        <?php if ($error): ?>
          <p role="alert">Invalid username or password.</p>
        <?php endif; ?>
        <form action="/auth.php" method="post">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>" />
          <label for="username">Username</label>
          <input type="text" id="username" name="username" autocomplete="username" required />
          <label for="password">Password</label>
          <input type="password" id="password" name="password" autocomplete="current-password" required />
          <input type="submit" value="Log in" />
        </form>
<?php render_footer(); ?>
