<?php
session_start();
require_once 'config.php';

// Kapag hindi naka-login, ibabalik sa login page
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

// Kung admin, ilipat sa admin page
if (($_SESSION['role'] ?? '') === 'admin') {
    header('Location: admin.php');
    exit;
}

function e($s) { return htmlspecialchars((string)$s); }

$user_id = $_SESSION['user_id'];
$role    = $_SESSION['role'] ?? 'student';

// ---------------------------------------------------------------
// Pag-save ng Profile Settings (picture, pangalan, program, password)
// ---------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'profile') {
    $errors = [];

    $newName    = trim($_POST['full_name'] ?? '');
    $newProgram = trim($_POST['program'] ?? '');
    $current    = $_POST['current_password'] ?? '';
    $new        = $_POST['new_password'] ?? '';
    $confirm    = $_POST['confirm_password'] ?? '';

    $s = $pdo->prepare('SELECT password_hash, profile_pic FROM users WHERE id = ?');
    $s->execute([$user_id]);
    $row = $s->fetch();
    $oldPic = $row['profile_pic'] ?? null;

    // 1. Pangalan at program
    if (mb_strlen($newName) < 2 || mb_strlen($newName) > 100) {
        $errors[] = 'Name must be 2 to 100 characters.';
    }
    if (mb_strlen($newProgram) > 100) {
        $errors[] = 'Program must be 100 characters or less.';
    }

    // 2. Password (optional): babaguhin lang kung may nilagay sa "New Password"
    $changePw = ($new !== '');
    if ($changePw) {
        // password_verify: chine-check kung tama ang kasalukuyang password laban sa hash
        if (!password_verify($current, $row['password_hash'] ?? '')) {
            $errors[] = 'Current password is incorrect.';
        } elseif (strlen($new) < 6) {
            $errors[] = 'New password must be at least 6 characters.';
        } elseif ($new !== $confirm) {
            $errors[] = 'New password and confirmation do not match.';
        }
    }

    // 3. Profile picture (optional)
    $tmpFile = null; $ext = null;
    if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] !== UPLOAD_ERR_NO_FILE) {
        $f = $_FILES['profile_pic'];
        if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE) {
            $errors[] = 'Picture is too large. Maximum is 5 MB.';
        } elseif ($f['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'Picture upload failed. Please try again.';
        } elseif ($f['size'] > 5 * 1024 * 1024) {
            $errors[] = 'Picture is too large. Maximum is 5 MB.';
        } else {
            // Tinitingnan ang totoong uri ng file, hindi lang ang pangalan nito
            $finfo   = new finfo(FILEINFO_MIME_TYPE);
            $mime    = $finfo->file($f['tmp_name']);
            $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
            if (!isset($allowed[$mime]) || !@getimagesize($f['tmp_name'])) {
                $errors[] = 'Picture must be a JPG, PNG, WEBP, or GIF image.';
            } else {
                $tmpFile = $f['tmp_name'];
                $ext = $allowed[$mime];
            }
        }
    }

    if ($errors) {
        $_SESSION['flash'] = ['type' => 'err', 'msg' => implode(' ', $errors)];
    } else {
        $picPath = $oldPic;

        // Isine-save ang bagong picture sa uploads/avatars
        if ($tmpFile) {
            $dir = __DIR__ . '/uploads/avatars';
            if (!is_dir($dir)) {
                mkdir($dir, 0777, true);
            }
            // Pinipigilan ang pagtakbo ng kahit anong script sa folder na ito
            $ht = __DIR__ . '/uploads/.htaccess';
            if (!file_exists($ht)) {
                file_put_contents($ht, "<FilesMatch \"\\.(php|phtml|php3|php4|php5|phps)$\">\n    Require all denied\n</FilesMatch>\n");
            }
            // Random na pangalan ng file para hindi mahulaan
            $fileName = 'u' . $user_id . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
            if (move_uploaded_file($tmpFile, $dir . '/' . $fileName)) {
                $picPath = 'uploads/avatars/' . $fileName;
                // Binubura ang dating picture
                if ($oldPic && strpos($oldPic, 'uploads/avatars/') === 0 && is_file(__DIR__ . '/' . $oldPic)) {
                    @unlink(__DIR__ . '/' . $oldPic);
                }
            } else {
                $_SESSION['flash'] = ['type' => 'err', 'msg' => 'Could not save the picture.'];
                header('Location: dashboard.php');
                exit;
            }
        }

        // Iisang UPDATE para sa lahat ng pagbabago
        if ($changePw) {
            $upd = $pdo->prepare('UPDATE users SET full_name = ?, program = ?, profile_pic = ?, password_hash = ? WHERE id = ?');
            $upd->execute([$newName, $newProgram !== '' ? $newProgram : null, $picPath, password_hash($new, PASSWORD_DEFAULT), $user_id]);
        } else {
            $upd = $pdo->prepare('UPDATE users SET full_name = ?, program = ?, profile_pic = ? WHERE id = ?');
            $upd->execute([$newName, $newProgram !== '' ? $newProgram : null, $picPath, $user_id]);
        }
        $_SESSION['full_name'] = $newName;   // para updated agad sa header
        $_SESSION['flash'] = ['type' => 'ok', 'msg' => 'Profile updated.'];
    }

    // Post/Redirect/Get: iniiwasan nito ang paulit-ulit na pag-submit kapag nag-refresh
    header('Location: dashboard.php');
    exit;
}

