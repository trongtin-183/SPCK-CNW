<?php
require __DIR__ . '/examCore.php';
$uid = authExam(['student', 'teacher']);
$id = (int)($_GET['id'] ?? 0);
$a = one('SELECT a.*,e.created_by FROM attempts a LEFT JOIN exams e ON a.exam_id=e.id WHERE a.id=?', $id);
$teacher = $_SESSION['role'] === 'teacher';
if (!$a || ($teacher ? ((($a['session_id'] !== null || $a['exam_id'] !== null) && $a['created_by'] != $uid) || !$a['submitted_at']) : $a['user_id'] != $uid)) {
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
} else {
    $row = one("SELECT a.audio_path,a.answer FROM attempt_answers a
        JOIN attempt_questions q USING(attempt_id,question_id)
        WHERE a.attempt_id=? AND a.question_id=? AND q.skill='speaking'",
        $id,(int)($_GET['q'] ?? 0));
    $path=$row['audio_path'] ?? '';
    $preview=(!$teacher && $a['status']==='in_progress') ? draftFile($row['answer'] ?? null) : null;
}
if ($mp3) {
    $path = $path ? realpath($path) : false;
    if (!$path || !is_file($path) || dirname($path)!==privateDir() || strtolower(pathinfo($path,PATHINFO_EXTENSION))!=='mp3') {
        http_response_code(404); exit;
    }
} else {
    $path = $preview ?? resolveRecording($path);
    if (!$path) { http_response_code(404); exit; }
}
$mime = ['mp3'=>'audio/mpeg','webm'=>'audio/webm','ogg'=>'audio/ogg','wav'=>'audio/wav'];
header('X-Content-Type-Options: nosniff');
header('Content-Type: '.$mime[strtolower(pathinfo($path,PATHINFO_EXTENSION))]);
$size = filesize($path);
$start = 0;
$end = $size - 1;
header('Cache-Control: private, no-store');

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
