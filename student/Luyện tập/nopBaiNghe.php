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

if (
    $_SERVER['REQUEST_METHOD'] !== 'POST'
    || !isset($_SESSION['listening_material_id'])
    || !isset($_SESSION['listening_token'])
    || !is_string($_POST['token'] ?? null)
    || !hash_equals($_SESSION['listening_token'], $_POST['token'])
    || (int)($_POST['material_id'] ?? 0)
        !== (int)$_SESSION['listening_material_id']
) {
    exit("Phiên làm bài không hợp lệ.");
}

$material_id = (int)$_SESSION['listening_material_id'];

$answers = $_POST['answers'] ?? [];

if (!is_array($answers)) {
    $answers = [];
}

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

unset(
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