<?php
session_start(['gc_maxlifetime' => 3600]);

if (!isset($_SESSION['user_id'])) {
    header("Location: ../../login.php");
    exit;
}

if (($_SESSION['role'] ?? '') !== 'student') {
    http_response_code(403);
    exit("Bạn không có quyền truy cập.");
}

require_once __DIR__ . '/../../config.php';

// Nhận ID chủ đề
$topic_id = filter_input(
    INPUT_POST,
    'topic_id',
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

if (!$topic_id) {
    header("Location: R.php");
    exit;
}

// Lấy ID đề vừa làm của chủ đề này
$last_material_id = (int)(
    $_SESSION['last_reading'][$topic_id] ?? 0
);

// Random đề, ưu tiên đề khác đề vừa làm
$sql = "
    SELECT
        m.id,
        m.title,
        m.topic_id

    FROM materials m

    WHERE m.skill = 'reading'

    AND m.topic_id = ?

    AND m.content IS NOT NULL
    
    AND TRIM(m.content) <> ''

    AND EXISTS (
        SELECT 1
        FROM questions q
        WHERE q.material_id = m.id
        AND q.skill = 'reading'
    )

    ORDER BY
        (m.id = ?) ASC,
        RAND()

    LIMIT 1
";

$stmt = $conn->prepare($sql);

$stmt->bind_param(
    "ii",
    $topic_id,
    $last_material_id
);

$stmt->execute();

$result = $stmt->get_result();

$material = $result->fetch_assoc();

if (!$material) {
    exit("Chủ đề này chưa có bài đọc phù hợp.");
}

// Ghi nhớ đề vừa random
$_SESSION['last_reading'][$topic_id] =
    (int)$material['id'];

// Lưu thông tin đề hiện tại
$_SESSION['reading_material_id'] =
    (int)$material['id'];

$_SESSION['reading_topic_id'] =
    (int)$material['topic_id'];

$_SESSION['reading_start_time'] = time();
$_SESSION['reading_token'] = bin2hex(random_bytes(32));
$_SESSION['reading_owner'] = $_SESSION['user_id'];
$_SESSION['reading_draft'] = [];

// Chuyển sang trang làm bài
header("Location: lamBaiReading.php");
exit;