<?php
require_once __DIR__ . '/../../../config/db.php';
require_once __DIR__ . '/../../../includes/security.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'teacher') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

header('Content-Type: application/json');
$teacher_id = (int)$_SESSION['user_id'];
$input      = json_decode(file_get_contents('php://input'), true);
$class_id   = (int)($input['class_id']  ?? 0);
$records    = $input['records']          ?? [];
$att_date   = trim($input['attendance_date'] ?? date('Y-m-d'));

// Validate date
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $att_date)) {
    $att_date = date('Y-m-d');
}
// Don't allow future dates
if ($att_date > date('Y-m-d')) {
    echo json_encode(['success' => false, 'message' => 'Cannot submit attendance for a future date.']);
    exit();
}

if (!$class_id || empty($records)) {
    echo json_encode(['success' => false, 'message' => 'Missing class or attendance data']);
    exit();
}

// Verify teacher owns this class
$chk = $conn->prepare('SELECT id FROM class_sections WHERE id=? AND teacher_id=?');
$chk->bind_param('ii', $class_id, $teacher_id);
$chk->execute();
$chk->store_result();
if ($chk->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Class not found or access denied']);
    exit();
}
$chk->close();

$valid_statuses = ['present', 'late', 'absent', 'excused'];
$inserted = 0;
$check_in = date('H:i:s');

// Prepare two statements: one with check_in_time, one without (for null handling)
$stmt_with_time = $conn->prepare(
    'INSERT INTO attendance_records (student_id, class_section_id, attendance_date, status, check_in_time, marked_by)
     VALUES (?, ?, ?, ?, ?, ?)
     ON DUPLICATE KEY UPDATE status=VALUES(status), check_in_time=VALUES(check_in_time), marked_by=VALUES(marked_by)'
);

$stmt_without_time = $conn->prepare(
    'INSERT INTO attendance_records (student_id, class_section_id, attendance_date, status, marked_by)
     VALUES (?, ?, ?, ?, ?)
     ON DUPLICATE KEY UPDATE status=VALUES(status), check_in_time=NULL, marked_by=VALUES(marked_by)'
);

foreach ($records as $rec) {
    $student_id = (int)($rec['student_id'] ?? 0);
    $status     = $rec['status'] ?? 'present';
    if (!$student_id || !in_array($status, $valid_statuses)) continue;
    
    // Use appropriate statement based on status
    if (in_array($status, ['present', 'late'])) {
        $stmt_with_time->bind_param('iisssi', $student_id, $class_id, $att_date, $status, $check_in, $teacher_id);
        if ($stmt_with_time->execute()) $inserted++;
    } else {
        $stmt_without_time->bind_param('iissi', $student_id, $class_id, $att_date, $status, $teacher_id);
        if ($stmt_without_time->execute()) $inserted++;
    }
}
$stmt_with_time->close();
$stmt_without_time->close();

echo json_encode([
    'success' => true,
    'message' => "Attendance saved for $inserted student(s) on $att_date.",
]);
