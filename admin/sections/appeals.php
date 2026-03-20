<?php
// Fetch all appeals for admin
$stmt = $conn->prepare('SELECT aa.id, aa.attendance_date, aa.reason, aa.proof_note, aa.status, aa.reviewer_note, aa.reviewed_at, aa.created_at, CONCAT(u.first_name," ",u.last_name) AS student_name, u.id_number, s.subject_name, cs.section_name, CONCAT(rv.first_name," ",rv.last_name) AS reviewer_name FROM attendance_appeals aa JOIN users u ON aa.student_id=u.id JOIN class_sections cs ON aa.class_section_id=cs.id JOIN subjects s ON cs.subject_id=s.id LEFT JOIN users rv ON rv.id=aa.reviewed_by ORDER BY aa.created_at DESC LIMIT 200');
$stmt->execute();
$admin_appeals = $stmt->get_result();
$admin_appeal_rows = [];
while ($r = $admin_appeals->fetch_assoc()) $admin_appeal_rows[] = $r;

$adm_pending  = count(array_filter($admin_appeal_rows, fn($r) => $r['status']==='pending'));
$adm_approved = count(array_filter($admin_appeal_rows, fn($r) => $r['status']==='approved'));
$adm_rejected = count(array_filter($admin_appeal_rows, fn($r) => $r['status']==='rejected'));