// Mensahe mula sa huling pag-save (lalabas nang isang beses lang)
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

// Kinukuha ang impormasyon ng student
$u = $pdo->prepare('SELECT student_no, full_name, program, profile_pic FROM users WHERE id = ?');
$u->execute([$user_id]);
$me = $u->fetch();
$student_no = $me['student_no'] ?? '';
$full_name  = $me['full_name'] ?? ($_SESSION['full_name'] ?? 'Student');
$program    = ($me['program'] ?? '') !== '' ? $me['program'] : 'Bachelor of Science in Information Technology';
$programField = ($me['program'] ?? '') !== '' ? $me['program'] : 'BSIT';

// URL ng profile picture (kung meron at nasa folder pa)
$picUrl = null;
if (!empty($me['profile_pic']) && is_file(__DIR__ . '/' . $me['profile_pic'])) {
    $picUrl = $me['profile_pic'] . '?v=' . filemtime(__DIR__ . '/' . $me['profile_pic']);
}
$initial = strtoupper(substr($full_name, 0, 1));

// Kinukuha ang lahat ng subjects kasama ang grade ng user na naka-login
$stmt = $pdo->prepare(
    'SELECT s.code, s.title, s.units, s.prerequisite, s.year_level, s.semester,
            g.grade, g.is_ongoing, g.remark
     FROM subjects s
     LEFT JOIN grades g ON g.subject_id = s.id AND g.user_id = ?
     ORDER BY s.year_level, s.semester, s.id'
);
$stmt->execute([$user_id]);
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
        if ($r['grade'] <= 3.0) {              // 3.0 pababa = passed
            $doneUnits += $r['units'];
            $passed++;
            $passedCodes[] = $r['code'];
        }
    }
}
$totalSubjects = count($rows);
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
        $names = [
            'INC' => ['Incomplete', 'ing'],
            'AW'  => ['Authorized Withdrawal', 'no'],
            'UW'  => ['Unauthorized Withdrawal', 'bad'],
        ];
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
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Dashboard | BCC Grade Monitor</title>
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

