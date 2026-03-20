<?php
$admin_id = (int)$_SESSION['user_id'];
$stmt = $conn->prepare('SELECT * FROM users WHERE id=?');
$stmt->bind_param('i', $admin_id); $stmt->execute();
$admin_user = $stmt->get_result()->fetch_assoc();
?>
<div id="profile" class="section">
    <div class="welcome-section">
        <h2 class="welcome-title">Admin Profile</h2>
        <p class="welcome-subtitle">Your account information</p>
    </div>

    <?php if (!empty($profile_msg)): ?>
    <div style="background:#d1fae5;color:#065f46;border:1px solid #6ee7b7;padding:14px 18px;border-radius:10px;margin-bottom:20px;font-weight:500;">
        <i class="fas fa-check-circle"></i> <?= $profile_msg ?>
    </div>
    <?php endif; ?>
    <?php if (!empty($profile_err)): ?>
    <div style="background:#fee2e2;color:#991b1b;border:1px solid #fca5a5;padding:14px 18px;border-radius:10px;margin-bottom:20px;font-weight:500;">
        <i class="fas fa-exclamation-circle"></i> <?= $profile_err ?>
    </div>
    <?php endif; ?>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:24px;max-width:900px;">
        <div class="card">
            <div style="text-align:center;margin-bottom:24px;">
                <div style="width:80px;height:80px;border-radius:50%;background:linear-gradient(135deg,var(--primary-color),var(--secondary-color));display:flex;align-items:center;justify-content:center;color:white;font-size:32px;font-weight:700;margin:0 auto 12px;">
                    <?= strtoupper(substr($admin_user['first_name'],0,1).substr($admin_user['last_name'],0,1)) ?>
                </div>
                <div style="font-size:18px;font-weight:700;color:var(--text-primary);"><?= htmlspecialchars($admin_user['first_name'].' '.$admin_user['last_name']) ?></div>
                <div style="font-size:13px;color:var(--text-secondary);">Administrator</div>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
                <div class="form-group"><label class="form-label">First Name</label><input type="text" class="form-input" value="<?= htmlspecialchars($admin_user['first_name']) ?>" disabled style="width:100%;"></div>
                <div class="form-group"><label class="form-label">Last Name</label><input type="text" class="form-input" value="<?= htmlspecialchars($admin_user['last_name']) ?>" disabled style="width:100%;"></div>
                <div class="form-group"><label class="form-label">Email</label><input type="text" class="form-input" value="<?= htmlspecialchars($admin_user['email']) ?>" disabled style="width:100%;"></div>
                <div class="form-group"><label class="form-label">ID Number</label><input type="text" class="form-input" value="<?= htmlspecialchars($admin_user['id_number']) ?>" disabled style="width:100%;"></div>
            </div>
        </div>

        <div class="card">
            <div class="section-title"><i class="fas fa-lock"></i> Change Password</div>
            <form method="POST">
                <?php csrf_input_field(); ?>
                <input type="hidden" name="change_password" value="1">
                <div class="form-group" style="margin-bottom:14px;">
                    <label class="form-label">Current Password</label>
                    <input type="password" name="current_password" class="form-input" required style="width:100%;">
                </div>
                <div class="form-group" style="margin-bottom:14px;">
                    <label class="form-label">New Password</label>
                    <input type="password" name="new_password" class="form-input" minlength="6" required style="width:100%;">
                </div>
                <div class="form-group" style="margin-bottom:20px;">
                    <label class="form-label">Confirm New Password</label>
                    <input type="password" name="confirm_password" class="form-input" minlength="6" required style="width:100%;">
                </div>
                <button type="submit" class="btn btn-primary" style="width:100%;"><i class="fas fa-save"></i> Update Password</button>
            </form>
        </div>
    </div>
</div>
