<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../../login.php");
    exit;
}

if (($_SESSION['role'] ?? '') !== 'student') {
    http_response_code(403);
    exit("Bạn không có quyền truy cập.");
}

require_once __DIR__ . '/../../config.php';
$topic_id = filter_input(
    INPUT_POST,
    'topic_id',
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

if (!$topic_id) {
    header("Location: L.php");
    exit;
}
$sql = "
    SELECT m.id, m.title, m.topic_id

    FROM materials m

    JOIN topics t ON t.id = m.topic_id

    WHERE m.skill = 'listening'

    AND m.topic_id = ?

    AND m.audio_path IS NOT NULL

    AND TRIM(m.audio_path) <> ''

    AND EXISTS (
        SELECT 1
        FROM questions q
        WHERE q.material_id = m.id
        AND q.skill = 'listening'
    )

    ORDER BY RAND() 

    LIMIT 1
";

$stmt = $conn->prepare($sql);

$stmt->bind_param("i", $topic_id);

$stmt->execute();

$result = $stmt->get_result();

$material = $result->fetch_assoc();
if (!$material) {
    exit("Chủ đề này chưa có bài nghe phù hợp.");
}

$_SESSION['listening_material_id'] = (int)$material['id'];

$_SESSION['listening_topic_id'] = (int)$material['topic_id'];

$_SESSION['listening_start_time'] = time();

header("Location: lamBaiNghe.php");
exit;