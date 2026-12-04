<?php
session_start();
require 'config.php';

// Kapag hindi naka-login, ibabalik sa login page
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

// Kung admin, ilipat sa admin page
if ($_SESSION['role'] === 'admin') {
    header('Location: admin.php');
    exit;
}

function e($s) { return htmlspecialchars((string)$s); }

// Kinukuha ang lahat ng subjects kasama ang grade ng user na naka-login
$stmt = $pdo->prepare(
    'SELECT s.code, s.title, s.units, s.prerequisite, s.year_level, s.semester, g.grade, g.is_ongoing, g.remark
     FROM subjects s
     LEFT JOIN grades g ON g.subject_id = s.id AND g.user_id = ?
     ORDER BY s.year_level, s.semester, s.id'
);
$stmt->execute([$_SESSION['user_id']]);
$rows = $stmt->fetchAll();

// Kinakalkula ang units, passed subjects, at weighted GWA
// Ang INC, AW, at UW ay hindi kasama sa GWA dahil walang numerong grade
$totalUnits = 0; $doneUnits = 0; $passed = 0; $gradedUnits = 0; $weighted = 0;
$bySem = []; $passedCodes = [];
foreach ($rows as $r) {
    $totalUnits += $r['units'];
    $bySem[$r['year_level'] . '-' . $r['semester']][] = $r;
    if ($r['grade'] !== null && !$r['is_ongoing'] && empty($r['remark'])) {
        $gradedUnits += $r['units'];
        $weighted    += $r['units'] * $r['grade'];
        if ($r['grade'] <= 3.0) {               // 3.0 pababa = passed
            $doneUnits += $r['units'];
            $passed++;
            $passedCodes[] = $r['code'];
        }
    }
}
$gwa = $gradedUnits ? number_format($weighted / $gradedUnits, 2) : '-';
$pct = $totalUnits ? round($doneUnits / $totalUnits * 100) : 0;

// Hinahanap kung anong prerequisite ang hindi pa pasado
function missingPrereqs($r, $passedCodes) {
    $p = trim($r['prerequisite']);
    if ($p === '' || $p === 'None' || stripos($p, 'Standing') !== false) return [];
    $missing = [];
    foreach (explode('/', $p) as $code) {
        $code = trim($code);
        if (!in_array($code, $passedCodes)) $missing[] = $code;
    }
    return $missing;
}

// Status ng bawat subject
function status($r) {
    if ($r['is_ongoing']) return ['Ongoing', 'ing'];
    if (!empty($r['remark'])) {
        $names = ['INC' => ['Incomplete', 'ing'], 'AW' => ['Authorized Withdrawal', 'no'], 'UW' => ['Unauthorized Withdrawal', 'bad']];
        return $names[$r['remark']] ?? [$r['remark'], 'no'];
    }
    if ($r['grade'] === null) return ['Not yet taken', 'no'];
    if ($r['grade'] <= 3.0) return ['Passed', 'ok'];
    if ((float)$r['grade'] == 4.0) return ['Conditional', 'ing'];
    return ['Failed', 'bad'];
}
$ord = [1 => '1st', 2 => '2nd', 3 => '3rd', 4 => '4th'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>My Checklist</title>
<style>
body{font-family:system-ui,sans-serif;background:#f6f4f1;color:#1f2430;margin:0}
.wrap{max-width:960px;margin:0 auto;padding:20px 16px 48px}
header{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px}
h1{font-size:22px;margin:0;color:#7a1f2b}
.card{background:#fff;border:1px solid #e3dfd9;border-radius:12px;padding:18px;margin-top:16px}
.stats{display:grid;grid-template-columns:repeat(3,1fr);gap:10px}
.stats b{display:block;font-size:26px}.stats span{font-size:12px;color:#667085}
.bar{height:10px;border-radius:99px;background:#e3dfd9;overflow:hidden;margin:10px 0 4px}
.bar i{display:block;height:100%;background:#7a1f2b}
.scroll{overflow-x:auto}
table{width:100%;border-collapse:collapse;min-width:640px}
th,td{text-align:left;padding:9px 8px;border-bottom:1px solid #e3dfd9;font-size:14px}
th{color:#667085;font-size:13px}
.pill{font-size:12px;font-weight:600;padding:3px 10px;border-radius:99px}
.ok{background:#e3f3ea;color:#1f7a4d}.bad{background:#fde8e6;color:#b42318}
.ing{background:#fdf1d6;color:#8a5a00}.no{background:#e3dfd9;color:#667085}
h2{font-size:17px;margin:0 0 8px}
.warn{font-size:12px;color:#b42318;margin-top:4px}
</style>
</head>
<body>
<div class="wrap">
  <header>
    <h1>Subject Checklist and Grade Monitor</h1>
    <div><?= e($_SESSION['full_name']) ?> &middot; <a href="logout.php">Log out</a></div>
  </header>

  <div class="card">
    <div class="stats">
      <div><b><?= e($gwa) ?></b><span>Overall GWA</span></div>
      <div><b><?= $passed ?></b><span>Subjects passed</span></div>
      <div><b><?= count($rows) - $passed ?></b><span>Subjects remaining</span></div>
    </div>
    <div class="bar"><i style="width:<?= $pct ?>%"></i></div>
    <span style="font-size:13px;color:#667085"><?= $doneUnits ?> of <?= $totalUnits ?> units completed (<?= $pct ?>%)</span>
  </div>

  <?php foreach ($bySem as $key => $subjects):
      [$y, $s] = explode('-', $key); ?>
  <div class="card">
    <h2><?= $ord[$y] ?> Year, <?= $ord[$s] ?> Semester</h2>
    <div class="scroll">
    <table>
      <tr><th>Code</th><th>Subject</th><th>Units</th><th>Prerequisite</th><th>Grade</th><th>Status</th></tr>
      <?php foreach ($subjects as $r): [$label, $cls] = status($r); ?>
      <tr>
        <td><?= e($r['code']) ?></td>
        <td><?= e($r['title']) ?></td>
        <td><?= e($r['units']) ?></td>
        <td><?= e($r['prerequisite']) ?></td>
        <td><?php
            if (!empty($r['remark'])) echo e($r['remark']);
            elseif ($r['grade'] !== null && !$r['is_ongoing']) echo e(number_format((float)$r['grade'], 1));
            else echo '-';
        ?></td>
        <td><span class="pill <?= $cls ?>"><?= $label ?></span>
        <?php if ($r['grade'] === null && !$r['is_ongoing'] && empty($r['remark'])) {
            $miss = missingPrereqs($r, $passedCodes);
            if ($miss): ?>
            <div class="warn">Needs: <?= e(implode(', ', $miss)) ?></div>
        <?php endif; } ?></td>
      </tr>
      <?php endforeach; ?>
    </table>
    </div>
  </div>
  <?php endforeach; ?>
</div>
</body>
</html>