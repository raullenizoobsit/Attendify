<!-- ==================== ACCESS REQUESTS SECTION ==================== -->
<div id="access-requests" class="section">
    <div class="welcome-section">
        <h2 class="welcome-title">Access Requests</h2>
        <p class="welcome-subtitle">Review and manage role access requests for Teachers and Administrators</p>
    </div>

    <!-- FILTER & STATS -->
    <div class="card" style="margin-bottom: 24px;">
        <div class="section-title">
            <i class="fas fa-filter"></i>
            Filter Requests
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 12px;">
            <div class="form-group">
                <label class="form-label">Role</label>
                <select class="form-select" id="roleFilter" onchange="filterRequests()">
                    <option value="">All Roles</option>
                    <option value="teacher">Teacher</option>
                    <option value="admin">Administrator</option>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label">Department</label>
                <select class="form-select" id="departmentFilter" onchange="filterRequests()">
                    <option value="">All Departments</option>
                    <option value="BSIT">BSIT - Bachelor of Science in Information Technology</option>
                    <option value="BSED">BSED - Bachelor of Science in Education</option>
                    <option value="BSHM">BSHM - Bachelor of Science in Hotel Management</option>
                    <option value="BSTM">BSTM - Bachelor of Science in Tourism Management</option>
                    <option value="BSCRIM">BSCRIM - Bachelor of Science in Criminology</option>
                </select>
            </div>

            <div class="form-group" style="display: flex; align-items: flex-end;">
                <button class="btn btn-secondary" onclick="resetFilters()" style="width: 100%;">Reset Filters</button>
            </div>
        </div>
    </div>

    <!-- REQUEST STATISTICS -->
    <div class="stats-grid" style="margin-bottom: 24px;">
        <div class="stat-card">
            <div class="stat-icon warning">
                <i class="fas fa-hourglass-half"></i>
            </div>
            <div class="stat-number" id="pendingCount"><?php echo $pending_count; ?></div>
            <div class="stat-label">Pending Requests</div>
        </div>

        <div class="stat-card">
            <div class="stat-icon success">
                <i class="fas fa-check-circle"></i>
            </div>
            <div class="stat-number" id="approvedCount"><?php echo $approved_count; ?></div>
            <div class="stat-label">Approved</div>
        </div>

        <div class="stat-card">
            <div class="stat-icon danger">
                <i class="fas fa-times-circle"></i>
            </div>
            <div class="stat-number" id="rejectedCount"><?php echo $rejected_count; ?></div>
            <div class="stat-label">Rejected</div>
        </div>
    </div>

    <!-- PENDING REQUESTS TABLE -->
    <div class="section-title">
        <i class="fas fa-hourglass-half"></i>
        Pending Access Requests (Students Requesting Teacher/Admin Access)
    </div>

    <div class="table-container">
        <table id="pendingRequestsTable">
            <thead>
                <tr>
                    <th>Full Name</th>
                    <th>Email</th>
                    <th>ID Number</th>
                    <th>Department</th>
                    <th>Request Date</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($pending_requests) > 0): ?>
                    <?php foreach ($pending_requests as $request): ?>
                        <tr data-request-id="<?php echo $request['id']; ?>" data-role="student">
                            <td><?php echo htmlspecialchars($request['first_name'] . ' ' . $request['last_name']); ?></td>
                            <td><?php echo htmlspecialchars($request['email']); ?></td>
                            <td><?php echo htmlspecialchars($request['id_number']); ?></td>
                            <td><?php echo htmlspecialchars($request['department']); ?></td>
                            <td><?php echo date('M d, Y', strtotime($request['created_at'])); ?></td>
                            <td>
                                <div style="display: flex; gap: 8px;">
                                    <button class="btn btn-primary"
                                        onclick="openRoleModal(<?php echo $request['id']; ?>, '<?php echo addslashes(htmlspecialchars($request['first_name'] . ' ' . $request['last_name'])); ?>')"
                                        style="width: auto; padding: 6px 12px; font-size: 12px;">
                                        <i class="fas fa-check"></i> Accept
                                    </button>
                                    <button class="btn btn-danger"
                                        onclick="openRejectModal(<?php echo $request['id']; ?>)"
                                        style="width: auto; padding: 6px 12px; font-size: 12px;">
                                        <i class="fas fa-times"></i> Reject
                                    </button>
                                    <button class="btn btn-secondary"
                                        onclick="openDeleteModal(<?php echo $request['id']; ?>, '<?php echo addslashes(htmlspecialchars($request['first_name'] . ' ' . $request['last_name'])); ?>', 'request')"
                                        style="width: auto; padding: 6px 12px; font-size: 12px;" title="Delete request">
                                        <i class="fas fa-trash"></i> Delete
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" style="text-align: center; padding: 20px; color: var(--text-secondary);">
                            No pending requests at this time.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- APPROVED REQUESTS TABLE -->
    <div class="section-title" style="margin-top: 40px;">
        <i class="fas fa-check-circle"></i>
        Approved Users (Teachers &amp; Administrators)
    </div>

    <div class="table-container">
        <table id="approvedRequestsTable">
            <thead>
                <tr>
                    <th>Full Name</th>
                    <th>Email</th>
                    <th>ID Number</th>
                    <th>Role</th>
                    <th>Department</th>
                    <th>Approved Date</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($approved_requests) > 0): ?>
                    <?php foreach ($approved_requests as $approved): ?>
                        <tr data-request-id="<?php echo $approved['id']; ?>" data-role="<?php echo htmlspecialchars($approved['role']); ?>">
                            <td><?php echo htmlspecialchars($approved['first_name'] . ' ' . $approved['last_name']); ?></td>
                            <td><?php echo htmlspecialchars($approved['email']); ?></td>
                            <td><?php echo htmlspecialchars($approved['id_number']); ?></td>
                            <td>
                                <?php if ($approved['role'] === 'teacher'): ?>
                                    <span class="badge" style="background-color: #3b82f6; color: white;">Teacher</span>
                                <?php elseif ($approved['role'] === 'admin'): ?>
                                    <span class="badge" style="background-color: #8b5cf6; color: white;">Administrator</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars($approved['department']); ?></td>
                            <td><?php echo date('M d, Y', strtotime($approved['created_at'])); ?></td>
                            <td>
                                <div style="display: flex; gap: 8px; align-items: center;">
                                    <span class="badge badge-approved"><i class="fas fa-check"></i> Approved</span>
                                    <button class="btn btn-secondary"
                                        onclick="openDeleteModal(<?php echo $approved['id']; ?>, '<?php echo addslashes(htmlspecialchars($approved['first_name'] . ' ' . $approved['last_name'])); ?>', 'approved')"
                                        style="width: auto; padding: 6px 12px; font-size: 12px;" title="Delete user">
                                        <i class="fas fa-trash"></i> Delete
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" style="text-align: center; padding: 20px; color: var(--text-secondary);">
                            No approved users yet.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- ==================== ROLE SELECTION MODAL ==================== -->
