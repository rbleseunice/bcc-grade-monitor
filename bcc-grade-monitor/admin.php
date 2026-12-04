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
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Admin - Encode Grades</title>
<style>
body{font-family:system-ui,sans-serif;background:#f6f4f1;color:#1f2430;margin:0}
.wrap{max-width:960px;margin:0 auto;padding:20px 16px 48px}
header{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px}
h1{font-size:22px;margin:0;color:#7a1f2b}
.card{background:#fff;border:1px solid #e3dfd9;border-radius:12px;padding:18px;margin-top:16px}
h2{font-size:17px;margin:0 0 8px}
select,input[type=number]{padding:6px;border:1px solid #ccc;border-radius:6px}
input[type=number]{width:80px}
table{width:100%;border-collapse:collapse}
th,td{text-align:left;padding:8px;border-bottom:1px solid #e3dfd9;font-size:14px}
th{color:#667085;font-size:13px}
button{padding:10px 18px;background:#7a1f2b;color:#fff;border:0;border-radius:6px;cursor:pointer}
.ok{color:#1f7a4d;font-weight:600}
.scroll{overflow-x:auto}
</style>
</head>
<body>
<div class="wrap">
  <header>
    <h1>Admin: Encode Grades</h1>
    <div><?= e($_SESSION['full_name']) ?> &middot; <a href="logout.php">Log out</a></div>
  </header>

  <div class="card">
    <form method="get">
      <label>Select student:
        <select name="student_id" onchange="this.form.submit()">
          <option value="">-- choose --</option>
          <?php foreach ($students as $st): ?>
            <option value="<?= $st['id'] ?>" <?= $st['id'] == $sid ? 'selected' : '' ?>>
              <?= e($st['full_name']) ?> (<?= e($st['student_no']) ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </label>
    </form>
    <?php if ($msg): ?><p class="ok"><?= e($msg) ?></p><?php endif; ?>
  </div>

  <?php if ($sid): ?>
  <form method="post">
    <input type="hidden" name="student_id" value="<?= $sid ?>">
    <?php foreach ($bySem as $key => $subjects): [$y, $s] = explode('-', $key); ?>
    <div class="card">
      <h2><?= $ord[$y] ?> Year, <?= $ord[$s] ?> Semester</h2>
      <div class="scroll">
      <table>
        <tr><th>Code</th><th>Subject</th><th>Units</th><th>Grade (1.0 to 5.0)</th><th>Ongoing</th></tr>
        <?php foreach ($subjects as $r): ?>
        <tr>
          <td><?= e($r['code']) ?></td>
          <td><?= e($r['title']) ?></td>
          <td><?= e($r['units']) ?></td>
          <td><input type="number" step="0.01" min="1" max="5" name="grade[<?= $r['id'] ?>]"
                value="<?= ($r['grade'] !== null && !$r['is_ongoing']) ? e(number_format($r['grade'], 2, '.', '')) : '' ?>"></td>
          <td><input type="checkbox" name="ongoing[<?= $r['id'] ?>]" <?= $r['is_ongoing'] ? 'checked' : '' ?>></td>
        </tr>
        <?php endforeach; ?>
      </table>
      </div>
    </div>
    <?php endforeach; ?>
    <p><button type="submit">Save grades</button></p>
  </form>
  <?php endif; ?>
</div>
</body>
</html>