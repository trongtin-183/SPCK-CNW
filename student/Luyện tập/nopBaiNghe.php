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

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_SESSION['listening_material_id']) || !isset($_SESSION['listening_token'])
    || !isset($_SESSION['listening_start_time'])
    || ($_SESSION['listening_owner'] ?? null) !== $_SESSION['user_id']
    || !is_string($_POST['token'] ?? null)
    || !hash_equals($_SESSION['listening_token'], $_POST['token'])
    || (int)($_POST['material_id'] ?? 0)
    !== (int)$_SESSION['listening_material_id']
) {
    http_response_code(403);
    exit("Phiên làm bài không hợp lệ.");
}

$material_id = (int)$_SESSION['listening_material_id'];

$answers = $_POST['answers'] ?? [];

if (!is_array($answers)) {
    $answers = [];
}

$deadline = $_SESSION['listening_start_time'] + 40 * 60;
$now = time();
if (isset($_POST['save_draft'])) {
    if ($now < $deadline) {
        $_SESSION['listening_draft'] = $answers;
    }
    header('Content-Type: application/json');
    echo json_encode(['remaining' => max(0, $deadline - $now)]);
    exit;
}
// Dành 5 giây cho yêu cầu nộp bài đang truyền qua mạng.
$late = $now > $deadline + 5;
if ($late) {
    $answers = $_SESSION['listening_draft'] ?? [];
}
$draftKey = 'listening_' . hash('sha256', $_SESSION['listening_token']);

$sql = "
    SELECT id, question_type, correct_answer
    FROM questions
    WHERE material_id = ?
    AND skill = 'listening'
    ORDER BY position ASC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $material_id);
$stmt->execute();

$questions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC); 

$total = count($questions);
$correct = 0;

$optionStmt = $conn->prepare("
    SELECT id
    FROM question_options
    WHERE question_id = ?
    AND is_correct = 1
");

foreach ($questions as $q) {

    $qid = (int)$q['id'];

    $answer = $answers[$qid] ?? null;

    if ($answer === null) {
        continue;
    }

    switch ($q['question_type']) {

        case 'multiple_choice':
        case 'multiple_select':

            $optionStmt->bind_param("i", $qid);
            $optionStmt->execute();

            $result = $optionStmt->get_result();

            $correctIds = [];

            while ($row = $result->fetch_assoc()) {
                $correctIds[] = (string)$row['id'];
            }

            if ($q['question_type'] === 'multiple_choice') {
                $selected = is_string($answer) ? [$answer] : [];
            } else {
                $selected = is_array($answer) ? $answer : [];
            }

            sort($correctIds);
            sort($selected);

            if (!empty($correctIds) && $selected === $correctIds) {
                $correct++;
            }

            break;

        case 'fill_blank':

            if (
                is_string($answer)
                && trim($answer) !== ''
                && strcasecmp(
                    trim($answer),
                    trim((string)$q['correct_answer'])
                ) === 0
            ) {
                $correct++;
            }

            break;

        case 'matching':

            $pairs = json_decode(
                $q['correct_answer'],
                true
            );

            if (!is_array($answer) || empty($pairs)) {
                break;
            }

            $isCorrect = true;

            foreach ($pairs as $i => $pair) {

                if (
                    !isset($answer[$i])
                    || $answer[$i] !== (string)$pair['right']
                ) {
                    $isCorrect = false;
                    break;
                }
            }

            if ($isCorrect) {
                $correct++;
            }

            break;
    }
}

$score = $total > 0
    ? round(($correct / $total) * 10, 2)
    : 0;


require_once __DIR__ . '/saveObjectivePractice.php';

try {
    saveObjectivePractice(
        $conn,
        (int) $_SESSION['user_id'],
        'listening',
        (int) $_SESSION['listening_start_time'],
        min($now, $deadline),
        $correct,
        $total
    );
} catch (Throwable $error) {
    error_log($error->getMessage());
    http_response_code(500);
    exit('Chưa lưu được kết quả luyện tập. Hãy quay lại và nộp lại.');
}

unset(
    $_SESSION['listening_draft'], $_SESSION['listening_owner'],
    $_SESSION['listening_material_id'],
    $_SESSION['listening_topic_id'],
    $_SESSION['listening_start_time'],
    $_SESSION['listening_token']
);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Kết quả luyện nghe</title>
</head>

<body style="text-align:center; font-family:Arial; padding:50px">

    <h1>Kết quả luyện nghe</h1>
    <?php if ($late): ?>
        <p>Đã hết giờ. Hệ thống chấm theo bản lưu trên máy chủ trước hạn.</p>
    <?php endif; ?>
    <script>
    try {
        const key = <?= json_encode($draftKey) ?>;
        sessionStorage.removeItem(key);
        sessionStorage.removeItem(key + '_audio');
    } catch (e) {}
    </script>

    <h2 style="color:#2563eb">
        <?= $score ?> / 10 điểm
    </h2>

    <p>
        Số câu đúng: <?= $correct ?> / <?= $total ?>
    </p>

    <p>
        Số câu sai hoặc chưa trả lời:
        <?= $total - $correct ?>
    </p>

    <a href="L.php">Luyện tập tiếp</a>

</body>
</html>