<div id="roleSelectionModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:10000;align-items:center;justify-content:center;">
    <div style="background:var(--bg-primary,white);padding:28px;border-radius:14px;max-width:460px;width:95%;box-shadow:0 20px 60px rgba(0,0,0,.3);">
        <h3 style="font-size:18px;font-weight:700;margin-bottom:8px;">Accept Access Request</h3>
        <p style="color:var(--text-secondary);font-size:14px;margin-bottom:20px;">
            Granting access to: <strong id="ar_modalUserName"></strong>
        </p>

        <div class="form-group" style="margin-bottom:20px;">
            <label class="form-label" style="margin-bottom:10px;">Select Role</label>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                <label style="display:flex;align-items:center;gap:10px;padding:12px;border:2px solid var(--border-color,#e2e8f0);border-radius:8px;cursor:pointer;transition:all 0.2s;" id="ar_teacherLabel">
                    <input type="radio" name="ar_requested_role" value="teacher" onchange="ar_updateRoleLabel()">
                    <span style="font-weight:500;"><i class="fas fa-chalkboard-user"></i> Teacher</span>
                </label>
                <label style="display:flex;align-items:center;gap:10px;padding:12px;border:2px solid var(--border-color,#e2e8f0);border-radius:8px;cursor:pointer;transition:all 0.2s;" id="ar_adminLabel">
                    <input type="radio" name="ar_requested_role" value="admin" onchange="ar_updateRoleLabel()">
                    <span style="font-weight:500;"><i class="fas fa-crown"></i> Administrator</span>
                </label>
            </div>
        </div>

        <div id="ar_roleDescription" style="background:var(--bg-secondary,#f5f5f5);border-radius:8px;padding:14px;margin-bottom:20px;font-size:13px;color:var(--text-secondary);">
            Please select a role to grant this user.
        </div>

        <div style="display:flex;gap:10px;">
            <button type="button" id="ar_submitRoleBtn" onclick="ar_submitRole()" class="btn btn-primary" disabled>
                <i class="fas fa-check"></i> Confirm &amp; Accept
            </button>
            <button type="button" onclick="ar_closeRoleModal()" class="btn btn-secondary">
                Cancel
            </button>
        </div>
    </div>
