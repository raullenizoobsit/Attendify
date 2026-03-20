<?php
// Real stats for admin dashboard
$total_students = (int)($conn->query('SELECT COUNT(*) AS c FROM users WHERE role="student" AND is_active=1')->fetch_assoc()['c'] ?? 0);
$total_teachers = (int)($conn->query('SELECT COUNT(*) AS c FROM users WHERE role="teacher" AND is_active=1')->fetch_assoc()['c'] ?? 0);
$total_classes  = (int)($conn->query('SELECT COUNT(*) AS c FROM class_sections WHERE is_active=1')->fetch_assoc()['c'] ?? 0);
$total_subjects = (int)($conn->query('SELECT COUNT(*) AS c FROM subjects')->fetch_assoc()['c'] ?? 0);
$pending_att_appeals = (int)($conn->query('SELECT COUNT(*) AS c FROM attendance_appeals WHERE status="pending"')->fetch_assoc()['c'] ?? 0);

$att_today  = $conn->query('SELECT COUNT(*) AS c FROM attendance_records WHERE attendance_date=CURDATE()')->fetch_assoc()['c'] ?? 0;
$pres_today = $conn->query('SELECT COUNT(*) AS c FROM attendance_records WHERE attendance_date=CURDATE() AND status="present"')->fetch_assoc()['c'] ?? 0;
$att_rate   = $att_today > 0 ? round($pres_today / $att_today * 100, 1) : 0;

// Recent attendance
$recent_att = $conn->query('SELECT CONCAT(u.first_name," ",u.last_name) AS student, s.subject_name, CONCAT(t.first_name," ",t.last_name) AS teacher, ar.attendance_date, ar.status FROM attendance_records ar JOIN users u ON ar.student_id=u.id JOIN class_sections cs ON ar.class_section_id=cs.id JOIN subjects s ON cs.subject_id=s.id JOIN users t ON cs.teacher_id=t.id ORDER BY ar.attendance_date DESC, ar.marked_at DESC LIMIT 10');
?>
<!-- ==================== ADMIN DASHBOARD SECTION ==================== -->
<div id="dashboard" class="section active">
    <div class="welcome-section">
        <h2 class="welcome-title">Welcome back, Administrator! 👋</h2>
        <p class="welcome-subtitle">Today is <span id="current-date"></span> — System overview</p>
    </div>

    <div class="quick-actions">
        <button class="action-btn" onclick="switchSection('manage-students',event)"><i class="fas fa-users"></i> Manage Students</button>
        <button class="action-btn" onclick="switchSection('manage-teachers',event)"><i class="fas fa-chalkboard-user"></i> Manage Teachers</button>
        <button class="action-btn" onclick="switchSection('classes',event)"><i class="fas fa-book"></i> Classes</button>
        <button class="action-btn" onclick="switchSection('appeals',event)"><i class="fas fa-flag"></i> View Appeals</button>
    </div>

    <div class="stats-grid">
        <div class="stat-card"><div class="stat-icon primary"><i class="fas fa-users"></i></div><div class="stat-number"><?= $total_students ?></div><div class="stat-label">Total Students</div></div>
        <div class="stat-card"><div class="stat-icon info"><i class="fas fa-chalkboard-user"></i></div><div class="stat-number"><?= $total_teachers ?></div><div class="stat-label">Total Teachers</div></div>
        <div class="stat-card"><div class="stat-icon secondary"><i class="fas fa-book"></i></div><div class="stat-number"><?= $total_classes ?></div><div class="stat-label">Active Classes</div></div>
        <div class="stat-card"><div class="stat-icon success"><i class="fas fa-chart-pie"></i></div><div class="stat-number"><?= $att_rate ?>%</div><div class="stat-label">Today's Attendance Rate</div></div>
        <div class="stat-card"><div class="stat-icon warning"><i class="fas fa-flag"></i></div><div class="stat-number"><?= $pending_att_appeals ?></div><div class="stat-label">Pending Appeals</div></div>
    </div>

    <div class="section-title"><i class="fas fa-history"></i> Recent Attendance Activity</div>
    <div class="table-container">
        <table>
            <thead><tr><th>Student</th><th>Subject</th><th>Teacher</th><th>Date</th><th>Status</th></tr></thead>
            <tbody>
            <?php while ($row = $recent_att->fetch_assoc()): ?>
            <tr>
                <td><?= htmlspecialchars($row['student']) ?></td>
                <td><?= htmlspecialchars($row['subject_name']) ?></td>
                <td><?= htmlspecialchars($row['teacher']) ?></td>
                <td><?= date('M d, Y', strtotime($row['attendance_date'])) ?></td>
                <td>
                    <?php if ($row['status']==='present'): ?><span class="badge badge-success"><i class="fas fa-check"></i> Present</span>
                    <?php elseif ($row['status']==='late'): ?><span class="badge badge-warning"><i class="fas fa-clock"></i> Late</span>
                    <?php elseif ($row['status']==='absent'): ?><span class="badge badge-danger"><i class="fas fa-times"></i> Absent</span>
                    <?php else: ?><span class="badge badge-secondary">Excused</span><?php endif; ?>
                </td>
            </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>
