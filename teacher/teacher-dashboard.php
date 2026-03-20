<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/security.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'teacher') {
    header('Location: /Attendify/public/get-started.php');
    exit();
}

$user_id = (int)$_SESSION['user_id'];

// ===================== CLASS SECTION CREATION =====================
$create_class_msg   = '';
$create_class_error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_class'])) {

    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        die('Invalid CSRF token');
    }

    $subject_id    = intval($_POST['subject_id']   ?? 0);
    $section_name  = trim($_POST['section_name']   ?? '');
    $schedule      = trim($_POST['schedule']        ?? '');
    $room          = trim($_POST['room']            ?? '');
    $academic_year = trim($_POST['academic_year']   ?? '');
    $semester      = trim($_POST['semester']        ?? '1st Semester');
    $is_active     = isset($_POST['is_active']) ? 1 : 0;

    $valid_semesters = ['1st Semester', '2nd Semester', 'Summer'];

    if (!$subject_id || $section_name === '' || $academic_year === '') {
        $create_class_error = 'Subject, section name, and academic year are required.';
    } elseif (!in_array($semester, $valid_semesters)) {
        $create_class_error = 'Invalid semester.';
    }

    // Duplicate check
    if ($create_class_error === '') {
        $check = $conn->prepare('SELECT id FROM class_sections WHERE subject_id=? AND section_name=? AND semester=? AND academic_year=? AND teacher_id=?');
        $check->bind_param('isssi', $subject_id, $section_name, $semester, $academic_year, $user_id);
        $check->execute();
        $check->store_result();
        if ($check->num_rows > 0) {
            $create_class_error = 'You already created this class section.';
        }
        $check->close();
    }

    // Schedule conflict check
    if ($create_class_error === '' && $schedule !== '') {
        $conflict = $conn->prepare('SELECT id FROM class_sections WHERE teacher_id=? AND schedule=? AND is_active=1');
        $conflict->bind_param('is', $user_id, $schedule);
        $conflict->execute();
        $conflict->store_result();
        if ($conflict->num_rows > 0) {
            $create_class_error = 'Schedule conflict! You already have a class at this time.';
        }
        $conflict->close();
    }

    // Insert — supports both schemas (with or without `day` column)
    if ($create_class_error === '') {
        // Check if `day` column exists in the table
        $col_check = $conn->query("SHOW COLUMNS FROM class_sections LIKE 'day'");
        $has_day_col = ($col_check && $col_check->num_rows > 0);

        if ($has_day_col) {
            $day  = ''; // no longer set from form; leave blank
            $stmt = $conn->prepare('INSERT INTO class_sections (subject_id, teacher_id, academic_year, semester, section_name, schedule, room, day, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->bind_param('iissssssi', $subject_id, $user_id, $academic_year, $semester, $section_name, $schedule, $room, $day, $is_active);
        } else {
            $stmt = $conn->prepare('INSERT INTO class_sections (subject_id, teacher_id, academic_year, semester, section_name, schedule, room, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->bind_param('iisssssi', $subject_id, $user_id, $academic_year, $semester, $section_name, $schedule, $room, $is_active);
        }

        if ($stmt->execute()) {
            $create_class_msg = 'Class section created successfully.';
        } else {
            $create_class_error = 'Database error: ' . htmlspecialchars($conn->error);
        }
        $stmt->close();
    }

    header('Location: ' . $_SERVER['PHP_SELF'] . '?section=classes&msg=' . urlencode($create_class_msg) . '&err=' . urlencode($create_class_error));
    exit();
}

if (empty($create_class_msg)   && !empty($_GET['msg'])) $create_class_msg   = $_GET['msg'];
if (empty($create_class_error) && !empty($_GET['err'])) $create_class_error = $_GET['err'];

// ===================== PASSWORD CHANGE =====================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $profile_msg = $profile_err = '';
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $profile_err = 'Security check failed.';
    } else {
        $current = $_POST['current_password'] ?? '';
        $new_pw  = $_POST['new_password']      ?? '';
        $confirm = $_POST['confirm_password']  ?? '';
        $stmt = $conn->prepare('SELECT password_hash FROM users WHERE id=?');
        $stmt->bind_param('i', $user_id); $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc(); $stmt->close();
        if (!password_verify($current, $row['password_hash'])) {
            $profile_err = 'Current password is incorrect.';
        } elseif (strlen($new_pw) < 6) {
            $profile_err = 'New password must be at least 6 characters.';
        } elseif ($new_pw !== $confirm) {
            $profile_err = 'New passwords do not match.';
        } else {
            $hash = password_hash($new_pw, PASSWORD_BCRYPT, ['cost' => 12]);
            $upd  = $conn->prepare('UPDATE users SET password_hash=? WHERE id=?');
            $upd->bind_param('si', $hash, $user_id); $upd->execute(); $upd->close();
            $profile_msg = 'Password changed successfully.';
        }
    }
    header('Location: ' . $_SERVER['PHP_SELF'] . '?section=profile&pmsg=' . urlencode($profile_msg) . '&perr=' . urlencode($profile_err));
    exit();
}
$profile_msg = htmlspecialchars($_GET['pmsg'] ?? '');
$profile_err = htmlspecialchars($_GET['perr'] ?? '');