</div>

<!-- ==================== REJECTION CONFIRMATION MODAL ==================== -->
<div id="ar_rejectConfirmModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:10000;align-items:center;justify-content:center;">
    <div style="background:var(--bg-primary,white);padding:28px;border-radius:14px;max-width:420px;width:95%;box-shadow:0 20px 60px rgba(0,0,0,.3);">
        <h3 style="font-size:18px;font-weight:700;margin-bottom:8px;color:#ef4444;">
            <i class="fas fa-exclamation-triangle"></i> Reject Request?
        </h3>
        <p style="color:var(--text-secondary);font-size:14px;margin-bottom:20px;">
            Are you sure you want to reject this access request? The user will remain as a Student.
        </p>
        <div style="display:flex;gap:10px;">
            <button type="button" id="ar_confirmRejectBtn" onclick="ar_confirmReject()" class="btn btn-danger" style="flex:1;">
                <i class="fas fa-times-circle"></i> Yes, Reject
            </button>
            <button type="button" onclick="document.getElementById('ar_rejectConfirmModal').style.display='none'" class="btn btn-secondary" style="flex:1;">
                Cancel
            </button>
        </div>
    </div>
</div>

<!-- ==================== DELETE CONFIRMATION MODAL ==================== -->
<div id="ar_deleteConfirmModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:10000;align-items:center;justify-content:center;">
    <div style="background:var(--bg-primary,white);padding:28px;border-radius:14px;max-width:420px;width:95%;box-shadow:0 20px 60px rgba(0,0,0,.3);">
        <h3 style="font-size:18px;font-weight:700;margin-bottom:8px;color:#ef4444;">
            <i class="fas fa-exclamation-triangle"></i> Delete?
        </h3>
        <p style="color:var(--text-secondary);font-size:14px;margin-bottom:20px;">
            Are you sure you want to delete <strong id="ar_deleteUserName"></strong>? This action cannot be undone.
        </p>
        <div style="display:flex;gap:10px;">
            <button type="button" id="ar_confirmDeleteBtn" onclick="ar_confirmDelete()" class="btn btn-danger" style="flex:1;">
                <i class="fas fa-trash"></i> Yes, Delete
            </button>
            <button type="button" onclick="document.getElementById('ar_deleteConfirmModal').style.display='none'" class="btn btn-secondary" style="flex:1;">
                Cancel
            </button>
        </div>
    </div>
</div>

<script>
// ── All functions namespaced "ar_" to avoid collisions with dashboard globals ──

let ar_selectedId  = null;   // used by accept & reject
let ar_deleteId    = null;
let ar_deleteType  = null;   // 'request' | 'approved'

/* ═══════════════════════════════════════════════════════
   ACCEPT — Role Selection Modal
═══════════════════════════════════════════════════════ */

function openRoleModal(requestId, userName) {
    ar_selectedId = requestId;
    document.getElementById('ar_modalUserName').textContent = userName;

    // Reset radio buttons and UI
    document.querySelectorAll('input[name="ar_requested_role"]').forEach(r => r.checked = false);
    document.getElementById('ar_submitRoleBtn').disabled = true;
    document.getElementById('ar_roleDescription').innerHTML = 'Please select a role to grant this user.';
    document.getElementById('ar_teacherLabel').style.cssText += ';border-color:var(--border-color,#e2e8f0);background:transparent';
    document.getElementById('ar_adminLabel').style.cssText   += ';border-color:var(--border-color,#e2e8f0);background:transparent';

    document.getElementById('roleSelectionModal').style.display = 'flex';
}

function ar_closeRoleModal() {
    document.getElementById('roleSelectionModal').style.display = 'none';
    ar_selectedId = null;
}

