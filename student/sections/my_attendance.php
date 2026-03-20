<!-- ==================== MY ATTENDANCE SECTION ==================== -->
<div id="my-attendance" class="section">
    <div class="welcome-section">
        <h2 class="welcome-title">My Attendance</h2>
        <p class="welcome-subtitle">Current attendance statistics and subject breakdown</p>
    </div>

    <div class="stats-grid">
        <div class="stat-card"><div class="stat-icon primary"><i class="fas fa-book"></i></div><div class="stat-number"><?= $total_classes ?></div><div class="stat-label">Total Classes</div></div>
        <div class="stat-card"><div class="stat-icon success"><i class="fas fa-check-circle"></i></div><div class="stat-number"><?= $present ?></div><div class="stat-label">Present</div></div>
        <div class="stat-card"><div class="stat-icon danger"><i class="fas fa-times-circle"></i></div><div class="stat-number"><?= $absent ?></div><div class="stat-label">Absent</div></div>
        <div class="stat-card"><div class="stat-icon warning"><i class="fas fa-clock"></i></div><div class="stat-number"><?= $late ?></div><div class="stat-label">Late</div></div>
        <div class="stat-card"><div class="stat-icon secondary"><i class="fas fa-chart-pie"></i></div><div class="stat-number"><?= $attendance_pct ?>%</div><div class="stat-label">Attendance %</div></div>
    </div>

    <div class="section-title"><i class="fas fa-list"></i> Attendance by Subject</div>
    <div class="table-container">
        <table>
            <thead><tr><th>Subject</th><th>Total</th><th>Present</th><th>Absent</th><th>Late</th><th>Rate</th></tr></thead>
            <tbody>
            <?php
            // Re-query to avoid result pointer exhaustion
            $stmt_sa = $conn->prepare('SELECT s.subject_name, COUNT(ar.id) AS total, SUM(ar.status="present") AS present, SUM(ar.status="absent") AS absent, SUM(ar.status="late") AS late FROM attendance_records ar JOIN class_sections cs ON ar.class_section_id=cs.id JOIN subjects s ON cs.subject_id=s.id WHERE ar.student_id=? GROUP BY s.id,s.subject_name');
            $stmt_sa->bind_param('i', $user_id); $stmt_sa->execute();
            $sa_result = $stmt_sa->get_result();
            $sa_count = 0;
            while ($row = $sa_result->fetch_assoc()):
                $sa_count++;
                $tot = $row['total'];
                $pres = $row['present'];
                $pct2 = $tot > 0 ? round(($pres/$tot)*100) : 0;
                $bc = $pct2>=80?'badge-success':($pct2>=70?'badge-warning':'badge-danger');
            ?>
            <tr>
                <td><?= htmlspecialchars($row['subject_name']) ?></td>
                <td><?= $tot ?></td><td><?= $row['present'] ?></td><td><?= $row['absent'] ?></td><td><?= $row['late'] ?></td>
                <td><span class="badge <?= $bc ?>"><?= $pct2 ?>%</span></td>
            </tr>
            <?php endwhile; ?>
            <?php if ($sa_count === 0): ?>
            <tr><td colspan="6" style="text-align:center;padding:20px;color:var(--text-secondary);">No attendance records yet.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
