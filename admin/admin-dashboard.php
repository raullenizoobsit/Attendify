<?php
// ====================
// public/admin/admin-dashboard.php
// ====================

// 1️⃣ (session is started by includes/security.php)

/* =============================================================
   BOOTSTRAP INCLUDE — one line, everything else is handled
   ============================================================= */
require_once __DIR__ . '/../bootstrap.php';

// 2️⃣ Protect page: only admins allowed
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: " . BASE_URL . "get-started.php");
    exit();
}

// 3️⃣ Handle AJAX requests before any HTML output
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');

    $action = $_POST['action'];

    if ($action === 'accept_request') {
        $user_id        = intval($_POST['user_id'] ?? 0);
        $requested_role = $_POST['requested_role'] ?? '';

        if (!$user_id || !in_array($requested_role, ['teacher', 'admin'])) {
            echo json_encode(['success' => false, 'message' => 'Invalid request']);
            exit();
        }

        // Set role AND activate the account in one query
        $stmt = $conn->prepare("UPDATE users SET role = ?, is_active = 1 WHERE id = ?");
        $stmt->bind_param("si", $requested_role, $user_id);
        $success = $stmt->execute();
        $stmt->close();

        $user_row = null;
        if ($success) {
            // Fetch updated user data so the front-end can add the row to the approved table
            $row_stmt = $conn->prepare("SELECT first_name, last_name, email, id_number, department, created_at FROM users WHERE id = ?");
            $row_stmt->bind_param("i", $user_id);
            $row_stmt->execute();
            $user_row = $row_stmt->get_result()->fetch_assoc();
            $row_stmt->close();
        }

        echo json_encode([
            'success' => $success,
            'message' => $success ? "User role updated to $requested_role and account activated." : "Database error: " . $conn->error,
            'role'    => $requested_role,
            'user'    => $user_row,
            'user_id' => $user_id,
        ]);
        exit();
    }

    if ($action === 'reject_request') {
        $user_id = intval($_POST['user_id'] ?? 0);

        if (!$user_id) {
            echo json_encode(['success' => false, 'message' => 'Invalid user ID']);
            exit();
        }

        // Keep the record but ensure they stay as student with is_active = 0
        $stmt = $conn->prepare("UPDATE users SET role = 'student', is_active = 0 WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        $success = $stmt->execute();
        $stmt->close();

        echo json_encode([
            'success' => $success,
            'message' => $success ? "Request rejected. User remains as inactive student." : "Database error: " . $conn->error,
        ]);
        exit();
    }

    if ($action === 'delete_request') {
        $request_id = intval($_POST['request_id'] ?? 0);
        $request_type = $_POST['request_type'] ?? '';

        if (!$request_id || !in_array($request_type, ['request', 'approved'])) {
            echo json_encode(['success' => false, 'message' => 'Invalid request']);
            exit();
        }

        // Delete the user from the users table
        $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
        $stmt->bind_param("i", $request_id);
        $success = $stmt->execute();
        $stmt->close();

        echo json_encode([
            'success' => $success,
            'message' => $success ? "User deleted successfully" : "Database error"
        ]);
        exit();
    }
}

// Admin class creation
$admin_class_msg = '';
$admin_class_error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_class'])) {
    $subject_id = intval($_POST['subject_id'] ?? 0);
    $teacher_id = intval($_POST['teacher_id'] ?? 0);
    $section_name = trim($_POST['section_name'] ?? '');
    $schedule = trim($_POST['schedule'] ?? '');
    $room = trim($_POST['room'] ?? '');
    $academic_year = trim($_POST['academic_year'] ?? '');
    $semester = trim($_POST['semester'] ?? '1st Semester');
    $is_active = isset($_POST['is_active']) ? 1 : 0;

    if (!$subject_id || !$teacher_id || $section_name === '' || $academic_year === '') {
        $admin_class_error = 'Subject, teacher, section name, and academic year are required.';
    } elseif (!in_array($semester, ['1st Semester', '2nd Semester', 'Summer'])) {
        $admin_class_error = 'Please select a valid semester.';
    } else {
        $stmt = $conn->prepare('INSERT INTO class_sections (subject_id, teacher_id, academic_year, semester, section_name, schedule, room, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->bind_param('iisssssi', $subject_id, $teacher_id, $academic_year, $semester, $section_name, $schedule, $room, $is_active);
        if ($stmt->execute()) {
            $admin_class_msg = 'Class section created successfully.';
        } else {
            if ($conn->errno === 1062) {
                $admin_class_error = 'A class section with this subject / year / semester / section already exists.';
            } else {
                $admin_class_error = 'Database error: ' . htmlspecialchars($conn->error);
            }
        }
        $stmt->close();
    }

    if ($admin_class_error === '') {
        header('Location: ' . $_SERVER['PHP_SELF'] . '?section=classes&msg=' . urlencode($admin_class_msg));
        exit();
    } else {
        header('Location: ' . $_SERVER['PHP_SELF'] . '?section=classes&err=' . urlencode($admin_class_error));
        exit();
    }
}

if (empty($admin_class_msg) && !empty($_GET['msg'])) {
    $admin_class_msg = $_GET['msg'];
}
if (empty($admin_class_error) && !empty($_GET['err'])) {
    $admin_class_error = $_GET['err'];
}

