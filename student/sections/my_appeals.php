<!-- ==================== MY APPEALS SECTION ==================== -->
<div id="my-appeals" class="section">
    <div class="welcome-section">
        <h2 class="welcome-title">My Attendance Appeals</h2>
        <p class="welcome-subtitle">Track the status of your submitted appeals</p>
    </div>

    <?php
    // Re-fetch appeals (fresh result set)
    $stmt2 = $conn->prepare('SELECT aa.id, aa.attendance_date, aa.reason, aa.proof_note, aa.status, aa.reviewer_note, aa.reviewed_at, aa.created_at, s.subject_name, cs.section_name, CONCAT(rv.first_name," ",rv.last_name) AS reviewer_name FROM attendance_appeals aa JOIN class_sections cs ON aa.class_section_id=cs.id JOIN subjects s ON cs.subject_id=s.id LEFT JOIN users rv ON rv.id=aa.reviewed_by WHERE aa.student_id=? ORDER BY aa.created_at DESC');
    $stmt2->bind_param('i', $user_id);
    $stmt2->execute();
    $appeals_list = $stmt2->get_result();
    $appeals_rows = [];
    while ($r = $appeals_list->fetch_assoc()) $appeals_rows[] = $r;

    $pending_c  = count(array_filter($appeals_rows, fn($r) => $r['status']==='pending'));
    $approved_c = count(array_filter($appeals_rows, fn($r) => $r['status']==='approved'));
    $rejected_c = count(array_filter($appeals_rows, fn($r) => $r['status']==='rejected'));
    ?>

    <div class="stats-grid" style="margin-bottom:24px;">
        <div class="stat-card">
            <div class="stat-icon warning"><i class="fas fa-hourglass-half"></i></div>
            <div class="stat-number"><?= $pending_c ?></div>
            <div class="stat-label">Pending</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon success"><i class="fas fa-check-circle"></i></div>
            <div class="stat-number"><?= $approved_c ?></div>
            <div class="stat-label">Approved</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon danger"><i class="fas fa-times-circle"></i></div>
            <div class="stat-number"><?= $rejected_c ?></div>
            <div class="stat-label">Rejected</div>
        </div>
    </div>

    <?php if (empty($appeals_rows)): ?>
    <div class="card" style="text-align:center;padding:48px;">
        <i class="fas fa-folder-open" style="font-size:48px;color:#94a3b8;margin-bottom:16px;"></i>
        <h3 style="color:var(--text-primary);margin-bottom:8px;">No Appeals Filed Yet</h3>
        <p style="color:var(--text-secondary);">Go to <strong>File Appeal</strong> to dispute an attendance record.</p>
    </div>
    <?php else: ?>

    <?php foreach ($appeals_rows as $ap): ?>
    <?php
        $borderColor = $ap['status']==='approved' ? '#10b981' : ($ap['status']==='rejected' ? '#ef4444' : '#f59e0b');
        $badgeClass  = $ap['status']==='approved' ? 'badge-success' : ($ap['status']==='rejected' ? 'badge-danger' : 'badge-warning');
        $icon        = $ap['status']==='approved' ? 'fa-check' : ($ap['status']==='rejected' ? 'fa-times' : 'fa-hourglass-half');
    ?>
    <div class="card" style="margin-bottom:16px;border-left:4px solid <?= $borderColor ?>;">
        <div style="display:flex;justify-content:space-between;align-items:start;margin-bottom:12px;flex-wrap:wrap;gap:8px;">
            <div>
                <div style="font-weight:700;font-size:15px;"><?= htmlspecialchars($ap['subject_name']) ?> — Section <?= htmlspecialchars($ap['section_name']) ?></div>
                <div style="font-size:12px;color:var(--text-secondary);margin-top:2px;">
                    <i class="fas fa-calendar"></i> <?= date('F d, Y', strtotime($ap['attendance_date'])) ?>
                    &nbsp;·&nbsp; Filed <?= date('M d, Y', strtotime($ap['created_at'])) ?>
                </div>
            </div>
            <span class="badge <?= $badgeClass ?>">
                <i class="fas <?= $icon ?>"></i> <?= ucfirst($ap['status']) ?>
            </span>
        </div>

        <div style="background:var(--bg-secondary,#f8fafc);border-radius:8px;padding:12px;margin-bottom:10px;font-size:13px;color:var(--text-primary);">
            <strong>Your reason:</strong><br><?= nl2br(htmlspecialchars($ap['reason'])) ?>
        </div>

        <?php if (!empty($ap['proof_note'])): ?>
        <div style="background:var(--bg-secondary,#f8fafc);border-radius:8px;padding:12px;margin-bottom:10px;font-size:13px;color:var(--text-secondary);">
            <strong>Evidence noted:</strong> <?= htmlspecialchars($ap['proof_note']) ?>
        </div>
        <?php endif; ?>

        <?php if (!empty($ap['reviewer_note'])): ?>
        <div style="background:<?= $ap['status']==='approved' ? '#d1fae5' : '#fee2e2' ?>;border-radius:8px;padding:12px;font-size:13px;">
            <strong><?= $ap['status']==='approved' ? '✅' : '❌' ?> Teacher\'s Response (<?= htmlspecialchars($ap['reviewer_name'] ?? 'Teacher') ?>):</strong><br>
            <?= nl2br(htmlspecialchars($ap['reviewer_note'])) ?>
            <?php if ($ap['reviewed_at']): ?>
            <div style="margin-top:6px;font-size:11px;opacity:.7;">Reviewed on <?= date('M d, Y h:i A', strtotime($ap['reviewed_at'])) ?></div>
            <?php endif; ?>
        </div>
        <?php elseif ($ap['status'] === 'pending'): ?>
        <div style="font-size:12px;color:#f59e0b;margin-top:8px;"><i class="fas fa-clock"></i> Awaiting teacher review...</div>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>
</div>
