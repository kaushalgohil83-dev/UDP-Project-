<?php
require_once __DIR__ . '/../config/config.php';

if (is_admin()) redirect('admin/index.php');

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND role = 'admin'");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['full_name'];
        $_SESSION['role'] = 'admin';
        redirect('admin/index.php');
    } else {
        $error = 'Invalid admin credentials.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Login — LUXEWATCH</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="auth-wrap">
    <span class="eyebrow">Administrator</span>
    <h1>Admin Sign In</h1>
    <?php if ($error): ?><div class="form-error"><?= clean($error) ?></div><?php endif; ?>
    <form method="post">
        <?= csrf_field() ?>
        <div class="form-group"><label>Email</label><input type="email" name="email" required autofocus></div>
        <div class="form-group"><label>Password</label><input type="password" name="password" required></div>
        <button type="submit" class="btn btn-solid btn-block">Sign In</button>
    </form>
    <p style="margin-top:20px; text-align:center; color:var(--muted); font-size:0.85rem;">Default seed login: admin@luxewatch.com / Admin@123<br>(regenerate the hash in the SQL file before going live)</p>
</div>
</body>
</html>
