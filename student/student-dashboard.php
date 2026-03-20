<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/security.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'student') {
    header('Location: /Attendify/public/get-started.php');
    exit();
}

$user_id = (int)$_SESSION['user_id'];


// Password change handler
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $profile_msg = $profile_err = '';
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $profile_err = 'Security check failed.';
    } else {
        $current  = $_POST['current_password']  ?? '';
        $new_pw   = $_POST['new_password']       ?? '';
        $confirm  = $_POST['confirm_password']   ?? '';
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
            $hash = password_hash($new_pw, PASSWORD_BCRYPT, ['cost'=>12]);
            $upd = $conn->prepare('UPDATE users SET password_hash=? WHERE id=?');
            $upd->bind_param('si', $hash, $user_id); $upd->execute(); $upd->close();
            $profile_msg = 'Password changed successfully.';
        }
    }
    header('Location: '.$_SERVER['PHP_SELF'].'?section=profile&pmsg='.urlencode($profile_msg).'&perr='.urlencode($profile_err));
    exit();
}
$profile_msg = htmlspecialchars($_GET['pmsg'] ?? '');
$profile_err = htmlspecialchars($_GET['perr'] ?? '');

// 1. USER PROFILE
$stmt = $conn->prepare('SELECT * FROM users WHERE id = ?');
$stmt->bind_param('i', $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$full_name = $user['first_name'] . ' ' . $user['last_name'];

// 2. ATTENDANCE SUMMARY
$stmt = $conn->prepare('SELECT COUNT(*) AS total_classes, SUM(status="present") AS present, SUM(status="absent") AS absent, SUM(status="late") AS late FROM attendance_records WHERE student_id = ?');
$stmt->bind_param('i', $user_id);
$stmt->execute();
$summary = $stmt->get_result()->fetch_assoc();
$total_classes  = (int)($summary['total_classes'] ?? 0);
$present        = (int)($summary['present'] ?? 0);
$absent         = (int)($summary['absent'] ?? 0);
$late           = (int)($summary['late'] ?? 0);
$attendance_pct = $total_classes > 0 ? round(($present / $total_classes) * 100, 1) : 0;

// 3. RECENT ATTENDANCE
$stmt = $conn->prepare('SELECT ar.attendance_date, ar.status, ar.check_in_time, s.subject_name, CONCAT(u.first_name," ",u.last_name) AS teacher FROM attendance_records ar JOIN class_sections cs ON ar.class_section_id=cs.id JOIN subjects s ON cs.subject_id=s.id JOIN users u ON cs.teacher_id=u.id WHERE ar.student_id=? ORDER BY ar.attendance_date DESC LIMIT 5');
$stmt->bind_param('i', $user_id);
$stmt->execute();
$recent_attendance = $stmt->get_result();

// 4. SCHEDULE
$stmt = $conn->prepare('SELECT s.subject_name, cs.room, cs.schedule, CONCAT(u.first_name," ",u.last_name) AS teacher FROM class_sections cs JOIN subjects s ON cs.subject_id=s.id JOIN users u ON cs.teacher_id=u.id JOIN class_enrollments ce ON ce.class_section_id=cs.id WHERE ce.student_id=? AND ce.status="active" ORDER BY cs.schedule');
$stmt->bind_param('i', $user_id);
$stmt->execute();
$schedule = $stmt->get_result();

// 5. ATTENDANCE BY SUBJECT
$stmt = $conn->prepare('SELECT s.subject_name, COUNT(ar.id) AS total_classes, SUM(ar.status="present") AS present, SUM(ar.status="absent") AS absent, SUM(ar.status="late") AS late FROM attendance_records ar JOIN class_sections cs ON ar.class_section_id=cs.id JOIN subjects s ON cs.subject_id=s.id WHERE ar.student_id=? GROUP BY s.id, s.subject_name');
$stmt->bind_param('i', $user_id);
$stmt->execute();
$subject_attendance = $stmt->get_result();

// 6. FULL ATTENDANCE HISTORY
$stmt = $conn->prepare('SELECT ar.attendance_date, s.subject_name, CONCAT(t.first_name," ",t.last_name) AS teacher_name, ar.status, ar.check_in_time, ar.remarks FROM attendance_records ar JOIN class_sections cs ON ar.class_section_id=cs.id JOIN subjects s ON cs.subject_id=s.id JOIN users t ON cs.teacher_id=t.id WHERE ar.student_id=? ORDER BY ar.attendance_date DESC');
$stmt->bind_param('i', $user_id);
$stmt->execute();
$attendance_history = $stmt->get_result();

// 7. ANNOUNCEMENTS - Only show announcements from last 24 hours
$stmt = $conn->prepare('SELECT DISTINCT a.id, a.title, a.content, a.priority, a.created_at, a.class_section_id, CONCAT(u.first_name," ",u.last_name) AS author_name, s.subject_name, cs.section_name FROM announcements a JOIN users u ON a.author_id=u.id LEFT JOIN class_sections cs ON a.class_section_id=cs.id LEFT JOIN subjects s ON cs.subject_id=s.id LEFT JOIN class_enrollments ce ON ce.student_id=? AND ce.class_section_id=a.class_section_id WHERE (a.class_section_id IS NULL OR ce.student_id IS NOT NULL) ORDER BY a.created_at DESC');
$stmt->bind_param('i', $user_id);
$stmt->execute();
$announcements = $stmt->get_result();
$announcement_count = $announcements->num_rows;

// 7b. Bell modal announcements (latest 10 for quick view)

$bell_announcements = [];
$bell_result = $conn->query(
    "SELECT a.id, a.title, a.content, a.priority, a.created_at,
            CONCAT(u.first_name,' ',u.last_name) AS author,
            COALESCE(sub.subject_name,'') AS subject_name,
            COALESCE(cs.section_name,'')  AS section_name
     FROM   announcements a
     JOIN   users u             ON a.author_id        = u.id
     LEFT JOIN class_sections cs  ON a.class_section_id = cs.id
     LEFT JOIN subjects sub        ON cs.subject_id      = sub.id
     ORDER  BY a.created_at DESC
     LIMIT  10"
);
while ($row = $bell_result?->fetch_assoc()) {
    $bell_announcements[] = $row;
}
$bell_count = count($bell_announcements);

// 8. MY APPEALS
$stmt = $conn->prepare('SELECT aa.id, aa.attendance_date, aa.reason, aa.proof_note, aa.status, aa.reviewer_note, aa.reviewed_at, aa.created_at, s.subject_name, cs.section_name, CONCAT(rv.first_name," ",rv.last_name) AS reviewer_name FROM attendance_appeals aa JOIN class_sections cs ON aa.class_section_id=cs.id JOIN subjects s ON cs.subject_id=s.id LEFT JOIN users rv ON rv.id=aa.reviewed_by WHERE aa.student_id=? ORDER BY aa.created_at DESC');
$stmt->bind_param('i', $user_id);
$stmt->execute();
$my_appeals = $stmt->get_result();

// 9. ELIGIBLE ABSENCES (absent records with no pending/approved appeal)
$stmt = $conn->prepare('SELECT ar.id, ar.attendance_date, ar.status, cs.id AS class_section_id, s.subject_name, cs.section_name, CONCAT(t.first_name," ",t.last_name) AS teacher_name, (SELECT id FROM attendance_appeals ap2 WHERE ap2.student_id=ar.student_id AND ap2.class_section_id=ar.class_section_id AND ap2.attendance_date=ar.attendance_date LIMIT 1) AS appeal_id FROM attendance_records ar JOIN class_sections cs ON ar.class_section_id=cs.id JOIN subjects s ON cs.subject_id=s.id JOIN users t ON cs.teacher_id=t.id WHERE ar.student_id=? AND ar.status IN ("absent","late") ORDER BY ar.attendance_date DESC');
$stmt->bind_param('i', $user_id);
$stmt->execute();
$eligible_records = $stmt->get_result();
$eligible_rows = [];
while ($r = $eligible_records->fetch_assoc()) { $eligible_rows[] = $r; }

// Handle appeal submission
$appeal_message = '';
$appeal_error   = '';


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['file_appeal'])) {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $appeal_error = 'Security check failed.';
    } else {
        $att_date   = $_POST['attendance_date'] ?? '';
        $cs_id      = (int)($_POST['class_section_id'] ?? 0);
        $reason     = trim($_POST['reason'] ?? '');
        $proof_note = trim($_POST['proof_note'] ?? '');

        if (empty($reason) || strlen($reason) < 10) {
            $appeal_error = 'Please provide a detailed reason (at least 10 characters).';
        } else {
            // Check for duplicate
            $chk = $conn->prepare('SELECT id FROM attendance_appeals WHERE student_id=? AND class_section_id=? AND attendance_date=?');
            $chk->bind_param('iis', $user_id, $cs_id, $att_date);
            $chk->execute();
            $chk->store_result();
            if ($chk->num_rows > 0) {
                $appeal_error = 'You have already filed an appeal for this record.';
            } else {
                $ins = $conn->prepare('INSERT INTO attendance_appeals (student_id, class_section_id, attendance_date, reason, proof_note) VALUES (?,?,?,?,?)');
                $ins->bind_param('iisss', $user_id, $cs_id, $att_date, $reason, $proof_note);
                if ($ins->execute()) {
                    $appeal_message = 'Appeal submitted successfully! Your teacher will review it.';
                } else {
                    $appeal_error = 'Could not submit appeal. Please try again.';
                }
            }
        }
    }
    header('Location: ' . $_SERVER['PHP_SELF'] . '?section=appeals&msg=' . urlencode($appeal_message) . '&err=' . urlencode($appeal_error));
    exit();
}