// ===================== APPEAL REVIEW =====================
$review_msg   = '';
$review_error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['review_appeal'])) {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $review_error = 'Security check failed.';
    } else {
        $appeal_id     = (int)($_POST['appeal_id']     ?? 0);
        $decision      = $_POST['decision']              ?? '';
        $reviewer_note = trim($_POST['reviewer_note']   ?? '');
        if (!in_array($decision, ['approved', 'rejected'])) {
            $review_error = 'Invalid decision.';
        } else {
            $chk = $conn->prepare('SELECT aa.id FROM attendance_appeals aa JOIN class_sections cs ON aa.class_section_id=cs.id WHERE aa.id=? AND cs.teacher_id=? AND aa.status="pending"');
            $chk->bind_param('ii', $appeal_id, $user_id); $chk->execute(); $chk->store_result();
            if ($chk->num_rows === 0) {
                $review_error = 'Appeal not found or already reviewed.';
            } else {
                $upd = $conn->prepare('UPDATE attendance_appeals SET status=?, reviewed_by=?, reviewer_note=?, reviewed_at=NOW() WHERE id=?');
                $upd->bind_param('sisi', $decision, $user_id, $reviewer_note, $appeal_id);
                $upd->execute();
                if ($decision === 'approved') {
                    $remark  = "Appeal #$appeal_id approved";
                    $present = 'present';
                    $att_upd = $conn->prepare('UPDATE attendance_records ar JOIN attendance_appeals aa ON ar.student_id=aa.student_id AND ar.class_section_id=aa.class_section_id AND ar.attendance_date=aa.attendance_date SET ar.status=?, ar.remarks=? WHERE aa.id=?');
                    $att_upd->bind_param('ssi', $present, $remark, $appeal_id);
                    $att_upd->execute(); $att_upd->close();
                }
                $review_msg = 'Appeal ' . $decision . ' successfully!' . ($decision === 'approved' ? ' Attendance updated to Present.' : '');
            }
            $chk->close();
        }
    }
    header('Location: ' . $_SERVER['PHP_SELF'] . '?section=appeals&msg=' . urlencode($review_msg) . '&err=' . urlencode($review_error));
    exit();
}
if (empty($review_msg)   && !empty($_GET['msg'])) $review_msg   = htmlspecialchars($_GET['msg']);
if (empty($review_error) && !empty($_GET['err'])) $review_error = htmlspecialchars($_GET['err']);

// ===================== ENROLL STUDENT =====================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['enroll_student'])) {
    $student_id       = (int)($_POST['student_id']       ?? 0);
    $class_section_id = (int)($_POST['class_section_id'] ?? 0);
    if ($student_id && $class_section_id) {
        $stmt = $conn->prepare("INSERT IGNORE INTO class_enrollments (student_id, class_section_id, status) VALUES (?, ?, 'active')");
        $stmt->bind_param('ii', $student_id, $class_section_id);
        $stmt->execute();
        $stmt->close();
    }
    header('Location: ' . $_SERVER['PHP_SELF'] . '?section=students');
    exit();
}

// ===================== DATA QUERIES =====================

// User profile
$stmt = $conn->prepare('SELECT id, first_name, last_name, id_number, email, department, year_level, section, role FROM users WHERE id=?');
$stmt->bind_param('i', $user_id); $stmt->execute();
$user      = $stmt->get_result()->fetch_assoc(); $stmt->close();
$full_name = $user['first_name'] . ' ' . $user['last_name'];

// Subjects (for class creation form)
$subjects = $conn->query('SELECT id, subject_name, subject_code FROM subjects ORDER BY subject_name');

// Teacher's own classes (for table display — result set, rewound per use)
$stmt = $conn->prepare('SELECT cs.id, s.subject_name, s.subject_code, cs.section_name, cs.schedule, cs.room, cs.academic_year, cs.semester, cs.is_active, (SELECT COUNT(*) FROM class_enrollments ce WHERE ce.class_section_id=cs.id AND ce.status="active") AS enrolled FROM class_sections cs JOIN subjects s ON cs.subject_id=s.id WHERE cs.teacher_id=? ORDER BY s.subject_name, cs.section_name');
$stmt->bind_param('i', $user_id); $stmt->execute();
$teacher_classes = $stmt->get_result(); $stmt->close();

// All classes as array (for dropdowns — safe to reuse)
$stmt = $conn->prepare('SELECT cs.id, s.subject_name, cs.section_name FROM class_sections cs JOIN subjects s ON cs.subject_id=s.id WHERE cs.teacher_id=? ORDER BY s.subject_name, cs.section_name');
$stmt->bind_param('i', $user_id); $stmt->execute();
$all_classes_res = $stmt->get_result();
$all_classes = [];
while ($row = $all_classes_res->fetch_assoc()) $all_classes[] = $row;
$stmt->close();

// $classes alias for students section enroll dropdown (same data)
$classes_for_enroll = $all_classes;

// Stats
$stmt = $conn->prepare('SELECT COUNT(*) AS c FROM users WHERE role="student" AND is_active=1');
$stmt->execute();
$total_students = (int)$stmt->get_result()->fetch_assoc()['c']; $stmt->close();

