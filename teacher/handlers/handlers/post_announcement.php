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

$title           = trim($input['title']            ?? '');
$content_body    = trim($input['content']          ?? '');
$class_section_id = isset($input['class_section_id']) && $input['class_section_id'] !== '' 
                    ? (int)$input['class_section_id'] : null;
$priority        = $input['priority'] ?? 'normal';

if (empty($title) || empty($content_body)) {
    echo json_encode(['success' => false, 'message' => 'Title and content are required.']);
    exit();
}
if (!in_array($priority, ['normal', 'important', 'urgent'])) {
    $priority = 'normal';
}
if (strlen($title) > 150) {
    echo json_encode(['success' => false, 'message' => 'Title must be 150 characters or less.']);
    exit();
}

// If class_section_id specified, verify teacher owns it
if ($class_section_id) {
    $chk = $conn->prepare('SELECT id FROM class_sections WHERE id=? AND teacher_id=?');
    $chk->bind_param('ii', $class_section_id, $teacher_id);
    $chk->execute(); $chk->store_result();
    if ($chk->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Class not found or access denied.']);
        exit();
    }
    $chk->close();
}

$stmt = $conn->prepare(
    'INSERT INTO announcements (title, content, author_id, class_section_id, priority, created_at)
     VALUES (?, ?, ?, ?, ?, NOW())'
);
$stmt->bind_param('ssisi', $title, $content_body, $teacher_id, $class_section_id, $priority);

if ($stmt->execute()) {
    $new_id = $stmt->insert_id;
    $stmt->close();
    // Fetch the newly created announcement for return
    $fetch = $conn->prepare(
        'SELECT a.id, a.title, a.content, a.priority, a.created_at,
                CONCAT(u.first_name," ",u.last_name) AS author,
                s.subject_name, cs.section_name
         FROM announcements a
         JOIN users u ON a.author_id=u.id
         LEFT JOIN class_sections cs ON a.class_section_id=cs.id
         LEFT JOIN subjects s ON cs.subject_id=s.id
         WHERE a.id=?'
    );
    $fetch->bind_param('i', $new_id);
    $fetch->execute();
    $announcement = $fetch->get_result()->fetch_assoc();
    $fetch->close();
    echo json_encode(['success' => true, 'message' => 'Announcement posted!', 'announcement' => $announcement]);
} else {
    $stmt->close();
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $conn->error]);
}
