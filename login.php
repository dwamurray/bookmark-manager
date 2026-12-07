<?php
require __DIR__ . '/auth.php';

// If already logged in, redirect to app
if (isLoggedIn()) {
    header('Location: index.html');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkRateLimit();

    global $auth_password_hash;
    $password = $_POST['password'] ?? '';

    if (empty($auth_password_hash)) {
        // Auth disabled — treat any password as success (or just skip)
        $_SESSION['auth_ok'] = true;
        clearRateLimit();
        header('Location: index.html');
        exit;
    }

    if (password_verify($password, $auth_password_hash)) {
        $_SESSION['auth_ok'] = true;
        clearRateLimit();
        header('Location: index.html');
        exit;
    }

    $error = 'Invalid password.';
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Login — Bookmark Manager</title>
  <link href="css/bootstrap.min.css" rel="stylesheet">
  <style>
    body { background: #f3f6fb; display: flex; align-items: center; min-height: 100vh; }
    .login-card { max-width: 380px; margin: auto; }
  </style>
</head>
<body>
  <div class="login-card card shadow-sm">
    <div class="card-body p-4">
      <h4 class="mb-3">Bookmark Manager</h4>
      <?php if ($error): ?>
        <div class="alert alert-danger py-2"><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>
      <form method="post">
        <div class="mb-3">
          <label for="password" class="form-label">Password</label>
          <input type="password" class="form-control" id="password" name="password" required autofocus>
        </div>
        <button type="submit" class="btn btn-primary w-100">Log in</button>
      </form>
      <p class="text-muted small mt-3 mb-0">
        Contact the site owner if you need access.
      </p>
    </div>
  </div>
</body>
</html>
