<?php
session_start();
require_once 'config.php';

$error = '';

function old($key) {
    return htmlspecialchars($_POST[$key] ?? '', ENT_QUOTES, 'UTF-8');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $student_no = trim($_POST['student_no'] ?? '');
    $full_name = trim($_POST['full_name'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = strtolower(trim($_POST['role'] ?? ''));
    $program = trim($_POST['program'] ?? '');
    
    // Binago natin para student at admin lang ang payagan
    $allowedRoles = ['student', 'admin'];

    if (
        $student_no === '' ||
        $full_name === '' ||
        strlen($password) < 6 ||
        !in_array($role, $allowedRoles, true) ||
        ($role === 'student' && $program === '')
    ) {
        $error = 'Please fill in all fields correctly. Students must enter their program. Password must be at least 6 characters.';
    } else {
        try {
            $username = $student_no;

            $check = $pdo->prepare("SELECT id FROM users WHERE student_no = ? OR username = ? LIMIT 1");
            $check->execute([$student_no, $username]);

            if ($check->fetch()) {
                $error = 'Student / Employee number or username is already registered.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $programToSave = ($role === 'student') ? $program : null;

                $ins = $pdo->prepare("
                    INSERT INTO users (username, student_no, full_name, program, password_hash, role)
                    VALUES (?, ?, ?, ?, ?, ?)
                ");
                $ins->execute([$username, $student_no, $full_name, $programToSave, $hash, $role]);

                header('Location: index.php?registered=1');
                exit;
            }
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $error = 'This username or student/employee number is already registered.';
            } else {
                $error = 'Database Error: ' . $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Create Account | BCC Grade Monitor</title>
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
    padding: 15px;
}

.register-container {
    width: 100%;
    max-width: 430px;
}

.register-card {
    background: #ffffff;
    padding: 30px 28px;
    border-radius: 16px;
    box-shadow: 0 15px 45px rgba(0, 0, 0, 0.25);
    width: 100%;
}

.header {
    text-align: center;
    margin-bottom: 20px;
}

.logo {
    width: 65px;
    height: 65px;
    background: transparent;
    border-radius: 50%;
    display: flex;
    justify-content: center;
    align-items: center;
    margin: 0 auto 10px;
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
    font-size: 22px;
    margin-bottom: 4px;
}

.header p {
    color: #667085;
    font-size: 12px;
    line-height: 1.4;
}

.form-group {
    margin-bottom: 12px;
}

label {
    display: block;
    font-size: 12px;
    font-weight: 600;
    color: #4C0808;
    margin-bottom: 4px;
}

input, select {
    width: 100%;
    padding: 10px 12px;
    border: 1px solid #dedede;
    border-radius: 7px;
    font-family: 'Figtree', sans-serif;
    font-size: 13px;
    background: #fafafa;
    outline: none;
    transition: 0.2s;
}

input:focus, select:focus {
    border-color: #4C0808;
    box-shadow: 0 0 0 3px rgba(76, 8, 8, 0.12);
    background: #ffffff;
}

button[type="submit"] {
    width: 100%;
    padding: 11px;
    background: #4C0808;
    color: #ffffff;
    border: none;
    border-radius: 7px;
    font-family: 'Figtree', sans-serif;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    transition: 0.2s;
    margin-top: 4px;
}

button[type="submit"]:hover {
    background: #6B1111;
}

.error {
    background: #FDE8E8;
    color: #B42318;
    padding: 9px 11px;
    border-radius: 7px;
    font-size: 12px;
    margin-bottom: 12px;
    border: 1px solid #F8B4B4;
}

.login-link {
    text-align: center;
    margin-top: 16px;
    font-size: 12px;
    color: #667085;
}

.login-link a {
    color: #4C0808;
    font-weight: 600;
    text-decoration: none;
}

.login-link a:hover {
    text-decoration: underline;
}

.footer {
    text-align: center;
    color: #E8D5A5;
    font-size: 11px;
    margin-top: 15px;
    line-height: 1.5;
}

.program-group {
    display: none;
}

.program-group.show {
    display: block;
}
</style>
</head>
<body>

<div class="register-container">
    <div class="register-card">
        <div class="header">
            <div class="logo">
                <img src="bcc-logo.png" alt="BCC Logo">
            </div>
            <h1>Create Account</h1>
            <p>Subject Checklist and Grade Monitor</p>
            <p>Binangonan Catholic College</p>
        </div>

        <?php if ($error): ?>
            <div class="error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-group">
                <label for="student_no">Student / Employee Number</label>
                <input type="text" id="student_no" name="student_no" placeholder="e.g. 2026-00123" value="<?= old('student_no') ?>" required>
            </div>

            <div class="form-group">
                <label for="full_name">Full Name</label>
                <input type="text" id="full_name" name="full_name" placeholder="e.g. Juan Dela Cruz" value="<?= old('full_name') ?>" required>
            </div>

            <div class="form-group">
                <label for="role">Account Role</label>
                <select id="role" name="role" required>
                    <option value="">-- Select Role --</option>
                    <option value="student" <?= ($_POST['role'] ?? '') === 'student' ? 'selected' : '' ?>>Student</option>
                    <option value="admin" <?= ($_POST['role'] ?? '') === 'admin' ? 'selected' : '' ?>>Admin</option>
                </select>
            </div>

            <div class="form-group program-group" id="programGroup">
                <label for="program">Program / Department</label>
                <input type="text" id="program" name="program" placeholder="e.g. BSIT" value="<?= old('program') ?>" maxlength="150">
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" placeholder="Minimum 6 characters" minlength="6" required>
            </div>

            <button type="submit">Create Account</button>
        </form>

        <div class="login-link">
            Already have an account? <a href="index.php">Log in</a>
        </div>
    </div>

    <div class="footer">
        &copy; <?= date('Y') ?> Binangonan Catholic College<br>
        Subject Checklist and Grade Monitor
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const roleSelect = document.getElementById('role');
    const programGroup = document.getElementById('programGroup');
    const programInput = document.getElementById('program');

    function toggleProgramField() {
        const isStudent = roleSelect.value === 'student';
        programGroup.classList.toggle('show', isStudent);
        programInput.required = isStudent;
        if (!isStudent) {
            programInput.value = '';
        }
    }

    roleSelect.addEventListener('change', toggleProgramField);
    toggleProgramField();
});
</script>

</body>
</html>