function ar_updateRoleLabel() {
    const teacherRadio = document.querySelector('input[name="ar_requested_role"][value="teacher"]');
    const adminRadio   = document.querySelector('input[name="ar_requested_role"][value="admin"]');
    const teacherLabel = document.getElementById('ar_teacherLabel');
    const adminLabel   = document.getElementById('ar_adminLabel');
    const desc         = document.getElementById('ar_roleDescription');

    teacherLabel.style.borderColor     = 'var(--border-color,#e2e8f0)';
    teacherLabel.style.backgroundColor = 'transparent';
    adminLabel.style.borderColor       = 'var(--border-color,#e2e8f0)';
    adminLabel.style.backgroundColor   = 'transparent';

    if (teacherRadio.checked) {
        teacherLabel.style.borderColor     = '#3b82f6';
        teacherLabel.style.backgroundColor = 'rgba(59,130,246,0.05)';
        desc.innerHTML = '<i class="fas fa-info-circle" style="color:#3b82f6;margin-right:6px;"></i>Teachers can create classes, manage attendance, and view student records.';
    } else if (adminRadio.checked) {
        adminLabel.style.borderColor     = '#8b5cf6';
        adminLabel.style.backgroundColor = 'rgba(139,92,246,0.05)';
        desc.innerHTML = '<i class="fas fa-info-circle" style="color:#8b5cf6;margin-right:6px;"></i>Administrators have full access to manage users, classes, and system settings.';
    }

    document.getElementById('ar_submitRoleBtn').disabled = !(teacherRadio.checked || adminRadio.checked);
}

async function ar_submitRole() {
    const roleEl = document.querySelector('input[name="ar_requested_role"]:checked');
    if (!ar_selectedId || !roleEl) {
        ar_showNotification('Please select a role first.', 'error');
        return;
    }

    const role      = roleEl.value;
    const submitBtn = document.getElementById('ar_submitRoleBtn');
    const origHTML  = submitBtn.innerHTML;
    submitBtn.disabled  = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';

    try {
        const fd = new FormData();
        fd.append('action',         'accept_request');
        fd.append('user_id',        ar_selectedId);
        fd.append('requested_role', role);

        const res  = await fetch(document.location.pathname, { method: 'POST', body: fd });
        const data = await res.json();

        if (data.success) {
            ar_closeRoleModal();

            // 1. Remove from pending table with fade
            const pendingRow = document.querySelector(`#pendingRequestsTable tr[data-request-id="${ar_selectedId}"]`);
            if (pendingRow) {
                ar_fadeRemove(pendingRow, () => {
                    const el = document.getElementById('pendingCount');
                    if (el) el.textContent = Math.max(0, parseInt(el.textContent || '0') - 1);
                });
            }

            // 2. Insert into approved table immediately using data returned from PHP
            if (data.user) {
                ar_appendApprovedRow(data.user_id, data.user, data.role);
                const approvedEl = document.getElementById('approvedCount');
                if (approvedEl) approvedEl.textContent = parseInt(approvedEl.textContent || '0') + 1;
            }

            ar_showNotification(
                '✅ Access granted! ' + (data.user ? data.user.first_name : 'User') +
                ' is now an active ' + role.charAt(0).toUpperCase() + role.slice(1) + '.',
                'success'
            );
        } else {
            ar_showNotification('❌ ' + (data.message || 'Failed to process request.'), 'error');
            submitBtn.disabled  = false;
            submitBtn.innerHTML = origHTML;
        }
    } catch (err) {
        console.error(err);
        ar_showNotification('❌ Network error. Please try again.', 'error');
        submitBtn.disabled  = false;
        submitBtn.innerHTML = origHTML;
    }
}

/** Inject a new row into the approved table without a page reload */
function ar_appendApprovedRow(userId, user, role) {
    const tbody = document.querySelector('#approvedRequestsTable tbody');
    if (!tbody) return;

    // Remove the "no approved users" placeholder row if present
    const placeholder = tbody.querySelector('td[colspan]');
    if (placeholder) placeholder.closest('tr').remove();

    const roleColor  = role === 'admin' ? '#8b5cf6' : '#3b82f6';
    const roleLabel  = role === 'admin' ? 'Administrator' : 'Teacher';
    const dateStr    = new Date().toLocaleDateString('en-US', { month: 'short', day: '2-digit', year: 'numeric' });

    const tr = document.createElement('tr');
    tr.dataset.requestId = userId;
    tr.dataset.role      = role;
    tr.style.opacity     = '0';
    tr.style.transition  = 'opacity 0.4s';

    tr.innerHTML = `
        <td>${ar_escHtml(user.first_name + ' ' + user.last_name)}</td>
        <td>${ar_escHtml(user.email)}</td>
        <td>${ar_escHtml(user.id_number || '—')}</td>
        <td><span class="badge" style="background-color:${roleColor};color:white;">${roleLabel}</span></td>
        <td>${ar_escHtml(user.department || '—')}</td>
        <td>${dateStr}</td>
        <td>
            <div style="display:flex;gap:8px;align-items:center;">
                <span class="badge badge-approved"><i class="fas fa-check"></i> Approved</span>
                <button class="btn btn-secondary"
                    onclick="openDeleteModal(${userId}, '${ar_escAttr(user.first_name + ' ' + user.last_name)}', 'approved')"
                    style="width:auto;padding:6px 12px;font-size:12px;" title="Delete user">
                    <i class="fas fa-trash"></i> Delete
                </button>
            </div>
        </td>
    `;

    tbody.prepend(tr);
    // Trigger fade-in on next frame
    requestAnimationFrame(() => requestAnimationFrame(() => { tr.style.opacity = '1'; }));
}

