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
$class_id   = (int)($input['class_id'] ?? 0);
$att_date   = trim($input['attendance_date'] ?? date('Y-m-d'));

// Validate date format
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $att_date)) {
    $att_date = date('Y-m-d');
}

if (!$class_id) {
    echo json_encode(['success' => false, 'message' => 'Invalid class ID']);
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

// Get students enrolled in this class with any existing attendance for the selected date
$stmt = $conn->prepare(
    'SELECT u.id, u.first_name, u.last_name, u.id_number,
            ar.status AS existing_status
     FROM class_enrollments ce
     JOIN users u ON ce.student_id = u.id
     LEFT JOIN attendance_records ar
           ON  ar.student_id       = u.id
           AND ar.class_section_id = ?
           AND ar.attendance_date  = ?
     WHERE ce.class_section_id = ?
       AND ce.status = "active"
       AND u.is_active = 1
     ORDER BY u.first_name, u.last_name'
);
$stmt->bind_param('isi', $class_id, $att_date, $class_id);
$stmt->execute();
$result   = $stmt->get_result();
$students = [];
while ($row = $result->fetch_assoc()) {
    $students[] = [
        'id'              => $row['id'],
        'first_name'      => $row['first_name'],
        'last_name'       => $row['last_name'],
        'id_number'       => $row['id_number'],
        'existing_status' => $row['existing_status'] ?? 'present',
    ];
}
$stmt->close();

echo json_encode(['success' => true, 'students' => $students, 'attendance_date' => $att_date]);
