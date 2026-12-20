<?php
session_start();

const PRACTICE_TYPE = 1;
const WRITING_SKILL = 3;
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../login.php');
    exit;
}
if (($_SESSION['role'] ?? '') !== 'student') {
    http_response_code(403);
    exit('Bạn không có quyền truy cập.');
}
$uid = (int)$_SESSION['user_id'];

function writingError(int $code, string $message): void {
    http_response_code($code);
    header('Content-Type: text/html; charset=utf-8');
    exit($message . ' <a href="lamBaiViet.php">Quay lại bài viết</a>');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $qid = (int)($_SESSION['writing_question_id'] ?? 0);
    $token = $_POST['token'] ?? null;
    if ($qid < 1 || ($_SESSION['writing_owner'] ?? null) !== $uid
        || ($_POST['question_id'] ?? null) !== (string)$qid
        || !is_string($token) || !isset($_SESSION['writing_token'], $_SESSION['writing_start_time'])
        || !hash_equals($_SESSION['writing_token'], $token)) {
        writingError(403, 'Lượt làm bài không hợp lệ hoặc đã nộp.');
    }

    $answer = $_POST['answer'] ?? null;
    if (!is_string($answer) || trim($answer) === '') {
        writingError(422, 'Bạn chưa nhập nội dung bài viết.');
    }
    $hash = hash('sha256', $token);
    try {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        require_once __DIR__ . '/../../config.php';
        $conn->set_charset('utf8mb4');
        $start = (int)$_SESSION['writing_start_time'];
        $end = time();
        $type = PRACTICE_TYPE;
        $skill = WRITING_SKILL;
        $conn->begin_transaction();
        $stmt = $conn->prepare("
            INSERT INTO attempts
                (user_id, attempt_type, skill, started_at, ended_at, submitted_at, status)
            VALUES (?, ?, ?, FROM_UNIXTIME(?), FROM_UNIXTIME(?), FROM_UNIXTIME(?), 'pending')
        ");
        $stmt->bind_param("iiiiii", $uid, $type, $skill, $start, $end, $end);
        $stmt->execute();
        $id = $conn->insert_id;

        $stmt = $conn->prepare("
            INSERT INTO attempt_sections
                (attempt_id, skill, duration_minutes, started_at, ended_at, submitted_at)
            VALUES (?, 'writing', 40, FROM_UNIXTIME(?), FROM_UNIXTIME(?), ?)
        ");
        $stmt->bind_param("iiii", $id, $start, $end, $end);
        $stmt->execute();

        $stmt = $conn->prepare("
            INSERT INTO attempt_questions
                (attempt_id, question_id, skill, position, question_type, content_snapshot)
            SELECT ?, id, skill, 1, question_type, content
            FROM questions
            WHERE id = ? AND skill = 'writing' AND question_type = 'writing_prompt'
        ");
        $stmt->bind_param("ii", $id, $qid);
        $stmt->execute();
        if ($conn->affected_rows !== 1) {
            throw new RuntimeException('Không tìm thấy đề Writing.');
        }
        $stmt = $conn->prepare("
            INSERT INTO attempt_answers (attempt_id, question_id, answer)
            VALUES (?, ?, ?)
        ");
        $stmt->bind_param("iis", $id, $qid, $answer);
        $stmt->execute();
        $conn->commit();
    } catch (Throwable $error) {
        if (isset($conn) && !$conn->connect_errno) {
            $conn->rollback();
        }
        error_log('Writing submission: ' . $error->getMessage());
        writingError(500, 'Chưa xác nhận được việc lưu bài. Hãy kiểm tra kết nối và nhật ký lỗi PHP.');
    }

    $_SESSION['writing_receipt'] = [
        'user' => $uid, 'id' => $id,
        'key' => "writing_draft_{$uid}_{$qid}_{$hash}"
    ];
    unset($_SESSION['writing_question_id'], $_SESSION['writing_topic_id'],
          $_SESSION['writing_start_time'], $_SESSION['writing_token'], $_SESSION['writing_owner']);
    header('Location: nopBaiViet.php', true, 303);
    exit;
}

$receipt = $_SESSION['writing_receipt'] ?? null;
if (!$receipt || $receipt['user'] !== $uid) {
    header('Location: W.php');
    exit;
}
?>
<!doctype html>
<html lang="vi">
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Đã nộp bài viết</title>
<main style="font:18px/1.6 system-ui;max-width:36rem;margin:12vh auto;padding:1rem">
    <h1>Đã nộp bài viết thành công</h1>
    <p>Mã bài nộp <strong>#<?= (int)$receipt['id'] ?></strong></p>
    <p>Trạng thái khi nộp <strong>Chờ giảng viên chấm</strong></p>
    <a href="W.php">Quay lại danh sách chủ đề</a>
</main>
<script>
try { localStorage.removeItem(<?= json_encode($receipt['key']) ?>); } catch (error) {}
</script>
</html>
