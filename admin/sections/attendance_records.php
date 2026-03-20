<?php
// Fetch all classes for filter dropdown
$classes_for_filter = [];
$res = $conn->query('SELECT cs.id, s.subject_name, cs.section_name FROM class_sections cs JOIN subjects s ON cs.subject_id=s.id ORDER BY s.subject_name, cs.section_name');
while ($r = $res->fetch_assoc()) $classes_for_filter[] = $r;

// Fetch attendance records with filters
$filter_class = isset($_GET['filter_class']) ? (int)$_GET['filter_class'] : 0;
$filter_from  = $_GET['filter_from'] ?? '';
$filter_to    = $_GET['filter_to']   ?? '';

$where = ['1=1'];
$params = [];
$types  = '';
if ($filter_class) { $where[] = 'ar.class_section_id = ?'; $params[] = $filter_class; $types .= 'i'; }
if ($filter_from)  { $where[] = 'ar.attendance_date >= ?'; $params[] = $filter_from;  $types .= 's'; }
if ($filter_to)    { $where[] = 'ar.attendance_date <= ?'; $params[] = $filter_to;    $types .= 's'; }

$sql = 'SELECT ar.id, ar.attendance_date, ar.status, ar.check_in_time, ar.remarks,
               CONCAT(u.first_name," ",u.last_name) AS student_name, u.id_number,
               s.subject_name, cs.section_name,
               CONCAT(t.first_name," ",t.last_name) AS teacher_name
        FROM attendance_records ar
        JOIN users u  ON ar.student_id=u.id
        JOIN class_sections cs ON ar.class_section_id=cs.id
        JOIN subjects s ON cs.subject_id=s.id
        JOIN users t  ON cs.teacher_id=t.id
        WHERE ' . implode(' AND ', $where) . '
        ORDER BY ar.attendance_date DESC, u.first_name LIMIT 500';

$stmt = $conn->prepare($sql);
if (!empty($params)) { $stmt->bind_param($types, ...$params); }
$stmt->execute();
$att_records = $stmt->get_result();
?>
<!-- ==================== ATTENDANCE RECORDS SECTION ==================== -->
<div id="attendance-records" class="section">
    <div class="welcome-section">
        <h2 class="welcome-title">Attendance Records</h2>
        <p class="welcome-subtitle">View and filter all attendance records school-wide</p>
    </div>

    <div class="card" style="margin-bottom:24px;">
        <div class="section-title"><i class="fas fa-filter"></i> Filter Records</div>
        <form method="GET" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;align-items:flex-end;">
            <input type="hidden" name="section" value="attendance-records">
            <div class="form-group">
                <label class="form-label">Class</label>
                <select name="filter_class" class="form-input">
                    <option value="">All Classes</option>
                    <?php foreach ($classes_for_filter as $c): ?>
                    <option value="<?= $c['id'] ?>" <?= $filter_class==$c['id']?'selected':'' ?>>
                        <?= htmlspecialchars($c['subject_name'].' — '.$c['section_name']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">From Date</label>
                <input type="date" name="filter_from" class="form-input" value="<?= htmlspecialchars($filter_from) ?>">
            </div>
            <div class="form-group">
                <label class="form-label">To Date</label>
                <input type="date" name="filter_to" class="form-input" value="<?= htmlspecialchars($filter_to) ?>">
            </div>
            <div class="form-group" style="display:flex;gap:8px;align-items:flex-end;">
                <button type="submit" class="btn btn-primary">Filter</button>
                <a href="admin-dashboard.php?section=attendance-records" class="btn btn-secondary">Reset</a>
            </div>
        </form>
    </div>

    <div class="table-container">
        <table id="tbl-attendance">
            <thead>
                <tr><th>Date</th><th>Student</th><th>Subject</th><th>Teacher</th><th>Status</th><th>Check-in</th><th>Notes</th></tr>
            </thead>
            <tbody>
            <?php $count=0; while ($row = $att_records->fetch_assoc()): $count++; ?>
            <tr>
                <td><?= date('M d, Y', strtotime($row['attendance_date'])) ?></td>
                <td>
                    <div style="font-weight:500;"><?= htmlspecialchars($row['student_name']) ?></div>
                    <div style="font-size:11px;color:var(--text-secondary);"><?= htmlspecialchars($row['id_number']) ?></div>
                </td>
                <td><?= htmlspecialchars($row['subject_name']) ?><br><small style="color:var(--text-secondary);"><?= htmlspecialchars($row['section_name']) ?></small></td>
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
                <td><?= $row['check_in_time'] ? date('h:i A', strtotime($row['check_in_time'])) : '—' ?></td>
                <td style="font-size:12px;"><?= htmlspecialchars($row['remarks'] ?? '—') ?></td>
            </tr>
            <?php endwhile; ?>
            <?php if ($count === 0): ?>
            <tr><td colspan="7" style="text-align:center;padding:32px;color:var(--text-secondary);">No records found.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
