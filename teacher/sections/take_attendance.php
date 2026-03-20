<!-- ==================== TAKE ATTENDANCE SECTION ==================== -->
<div id="take-attendance" class="section">
    <div class="welcome-section">
        <h2 class="welcome-title">Take Attendance</h2>
        <p class="welcome-subtitle">Mark attendance for your students</p>
    </div>

    <div class="card" style="margin-bottom: 24px;">
        <div class="section-title"><i class="fas fa-clipboard-check"></i> Select Class &amp; Date</div>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px;margin-bottom:16px;">
            <div class="form-group">
                <label class="form-label">Attendance Date</label>
                <input type="date" id="attendance-date" class="form-input" value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>">
            </div>
        </div>
        <div class="section-title" style="font-size:14px;margin-bottom:10px;"><i class="fas fa-book"></i> Select Class</div>
        <div style="display:flex;flex-wrap:wrap;gap:10px;">
            <?php if (count($all_classes) > 0): ?>
                <?php foreach ($all_classes as $class): ?>
                <button class="btn btn-secondary" id="class-btn-<?= $class['id'] ?>"
                    onclick="loadClassStudents(<?= $class['id'] ?>, this)">
                    <i class="fas fa-chalkboard"></i> <?= htmlspecialchars($class['subject_name'].' - '.$class['section_name']) ?>
                </button>
                <?php endforeach; ?>
            <?php else: ?>
                <p style="color:var(--text-secondary);">No classes assigned.</p>
            <?php endif; ?>
        </div>
    </div>

    <div id="attendance-class-label" style="display:none;margin-bottom:12px;">
        <div class="section-title"><i class="fas fa-users"></i> <span id="attendance-class-name"></span></div>
        <div style="display:flex;gap:12px;margin-bottom:12px;flex-wrap:wrap;">
            <button class="btn btn-secondary" style="padding:5px 12px;font-size:12px;width:auto;" onclick="markAll('present')"><i class="fas fa-check"></i> All Present</button>
            <button class="btn btn-secondary" style="padding:5px 12px;font-size:12px;width:auto;" onclick="markAll('absent')"><i class="fas fa-times"></i> All Absent</button>
        </div>
    </div>

    <div class="table-container" id="attendance-table-wrap" style="display:none;">
        <table>
            <thead>
                <tr>
                    <th>Student Name</th>
                    <th>ID Number</th>
                    <th>Status</th>
                    <th>Current Badge</th>
                </tr>
            </thead>
            <tbody id="attendance-tbody">
                <tr><td colspan="4" style="text-align:center;">Select a class to view students</td></tr>
            </tbody>
        </table>
    </div>

    <div id="attendance-actions" style="display:none;gap:12px;margin-top:20px;flex-wrap:wrap;">
        <button class="btn btn-primary" onclick="submitAttendance()" style="flex:1;min-width:140px;">
            <i class="fas fa-paper-plane"></i> Submit Attendance
        </button>
        <button class="btn btn-secondary" onclick="resetAttendanceForm()" style="flex:1;min-width:140px;">
            <i class="fas fa-times"></i> Cancel
        </button>
    </div>
</div>
