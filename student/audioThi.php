<?php
require __DIR__.'/examCore.php';
require_once __DIR__.'/audioStorage.php';

$uid = authExam(['student', 'teacher']);
$id = (int)($_GET['id'] ?? 0);
$teacher = $_SESSION['role'] === 'teacher';
$attempt = one('SELECT a.*, e.created_by FROM attempts a
    LEFT JOIN exams e ON e.id=a.exam_id WHERE a.id=?', $id);

// Thí sinh chỉ nghe bài của mình. Giảng viên chỉ mở bài đã nộp và được phân quyền.
if (!$attempt) {
    http_response_code(404);
    exit;
}
$official = $attempt['session_id'] !== null || $attempt['exam_id'] !== null;
if ($teacher) {
    $allowed = $attempt['submitted_at'] && (!$official || $attempt['created_by'] == $uid);
} else {
    $allowed = $attempt['user_id'] == $uid;
}
if (!$allowed) {
    http_response_code(403);
    exit;
}
// Listening chính thức. Chỉ lấy bản sao của đề đã cấp.
if (isset($_GET['part'])) {
    if ($teacher) { http_response_code(403); exit; }
    $current = tx(fn() => advance($id, $uid));
    if (($current['skill'] ?? '') !== 'listening') { http_response_code(403); exit; }
    $material = one("SELECT audio_path_snapshot FROM attempt_materials
        WHERE attempt_id=? AND skill='listening' AND part_no=?", $id, (int)$_GET['part']);
    $name = basename(str_replace(chr(92), '/', $material['audio_path_snapshot'] ?? ''));
    $folder = privateDir();
    $path = preg_match('~^[a-f0-9]{64}[.]mp3$~D', $name) ? realpath($folder.'/'.$name) : false;
    if (!$path || dirname($path) !== $folder || basename($path) !== $name) {
        http_response_code(404);
        exit;
    }
    guiAmThanh($path);
}
// Speaking luyện tập và thi. Đường dẫn do máy chủ đọc từ MySQL.
$row = one("SELECT a.audio_path, a.answer FROM attempt_answers a
    JOIN attempt_questions q USING(attempt_id,question_id)
    WHERE a.attempt_id=? AND a.question_id=? AND q.skill='speaking'",
    $id, (int)($_GET['q'] ?? 0));
$path = playbackRecording($row['audio_path'] ?? '');
if (!$teacher && $attempt['status'] === 'in_progress' && function_exists('draftFile')) {
    $path = draftFile($row['answer'] ?? null) ?? $path;
}
if (!$path) { http_response_code(404); exit; }
guiAmThanh($path);