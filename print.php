<?php
session_start();
require_once 'config.php';
date_default_timezone_set('Asia/Manila');

// Kapag hindi naka-login, ibabalik sa login page
if (!isset($_SESSION['user_id'])) { header('Location: index.php'); exit; }
// Student view lang ito
if (($_SESSION['role'] ?? '') === 'admin') { header('Location: admin.php'); exit; }

function e($s) { return htmlspecialchars((string)$s); }

$user_id = $_SESSION['user_id'];
$u = $pdo->prepare('SELECT student_no, full_name FROM users WHERE id = ?');
$u->execute([$user_id]);
$me = $u->fetch();
$full_name  = $me['full_name'] ?? ($_SESSION['full_name'] ?? '');
$student_no = $me['student_no'] ?? '';

// Ang pinili ng student na ipi-print (0 = lahat)
$year = in_array($_GET['year'] ?? '', ['1','2','3','4'], true) ? (int)$_GET['year'] : 0;
$sem  = in_array($_GET['sem'] ?? '', ['1','2'], true) ? (int)$_GET['sem'] : 0;
$academicYear = trim($_GET['ay'] ?? '');

// Lahat ng subjects kasama ang grade ng student
$stmt = $pdo->prepare(
    'SELECT s.code, s.title, s.units, s.prerequisite, s.year_level, s.semester,
            g.grade, g.is_ongoing, g.remark
     FROM subjects s
     LEFT JOIN grades g ON g.subject_id = s.id AND g.user_id = ?
     ORDER BY s.year_level, s.semester, s.id'
);
$stmt->execute([$user_id]);
$rows = $stmt->fetchAll();

// Sinasala ang subjects ayon sa pinili
$scope = []; $bySem = [];
foreach ($rows as $r) {
    if ($year && $r['year_level'] != $year) continue;
    if ($sem  && $r['semester']   != $sem)  continue;
    $scope[] = $r;
    $bySem[$r['year_level'] . '-' . $r['semester']][] = $r;
}

// Kinakalkula ang GWA, subjects passed, at units para sa isang listahan ng subjects
// Ang INC, AW, at UW ay hindi kasama sa GWA dahil walang numerong grade
function calc($list) {
    $tu = 0; $du = 0; $pass = 0; $gu = 0; $w = 0;
    foreach ($list as $r) {
        $tu += $r['units'];
        if ($r['grade'] !== null && !$r['is_ongoing'] && empty($r['remark'])) {
            $gu += $r['units'];
            $w  += $r['units'] * $r['grade'];
            if ($r['grade'] <= 3.0) { $du += $r['units']; $pass++; }
        }
    }
    return [
        'gwa'    => $gu ? number_format($w / $gu, 2) : '-',
        'passed' => $pass,
        'count'  => count($list),
        'tu'     => $tu,
        'du'     => $du,
        'pct'    => $tu ? round($du / $tu * 100) : 0,
    ];
}

// Status ng bawat subject
function status($r) {
    if ($r['is_ongoing']) return 'Ongoing';
    if (!empty($r['remark'])) {
        $names = ['INC' => 'Incomplete', 'AW' => 'Authorized Withdrawal', 'UW' => 'Unauthorized Withdrawal'];
        return $names[$r['remark']] ?? $r['remark'];
    }
    if ($r['grade'] === null) return 'Not yet taken';
    if ($r['grade'] <= 3.0) return 'Passed';
    if ((float)$r['grade'] == 4.0) return 'Conditional';
    return 'Failed';
}

