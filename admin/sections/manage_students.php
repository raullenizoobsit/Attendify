<?php
$students_list = $conn->query('SELECT id,first_name,last_name,id_number,email,department,year_level,section,is_active,created_at FROM users WHERE role="student" ORDER BY first_name,last_name');
?>
<div id="manage-students" class="section">
    <div class="welcome-section">
        <h2 class="welcome-title">Manage Students</h2>
        <p class="welcome-subtitle">View and manage all registered students</p>
    </div>
    <div class="card" style="margin-bottom:16px;">
        <input type="text" id="student-search" class="form-input" placeholder="Search by name, ID, email, or department..." oninput="filterStudents()" style="max-width:360px;">
    </div>
    <div class="table-container">
        <table id="tbl-students">
            <thead><tr><th>Name</th><th>ID Number</th><th>Email</th><th>Department</th><th>Year/Section</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
            <?php while ($s = $students_list->fetch_assoc()): ?>
            <tr>
                <td style="font-weight:500;"><?= htmlspecialchars($s['first_name'].' '.$s['last_name']) ?></td>
                <td><?= htmlspecialchars($s['id_number']) ?></td>
                <td><?= htmlspecialchars($s['email']) ?></td>
                <td><?= htmlspecialchars($s['department']) ?></td>
                <td><?= htmlspecialchars($s['year_level'].' - '.$s['section']) ?></td>
                <td><span class="badge <?= $s['is_active'] ? 'badge-success' : 'badge-danger' ?>"><?= $s['is_active'] ? 'Active' : 'Inactive' ?></span></td>
                <td>
                    <form method="POST" style="display:inline;">
                        <?php csrf_input_field(); ?>
                        <input type="hidden" name="toggle_student" value="1">
                        <input type="hidden" name="student_id" value="<?= $s['id'] ?>">
                        <input type="hidden" name="is_active" value="<?= $s['is_active'] ? 0 : 1 ?>">
                        <button type="submit" class="btn btn-secondary" style="padding:4px 10px;font-size:12px;width:auto;"
                            onclick="return confirm('<?= $s['is_active'] ? 'Deactivate' : 'Activate' ?> this student?')">
                            <?= $s['is_active'] ? 'Deactivate' : 'Activate' ?>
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
function filterStudents() {
    const q = document.getElementById('student-search').value.toLowerCase();
    document.querySelectorAll('#tbl-students tbody tr').forEach(row => {
        row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
}
</script>
