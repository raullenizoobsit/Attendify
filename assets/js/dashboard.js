// ===================================================
// ATTENDIFY — dashboard.js (fixed)
// ===================================================

// ── Theme ──────────────────────────────────────────
function initializeTheme() {
    const savedTheme = localStorage.getItem('theme');
    if (savedTheme === 'dark') {
        document.documentElement.classList.add('dark-mode');
    } else {
        document.documentElement.classList.remove('dark-mode');
    }
    updateThemeIcon();
}

function toggleTheme() {
    const dark = document.documentElement.classList.toggle('dark-mode');
    localStorage.setItem('theme', dark ? 'dark' : 'light');
    updateThemeIcon();
}

function updateThemeIcon() {
    const icon = document.getElementById('theme-icon');
    if (!icon) return;
    const dark = document.documentElement.classList.contains('dark-mode');
    icon.classList.toggle('fa-sun',  dark);
    icon.classList.toggle('fa-moon', !dark);
}

// ── Sidebar ─────────────────────────────────────────
function initializeSidebar() {
    const collapsed = localStorage.getItem('sidebarCollapsed') === 'true';
    const sidebar    = document.querySelector('.sidebar');
    const main       = document.querySelector('.main-content');
    if (!sidebar || !main) return;
    if (collapsed && window.innerWidth > 768) {
        sidebar.classList.add('collapsed');
        main.classList.add('expanded');
    }
}

function toggleSidebar() {
    const sidebar = document.querySelector('.sidebar');
    const main    = document.querySelector('.main-content');
    if (!sidebar || !main) return;
    if (window.innerWidth <= 768) {
        sidebar.classList.toggle('active');
    } else {
        const collapsed = sidebar.classList.toggle('collapsed');
        main.classList.toggle('expanded');
        localStorage.setItem('sidebarCollapsed', collapsed);
    }
}

function closeSidebarOnClickOutside(e) {
    const sidebar = document.querySelector('.sidebar');
    const toggle  = document.querySelector('.sidebar-toggle');
    if (!sidebar || !toggle) return;
    if (window.innerWidth <= 768 && !sidebar.contains(e.target) && !toggle.contains(e.target)) {
        sidebar.classList.remove('active');
    }
}

// ── Date ─────────────────────────────────────────────
function updateDate() {
    const el = document.getElementById('current-date');
    if (!el) return;
    el.textContent = new Date().toLocaleDateString('en-US', {weekday:'long',year:'numeric',month:'long',day:'numeric'});
}

// ── Section switching ────────────────────────────────
const SECTION_TITLES = {
    'dashboard':          'Dashboard',
    'my-attendance':      'My Attendance',
    'attendance-history': 'Attendance History',
    'file-appeal':        'File Appeal',
    'my-appeals':         'My Appeals',
    'announcements':      'Announcements',
    'profile':            'My Profile',
    'take-attendance':    'Take Attendance',
    'class-attendance':   'Class Attendance',
    'students':           'Students',
    'appeals':            'Attendance Appeals',
    'reports':            'Reports',
    'access-requests':    'Access Requests',
    'manage-students':    'Manage Students',
    'manage-teachers':    'Manage Teachers',
    'classes':            'Classes / Subjects',
    'attendance-records': 'Attendance Records',
    'settings':           'System Settings',
};

function switchSection(sectionId, event) {
    if (event) event.preventDefault();

    document.querySelectorAll('.section').forEach(s => s.classList.remove('active'));
    document.querySelectorAll('.nav-link').forEach(l => l.classList.remove('active'));

    const section = document.getElementById(sectionId);
    if (section) section.classList.add('active');

    if (event) {
        const nav = event.target.closest('.nav-link');
        if (nav) nav.classList.add('active');
    }

    const title = document.getElementById('page-title');
    if (title) title.textContent = SECTION_TITLES[sectionId] || 'Dashboard';

    if (window.innerWidth <= 768) {
        document.querySelector('.sidebar')?.classList.remove('active');
    }
}

// ── User/notification menus ───────────────────────────
function toggleUserMenu() {}
function toggleNotifications() {}
function handleLogout() {}

// ── Take Attendance ───────────────────────────────────
let currentClassId = null;
let attendanceData = {};
let attendanceDate = null;
let selectedClassBtn = null;