$stmt = $conn->prepare('SELECT COUNT(*) AS c FROM class_sections WHERE teacher_id=? AND is_active=1');
$stmt->bind_param('i', $user_id); $stmt->execute();
$classes_today = (int)$stmt->get_result()->fetch_assoc()['c']; $stmt->close();

$stmt = $conn->prepare('SELECT COUNT(*) AS c FROM attendance_records ar JOIN class_sections cs ON ar.class_section_id=cs.id WHERE cs.teacher_id=? AND ar.attendance_date=CURDATE() AND ar.status="present"');
$stmt->bind_param('i', $user_id); $stmt->execute();
$present_today = (int)$stmt->get_result()->fetch_assoc()['c']; $stmt->close();

$stmt = $conn->prepare('SELECT COUNT(*) AS c FROM attendance_records ar JOIN class_sections cs ON ar.class_section_id=cs.id WHERE cs.teacher_id=? AND ar.attendance_date=CURDATE() AND ar.status="absent"');
$stmt->bind_param('i', $user_id); $stmt->execute();
$absent_today = (int)$stmt->get_result()->fetch_assoc()['c']; $stmt->close();

$stmt = $conn->prepare('SELECT COUNT(*) AS c FROM attendance_appeals aa JOIN class_sections cs ON aa.class_section_id=cs.id WHERE cs.teacher_id=? AND aa.status="pending"');
$stmt->bind_param('i', $user_id); $stmt->execute();
$pending_appeals = (int)$stmt->get_result()->fetch_assoc()['c']; $stmt->close();

// Today's classes (dashboard widget)
$stmt = $conn->prepare('SELECT cs.id, s.subject_name, cs.section_name, cs.schedule, cs.room FROM class_sections cs JOIN subjects s ON cs.subject_id=s.id WHERE cs.teacher_id=? AND cs.is_active=1');
$stmt->bind_param('i', $user_id); $stmt->execute();
$today_classes = $stmt->get_result(); $stmt->close();

// Recent attendance activity
$stmt = $conn->prepare('SELECT u.first_name, u.last_name, s.subject_name, ar.attendance_date, ar.status FROM attendance_records ar JOIN users u ON ar.student_id=u.id JOIN class_sections cs ON ar.class_section_id=cs.id JOIN subjects s ON cs.subject_id=s.id WHERE cs.teacher_id=? ORDER BY ar.attendance_date DESC, ar.marked_at DESC LIMIT 10');
$stmt->bind_param('i', $user_id); $stmt->execute();
$recent_attendance = $stmt->get_result(); $stmt->close();

// Class attendance stats
$stmt = $conn->prepare('SELECT cs.id, s.subject_name, cs.section_name, COUNT(DISTINCT ce.student_id) AS total_students, SUM(ar.status="present") AS present, SUM(ar.status="absent") AS absent, SUM(ar.status="late") AS late FROM class_sections cs JOIN subjects s ON cs.subject_id=s.id JOIN class_enrollments ce ON cs.id=ce.class_section_id LEFT JOIN attendance_records ar ON ce.student_id=ar.student_id AND ar.class_section_id=cs.id WHERE cs.teacher_id=? GROUP BY cs.id, s.subject_name, cs.section_name');
$stmt->bind_param('i', $user_id); $stmt->execute();
$class_attendance = $stmt->get_result(); $stmt->close();

// Pending appeals (detail cards)
$stmt = $conn->prepare('SELECT aa.id, aa.attendance_date, aa.reason, aa.proof_note, aa.status, aa.created_at, u.first_name, u.last_name, u.id_number, s.subject_name, cs.section_name FROM attendance_appeals aa JOIN users u ON aa.student_id=u.id JOIN class_sections cs ON aa.class_section_id=cs.id JOIN subjects s ON cs.subject_id=s.id WHERE cs.teacher_id=? AND aa.status="pending" ORDER BY aa.created_at ASC');
$stmt->bind_param('i', $user_id); $stmt->execute();
$appeals_result = $stmt->get_result();
$appeals_rows   = [];
while ($r = $appeals_result->fetch_assoc()) $appeals_rows[] = $r;
$stmt->close();

// All appeals (history table)
$stmt = $conn->prepare('SELECT aa.id, aa.attendance_date, aa.reason, aa.proof_note, aa.status, aa.reviewer_note, aa.reviewed_at, aa.created_at, u.first_name, u.last_name, u.id_number, s.subject_name, cs.section_name, CONCAT(rv.first_name," ",rv.last_name) AS reviewer_name FROM attendance_appeals aa JOIN users u ON aa.student_id=u.id JOIN class_sections cs ON aa.class_section_id=cs.id JOIN subjects s ON cs.subject_id=s.id LEFT JOIN users rv ON rv.id=aa.reviewed_by WHERE cs.teacher_id=? ORDER BY aa.created_at DESC');
$stmt->bind_param('i', $user_id); $stmt->execute();
$all_appeals_res  = $stmt->get_result();
$all_appeals_rows = [];
while ($r = $all_appeals_res->fetch_assoc()) $all_appeals_rows[] = $r;
$stmt->close();

