<!-- ==================== STUDENTS SECTION ==================== -->
<style>
.enroll-form { margin:0; }
.enroll-controls { display:flex;align-items:center;gap:8px;flex-wrap:nowrap; }
.enroll-select-wrapper { position:relative;display:flex;align-items:center;flex:1;min-width:180px; }
.enroll-select-icon { position:absolute;left:11px;font-size:12px;color:#6366f1;pointer-events:none;z-index:1; }
.enroll-select-chevron { position:absolute;right:11px;font-size:11px;color:var(--text-secondary,#64748b);pointer-events:none;z-index:1;transition:transform .2s; }
.enroll-select { width:100%;padding:7px 32px 7px 30px;border-radius:8px;border:1px solid var(--border-color,#e2e8f0);background:var(--bg-primary,#ffffff);color:var(--text-primary,#1e293b);font-size:13px;font-weight:500;outline:none;cursor:pointer;appearance:none;-webkit-appearance:none;transition:border-color .2s,box-shadow .2s; }
.enroll-select:focus { border-color:#6366f1;box-shadow:0 0 0 3px rgba(99,102,241,0.12); }
.enroll-select:focus + .enroll-select-chevron { transform:rotate(180deg);color:#6366f1; }
.enroll-select option { font-weight:400;background:var(--bg-primary,#ffffff);color:var(--text-primary,#1e293b); }
.enroll-btn { white-space:nowrap;padding:7px 14px;font-size:13px;width:auto;flex-shrink:0;display:inline-flex;align-items:center;gap:5px; }
:root.dark-mode .enroll-select { background:var(--bg-secondary,#1e293b);border-color:var(--border-color,#334155);color:var(--text-primary,#f1f5f9); }
:root.dark-mode .enroll-select option { background:var(--bg-secondary,#1e293b);color:var(--text-primary,#f1f5f9); }
@media(max-width:768px){.enroll-controls{flex-direction:column;align-items:stretch;}.enroll-select-wrapper{min-width:0;}.enroll-btn{width:100%;justify-content:center;}}
</style>

<div id="students" class="section">
    <div class="welcome-section">
        <h2 class="welcome-title">Students</h2>
        <p class="welcome-subtitle">Manage your students and their information</p>
    </div>

    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>Student Name</th>
                    <th>ID Number</th>
                    <th>Email</th>
                    <th>Status</th>
                    <th>Enroll In Class</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($students && $students->num_rows > 0): ?>
                    <?php while ($student = $students->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($student['first_name'] . ' ' . $student['last_name']) ?></td>
                        <td><?= htmlspecialchars($student['id_number']) ?></td>
                        <td><?= htmlspecialchars($student['email']) ?></td>
                        <td>
                            <span class="badge <?= $student['is_active'] ? 'badge-success' : 'badge-danger' ?>">
                                <?= $student['is_active'] ? 'Active' : 'Inactive' ?>
                            </span>
                        </td>
                        <td>
                            <form method="POST" class="enroll-form">
                                <input type="hidden" name="student_id" value="<?= $student['id'] ?>">
                                <div class="enroll-controls">
                                    <div class="enroll-select-wrapper">
                                        <i class="fas fa-book-open enroll-select-icon"></i>
                                        <select name="class_section_id" class="enroll-select" required>
                                            <option value="">Select Class</option>
                                            <?php foreach ($classes_for_enroll as $c): ?>
                                                <option value="<?= $c['id'] ?>">
                                                    <?= htmlspecialchars($c['subject_name'] . ' — ' . $c['section_name']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <i class="fas fa-chevron-down enroll-select-chevron"></i>
                                    </div>
                                    <button type="submit" name="enroll_student" class="btn btn-primary enroll-btn">
                                        <i class="fas fa-user-plus"></i> Enroll
                                    </button>
                                </div>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5" style="text-align:center;padding:24px;color:var(--text-secondary);">
                            No students found.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