// Check for redirect messages
if (empty($appeal_message) && !empty($_GET['msg'])) $appeal_message = $_GET['msg'];
if (empty($appeal_error)   && !empty($_GET['err'])) $appeal_error   = $_GET['err'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Student Dashboard - Attendify</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" href="/Attendify/public/assets/css/student-dashboard.css">
</head>
<body>
<div class="dashboard-container">
    <!-- SIDEBAR -->
    <aside class="sidebar">
        <div class="sidebar-header">
            <a href="#" class="logo"><i class="fas fa-graduation-cap"></i><span>Attendify.</span></a>
        </div>
        <nav class="sidebar-nav">
            <li class="nav-item"><button class="nav-link active" onclick="switchSection('dashboard',event)"><i class="fas fa-home"></i><span>Dashboard</span></button></li>
            <li class="nav-item"><button class="nav-link" onclick="switchSection('my-attendance',event)"><i class="fas fa-calendar-check"></i><span>My Attendance</span></button></li>
            <li class="nav-item"><button class="nav-link" onclick="switchSection('attendance-history',event)"><i class="fas fa-history"></i><span>Attendance History</span></button></li>
            <li class="nav-item"><button class="nav-link" onclick="switchSection('file-appeal',event)"><i class="fas fa-flag"></i><span>File Appeal</span></button></li>
            <li class="nav-item"><button class="nav-link" onclick="switchSection('my-appeals',event)"><i class="fas fa-list-check"></i><span>My Appeals</span></button></li>
            <li class="nav-item"><button class="nav-link" onclick="switchSection('announcements',event)"><i class="fas fa-bell"></i><span>Announcements</span></button></li>
            <li class="nav-item"><button class="nav-link" onclick="switchSection('profile',event)"><i class="fas fa-user-circle"></i><span>My Profile</span></button></li>
        </nav>
        <div class="logout-section">
            <form action="logout.php" method="POST">
                <button class="nav-link" type="submit"><i class="fas fa-sign-out-alt"></i><span>Logout</span></button>
            </form>
        </div>
    </aside>

    <!-- MAIN CONTENT -->
    <div class="main-content">
        <nav class="top-nav">
            <div class="top-nav-left">
                <button class="sidebar-toggle" onclick="toggleSidebar()"><i class="fas fa-bars"></i></button>
                <h1 class="page-title" id="page-title">Dashboard</h1>
            </div>
            <div class="top-nav-right">
                <button class="theme-toggle" onclick="toggleTheme()"><i class="fas fa-moon" id="theme-icon"></i></button>
                
                <div id="announcement-bell-wrap" style="position:relative;">
                    <button class="notification-bell" id="announcement-bell-btn" onclick="toggleAnnouncementModal(event)" title="Announcements">
                        <i class="fas fa-bell"></i>
                        <?php if ($bell_count > 0): ?>
                        <span class="notification-badge" id="announcement-badge"><?php echo $bell_count; ?></span>
                        <?php endif; ?>
                    </button>

                    <!-- ── Announcement Mini-Modal ── -->
                    <div id="announcement-modal" style="
                        display:none;
                        position:absolute;
                        top:calc(100% + 10px);
                        right:0;
                        width:360px;
                        background:var(--bg-primary,#fff);
                        border-radius:16px;
                        box-shadow:0 20px 60px rgba(0,0,0,0.18);
                        border:1px solid var(--border-color,#e2e8f0);
                        z-index:9998;
                        overflow:hidden;
                    ">
                        <!-- Header -->
                        <div style="
                            padding:16px 18px 14px;
                            border-bottom:1px solid var(--border-color,#e2e8f0);
                            display:flex;
                            align-items:center;
                            justify-content:space-between;
                            background:linear-gradient(135deg,#6366f1,#8b5cf6);
                        ">
                            <div style="display:flex;align-items:center;gap:9px;">
                                <div style="width:32px;height:32px;background:rgba(255,255,255,.2);border-radius:9px;display:flex;align-items:center;justify-content:center;">
                                    <i class="fas fa-bullhorn" style="color:#fff;font-size:14px;"></i>
                                </div>
                                <div>
                                    <div style="font-size:14px;font-weight:700;color:#fff;">Announcements</div>
                                    <div style="font-size:11px;color:rgba(255,255,255,.75);">
                                        <?php echo $bell_count; ?> recent post<?php echo $bell_count !== 1 ? 's' : ''; ?>
                                    </div>
                                </div>
                            </div>
                            <button onclick="closeAnnouncementModal()" style="
                                background:rgba(255,255,255,.2);border:none;color:#fff;
                                width:28px;height:28px;border-radius:7px;cursor:pointer;
                                font-size:14px;display:flex;align-items:center;justify-content:center;
                                transition:background .15s;
                            " onmouseenter="this.style.background='rgba(255,255,255,.35)'"
                               onmouseleave="this.style.background='rgba(255,255,255,.2)'">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>

                        <!-- List -->
                        <div style="max-height:380px;overflow-y:auto;" id="announcement-modal-list">
                            <?php if (empty($bell_announcements)): ?>
                            <div style="padding:36px 20px;text-align:center;color:var(--text-secondary,#64748b);">
                                <i class="fas fa-bell-slash" style="font-size:32px;opacity:.25;display:block;margin-bottom:12px;"></i>
                                No announcements yet.
                            </div>
                            <?php else: ?>
                            <?php foreach ($bell_announcements as $ann):
                                $pColor = $ann['priority'] === 'urgent'    ? '#ef4444'
                                        : ($ann['priority'] === 'important' ? '#f59e0b'
                                        : '#6366f1');
                                $pIcon  = $ann['priority'] === 'urgent'    ? 'fa-circle-exclamation'
                                        : ($ann['priority'] === 'important' ? 'fa-triangle-exclamation'
                                        : 'fa-circle-info');
                                $audience = ($ann['subject_name'] !== '')
                                    ? htmlspecialchars($ann['subject_name'] . ' — ' . $ann['section_name'])
                                    : 'School-wide';
                                $timeAgo = (function($dt) {
                                    $diff = time() - strtotime($dt);
                                    if ($diff < 60)     return 'Just now';
                                    if ($diff < 3600)   return floor($diff/60).'m ago';
                                    if ($diff < 86400)  return floor($diff/3600).'h ago';
                                    if ($diff < 604800) return floor($diff/86400).'d ago';
                                    return date('M d', strtotime($dt));
                                })($ann['created_at']);
                            ?>
                            <div class="ann-modal-item" style="
                                padding:13px 18px;
                                border-bottom:1px solid var(--border-color,#f1f5f9);
                                cursor:pointer;
                                transition:background .15s;
                            " onmouseenter="this.style.background='var(--bg-tertiary,#f8fafc)'"
                               onmouseleave="this.style.background=''"
                               onclick="openFullAnnouncements()">
                                <div style="display:flex;align-items:flex-start;gap:11px;">
                                    <!-- Priority dot -->
                                    <div style="
                                        width:34px;height:34px;border-radius:9px;flex-shrink:0;
                                        background:<?= $pColor ?>18;
                                        display:flex;align-items:center;justify-content:center;
                                        margin-top:2px;
                                    ">
                                        <i class="fas <?= $pIcon ?>" style="color:<?= $pColor ?>;font-size:13px;"></i>
                                    </div>
                                    <div style="flex:1;min-width:0;">
                                        <div style="
                                            font-size:13px;font-weight:600;
                                            color:var(--text-primary,#1e293b);
                                            white-space:nowrap;overflow:hidden;text-overflow:ellipsis;
                                        "><?= htmlspecialchars($ann['title']) ?></div>
                                        <div style="
                                            font-size:11.5px;color:var(--text-secondary,#64748b);
                                            margin-top:3px;
                                            display:-webkit-box;-webkit-line-clamp:2;
                                            -webkit-box-orient:vertical;overflow:hidden;
                                            line-height:1.45;
                                        "><?= htmlspecialchars($ann['content']) ?></div>
                                        <div style="display:flex;align-items:center;gap:8px;margin-top:6px;flex-wrap:wrap;">
                                            <span style="font-size:10.5px;color:<?= $pColor ?>;font-weight:600;
                                                         background:<?= $pColor ?>15;padding:2px 7px;border-radius:20px;">
                                                <?= ucfirst($ann['priority']) ?>
                                            </span>
                                            <span style="font-size:10.5px;color:var(--text-tertiary,#94a3b8);">
                                                <i class="fas fa-user" style="margin-right:3px;"></i><?= htmlspecialchars($ann['author']) ?>
                                            </span>
                                            <span style="font-size:10.5px;color:var(--text-tertiary,#94a3b8);">
                                                <i class="fas fa-users" style="margin-right:3px;"></i><?= $audience ?>
                                            </span>
                                            <span style="font-size:10.5px;color:var(--text-tertiary,#94a3b8);margin-left:auto;">
                                                <?= $timeAgo ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </div>

                        <!-- Footer -->
                        <div style="padding:11px 18px;border-top:1px solid var(--border-color,#e2e8f0);text-align:center;">
                            <button onclick="openFullAnnouncements()" style="
                                width:100%;padding:9px;border-radius:9px;border:none;
                                background:linear-gradient(135deg,#6366f1,#8b5cf6);
                                color:#fff;font-size:13px;font-weight:600;cursor:pointer;
                                transition:opacity .15s;display:flex;align-items:center;
                                justify-content:center;gap:7px;
                            " onmouseenter="this.style.opacity='.85'" onmouseleave="this.style.opacity='1'">
                                <i class="fas fa-arrow-right"></i> View All Announcements
                            </button>
                        </div>
                    </div>
                </div>
                
                <div class="user-profile">
                    <div class="user-avatar"><?= strtoupper(substr($full_name, 0, 1)) ?></div>
                    <div class="user-info">
                        <span class="user-name"><?= htmlspecialchars($full_name) ?></span>
                        <span class="user-role">Student</span>
                    </div>
                </div>
            </div>
        </nav>

        <div class="content">
            <?php include __DIR__ . '/sections/dashboard.php'; ?>
            <?php include __DIR__ . '/sections/my_attendance.php'; ?>
            <?php include __DIR__ . '/sections/attendance_history.php'; ?>
            <?php include __DIR__ . '/sections/file_appeal.php'; ?>
            <?php include __DIR__ . '/sections/my_appeals.php'; ?>
            <?php include __DIR__ . '/sections/announcements.php'; ?>
            <?php include __DIR__ . '/sections/profile.php'; ?>
        </div>
    </div>
</div>

<script src="/Attendify/public/assets/js/dashboard.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    initializeTheme();
    initializeSidebar();
    updateDate();

    const params = new URLSearchParams(window.location.search);
    const section = params.get('section');
    if (section) {
        const btn = document.querySelector(`[onclick*="'${section}'"]`);
        if (btn) btn.click();
    }
});

// Announcement Modal Functions
function toggleAnnouncementModal(event) {
    if (event) {
        event.stopPropagation();
        event.preventDefault();
    }
    const modal = document.getElementById('announcement-modal');
    const isOpen = modal && modal.style.display === 'block';
    
    if (isOpen) {
        closeAnnouncementModal();
    } else {
        modal.style.display = 'block';
        modal.style.opacity = '0';
        modal.style.transform = 'translateY(-10px)';
        modal.style.transition = 'opacity .18s ease, transform .18s ease';
        requestAnimationFrame(() => {
            requestAnimationFrame(() => {
                modal.style.opacity = '1';
                modal.style.transform = 'translateY(0)';
            });
        });
        // Mark as seen — hide badge immediately
        const badge    = document.getElementById('announcement-badge');
        const latestTs = <?php echo !empty($bell_announcements) ? '"'.addslashes($bell_announcements[0]['created_at']).'"' : 'null'; ?>;
        if (badge)    badge.style.display = 'none';
        if (latestTs) localStorage.setItem('attendify_ann_seen', latestTs);
    }
}

function closeAnnouncementModal() {
    const modal = document.getElementById('announcement-modal');
    if (modal) {
        modal.style.display = 'none';
        modal.style.opacity = '0';
        modal.style.transform = 'translateY(-10px)';
    }
}

function openFullAnnouncements() {
    closeAnnouncementModal();
    const btn = document.querySelector('[onclick*="\'announcements\'"]');
    if (btn) btn.click();
}

document.addEventListener('click', function(e) {
    const wrap = document.getElementById('announcement-bell-wrap');
    const modal = document.getElementById('announcement-modal');
    if (modal && modal.style.display === 'block') {
        if (wrap && !wrap.contains(e.target)) {
            closeAnnouncementModal();
        }
    }
});
</script>
</body>
</html>
