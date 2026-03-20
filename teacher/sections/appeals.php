<!-- ==================== APPEALS SECTION ==================== -->
<div id="appeals" class="section">
    <div class="welcome-section">
        <h2 class="welcome-title">Attendance Appeals</h2>
        <p class="welcome-subtitle">Review and respond to student attendance dispute requests</p>
    </div>

    <?php if (!empty($review_msg)): ?>
    <div style="background:#d1fae5;color:#065f46;border:1px solid #6ee7b7;padding:14px 18px;border-radius:10px;margin-bottom:20px;font-weight:500;">
        <i class="fas fa-check-circle"></i> <?= htmlspecialchars($review_msg) ?>
    </div>
    <?php endif; ?>
    <?php if (!empty($review_error)): ?>
    <div style="background:#fee2e2;color:#991b1b;border:1px solid #fca5a5;padding:14px 18px;border-radius:10px;margin-bottom:20px;font-weight:500;">
        <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($review_error) ?>
    </div>
    <?php endif; ?>

    <!-- PENDING APPEALS -->
    <?php if (!empty($appeals_rows)): ?>
    <div class="section-title"><i class="fas fa-hourglass-half" style="color:#f59e0b;"></i> Pending Appeals (<?= count($appeals_rows) ?>)</div>

    <?php foreach ($appeals_rows as $ap): ?>
    <div class="card" style="margin-bottom:20px;border-left:4px solid #f59e0b;">
        <div style="display:flex;justify-content:space-between;align-items:start;flex-wrap:wrap;gap:12px;margin-bottom:16px;">
            <div>
                <div style="font-size:16px;font-weight:700;color:var(--text-primary);">
                    <?= htmlspecialchars($ap['first_name'].' '.$ap['last_name']) ?>
                    <span style="font-size:13px;font-weight:400;color:var(--text-secondary);">(<?= htmlspecialchars($ap['id_number']) ?>)</span>
                </div>
                <div style="font-size:13px;color:var(--text-secondary);margin-top:4px;">
                    <i class="fas fa-book"></i> <?= htmlspecialchars($ap['subject_name']) ?> — Section <?= htmlspecialchars($ap['section_name']) ?>
                    &nbsp;·&nbsp;
                    <i class="fas fa-calendar"></i> <?= date('F d, Y', strtotime($ap['attendance_date'])) ?>
                    &nbsp;·&nbsp;
                    <i class="fas fa-clock"></i> Filed <?= date('M d, Y h:i A', strtotime($ap['created_at'])) ?>
                </div>
            </div>
            <span class="badge badge-warning"><i class="fas fa-hourglass-half"></i> Pending</span>
        </div>

        <div style="background:var(--bg-secondary,#f8fafc);border-radius:8px;padding:12px;margin-bottom:12px;font-size:13px;">
            <strong><i class="fas fa-comment"></i> Student\'s Reason:</strong><br>
            <span style="color:var(--text-primary);"><?= nl2br(htmlspecialchars($ap['reason'])) ?></span>
        </div>

        <?php if (!empty($ap['proof_note'])): ?>
        <div style="background:#fef3c7;border-radius:8px;padding:12px;margin-bottom:12px;font-size:13px;">
            <strong><i class="fas fa-paperclip"></i> Supporting Evidence:</strong><br>
            <?= nl2br(htmlspecialchars($ap['proof_note'])) ?>
        </div>
        <?php endif; ?>

        <form method="POST" style="margin-top:4px;">
            <?php csrf_input_field(); ?>
            <input type="hidden" name="review_appeal" value="1">
            <input type="hidden" name="appeal_id" value="<?= (int)$ap['id'] ?>">
            <div class="form-group" style="margin-bottom:12px;">
                <label class="form-label">Response Note <span style="color:var(--text-secondary);font-weight:400;">(optional)</span></label>
                <textarea name="reviewer_note" class="form-input" rows="2"
                    placeholder="Leave a note explaining your decision..."
                    style="resize:vertical;width:100%;"></textarea>
            </div>
            <div style="display:flex;gap:12px;flex-wrap:wrap;">
                <button type="submit" name="decision" value="approved" class="btn btn-primary"
                    onclick="return confirm('Approve this appeal? The attendance will be changed to Present.')"
                    style="background:#10b981;">
                    <i class="fas fa-check"></i> Approve — Mark Present
                </button>
                <button type="submit" name="decision" value="rejected" class="btn"
                    onclick="return confirm('Reject this appeal?')"
                    style="background:#ef4444;color:white;padding:9px 18px;border-radius:8px;border:none;cursor:pointer;font-family:inherit;font-weight:600;font-size:13px;">
                    <i class="fas fa-times"></i> Reject
                </button>
            </div>
        </form>
    </div>
    <?php endforeach; ?>

    <?php else: ?>
    <div class="card" style="text-align:center;padding:48px;margin-bottom:24px;">
        <i class="fas fa-check-circle" style="font-size:48px;color:#10b981;margin-bottom:16px;"></i>
        <h3 style="color:var(--text-primary);margin-bottom:8px;">All Caught Up!</h3>
        <p style="color:var(--text-secondary);">No pending appeals to review.</p>
    </div>
    <?php endif; ?>

    <!-- ALL APPEALS HISTORY -->
    <?php $reviewed = array_filter($all_appeals_rows, fn($r) => $r['status'] !== 'pending'); ?>
    <?php if (!empty($reviewed)): ?>
    <div class="section-title" style="margin-top:32px;"><i class="fas fa-history"></i> Appeal History</div>
    <div class="table-container">
        <table>
            <thead>
                <tr><th>Student</th><th>Subject</th><th>Date</th><th>Status</th><th>Reviewed</th></tr>
            </thead>
            <tbody>
            <?php foreach ($reviewed as $ap): ?>
            <tr>
                <td><?= htmlspecialchars($ap['first_name'].' '.$ap['last_name']) ?></td>
                <td><?= htmlspecialchars($ap['subject_name']) ?></td>
                <td><?= date('M d, Y', strtotime($ap['attendance_date'])) ?></td>
                <td>
                    <?php if ($ap['status']==='approved'): ?>
                        <span class="badge badge-success"><i class="fas fa-check"></i> Approved</span>
                    <?php else: ?>
                        <span class="badge badge-danger"><i class="fas fa-times"></i> Rejected</span>
                    <?php endif; ?>
                </td>
                <td style="font-size:12px;color:var(--text-secondary);">
                    <?= $ap['reviewed_at'] ? date('M d, Y', strtotime($ap['reviewed_at'])) : '—' ?>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>
