<!-- ==================== ATTENDANCE HISTORY SECTION ==================== -->
<div id="attendance-history" class="section">
    <div class="welcome-section">
        <h2 class="welcome-title">Attendance History</h2>
        <p class="welcome-subtitle">Complete record of your attendance</p>
    </div>

    <div class="card" style="margin-bottom:16px;">
        <input type="text" id="att-history-search" class="form-input" placeholder="Search by subject, teacher, or status..." oninput="filterAttHistory()" style="max-width:360px;">
    </div>

    <div class="table-container">
        <table id="att-history-table">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Subject</th>
                    <th>Teacher</th>
                    <th>Status</th>
                    <th>Check-In</th>
                    <th>Notes</th>
                </tr>
            </thead>
            <tbody>
                <?php
                // Re-query to avoid exhausted result pointer
                $stmt_ah = $conn->prepare('SELECT ar.attendance_date, s.subject_name, CONCAT(t.first_name," ",t.last_name) AS teacher_name, ar.status, ar.check_in_time, ar.remarks FROM attendance_records ar JOIN class_sections cs ON ar.class_section_id=cs.id JOIN subjects s ON cs.subject_id=s.id JOIN users t ON cs.teacher_id=t.id WHERE ar.student_id=? ORDER BY ar.attendance_date DESC');
                $stmt_ah->bind_param('i', $user_id); $stmt_ah->execute();
                $ah_result = $stmt_ah->get_result();
                $ah_count = 0;
                while ($row = $ah_result->fetch_assoc()):
                    $ah_count++;
                ?>
                <tr>
                    <td><?= date("M d, Y", strtotime($row['attendance_date'])) ?></td>
                    <td><?= htmlspecialchars($row['subject_name']) ?></td>
                    <td><?= htmlspecialchars($row['teacher_name']) ?></td>
                    <td>
                        <?php if ($row['status']==='present'): ?>
                            <span class="badge badge-success"><i class="fas fa-check"></i> Present</span>
                        <?php elseif ($row['status']==='late'): ?>
                            <span class="badge badge-warning"><i class="fas fa-clock"></i> Late</span>
                        <?php elseif ($row['status']==='absent'): ?>
                            <span class="badge badge-danger"><i class="fas fa-times"></i> Absent</span>
                        <?php else: ?>
                            <span class="badge badge-secondary">Excused</span>
                        <?php endif; ?>
                    </td>
                    <td><?= $row['check_in_time'] ? date("h:i A", strtotime($row['check_in_time'])) : "—" ?></td>
                    <td style="font-size:12px;"><?= htmlspecialchars($row['remarks'] ?? '—') ?></td>
                </tr>
                <?php endwhile; ?>
                <?php if ($ah_count === 0): ?>
                <tr><td colspan="6" style="text-align:center;padding:32px;color:var(--text-secondary);">No attendance records yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<script>
function filterAttHistory() {
    const q = document.getElementById('att-history-search').value.toLowerCase();
    document.querySelectorAll('#att-history-table tbody tr').forEach(row => {
        row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
}
</script>
