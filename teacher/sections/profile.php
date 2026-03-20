<!-- ==================== PROFILE SECTION ==================== -->
<div id="profile" class="section">
    <div class="welcome-section">
        <h2 class="welcome-title">My Profile</h2>
        <p class="welcome-subtitle">Your account and teaching information</p>
    </div>
    <div class="card" style="max-width:640px;">
        <div style="text-align:center;margin-bottom:24px;">
            <div class="teacher-avatar" style="width:90px;height:90px;font-size:36px;margin:0 auto 14px;">
                <?= strtoupper(substr($user['first_name'],0,1).substr($user['last_name'],0,1)) ?>
            </div>
            <div style="font-size:20px;font-weight:700;color:var(--text-primary);"><?= htmlspecialchars($user['first_name'].' '.$user['last_name']) ?></div>
            <div style="font-size:13px;color:var(--text-secondary);margin-top:4px;"><?= htmlspecialchars($user['department']) ?> · Teacher</div>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;border-top:1px solid var(--border-color);padding-top:20px;">
            <div class="form-group"><label class="form-label">First Name</label><input type="text" class="form-input" value="<?= htmlspecialchars($user['first_name']) ?>" disabled style="width:100%;"></div>
            <div class="form-group"><label class="form-label">Last Name</label><input type="text" class="form-input" value="<?= htmlspecialchars($user['last_name']) ?>" disabled style="width:100%;"></div>
            <div class="form-group"><label class="form-label">Email</label><input type="text" class="form-input" value="<?= htmlspecialchars($user['email']) ?>" disabled style="width:100%;"></div>
            <div class="form-group"><label class="form-label">Department</label><input type="text" class="form-input" value="<?= htmlspecialchars($user['department']) ?>" disabled style="width:100%;"></div>
            <div class="form-group"><label class="form-label">ID Number</label><input type="text" class="form-input" value="<?= htmlspecialchars($user['id_number']) ?>" disabled style="width:100%;"></div>
        </div>
        <div style="margin-top:20px;">
            <div class="section-title" style="font-size:14px;"><i class="fas fa-book"></i> My Classes (<?= count($all_classes) ?>)</div>
            <?php foreach ($all_classes as $c): ?>
            <div style="display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid var(--border-color);font-size:13px;">
                <span><?= htmlspecialchars($c['subject_name'].' — Section '.$c['section_name']) ?></span>
            </div>
            <?php endforeach; ?>
        </div>
    
        <div style="margin-top:24px;border-top:1px solid var(--border-color);padding-top:20px;">
            <div class="section-title" style="font-size:14px;"><i class="fas fa-lock"></i> Change Password</div>
            <?php if (!empty($profile_msg)): ?>
            <div style="background:#d1fae5;color:#065f46;border:1px solid #6ee7b7;padding:12px 16px;border-radius:8px;margin-bottom:14px;font-size:13px;font-weight:500;">
                <i class="fas fa-check-circle"></i> <?= $profile_msg ?>
            </div>
            <?php endif; ?>
            <?php if (!empty($profile_err)): ?>
            <div style="background:#fee2e2;color:#991b1b;border:1px solid #fca5a5;padding:12px 16px;border-radius:8px;margin-bottom:14px;font-size:13px;font-weight:500;">
                <i class="fas fa-exclamation-circle"></i> <?= $profile_err ?>
            </div>
            <?php endif; ?>
            <form method="POST" style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px;align-items:flex-end;">
                <?php csrf_input_field(); ?>
                <input type="hidden" name="change_password" value="1">
                <div class="form-group"><label class="form-label">Current Password</label><input type="password" name="current_password" class="form-input" required style="width:100%;"></div>
                <div class="form-group"><label class="form-label">New Password (min 6)</label><input type="password" name="new_password" class="form-input" minlength="6" required style="width:100%;"></div>
                <div class="form-group"><label class="form-label">Confirm New Password</label><input type="password" name="confirm_password" class="form-input" minlength="6" required style="width:100%;"></div>
                <div style="grid-column:1/-1;"><button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Update Password</button></div>
            </form>
        </div>
    </div>
</div>
