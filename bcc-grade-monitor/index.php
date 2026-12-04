<?php
session_start();
require 'config.php';

// Kung naka-login na, diretso sa tamang pahina
if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $student_no = trim($_POST['student_no'] ?? '');
    $password   = $_POST['password'] ?? '';

    $stmt = $pdo->prepare('SELECT * FROM users WHERE student_no = ?');
    $stmt->execute([$student_no]);
    $user = $stmt->fetch();

    // password_verify ang nagche-check ng password laban sa hash
    if ($user && password_verify($password, $user['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user_id']   = $user['id'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['role']      = $user['role'];
        header('Location: dashboard.php');
        exit;
    }
    $error = 'Wrong student number or password.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Login</title>
<style>
body{font-family:system-ui,sans-serif;background:#f6f4f1;display:flex;justify-content:center;padding:40px 16px}
form{background:#fff;border:1px solid #e3dfd9;border-radius:12px;padding:24px;width:100%;max-width:340px}
h1{font-size:20px;margin:0 0 4px;color:#7a1f2b}
p.sub{margin:0 0 12px;color:#667085;font-size:13px}
label{display:block;font-size:13px;margin-top:12px}
input{width:100%;padding:8px;margin-top:4px;border:1px solid #ccc;border-radius:6px;box-sizing:border-box}
button{width:100%;margin-top:18px;padding:10px;background:#7a1f2b;color:#fff;border:0;border-radius:6px;cursor:pointer}
.err{color:#b42318;font-size:13px}.ok{color:#1f7a4d;font-size:13px}
</style>
</head>
<body>
<form method="post">
  <h1>Subject Checklist and Grade Monitor</h1>
  <p class="sub">Binangonan Catholic College</p>
  <?php if (isset($_GET['registered'])): ?><div class="ok">Account created. You can log in now.</div><?php endif; ?>
  <?php if ($error): ?><div class="err"><?= htmlspecialchars($error) ?></div><?php endif; ?>
  <label>Student Number<input name="student_no" required></label>
  <label>Password<input type="password" name="password" required></label>
  <button type="submit">Log in</button>
  <p style="font-size:13px">No account? <a href="register.php">Register</a></p>
</form>
</body>
</html>