$all = calc($scope);
$ord = [1 => '1st', 2 => '2nd', 3 => '3rd', 4 => '4th'];
$yearLabel = $year ? $ord[$year] . ' Year' : 'All Years';
$semLabel  = $sem ? $ord[$sem] . ' Semester' : '1st & 2nd Semester';
$sheetNo = 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Print Grades | BCC Grade Monitor</title>
<style>
* { box-sizing: border-box; margin: 0; padding: 0; }
body { font-family: Arial, Helvetica, sans-serif; background: #e9e5e0; color: #222; }

/* Controls (hindi kasama sa print) */
.controls {
    max-width: 8.5in; margin: 16px auto; background: #fff; border-radius: 10px;
    padding: 14px 18px; display: flex; gap: 14px; align-items: flex-end; flex-wrap: wrap;
}
.controls label { font-size: 12px; color: #555; display: flex; flex-direction: column; gap: 4px; }
.controls select, .controls input { padding: 7px; border: 1px solid #ccc; border-radius: 6px; font-size: 13px; }
.controls button { padding: 9px 16px; border: 0; border-radius: 6px; background: #4C0808; color: #fff; cursor: pointer; font-size: 13px; }
.controls button.alt { background: #E8D5A5; color: #4C0808; font-weight: bold; }

/* Arrow button pabalik sa dashboard */
.back-arrow {
    width: 40px; height: 40px; border-radius: 50%;
    background: #4C0808; color: #E8D5A5;
    display: flex; align-items: center; justify-content: center;
    text-decoration: none; flex-shrink: 0;
    box-shadow: 0 2px 8px rgba(76, 8, 8, 0.35);
    transition: background 0.2s, transform 0.2s;
}
.back-arrow:hover { background: #6a0f0f; transform: translateX(-3px); }
.back-arrow:focus-visible { outline: 3px solid #E8D5A5; outline-offset: 2px; }
.back-arrow svg { width: 20px; height: 20px; }

/* Pahina */
.sheet {
    width: 8.5in; max-width: 100%; margin: 0 auto 16px; background: #fff;
    padding: 0.5in 0.55in; border: 1px solid #ddd;
}

/* Header: ang pangalan ng school ay nasa mismong gitna ng pahina */
.head {
    display: grid; grid-template-columns: 110px 1fr 110px; align-items: center;
    padding-bottom: 14px; position: relative;
}
.head img { width: 100px; height: 100px; object-fit: contain; }
.head .titles { text-align: center; }
.school {
    font-family: Georgia, 'Times New Roman', serif;
    font-size: 27px; font-weight: bold; color: #4C0808; letter-spacing: 1.5px; line-height: 1.15;
}
.address { font-size: 11px; color: #7a6a4a; letter-spacing: 3px; text-transform: uppercase; margin-top: 4px; }
.report {
    display: inline-block; margin-top: 10px; padding: 5px 20px;
    border-top: 1px solid #E8D5A5; border-bottom: 1px solid #E8D5A5;
    font-size: 13px; font-weight: bold; color: #4C0808; letter-spacing: 3px; text-transform: uppercase;
}
/* Dobleng linya: maroon at gold */
.head::after {
    content: ""; position: absolute; left: 0; right: 0; bottom: 0; height: 6px;
    border-top: 3px solid #4C0808; border-bottom: 1px solid #C9A961;
}

.mini { display: flex; justify-content: space-between; border-bottom: 1.5px solid #333; padding-bottom: 8px; font-size: 12px; }
.mini b { color: #4C0808; }

/* Impormasyon ng student (nakahanay sa kaliwa) */
.info { margin: 18px 6px 14px; font-size: 14px; line-height: 2; }
.info span { display: inline-block; min-width: 170px; }

.overview { border: 1px solid #ccc; border-radius: 12px; padding: 14px 16px; margin-bottom: 18px; }
.overview h3 { color: #4C0808; font-size: 16px; margin-bottom: 10px; }
.stats { display: grid; grid-template-columns: repeat(3, 1fr); gap: 14px; }
.stat { border: 1px solid #e6e6e6; border-left: 4px solid #4C0808; border-radius: 10px; padding: 10px 14px; }
.stat b { display: block; font-size: 24px; color: #4C0808; }
.stat small { font-size: 12px; color: #333; }
.completion { display: flex; justify-content: space-between; margin-top: 12px; font-size: 12px; color: #555; }
.completion b { color: #4C0808; }
.bar { height: 7px; border-radius: 99px; background: #eee; margin: 6px 0; overflow: hidden; }
.bar i { display: block; height: 100%; background: #4C0808; }

.semtitle { font-size: 15px; color: #4C0808; border-left: 4px solid #4C0808; padding-left: 8px; margin-bottom: 8px; }
table { width: 100%; border-collapse: collapse; }
th { background: #4C0808; color: #fff; padding: 7px 8px; font-size: 11px; text-align: left; }
td { padding: 7px 8px; font-size: 11px; border-bottom: 1px solid #e5e5e5; vertical-align: middle; }
td.c, th.c { text-align: center; }
.semfoot { display: flex; justify-content: space-between; margin-top: 10px; font-size: 12px; font-weight: bold; color: #4C0808; }
.printed { margin-top: 14px; font-size: 10px; color: #777; text-align: right; }

/* Print: bawat semester ay sariling pahina, walang URL, petsa, o page number sa papel */
@page { size: letter; margin: 0; }
@media print {
    body { background: #fff; }
    .no-print { display: none !important; }
    .sheet { width: auto; margin: 0; border: 0; padding: 14mm 16mm; page-break-after: always; break-after: page; }
    .sheet:last-child { page-break-after: auto; break-after: auto; }
    * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
}
</style>
</head>
<body>

<!-- Dito pipili ng ipi-print -->
<form class="controls no-print" method="get">
    <!-- Arrow pabalik sa dashboard -->
    <a href="dashboard.php" class="back-arrow" title="Back to dashboard" aria-label="Back to dashboard">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <line x1="19" y1="12" x2="5" y2="12"></line>
            <polyline points="12 19 5 12 12 5"></polyline>
        </svg>
    </a>

    <label>Year
        <select name="year">
            <option value="">All years</option>
            <?php foreach ($ord as $n => $l): ?>
                <option value="<?= $n ?>" <?= $year === $n ? 'selected' : '' ?>><?= $l ?> Year</option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Semester
        <select name="sem">
            <option value="">Both semesters</option>
            <option value="1" <?= $sem === 1 ? 'selected' : '' ?>>1st Semester</option>
            <option value="2" <?= $sem === 2 ? 'selected' : '' ?>>2nd Semester</option>
        </select>
    </label>
    <label>Academic Year
        <input type="text" name="ay" value="<?= e($academicYear) ?>" placeholder="e.g. 2026-2027">
    </label>
    <button type="submit">Show</button>
    <button type="button" class="alt" onclick="window.print()">🖨️ Print</button>
</form>

<?php foreach ($bySem as $key => $subjects):
    [$y, $s] = explode('-', $key);
    $c = calc($subjects);
    $sheetNo++; ?>
<section class="sheet">

    <?php if ($sheetNo === 1): ?>
    <!-- Unang pahina: buong header at Academic Overview -->
    <div class="head">
        <img src="bcc-logo.png" alt="BCC Logo" onerror="this.style.visibility='hidden'">
        <div class="titles">
            <div class="school">BINANGONAN CATHOLIC COLLEGE</div>
            <div class="address">Binangonan, Rizal</div>
            <div class="report">Student Subject Checklist and Grades</div>
        </div>
        <div></div>
    </div>

    <!-- Impormasyon ng student -->
    <div class="info">
        <div><span>Student Name:</span> <?= e($full_name) ?></div>
        <div><span>Student Number / ID:</span> <?= e($student_no) ?></div>
        <div><span>Program &amp; Year:</span> BSIT - <?= e($yearLabel) ?></div>
        <div><span>Academic Year / Semester:</span> <?= $academicYear !== '' ? e($academicYear) : '__________' ?> / <?= e($semLabel) ?></div>
    </div>

    <div class="overview">
        <h3>Academic Overview</h3>
        <div class="stats">
            <div class="stat"><b><?= e($all['gwa']) ?></b><small>Overall GWA</small></div>
            <div class="stat"><b><?= $all['passed'] ?></b><small>Subjects Passed</small></div>
            <div class="stat"><b><?= $all['count'] - $all['passed'] ?></b><small>Subjects Remaining</small></div>
        </div>
        <div class="completion"><span>Academic Completion</span><b><?= $all['pct'] ?>%</b></div>
        <div class="bar"><i style="width:<?= $all['pct'] ?>%"></i></div>
        <div class="completion">
            <span><?= $all['du'] ?> of <?= $all['tu'] ?> units completed</span>
            <span><?= $all['tu'] - $all['du'] ?> units remaining</span>
        </div>
    </div>
    <?php else: ?>
    <!-- Susunod na pahina: maliit na header lang -->
    <div class="mini">
        <span><b>BINANGONAN CATHOLIC COLLEGE</b> - Student Subject Checklist and Grades</span>
        <span><?= e($full_name) ?> (<?= e($student_no) ?>)</span>
    </div>
    <div style="height:14px"></div>
    <?php endif; ?>

    <!-- Table ng semester -->
    <div class="semtitle"><?= $ord[$y] ?> Year - <?= $ord[$s] ?> Semester</div>
    <table>
        <thead>
            <tr>
                <th>Code</th>
                <th>Descriptive Title</th>
                <th class="c">Units</th>
                <th>Pre-Requisite</th>
                <th class="c">Grade</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($subjects as $r): ?>
            <tr>
                <td><strong><?= e($r['code']) ?></strong></td>
                <td><?= e($r['title']) ?></td>
                <td class="c"><?= e($r['units']) ?></td>
                <td><?= e($r['prerequisite']) ?></td>
                <td class="c"><?php
                    if (!empty($r['remark'])) echo e($r['remark']);
                    elseif ($r['grade'] !== null && !$r['is_ongoing']) echo e(number_format((float)$r['grade'], 1));
                    else echo '-';
                ?></td>
                <td><?= e(status($r)) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <div class="semfoot">
        <span>Total units: <?= $c['tu'] ?></span>
        <span>Semester GWA: <?= e($c['gwa']) ?></span>
    </div>
    <div class="printed">Printed on <?= date('F j, Y') ?></div>

</section>
<?php endforeach; ?>

</body>
</html>