// Handle admin appeal override
$adm_msg = $adm_err = '';
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['admin_review_appeal'])) {
    $appeal_id    = (int)($_POST['appeal_id'] ?? 0);
    $decision     = $_POST['decision'] ?? '';
    $reviewer_note = trim($_POST['reviewer_note'] ?? '');
    if (!in_array($decision, ['approved','rejected'])) {
        $adm_err = 'Invalid decision.';
    } else {
        $upd = $conn->prepare('UPDATE attendance_appeals SET status=?, reviewed_by=?, reviewer_note=?, reviewed_at=NOW() WHERE id=?');
        $upd->bind_param('sisi', $decision, $_SESSION['user_id'], $reviewer_note, $appeal_id);
        $upd->execute();
        if ($decision==='approved') {
            $present = 'present';
            $att_upd = $conn->prepare('UPDATE attendance_records ar JOIN attendance_appeals aa ON ar.student_id=aa.student_id AND ar.class_section_id=aa.class_section_id AND ar.attendance_date=aa.attendance_date SET ar.status=? WHERE aa.id=?');
            $att_upd->bind_param('si', $present, $appeal_id);
            $att_upd->execute();
            $att_upd->close();
        }
        header('Location: admin-dashboard.php?section=appeals&msg=Appeal+'.$decision);
        exit();
    }
}
if (!empty($_GET['msg'])) $adm_msg = htmlspecialchars($_GET['msg']);
?>
<!-- ==================== ADMIN APPEALS SECTION ==================== -->
<div id="appeals" class="section">
    <div class="welcome-section">
        <h2 class="welcome-title">Attendance Appeals</h2>
        <p class="welcome-subtitle">School-wide view of all attendance appeal requests</p>
    </div>

    <?php if (!empty($adm_msg)): ?>
    <div style="background:#d1fae5;color:#065f46;border:1px solid #6ee7b7;padding:14px 18px;border-radius:10px;margin-bottom:20px;font-weight:500;">
        <i class="fas fa-check-circle"></i> <?= $adm_msg ?>
    </div>
    <?php endif; ?>

    <!-- Stats -->
    <div class="stats-grid" style="margin-bottom:24px;">
        <div class="stat-card"><div class="stat-icon warning"><i class="fas fa-hourglass-half"></i></div><div class="stat-number"><?= $adm_pending ?></div><div class="stat-label">Pending</div></div>
        <div class="stat-card"><div class="stat-icon success"><i class="fas fa-check-circle"></i></div><div class="stat-number"><?= $adm_approved ?></div><div class="stat-label">Approved</div></div>
        <div class="stat-card"><div class="stat-icon danger"><i class="fas fa-times-circle"></i></div><div class="stat-number"><?= $adm_rejected ?></div><div class="stat-label">Rejected</div></div>
        <div class="stat-card"><div class="stat-icon primary"><i class="fas fa-list"></i></div><div class="stat-number"><?= count($admin_appeal_rows) ?></div><div class="stat-label">Total</div></div>
    </div>

    <!-- Filter tabs -->
    <div style="display:flex;gap:8px;margin-bottom:20px;flex-wrap:wrap;">
        <button class="btn btn-primary" onclick="filterAppeals('all')" id="tab-all">All</button>
        <button class="btn btn-secondary" onclick="filterAppeals('pending')" id="tab-pending">⏳ Pending</button>
        <button class="btn btn-secondary" onclick="filterAppeals('approved')" id="tab-approved">✅ Approved</button>
        <button class="btn btn-secondary" onclick="filterAppeals('rejected')" id="tab-rejected">❌ Rejected</button>
    </div>

    <div class="table-container">
        <table id="appeals-table">
            <thead>
                <tr>
                    <th>#</th><th>Student</th><th>Subject / Section</th>
                    <th>Date</th><th>Reason</th><th>Status</th><th>Reviewer</th><th>Action</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($admin_appeal_rows as $ap): ?>
            <tr data-status="<?= $ap['status'] ?>">
                <td><?= $ap['id'] ?></td>
                <td>
                    <div style="font-weight:500;"><?= htmlspecialchars($ap['student_name']) ?></div>
                    <div style="font-size:11px;color:var(--text-secondary);"><?= htmlspecialchars($ap['id_number']) ?></div>
                </td>
                <td><?= htmlspecialchars($ap['subject_name']) ?><br><small><?= htmlspecialchars($ap['section_name']) ?></small></td>
                <td><?= date('M d, Y', strtotime($ap['attendance_date'])) ?></td>
                <td style="max-width:200px;font-size:12px;"><?= htmlspecialchars(substr($ap['reason'],0,80)) . (strlen($ap['reason'])>80?'…':'') ?></td>
                <td>
                    <?php if ($ap['status']==='approved'): ?>
                        <span class="badge badge-success"><i class="fas fa-check"></i> Approved</span>
                    <?php elseif ($ap['status']==='rejected'): ?>
                        <span class="badge badge-danger"><i class="fas fa-times"></i> Rejected</span>
                    <?php else: ?>
                        <span class="badge badge-warning"><i class="fas fa-hourglass-half"></i> Pending</span>
                    <?php endif; ?>
                </td>
                <td style="font-size:12px;"><?= htmlspecialchars($ap['reviewer_name'] ?? '—') ?></td>
                <td>
                    <button class="btn btn-secondary" style="width:auto;padding:5px 10px;font-size:12px;"
                        onclick="viewAppealDetail(<?= htmlspecialchars(json_encode($ap), ENT_QUOTES) ?>)">
                        View
                    </button>
                    <?php if ($ap['status']==='pending'): ?>
                    <button class="btn btn-primary" style="width:auto;padding:5px 10px;font-size:12px;margin-top:4px;"
                        onclick="openAdminReviewModal(<?= $ap['id'] ?>)">
                        Review
                    </button>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($admin_appeal_rows)): ?>
            <tr><td colspan="8" style="text-align:center;padding:32px;color:var(--text-secondary);">No appeals found.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Appeal Detail Modal -->
<div id="appealDetailModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:10000;align-items:center;justify-content:center;">
    <div style="background:var(--bg-primary,white);padding:28px;border-radius:14px;max-width:520px;width:95%;max-height:80vh;overflow-y:auto;box-shadow:0 20px 60px rgba(0,0,0,.3);">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;">
            <h3 style="font-size:16px;font-weight:700;">Appeal Detail</h3>
            <button onclick="document.getElementById('appealDetailModal').style.display='none'" style="background:none;border:none;font-size:20px;cursor:pointer;color:var(--text-secondary);">×</button>
        </div>
        <div id="appealDetailContent"></div>
    </div>
</div>