function loadClassStudents(classId, btn) {
    // Highlight selected button
    if (selectedClassBtn) selectedClassBtn.classList.replace('btn-primary','btn-secondary');
    if (btn) { btn.classList.replace('btn-secondary','btn-primary'); selectedClassBtn = btn; }

    // Show class label and actions if elements exist
    const label = document.getElementById('attendance-class-label');
    const nameEl = document.getElementById('attendance-class-name');
    if (btn && label && nameEl) {
        nameEl.textContent = btn.textContent.trim();
        label.style.display = 'block';
    }

    // Show table and actions
    const tableWrap = document.getElementById('attendance-table-wrap');
    const actions = document.getElementById('attendance-actions');
    if (tableWrap) tableWrap.style.display = '';
    if (actions) actions.style.display = 'flex';

    currentClassId = classId;
    const tbody = document.getElementById('attendance-tbody');
    if (!tbody) return;
    tbody.innerHTML = '<tr><td colspan="4" style="text-align:center;"><i class="fas fa-spinner fa-spin"></i> Loading students...</td></tr>';

    // Get attendance date from input if available
    const dateInput = document.getElementById('attendance-date');
    const date = dateInput?.value || new Date().toISOString().split('T')[0];
    attendanceDate = date;

    fetch('handlers/load_class_students.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({class_id: classId, attendance_date: date})
    })
    .then(r => r.json())
    .then(data => {
        tbody.innerHTML = '';
        attendanceData  = {};

        if (!data.success || !data.students || data.students.length === 0) {
            tbody.innerHTML = '<tr><td colspan="4" style="text-align:center;">No active students in this class.</td></tr>';
            return;
        }

        data.students.forEach(s => {
            const existing = s.existing_status || 'present';
            attendanceData[s.id] = {name: s.first_name + ' ' + s.last_name, status: existing};
            const badgeClass = {present:'badge-success', late:'badge-warning', absent:'badge-danger', excused:'badge-secondary'}[existing] || 'badge-secondary';
            const badgeText = existing.charAt(0).toUpperCase() + existing.slice(1);
            tbody.innerHTML += `
            <tr>
                <td>${s.first_name} ${s.last_name}</td>
                <td>${s.id_number}</td>
                <td>
                    <select class="form-input" style="width:auto;padding:6px;" onchange="changeAttendanceStatus(${s.id},this.value)">
                        <option value="present" ${existing==='present'?'selected':''}>Present</option>
                        <option value="late" ${existing==='late'?'selected':''}>Late</option>
                        <option value="absent" ${existing==='absent'?'selected':''}>Absent</option>
                        <option value="excused" ${existing==='excused'?'selected':''}>Excused</option>
                    </select>
                </td>
                <td><span class="badge ${badgeClass}" id="status-${s.id}">${badgeText}</span></td>
            </tr>`;
        });
    })
    .catch(() => {
        tbody.innerHTML = '<tr><td colspan="4" style="text-align:center;color:#ef4444;">Error loading students. Check your connection.</td></tr>';
    });
}

function changeAttendanceStatus(studentId, status) {
    if (attendanceData[studentId]) attendanceData[studentId].status = status;
    const badge = document.getElementById('status-' + studentId);
    if (!badge) return;
    const cls  = {present:'badge-success', late:'badge-warning', absent:'badge-danger', excused:'badge-secondary'};
    const text = {present:'Present', late:'Late', absent:'Absent', excused:'Excused'};
    badge.className = 'badge ' + (cls[status] || 'badge-secondary');
    badge.textContent = text[status] || status;
}

function markAll(status) {
    document.querySelectorAll('#attendance-tbody select').forEach(sel => {
        sel.value = status;
        const id = parseInt(sel.closest('tr').querySelector('[id^=status-]').id.split('-')[1]);
        changeAttendanceStatus(id, status);
    });
}

