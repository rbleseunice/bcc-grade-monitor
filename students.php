<?php
session_start();
require_once 'config.php';

// Admin lang ang pwedeng pumasok dito
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: index.php');
    exit;
}
function e($s) { return htmlspecialchars((string)$s); }

$admin_id = $_SESSION['user_id'];

// Pag-reset ng password ng isang student
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id  = (int)($_POST['student_id'] ?? 0);
    $new = $_POST['new_password'] ?? '';

    if ($id <= 0 || strlen($new) < 6) {
        $_SESSION['flash'] = ['type' => 'err', 'msg' => 'New password must be at least 6 characters.'];
    } else {
        // Hindi sine-save ang mismong password, kundi ang hash nito
        $hash = password_hash($new, PASSWORD_DEFAULT);
        // "role = 'student'" para hindi mabago ang password ng admin dito
        $upd = $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ? AND role = 'student'");
        $upd->execute([$hash, $id]);
        $_SESSION['flash'] = $upd->rowCount()
            ? ['type' => 'ok',  'msg' => 'Password was reset.']
            : ['type' => 'err', 'msg' => 'No changes made.'];
    }
    // Post/Redirect/Get: iniiwasan ang paulit-ulit na pag-submit kapag nag-refresh
    header('Location: students.php');
    exit;
}

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

// Listahan ng lahat ng students
$students = $pdo->query(
    "SELECT id, student_no, full_name, created_at, profile_pic FROM users WHERE role = 'student' ORDER BY full_name"
)->fetchAll();

// Impormasyon ng admin para sa header
$a = $pdo->prepare('SELECT full_name, profile_pic FROM users WHERE id = ?');
$a->execute([$admin_id]);
$adminRow  = $a->fetch();
$adminName = $adminRow['full_name'] ?? ($_SESSION['full_name'] ?? 'Admin');
$adminPic = null;
if (!empty($adminRow['profile_pic']) && is_file(__DIR__ . '/' . $adminRow['profile_pic'])) {
    $adminPic = $adminRow['profile_pic'] . '?v=' . filemtime(__DIR__ . '/' . $adminRow['profile_pic']);
}