<!-- Admin Review Modal -->
<div id="adminReviewModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:10000;align-items:center;justify-content:center;">
    <div style="background:var(--bg-primary,white);padding:28px;border-radius:14px;max-width:460px;width:95%;box-shadow:0 20px 60px rgba(0,0,0,.3);">
        <h3 style="font-size:16px;font-weight:700;margin-bottom:16px;">Review Appeal</h3>
        <form method="POST">
            <?php csrf_input_field(); ?>
            <input type="hidden" name="admin_review_appeal" value="1">
            <input type="hidden" name="appeal_id" id="adminAppealId">
            <div class="form-group" style="margin-bottom:14px;">
                <label class="form-label">Decision</label>
                <select name="decision" class="form-input" style="width:100%;">
                    <option value="approved">✅ Approve — Change attendance to Present</option>
                    <option value="rejected">❌ Reject Appeal</option>
                </select>
            </div>
            <div class="form-group" style="margin-bottom:16px;">
                <label class="form-label">Response Note (optional)</label>
                <textarea name="reviewer_note" class="form-input" rows="3" style="width:100%;resize:vertical;" placeholder="Explain your decision..."></textarea>
            </div>
            <div style="display:flex;gap:10px;">
                <button type="submit" class="btn btn-primary">Submit Decision</button>
                <button type="button" onclick="document.getElementById('adminReviewModal').style.display='none'" class="btn btn-secondary">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
function filterAppeals(status) {
    document.querySelectorAll('#appeals-table tbody tr').forEach(row => {
        row.style.display = (status==='all' || row.dataset.status===status) ? '' : 'none';
    });
    document.querySelectorAll('[id^="tab-"]').forEach(b => b.className='btn btn-secondary');
    document.getElementById('tab-'+status).className='btn btn-primary';
}

function viewAppealDetail(ap) {
    const d = document.getElementById('appealDetailContent');
    const statusBadge = ap.status==='approved'
        ? '<span class="badge badge-success">✅ Approved</span>'
        : ap.status==='rejected'
        ? '<span class="badge badge-danger">❌ Rejected</span>'
        : '<span class="badge badge-warning">⏳ Pending</span>';
    d.innerHTML = `
        <table style="width:100%;margin-bottom:16px;font-size:13px;">
            <tr><td style="padding:5px 0;color:var(--text-secondary);width:120px;">Student</td><td><strong>${ap.student_name}</strong> (${ap.id_number})</td></tr>
            <tr><td style="padding:5px 0;color:var(--text-secondary);">Subject</td><td>${ap.subject_name} — ${ap.section_name}</td></tr>
            <tr><td style="padding:5px 0;color:var(--text-secondary);">Date</td><td>${ap.attendance_date}</td></tr>
            <tr><td style="padding:5px 0;color:var(--text-secondary);">Status</td><td>${statusBadge}</td></tr>
            <tr><td style="padding:5px 0;color:var(--text-secondary);">Filed</td><td>${ap.created_at}</td></tr>
        </table>
        <div style="background:#f8fafc;border-radius:8px;padding:12px;margin-bottom:12px;font-size:13px;">
            <strong>Reason:</strong><br>${ap.reason.replace(/\n/g,'<br>')}
        </div>
        ${ap.proof_note ? `<div style="background:#fef3c7;border-radius:8px;padding:12px;margin-bottom:12px;font-size:13px;"><strong>Evidence:</strong><br>${ap.proof_note}</div>` : ''}
        ${ap.reviewer_note ? `<div style="background:${ap.status==='approved'?'#d1fae5':'#fee2e2'};border-radius:8px;padding:12px;font-size:13px;"><strong>Response (${ap.reviewer_name||'Reviewer'}):</strong><br>${ap.reviewer_note}</div>` : ''}
    `;
    document.getElementById('appealDetailModal').style.display = 'flex';
}

function openAdminReviewModal(appealId) {
    document.getElementById('adminAppealId').value = appealId;
    document.getElementById('adminReviewModal').style.display = 'flex';
}
</script>
