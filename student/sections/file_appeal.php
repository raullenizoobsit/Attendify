<!-- ==================== FILE APPEAL SECTION ==================== -->
<div id="file-appeal" class="section">
    <div class="welcome-section">
        <h2 class="welcome-title">File an Attendance Appeal</h2>
        <p class="welcome-subtitle">Dispute an attendance record you believe is incorrect</p>
    </div>

    <?php if (!empty($appeal_message)): ?>
    <div class="alert alert-success" style="background:#d1fae5;color:#065f46;border:1px solid #6ee7b7;padding:14px 18px;border-radius:10px;margin-bottom:20px;font-weight:500;">
        <i class="fas fa-check-circle"></i> <?= htmlspecialchars($appeal_message) ?>
    </div>
    <?php endif; ?>

    <?php if (!empty($appeal_error)): ?>
    <div class="alert alert-danger" style="background:#fee2e2;color:#991b1b;border:1px solid #fca5a5;padding:14px 18px;border-radius:10px;margin-bottom:20px;font-weight:500;">
        <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($appeal_error) ?>
    </div>
    <?php endif; ?>

    <?php $appealable = array_filter($eligible_rows, fn($r) => !$r['appeal_id']); ?>

    <?php if (empty($appealable)): ?>
    <div class="card" style="text-align:center;padding:48px;">
        <i class="fas fa-check-circle" style="font-size:48px;color:#10b981;margin-bottom:16px;"></i>
        <h3 style="color:var(--text-primary);margin-bottom:8px;">No Records to Appeal</h3>
        <p style="color:var(--text-secondary);">You have no absent or late records, or all have already been appealed.</p>
    </div>
    <?php else: ?>

    <div class="section-title">
        <i class="fas fa-exclamation-triangle" style="color:#f59e0b;"></i>
        Select a Record to Appeal (<?= count($appealable) ?> available)
    </div>

    <?php foreach ($appealable as $rec): ?>
    <div class="card" style="margin-bottom:20px;border-left:4px solid <?= $rec['status']==='absent'?'#ef4444':'#f59e0b' ?>;">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:16px;flex-wrap:wrap;gap:12px;">
            <div>
                <div style="font-size:16px;font-weight:700;color:var(--text-primary);margin-bottom:4px;">
                    <?= htmlspecialchars($rec['subject_name']) ?> — Section <?= htmlspecialchars($rec['section_name']) ?>
                </div>
                <div style="font-size:13px;color:var(--text-secondary);">
                    <i class="fas fa-calendar"></i> <?= date('F d, Y', strtotime($rec['attendance_date'])) ?> &nbsp;
                    <i class="fas fa-chalkboard-user"></i> <?= htmlspecialchars($rec['teacher_name']) ?>
                </div>
            </div>
            <span class="badge <?= $rec['status']==='absent' ? 'badge-danger' : 'badge-warning' ?>">
                <i class="fas <?= $rec['status']==='absent' ? 'fa-times' : 'fa-clock' ?>"></i>
                <?= ucfirst($rec['status']) ?>
            </span>
        </div>

        <form method="POST">
            <?php csrf_input_field(); ?>
            <input type="hidden" name="file_appeal" value="1">
            <input type="hidden" name="attendance_date" value="<?= htmlspecialchars($rec['attendance_date']) ?>">
            <input type="hidden" name="class_section_id" value="<?= (int)$rec['class_section_id'] ?>">

            <div class="form-group" style="margin-bottom:14px;">
                <label class="form-label">Reason for Appeal <span style="color:#ef4444;">*</span></label>
                <textarea name="reason" class="form-input" rows="3" required minlength="10"
                    placeholder="Explain why this attendance record is incorrect. Be specific — include details about where you were, any witnesses, or circumstances."
                    style="resize:vertical;width:100%;"></textarea>
                <small style="color:var(--text-secondary);">Minimum 10 characters.</small>
            </div>

            <div class="form-group" style="margin-bottom:16px;">
                <label class="form-label">Supporting Evidence <span style="color:var(--text-secondary);font-weight:400;">(optional)</span></label>
                <textarea name="proof_note" class="form-input" rows="2"
                    placeholder="Describe any evidence you have: a classmate witness, receipt, medical note, screenshot, etc."
                    style="resize:vertical;width:100%;"></textarea>
            </div>

            <button type="submit" class="btn btn-primary" style="width:auto;padding:10px 24px;">
                <i class="fas fa-paper-plane"></i> Submit Appeal
            </button>
        </form>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>
</div>
