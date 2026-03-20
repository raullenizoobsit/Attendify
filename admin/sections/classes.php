<?php
$classes_list = $conn->query('SELECT cs.id, s.subject_name, s.subject_code, cs.section_name, cs.schedule, cs.room, cs.academic_year, cs.semester, cs.is_active, CONCAT(t.first_name," ",t.last_name) AS teacher_name, (SELECT COUNT(*) FROM class_enrollments ce WHERE ce.class_section_id=cs.id AND ce.status="active") AS enrolled FROM class_sections cs JOIN subjects s ON cs.subject_id=s.id JOIN users t ON cs.teacher_id=t.id ORDER BY s.subject_name, cs.section_name');
?>
<div id="classes" class="section">
    <div class="welcome-section">
        <h2 class="welcome-title">Classes &amp; Subjects</h2>
        <p class="welcome-subtitle">Overview of all class sections and their assignments</p>
    </div>

    <?php if (!empty($admin_class_msg)): ?>
        <div class="alert alert-success" style="background:#d1fae5;color:#065f46;border:1px solid #6ee7b7;padding:14px 18px;border-radius:10px;margin-bottom:20px;font-weight:500;"><?= htmlspecialchars($admin_class_msg) ?></div>
    <?php endif; ?>
    <?php if (!empty($admin_class_error)): ?>
        <div class="alert alert-danger" style="background:#fee2e2;color:#991b1b;border:1px solid #fca5a5;padding:14px 18px;border-radius:10px;margin-bottom:20px;font-weight:500;"><?= htmlspecialchars($admin_class_error) ?></div>
    <?php endif; ?>

    <!-- ══ CREATE CLASS SECTION CARD ══ -->
    <div class="card" style="margin-bottom:24px;">
        <div class="section-title"><i class="fas fa-layer-group"></i> Create Class Section</div>
        <form method="post" class="post-form" id="create-class-form">
            <input type="hidden" name="create_class" value="1">
            <?php csrf_input_field(); ?>

            <!-- Row 1: Subject · Teacher · Section · Academic Year · Semester -->
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px;margin-bottom:12px;">
                <div class="form-group">
                    <label class="form-label" for="subject_id">Subject</label>
                    <select class="form-input" id="subject_id" name="subject_id" required>
                        <option value="">Select subject</option>
                        <?php $subjects->data_seek(0); while ($subj = $subjects->fetch_assoc()): ?>
                        <option value="<?= $subj['id'] ?>"><?= htmlspecialchars($subj['subject_name'].' ('.$subj['subject_code'].')') ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label" for="teacher_id">Teacher</label>
                    <select class="form-input" id="teacher_id" name="teacher_id" required>
                        <option value="">Select teacher</option>
                        <?php $teachers->data_seek(0); while ($teacher = $teachers->fetch_assoc()): ?>
                        <option value="<?= $teacher['id'] ?>"><?= htmlspecialchars($teacher['first_name'].' '.$teacher['last_name']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label" for="section_name">Section</label>
                    <select class="form-input" name="section_name" id="section_name" required>
                        <option value="">Select section</option>
                        <option value="1A">1A</option><option value="1B">1B</option>
                        <option value="2A">2A</option><option value="2B">2B</option>
                        <option value="3A">3A</option><option value="3B">3B</option>
                        <option value="4A">4A</option><option value="4B">4B</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label" for="academic_year">Academic Year</label>
                    <input class="form-input" type="text" id="academic_year" name="academic_year" required value="2025-2026">
                </div>
                <div class="form-group">
                    <label class="form-label" for="semester">Semester</label>
                    <select class="form-input" id="semester" name="semester" required>
                        <option value="1st Semester">1st Semester</option>
                        <option value="2nd Semester">2nd Semester</option>
                        <option value="Summer">Summer</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label" for="room">Room</label>
                    <input class="form-input" type="text" id="room" name="room" placeholder="e.g. Rm 205">
                </div>
            </div>

            <!-- ── Schedule Builder ── -->
            <div class="form-group" style="margin-bottom:12px;">
                <label class="form-label" style="margin-bottom:8px;display:flex;align-items:center;gap:6px;">
                    <i class="fas fa-calendar-clock" style="color:#6366f1;font-size:13px;"></i>
                    Class Schedule
                </label>

                <div id="schedule-builder" style="
                    background:var(--bg-secondary,#f8fafc);
                    border:1px solid var(--border-color,#e2e8f0);
                    border-radius:10px;
                    padding:16px;
                ">
                    <!-- Day checkboxes -->
                    <div style="margin-bottom:14px;">
                        <div style="font-size:12px;font-weight:600;color:var(--text-secondary,#64748b);margin-bottom:8px;text-transform:uppercase;letter-spacing:.05em;">Days</div>
                        <div style="display:flex;flex-wrap:wrap;gap:8px;" id="day-checkboxes">
                            <?php foreach (['Mon','Tue','Wed','Thu','Fri','Sat'] as $d): ?>
                            <label style="
                                display:flex;align-items:center;gap:6px;
                                padding:6px 14px;border-radius:20px;cursor:pointer;
                                border:1.5px solid var(--border-color,#e2e8f0);
                                font-size:13px;font-weight:500;
                                transition:all .15s;
                                color:var(--text-secondary,#64748b);
                                user-select:none;
                            " class="day-label">
                                <input type="checkbox" name="sched_days[]" value="<?= $d ?>"
                                       onchange="buildScheduleString()"
                                       style="display:none;">
                                <?= $d ?>
                            </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Time pickers -->
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:14px;">
                        <div class="form-group" style="margin:0;">
                            <label class="form-label" style="margin-bottom:5px;">Start Time</label>
                            <input type="time" id="sched_start" class="form-input"
                                   onchange="buildScheduleString()" value="08:00"
                                   style="width:100%;">
                        </div>
                        <div class="form-group" style="margin:0;">
                            <label class="form-label" style="margin-bottom:5px;">End Time</label>
                            <input type="time" id="sched_end" class="form-input"
                                   onchange="buildScheduleString()" value="09:30"
                                   style="width:100%;">
                        </div>
                    </div>

                    <!-- Live preview -->
                    <div id="schedule-preview" style="
                        display:none;
                        background:rgba(99,102,241,0.08);
                        border:1px solid rgba(99,102,241,0.25);
                        border-radius:8px;
                        padding:10px 14px;
                        font-size:13px;
                        color:var(--text-primary,#1e293b);
                        display:flex;
                        align-items:center;
                        gap:8px;
                    ">
                        <i class="fas fa-calendar-check" style="color:#6366f1;flex-shrink:0;"></i>
                        <span id="schedule-preview-text" style="font-weight:500;">—</span>
                    </div>
                </div>

                <!-- Hidden field submitted with the form -->
                <input type="hidden" name="schedule" id="admin_schedule">
            </div>

            <!-- Active toggle + submit -->
            <div style="display:flex;align-items:center;gap:16px;margin-top:4px;flex-wrap:wrap;">
                <label style="display:flex;align-items:center;gap:.5rem;font-size:14px;cursor:pointer;">
                    <input type="checkbox" name="is_active" id="is_active" checked> Active class section
                </label>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-plus" style="margin-right:6px;"></i>Create Class Section
                </button>
            </div>
        </form>
    </div>

    <!-- ══ ALL CLASS SECTIONS TABLE ══ -->
    <div class="card">
        <div class="section-title"><i class="fas fa-book"></i> All Class Sections</div>
        <div style="margin-bottom:12px;">
            <input type="text" id="class-search" class="form-input"
                   placeholder="Search by subject, teacher, or section…"
                   oninput="filterClassTable()"
                   style="max-width:320px;">
        </div>
        <div class="table-container">
            <table id="tbl-classes">
                <thead>
                    <tr>
                        <th>Subject</th><th>Code</th><th>Section</th><th>Teacher</th>
                        <th>Schedule</th><th>Room</th><th>Year</th><th>Semester</th>
                        <th>Enrolled</th><th>Status</th><th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php while ($c = $classes_list->fetch_assoc()): ?>
                <tr>
                    <td style="font-weight:500;"><?= htmlspecialchars($c['subject_name']) ?></td>
                    <td><span class="badge badge-secondary"><?= htmlspecialchars($c['subject_code']) ?></span></td>
                    <td><?= htmlspecialchars($c['section_name']) ?></td>
                    <td><?= htmlspecialchars($c['teacher_name']) ?></td>
                    <td>
                        <?php if (!empty($c['schedule'])): ?>
                            <span style="display:inline-flex;align-items:center;gap:5px;font-size:13px;">
                                <i class="fas fa-clock" style="color:#6366f1;font-size:11px;"></i>
                                <?= htmlspecialchars($c['schedule']) ?>
                            </span>
                        <?php else: ?>
                            <span style="color:var(--text-tertiary,#94a3b8);">—</span>
                        <?php endif; ?>
                    </td>
                    <td><?= htmlspecialchars($c['room'] ?? '—') ?></td>
                    <td><?= htmlspecialchars($c['academic_year']) ?></td>
                    <td><?= htmlspecialchars($c['semester']) ?></td>
                    <td><?= $c['enrolled'] ?> students</td>
                    <td><span class="badge <?= $c['is_active'] ? 'badge-success' : 'badge-danger' ?>"><?= $c['is_active'] ? 'Active' : 'Inactive' ?></span></td>
                    <td>
                        <form method="POST" style="display:inline;">
                            <?php csrf_input_field(); ?>
                            <input type="hidden" name="toggle_class" value="1">
                            <input type="hidden" name="class_id" value="<?= $c['id'] ?>">
                            <input type="hidden" name="is_active" value="<?= $c['is_active'] ? 0 : 1 ?>">
                            <button type="submit" class="btn btn-secondary" style="padding:4px 10px;font-size:12px;width:auto;">
                                <?= $c['is_active'] ? 'Deactivate' : 'Activate' ?>
                            </button>
                        </form>
                    </td>
                </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<style>
/* Day pill active state */
.day-label.active {
    background: rgba(99,102,241,0.12) !important;
    border-color: #6366f1 !important;
    color: #6366f1 !important;
}

/* time input dark-mode fix */
input[type="time"].form-input {
    color-scheme: dark;
}
</style>

<script>
/* ── Day pill toggle ── */
document.querySelectorAll('.day-label').forEach(label => {
    label.addEventListener('click', () => {
        const cb = label.querySelector('input[type="checkbox"]');
        // toggle is handled by the browser; wait one tick then style
        setTimeout(() => {
            label.classList.toggle('active', cb.checked);
        }, 0);
    });
});

/* ── Build the human-readable schedule string ── */
function buildScheduleString() {
    const days = [...document.querySelectorAll('input[name="sched_days[]"]:checked')]
                    .map(cb => cb.value);
    const start = document.getElementById('sched_start').value;
    const end   = document.getElementById('sched_end').value;

    const preview     = document.getElementById('schedule-preview');
    const previewText = document.getElementById('schedule-preview-text');
    const hidden      = document.getElementById('admin_schedule');

    if (!days.length || !start || !end) {
        previewText.textContent = '—';
        hidden.value = '';
        preview.style.display = 'none';
        return;
    }

    const fmt = t => {
        const [h, m] = t.split(':').map(Number);
        const ampm = h >= 12 ? 'PM' : 'AM';
        const hh   = h % 12 || 12;
        return `${hh}:${String(m).padStart(2,'0')} ${ampm}`;
    };

    // Compress consecutive days: Mon/Tue/Wed → Mon–Wed
    const ORDER  = ['Mon','Tue','Wed','Thu','Fri','Sat','Sun'];
    const sorted = days.sort((a,b) => ORDER.indexOf(a) - ORDER.indexOf(b));

    const compressed = [];
    let runStart = sorted[0], runEnd = sorted[0];
    for (let i = 1; i < sorted.length; i++) {
        const prev = ORDER.indexOf(sorted[i-1]);
        const curr = ORDER.indexOf(sorted[i]);
        if (curr === prev + 1) {
            runEnd = sorted[i];
        } else {
            compressed.push(runStart === runEnd ? runStart : `${runStart}–${runEnd}`);
            runStart = runEnd = sorted[i];
        }
    }
    compressed.push(runStart === runEnd ? runStart : `${runStart}–${runEnd}`);

    const schedStr = `${compressed.join(', ')}  ${fmt(start)} – ${fmt(end)}`;
    hidden.value          = schedStr;
    previewText.textContent = schedStr;
    preview.style.display  = 'flex';
}

/* ── Table search ── */
function filterClassTable() {
    const q = document.getElementById('class-search').value.toLowerCase();
    document.querySelectorAll('#tbl-classes tbody tr').forEach(row => {
        row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
}

/* ── Init: build once on load in case of repopulated form ── */
buildScheduleString();
</script>