// All students for enrollment
$stmt = $conn->prepare("SELECT id, first_name, last_name, id_number, email, is_active FROM users WHERE role='student' ORDER BY first_name, last_name");
$stmt->execute();
$students = $stmt->get_result(); $stmt->close();

// Teacher's announcements (stored as array so it can be used in two sections)
$stmt = $conn->prepare('SELECT id, title, content, created_at FROM announcements WHERE author_id=? ORDER BY created_at DESC LIMIT 20');
$stmt->bind_param('i', $user_id); $stmt->execute();
$ann_res       = $stmt->get_result();
$announcements_arr = [];
while ($a = $ann_res->fetch_assoc()) $announcements_arr[] = $a;
$stmt->close();

// Bell announcements (latest 10 school-wide)
$bell_announcements = [];
$bell_result = $conn->query(
    "SELECT a.id, a.title, a.content, a.priority, a.created_at,
            CONCAT(u.first_name,' ',u.last_name) AS author,
            COALESCE(sub.subject_name,'') AS subject_name,
            COALESCE(cs.section_name,'')  AS section_name
     FROM   announcements a
     JOIN   users u              ON a.author_id        = u.id
     LEFT JOIN class_sections cs  ON a.class_section_id = cs.id
     LEFT JOIN subjects sub        ON cs.subject_id      = sub.id
     ORDER  BY a.created_at DESC
     LIMIT  10"
);
while ($row = $bell_result?->fetch_assoc()) $bell_announcements[] = $row;
$bell_count = count($bell_announcements);

// Reports filter params (needed before sections/reports.php is included)
$rpt_class = isset($_GET['rpt_class']) ? (int)$_GET['rpt_class'] : 0;
$rpt_from  = $_GET['rpt_from'] ?? '';
$rpt_to    = $_GET['rpt_to']   ?? '';

$rpt_where  = ['cs.teacher_id = ?'];
$rpt_params = [$user_id];
$rpt_types  = 'i';
if ($rpt_class) { $rpt_where[] = 'cs.id = ?';               $rpt_params[] = $rpt_class; $rpt_types .= 'i'; }
if ($rpt_from)  { $rpt_where[] = 'ar.attendance_date >= ?'; $rpt_params[] = $rpt_from;  $rpt_types .= 's'; }
if ($rpt_to)    { $rpt_where[] = 'ar.attendance_date <= ?'; $rpt_params[] = $rpt_to;    $rpt_types .= 's'; }
$where_sql = implode(' AND ', $rpt_where);

$rpt_stmt = $conn->prepare(
    "SELECT s.subject_name, cs.section_name,
            COUNT(DISTINCT ce.student_id)                AS total,
            COALESCE(SUM(ar.status='present'),0)         AS present,
            COALESCE(SUM(ar.status='absent'),0)          AS absent,
            COALESCE(SUM(ar.status='late'),0)            AS late
     FROM class_sections cs
     JOIN subjects s              ON cs.subject_id       = s.id
     JOIN class_enrollments ce    ON cs.id               = ce.class_section_id
     LEFT JOIN attendance_records ar
               ON  ce.student_id       = ar.student_id
               AND ar.class_section_id = cs.id
     WHERE $where_sql
     GROUP BY cs.id, s.subject_name, cs.section_name"
);
$rpt_stmt->bind_param($rpt_types, ...$rpt_params);
$rpt_stmt->execute();
$rpt_result = $rpt_stmt->get_result();
$rpt_rows   = [];
while ($r = $rpt_result->fetch_assoc()) {
    $tot      = (int)$r['total'];
    $prs      = (int)($r['present'] ?? 0);
    $r['pct'] = $tot > 0 ? round($prs / $tot * 100) : 0;
    $rpt_rows[] = $r;
}
$rpt_stmt->close();

// 7-day trend
$trend_where  = 'cs.teacher_id = ?';
$trend_params = [$user_id];
$trend_types  = 'i';
if ($rpt_class) { $trend_where .= ' AND cs.id = ?'; $trend_params[] = $rpt_class; $trend_types .= 'i'; }

$trend_stmt = $conn->prepare(
    "SELECT ar.attendance_date,
            COALESCE(SUM(ar.status='present'),0) AS present,
            COALESCE(SUM(ar.status='absent'),0)  AS absent,
            COALESCE(SUM(ar.status='late'),0)    AS late
     FROM attendance_records ar
     JOIN class_sections cs ON ar.class_section_id = cs.id
     WHERE $trend_where
       AND ar.attendance_date >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
     GROUP BY ar.attendance_date
     ORDER BY ar.attendance_date ASC"
);
$trend_stmt->bind_param($trend_types, ...$trend_params);
$trend_stmt->execute();
$trend_res = $trend_stmt->get_result();
$t_labels  = []; $t_present = []; $t_absent = []; $t_late = [];
while ($t = $trend_res->fetch_assoc()) {
    $t_labels[]  = date('M d', strtotime($t['attendance_date']));
    $t_present[] = (int)$t['present'];
    $t_absent[]  = (int)$t['absent'];
    $t_late[]    = (int)$t['late'];
}
$trend_stmt->close();

