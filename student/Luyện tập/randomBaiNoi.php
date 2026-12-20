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

if (!isset($_SESSION['s_csrf']) || !is_string($_POST['csrf'] ?? null)
    || !hash_equals($_SESSION['s_csrf'], $_POST['csrf'])) {
    header('Location: S.php');
    exit;
}
// Nhận ID chủ đề
$topic_id = filter_input(
    INPUT_POST,
    'topic_id',
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

if (!$topic_id) {
    header("Location: S.php");
    exit;
}

// Lấy ID đề vừa làm của chủ đề này
$last_question_id = (int)(
    $_SESSION['last_speaking'][$topic_id] ?? 0
);

// Random đề, ưu tiên đề khác đề vừa làm
$sql = "
    SELECT
        q.id,
        q.topic_id

    FROM questions q

    WHERE q.skill = 'speaking'
    AND q.question_type = 'speaking_prompt'

    AND q.topic_id = ?

    AND q.content IS NOT NULL
    
    AND TRIM(q.content) <> ''

    ORDER BY
        (q.id = ?) ASC,
        RAND()

    LIMIT 1
";

$stmt = $conn->prepare($sql);

$stmt->bind_param(
    "ii",
    $topic_id,
    $last_question_id
);

$stmt->execute();

$result = $stmt->get_result();

$question = $result->fetch_assoc();

if (!$question) {
    exit("Chủ đề này chưa có bài nói phù hợp.");
}
// Ghi nhớ đề vừa random để tránh trùng
$_SESSION['last_speaking'][$topic_id] =
    (int)$question['id'];

$_SESSION['speaking_owner'] = (int)$_SESSION['user_id'];
// Lưu ID câu hỏi Speaking
$_SESSION['speaking_question_id'] =
    (int)$question['id'];

// Lưu ID chủ đề
$_SESSION['speaking_topic_id'] =
    (int)$question['topic_id'];

// Lưu thời gian bắt đầu làm bài
$_SESSION['speaking_start_time'] = time();

// Tạo token cho lần nộp bài
$_SESSION['speaking_token'] = bin2hex(random_bytes(32));

// Đóng truy vấn
$stmt->close();

// Chuyển sang trang làm bài nói
header("Location: lamBaiNoi.php");
exit;