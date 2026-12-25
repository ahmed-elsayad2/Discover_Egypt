<?php
require_once __DIR__ . '/../config.php';
if (is_admin()) {
    header('Location: index.php');
    exit;
}
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $stmt = db()->prepare('SELECT id,username,password_hash FROM admins WHERE username=?');
    $stmt->execute([$username]);
    $admin = $stmt->fetch();
    if ($admin && password_verify($password, $admin['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['admin_name'] = $admin['username'];
        header('Location: index.php');
        exit;
    }
    $error = 'Incorrect username or password.';
}
?><!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Login | Discover Egypt</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body class="admin-body">
    <main class="login-card"><a class="footer-brand text-dark" href="../index.php">DISCOVER <span>EGYPT.</span></a>
        <h1 class="mt-4">Welcome back.</h1>
        <p class="text-secondary small mb-4">Sign in to manage your destinations.</p><?php if ($error): ?>
            <div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
        <form method="post"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <div class="mb-3"><label class="form-label">Username</label><input class="form-control" name="username"
                    required autocomplete="username"></div>
            <div class="mb-4"><label class="form-label">Password</label><input class="form-control" type="password"
                    name="password" required autocomplete="current-password"></div><button
                class="btn btn-darkgreen w-100 py-2">Sign in</button>
        </form><a href="../index.php" class="d-block text-center small mt-4 text-secondary">← Back to website</a>
    </main>
</body>

</html>