$totPresent = array_sum(array_column($rpt_rows, 'present'));
$totAbsent  = array_sum(array_column($rpt_rows, 'absent'));
$totLate    = array_sum(array_column($rpt_rows, 'late'));
$totAll     = $totPresent + $totAbsent + $totLate;
$overallPct = $totAll > 0 ? round($totPresent / $totAll * 100, 1) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Teacher Dashboard - Attendify</title>
<link rel="shortcut icon" href="/Attendify/assets/img/logo.jpg" type="image/x-icon">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" href="/Attendify/public/assets/css/teacher-dashboard.css">
</head>
<body>
<div class="dashboard-container">
    <aside class="sidebar">
        <div class="sidebar-header">
            <a href="#" class="logo"><i class="fas fa-chalkboard-user"></i><span>Attendify.</span></a>
        </div>
        <nav class="sidebar-nav">
            <li class="nav-item"><button class="nav-link active" onclick="switchSection('dashboard',event)"><i class="fas fa-home"></i><span>Dashboard</span></button></li>
            <li class="nav-item"><button class="nav-link" onclick="switchSection('take-attendance',event)"><i class="fas fa-clipboard-check"></i><span>Take Attendance</span></button></li>
            <li class="nav-item"><button class="nav-link" onclick="switchSection('class-attendance',event)"><i class="fas fa-chart-bar"></i><span>Class Attendance</span></button></li>
            <li class="nav-item"><button class="nav-link" onclick="switchSection('classes',event)"><i class="fas fa-book"></i><span>My Classes</span></button></li>
            <li class="nav-item"><button class="nav-link" onclick="switchSection('students',event)"><i class="fas fa-users"></i><span>Students</span></button></li>
            <li class="nav-item">
                <button class="nav-link" onclick="switchSection('appeals',event)">
                    <i class="fas fa-flag"></i><span>Attendance Appeals</span>
                    <?php if ($pending_appeals > 0): ?><span class="notification-badge" style="margin-left:auto;"><?= $pending_appeals ?></span><?php endif; ?>
                </button>
            </li>
            <li class="nav-item"><button class="nav-link" onclick="switchSection('announcements',event)"><i class="fas fa-bell"></i><span>Announcements</span></button></li>
            <li class="nav-item"><button class="nav-link" onclick="switchSection('reports',event)"><i class="fas fa-chart-line"></i><span>Reports</span></button></li>
            <li class="nav-item"><button class="nav-link" onclick="switchSection('profile',event)"><i class="fas fa-user-circle"></i><span>Profile</span></button></li>
        </nav>
        <div class="logout-section">
            <form action="logout.php" method="POST">
                <button class="nav-link" type="submit"><i class="fas fa-sign-out-alt"></i><span>Logout</span></button>
            </form>
        </div>
    </aside>

    <div class="main-content">
        <nav class="top-nav">
            <div class="top-nav-left">
                <button class="sidebar-toggle" onclick="toggleSidebar()"><i class="fas fa-bars"></i></button>
                <h1 class="page-title" id="page-title">Dashboard</h1>
            </div>
            <div class="top-nav-right">
                <button class="theme-toggle" onclick="toggleTheme()"><i class="fas fa-moon" id="theme-icon"></i></button>

                <!-- Bell modal -->
                <div id="announcement-bell-wrap" style="position:relative;">
                    <button class="notification-bell" id="announcement-bell-btn" onclick="toggleAnnouncementModal(event)" title="Announcements">
                        <i class="fas fa-bell"></i>
                        <?php if ($bell_count > 0): ?>
                        <span class="notification-badge" id="announcement-badge"><?= $bell_count ?></span>
                        <?php endif; ?>
                    </button>

                    <div id="announcement-modal" style="display:none;position:absolute;top:calc(100% + 10px);right:0;width:360px;background:var(--bg-primary,#fff);border-radius:16px;box-shadow:0 20px 60px rgba(0,0,0,0.18);border:1px solid var(--border-color,#e2e8f0);z-index:9998;overflow:hidden;">
                        <div style="padding:16px 18px 14px;border-bottom:1px solid var(--border-color,#e2e8f0);display:flex;align-items:center;justify-content:space-between;background:linear-gradient(135deg,#6366f1,#8b5cf6);">
                            <div style="display:flex;align-items:center;gap:9px;">
                                <div style="width:32px;height:32px;background:rgba(255,255,255,.2);border-radius:9px;display:flex;align-items:center;justify-content:center;"><i class="fas fa-bullhorn" style="color:#fff;font-size:14px;"></i></div>
                                <div>
                                    <div style="font-size:14px;font-weight:700;color:#fff;">Announcements</div>
                                    <div style="font-size:11px;color:rgba(255,255,255,.75);"><?= $bell_count ?> recent post<?= $bell_count !== 1 ? 's' : '' ?></div>
                                </div>
                            </div>
                            <button onclick="closeAnnouncementModal()" style="background:rgba(255,255,255,.2);border:none;color:#fff;width:28px;height:28px;border-radius:7px;cursor:pointer;font-size:14px;display:flex;align-items:center;justify-content:center;transition:background .15s;" onmouseenter="this.style.background='rgba(255,255,255,.35)'" onmouseleave="this.style.background='rgba(255,255,255,.2)'"><i class="fas fa-times"></i></button>
                        </div>
                        <div style="max-height:380px;overflow-y:auto;">
                            <?php if (empty($bell_announcements)): ?>
                            <div style="padding:36px 20px;text-align:center;color:var(--text-secondary,#64748b);"><i class="fas fa-bell-slash" style="font-size:32px;opacity:.25;display:block;margin-bottom:12px;"></i>No announcements yet.</div>
                            <?php else: ?>
                            <?php foreach ($bell_announcements as $ann):
                                $pColor = $ann['priority']==='urgent' ? '#ef4444' : ($ann['priority']==='important' ? '#f59e0b' : '#6366f1');
                                $pIcon  = $ann['priority']==='urgent' ? 'fa-circle-exclamation' : ($ann['priority']==='important' ? 'fa-triangle-exclamation' : 'fa-circle-info');
                                $audience = $ann['subject_name'] !== '' ? htmlspecialchars($ann['subject_name'].' — '.$ann['section_name']) : 'School-wide';
                                $diff = time()-strtotime($ann['created_at']);
                                $timeAgo = $diff<60 ? 'Just now' : ($diff<3600 ? floor($diff/60).'m ago' : ($diff<86400 ? floor($diff/3600).'h ago' : ($diff<604800 ? floor($diff/86400).'d ago' : date('M d',strtotime($ann['created_at'])))));
                            ?>
                            <div style="padding:13px 18px;border-bottom:1px solid var(--border-color,#f1f5f9);cursor:pointer;transition:background .15s;" onmouseenter="this.style.background='var(--bg-tertiary,#f8fafc)'" onmouseleave="this.style.background=''" onclick="openFullAnnouncements()">
                                <div style="display:flex;align-items:flex-start;gap:11px;">
                                    <div style="width:34px;height:34px;border-radius:9px;flex-shrink:0;background:<?= $pColor ?>18;display:flex;align-items:center;justify-content:center;margin-top:2px;"><i class="fas <?= $pIcon ?>" style="color:<?= $pColor ?>;font-size:13px;"></i></div>
                                    <div style="flex:1;min-width:0;">
                                        <div style="font-size:13px;font-weight:600;color:var(--text-primary,#1e293b);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= htmlspecialchars($ann['title']) ?></div>
                                        <div style="font-size:11.5px;color:var(--text-secondary,#64748b);margin-top:3px;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;line-height:1.45;"><?= htmlspecialchars($ann['content']) ?></div>
                                        <div style="display:flex;align-items:center;gap:8px;margin-top:6px;flex-wrap:wrap;">
                                            <span style="font-size:10.5px;color:<?= $pColor ?>;font-weight:600;background:<?= $pColor ?>15;padding:2px 7px;border-radius:20px;"><?= ucfirst($ann['priority']) ?></span>
                                            <span style="font-size:10.5px;color:var(--text-tertiary,#94a3b8);"><i class="fas fa-user" style="margin-right:3px;"></i><?= htmlspecialchars($ann['author']) ?></span>
                                            <span style="font-size:10.5px;color:var(--text-tertiary,#94a3b8);"><i class="fas fa-users" style="margin-right:3px;"></i><?= $audience ?></span>
                                            <span style="font-size:10.5px;color:var(--text-tertiary,#94a3b8);margin-left:auto;"><?= $timeAgo ?></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                        <div style="padding:11px 18px;border-top:1px solid var(--border-color,#e2e8f0);text-align:center;">
                            <button onclick="openFullAnnouncements()" style="width:100%;padding:9px;border-radius:9px;border:none;background:linear-gradient(135deg,#6366f1,#8b5cf6);color:#fff;font-size:13px;font-weight:600;cursor:pointer;transition:opacity .15s;display:flex;align-items:center;justify-content:center;gap:7px;" onmouseenter="this.style.opacity='.85'" onmouseleave="this.style.opacity='1'"><i class="fas fa-arrow-right"></i> View All Announcements</button>
                        </div>
                    </div>
                </div>

                <div class="teacher-profile">
                    <div class="teacher-avatar"><?= strtoupper(substr($user['first_name'],0,1).substr($user['last_name'],0,1)) ?></div>
                    <div class="teacher-info">
                        <span class="teacher-name"><?= htmlspecialchars($full_name) ?></span>
                        <span class="teacher-role">Teacher</span>
                    </div>
                </div>
            </div>
        </nav>

        <div class="content">
            <?php include __DIR__ . '/sections/dashboard.php'; ?>
            <?php include __DIR__ . '/sections/take_attendance.php'; ?>
            <?php include __DIR__ . '/sections/class_attendance.php'; ?>
            <?php include __DIR__ . '/sections/classes.php'; ?>
            <?php include __DIR__ . '/sections/students.php'; ?>
            <?php include __DIR__ . '/sections/appeals.php'; ?>
            <?php include __DIR__ . '/sections/announcements.php'; ?>
            <?php include __DIR__ . '/sections/reports.php'; ?>
            <?php include __DIR__ . '/sections/profile.php'; ?>
        </div>
    </div>
