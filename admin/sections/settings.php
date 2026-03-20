<?php
$settings_file = ROOT_PATH . '/config/settings.json';
$settings = [
    'system_name'    => 'Attendify',
    'academic_year'  => '2025-2026',
    'semester'       => '1st Semester',
    'late_threshold' => 15,
];
if (file_exists($settings_file)) {
    $saved = json_decode(file_get_contents($settings_file), true);
    if (is_array($saved)) $settings = array_merge($settings, $saved);
}

$settings_msg = $settings_err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_settings'])) {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $settings_err = 'Security check failed.';
    } else {
        $new = [
            'system_name'    => trim($_POST['system_name']    ?? 'Attendify'),
            'academic_year'  => trim($_POST['academic_year']  ?? '2025-2026'),
            'semester'       => $_POST['semester'] ?? '1st Semester',
            'late_threshold' => max(1, (int)($_POST['late_threshold'] ?? 15)),
        ];
        if (!in_array($new['semester'], ['1st Semester','2nd Semester','Summer'])) {
            $settings_err = 'Invalid semester selected.';
        } elseif (empty($new['system_name']) || empty($new['academic_year'])) {
            $settings_err = 'System name and academic year are required.';
        } else {
            if (file_put_contents($settings_file, json_encode($new, JSON_PRETTY_PRINT)) !== false) {
                $settings = $new;
                $settings_msg = 'Settings saved successfully.';
            } else {
                $settings_err = 'Could not write settings file. Check folder permissions.';
            }
        }
    }
}
?>
<div id="settings" class="section">
    <div class="welcome-section">
        <h2 class="welcome-title">System Settings</h2>
        <p class="welcome-subtitle">Configure system-wide preferences</p>
    </div>

    <?php if ($settings_msg): ?>
    <div style="background:#d1fae5;color:#065f46;border:1px solid #6ee7b7;padding:14px 18px;border-radius:10px;margin-bottom:20px;font-weight:500;">
        <i class="fas fa-check-circle"></i> <?= htmlspecialchars($settings_msg) ?>
    </div>
    <?php endif; ?>
    <?php if ($settings_err): ?>
    <div style="background:#fee2e2;color:#991b1b;border:1px solid #fca5a5;padding:14px 18px;border-radius:10px;margin-bottom:20px;font-weight:500;">
        <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($settings_err) ?>
    </div>
    <?php endif; ?>

    <div class="card" style="max-width:600px;">
        <div class="section-title"><i class="fas fa-cog"></i> General Settings</div>
        <form method="POST">
            <?php csrf_input_field(); ?>
            <input type="hidden" name="save_settings" value="1">
            <div class="form-group" style="margin-bottom:14px;">
                <label class="form-label">System Name</label>
                <input type="text" name="system_name" class="form-input" value="<?= htmlspecialchars($settings['system_name']) ?>" style="width:100%;" required>
            </div>
            <div class="form-group" style="margin-bottom:14px;">
                <label class="form-label">Academic Year</label>
                <input type="text" name="academic_year" class="form-input" value="<?= htmlspecialchars($settings['academic_year']) ?>" placeholder="e.g. 2025-2026" style="width:100%;" required>
            </div>
            <div class="form-group" style="margin-bottom:14px;">
                <label class="form-label">Current Semester</label>
                <select name="semester" class="form-input" style="width:100%;">
                    <?php foreach (['1st Semester','2nd Semester','Summer'] as $sem): ?>
                    <option value="<?= $sem ?>" <?= $settings['semester']===$sem?'selected':'' ?>><?= $sem ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group" style="margin-bottom:20px;">
                <label class="form-label">Late Threshold (minutes after class start)</label>
                <input type="number" name="late_threshold" class="form-input" value="<?= (int)$settings['late_threshold'] ?>" min="1" max="60" style="width:100%;">
            </div>
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Settings</button>
        </form>
    </div>

    <div class="card" style="max-width:600px;margin-top:24px;">
        <div class="section-title"><i class="fas fa-database"></i> Current Configuration</div>
        <table style="width:100%;font-size:14px;">
            <tr><td style="padding:8px 0;color:var(--text-secondary);width:180px;">System Name</td><td style="font-weight:500;"><?= htmlspecialchars($settings['system_name']) ?></td></tr>
            <tr><td style="padding:8px 0;color:var(--text-secondary);">Academic Year</td><td style="font-weight:500;"><?= htmlspecialchars($settings['academic_year']) ?></td></tr>
            <tr><td style="padding:8px 0;color:var(--text-secondary);">Semester</td><td style="font-weight:500;"><?= htmlspecialchars($settings['semester']) ?></td></tr>
            <tr><td style="padding:8px 0;color:var(--text-secondary);">Late Threshold</td><td style="font-weight:500;"><?= (int)$settings['late_threshold'] ?> minutes</td></tr>
        </table>
    </div>
</div>