/* ═══════════════════════════════════════════════════════
   REJECT — Confirmation Modal
═══════════════════════════════════════════════════════ */

function openRejectModal(requestId) {
    ar_selectedId = requestId;
    // Reset button in case it was previously disabled
    const btn = document.getElementById('ar_confirmRejectBtn');
    btn.disabled  = false;
    btn.innerHTML = '<i class="fas fa-times-circle"></i> Yes, Reject';
    document.getElementById('ar_rejectConfirmModal').style.display = 'flex';
}

async function ar_confirmReject() {
    if (!ar_selectedId) return;

    const btn      = document.getElementById('ar_confirmRejectBtn');
    const origHTML = btn.innerHTML;
    btn.disabled   = true;
    btn.innerHTML  = '<i class="fas fa-spinner fa-spin"></i> Processing...';

    try {
        const fd = new FormData();
        fd.append('action',  'reject_request');
        fd.append('user_id', ar_selectedId);

        const res  = await fetch(document.location.pathname, { method: 'POST', body: fd });
        const data = await res.json();

        if (data.success) {
            document.getElementById('ar_rejectConfirmModal').style.display = 'none';

            // Fade out & remove the pending row
            const row = document.querySelector(`#pendingRequestsTable tr[data-request-id="${ar_selectedId}"]`);
            if (row) {
                ar_fadeRemove(row, () => {
                    const el = document.getElementById('pendingCount');
                    if (el) el.textContent = Math.max(0, parseInt(el.textContent || '0') - 1);

                    const rejectedEl = document.getElementById('rejectedCount');
                    if (rejectedEl) rejectedEl.textContent = parseInt(rejectedEl.textContent || '0') + 1;
                });
            }

            ar_showNotification('✅ Request rejected. User account remains inactive.', 'success');
            ar_selectedId = null;
        } else {
            ar_showNotification('❌ ' + (data.message || 'Failed to reject request.'), 'error');
            btn.disabled  = false;
            btn.innerHTML = origHTML;
        }
    } catch (err) {
        console.error(err);
        ar_showNotification('❌ Network error. Please try again.', 'error');
        btn.disabled  = false;
        btn.innerHTML = origHTML;
    }
}

/* ═══════════════════════════════════════════════════════
   DELETE — Confirmation Modal
═══════════════════════════════════════════════════════ */

function openDeleteModal(requestId, userName, type) {
    ar_deleteId   = requestId;
    ar_deleteType = type;
    document.getElementById('ar_deleteUserName').textContent = userName;
    // Reset button
    const btn = document.getElementById('ar_confirmDeleteBtn');
    btn.disabled  = false;
    btn.innerHTML = '<i class="fas fa-trash"></i> Yes, Delete';
    document.getElementById('ar_deleteConfirmModal').style.display = 'flex';
}

async function ar_confirmDelete() {
    if (!ar_deleteId) return;

    const btn      = document.getElementById('ar_confirmDeleteBtn');
    const origHTML = btn.innerHTML;
    btn.disabled   = true;
    btn.innerHTML  = '<i class="fas fa-spinner fa-spin"></i> Deleting...';

    try {
        const fd = new FormData();
        fd.append('action',       'delete_request');
        fd.append('request_id',   ar_deleteId);
        fd.append('request_type', ar_deleteType);

        const res  = await fetch(document.location.pathname, { method: 'POST', body: fd });
        const data = await res.json();

        if (data.success) {
            document.getElementById('ar_deleteConfirmModal').style.display = 'none';

            // Remove from whichever table the row lives in
            const tableId = ar_deleteType === 'approved' ? 'approvedRequestsTable' : 'pendingRequestsTable';
            const row     = document.querySelector(`#${tableId} tr[data-request-id="${ar_deleteId}"]`);
            if (row) {
                ar_fadeRemove(row, () => {
                    if (ar_deleteType === 'request') {
                        const el = document.getElementById('pendingCount');
                        if (el) el.textContent = Math.max(0, parseInt(el.textContent || '0') - 1);
                    } else {
                        const el = document.getElementById('approvedCount');
                        if (el) el.textContent = Math.max(0, parseInt(el.textContent || '0') - 1);
                    }
                });
            }

            ar_showNotification('✅ ' + (ar_deleteType === 'approved' ? 'User' : 'Request') + ' deleted successfully.', 'success');
            ar_deleteId   = null;
            ar_deleteType = null;
        } else {
            ar_showNotification('❌ ' + (data.message || 'Failed to delete.'), 'error');
            btn.disabled  = false;
            btn.innerHTML = origHTML;
        }
    } catch (err) {
        console.error(err);
        ar_showNotification('❌ Network error. Please try again.', 'error');
        btn.disabled  = false;
        btn.innerHTML = origHTML;
    }
}