</div>

<script src="/Attendify/public/assets/js/dashboard.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    initializeTheme();
    initializeSidebar();
    updateDate();

    const params  = new URLSearchParams(window.location.search);
    const section = params.get('section');
    if (section) {
        const btn = document.querySelector(`[onclick*="'${section}'"]`);
        if (btn) btn.click();
    }

    // Wire bell button
    document.getElementById('announcement-bell-btn')
        ?.addEventListener('click', toggleAnnouncementModal);
});

// ── Announcement modal ────────────────────────────────────────────────────────
function toggleAnnouncementModal(event) {
    if (event) { event.stopPropagation(); event.preventDefault(); }
    const modal = document.getElementById('announcement-modal');
    if (!modal) return;
    if (modal.style.display === 'block') {
        closeAnnouncementModal();
    } else {
        modal.style.display   = 'block';
        modal.style.opacity   = '0';
        modal.style.transform = 'translateY(-10px)';
        modal.style.transition = 'opacity .18s ease, transform .18s ease';
        requestAnimationFrame(() => requestAnimationFrame(() => {
            modal.style.opacity   = '1';
            modal.style.transform = 'translateY(0)';
        }));
        const badge    = document.getElementById('announcement-badge');
        const latestTs = <?= !empty($bell_announcements) ? '"'.addslashes($bell_announcements[0]['created_at']).'"' : 'null' ?>;
        if (badge)    badge.style.display = 'none';
        if (latestTs) localStorage.setItem('attendify_ann_seen', latestTs);
    }
}

