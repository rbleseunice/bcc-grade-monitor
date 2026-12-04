<?php
session_start();
require_once 'config.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $student_no = trim($_POST['student_no'] ?? '');
    $password   = $_POST['password'] ?? '';

    if ($student_no === '' || $password === '') {
        $error = 'Please enter both Student / Employee Number and password.';
    } else {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE student_no = ?');
        $stmt->execute([$student_no]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            $_SESSION['user_id']    = $user['id'];
            $_SESSION['student_no'] = $user['student_no'];
            $_SESSION['full_name']  = $user['full_name'];
            $_SESSION['role']       = $user['role'] ?? 'student';

            if ($_SESSION['role'] === 'admin') {
                header('Location: admin.php');
            } else {
                header('Location: dashboard.php');
            }
            exit;
        } else {
            $error = 'Invalid Student / Employee Number or Password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Sign In | BCC Grade Monitor</title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@600;700&family=Figtree:wght@400;500;600&display=swap">
<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Figtree', sans-serif;
    background: #4C0808;
    min-height: 100vh;
    display: flex;
    justify-content: center;
    align-items: center;
    padding: 20px;
}

.login-container {
    width: 100%;
    max-width: 420px;
}

.login-card {
    background: #ffffff;
    padding: 36px 32px;
    border-radius: 16px;
    box-shadow: 0 15px 45px rgba(0, 0, 0, 0.25);
    width: 100%;
}

.header {
    text-align: center;
    margin-bottom: 26px;
}

.logo {
    width: 75px;
    height: 75px;
    background: transparent;
    border-radius: 50%;
    display: flex;
    justify-content: center;
    align-items: center;
    margin: 0 auto 14px;
    overflow: hidden;
}

.logo img {
    width: 100%;
    height: 100%;
    object-fit: contain;
    mix-blend-mode: multiply;
}

.header h1 {
    font-family: 'Bricolage Grotesque', sans-serif;
    color: #4C0808;
    font-size: 23px;
    margin-bottom: 5px;
}

.header p {
    color: #667085;
    font-size: 13px;
    line-height: 1.4;
}

.form-group {
    margin-bottom: 16px;
}

label {
    display: block;
    font-size: 13px;
    font-weight: 600;
    color: #4C0808;
    margin-bottom: 6px;
}

input {
    width: 100%;
    padding: 12px 13px;
    border: 1px solid #dedede;
    border-radius: 8px;
    font-family: 'Figtree', sans-serif;
    font-size: 14px;
    background: #fafafa;
    outline: none;
    transition: 0.2s;
}

input:focus {
    border-color: #4C0808;
    box-shadow: 0 0 0 3px rgba(76, 8, 8, 0.12);
    background: #ffffff;
}

.password-container {
    position: relative;
    display: flex;
    align-items: center;
}

.password-container input {
    padding-right: 55px;
}

.toggle-password {
    position: absolute;
    right: 12px;
    background: none;
    border: none;
    cursor: pointer;
    color: #4C0808;
    font-size: 13px;
    font-weight: 600;
    padding: 0;
}

button[type="submit"] {
    width: 100%;
    padding: 13px;
    background: #4C0808;
    color: #ffffff;
    border: none;
    border-radius: 8px;
    font-family: 'Figtree', sans-serif;
    font-size: 15px;
    font-weight: 600;
    cursor: pointer;
    transition: 0.2s;
    margin-top: 6px;
}

button[type="submit"]:hover {
    background: #6B1111;
}

.error {
    background: #FDE8E8;
    color: #B42318;
    padding: 11px 12px;
    border-radius: 8px;
    font-size: 13px;
    margin-bottom: 16px;
    border: 1px solid #F8B4B4;
}

.register-link {
    text-align: center;
    margin-top: 20px;
    font-size: 13px;
    color: #667085;
}

.register-link a {
    color: #4C0808;
    font-weight: 600;
    text-decoration: none;
}

.register-link a:hover {
    text-decoration: underline;
}

.footer {
    text-align: center;
    color: #E8D5A5;
    font-size: 11px;
    margin-top: 18px;
    line-height: 1.5;
}
</style>
</head>
<body>

<div class="login-container">
    <div class="login-card">
        <div class="header">
            <div class="logo">
                <img src="bcc-logo.png" alt="BCC Logo">
            </div>
            <!-- Pinalitan na natin ng Welcome Back! para maging kamukha ng sa kanya -->
            <h1>Welcome Back!</h1>
            <p>Subject Checklist and Grade Monitor</p>
            <p>Binangonan Catholic College</p>
        </div>

        <?php if ($error): ?>
            <div class="error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-group">
                <label for="student_no">Student / Employee Number</label>
                <input type="text" id="student_no" name="student_no" placeholder="22-22222" required>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <div class="password-container">
                    <input type="password" id="password" name="password" value="******" required>
                    <button type="button" class="toggle-password" onclick="togglePassword()">Show</button>
                </div>
            </div>

            <button type="submit">Log In</button>
        </form>

        <div class="register-link">
            Don't have an account? <a href="register.php">Create Account</a>
        </div>
    </div>

    <div class="footer">
        &copy; 2026 Binangonan Catholic College<br>
        Subject Checklist and Grade Monitor
    </div>
</div>

<script>
function togglePassword() {
    const pwd = document.getElementById('password');
    const btn = document.querySelector('.toggle-password');
    if (pwd.type === 'password') {
        pwd.type = 'text';
        btn.textContent = 'Hide';
    } else {
        pwd.type = 'password';
        btn.textContent = 'Show';
    }
}
</script>

</body>
</html>