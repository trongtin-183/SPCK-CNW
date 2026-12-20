<?php
require __DIR__ . '/examCore.php';
$uid = authExam(['student', 'teacher']);
$id = (int)($_GET['id'] ?? 0);
$a = one('SELECT a.*,e.created_by FROM attempts a JOIN exams e ON a.exam_id=e.id WHERE a.id=? AND a.session_id IS NOT NULL', $id);
$teacher = $_SESSION['role'] === 'teacher';
if (!$a || ($teacher ? ($a['created_by'] != $uid || !$a['submitted_at']) : $a['user_id'] != $uid)) {
    http_response_code(403);
    exit;
}
$mp3 = isset($_GET['part']);
if ($mp3) {
    $state = tx(fn() => advance($id, $uid));
    if (($state['skill'] ?? '') !== 'listening') {
        http_response_code(403);
        exit;
    }
    $path = one("SELECT audio_path_snapshot path FROM attempt_materials WHERE attempt_id=? AND skill='listening' AND part_no=?", $id, (int)$_GET['part'])['path'] ?? '';
} else $path = one('SELECT audio_path FROM attempt_answers WHERE attempt_id=? AND question_id=?', $id, (int)($_GET['q'] ?? 0))['audio_path'] ?? '';
if (!$path || !is_file($path) || dirname(realpath($path)) !== privateDir()) {
    http_response_code(404);
    exit;
}
$size = filesize($path);
$start = 0;
$end = $size - 1;
header('Cache-Control: private, no-store');
header('Content-Type: audio/' . ($mp3 ? 'mpeg' : 'wav'));
header('Accept-Ranges: bytes');
if (preg_match('/^bytes=(\d+)-(\d*)$/D', $_SERVER['HTTP_RANGE'] ?? '', $m)) {
    $start = (int)$m[1];
    if ($m[2] !== '') $end = min($end, (int)$m[2]);
    if ($start > $end) {
        http_response_code(416);
        exit;
    }
    http_response_code(206);
    header("Content-Range: bytes $start-$end/$size");
}
header('Content-Length: ' . ($end - $start + 1));
$f = fopen($path, 'rb');
fseek($f, $start);
stream_copy_to_stream($f, fopen('php://output', 'wb'), $end - $start + 1);