function closeAnnouncementModal() {
    const modal = document.getElementById('announcement-modal');
    if (!modal) return;
    modal.style.opacity   = '0';
    modal.style.transform = 'translateY(-10px)';
    setTimeout(() => { modal.style.display = 'none'; }, 180);
}

function openFullAnnouncements() {
    closeAnnouncementModal();
    document.querySelector('[onclick*="\'announcements\'"]')?.click();
}

document.addEventListener('click', function (e) {
    const wrap  = document.getElementById('announcement-bell-wrap');
    const modal = document.getElementById('announcement-modal');
    if (modal && modal.style.display === 'block' && wrap && !wrap.contains(e.target)) {
        closeAnnouncementModal();
    }
});

// ── Take Attendance JS ────────────────────────────────────────────────────────
let currentClassId = null;

async function loadClassStudents(classId, btn) {
    currentClassId = classId;
    const date = document.getElementById('attendance-date').value;

    // Highlight selected button
    document.querySelectorAll('[id^="class-btn-"]').forEach(b => b.classList.remove('btn-primary'));
    document.querySelectorAll('[id^="class-btn-"]').forEach(b => b.classList.add('btn-secondary'));
    btn.classList.remove('btn-secondary');
    btn.classList.add('btn-primary');

    const tbody = document.getElementById('attendance-tbody');
    tbody.innerHTML = '<tr><td colspan="4" style="text-align:center;"><i class="fas fa-spinner fa-spin"></i> Loading...</td></tr>';
    document.getElementById('attendance-table-wrap').style.display  = '';
    document.getElementById('attendance-class-label').style.display = '';
    document.getElementById('attendance-actions').style.display     = 'flex';
    document.getElementById('attendance-class-name').textContent    = btn.textContent.trim();

    try {
        const res  = await fetch('/Attendify/public/teacher/handlers/load_class_students.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ class_id: classId, attendance_date: date }),
        });
        const data = await res.json();

        if (!data.success) {
            tbody.innerHTML = `<tr><td colspan="4" style="text-align:center;color:#ef4444;">${data.message}</td></tr>`;
            return;
        }
        if (!data.students.length) {
            tbody.innerHTML = '<tr><td colspan="4" style="text-align:center;">No enrolled students found for this class.</td></tr>';
            return;
        }

        tbody.innerHTML = data.students.map(s => {
            const status = s.existing_status || 'present';
            return `
            <tr id="row-${s.id}">
                <td>${escHtml(s.first_name + ' ' + s.last_name)}</td>
                <td>${escHtml(s.id_number)}</td>
                <td>
                    <div style="display:flex;gap:8px;flex-wrap:wrap;">
                        ${['present','late','absent','excused'].map(st => `
                        <label style="display:flex;align-items:center;gap:4px;cursor:pointer;font-size:13px;">
                            <input type="radio" name="status_${s.id}" value="${st}" ${status===st?'checked':''} onchange="updateBadge(${s.id}, '${st}')">
                            ${st.charAt(0).toUpperCase()+st.slice(1)}
                        </label>`).join('')}
                    </div>
                </td>
                <td id="badge-${s.id}">${statusBadge(status)}</td>
            </tr>`;
        }).join('');
    } catch (err) {
        tbody.innerHTML = `<tr><td colspan="4" style="text-align:center;color:#ef4444;">Error loading students: ${err.message}</td></tr>`;
    }
}

function markAll(status) {
    document.querySelectorAll(`input[type="radio"][value="${status}"]`).forEach(r => {
        r.checked = true;
        const sid = r.name.replace('status_','');
        updateBadge(parseInt(sid), status);
    });
}

