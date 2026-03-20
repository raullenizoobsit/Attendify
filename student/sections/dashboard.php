<!-- ==================== DASHBOARD SECTION ==================== -->
<div id="dashboard" class="section active">
    <div class="welcome-section">
        <h2 class="welcome-title">Welcome back, <?= htmlspecialchars($full_name) ?>! 👋</h2>
        <p class="welcome-subtitle">Today is <span id="current-date"></span></p>
    </div>

    <div class="stats-grid">
        <div class="stat-card"><div class="stat-icon primary"><i class="fas fa-book"></i></div><div class="stat-number"><?= $total_classes ?></div><div class="stat-label">Total Classes</div></div>
        <div class="stat-card"><div class="stat-icon success"><i class="fas fa-check-circle"></i></div><div class="stat-number"><?= $present ?></div><div class="stat-label">Present</div></div>
        <div class="stat-card"><div class="stat-icon danger"><i class="fas fa-times-circle"></i></div><div class="stat-number"><?= $absent ?></div><div class="stat-label">Absent</div></div>
        <div class="stat-card"><div class="stat-icon warning"><i class="fas fa-clock"></i></div><div class="stat-number"><?= $late ?></div><div class="stat-label">Late</div></div>
        <div class="stat-card"><div class="stat-icon secondary"><i class="fas fa-chart-pie"></i></div><div class="stat-number"><?= $attendance_pct ?>%</div><div class="stat-label">Attendance %</div></div>
    </div>

    <div class="section-title"><i class="fas fa-table"></i> Recent Attendance</div>
    <div class="table-container">
        <table>
            <thead><tr><th>Date</th><th>Subject</th><th>Teacher</th><th>Status</th><th>Time</th></tr></thead>
            <tbody>
            <?php
            $stmt_ra = $conn->prepare('SELECT ar.attendance_date, ar.status, ar.check_in_time, s.subject_name, CONCAT(u.first_name," ",u.last_name) AS teacher FROM attendance_records ar JOIN class_sections cs ON ar.class_section_id=cs.id JOIN subjects s ON cs.subject_id=s.id JOIN users u ON cs.teacher_id=u.id WHERE ar.student_id=? ORDER BY ar.attendance_date DESC LIMIT 5');
            $stmt_ra->bind_param('i', $user_id); $stmt_ra->execute();
            $ra_result = $stmt_ra->get_result(); $ra_count = 0;
            while ($row = $ra_result->fetch_assoc()): $ra_count++;
            ?>
            <tr>
                <td><?= date('F d, Y', strtotime($row['attendance_date'])) ?></td>
                <td><?= htmlspecialchars($row['subject_name']) ?></td>
                <td><?= htmlspecialchars($row['teacher']) ?></td>
                <td><?php
                    if ($row['status']==='present') echo '<span class="badge badge-success"><i class="fas fa-check"></i> Present</span>';
                    elseif ($row['status']==='late')    echo '<span class="badge badge-warning"><i class="fas fa-clock"></i> Late</span>';
                    elseif ($row['status']==='absent')  echo '<span class="badge badge-danger"><i class="fas fa-times"></i> Absent</span>';
                    else                               echo '<span class="badge badge-secondary">Excused</span>';
                ?></td>
                <td><?= $row['check_in_time'] ? date('h:i A', strtotime($row['check_in_time'])) : '—' ?></td>
            </tr>
            <?php endwhile; ?>
            <?php if ($ra_count===0): ?><tr><td colspan="5" style="text-align:center;">No records yet.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="section-title"><i class="fas fa-calendar-alt"></i> My Class Schedule</div>
    <div class="schedule-grid">
    <?php
    $stmt_sc = $conn->prepare('SELECT s.subject_name, cs.room, cs.schedule, CONCAT(u.first_name," ",u.last_name) AS teacher FROM class_sections cs JOIN subjects s ON cs.subject_id=s.id JOIN users u ON cs.teacher_id=u.id JOIN class_enrollments ce ON ce.class_section_id=cs.id WHERE ce.student_id=? AND ce.status="active" ORDER BY cs.schedule');
    $stmt_sc->bind_param('i', $user_id); $stmt_sc->execute();
    $sc_result = $stmt_sc->get_result(); $sc_count = 0;
    while ($row = $sc_result->fetch_assoc()): $sc_count++;
    ?>
    <div class="schedule-card">
        <div class="schedule-time"><i class="fas fa-clock"></i> <?= htmlspecialchars($row['schedule'] ?? 'TBA') ?></div>
        <div class="schedule-subject"><?= htmlspecialchars($row['subject_name']) ?></div>
        <div class="schedule-teacher"><i class="fas fa-chalkboard-user"></i> <?= htmlspecialchars($row['teacher']) ?></div>
        <div class="schedule-room"><i class="fas fa-door-open"></i> <?= htmlspecialchars($row['room'] ?? 'TBA') ?></div>
    </div>
    <?php endwhile; ?>
    <?php if ($sc_count===0): ?>
    <p style="color:var(--text-secondary);">No classes enrolled yet.</p>
    <?php endif; ?>
    </div>
</div>