.user-nav { display: flex; align-items: center; gap: 20px; }
.user-profile-info { display: flex; align-items: center; gap: 10px; color: #ffffff; }

.user-avatar {
    width: 38px; height: 38px;
    background: #E8D5A5; color: #4C0808;
    border-radius: 50%;
    display: flex; justify-content: center; align-items: center;
    font-weight: bold; font-size: 16px;
    overflow: hidden;
}
.user-avatar img { width: 100%; height: 100%; object-fit: cover; }

.user-details { font-size: 13px; line-height: 1.3; }
.user-name { font-weight: 600; }
.user-role-link { font-size: 11px; color: #E8D5A5; text-decoration: none; }
.user-role-link:hover { text-decoration: underline; }

.logout-btn {
    background: #ffffff; color: #4C0808;
    padding: 8px 16px; border-radius: 8px;
    text-decoration: none; font-weight: 600; font-size: 13px;
    transition: 0.2s;
}
.logout-btn:hover { background: #E8D5A5; }

.main-container { max-width: 1200px; margin: 30px auto; padding: 0 20px; }

.welcome-banner {
    background: linear-gradient(135deg, #5B0C0C 0%, #3B0505 100%);
    border: 1px solid rgba(232, 213, 165, 0.3);
    border-radius: 16px;
    padding: 30px;
    color: #ffffff;
    margin-bottom: 25px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.2);
    display: flex; justify-content: space-between; align-items: flex-start;
}
.welcome-text h1 { font-family: 'Bricolage Grotesque', sans-serif; font-size: 26px; margin-bottom: 6px; }
.welcome-text p { color: #E8D5A5; font-size: 14px; }

.print-btn {
    background: #E8D5A5; color: #4C0808;
    padding: 10px 18px; border-radius: 8px;
    text-decoration: none; font-weight: 600; font-size: 13px;
    transition: 0.2s;
    display: flex; align-items: center; gap: 6px;
}
.print-btn:hover { background: #ffffff; }

.overview-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-bottom: 30px; }

.card { background: #ffffff; padding: 24px; border-radius: 16px; box-shadow: 0 8px 25px rgba(0,0,0,0.1); }
.card-label { font-size: 12px; font-weight: 700; color: #667085; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 8px; }
.card-value { font-size: 28px; font-weight: bold; color: #4C0808; font-family: 'Bricolage Grotesque', sans-serif; }
.card-sub { font-size: 12px; color: #667085; margin-top: 6px; }

.progress { height: 8px; border-radius: 99px; background: #eee; overflow: hidden; margin-top: 10px; }
.progress i { display: block; height: 100%; background: #4C0808; }

.section-container {
    background: #ffffff; border-radius: 16px; padding: 25px;
    box-shadow: 0 8px 25px rgba(0,0,0,0.1); margin-bottom: 30px;
}
.section-title {
    font-family: 'Bricolage Grotesque', sans-serif; color: #4C0808; font-size: 18px;
    margin-bottom: 20px; padding-left: 10px; border-left: 4px solid #4C0808;
}

/* Walang scrollbar sa ilalim ng table */
.scroll { overflow-x: visible; }
table { width: 100%; border-collapse: collapse; text-align: left; }
th { background: #4C0808; color: #ffffff; padding: 12px 15px; font-size: 13px; font-weight: 600; }
th:first-child { border-top-left-radius: 8px; border-bottom-left-radius: 8px; }
th:last-child { border-top-right-radius: 8px; border-bottom-right-radius: 8px; }
td { padding: 14px 15px; font-size: 13px; border-bottom: 1px solid #f0f0f0; color: #333333; }
td { vertical-align: middle; }
td:last-child { min-width: 160px; }
tr:hover td { background: #fafafa; }

/* Ang badge ay laging nasa isang linya */
.badge { display: inline-block; white-space: nowrap; background: #f2f4f7; color: #344054; padding: 5px 10px; border-radius: 20px; font-size: 11px; font-weight: 600; }
.badge.ok  { background: #e3f3ea; color: #1f7a4d; }
.badge.bad { background: #fde8e6; color: #b42318; }
.badge.ing { background: #fdf1d6; color: #8a5a00; }
.badge.no  { background: #f2f4f7; color: #667085; }
.warn { font-size: 11px; color: #b42318; margin-top: 4px; max-width: 170px; line-height: 1.3; }

/* Pop-up: Profile Settings */
.modal {
    display: none; position: fixed; inset: 0; z-index: 50;
    background: rgba(0,0,0,0.55); padding: 20px; overflow-y: auto;
}
.modal.open { display: flex; align-items: flex-start; justify-content: center; }
.modal-box {
    background: #ffffff; border-radius: 20px; width: 100%; max-width: 540px;
    margin: 20px 0; padding: 28px; box-shadow: 0 20px 50px rgba(0,0,0,0.4);
}
.modal-box h2 { font-family: Arial, Helvetica, sans-serif; color: #4C0808; font-size: 26px; }
.modal-sub { color: #777; font-size: 14px; margin: 4px 0 14px; }

.avatar-lg {
    width: 112px; height: 112px; margin: 0 auto 18px;
    border-radius: 50%; border: 3px solid #E8D5A5; overflow: hidden;
    background: #E8D5A5; color: #4C0808;
    display: flex; align-items: center; justify-content: center;
    font-size: 44px; font-weight: bold;
}
.avatar-lg img { width: 100%; height: 100%; object-fit: cover; }

.field-label { display: block; font-size: 13px; font-weight: 700; color: #444; margin: 14px 0 6px; }
.field-input {
    display: block; width: 100%; padding: 13px 14px; font-size: 15px; font-family: inherit;
    border: 1px solid #ddd; border-radius: 10px; background: #fff; color: #222;
}
.field-input:focus { outline: 2px solid #E8D5A5; border-color: #4C0808; }
input[type=file].field-input { padding: 14px; }

.pw-title { color: #4C0808; font-weight: 700; font-size: 15px; margin-top: 22px; padding-top: 18px; border-top: 1px solid #eee; }

.msg-ok  { background: #e3f3ea; color: #1f7a4d; padding: 10px 12px; border-radius: 8px; font-size: 13px; margin-bottom: 10px; }
.msg-err { background: #fde8e6; color: #b42318; padding: 10px 12px; border-radius: 8px; font-size: 13px; margin-bottom: 10px; }

.modal-actions { display: flex; justify-content: flex-end; gap: 12px; margin-top: 24px; }
.btn-cancel, .btn-save { padding: 13px 22px; border: 0; border-radius: 10px; font-size: 15px; font-weight: 700; cursor: pointer; font-family: inherit; }
.btn-cancel { background: #eeeeee; color: #333; }
.btn-cancel:hover { background: #e0e0e0; }
.btn-save { background: #4C0808; color: #fff; }
.btn-save:hover { background: #6a0f0f; }

@media (max-width: 768px) {
    .overview-grid { grid-template-columns: 1fr; }
    .top-header { padding: 15px 20px; flex-direction: column; gap: 15px; }
    .welcome-banner { flex-direction: column; gap: 15px; }
    th, td { padding: 10px 8px; font-size: 12px; }
    td:last-child { min-width: 120px; }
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
            <div class="user-profile-info">
                <div class="user-avatar">
                    <?php if ($picUrl): ?>
                        <img src="<?= e($picUrl) ?>" alt="Profile">
                    <?php else: ?>
                        <?= e($initial) ?>
                    <?php endif; ?>
                </div>
                <div class="user-details">
                    <div class="user-name"><?= e($full_name) ?></div>
                    <!-- Bubuksan ang Profile Settings -->
                    <a href="#" class="user-role-link" onclick="openProfile(event)">
                        <?= e(strtoupper($role)) ?> • EDIT PROFILE
                    </a>
                </div>
            </div>
            <a href="logout.php" class="logout-btn">Log Out</a>
        </div>
    </header>

    <main class="main-container">

        <div class="welcome-banner">
            <div class="welcome-text">
                <h1>Welcome back, <?= e($full_name) ?>! 👋</h1>
                <p><?= e($program) ?><?= $student_no ? ' • ' . e($student_no) : '' ?> • Student Dashboard</p>
            </div>
            <!-- Dadalhin sa print.php kung saan pipili ng year at semester -->
            <a href="print.php" class="print-btn">🖨️ Print Grades</a>
        </div>

        <div class="overview-grid">
            <div class="card">
                <div class="card-label">Overall GWA</div>
                <div class="card-value"><?= e($gwa) ?></div>
                <div class="card-sub">1.0 is the highest, 3.0 is passing</div>
            </div>

            <div class="card">
                <div class="card-label">Subjects Passed</div>
                <div class="card-value"><?= $passed ?> / <?= $totalSubjects ?></div>
                <div class="card-sub"><?= $doneUnits ?> of <?= $totalUnits ?> units completed (<?= $pct ?>%)</div>
                <div class="progress"><i style="width:<?= $pct ?>%"></i></div>
            </div>

            <div class="card">
                <div class="card-label">Subjects Remaining</div>
                <div class="card-value"><?= $totalSubjects - $passed ?></div>
                <div class="card-sub">Units total: <?= $totalUnits ?> units</div>
            </div>
        </div>

        <?php foreach ($bySem as $key => $subjects):
            [$y, $s] = explode('-', $key); ?>
        <div class="section-container">
            <div class="section-title"><?= $ord[$y] ?> Year - <?= $ord[$s] ?> Semester</div>
            <div class="scroll">
            <table>
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Descriptive Title</th>
                        <th>Units</th>
                        <th>Pre-Requisite</th>
                        <th>Grade</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($subjects as $r): [$label, $cls] = status($r); ?>
                    <tr>
                        <td><strong><?= e($r['code']) ?></strong></td>
                        <td><?= e($r['title']) ?></td>
                        <td><?= e($r['units']) ?></td>
                        <td><?= e($r['prerequisite']) ?></td>
                        <td><?php
                            if (!empty($r['remark'])) echo e($r['remark']);
                            elseif ($r['grade'] !== null && !$r['is_ongoing']) echo e(number_format((float)$r['grade'], 1));
                            else echo '—';
                        ?></td>
                        <td>
                            <span class="badge <?= $cls ?>"><?= e($label) ?></span>
                            <?php if ($r['grade'] === null && !$r['is_ongoing'] && empty($r['remark'])) {
                                $miss = missingPrereqs($r, $passedCodes);
                                if ($miss): ?>
                                <div class="warn">Needs: <?= e(implode(', ', $miss)) ?></div>
                            <?php endif; } ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            </div>
        </div>
        <?php endforeach; ?>

    </main>

    <!-- Pop-up: Profile Settings -->
    <div class="modal <?= $flash ? 'open' : '' ?>" id="profileModal" onclick="if (event.target === this) closeProfile()">
        <div class="modal-box">
            <h2>Profile Settings</h2>
            <p class="modal-sub">Update your profile picture, name, or password.</p>

            <?php if ($flash): ?>
                <div class="<?= $flash['type'] === 'ok' ? 'msg-ok' : 'msg-err' ?>"><?= e($flash['msg']) ?></div>
            <?php endif; ?>

            <form method="post" enctype="multipart/form-data" autocomplete="off">
                <input type="hidden" name="action" value="profile">

                <div class="avatar-lg" id="avatarPreview">
                    <?php if ($picUrl): ?>
                        <img src="<?= e($picUrl) ?>" alt="Profile">
                    <?php else: ?>
                        <?= e($initial) ?>
                    <?php endif; ?>
                </div>

                <label class="field-label" for="profile_pic">Profile Picture (JPG, PNG, WEBP, GIF; max 5 MB)</label>
                <input class="field-input" type="file" id="profile_pic" name="profile_pic"
                       accept="image/jpeg,image/png,image/webp,image/gif">

                <label class="field-label" for="full_name">Full Name</label>
                <input class="field-input" type="text" id="full_name" name="full_name"
                       value="<?= e($full_name) ?>" required maxlength="100">

                <label class="field-label" for="program">Program</label>
                <input class="field-input" type="text" id="program" name="program"
                       value="<?= e($programField) ?>" maxlength="100">

                <div class="pw-title">Change Password (optional)</div>

                <label class="field-label" for="current_password">Current Password</label>
                <input class="field-input" type="password" id="current_password" name="current_password" autocomplete="new-password">

                <label class="field-label" for="new_password">New Password</label>
                <input class="field-input" type="password" id="new_password" name="new_password"
                       placeholder="At least 6 characters" autocomplete="new-password">

                <label class="field-label" for="confirm_password">Confirm New Password</label>
                <input class="field-input" type="password" id="confirm_password" name="confirm_password" autocomplete="new-password">

                <div class="modal-actions">
                    <button type="button" class="btn-cancel" onclick="closeProfile()">Cancel</button>
                    <button type="submit" class="btn-save">Save Changes</button>
                </div>
            </form>
        </div>
    </div>

<script>
// Pagbukas at pagsara ng pop-up
function openProfile(ev) {
    if (ev) ev.preventDefault();
    document.getElementById('profileModal').classList.add('open');
}
function closeProfile() {
    document.getElementById('profileModal').classList.remove('open');
}
document.addEventListener('keydown', function (ev) {
    if (ev.key === 'Escape') closeProfile();
});

// Preview ng napiling picture bago i-save, at 5 MB na limit
document.getElementById('profile_pic').addEventListener('change', function () {
    var file = this.files[0];
    if (!file) return;
    if (file.size > 5 * 1024 * 1024) {
        alert('Picture is too large. Maximum is 5 MB.');
        this.value = '';
        return;
    }
    var reader = new FileReader();
    reader.onload = function (e) {
        var box = document.getElementById('avatarPreview');
        box.innerHTML = '';
        var img = document.createElement('img');
        img.src = e.target.result;
        box.appendChild(img);
    };
    reader.readAsDataURL(file);
});
</script>

</body>
</html>