/* ═══════════════════════════════════════════════════════
   FILTER & RESET
═══════════════════════════════════════════════════════ */

function filterRequests() {
    const roleFilter = document.getElementById('roleFilter').value.toLowerCase();
    const deptFilter = document.getElementById('departmentFilter').value.toUpperCase();

    // Pending rows are always students — hide them entirely if a teacher/admin role filter is active
    document.querySelectorAll('#pendingRequestsTable tbody tr').forEach(row => {
        if (!row.cells.length) return;
        const dept      = (row.cells[3]?.textContent || '').trim().toUpperCase();
        const roleMatch = !roleFilter || roleFilter === 'student';
        const deptMatch = !deptFilter || dept.includes(deptFilter);
        row.style.display = (roleMatch && deptMatch) ? '' : 'none';
    });

    // Approved rows — filter by data-role and dept column (index 4)
    document.querySelectorAll('#approvedRequestsTable tbody tr').forEach(row => {
        if (!row.cells.length) return;
        const rowRole   = (row.dataset.role || '').toLowerCase();
        const dept      = (row.cells[4]?.textContent || '').trim().toUpperCase();
        const roleMatch = !roleFilter || rowRole === roleFilter;
        const deptMatch = !deptFilter || dept.includes(deptFilter);
        row.style.display = (roleMatch && deptMatch) ? '' : 'none';
    });
}

function resetFilters() {
    document.getElementById('roleFilter').value       = '';
    document.getElementById('departmentFilter').value  = '';
    document.querySelectorAll('#pendingRequestsTable tbody tr, #approvedRequestsTable tbody tr').forEach(row => {
        row.style.display = '';
    });
}

/* ═══════════════════════════════════════════════════════
   HELPERS
═══════════════════════════════════════════════════════ */

function ar_fadeRemove(el, afterRemove) {
    el.style.transition = 'opacity 0.35s, transform 0.35s';
    el.style.opacity    = '0';
    el.style.transform  = 'translateX(20px)';
    setTimeout(() => { el.remove(); if (afterRemove) afterRemove(); }, 360);
}

function ar_showNotification(message, type = 'info') {
    const colors = { success: '#10b981', error: '#ef4444', info: '#3b82f6' };
    const n = document.createElement('div');
    n.style.cssText = `
        position:fixed;top:20px;right:20px;z-index:20000;
        background:${colors[type] || colors.info};color:white;
        padding:14px 22px;border-radius:10px;font-size:14px;font-weight:500;
        box-shadow:0 6px 20px rgba(0,0,0,.2);
        animation:ar_slideIn .3s ease;max-width:360px;line-height:1.4;
    `;
    n.innerHTML = message;
    document.body.appendChild(n);
    setTimeout(() => {
        n.style.animation = 'ar_slideOut .3s ease forwards';
        setTimeout(() => n.remove(), 310);
    }, 4500);
}

function ar_escHtml(str) {
    return String(str ?? '')
        .replace(/&/g,'&amp;').replace(/</g,'&lt;')
        .replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

function ar_escAttr(str) {
    return String(str ?? '').replace(/'/g, "\\'");
}

/* ─── Animation keyframes ─── */
(function () {
    const s = document.createElement('style');
    s.textContent = `
        @keyframes ar_slideIn  { from{transform:translateX(420px);opacity:0} to{transform:translateX(0);opacity:1} }
        @keyframes ar_slideOut { from{transform:translateX(0);opacity:1} to{transform:translateX(420px);opacity:0} }
    `;
    document.head.appendChild(s);
})();
</script>