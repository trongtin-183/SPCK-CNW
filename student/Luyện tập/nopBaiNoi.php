<?php
session_start(['gc_maxlifetime' => 3600]);
// Quy ước tạm vì csdl.sql không khai báo bảng mã số.
const PRACTICE_TYPE = 1;
const SPEAKING_SKILL = 4;
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../login.php');
    exit;
}
if (($_SESSION['role'] ?? '') !== 'student') {
    http_response_code(403);
    exit('Bạn không có quyền truy cập.');
}
$uid = (int)$_SESSION['user_id'];

function speakingError(int $code, string $message): void {
    http_response_code($code);
    header('Content-Type: text/html; charset=utf-8');
    exit($message . ' <a href="lamBaiNoi.php">Quay lại bài nói</a>');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$_POST && !$_FILES) speakingError(413, 'Kiểm tra post_max_size trong php.ini.');
    $qid = (int)($_SESSION['speaking_question_id'] ?? 0);
    $token = $_POST['token'] ?? null;
    if ($qid < 1 || ($_SESSION['speaking_owner'] ?? null) !== $uid
        || ($_POST['question_id'] ?? null) !== (string)$qid
        || !is_string($token) || !isset($_SESSION['speaking_token'], $_SESSION['speaking_start_time'])
        || !hash_equals($_SESSION['speaking_token'], $token)) {
        speakingError(403, 'Lượt làm bài không hợp lệ hoặc đã nộp.');
    }

    $hash = hash('sha256', $token);
    require_once __DIR__.'/../audioStorage.php';
    try { $folder=studentAudioDir(); }
    catch (DomainException $e) { speakingError(500,$e->getMessage()); }
    if (isset($_POST['action']) || isset($_POST['draft_id'])) {
        speakingError(409,'Trang đã cập nhật. Tải lại trang trước khi nộp.');
    }
    $file = $_FILES['recording'] ?? [];
    if (($file['error'] ?? -1) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])
        || $file['size'] < 100 || $file['size'] > 32*1024*1024) {
        speakingError(422, 'Không nhận được bản ghi hợp lệ. Kiểm tra giới hạn tải lên trong php.ini (tối đa 32 MB).');
    }
    $head = file_get_contents($file['tmp_name'], false, null, 0, 8192);
    if (str_starts_with($head, "\x1a\x45\xdf\xa3") && str_contains($head,'webm') && str_contains($head,'A_OPUS')) {
        $ext = 'webm';
    } elseif (str_starts_with($head, 'OggS') && str_contains($head,'OpusHead')) {
        $ext = 'ogg';
    } else {
        speakingError(415, 'Hãy ghi âm bằng Chrome, Edge hoặc Firefox (WebM/Ogg Opus).');
    }
    $name='luyen_' . bin2hex(random_bytes(20)) . '.' . $ext;
    $dest=$folder.DIRECTORY_SEPARATOR.$name;
    if (!move_uploaded_file($file['tmp_name'],$dest)) {
        speakingError(500,'Không ghi được bản thu vào audioStudent. Hãy thử lại.');
    }
    $path=studentRelativePath($dest);
    $inTransaction=false;
    $committing=false;
    try {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        require_once __DIR__ . '/../../config.php';
        $conn->set_charset('utf8mb4');
        $conn->query("SET time_zone = '+07:00'");
        $start = (int)$_SESSION['speaking_start_time'];
        $end = time();
        $type = PRACTICE_TYPE;
        $skill = SPEAKING_SKILL;
        $conn->begin_transaction();
        $inTransaction=true;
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
            VALUES (?, 'speaking', 40, FROM_UNIXTIME(?), FROM_UNIXTIME(?), ?)
        ");
        $stmt->bind_param("iiii", $id, $start, $end, $end);
        $stmt->execute();

        $stmt = $conn->prepare("
            INSERT INTO attempt_questions
                (attempt_id, question_id, skill, position, question_type, content_snapshot)
            SELECT ?, id, skill, 1, question_type, content
            FROM questions
            WHERE id = ? AND skill = 'speaking' AND question_type = 'speaking_prompt'
        ");
        $stmt->bind_param("ii", $id, $qid);
        $stmt->execute();
        if ($conn->affected_rows !== 1) {
            throw new RuntimeException('Không tìm thấy đề Speaking.');
        }
        $stmt = $conn->prepare("
            INSERT INTO attempt_answers (attempt_id, question_id, audio_path, saved_at)
            VALUES (?, ?, ?, FROM_UNIXTIME(?))
        ");
        $stmt->bind_param("iisi", $id, $qid, $path, $end);
        $stmt->execute();
        $committing=true;
        $conn->commit();
    } catch (Throwable $error) {
        // Nếu chưa gửi COMMIT, trình duyệt còn bản nháp để nộp lại.
        if (!$committing) @unlink($dest);
        if ($inTransaction) {
            try { $conn->rollback(); } catch (Throwable $ignored) {}
        }
        error_log('Speaking submission: ' . $error->getMessage());
        speakingError(500, 'Chưa xác nhận được việc lưu bài. Hãy kiểm tra kết nối và nhật ký lỗi PHP.');
    }

    $_SESSION['speaking_receipt'] = [
        'user' => $uid, 'id' => $id,
        'key' => $hash
    ];
    unset($_SESSION['practice_audio'], $_SESSION['speaking_question_id'], $_SESSION['speaking_topic_id'],
          $_SESSION['speaking_start_time'], $_SESSION['speaking_token'], $_SESSION['speaking_owner']);
    header('Location: nopBaiNoi.php', true, 303);
    exit;
}

$receipt = $_SESSION['speaking_receipt'] ?? null;
if (!$receipt || $receipt['user'] !== $uid) {
    header('Location: S.php');
    exit;
}
?>
<!doctype html>
<html lang="vi">
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Đã nộp bài nói</title>
<main style="font:18px/1.6 system-ui;max-width:36rem;margin:12vh auto;padding:1rem">
    <h1>Đã nộp bài nói thành công</h1>
    <p>Mã bài nộp <strong>#<?= (int)$receipt['id'] ?></strong></p>
    <p>Trạng thái khi nộp <strong>Chờ giảng viên chấm</strong></p>
    <a href="S.php">Quay lại danh sách chủ đề</a>
</main>
<script>
const req = indexedDB.open('SpeakingPractice', 1);
req.onupgradeneeded = () => req.result.createObjectStore('clips');
req.onsuccess = () => {
    const tx = req.result.transaction('clips','readwrite');
    tx.objectStore('clips').delete(IDBKeyRange.bound([<?= json_encode($receipt['key']) ?>,0], [<?= json_encode($receipt['key']) ?>,Number.MAX_SAFE_INTEGER]));
};
</script>
</html>
