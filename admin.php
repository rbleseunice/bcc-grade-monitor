<?php
session_start();
require 'config.php';

// Admin lang ang pwedeng pumasok dito
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: index.php');
    exit;
}
function e($s) { return htmlspecialchars((string)$s); }

// Listahan ng students para sa dropdown
$students = $pdo->query("SELECT id, student_no, full_name FROM users WHERE role = 'student' ORDER BY full_name")->fetchAll();
$validIds = array_column($students, 'id');

$sid = (int)($_GET['student_id'] ?? $_POST['student_id'] ?? 0);
if (!in_array($sid, $validIds)) $sid = 0;
$msg = '';

// Pag-save ng grades
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $sid) {
    $subjectIds = $pdo->query('SELECT id FROM subjects')->fetchAll(PDO::FETCH_COLUMN);
    $pdo->beginTransaction();
    // Kapag may grade na, i-update. Kapag wala pa, mag-insert.
    $save = $pdo->prepare(
        'INSERT INTO grades (user_id, subject_id, grade, is_ongoing) VALUES (?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE grade = VALUES(grade), is_ongoing = VALUES(is_ongoing)'
    );
    $remove = $pdo->prepare('DELETE FROM grades WHERE user_id = ? AND subject_id = ?');

    foreach ($subjectIds as $subId) {
        $val = trim($_POST['grade'][$subId] ?? '');
        $ongoing = isset($_POST['ongoing'][$subId]);
        if ($ongoing) {
            $save->execute([$sid, $subId, null, 1]);
        } elseif ($val !== '' && is_numeric($val) && $val >= 1 && $val <= 5) {
            $save->execute([$sid, $subId, $val, 0]);
        } else {
            $remove->execute([$sid, $subId]);  // walang grade = binubura
        }
    }
    $pdo->commit();
    $msg = 'Grades saved.';
}

// Kunin ang subjects at grades ng napiling student
$bySem = [];
if ($sid) {
    $stmt = $pdo->prepare(
        'SELECT s.id, s.code, s.title, s.units, s.year_level, s.semester, g.grade, g.is_ongoing
         FROM subjects s LEFT JOIN grades g ON g.subject_id = s.id AND g.user_id = ?
         ORDER BY s.year_level, s.semester, s.id'
    );
    $stmt->execute([$sid]);
    foreach ($stmt->fetchAll() as $r) {
        $bySem[$r['year_level'] . '-' . $r['semester']][] = $r;
    }
}
$ord = [1 => '1st', 2 => '2nd', 3 => '3rd', 4 => '4th'];

// Para sa banner at header (design lang)
$selectedLabel = '';
foreach ($students as $st) {
    if ($st['id'] == $sid) $selectedLabel = $st['full_name'] . ' • ' . $st['student_no'];
}
$adminName = $_SESSION['full_name'] ?? 'Admin';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Admin - Encode Grades | BCC Grade Monitor</title>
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