// Admin toggle class active/inactive
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_class'])) {
    $class_id  = (int)($_POST['class_id'] ?? 0);
    $is_active = (int)($_POST['is_active'] ?? 0);
    if ($class_id) {
        $stmt = $conn->prepare('UPDATE class_sections SET is_active=? WHERE id=?');
        $stmt->bind_param('ii', $is_active, $class_id);
        $stmt->execute();
        $stmt->close();
    }
    header('Location: ' . $_SERVER['PHP_SELF'] . '?section=classes');
    exit();
}

// Admin toggle student active/inactive
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_student'])) {
    $student_id = (int)($_POST['student_id'] ?? 0);
    $is_active  = (int)($_POST['is_active'] ?? 0);
    if ($student_id) {
        $stmt = $conn->prepare('UPDATE users SET is_active=? WHERE id=? AND role="student"');
        $stmt->bind_param('ii', $is_active, $student_id);
        $stmt->execute();
        $stmt->close();
    }
    header('Location: ' . $_SERVER['PHP_SELF'] . '?section=manage-students');
    exit();
}

// Admin toggle teacher active/inactive
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_teacher'])) {
    $teacher_id = (int)($_POST['teacher_id'] ?? 0);
    $is_active  = (int)($_POST['is_active'] ?? 0);
    if ($teacher_id) {
        $stmt = $conn->prepare('UPDATE users SET is_active=? WHERE id=? AND role IN ("teacher","admin")');
        $stmt->bind_param('ii', $is_active, $teacher_id);
        $stmt->execute();
        $stmt->close();
    }
    header('Location: ' . $_SERVER['PHP_SELF'] . '?section=manage-teachers');
    exit();
}


// 4️⃣ Fetch pending student requests
$pending_requests = [];
$result = $conn->query("
    SELECT id, first_name, last_name, email, id_number, department, year_level, section, role, created_at
    FROM users
    WHERE is_active = 0
    ORDER BY created_at DESC
    LIMIT 100
");
while ($row = $result?->fetch_assoc()) {
    $pending_requests[] = $row;
}

// 5️⃣ Fetch approved teachers/admins
$approved_requests = [];
$result = $conn->query("
    SELECT id, first_name, last_name, email, id_number, department, year_level, section, role, created_at
    FROM users
    WHERE role IN ('teacher', 'admin')
    ORDER BY created_at DESC
    LIMIT 100
");
while ($row = $result?->fetch_assoc()) {
    $approved_requests[] = $row;
}

// 6️⃣ Statistics
$pending_count  = count($pending_requests);
$rejected_count = 0;
$approved_count = count($approved_requests);

// 7️⃣ Admin info (from session)
$admin_name  = $_SESSION['user_name'] ?? '';
$admin_email = $_SESSION['user_email'] ?? '';

// 8️⃣ Recent announcements for bell modal (latest 10)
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

// Subjects and teachers for class creation form

// Admin password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $profile_msg = $profile_err = '';
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $profile_err = 'Security check failed.';
    } else {
        $current  = $_POST['current_password']  ?? '';
        $new_pw   = $_POST['new_password']       ?? '';
        $confirm  = $_POST['confirm_password']   ?? '';
        $stmt = $conn->prepare('SELECT password_hash FROM users WHERE id=?');
        $stmt->bind_param('i', $_SESSION['user_id']); $stmt->execute();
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
            $upd->bind_param('si', $hash, $_SESSION['user_id']); $upd->execute(); $upd->close();
            $profile_msg = 'Password changed successfully.';
        }
    }
    header('Location: '.$_SERVER['PHP_SELF'].'?section=profile&pmsg='.urlencode($profile_msg).'&perr='.urlencode($profile_err));
    exit();
}
$profile_msg = htmlspecialchars($_GET['pmsg'] ?? '');
$profile_err = htmlspecialchars($_GET['perr'] ?? '');


// Admin post announcement
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['admin_post_announcement'])) {
    $ann_msg = $ann_err = '';
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $ann_err = 'Security check failed.';
    } else {
        $ann_title    = trim($_POST['ann_title']    ?? '');
        $ann_content  = trim($_POST['ann_content']  ?? '');
        $ann_priority = $_POST['ann_priority']       ?? 'normal';
        $ann_class_id = isset($_POST['ann_class_id']) && $_POST['ann_class_id'] !== '' ? (int)$_POST['ann_class_id'] : null;
        if (empty($ann_title) || empty($ann_content)) {
            $ann_err = 'Title and content are required.';
        } elseif (!in_array($ann_priority, ['normal','important','urgent'])) {
            $ann_err = 'Invalid priority.';
        } else {
            $stmt = $conn->prepare('INSERT INTO announcements (title,content,author_id,class_section_id,priority,created_at) VALUES (?,?,?,?,?,NOW())');
            $stmt->bind_param('ssisi', $ann_title, $ann_content, $_SESSION['user_id'], $ann_class_id, $ann_priority);
            if ($stmt->execute()) { $ann_msg = 'Announcement posted successfully.'; }
            else { $ann_err = 'Database error: '.$conn->error; }
            $stmt->close();
        }
    }
    header('Location: '.$_SERVER['PHP_SELF'].'?section=announcements&amsg='.urlencode($ann_msg).'&aerr='.urlencode($ann_err));
    exit();
}
$ann_msg = htmlspecialchars($_GET['amsg'] ?? '');
$ann_err = htmlspecialchars($_GET['aerr'] ?? '');


