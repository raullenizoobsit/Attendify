<div id="classes" class="section">
    <div class="welcome-section">
        <h2 class="welcome-title">Classes &amp; Sections</h2>
        <p class="welcome-subtitle">Create class sections and manage your assigned classes</p>
    </div>

    <?php if (!empty($create_class_msg)): ?>
        <div style="background:#d1fae5;color:#065f46;border:1px solid #6ee7b7;padding:14px 18px;border-radius:10px;margin-bottom:20px;font-weight:500;">
            <i class="fas fa-check-circle"></i> <?= htmlspecialchars($create_class_msg) ?>
        </div>
    <?php endif; ?>
    <?php if (!empty($create_class_error)): ?>
        <div style="background:#fee2e2;color:#991b1b;border:1px solid #fca5a5;padding:14px 18px;border-radius:10px;margin-bottom:20px;font-weight:500;">
            <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($create_class_error) ?>
        </div>
    <?php endif; ?>

    <!-- ══ CREATE CLASS SECTION ══ -->
    <div class="card" style="margin-bottom:24px;">
        <div class="section-title"><i class="fas fa-layer-group"></i> Create Class Section</div>
        <form method="post" class="post-form" id="teacher-create-class-form">
            <input type="hidden" name="create_class" value="1">
            <?php csrf_input_field(); ?>

            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px;margin-bottom:12px;">
                <div class="form-group">
                    <label class="form-label">Subject</label>
                    <select class="form-input" name="subject_id" required>
                        <option value="">Select subject</option>
                        <?php $subjects->data_seek(0); while ($subj = $subjects->fetch_assoc()): ?>
                            <option value="<?= $subj['id'] ?>"><?= htmlspecialchars($subj['subject_name'].' ('.$subj['subject_code'].')') ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Section</label>
                    <select class="form-input" name="section_name" id="teacher_section_name" required>
                        <option value="">Select section</option>
                        <option value="1A">1A</option><option value="1B">1B</option>
                        <option value="2A">2A</option><option value="2B">2B</option>
                        <option value="3A">3A</option><option value="3B">3B</option>
                        <option value="4A">4A</option><option value="4B">4B</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Academic Year</label>
                    <input class="form-input" type="text" name="academic_year" value="2025-2026" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Semester</label>
                    <select class="form-input" name="semester" required>
                        <option value="1st Semester">1st Semester</option>
                        <option value="2nd Semester">2nd Semester</option>
                        <option value="Summer">Summer</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Room</label>
                    <input class="form-input" type="text" name="room" placeholder="e.g. Rm 205">
                </div>
            </div>

            <!-- ── Schedule Builder ── -->
            <div class="form-group" style="margin-bottom:12px;">
                <label class="form-label" style="margin-bottom:8px;display:flex;align-items:center;gap:6px;">
                    <i class="fas fa-calendar-clock" style="color:#6366f1;font-size:13px;"></i>
                    Class Schedule
                </label>
                <div style="background:var(--bg-secondary,#f8fafc);border:1px solid var(--border-color,#e2e8f0);border-radius:10px;padding:16px;">
                    <!-- Day pills -->
                    <div style="margin-bottom:14px;">
                        <div style="font-size:12px;font-weight:600;color:var(--text-secondary,#64748b);margin-bottom:8px;text-transform:uppercase;letter-spacing:.05em;">Days</div>
                        <div style="display:flex;flex-wrap:wrap;gap:8px;" id="teacher-day-checkboxes">
                            <?php foreach (['Mon','Tue','Wed','Thu','Fri','Sat'] as $d): ?>
                            <label style="display:flex;align-items:center;gap:6px;padding:6px 14px;border-radius:20px;cursor:pointer;border:1.5px solid var(--border-color,#e2e8f0);font-size:13px;font-weight:500;transition:all .15s;color:var(--text-secondary,#64748b);user-select:none;" class="teacher-day-label">
                                <input type="checkbox" name="sched_days[]" value="<?= $d ?>" onchange="buildTeacherScheduleString()" style="display:none;">
                                <?= $d ?>
                            </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <!-- Time pickers -->
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:14px;">
                        <div class="form-group" style="margin:0;">
                            <label class="form-label" style="margin-bottom:5px;">Start Time</label>
                            <input type="time" id="teacher_sched_start" class="form-input" onchange="buildTeacherScheduleString()" value="08:00" style="width:100%;color-scheme:dark;">
                        </div>
                        <div class="form-group" style="margin:0;">
                            <label class="form-label" style="margin-bottom:5px;">End Time</label>
                            <input type="time" id="teacher_sched_end" class="form-input" onchange="buildTeacherScheduleString()" value="09:30" style="width:100%;color-scheme:dark;">
                        </div>
                    </div>
                    <!-- Preview -->
                    <div id="teacher-schedule-preview" style="display:none;background:rgba(99,102,241,0.08);border:1px solid rgba(99,102,241,0.25);border-radius:8px;padding:10px 14px;font-size:13px;color:var(--text-primary,#1e293b);align-items:center;gap:8px;">
                        <i class="fas fa-calendar-check" style="color:#6366f1;flex-shrink:0;"></i>
                        <span id="teacher-schedule-preview-text" style="font-weight:500;">—</span>
                    </div>
                </div>
                <input type="hidden" name="schedule" id="teacher_schedule">
            </div>

            <div style="display:flex;align-items:center;gap:16px;margin-top:4px;flex-wrap:wrap;">
                <label style="display:flex;align-items:center;gap:.5rem;font-size:14px;cursor:pointer;">
                    <input type="checkbox" name="is_active" checked> Active class section
                </label>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-plus" style="margin-right:6px;"></i>Create Class Section
                </button>
            </div>
        </form>
    </div>

    <!-- ══ MY CLASS SECTIONS TABLE ══ -->
    <div class="card">
        <div class="section-title"><i class="fas fa-book"></i> My Class Sections</div>
        <div style="margin-bottom:12px;">
            <input type="text" id="teacher-class-search" class="form-input" placeholder="Search classes…" oninput="filterTeacherClasses()" style="max-width:300px;">
        </div>
        <div class="table-container">
            <table id="tbl-teacher-classes">
                <thead>
                    <tr><th>Subject</th><th>Code</th><th>Section</th><th>Schedule</th><th>Room</th><th>Academic Year</th><th>Semester</th><th>Enrolled</th><th>Status</th></tr>
                </thead>
                <tbody>
                    <?php if ($teacher_classes->num_rows > 0): ?>
                        <?php while ($c = $teacher_classes->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars($c['subject_name']) ?></td>
                            <td><?= htmlspecialchars($c['subject_code']) ?></td>
                            <td><?= htmlspecialchars($c['section_name']) ?></td>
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
                            <td><?= htmlspecialchars($c['room'] ?: '—') ?></td>
                            <td><?= htmlspecialchars($c['academic_year']) ?></td>
                            <td><?= htmlspecialchars($c['semester']) ?></td>
                            <td><?= intval($c['enrolled']) ?></td>
                            <td><span class="badge <?= $c['is_active'] ? 'badge-success' : 'badge-danger' ?>"><?= $c['is_active'] ? 'Active' : 'Inactive' ?></span></td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="9" style="text-align:center;padding:20px;color:var(--text-secondary);">No class sections yet.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<style>
.teacher-day-label.active { background:rgba(99,102,241,0.12)!important;border-color:#6366f1!important;color:#6366f1!important; }
</style>
<script>
document.querySelectorAll('.teacher-day-label').forEach(label => {
    label.addEventListener('click', () => {
        const cb = label.querySelector('input[type="checkbox"]');
        setTimeout(() => { label.classList.toggle('active', cb.checked); buildTeacherScheduleString(); }, 0);
    });
});

function buildTeacherScheduleString() {
    const days  = [...document.querySelectorAll('#teacher-day-checkboxes input[type="checkbox"]:checked')].map(cb => cb.value);
    const start = document.getElementById('teacher_sched_start').value;
    const end   = document.getElementById('teacher_sched_end').value;
    const preview     = document.getElementById('teacher-schedule-preview');
    const previewText = document.getElementById('teacher-schedule-preview-text');
    const hidden      = document.getElementById('teacher_schedule');

    if (!days.length || !start || !end) { previewText.textContent='—'; hidden.value=''; preview.style.display='none'; return; }

    const fmt = t => { const [h,m]=t.split(':').map(Number); const ampm=h>=12?'PM':'AM'; const hh=h%12||12; return `${hh}:${String(m).padStart(2,'0')} ${ampm}`; };
    const ORDER=['Mon','Tue','Wed','Thu','Fri','Sat','Sun'];
    const sorted=days.sort((a,b)=>ORDER.indexOf(a)-ORDER.indexOf(b));
    const compressed=[]; let rs=sorted[0],re=sorted[0];
    for(let i=1;i<sorted.length;i++){
        if(ORDER.indexOf(sorted[i])===ORDER.indexOf(sorted[i-1])+1){re=sorted[i];}
        else{compressed.push(rs===re?rs:`${rs}–${re}`);rs=re=sorted[i];}
    }
    compressed.push(rs===re?rs:`${rs}–${re}`);

    const schedStr=`${compressed.join(', ')}  ${fmt(start)} – ${fmt(end)}`;
    hidden.value=schedStr; previewText.textContent=schedStr; preview.style.display='flex';
}

function filterTeacherClasses() {
    const q = document.getElementById('teacher-class-search').value.toLowerCase();
    document.querySelectorAll('#tbl-teacher-classes tbody tr').forEach(row => {
        row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
}

buildTeacherScheduleString();
</script>
