<?php
session_start();
require 'config.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $student_no = trim($_POST['student_no'] ?? '');
    $full_name  = trim($_POST['full_name'] ?? '');
    $password   = $_POST['password'] ?? '';

    if ($student_no === '' || $full_name === '' || strlen($password) < 6) {
        $error = 'Fill in all fields. Password must be at least 6 characters.';
    } else {
        // Tingnan kung nakarehistro na ang student number
        $check = $pdo->prepare('SELECT id FROM users WHERE student_no = ?');
        $check->execute([$student_no]);
        if ($check->fetch()) {
            $error = 'Student number is already registered.';
        } else {
            // Hindi sine-save ang mismong password, kundi ang hash nito
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $ins = $pdo->prepare('INSERT INTO users (student_no, full_name, password_hash, role) VALUES (?, ?, ?, ?)');
            $ins->execute([$student_no, $full_name, $hash, 'student']);
            header('Location: index.php?registered=1');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Register</title>
<style>
body{font-family:system-ui,sans-serif;background:#f6f4f1;display:flex;justify-content:center;padding:40px 16px}
form{background:#fff;border:1px solid #e3dfd9;border-radius:12px;padding:24px;width:100%;max-width:340px}
h1{font-size:20px;margin:0 0 16px;color:#7a1f2b}
label{display:block;font-size:13px;margin-top:12px}
input{width:100%;padding:8px;margin-top:4px;border:1px solid #ccc;border-radius:6px;box-sizing:border-box}
button{width:100%;margin-top:18px;padding:10px;background:#7a1f2b;color:#fff;border:0;border-radius:6px;cursor:pointer}
.err{color:#b42318;font-size:13px;margin-bottom:8px}
</style>
</head>
<body>
<form method="post">
  <h1>Create Student Account</h1>
  <?php if ($error): ?><div class="err"><?= htmlspecialchars($error) ?></div><?php endif; ?>
  <label>Student Number<input name="student_no" required></label>
  <label>Full Name<input name="full_name" required></label>
  <label>Password (at least 6 characters)<input type="password" name="password" required></label>
  <button type="submit">Register</button>
  <p style="font-size:13px"><a href="index.php">Back to login</a></p>
</form>
</body>
</html>