// URL ng larawan ng isang student (kung meron)
function avatarUrl($path) {
    if (!empty($path) && is_file(__DIR__ . '/' . $path)) {
        return $path . '?v=' . filemtime(__DIR__ . '/' . $path);
    }
    return null;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Students | BCC Grade Monitor</title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@600;700&family=Figtree:wght@400;500;600&display=swap">
<style>
* { margin: 0; padding: 0; box-sizing: border-box; }

body {
    font-family: 'Figtree', sans-serif;
    background: #4C0808;
    min-height: 100vh;
    color: #333333;
}

.top-header {
    background: #4C0808;
    padding: 20px 40px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-bottom: 1px solid rgba(232, 213, 165, 0.2);
}

.brand-section { display: flex; align-items: center; gap: 15px; }

.logo {
    width: 45px; height: 45px;
    background: #ffffff;
    border-radius: 50%;
    display: flex; justify-content: center; align-items: center;
    overflow: hidden;
    border: 2px solid #E8D5A5;
}
.logo img { width: 100%; height: 100%; object-fit: contain; }

.brand-title { color: #ffffff; font-family: 'Bricolage Grotesque', sans-serif; font-size: 20px; }
.brand-subtitle { color: #E8D5A5; font-size: 11px; }

.user-nav { display: flex; align-items: center; gap: 18px; }

.nav-link {
    color: #E8D5A5; text-decoration: none; font-weight: 600; font-size: 13px;
    padding: 8px 14px; border: 1px solid rgba(232, 213, 165, 0.4); border-radius: 8px;
    transition: 0.2s;
}
.nav-link:hover { background: rgba(232, 213, 165, 0.15); }
.nav-link.active { background: #E8D5A5; color: #4C0808; border-color: #E8D5A5; }

.user-profile-info { display: flex; align-items: center; gap: 10px; color: #ffffff; }
.user-avatar {
    width: 38px; height: 38px;
    background: #E8D5A5; color: #4C0808;
    border-radius: 50%;
    display: flex; justify-content: center; align-items: center;
    font-weight: bold; font-size: 16px; overflow: hidden;
}
.user-avatar img { width: 100%; height: 100%; object-fit: cover; }
.user-details { font-size: 13px; line-height: 1.3; }
.user-name { font-weight: 600; }
.user-role { font-size: 11px; color: #E8D5A5; letter-spacing: 0.5px; }

.logout-btn {
    background: #ffffff; color: #4C0808;
    padding: 8px 16px; border-radius: 8px;
    text-decoration: none; font-weight: 600; font-size: 13px;
    transition: 0.2s;
}
.logout-btn:hover { background: #E8D5A5; }

.main-container { max-width: 1200px; margin: 30px auto; padding: 0 20px 40px; }

.welcome-banner {
    background: linear-gradient(135deg, #5B0C0C 0%, #3B0505 100%);
    border: 1px solid rgba(232, 213, 165, 0.3);
    border-radius: 16px;
    padding: 30px;
    color: #ffffff;
    margin-bottom: 25px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.2);
    display: flex; justify-content: space-between; align-items: center; gap: 20px; flex-wrap: wrap;
}
.welcome-text h1 { font-family: 'Bricolage Grotesque', sans-serif; font-size: 26px; margin-bottom: 6px; }
.welcome-text p { color: #E8D5A5; font-size: 14px; }

.search {
    padding: 12px 14px; border-radius: 10px; border: 0; font-size: 14px; font-family: inherit;
    background: #ffffff; color: #333; min-width: 260px;
}
.search:focus { outline: 3px solid #E8D5A5; }

.msg-ok, .msg-err {
    padding: 14px 18px; border-radius: 12px; font-size: 14px; font-weight: 600;
    margin-bottom: 20px; box-shadow: 0 8px 25px rgba(0,0,0,0.1);
}
.msg-ok  { background: #e3f3ea; color: #1f7a4d; }
.msg-err { background: #fde8e6; color: #b42318; }

.section-container {
    background: #ffffff; border-radius: 16px; padding: 25px;
    box-shadow: 0 8px 25px rgba(0,0,0,0.1);
}
.section-title {
    font-family: 'Bricolage Grotesque', sans-serif; color: #4C0808; font-size: 18px;
    margin-bottom: 20px; padding-left: 10px; border-left: 4px solid #4C0808;
}

.scroll { overflow-x: auto; }
table { width: 100%; border-collapse: collapse; text-align: left; }
th { background: #4C0808; color: #ffffff; padding: 12px 15px; font-size: 13px; font-weight: 600; }
th:first-child { border-top-left-radius: 8px; border-bottom-left-radius: 8px; }
th:last-child { border-top-right-radius: 8px; border-bottom-right-radius: 8px; }
td { padding: 12px 15px; font-size: 13px; border-bottom: 1px solid #f0f0f0; color: #333333; vertical-align: middle; }
tr:hover td { background: #fafafa; }

.who { display: flex; align-items: center; gap: 10px; }
.mini-avatar {
    width: 34px; height: 34px; border-radius: 50%; background: #E8D5A5; color: #4C0808;
    display: flex; align-items: center; justify-content: center; font-weight: bold; font-size: 14px;
    overflow: hidden; flex-shrink: 0; border: 2px solid #f3e8c8;
}
.mini-avatar img { width: 100%; height: 100%; object-fit: cover; }

.reset-form { display: flex; gap: 8px; }
.reset-form input {
    width: 150px; padding: 8px 10px; border: 1px solid #d0d5dd; border-radius: 8px;
    font-size: 13px; font-family: inherit;
}
.reset-form input:focus { outline: 2px solid #E8D5A5; border-color: #4C0808; }
.btn-reset {
    padding: 8px 14px; background: #4C0808; color: #fff; border: 0; border-radius: 8px;
    font-size: 13px; font-weight: 600; cursor: pointer; font-family: inherit; transition: 0.2s;
}
.btn-reset:hover { background: #6a0f0f; }

.btn-encode {
    display: inline-block; padding: 8px 14px; background: #E8D5A5; color: #4C0808;
    border-radius: 8px; text-decoration: none; font-size: 13px; font-weight: 600; transition: 0.2s;
}
.btn-encode:hover { background: #4C0808; color: #E8D5A5; }

.empty { text-align: center; padding: 40px 20px; color: #667085; }
.empty .big { font-size: 40px; margin-bottom: 8px; }
.hidden { display: none; }

@media (max-width: 768px) {
    .top-header { padding: 15px 20px; flex-direction: column; gap: 15px; }
    .user-nav { flex-wrap: wrap; justify-content: center; }
    .welcome-banner { flex-direction: column; align-items: stretch; }
    .search { min-width: 0; width: 100%; }
    th, td { padding: 10px 8px; font-size: 12px; }
    .reset-form input { width: 110px; }
}
</style>
</head>
<body>

    <header class="top-header">
        <div class="brand-section">
            <div class="logo">
                <img src="bcc-logo.png" alt="BCC Logo" onerror="this.style.display='none'">
            </div>
            <div>
                <div class="brand-title">Binangonan Catholic College</div>
                <div class="brand-subtitle">Subject Checklist and Grade Monitor</div>
            </div>
        </div>

        <div class="user-nav">
            <a href="admin.php" class="nav-link">📝 Encode Grades</a>
            <a href="students.php" class="nav-link active">👥 Students</a>
            <div class="user-profile-info">
                <div class="user-avatar">
                    <?php if ($adminPic): ?>
                        <img src="<?= e($adminPic) ?>" alt="Profile">
                    <?php else: ?>
                        <?= e(strtoupper(substr($adminName, 0, 1))) ?>
                    <?php endif; ?>
                </div>
                <div class="user-details">
                    <div class="user-name"><?= e($adminName) ?></div>
                    <div class="user-role">ADMIN</div>
                </div>
            </div>
            <a href="logout.php" class="logout-btn">Log Out</a>
        </div>
    </header>

    <main class="main-container">

        <div class="welcome-banner">
            <div class="welcome-text">
                <h1>Students</h1>
                <p>Total registered students: <?= count($students) ?></p>
            </div>
            <input type="text" id="search" class="search" placeholder="🔍 Search name or student number">
        </div>

        <?php if ($flash): ?>
            <div class="<?= $flash['type'] === 'ok' ? 'msg-ok' : 'msg-err' ?>">
                <?= $flash['type'] === 'ok' ? '✅' : '⚠️' ?> <?= e($flash['msg']) ?>
            </div>
        <?php endif; ?>

        <div class="section-container">
            <div class="section-title">Registered Students</div>

            <?php if (!$students): ?>
                <div class="empty">
                    <div class="big">🎓</div>
                    <p>No students yet. Students will appear here after they register.</p>
                </div>
            <?php else: ?>
            <div class="scroll">
            <table id="studentTable">
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Student No.</th>
                        <th>Registered</th>
                        <th>Reset Password</th>
                        <th>Grades</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($students as $st): $pic = avatarUrl($st['profile_pic']); ?>
                    <tr data-search="<?= e(strtolower($st['full_name'] . ' ' . $st['student_no'])) ?>">
                        <td>
                            <div class="who">
                                <div class="mini-avatar">
                                    <?php if ($pic): ?>
                                        <img src="<?= e($pic) ?>" alt="">
                                    <?php else: ?>
                                        <?= e(strtoupper(substr($st['full_name'], 0, 1))) ?>
                                    <?php endif; ?>
                                </div>
                                <strong><?= e($st['full_name']) ?></strong>
                            </div>
                        </td>
                        <td><?= e($st['student_no']) ?></td>
                        <td><?= e(substr($st['created_at'], 0, 10)) ?></td>
                        <td>
                            <form method="post" class="reset-form"
                                  onsubmit="return confirm('Reset password for <?= e(addslashes($st['full_name'])) ?>?')">
                                <input type="hidden" name="student_id" value="<?= $st['id'] ?>">
                                <input type="password" name="new_password" placeholder="New password" minlength="6" required autocomplete="new-password">
                                <button type="submit" class="btn-reset">Reset</button>
                            </form>
                        </td>
                        <td><a href="admin.php?student_id=<?= $st['id'] ?>" class="btn-encode">Encode</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            </div>
            <p class="empty hidden" id="noResult">No student matches your search.</p>
            <?php endif; ?>
        </div>

    </main>

<script>
// Paghahanap: sinasala ang listahan habang nagta-type
var box = document.getElementById('search');
if (box) {
    box.addEventListener('input', function () {
        var q = this.value.trim().toLowerCase();
        var shown = 0;
        document.querySelectorAll('#studentTable tbody tr').forEach(function (row) {
            var match = row.getAttribute('data-search').indexOf(q) !== -1;
            row.style.display = match ? '' : 'none';
            if (match) shown++;
        });
        var none = document.getElementById('noResult');
        if (none) none.classList.toggle('hidden', shown !== 0);
    });
}
</script>

</body>
</html>