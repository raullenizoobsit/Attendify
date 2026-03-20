<!-- ==================== PROFILE SECTION ==================== -->
<div id="profile" class="section">
    <div class="welcome-section">
        <h2 class="welcome-title">My Profile</h2>
        <p class="welcome-subtitle">Manage your personal information</p>
    </div>

    <div class="profile-container">
        <div class="profile-card">
            <div class="profile-avatar-large"><?php echo strtoupper(substr($user['first_name'],0,1) . substr($user['last_name'],0,1)); ?></div>
            <div class="profile-name"><?php echo htmlspecialchars($user['first_name']) . ' ' . htmlspecialchars($user['last_name']); ?></div>
            <div class="profile-role">Student</div>

            <div class="profile-info-grid">
                <div class="profile-info-item">
                    <span class="profile-info-label">Student ID</span>
                    <span class="profile-info-value"><?php echo htmlspecialchars($user['id_number']); ?></span>
                </div>
                <div class="profile-info-item">
                    <span class="profile-info-label">Email</span>
                    <span class="profile-info-value"><?php echo htmlspecialchars($user['email']); ?></span>
                </div>
                <div class="profile-info-item">
                    <span class="profile-info-label">Class</span>
                    <span class="profile-info-value"><?php echo htmlspecialchars($user['year_level'] . " - " . $user['section']); ?></span>
                </div>
                <div class="profile-info-item">
                    <span class="profile-info-label">Enrollment Date</span>
                    <span class="profile-info-value"><?php echo date("F d, Y", strtotime($user['created_at'])); ?></span>
                </div>
            </div>
        </div>

        <div class="card" style="margin-top:20px;max-width:600px;">
            <div class="section-title"><i class="fas fa-lock"></i> Change Password</div>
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
            <form method="POST">
                <?php csrf_input_field(); ?>
                <input type="hidden" name="change_password" value="1">
                <div class="form-group" style="margin-bottom:14px;"><label class="form-label">Current Password</label><input type="password" name="current_password" class="form-input" required style="width:100%;"></div>
                <div class="form-group" style="margin-bottom:14px;"><label class="form-label">New Password (min 6 chars)</label><input type="password" name="new_password" class="form-input" minlength="6" required style="width:100%;"></div>
                <div class="form-group" style="margin-bottom:20px;"><label class="form-label">Confirm New Password</label><input type="password" name="confirm_password" class="form-input" minlength="6" required style="width:100%;"></div>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Update Password</button>
            </form>
        </div>
    </div>
</div>
