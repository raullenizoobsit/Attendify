<?php
$all_announcements = $conn->query('SELECT a.id, a.title, a.content, a.priority, a.created_at, CONCAT(u.first_name," ",u.last_name) AS author, s.subject_name, cs.section_name FROM announcements a JOIN users u ON a.author_id=u.id LEFT JOIN class_sections cs ON a.class_section_id=cs.id LEFT JOIN subjects s ON cs.subject_id=s.id ORDER BY a.created_at DESC');
$all_classes_for_ann = $conn->query('SELECT cs.id, s.subject_name, cs.section_name FROM class_sections cs JOIN subjects s ON cs.subject_id=s.id ORDER BY s.subject_name, cs.section_name');
?>
<div id="announcements" class="section">
    <div class="welcome-section">
        <h2 class="welcome-title">Announcements</h2>
        <p class="welcome-subtitle">Post and manage all announcements across the system</p>
    </div>

    <?php if (!empty($ann_msg)): ?>
    <div style="background:#d1fae5;color:#065f46;border:1px solid #6ee7b7;padding:14px 18px;border-radius:10px;margin-bottom:20px;font-weight:500;">
        <i class="fas fa-check-circle"></i> <?= $ann_msg ?>
    </div>
    <?php endif; ?>
    <?php if (!empty($ann_err)): ?>
    <div style="background:#fee2e2;color:#991b1b;border:1px solid #fca5a5;padding:14px 18px;border-radius:10px;margin-bottom:20px;font-weight:500;">
        <i class="fas fa-exclamation-circle"></i> <?= $ann_err ?>
    </div>
    <?php endif; ?>

    <!-- Post form -->
    <div class="card" style="margin-bottom:24px;">
        <div class="section-title"><i class="fas fa-pen-fancy"></i> Post New Announcement</div>
        <form method="POST">
            <?php csrf_input_field(); ?>
            <input type="hidden" name="admin_post_announcement" value="1">
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px;margin-bottom:14px;">
                <div class="form-group" style="grid-column:1/-1;">
                    <label class="form-label">Title</label>
                    <input type="text" name="ann_title" class="form-input" placeholder="Announcement title" required style="width:100%;">
                </div>
                <div class="form-group" style="grid-column:1/-1;">
                    <label class="form-label">Content</label>
                    <textarea name="ann_content" class="form-input" rows="4" placeholder="Write your announcement here..." required style="width:100%;resize:vertical;"></textarea>
                </div>
                <div class="form-group">
                    <label class="form-label">Target Audience</label>
                    <select name="ann_class_id" class="form-input" style="width:100%;">
                        <option value="">School-wide (All students & teachers)</option>
                        <?php while ($ac = $all_classes_for_ann->fetch_assoc()): ?>
                        <option value="<?= $ac['id'] ?>"><?= htmlspecialchars($ac['subject_name'].' — '.$ac['section_name']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Priority</label>
                    <select name="ann_priority" class="form-input" style="width:100%;">
                        <option value="normal">Normal</option>
                        <option value="important">Important</option>
                        <option value="urgent">Urgent</option>
                    </select>
                </div>
            </div>
            <button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane"></i> Post Announcement</button>
        </form>
    </div>

    <!-- List -->
    <div class="card">
        <div class="section-title"><i class="fas fa-list"></i> All Announcements</div>
        <div style="margin-bottom:12px;">
            <input type="text" id="ann-search" class="form-input" placeholder="Search announcements..." oninput="filterAnnTable()" style="max-width:320px;">
        </div>
        <div class="table-container">
            <table id="tbl-announcements">
                <thead><tr><th>Title</th><th>Author</th><th>Audience</th><th>Priority</th><th>Date</th><th>Action</th></tr></thead>
                <tbody>
                <?php while ($a = $all_announcements->fetch_assoc()):
                    $pc = $a['priority']==='urgent'?'badge-danger':($a['priority']==='important'?'badge-warning':'badge-secondary');
                ?>
                <tr>
                    <td style="font-weight:500;"><?= htmlspecialchars($a['title']) ?></td>
                    <td><?= htmlspecialchars($a['author']) ?></td>
                    <td><?= $a['subject_name'] ? htmlspecialchars($a['subject_name'].' — '.$a['section_name']) : 'School-wide' ?></td>
                    <td><span class="badge <?= $pc ?>"><?= ucfirst($a['priority']) ?></span></td>
                    <td style="font-size:12px;"><?= date('M d, Y', strtotime($a['created_at'])) ?></td>
                    <td>
                        <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this announcement?')">
                            <?php csrf_input_field(); ?>
                            <input type="hidden" name="delete_announcement" value="<?= $a['id'] ?>">
                            <button type="submit" style="background:none;border:none;cursor:pointer;color:#ef4444;font-size:13px;" title="Delete">
                                <i class="fas fa-trash"></i>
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
<script>
function filterAnnTable() {
    const q = document.getElementById('ann-search').value.toLowerCase();
    document.querySelectorAll('#tbl-announcements tbody tr').forEach(r => {
        r.style.display = r.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
}
</script>