// Admin delete announcement
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_announcement'])) {
    if (isset($_POST['csrf_token']) && hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $ann_id = (int)$_POST['delete_announcement'];
        if ($ann_id) {
            $stmt = $conn->prepare('DELETE FROM announcements WHERE id=?');
            $stmt->bind_param('i', $ann_id); $stmt->execute(); $stmt->close();
        }
    }
    header('Location: '.$_SERVER['PHP_SELF'].'?section=announcements');
    exit();
}

$subjects = $conn->query('SELECT id, subject_name, subject_code FROM subjects ORDER BY subject_name');
$teachers = $conn->query('SELECT id, first_name, last_name FROM users WHERE role IN ("teacher","admin") ORDER BY first_name, last_name');


?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Attendance Monitoring System</title>
    <link rel="shortcut icon" href="/Attendify/assets/img/logo.jpg" type="image/x-icon">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="/Attendify/public/assets/css/admin-dashboard.css">
</head>
<body>
    <div class="dashboard-container">
        <!-- SIDEBAR -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <a href="#" class="logo">
                    <i class="fas fa-shield-alt"></i>
                    <span>Attendify.</span>
                </a>
            </div>

            <nav class="sidebar-nav">
                <li class="nav-item">
                    <button class="nav-link active" onclick="switchSection('dashboard', event)">
                        <i class="fas fa-home"></i>
                        <span>Admin Dashboard</span>
                    </button>
                </li>
                <li class="nav-item">
                    <button class="nav-link" onclick="switchSection('access-requests', event)">
                        <i class="fas fa-user-check"></i>
                        <span>Access Requests</span>
                    </button>
                </li>
                <li class="nav-item">
                    <button class="nav-link" onclick="switchSection('manage-students', event)">
                        <i class="fas fa-users"></i>
                        <span>Manage Students</span>
                    </button>
                </li>
                <li class="nav-item">
                    <button class="nav-link" onclick="switchSection('manage-teachers', event)">
                        <i class="fas fa-chalkboard-user"></i>
                        <span>Manage Teachers</span>
                    </button>
                </li>
                <li class="nav-item">
                    <button class="nav-link" onclick="switchSection('classes', event)">
                        <i class="fas fa-book"></i>
                        <span>Classes / Subjects</span>
                    </button>
                </li>
                <li class="nav-item">
                    <button class="nav-link" onclick="switchSection('attendance-records', event)">
                        <i class="fas fa-clipboard-list"></i>
                        <span>Attendance Records</span>
                    </button>
                </li>
                <li class="nav-item">
                    <button class="nav-link" onclick="switchSection('appeals', event)">
                        <i class="fas fa-flag"></i>
                        <span>Attendance Appeals</span>
                    </button>
                </li>
                <li class="nav-item">
                    <button class="nav-link" onclick="switchSection('announcements', event)">
                        <i class="fas fa-bell"></i>
                        <span>Announcements</span>
                    </button>
                </li>
                <li class="nav-item">
                    <button class="nav-link" onclick="switchSection('reports', event)">
                        <i class="fas fa-chart-line"></i>
                        <span>Reports & Analytics</span>
                    </button>
                </li>
                <li class="nav-item">
                    <button class="nav-link" onclick="switchSection('settings', event)">
                        <i class="fas fa-cog"></i>
                        <span>System Settings</span>
                    </button>
                </li>
                <li class="nav-item">
                    <button class="nav-link" onclick="switchSection('profile', event)">
                        <i class="fas fa-user-circle"></i>
                        <span>Admin Profile</span>
                    </button>
                </li>
            </nav>

            <div class="logout-section">
                <form action="logout.php" method="POST">
                    <button class="nav-link" onclick="handleLogout()">
                        <i class="fas fa-sign-out-alt"></i>
                        <span>Logout</span>
                    </button>
                </form>
            </div>
        </aside>

        <!-- MAIN CONTENT -->
        <div class="main-content">
            <!-- TOP NAVIGATION -->
            <nav class="top-nav">
                <div class="top-nav-left">
                    <button class="sidebar-toggle" onclick="toggleSidebar()" title="Toggle Sidebar">
                        <i class="fas fa-bars"></i>
                    </button>
                    <h1 class="page-title" id="page-title">Dashboard</h1>
                </div>

                <div id="search-wrapper" style="position:relative;flex:1;max-width:400px;">
                    <div class="search-bar" style="width:100%;box-sizing:border-box;">
                        <i class="fas fa-search" id="search-icon" style="flex-shrink:0;"></i>
                        <input type="text" id="global-search-input" placeholder="Search students, teachers, classes..." autocomplete="off" style="flex:1;min-width:0;">
                        <span id="search-clear" onclick="clearGlobalSearch()" title="Clear" style="display:none;cursor:pointer;color:#94a3b8;font-size:15px;flex-shrink:0;">&#x2715;</span>
                    </div>
                    <!-- Global Search Dropdown -->
                    <div id="global-search-results" style="display:none;position:absolute;top:calc(100% + 6px);left:0;right:0;background:var(--bg-primary,#fff);border-radius:14px;box-shadow:0 16px 48px rgba(0,0,0,0.18);z-index:9999;max-height:500px;overflow-y:auto;border:1px solid var(--border-color,#e2e8f0);"></div>
                </div>

                <div class="top-nav-right">
                    <button class="theme-toggle" onclick="toggleTheme()" title="Toggle Dark/Light Mode">
                        <i class="fas fa-moon" id="theme-icon"></i>
                    </button>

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

                    <div class="admin-profile" onclick="toggleUserMenu()" title="User Profile">
                        <div class="admin-avatar">AD</div>
                        <div class="admin-info">
                            <span class="admin-name">Admin</span>
                            <span class="admin-role">Administrator</span>
                        </div>
                    </div>
                </div>
            </nav>

            <!-- CONTENT AREA -->
            <div class="content">

                <?php include __DIR__ . '/sections/dashboard.php'; ?>

                <?php include __DIR__ . '/sections/access_requests.php'; ?>

                <?php include __DIR__ . '/sections/manage_students.php'; ?>

                <?php include __DIR__ . '/sections/manage_teachers.php'; ?>

                <?php include __DIR__ . '/sections/classes.php'; ?>

                <?php include __DIR__ . '/sections/attendance_records.php'; ?>

                <?php include __DIR__ . '/sections/appeals.php'; ?>

                <?php include __DIR__ . '/sections/announcements.php'; ?>

                <?php include __DIR__ . '/sections/reports.php'; ?>

                <?php include __DIR__ . '/sections/settings.php'; ?>

                <?php include __DIR__ . '/sections/profile.php'; ?>

            </div>
        </div>
    </div>

    <!-- ROLE SELECTION MODAL -->
    <div id="roleModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); z-index: 10000; align-items: center; justify-content: center;">
        <div style="background: white; padding: 30px; border-radius: 12px; max-width: 400px; box-shadow: 0 10px 40px rgba(0,0,0,0.2);">
            <h3 style="margin-bottom: 20px; font-size: 18px; font-weight: 600;">Select Role for <span id="modalUserName"></span></h3>
            <p style="margin-bottom: 20px; color: #666; font-size: 14px;">Choose which role to grant access to:</p>
            
            <div style="display: flex; flex-direction: column; gap: 12px; margin-bottom: 20px;">
                <button class="btn btn-primary" onclick="acceptWithRole('teacher')" style="width: 100%; padding: 12px;">
                    <i class="fas fa-chalkboard-user"></i> Grant Teacher Access
                </button>
                <button class="btn btn-primary" onclick="acceptWithRole('admin')" style="width: 100%; padding: 12px; background-color: #8b5cf6;">
                    <i class="fas fa-shield-alt"></i> Grant Admin Access
                </button>
            </div>

            <button class="btn btn-secondary" onclick="closeRoleModal()" style="width: 100%; padding: 12px;">Cancel</button>
        </div>
    </div>

    <script>
        let currentRequestId = null;

        // Initialize theme from localStorage
        function initializeTheme() {
            const savedTheme = localStorage.getItem('theme') || 'light';
            if (savedTheme === 'dark') {
                document.documentElement.classList.add('dark-mode');
                updateThemeIcon();
            }
        }

        // Initialize sidebar state from localStorage
        function initializeSidebar() {
            const savedSidebarState = localStorage.getItem('sidebarCollapsed') === 'true';
            const sidebar = document.querySelector('.sidebar');
            const mainContent = document.querySelector('.main-content');
            
            if (savedSidebarState && window.innerWidth > 768) {
                sidebar.classList.add('collapsed');
                mainContent.classList.add('expanded');
            }
        }

        // Toggle sidebar
        function toggleSidebar() {
            const sidebar = document.querySelector('.sidebar');
            const mainContent = document.querySelector('.main-content');
            
            if (window.innerWidth <= 768) {
                sidebar.classList.toggle('active');
            } else {
                const isCollapsed = sidebar.classList.toggle('collapsed');
                mainContent.classList.toggle('expanded');
                localStorage.setItem('sidebarCollapsed', isCollapsed);
            }
        }

        // Toggle theme
        function toggleTheme() {
            const isDarkMode = document.documentElement.classList.toggle('dark-mode');
            const theme = isDarkMode ? 'dark' : 'light';
            localStorage.setItem('theme', theme);
            updateThemeIcon();
        }

        // Update theme icon
        function updateThemeIcon() {
            const themeIcon = document.getElementById('theme-icon');
            const isDarkMode = document.documentElement.classList.contains('dark-mode');
            if (isDarkMode) {
                themeIcon.classList.remove('fa-moon');
                themeIcon.classList.add('fa-sun');
            } else {
                themeIcon.classList.remove('fa-sun');
                themeIcon.classList.add('fa-moon');
            }
        }

        // Set current date
        function updateDate() {
            const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
            const today = new Date();
            document.getElementById('current-date').textContent = today.toLocaleDateString('en-US', options);
        }

        // Switch sections
        function switchSection(sectionId, event) {
            if (event) {
                event.preventDefault();
            }

            // Hide all sections
            const sections = document.querySelectorAll('.section');
            sections.forEach(section => {
                section.classList.remove('active');
            });

            // Show selected section
            const selectedSection = document.getElementById(sectionId);
            if (selectedSection) {
                selectedSection.classList.add('active');
            }

            // Update active nav link
            const navLinks = document.querySelectorAll('.nav-link');
            navLinks.forEach(link => {
                link.classList.remove('active');
            });
            
            if (event && event.target) {
                event.target.closest('.nav-link').classList.add('active');
            }

            // Update page title
            const titles = {
                'dashboard':          'Dashboard',
                'access-requests':    'Access Requests',
                'manage-students':    'Manage Students',
                'manage-teachers':    'Manage Teachers',
                'classes':            'Classes / Subjects',
                'attendance-records': 'Attendance Records',
                'appeals':            'Attendance Appeals',
                'announcements':      'Announcements',
                'reports':            'Reports & Analytics',
                'settings':           'System Settings',
                'profile':            'Admin Profile'
            };
            document.getElementById('page-title').textContent = titles[sectionId];

            // Close sidebar on mobile
            const sidebar = document.querySelector('.sidebar');
            if (window.innerWidth <= 768) {
                sidebar.classList.remove('active');
            }
        }

        // ==================== ACCESS REQUESTS FUNCTIONS ====================

        function showRoleModal(requestId, userName) {
            currentRequestId = requestId;
            document.getElementById('modalUserName').textContent = userName;
            document.getElementById('roleModal').style.display = 'flex';
        }

        function closeRoleModal() {
            document.getElementById('roleModal').style.display = 'none';
            currentRequestId = null;
        }

        function acceptWithRole(role) {
            if (!currentRequestId) return;

            const formData = new FormData();
            formData.append('action', 'accept_request');
            formData.append('user_id', currentRequestId);
            formData.append('requested_role', role);

            fetch(window.location.href, {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification(`Access request accepted! User is now a ${role}.`, 'success');
                    const row = document.querySelector(`tr[data-request-id="${currentRequestId}"]`);
                    if (row) row.remove();
                    updatePendingCount();
                    closeRoleModal();
                    setTimeout(() => location.reload(), 2000);
                } else {
                    showNotification(data.message || 'Error accepting request', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('An error occurred while processing the request', 'error');
            });
        }

        function rejectRequest(requestId) {
            if (confirm('Are you sure you want to reject this access request?')) {
                const formData = new FormData();
                formData.append('action', 'reject_request');
                formData.append('user_id', requestId);
                formData.append('requested_role', 'student');

                fetch(window.location.href, {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showNotification('Access request rejected.', 'error');
                        const row = document.querySelector(`tr[data-request-id="${requestId}"]`);
                        if (row) row.remove();
                        updatePendingCount();
                    } else {
                        showNotification(data.message || 'Error rejecting request', 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showNotification('An error occurred while processing the request', 'error');
                });
            }
        }

        function filterRequests() {
            const roleFilter = document.getElementById('roleFilter').value;
            const departmentFilter = document.getElementById('departmentFilter').value;

            const pendingRows = document.querySelectorAll('#pendingRequestsTable tbody tr');
            pendingRows.forEach(row => {
                let show = true;
                if (roleFilter && row.dataset.role !== roleFilter) show = false;
                if (departmentFilter) {
                    const deptCell = row.cells[3]?.textContent || '';
                    if (!deptCell.includes(departmentFilter)) show = false;
                }
                row.style.display = show ? '' : 'none';
            });

            const approvedRows = document.querySelectorAll('#approvedRequestsTable tbody tr');
            approvedRows.forEach(row => {
                let show = true;
                if (roleFilter && row.dataset.role !== roleFilter) show = false;
                if (departmentFilter) {
                    const deptCell = row.cells[4]?.textContent || '';
                    if (!deptCell.includes(departmentFilter)) show = false;
                }
                row.style.display = show ? '' : 'none';
            });
        }

        function resetFilters() {
            document.getElementById('roleFilter').value = '';
            document.getElementById('departmentFilter').value = '';
            filterRequests();
        }

        function updatePendingCount() {
            const pendingRows = document.querySelectorAll('#pendingRequestsTable tbody tr:not([style*="display: none"])');
            document.getElementById('pendingCount').textContent = pendingRows.length;
        }

        function showNotification(message, type = 'info') {
            const notification = document.createElement('div');
            notification.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                padding: 16px 24px;
                border-radius: 8px;
                font-weight: 500;
                z-index: 9999;
                animation: slideIn 0.3s ease-out;
                color: white;
            `;

            if (type === 'success') {
                notification.style.backgroundColor = '#10b981';
            } else if (type === 'error') {
                notification.style.backgroundColor = '#ef4444';
            } else {
                notification.style.backgroundColor = '#3b82f6';
            }

            notification.textContent = message;
            document.body.appendChild(notification);

            setTimeout(() => {
                notification.style.animation = 'slideOut 0.3s ease-out';
                setTimeout(() => notification.remove(), 300);
            }, 3000);
        }

        // ── Announcement bell — badge "seen" tracking via localStorage ──────────
        (function initAnnouncementBadge() {
            const badge    = document.getElementById('announcement-badge');
            if (!badge) return;
            const latestTs = <?php echo !empty($bell_announcements) ? '"'.addslashes($bell_announcements[0]['created_at']).'"' : 'null'; ?>;
            const seenKey  = 'attendify_ann_seen';
            const lastSeen = localStorage.getItem(seenKey);
            if (latestTs && lastSeen && lastSeen >= latestTs) {
                badge.style.display = 'none';
            }
        })();

        // ── Single, clean toggleAnnouncementModal ────────────────────────────────
        function toggleAnnouncementModal(event) {
            if (event) {
                event.stopPropagation();
                event.preventDefault();
            }
            const modal = document.getElementById('announcement-modal');
            if (!modal) return;
            const isOpen = modal.style.display === 'block';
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
                // Mark as seen — hide badge
                const badge    = document.getElementById('announcement-badge');
                const latestTs = <?php echo !empty($bell_announcements) ? '"'.addslashes($bell_announcements[0]['created_at']).'"' : 'null'; ?>;
                if (badge) badge.style.display = 'none';
                if (latestTs) localStorage.setItem('attendify_ann_seen', latestTs);
            }
        }

        function closeAnnouncementModal() {
            const modal = document.getElementById('announcement-modal');
            if (modal) {
                modal.style.opacity = '0';
                modal.style.transform = 'translateY(-10px)';
                setTimeout(() => { modal.style.display = 'none'; }, 180);
            }
        }

        function openFullAnnouncements() {
            closeAnnouncementModal();
            const btn = document.querySelector('[onclick*="\'announcements\'"]');
            if (btn) btn.click();
        }

        // Close modal when clicking outside
        document.addEventListener('click', function(e) {
            const wrap  = document.getElementById('announcement-bell-wrap');
            const modal = document.getElementById('announcement-modal');
            if (modal && modal.style.display === 'block') {
                if (wrap && !wrap.contains(e.target)) {
                    closeAnnouncementModal();
                }
            }
        });

        // Legacy alias
        function toggleNotifications() {
            toggleAnnouncementModal(null);
        }

        function toggleUserMenu() {
            alert('User profile menu would open here');
        }

        function handleLogout() {
            if (confirm('Are you sure you want to logout?')) {
                window.location.href = 'logout.php';
            }
        }

        function closeSidebarOnClickOutside(e) {
            const sidebar = document.querySelector('.sidebar');
            const sidebarToggle = document.querySelector('.sidebar-toggle');
            if (window.innerWidth <= 768) {
                if (!sidebar.contains(e.target) && !sidebarToggle.contains(e.target)) {
                    sidebar.classList.remove('active');
                }
            }
        }

        // Initialize on page load
        document.addEventListener('DOMContentLoaded', function() {
            initializeTheme();
            initializeSidebar();
            updateDate();
            updatePendingCount();
            document.addEventListener('click', closeSidebarOnClickOutside);

            // Wire bell button (belt-and-suspenders — onclick attr already handles it)
            const bellBtn = document.getElementById('announcement-bell-btn');
            if (bellBtn) {
                bellBtn.addEventListener('click', toggleAnnouncementModal);
            }
        });

        window.addEventListener('resize', function() {
            const sidebar = document.querySelector('.sidebar');
            if (window.innerWidth > 768) {
                sidebar.classList.remove('active');
            }
        });

        document.documentElement.style.scrollBehavior = 'smooth';

        // Notification animation styles
        const notifStyle = document.createElement('style');
        notifStyle.textContent = `
            @keyframes slideIn {
                from { transform: translateX(400px); opacity: 0; }
                to   { transform: translateX(0);     opacity: 1; }
            }
            @keyframes slideOut {
                from { transform: translateX(0);     opacity: 1; }
                to   { transform: translateX(400px); opacity: 0; }
            }
            .btn-success {
                background-color: #10b981; color: white; border: none;
                cursor: pointer; border-radius: 6px; transition: background-color 0.3s ease;
            }
            .btn-success:hover { background-color: #059669; }
            .btn-danger {
                background-color: #ef4444; color: white; border: none;
                cursor: pointer; border-radius: 6px; transition: background-color 0.3s ease;
            }
            .btn-danger:hover { background-color: #dc2626; }
            #roleModal > div { background: white; border-radius: 12px; box-shadow: 0 10px 40px rgba(0,0,0,0.2); }
        `;
        document.head.appendChild(notifStyle);
    </script>

    <script src="/Attendify/public/assets/js/dashboard.js"></script>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const params = new URLSearchParams(window.location.search);
        const section = params.get('section');
        if (section) {
            const btn = document.querySelector(`[onclick*="'${section}'"]`);
            if (btn) btn.click();
        }
    });
    </script>

<!-- ═══════════════════════════════════════════════════════════════
     GLOBAL SEARCH ENGINE
═══════════════════════════════════════════════════════════════ -->
<script>
(function () {

    const SOURCES = [
        {
            tableId   : 'tbl-students',
            section   : 'manage-students',
            label     : 'Student',
            icon      : 'fa-user-graduate',
            color     : '#6366f1',
            cols      : [0, 1, 2, 3, 4],
            titleCol  : 0,
            subCols   : [1, 3, 4],
        },
        {
            tableId   : 'tbl-teachers',
            section   : 'manage-teachers',
            label     : 'Teacher / Admin',
            icon      : 'fa-chalkboard-user',
            color     : '#8b5cf6',
            cols      : [0, 1, 2, 3, 4],
            titleCol  : 0,
            subCols   : [1, 3, 4],
        },
        {
            tableId   : 'tbl-classes',
            section   : 'classes',
            label     : 'Class',
            icon      : 'fa-book-open',
            color     : '#0ea5e9',
            cols      : [0, 1, 2, 3, 4, 5, 6, 7],
            titleCol  : 0,
            subCols   : [1, 2, 3, 6],
        },
        {
            tableId   : 'tbl-attendance',
            section   : 'attendance-records',
            label     : 'Attendance',
            icon      : 'fa-calendar-check',
            color     : '#10b981',
            cols      : [0, 1, 2, 3, 4],
            titleCol  : 1,
            subCols   : [0, 2, 3, 4],
        },
        {
            tableId   : 'appeals-table',
            section   : 'appeals',
            label     : 'Appeal',
            icon      : 'fa-flag',
            color     : '#f59e0b',
            cols      : [1, 2, 3, 4, 5],
            titleCol  : 1,
            subCols   : [2, 3, 5],
        },
        {
            tableId   : 'tbl-announcements',
            section   : 'announcements',
            label     : 'Announcement',
            icon      : 'fa-bullhorn',
            color     : '#ef4444',
            cols      : [0, 1, 2, 3, 4],
            titleCol  : 0,
            subCols   : [1, 2, 3],
        },
    ];

    let INDEX = [];

    function buildIndex() {
        INDEX = [];
        SOURCES.forEach(src => {
            const table = document.getElementById(src.tableId);
            if (!table) return;
            const rows = table.querySelectorAll('tbody tr');
            rows.forEach(row => {
                const cells = row.querySelectorAll('td');
                if (!cells.length) return;
                const getText = i => cells[i] ? cells[i].innerText.trim() : '';
                const title    = getText(src.titleCol);
                const subtitle = src.subCols.map(i => getText(i)).filter(Boolean).join('  ·  ');
                const allText  = src.cols.map(i => getText(i)).join(' ').toLowerCase();
                INDEX.push({ src, rowEl: row, title, subtitle, allText });
            });
        });
    }

    function filterTables(query) {
        const q = query.trim().toLowerCase();
        SOURCES.forEach(src => {
            const table = document.getElementById(src.tableId);
            if (!table) return;
            const rows = table.querySelectorAll('tbody tr');
            rows.forEach(row => {
                const text = row.innerText.toLowerCase();
                row.style.display = (!q || text.includes(q)) ? '' : 'none';
            });
        });
    }

    function resetTableFilters() {
        SOURCES.forEach(src => {
            const table = document.getElementById(src.tableId);
            if (!table) return;
            table.querySelectorAll('tbody tr').forEach(r => r.style.display = '');
        });
    }

    function renderDropdown(query) {
        const dropdown = document.getElementById('global-search-results');
        const q = query.trim().toLowerCase();

        if (!q) { dropdown.style.display = 'none'; return; }

        const matches = INDEX.filter(item => item.allText.includes(q)).slice(0, 30);

        if (!matches.length) {
            dropdown.innerHTML = `
                <div style="padding:28px 20px;text-align:center;color:var(--text-secondary,#64748b);">
                    <i class="fas fa-search" style="font-size:28px;opacity:.3;display:block;margin-bottom:10px;"></i>
                    No results for <strong>"${escHtml(query)}"</strong>
                </div>`;
            dropdown.style.display = 'block';
            return;
        }

        const groups = {};
        matches.forEach(m => {
            const g = m.src.label;
            if (!groups[g]) groups[g] = { src: m.src, items: [] };
            groups[g].items.push(m);
        });

        let html = `<div style="padding:10px 16px 6px;font-size:11px;font-weight:700;color:var(--text-tertiary,#94a3b8);letter-spacing:.08em;text-transform:uppercase;">
                        ${matches.length} result${matches.length !== 1 ? 's' : ''} found
                    </div>`;

        Object.values(groups).forEach(group => {
            const { src, items } = group;
            html += `
                <div style="padding:6px 16px 2px;">
                    <div style="display:flex;align-items:center;gap:7px;font-size:11px;font-weight:700;
                                color:${src.color};text-transform:uppercase;letter-spacing:.06em;margin-bottom:4px;">
                        <i class="fas ${src.icon}" style="font-size:10px;"></i>${src.label}s
                    </div>`;

            items.forEach(item => {
                const highlightedTitle    = highlight(item.title,    query);
                const highlightedSubtitle = highlight(item.subtitle, query);
                html += `
                    <div class="gs-result-row" data-section="${src.section}"
                         style="display:flex;align-items:center;gap:12px;padding:9px 10px;
                                border-radius:8px;cursor:pointer;transition:background .15s;">
                        <div style="width:34px;height:34px;border-radius:9px;flex-shrink:0;
                                    background:${src.color}18;display:flex;align-items:center;justify-content:center;">
                            <i class="fas ${src.icon}" style="color:${src.color};font-size:13px;"></i>
                        </div>
                        <div style="min-width:0;flex:1;">
                            <div style="font-size:13px;font-weight:600;color:var(--text-primary,#1e293b);
                                        white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                                ${highlightedTitle}
                            </div>
                            <div style="font-size:11.5px;color:var(--text-secondary,#64748b);
                                        white-space:nowrap;overflow:hidden;text-overflow:ellipsis;margin-top:1px;">
                                ${highlightedSubtitle}
                            </div>
                        </div>
                        <div style="flex-shrink:0;font-size:10px;font-weight:600;padding:3px 8px;
                                    border-radius:20px;background:${src.color}15;color:${src.color};">
                            ${src.label}
                        </div>
                    </div>`;
            });
            html += `</div>`;
        });

        html += `<div style="padding:10px 16px 12px;display:flex;flex-wrap:wrap;gap:6px;border-top:1px solid var(--border-color,#e2e8f0);margin-top:6px;">`;
        Object.values(groups).forEach(group => {
            html += `
                <button onclick="jumpToSection('${group.src.section}')"
                        style="font-size:11.5px;padding:5px 12px;border-radius:20px;border:1px solid ${group.src.color}40;
                               background:${group.src.color}10;color:${group.src.color};cursor:pointer;font-weight:600;">
                    <i class="fas ${group.src.icon}" style="margin-right:4px;"></i>
                    View all in ${group.src.label}s
                </button>`;
        });
        html += `</div>`;

        dropdown.innerHTML = html;
        dropdown.style.display = 'block';

        dropdown.querySelectorAll('.gs-result-row').forEach(row => {
            row.addEventListener('mouseenter', () => row.style.background = 'var(--bg-tertiary,#f8fafc)');
            row.addEventListener('mouseleave', () => row.style.background = '');
            row.addEventListener('click', () => {
                jumpToSection(row.dataset.section);
                closeDropdown();
            });
        });
    }

    function jumpToSection(sectionId) {
        const btn = document.querySelector(`[onclick*="'${sectionId}'"]`);
        if (btn) btn.click();
        closeDropdown();
        document.querySelector('.content')?.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function closeDropdown() {
        document.getElementById('global-search-results').style.display = 'none';
    }

    function highlight(text, query) {
        if (!query.trim()) return escHtml(text);
        const escaped = escHtml(text);
        const re = new RegExp('(' + escRegex(query.trim()) + ')', 'gi');
        return escaped.replace(re, '<mark style="background:#fef08a;color:#713f12;border-radius:2px;padding:0 1px;">$1</mark>');
    }

    function escHtml(str) {
        return String(str)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;')
            .replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    function escRegex(str) {
        return str.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
    }

    let activeIdx = -1;

    function moveSelection(dir) {
        const rows = document.querySelectorAll('#global-search-results .gs-result-row');
        if (!rows.length) return;
        rows[activeIdx]?.style && (rows[activeIdx].style.background = '');
        activeIdx = Math.max(0, Math.min(rows.length - 1, activeIdx + dir));
        const active = rows[activeIdx];
        active.style.background = 'var(--bg-tertiary,#f8fafc)';
        active.scrollIntoView({ block: 'nearest' });
    }

    document.addEventListener('DOMContentLoaded', () => {
        setTimeout(buildIndex, 200);

        const input    = document.getElementById('global-search-input');
        const clearBtn = document.getElementById('search-clear');

        if (!input) return;

        let debounceTimer;
        input.addEventListener('input', () => {
            clearTimeout(debounceTimer);
            const q = input.value;
            clearBtn.style.display = q ? 'inline' : 'none';
            activeIdx = -1;
            debounceTimer = setTimeout(() => {
                renderDropdown(q);
                filterTables(q);
            }, 160);
        });

        input.addEventListener('keydown', e => {
            if (e.key === 'ArrowDown')  { e.preventDefault(); moveSelection(+1); }
            if (e.key === 'ArrowUp')    { e.preventDefault(); moveSelection(-1); }
            if (e.key === 'Enter') {
                const rows = document.querySelectorAll('#global-search-results .gs-result-row');
                if (activeIdx >= 0 && rows[activeIdx]) rows[activeIdx].click();
            }
            if (e.key === 'Escape') { clearGlobalSearch(); }
        });

        document.addEventListener('click', e => {
            if (!document.getElementById('search-wrapper')?.contains(e.target)) {
                closeDropdown();
            }
        });

        document.addEventListener('keydown', e => {
            if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
                e.preventDefault();
                input.focus();
                input.select();
            }
        });

        document.querySelectorAll('.nav-link').forEach(btn => {
            btn.addEventListener('click', () => setTimeout(buildIndex, 300));
        });
    });

    window.clearGlobalSearch = function () {
        const input = document.getElementById('global-search-input');
        if (input) { input.value = ''; input.focus(); }
        document.getElementById('search-clear').style.display = 'none';
        closeDropdown();
        resetTableFilters();
    };

})();
</script>
</body>
</html>