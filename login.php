<?php
// login.php
require_once 'includes/config.php';
require_once 'includes/auth.php';

if (isLoggedIn()) {
    header('Location: ' . BASE_URL . 'index.php');
    exit();
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    
    if (empty($username) || empty($password)) {
        $error = 'សូមបំពេញ Username និង Password!';
    } elseif (loginUser($username, $password)) {
        header('Location: ' . BASE_URL . 'index.php');
        exit();
    } else {
        $error = 'Username ឬ Password មិនត្រឹមត្រូវ!';
    }
}
?>
<!DOCTYPE html>
<html lang="km">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Restaurant System</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Kantumruy+Pro:wght@300;400;600;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
<div class="login-wrapper">
    <div class="login-card">
        <div class="login-logo">🍽️</div>
        <h1 class="login-title">ភោជនីយដ្ឋាន</h1>
        <p class="login-sub">Restaurant Management System</p>

        <?php if ($error): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?>
        </div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-group" style="text-align:left">
                <label class="form-label"><i class="fas fa-user" style="color:var(--primary)"></i> Username</label>
                <input type="text" name="username" class="form-control" placeholder="បញ្ចូល Username" value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required>
            </div>
            <div class="form-group" style="text-align:left">
                <label class="form-label"><i class="fas fa-lock" style="color:var(--primary)"></i> Password</label>
                <input type="password" name="password" class="form-control" placeholder="បញ្ចូល Password" required>
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%; justify-content:center; padding:12px; font-size:.95rem; margin-top:8px;">
                <i class="fas fa-sign-in-alt"></i> ចូលប្រើប្រាស់
            </button>
        </form>

        <p style="margin-top:24px; color:var(--text-muted); font-size:.78rem;">
            Demo: admin / admin123
        </p>
    </div>
</div>
</body>
</html>
