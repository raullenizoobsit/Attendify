<?php
$teachers_list = $conn->query('SELECT id,first_name,last_name,id_number,email,department,role,is_active,created_at FROM users WHERE role IN ("teacher","admin") ORDER BY role,first_name');
?>
<div id="manage-teachers" class="section">
    <div class="welcome-section">
        <h2 class="welcome-title">Manage Teachers &amp; Admins</h2>
        <p class="welcome-subtitle">View all faculty and administrator accounts</p>
    </div>
    <div class="card" style="margin-bottom:16px;">
        <input type="text" id="teacher-search" class="form-input" placeholder="Search by name, ID, email, or department..." oninput="filterTeachers()" style="max-width:360px;">
    </div>
    <div class="table-container">
        <table id="tbl-teachers">
            <thead><tr><th>Name</th><th>ID Number</th><th>Email</th><th>Department</th><th>Role</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
            <?php while ($t = $teachers_list->fetch_assoc()): ?>
            <tr>
                <td style="font-weight:500;"><?= htmlspecialchars($t['first_name'].' '.$t['last_name']) ?></td>
                <td><?= htmlspecialchars($t['id_number']) ?></td>
                <td><?= htmlspecialchars($t['email']) ?></td>
                <td><?= htmlspecialchars($t['department']) ?></td>
                <td><span class="badge" style="background:<?= $t['role']==='admin'?'#8b5cf6':'#3b82f6' ?>;color:white;"><?= ucfirst($t['role']) ?></span></td>
                <td><span class="badge <?= $t['is_active'] ? 'badge-success' : 'badge-danger' ?>"><?= $t['is_active'] ? 'Active' : 'Inactive' ?></span></td>
                <td>
                    <form method="POST" style="display:inline;">
                        <?php csrf_input_field(); ?>
                        <input type="hidden" name="toggle_teacher" value="1">
                        <input type="hidden" name="teacher_id" value="<?= $t['id'] ?>">
                        <input type="hidden" name="is_active" value="<?= $t['is_active'] ? 0 : 1 ?>">
                        <button type="submit" class="btn btn-secondary" style="padding:4px 10px;font-size:12px;width:auto;"
                            onclick="return confirm('<?= $t['is_active'] ? 'Deactivate' : 'Activate' ?> this account?')">
                            <?= $t['is_active'] ? 'Deactivate' : 'Activate' ?>
                        </button>
                    </form>
                </td>
            </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>
<script>
function filterTeachers() {
    const q = document.getElementById('teacher-search').value.toLowerCase();
    document.querySelectorAll('#tbl-teachers tbody tr').forEach(row => {
        row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
}
</script>
