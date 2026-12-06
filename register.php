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
    
    $allowedRoles = ['student'];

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
    padding: 20px;
}

.register-container {
    width: 100%;
    max-width: 430px;
}

.register-card {
    background: #ffffff;
    padding: 20px 32px;
    border-radius: 16px;
    box-shadow: 0 15px 45px rgba(0, 0, 0, 0.25);
    width: 100%;
}

.header {
    text-align: center;
    margin-bottom: 28px;
}

.logo {
    width: 80px;
    height: 80px;
    background: transparent;
    border-radius: 50%;
    display: flex;
    justify-content: center;
    align-items: center;
    margin: 0 auto 15px;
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
    margin-bottom: 7px;
}

.header p {
    color: #777777;
    font-size: 13px;
    line-height: 1.4;
}

.form-group {
    margin-bottom: 17px;
}

label {
    display: block;
    font-size: 13px;
    font-weight: bold;
    color: #4C0808;
    margin-bottom: 7px;
}

input, select {
    width: 100%;
    padding: 12px 13px;
    border: 1px solid #dedede;
    border-radius: 7px;
    font-family: 'Figtree', sans-serif;
    font-size: 14px;
    background: #fafafa;
    outline: none;
    transition: 0.2s;
}

input:focus, select:focus {
    border-color: #4C0808;
    box-shadow: 0 0 0 3px rgba(76, 8, 8, 0.10);
    background: #ffffff;
}

.password-wrapper {
    position: relative;
    display: flex;
    align-items: center;
}

.password-wrapper input {
    padding-right: 45px;
}

.toggle-password {
    position: absolute;
    right: 12px;
    background: none;
    border: none;
    cursor: pointer;
    color: #4C0808;
    display: flex;
    align-items: center;
    padding: 0;
}

button[type="submit"] {
    width: 100%;
    padding: 13px;
    background: #4C0808;
    color: #ffffff;
    border: none;
    border-radius: 7px;
    font-family: 'Figtree', sans-serif;
    font-size: 15px;
    font-weight: bold;
    cursor: pointer;
    transition: 0.2s;
    margin-top: 5px;
}

button[type="submit"]:hover {
    background: #6B1111;
}

.error {
    background: #FDE8E8;
    color: #B42318;
    padding: 11px;
    border-radius: 7px;
    font-size: 13px;
    margin-bottom: 17px;
}

.login-link {
    text-align: center;
    margin-top: 22px;
    font-size: 13px;
    color: #777777;
}

.login-link a {
    color: #4C0808;
    font-weight: bold;
    text-decoration: none;
}

.login-link a:hover {
    text-decoration: underline;
}

.footer {
    text-align: center;
    color: #E8D5A5;
    font-size: 11px;
    margin-top: 20px;
    line-height: 1.5;
}

.program-group {
    display: none;
}

.program-group.show {
    display: block;
}

@media (max-width: 480px) {
    .register-card {
        padding: 28px 22px;
    }
    .header h1 {
        font-size: 20px;
    }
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

        <form method="POST" action="" autocomplete="off">
            <div class="form-group">
                <label for="student_no">Student / Employee Number</label>
                <input type="text" id="student_no" name="student_no" placeholder="e.g. 23-01243" value="<?= old('student_no') ?>" autocomplete="off" required>
            </div>

            <div class="form-group">
                <label for="full_name">Full Name</label>
                <input type="text" id="full_name" name="full_name" placeholder="Enter your full name" value="<?= old('full_name') ?>" autocomplete="off" required>
            </div>

           <div class="form-group">
                <label for="role">Account Role</label>
                <select id="role" name="role" required>
                    <option value="student" selected>Student</option>
                </select>
            </div>

            <div class="form-group program-group" id="programGroup">
                <label for="program">Program / Department</label>
                <input type="text" id="program" name="program" placeholder="Enter your program (e.g. BSIT)" value="<?= old('program') ?>" maxlength="150" autocomplete="off">
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <div class="password-wrapper">
                    <input type="password" id="password" name="password" placeholder="Minimum 6 characters" minlength="6" autocomplete="new-password" required>
                    <button type="button" class="toggle-password" onclick="togglePassword('password', this)" aria-label="Toggle password visibility">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                            <circle cx="12" cy="12" r="3"></circle>
                        </svg>
                    </button>
                </div>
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

function togglePassword(inputId, btn) {
    const input = document.getElementById(inputId);
    const isPassword = input.type === 'password';
    input.type = isPassword ? 'text' : 'password';

    btn.innerHTML = isPassword
        ? `<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>`
        : `<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>`;
}
</script>

</body>
</html>