function submitAttendance() {
    if (!currentClassId) { alert('Please select a class first.'); return; }
    if (Object.keys(attendanceData).length === 0) { alert('No students loaded.'); return; }

    const records = Object.entries(attendanceData).map(([id, d]) => ({student_id: id, status: d.status}));
    const dateToSubmit = attendanceDate || new Date().toISOString().split('T')[0];

    fetch('handlers/submit_attendance.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({class_id: currentClassId, records, attendance_date: dateToSubmit})
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            showToast(data.message || 'Attendance submitted!', 'success');
            resetAttendanceForm();
        } else {
            alert('Error: ' + (data.message || 'Failed to submit.'));
        }
    })
    .catch(() => alert('Network error. Please try again.'));
}

function resetAttendanceForm() {
    currentClassId = null;
    attendanceData = {};
    attendanceDate = null;
    const tbody = document.getElementById('attendance-tbody');
    if (tbody) tbody.innerHTML = '<tr><td colspan="4" style="text-align:center;">Select a class to view students</td></tr>';
    
    const tableWrap = document.getElementById('attendance-table-wrap');
    const actions = document.getElementById('attendance-actions');
    const label = document.getElementById('attendance-class-label');
    if (tableWrap) tableWrap.style.display = 'none';
    if (actions) actions.style.display = 'none';
    if (label) label.style.display = 'none';
    
    if (selectedClassBtn) { 
        selectedClassBtn.classList.replace('btn-primary','btn-secondary'); 
        selectedClassBtn = null; 
    }
}

// ── Post Announcement ─────────────────────────────────
function postAnnouncement(event) {
    event.preventDefault();

    const title          = document.getElementById('announcement-title')?.value.trim();
    const content        = document.getElementById('announcement-content')?.value.trim();
    const classSectionId = document.getElementById('announcement-class')?.value || '';
    const priority       = document.getElementById('announcement-priority')?.value || 'normal';

    if (!title || !content) { alert('Please fill in both title and message.'); return; }

    fetch('handlers/post_announcement.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({title, content, class_section_id: classSectionId, priority})
    })
    .then(r => {
        if (!r.ok) throw new Error(`HTTP ${r.status}`);
        return r.text().then(text => {
            try {
                return JSON.parse(text);
            } catch (e) {
                console.error('Response text:', text);
                throw new Error('Invalid JSON response: ' + e.message);
            }
        });
    })
    .then(data => {
        if (data.success) {
            prependAnnouncement(data.announcement);
            document.getElementById('announcement-form')?.reset();
            showToast('Announcement posted!', 'success');
        } else {
            alert('Error: ' + (data.message || 'Unknown error'));
        }
    })
    .catch(err => {
        console.error('Announcement post error:', err);
        alert('Error posting announcement: ' + err.message);
    });
}

function prependAnnouncement(a) {
    const list = document.querySelector('.announcements-list');
    if (!list) return;
    const item     = document.createElement('div');
    item.className = 'announcement-item';
    const d = new Date(a.created_at);
    item.innerHTML = `<div class="announcement-title">${a.title}</div>
        <div class="announcement-date">${d.toLocaleString('en-US',{month:'long',day:'numeric',year:'numeric',hour:'numeric',minute:'2-digit'})}</div>`;
    list.prepend(item);
}

// ── Toast notification ────────────────────────────────
function showToast(message, type = 'info') {
    let toast = document.getElementById('attendify-toast');
    if (!toast) {
        toast = document.createElement('div');
        toast.id = 'attendify-toast';
        toast.style.cssText = 'position:fixed;top:20px;right:20px;padding:14px 22px;border-radius:10px;font-weight:600;font-size:13px;z-index:99999;color:white;box-shadow:0 8px 24px rgba(0,0,0,.2);transition:opacity .3s,transform .3s;';
        document.body.appendChild(toast);
    }
    toast.style.background = type === 'success' ? '#10b981' : type === 'error' ? '#ef4444' : '#3b82f6';
    toast.textContent = message;
    toast.style.opacity = '1';
    toast.style.transform = 'translateY(0)';
    clearTimeout(toast._hide);
    toast._hide = setTimeout(() => { toast.style.opacity = '0'; toast.style.transform = 'translateY(-10px)'; }, 3000);
}

// ── Init ──────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
    initializeTheme();
    initializeSidebar();
    updateDate();
    document.addEventListener('click', closeSidebarOnClickOutside);
});

window.addEventListener('resize', () => {
    if (window.innerWidth > 768) document.querySelector('.sidebar')?.classList.remove('active');
});