function updateBadge(studentId, status) {
    const cell = document.getElementById(`badge-${studentId}`);
    if (cell) cell.innerHTML = statusBadge(status);
}

function statusBadge(status) {
    const map = {
        present  : '<span class="badge badge-success"><i class="fas fa-check"></i> Present</span>',
        late     : '<span class="badge badge-warning"><i class="fas fa-clock"></i> Late</span>',
        absent   : '<span class="badge badge-danger"><i class="fas fa-times"></i> Absent</span>',
        excused  : '<span class="badge badge-secondary">Excused</span>',
    };
    return map[status] || '';
}

async function submitAttendance() {
    if (!currentClassId) { alert('Please select a class first.'); return; }
    const date = document.getElementById('attendance-date').value;
    const records = [];
    document.querySelectorAll('#attendance-tbody tr').forEach(row => {
        const checked = row.querySelector('input[type="radio"]:checked');
        if (!checked) return;
        const sid = parseInt(checked.name.replace('status_', ''));
        records.push({ student_id: sid, status: checked.value });
    });
    if (!records.length) { alert('No students to submit.'); return; }

    const btn  = document.querySelector('[onclick="submitAttendance()"]');
    const orig = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';

    try {
        const res  = await fetch('/Attendify/public/teacher/handlers/submit_attendance.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ class_id: currentClassId, attendance_date: date, records }),
        });
        const data = await res.json();
        if (data.success) {
            showToast('✅ ' + data.message, 'success');
            setTimeout(() => location.reload(), 1800);
        } else {
            showToast('❌ ' + data.message, 'error');
            btn.disabled = false; btn.innerHTML = orig;
        }
    } catch (err) {
        showToast('❌ Network error: ' + err.message, 'error');
        btn.disabled = false; btn.innerHTML = orig;
    }
}

function resetAttendanceForm() {
    currentClassId = null;
    document.getElementById('attendance-table-wrap').style.display  = 'none';
    document.getElementById('attendance-class-label').style.display = 'none';
    document.getElementById('attendance-actions').style.display     = 'none';
    document.getElementById('attendance-tbody').innerHTML = '<tr><td colspan="4" style="text-align:center;">Select a class to view students</td></tr>';
    document.querySelectorAll('[id^="class-btn-"]').forEach(b => { b.classList.remove('btn-primary'); b.classList.add('btn-secondary'); });
}

// ── Announcements JS ──────────────────────────────────────────────────────────
async function postAnnouncement(event) {
    event.preventDefault();
    const title    = document.getElementById('announcement-title').value.trim();
    const content  = document.getElementById('announcement-content').value.trim();
    const classId  = document.getElementById('announcement-class').value;
    const priority = document.getElementById('announcement-priority').value;

    if (!title || !content) { showToast('Title and content are required.', 'error'); return; }

    const btn  = event.submitter || document.querySelector('#announcement-form button[type="submit"]');
    const orig = btn.innerHTML;
    btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Posting...';

    try {
        const res  = await fetch('/Attendify/public/teacher/handlers/post_announcement.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ title, content, class_section_id: classId || '', priority }),
        });
        const data = await res.json();
        if (data.success) {
            showToast('✅ Announcement posted!', 'success');
            document.getElementById('announcement-form').reset();
            // Prepend new item to the list
            if (data.announcement) {
                const list  = document.querySelector('.announcements-list');
                const item  = document.createElement('div');
                item.className = 'announcement-item';
                item.innerHTML = `<div class="announcement-title">${escHtml(data.announcement.title)}</div>
                                  <div class="announcement-date">${new Date(data.announcement.created_at).toLocaleString()}</div>`;
                list?.prepend(item);
            }
        } else {
            showToast('❌ ' + data.message, 'error');
        }
    } catch (err) {
        showToast('❌ Network error: ' + err.message, 'error');
    } finally {
        btn.disabled = false; btn.innerHTML = orig;
    }
}

// ── Helpers ───────────────────────────────────────────────────────────────────
function escHtml(str) {
    return String(str ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

function showToast(msg, type = 'info') {
    const colors = { success:'#10b981', error:'#ef4444', info:'#3b82f6' };
    const n = document.createElement('div');
    n.style.cssText = `position:fixed;top:20px;right:20px;z-index:20000;background:${colors[type]||colors.info};color:white;padding:14px 22px;border-radius:10px;font-size:14px;font-weight:500;box-shadow:0 6px 20px rgba(0,0,0,.2);animation:toastIn .3s ease;max-width:380px;line-height:1.4;`;
    n.innerHTML = msg;
    document.body.appendChild(n);
    setTimeout(() => { n.style.animation='toastOut .3s ease forwards'; setTimeout(()=>n.remove(),310); }, 4000);
}

(function(){ const s=document.createElement('style'); s.textContent='@keyframes toastIn{from{transform:translateX(420px);opacity:0}to{transform:translateX(0);opacity:1}}@keyframes toastOut{from{transform:translateX(0);opacity:1}to{transform:translateX(420px);opacity:0}}'; document.head.appendChild(s); })();
</script>
</body>
</html>
