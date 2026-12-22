<?php
session_start();
require_once __DIR__ . '/../database.php';
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'teacher') {
    header('Location: ../index.php');
    exit;
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$teacherId = (int) $_SESSION['user_id'];

function h($value){
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$attemptId = filter_var($_GET['attempt_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$skill = $_GET['skill'] ?? '';
$skills = ['writing' => 'Writing', 'speaking' => 'Speaking'];
$criteria = [
    'writing' => [
        'task_response' => 'Đáp ứng đề bài',
        'coherence_cohesion' => 'Mạch lạc và liên kết',
        'lexical_resource' => 'Từ vựng',
        'grammatical_range_accuracy' => 'Ngữ pháp'
    ],
    'speaking' => [
        'fluency_coherence' => 'Độ trôi chảy và mạch lạc',
        'lexical_resource' => 'Từ vựng',
        'grammatical_range_accuracy' => 'Ngữ pháp',
        'pronunciation' => 'Phát âm'
    ]
];
$attempt = null;
$questions = [];
$grade = null;
$scores = [];
$targets = [];
$errors = [];
$loadError = '';
$feedback = '';

if (!$attemptId || !is_string($skill) || !isset($skills[$skill])) {
    http_response_code(400);
    $loadError = 'Đường dẫn bài chấm không hợp lệ. Hãy chọn bài từ danh sách bài nộp.';
} else {
    try {
        $stmt = $con->prepare("SELECT a.id, a.session_id, a.exam_id, a.submitted_at, u.ho_ten, u.username,
            e.title AS exam_title, es.title AS session_title
            FROM attempts a JOIN users u ON u.id = a.user_id
            JOIN attempt_sections s ON s.attempt_id = a.id AND s.skill = ?
            LEFT JOIN exams e ON e.id = a.exam_id
            LEFT JOIN exam_sessions es ON es.id = a.session_id
            WHERE a.id = ? AND a.submitted_at IS NOT NULL AND ((a.session_id IS NULL AND a.exam_id IS NULL) OR e.created_by = ?)");
        $stmt->bind_param('sii', $skill, $attemptId, $teacherId);
        $stmt->execute();
        $attempt = $stmt->get_result()->fetch_assoc();
        if (!$attempt) {
            http_response_code(404);
            $loadError = 'Không tìm thấy bài đã nộp cho kỹ năng này.';
        } else {
            // Đọc bản sao đề khi làm bài, tránh bị ảnh hưởng khi ngân hàng thay đổi.
            $stmt = $con->prepare('SELECT q.question_id, q.position, q.content_snapshot,
                a.answer, a.audio_path FROM attempt_questions q
                LEFT JOIN attempt_answers a ON a.attempt_id = q.attempt_id AND a.question_id = q.question_id
                WHERE q.attempt_id = ? AND q.skill = ? ORDER BY q.position, q.question_id');
            $stmt->bind_param('is', $attemptId, $skill);
            $stmt->execute();
            $questions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt = $con->prepare('SELECT id, band, feedback, graded_at FROM grades WHERE attempt_id = ? AND skill = ?');
            $stmt->bind_param('is', $attemptId, $skill);
            $stmt->execute();
            $grade = $stmt->get_result()->fetch_assoc();
            if ($grade) {
                $feedback = $grade['feedback'] ?? '';
                $stmt = $con->prepare('SELECT target_no, criterion_code, score FROM grade_criteria_scores WHERE grade_id = ?');
                $stmt->bind_param('i', $grade['id']);
                $stmt->execute();
                foreach ($stmt->get_result() as $detail) {
                    $scores[$detail['target_no']][$detail['criterion_code']] = $detail['score'];
                }
            }
            // Writing chấm riêng từng task. Speaking chấm chung cả phần nói.
            foreach ($questions as $index => $question) {
                $targets[$index + 1] = 'Task ' . ($index + 1);
            }
            if ($skill === 'speaking') {
                $targets = [0 => 'Toàn bộ phần Speaking'];
            }
        }
    } catch (mysqli_sql_exception $e) {
        error_log($e->getMessage());
        $loadError = 'Chưa tải được bài chấm. Vui lòng kiểm tra kết nối và cấu trúc database.';
    }
}

// Nếu là bài nộp chính thức (có session_id), quay lại danh sách bài nộp chính thức. Nếu là bài luyện tập, quay lại danh sách bài luyện tập.
$official = isset($attempt['session_id']);
$back = 'submissions.php?type=' . ($official ? 'official' : 'practice');

$isGraded = $grade && $grade['band'] !== null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $attempt && !$loadError) {
    if ($isGraded) {
        $errors[] = 'Bài này đã được chấm. Hãy quay lại danh sách để xem kết quả mới nhất.';
    }
    if (!$questions) {
        $errors[] = 'Lượt làm bài chưa có dữ liệu đề để chấm.';
    }
    $feedback = is_string($_POST['feedback'] ?? null) ? trim($_POST['feedback']) : '';
    $postedScores = $_POST['scores'] ?? [];
    $postedScores = is_array($postedScores) ? $postedScores : [];
    $scores = [];
    $total = 0;
    foreach ($targets as $targetNo => $targetLabel) {
        $targetInput = $postedScores[$targetNo] ?? [];
        $targetInput = is_array($targetInput) ? $targetInput : [];
        foreach ($criteria[$skill] as $code => $label) {
            $value = $targetInput[$code] ?? null;
            $scores[$targetNo][$code] = is_scalar($value) ? (string) $value : '';
            if (!is_string($value) || !is_numeric($value) || (float) $value < 0 || (float) $value > 9 || abs((float) $value * 2 - round((float) $value * 2)) > 0.000001) {
                $errors[] = $targetLabel . ' — ' . $label . ' cần điểm từ 0 đến 9, theo bước 0.5.';
            } else {
                $total += (float) $value;
            }
        }
    }
    if (!$errors) {
        // Tính trung bình các điểm tiêu chí, mỗi task có 4 tiêu chí, làm tròn 0.5 gần nhất.
        $average = $total / (count($targets) * 4);
        // Nếu là Writing và có 2 task, tính trung bình có trọng số: Task 1 = 1, Task 2 = 2.
        if ($skill === 'writing' && count($targets) === 2) {
            $task1Score = array_sum($scores[1]) / 4;
            $task2Score = array_sum($scores[2]) / 4;

            $average = ($task1Score + 2 * $task2Score) / 3;
        }

        // Áp dụng quy tắc làm tròn 0.5 của dự án.
        $band = round($average * 2) / 2;
        $graderId = (int) $_SESSION['user_id'];
        $transactionStarted = false;
        try {
            $con->begin_transaction();
            $transactionStarted = true;
            // Khóa cùng lượt làm để hai giảng viên không ghi đè kết quả của nhau.
            $stmt = $con->prepare('SELECT id FROM attempts WHERE id = ? FOR UPDATE');
            $stmt->bind_param('i', $attemptId);
            $stmt->execute();
            $stmt->get_result()->fetch_assoc();
            $stmt = $con->prepare('SELECT id, band FROM grades WHERE attempt_id = ? AND skill = ? FOR UPDATE');
            $stmt->bind_param('is', $attemptId, $skill);
            $stmt->execute();
            $existing = $stmt->get_result()->fetch_assoc();
            if ($existing && $existing['band'] !== null) {
                $con->rollback();
                $transactionStarted = false;
                $errors[] = 'Một giảng viên đã chấm bài này. Hãy tải lại trang để xem điểm.';
            } else {
                if ($existing) {
                    $gradeId = (int) $existing['id'];
                    $stmt = $con->prepare('UPDATE grades SET grader_id = ?, band = ?, feedback = ?, graded_at = NOW() WHERE id = ?');
                    $stmt->bind_param('idsi', $graderId, $band, $feedback, $gradeId);
                    $stmt->execute();
                    $stmt = $con->prepare('DELETE FROM grade_criteria_scores WHERE grade_id = ?');
                    $stmt->bind_param('i', $gradeId);
                    $stmt->execute();
                } else {
                    $stmt = $con->prepare('INSERT INTO grades (attempt_id, skill, grader_id, band, feedback, graded_at) VALUES (?, ?, ?, ?, ?, NOW())');
                    $stmt->bind_param('isids', $attemptId, $skill, $graderId, $band, $feedback);
                    $stmt->execute();
                    $gradeId = $con->insert_id;
                }
                $stmt = $con->prepare('INSERT INTO grade_criteria_scores (grade_id, criterion_code, target_no, score) VALUES (?, ?, ?, ?)');
                foreach ($scores as $targetNo => $targetScores) {
                    foreach ($targetScores as $code => $score) {
                        $stmt->bind_param('isid', $gradeId, $code, $targetNo, $score);
                        $stmt->execute();
                    }
                }
                $stmt = $con->prepare(
                    "UPDATE attempts AS a
                    SET status = 'graded', submitted_at = submitted_at
                    WHERE a.id = ?
                    AND a.submitted_at IS NOT NULL
                    AND a.status IN ('submitted', 'pending', 'grading')
                    AND (
                        SELECT COUNT(DISTINCT g.skill)
                        FROM grades AS g
                        WHERE g.attempt_id = a.id
                            AND g.band IS NOT NULL
                            AND g.skill IN ('listening', 'reading', 'writing', 'speaking')
                    ) = IF(a.exam_id IS NULL AND a.session_id IS NULL, 1, 4)"
                );
                $stmt->bind_param('i', $attemptId);
                $stmt->execute();
                $con->commit();
                header('Location: grade.php?attempt_id=' . $attemptId . '&skill=' . $skill . '&saved=1', true, 303);
                exit;
            }
        } catch (mysqli_sql_exception $e) {
            if ($transactionStarted) {
                $con->rollback();
            }
            error_log($e->getMessage());
            $errors[] = 'Chưa lưu được điểm. Nội dung nhập vẫn còn trên form.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Chấm bài | IELTS Pathway</title>
<style>

* { box-sizing: border-box; }
body { margin: 0; font-family: Arial, sans-serif; color: #26344d; background: #f5f7fc; }
a { text-decoration: none; }
.layout { min-height: 100vh; display: grid; grid-template-columns: 250px 1fr; }
.sidebar { position: sticky; top: 0; height: 100vh; padding: 22px 14px; display: flex; flex-direction: column; overflow-y: auto; color: #dce5f5; background: #142544; }
.logo { display: block; margin: 5px 10px 25px; color: white; font-size: 20px; font-weight: 800; }
.logo span { color: #93a7ff; }
.nav-label { margin: 18px 10px 7px; color: #8292ad; font-size: 10px; font-weight: 700; letter-spacing: 1px; text-transform: uppercase; }
.nav a, .sidebar-bottom a { display: flex; gap: 10px; align-items: center; margin: 4px 0; padding: 11px; border-radius: 9px; color: #c1cce0; font-size: 13px; line-height: 1.4; transition: .2s; }
.nav a span { flex: 0 0 18px; text-align: center; }
.nav a:hover, .sidebar-bottom a:hover { color: white; background: #ffffff14; transform: translateX(3px); }
.nav a.active { color: white; background: linear-gradient(110deg, #526df5, #8559e8); }
.sidebar-bottom { margin-top: auto; padding-top: 12px; border-top: 1px solid #ffffff20; }
.main { min-width: 0; }
.topbar { height: 70px; display: flex; align-items: center; justify-content: space-between; padding: 0 30px; border-bottom: 1px solid #edf0f6; background: white; }
.topbar strong { color: #142544; font-size: 14px; }
.user { color: #68758a; font-size: 13px; }
.content { width: min(1200px, 100%); margin: auto; padding: 28px 30px 45px; animation: fadeUp .45s ease both; }
h1, h2 { color: #17284a; margin: 0; }
h1 { font-size: 25px; }
h2 { font-size: 17px; }
.muted, .summary-title, .subtext { color: #5d6e88; }
.intro { margin: 5px 0 18px; }
.view-tabs { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 15px; }
.view-tab { padding: 8px 13px; border: 1px solid #dce4f0; border-radius: 8px; background: white; color: #44546f; font-weight: 700; }
.view-tab:hover { background: #edf0ff; }
.view-tab.active { background: #4c60d5; border-color: #4c60d5; color: white; }
.summary { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; margin-bottom: 16px; }
.stat, .panel { background: white; border: 1px solid #e3e9f4; border-radius: 13px; }
.stat { padding: 15px 17px; }
.stat strong { display: block; color: #17284a; font-size: 23px; }
.filters { display: flex; flex-wrap: wrap; align-items: end; gap: 10px; padding: 16px; border-bottom: 1px solid #edf0f6; }
.field { display: grid; gap: 4px; font-size: 12px; font-weight: bold; }
.field.search { flex: 1; min-width: 190px; }
input, select, button { font: inherit; }
input, select { color: #26344d; background: white; border: 1px solid #d8e1ee; border-radius: 8px; padding: 8px 10px; }
.button { display: inline-block; background: #4c60d5; color: white; border: 0; border-radius: 8px; padding: 8px 12px; font-weight: bold; cursor: pointer; }
.button.secondary { color: #404e9c; background: #edf0ff; }
.button:disabled { color: #5d6a82; background: #eef1f6; cursor: not-allowed; }
:focus-visible { outline: 2px solid #536de7; outline-offset: 2px; }
.list-heading { display: flex; justify-content: space-between; gap: 12px; align-items: baseline; padding: 16px; }
.table-wrap { overflow-x: auto; }
table { width: 100%; border-collapse: collapse; text-align: left; }
th, td { padding: 12px 14px; vertical-align: middle; border-bottom: 1px solid #edf0f6; }
th { color: #526583; background: #f5f7fc; white-space: nowrap; }
tbody tr:last-child td { border-bottom: 0; }
.subtext { display: block; font-size: 12px; margin-top: 3px; }
.badge { display: inline-block; padding: 4px 8px; border-radius: 20px; font-size: 12px; font-weight: bold; white-space: nowrap; }
.pending { color: #815100; background: #fff2d8; }
.graded { color: #106b4b; background: #e0f6ea; }
.skill { color: #434ea1; background: #eef0ff; }
.empty, .error, .grading-hint { padding: 15px 16px; margin: 0; }
.error { background: #fff0f2; color: #922745; border-radius: 9px; }
.grading-hint { border-top: 1px solid #edf0f6; color: #5d6e88; font-size: 13px; }
.feedback { max-width: 240px; margin-top: 5px; }
.feedback summary { color: #415bc5; cursor: pointer; }
.feedback p { white-space: pre-line; overflow-wrap: anywhere; }
@keyframes fadeUp { from { opacity: 0; transform: translateY(12px); } to { opacity: 1; transform: translateY(0); } }
@media(max-width:900px) { .layout { grid-template-columns:215px 1fr; } .content { padding:20px; } }
@media(max-width:690px) { .layout { display:block; } .sidebar { position:static; height:auto; } .nav,.sidebar-bottom { display:flex; overflow:auto; } .nav-label { display:none; } .nav a,.sidebar-bottom a { flex:none; } .topbar { padding:0 20px; } }
@media(prefers-reduced-motion:reduce) { *,*::before,*::after { animation:none!important; transition:none!important; } }

.back-link { display:inline-block; margin-bottom:18px; color:#4c60d5; font-size:14px; }
.heading-row { display:flex; align-items:center; justify-content:space-between; gap:15px; margin-bottom:20px; }
.student-info { display:flex; flex-wrap:wrap; gap:20px; padding:20px; margin-bottom:20px; }
.student-info div { display:grid; gap:6px; }
.student-info span { color:#5d6e88; font-size:12px; }
.grading-layout { display:grid; grid-template-columns:minmax(0,1.3fr) minmax(300px,1fr); gap:20px; align-items:start; }
.paper,.score-panel { padding:22px; margin-bottom:18px; }
.paper h2 { margin-bottom:18px; }
.paper h3 { margin:20px 0 10px; font-size:13px; color:#526583; }
.question-text,.answer-text { white-space:pre-wrap; overflow-wrap:anywhere; line-height:1.8; font-size:14px; }
.question-text { padding:15px; background:#f5f7fc; border-radius:10px; }
.answer-text { padding:15px 0; }
audio { width:100%; margin:10px 0; }
.score-panel fieldset { border:0; padding:0; margin:22px 0; min-width:0; }
.score-panel legend { font-weight:bold; margin-bottom:10px; color:#17284a; }
.score-row { display:flex; gap:12px; align-items:center; justify-content:space-between; padding:12px 0; border-bottom:1px solid #edf0f6; font-size:14px; }
.score-row select { width:85px; flex-shrink:0; }
.score-panel textarea { width:100%; margin-top:10px; resize:vertical; padding:12px; border:1px solid #d8e1ee; border-radius:10px; font:inherit; line-height:1.6; }
.band-total { display:flex; justify-content:space-between; align-items:center; padding:18px; margin:18px 0; background:#edf0ff; border-radius:12px; color:#404e9c; }
.band-total output { font-size:30px; font-weight:bold; }
.actions { display:flex; flex-wrap:wrap; gap:10px; }
.success { padding:15px; margin-bottom:18px; background:#e0f6ea; color:#106b4b; border-radius:10px; }
.error { margin-bottom:15px; }
.error p { margin:5px 0; }
.note { font-size:13px; line-height:1.6; color:#5d6e88; }
@media(max-width:1100px) { .grading-layout { grid-template-columns:1fr; } }
</style>
</head>
<body>
<div class="layout">
<aside class="sidebar">
    <a class="logo" href="../home.php">IELTS<span>Pathway</span></a>
    <nav class="nav">
      <p class="nav-label">Tổng quan</p>
      <a href="../home.php"><span>⌂</span>Trang chủ</a>
      <p class="nav-label">Quản lý</p>
      <a href="students.php"><span>♙</span>Quản lý sinh viên</a>
      <a class="active" aria-current="page" href="<?= h($back) ?>"><span>▤</span>Luyện tập và chấm điểm</a>
      <a href="questions.php"><span>☷</span>Ngân hàng câu hỏi</a>
      <a href="exams.php"><span>▦</span>Ngân hàng đề thi</a>
      <a href="sessions.php"><span>◷</span>Kỳ thi chính thức</a>
    </nav>
    <div class="sidebar-bottom">
      <a href="profile.php">⚙ &nbsp; Hồ sơ giảng viên</a>
      <a href="../logout.php">⇥ &nbsp; Đăng xuất</a>
    </div>
  </aside>
<main class="main">
    <header class="topbar"><strong>Khu vực giảng viên</strong><span class="user"><?= h($_SESSION['ho_ten'] ?? 'Giảng viên') ?></span></header>
    <div class="content">
        <a class="back-link" href="<?= h($back) ?>">← Quay lại bài nộp và chấm điểm</a>
        <?php if ($loadError): ?>
            <p class="error" role="alert"><?= h($loadError) ?></p>
        <?php else: ?>
            <div class="heading-row">
                <h1><?= $isGraded ? 'Kết quả chấm' : 'Chấm bài' ?> <?= h($skills[$skill]) ?></h1>
                <span class="badge <?= $isGraded ? 'graded' : 'pending' ?>"><?= $isGraded ? 'Đã chấm' : 'Chờ chấm' ?></span>
            </div>
            <?php if (isset($_GET['saved']) && $isGraded): ?><p class="success" role="status">Đã lưu điểm và nhận xét.</p><?php endif; ?>
            <?php if ($errors): ?><div class="error" role="alert"><?php foreach ($errors as $error): ?><p><?= h($error) ?></p><?php endforeach; ?></div><?php endif; ?>
            <section class="panel student-info">
                <div><span>Thí sinh</span><strong><?= h($attempt['ho_ten']) ?></strong><small><?= h($attempt['username']) ?></small></div>
                <div><span>Bài làm</span><strong><?= h($attempt['exam_title'] ?? 'Bài luyện tập') ?></strong><small><?= h($attempt['session_title'] ?? '') ?></small></div>
                <div><span>Lượt làm bài</span><strong>#<?= (int) $attemptId ?></strong></div>
                <div><span>Thời gian nộp</span><strong><?= h(date('H:i d/m/Y', strtotime($attempt['submitted_at']))) ?></strong></div>
            </section>
            <div class="grading-layout">
                <div>
                    <?php if (!$questions): ?><p class="panel paper muted">Lượt làm bài chưa có dữ liệu đề để chấm.</p><?php endif; ?>
                    <?php foreach ($questions as $index => $question): ?>
                        <article class="panel paper">
                            <h2><?= $skill === 'writing' ? 'Task' : 'Part' ?> <?= $index + 1 ?></h2>
                            <h3>Đề bài</h3>
                            <div class="question-text"><?= h($question['content_snapshot']) ?></div>
                            <h3><?= $skill === 'writing' ? 'Bài viết của thí sinh' : 'Bản ghi âm của thí sinh' ?></h3>
                            <?php if ($skill === 'writing'): ?>
                                <div class="answer-text"><?= trim((string) $question['answer']) !== '' ? h($question['answer']) : 'Thí sinh chưa nhập bài viết cho task này.' ?></div>
                            <?php else: ?>
                                <?php
                                $recording = empty($question['audio_path']) ? null :
                                    '../student/audioThi.php?id=' . (int)$attemptId . '&q=' . (int)$question['question_id'];
                                ?>
                                <?php if ($recording): ?>
                                    <audio controls controlslist="nodownload" preload="metadata" data-playback="<?= h($recording) ?>">Trình duyệt chưa hỗ trợ phát âm thanh.</audio>
                                <?php else: ?><p class="muted">Chưa có bản ghi âm có thể phát cho part này.</p><?php endif; ?>
                            <?php endif; ?>
                        </article>
                    <?php endforeach; ?>
                </div>
                <form class="panel score-panel" method="post">
                    <h2>Điểm theo tiêu chí</h2>
                    <p class="note">
                        <?php if ($skill === 'writing' && count($targets) === 2): ?>
                            Chấm riêng từng task. Task 2 có trọng số gấp đôi Task 1. Band Writing được làm tròn đến 0.5.
                        <?php elseif ($skill === 'writing'): ?>
                            Lấy trung bình bốn tiêu chí của bài luyện và làm tròn đến 0.5.
                        <?php else: ?>
                            Chấm chung phần Speaking theo bốn tiêu chí. Lấy trung bình và làm tròn đến 0.5.
                        <?php endif; ?>
                    </p>
                    <?php foreach ($targets as $targetNo => $targetLabel): ?>
                        <fieldset <?= $isGraded ? 'disabled' : '' ?>>
                            <legend><?= h($targetLabel) ?></legend>
                            <?php foreach ($criteria[$skill] as $code => $label): ?>
                                <label class="score-row"><?= h($label) ?>
                                    <?php
                                    $weight = 1;
                                    if (
                                        $skill === 'writing'
                                        && count($targets) === 2
                                        && (int) $targetNo === 2
                                    ) {
                                        $weight = 2;
                                    }
                                    ?>
                                    <select class="criterion-score"
                                            name="scores[<?= $targetNo ?>][<?= h($code) ?>]"
                                            data-weight="<?= $weight ?>"
                                            required>
                                        <option value="">Chọn</option>
                                        <?php for ($half = 0; $half <= 18; $half++): ?>
                                            <?php $value = number_format($half / 2, 1, '.', ''); $selected = $scores[$targetNo][$code] ?? ''; ?>
                                            <option value="<?= $value ?>" <?= is_numeric($selected) && (float) $selected === (float) $value ? 'selected' : '' ?>><?= $value ?></option>
                                        <?php endfor; ?>
                                    </select>
                                </label>
                            <?php endforeach; ?>
                        </fieldset>
                    <?php endforeach; ?>
                    <div class="band-total"><span>Band <?= h($skills[$skill]) ?></span><output id="bandPreview" aria-live="polite"><?= $isGraded ? h(number_format((float) $grade['band'], 1)) : '—' ?></output></div>
                    <label for="feedback"><strong>Nhận xét</strong></label>
                    <textarea id="feedback" name="feedback" rows="5" placeholder="Nhận xét điểm mạnh và những nội dung cần cải thiện..." <?= $isGraded ? 'readonly' : '' ?>><?= h($feedback) ?></textarea>
                    <?php if ($isGraded): ?>
                        <p class="note">Đã chấm lúc <?= h(date('H:i d/m/Y', strtotime($grade['graded_at']))) ?>.</p>
                    <?php else: ?>
                        <p class="note">Điểm và nhận xét sẽ được hiển thị cho thí sinh sau khi lưu.</p>
                    <?php endif; ?>
                    <div class="actions">
                        <?php if (!$isGraded && $questions): ?><button class="button" type="submit">Lưu điểm và nhận xét</button><?php endif; ?>
                        <a class="button secondary" href="<?= h($back) ?>">Quay lại danh sách</a>
                    </div>
                </form>
            </div>
        <?php endif; ?>
    </div>
</main>
</div>
<?php if (!$isGraded): ?>
<script>
const scoreInputs = [...document.querySelectorAll('.criterion-score')];
function updateBand() {
    const complete = scoreInputs.length > 0
        && scoreInputs.every(input => input.value !== '');
    let band = '—';
    if (complete) {
        let weightedTotal = 0;
        let totalWeight = 0;
        scoreInputs.forEach(input => {
            const score = Number(input.value);
            const weight = Number(input.dataset.weight || 1);
            weightedTotal += score * weight;
            totalWeight += weight;
        });
        const average = weightedTotal / totalWeight;
        band = (Math.round(average * 2) / 2).toFixed(1);
    }
    document.getElementById('bandPreview').textContent = band;
}
if (document.getElementById('bandPreview')) {
    scoreInputs.forEach(input => input.addEventListener('change', updateBand));
    updateBand();
}
</script>
<?php endif; ?>
<script src="../student/phatAm.js?v=3"></script>
</body>
</html>