.user-profile-info { display: flex; align-items: center; gap: 10px; color: #ffffff; }
.user-avatar {
    width: 38px; height: 38px;
    background: #E8D5A5; color: #4C0808;
    border-radius: 50%;
    display: flex; justify-content: center; align-items: center;
    font-weight: bold; font-size: 16px;
}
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

.main-container { max-width: 1200px; margin: 30px auto; padding: 0 20px 100px; }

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

.picker { display: flex; flex-direction: column; gap: 6px; min-width: 280px; }
.picker label { color: #E8D5A5; font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; }
.picker select {
    padding: 12px 14px; border-radius: 10px; border: 0; font-size: 14px; font-family: inherit;
    background: #ffffff; color: #4C0808; font-weight: 600; cursor: pointer;
}
.picker select:focus { outline: 3px solid #E8D5A5; }

.msg-ok {
    background: #e3f3ea; color: #1f7a4d; padding: 14px 18px; border-radius: 12px;
    font-size: 14px; font-weight: 600; margin-bottom: 20px;
    box-shadow: 0 8px 25px rgba(0,0,0,0.1);
}

.card { background: #ffffff; padding: 24px; border-radius: 16px; box-shadow: 0 8px 25px rgba(0,0,0,0.1); }
.empty { text-align: center; padding: 50px 20px; }
.empty .big { font-size: 42px; margin-bottom: 10px; }
.empty h2 { font-family: 'Bricolage Grotesque', sans-serif; color: #4C0808; font-size: 20px; margin-bottom: 6px; }
.empty p { color: #667085; font-size: 14px; }

.section-container {
    background: #ffffff; border-radius: 16px; padding: 25px;
    box-shadow: 0 8px 25px rgba(0,0,0,0.1); margin-bottom: 30px;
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
th.c, td.c { text-align: center; }

input[type=number] {
    width: 100px; padding: 8px 10px; border: 1px solid #d0d5dd; border-radius: 8px;
    font-size: 13px; font-family: inherit; background: #fff; color: #222;
}
input[type=number]:focus { outline: 2px solid #E8D5A5; border-color: #4C0808; }
input[type=checkbox] { width: 17px; height: 17px; accent-color: #4C0808; cursor: pointer; }

/* Save bar sa ibaba: laging kita habang nag-e-encode */
.save-bar {
    position: fixed; left: 0; right: 0; bottom: 0; z-index: 20;
    background: #ffffff; border-top: 3px solid #E8D5A5;
    padding: 12px 24px; display: flex; justify-content: space-between; align-items: center; gap: 12px;
    box-shadow: 0 -8px 25px rgba(0,0,0,0.25);
}
.save-bar span { font-size: 13px; color: #667085; }
.save-bar b { color: #4C0808; }
.btn-save {
    padding: 12px 28px; background: #4C0808; color: #fff; border: 0; border-radius: 10px;
    font-size: 15px; font-weight: 700; cursor: pointer; font-family: inherit; transition: 0.2s;
}
.btn-save:hover { background: #6a0f0f; }

@media (max-width: 768px) {
    .top-header { padding: 15px 20px; flex-direction: column; gap: 15px; }
    .user-nav { flex-wrap: wrap; justify-content: center; }
    .welcome-banner { flex-direction: column; align-items: stretch; }
    .picker { min-width: 0; }
    th, td { padding: 10px 8px; font-size: 12px; }
    .save-bar { padding: 10px 16px; }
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
            <a href="students.php" class="nav-link">👥 Students</a>
            <div class="user-profile-info">
                <div class="user-avatar"><?= e(strtoupper(substr($adminName, 0, 1))) ?></div>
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
                <h1>Encode Grades</h1>
                <p><?= $selectedLabel !== '' ? e($selectedLabel) : 'Choose a student to view and encode grades' ?></p>
            </div>
            <form method="get" class="picker">
                <label for="student_id">Select student</label>
                <select name="student_id" id="student_id" onchange="this.form.submit()">
                    <option value="">-- choose --</option>
                    <?php foreach ($students as $st): ?>
                        <option value="<?= $st['id'] ?>" <?= $st['id'] == $sid ? 'selected' : '' ?>>
                            <?= e($st['full_name']) ?> (<?= e($st['student_no']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </form>
        </div>

        <?php if ($msg): ?>
            <div class="msg-ok">✅ <?= e($msg) ?></div>
        <?php endif; ?>

        <?php if (!$sid): ?>
            <div class="card empty">
                <div class="big">🎓</div>
                <h2><?= $students ? 'No student selected' : 'No students yet' ?></h2>
                <p><?= $students
                    ? 'Pick a student from the list above to start encoding grades.'
                    : 'Students will appear here after they register.' ?></p>
            </div>
        <?php else: ?>

        <form method="post">
            <input type="hidden" name="student_id" value="<?= $sid ?>">

            <?php foreach ($bySem as $key => $subjects): [$y, $s] = explode('-', $key); ?>
            <div class="section-container">
                <div class="section-title"><?= $ord[$y] ?> Year - <?= $ord[$s] ?> Semester</div>
                <div class="scroll">
                <table>
                    <thead>
                        <tr>
                            <th>Code</th>
                            <th>Descriptive Title</th>
                            <th class="c">Units</th>
                            <th>Grade (1.0 to 5.0)</th>
                            <th class="c">Ongoing</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($subjects as $r): ?>
                        <tr>
                            <td><strong><?= e($r['code']) ?></strong></td>
                            <td><?= e($r['title']) ?></td>
                            <td class="c"><?= e($r['units']) ?></td>
                            <td><input type="number" step="0.01" min="1" max="5" name="grade[<?= $r['id'] ?>]"
                                  value="<?= ($r['grade'] !== null && !$r['is_ongoing']) ? e(number_format($r['grade'], 2, '.', '')) : '' ?>"></td>
                            <td class="c"><input type="checkbox" name="ongoing[<?= $r['id'] ?>]" <?= $r['is_ongoing'] ? 'checked' : '' ?>></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                </div>
            </div>
            <?php endforeach; ?>

            <!-- Save bar -->
            <div class="save-bar">
                <span>Encoding for <b><?= e($selectedLabel !== '' ? explode(' • ', $selectedLabel)[0] : '') ?></b></span>
                <button type="submit" class="btn-save">💾 Save Grades</button>
            </div>
        </form>

        <?php endif; ?>
    </main>

</body>
</html>