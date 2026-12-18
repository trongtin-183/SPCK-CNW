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
$ho_ten = $_SESSION['ho_ten'] ?? 'Thí sinh';
require_once __DIR__ . '/../../config.php';

if (!isset($_SESSION['reading_material_id'])) {
    header("Location: R.php");
    exit;
}

$material_id = (int)$_SESSION['reading_material_id'];

function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
$sql = "
    SELECT
        m.id,
        m.title,
        m.content,
        t.name AS topic_name

    FROM materials m

    JOIN topics t
        ON m.topic_id = t.id

    WHERE m.id = ?
    AND m.skill = 'reading'
";

$stmt = $conn->prepare($sql);

$stmt->bind_param("i", $material_id);

$stmt->execute();

$material = $stmt->get_result()->fetch_assoc();

if (!$material) {
    exit("Không tìm thấy bài nghe.");
}
$sql = "
    SELECT
        id,
        content,
        question_type,
        position,
        correct_answer

    FROM questions

    WHERE material_id = ?

    AND skill = 'reading'

    ORDER BY position ASC, id ASC
";

$stmt = $conn->prepare($sql);

$stmt->bind_param("i", $material_id);

$stmt->execute();

$questions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$sql = "
    SELECT
        o.id,
        o.question_id,
        o.option_label,
        o.option_content

    FROM question_options o

    JOIN questions q
        ON o.question_id = q.id

    WHERE q.material_id = ?
    AND q.skill = 'reading'

    ORDER BY o.question_id, o.option_label
";

$stmt = $conn->prepare($sql);

$stmt->bind_param("i", $material_id);

$stmt->execute();

$result = $stmt->get_result();

$options = [];

while ($row = $result->fetch_assoc()) {
    $options[$row['question_id']][] = $row;
}

$_SESSION['reading_token'] ??= bin2hex(random_bytes(32));
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport"
        content="width=device-width, initial-scale=1">

    <title>Làm bài Reading</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f1f5f9;
            color: #1e293b;
        }

        .container {
            max-width: 900px;
            margin: 40px auto;
            padding: 20px;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #ffffff;
            padding: 25px 30px;
            border-radius: 18px;
            border: 1px solid #dbe4f0;
            margin-bottom: 24px;
        }

        .brand {
            font-size: 13px;
            font-weight: 700;
            letter-spacing: 2px;
            color: #2563eb;
        }

        .header h1 {
            font-size: 30px;
            margin: 10px 0;
            color: #0f294d;
        }

        .student-name {
            font-size: 15px;
            color: #64748b;
        }

        .timer-box {
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            padding: 15px 28px;
            border-radius: 14px;
            text-align: center;
        }

        .timer-label {
            font-size: 13px;
            color: #64748b;
            margin-bottom: 6px;
        }

        .timer {
            font-size: 32px;
            font-weight: bold;
            color: #2563eb;
            font-variant-numeric: tabular-nums;
        }

        .timer.warning {
            color: #dc2626;
        }

        .audio-box,
        .question {
            background: white;
            padding: 24px;
            margin-bottom: 20px;
            border-radius: 15px;
            border: 1px solid #e2e8f0;
        }

        audio {
            width: 100%;
        }

        label {
            display: block;
            padding: 12px;
            cursor: pointer;
        }

        label:hover {
            background: #eff6ff;
        }

        input[type="text"],
        select {
            padding: 12px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            max-width: 100%;
        }

        .submit-btn {
            background: #2563eb;
            color: white;
            padding: 14px 30px;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            cursor: pointer;
        }

        /* Khung chứa bài đọc */
        .reading-box {
            background: #ffffff;
            padding: 28px;
            margin-bottom: 24px;
            border-radius: 18px;
            border: 1px solid #dbe4f0;
            box-sizing: border-box;
        }

        /* Tên bài đọc */
        .reading-title {
            font-size: 36px;
            font-weight: 700;
            color: #0f294d;
            margin: 20px 0 24px;
            line-height: 1.4;
        }

        /* Thông tin bài đọc */
        .reading-info {
            font-size: 18px;
            color: #0f294d;
            margin: 0 0 16px;
            line-height: 1.5;
        }

        /* Khung nội dung bài đọc */
        .reading-content {
            background: #f1f5f9;
            border-radius: 16px;
            padding: 24px;
            margin-top: 20px;
            font-size: 18px;
            line-height: 1.9;
            color: #1e293b;
            text-align: justify;
            overflow-wrap: anywhere;
            max-height: 500px;
            overflow-y: auto;
        }

        /* Thanh cuộn */
        .reading-content::-webkit-scrollbar {
            width: 7px;
        }

        .reading-content::-webkit-scrollbar-track {
            background: transparent;
        }

        .reading-content::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 10px;
        }

        .reading-content::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }

        /* Giao diện điện thoại */
        @media (max-width: 768px) {
            .header {
                flex-direction: column;
                align-items: flex-start;
                gap: 20px;
                padding: 20px;
            }

            .header h1 {
                font-size: 24px;
            }

            .timer-box {
                width: 100%;
            }

            .reading-box {
                padding: 18px;
            }

            .reading-title {
                font-size: 26px;
            }

            .reading-info {
                font-size: 16px;
            }

            .reading-content {
                padding: 16px;
                font-size: 16px;
                line-height: 1.8;
                text-align: left;
            }
        }
    </style>
</head>

<body>

    <div class="container">
        <div class="header">

            <div>
                <div class="brand">
                    IELTS PATHWAY · THÍ SINH
                </div>

                <h1>Reading Practice</h1>

                <div class="student-name">
                    Thí sinh:
                    <strong><?= e($ho_ten) ?></strong>
                </div>
            </div>

            <div class="timer-box">
                <div class="timer-label">
                    Thời gian còn lại
                </div>

                <div class="timer" id="timer">
                    40:00
                </div>
            </div>

        </div>
        <div class="reading-box">
            <h1 class="reading-title">
                <?= e($material['title']) ?>
            </h1>
            <p class="reading-info">
                Chủ đề: <?= e($material['topic_name']) ?>
            </p>
            <p class="reading-info">
                Số câu hỏi: <?= count($questions) ?>
            </p>
            <div class="reading-content">
                Bài đọc :<?= nl2br(e($material['content'])) ?>
            </div>
        </div>
        <form action="nopBaiReading.php" method="POST">
            <input type="hidden" name="token" value="<?= e($_SESSION['reading_token']) ?>">

            <input type="hidden" name="material_id" value="<?= (int)$material_id ?>">
            <?php foreach ($questions as $cau => $q): ?>

                <?php $qid = (int)$q['id']; ?>

                <div class="question">

                    <h3>
                        Câu <?= $cau + 1 ?>.
                        <?= e($q['content']) ?>
                    </h3>

                    <?php if ($q['question_type'] === 'multiple_choice'): ?>

                        <?php foreach ($options[$qid] ?? [] as $op): ?>

                            <label>
                                <input
                                    type="radio"
                                    name="answers[<?= $qid ?>]"
                                    value="<?= (int)$op['id'] ?>">

                                <?= e($op['option_label']) ?>.
                                <?= e($op['option_content']) ?>
                            </label>

                        <?php endforeach; ?>

                    <?php elseif ($q['question_type'] === 'multiple_select'): ?>

                        <p>Chọn các đáp án đúng.</p>

                        <?php foreach ($options[$qid] ?? [] as $op): ?>

                            <label>
                                <input
                                    type="checkbox"
                                    name="answers[<?= $qid ?>][]"
                                    value="<?= (int)$op['id'] ?>">

                                <?= e($op['option_label']) ?>.
                                <?= e($op['option_content']) ?>
                            </label>

                        <?php endforeach; ?>

                    <?php elseif ($q['question_type'] === 'fill_blank'): ?>

                        <input
                            type="text"
                            name="answers[<?= $qid ?>]"
                            placeholder="Nhập câu trả lời"
                            autocomplete="off">

                    <?php elseif ($q['question_type'] === 'matching'): ?>

                        <?php
                        $pairs = json_decode($q['correct_answer'], true);

                        if (!is_array($pairs)) {
                            $pairs = [];
                        }

                        $rightAnswers = array_unique(
                            array_column($pairs, 'right')
                        );

                        shuffle($rightAnswers);
                        ?>

                        <?php foreach ($pairs as $i => $pair): ?>

                            <label>
                                <?= e($pair['left']) ?>

                                <select name="answers[<?= $qid ?>][<?= $i ?>]">

                                    <option value="">
                                        -- Chọn đáp án --
                                    </option>

                                    <?php foreach ($rightAnswers as $right): ?>

                                        <option value="<?= e($right) ?>">
                                            <?= e($right) ?>
                                        </option>

                                    <?php endforeach; ?>

                                </select>
                            </label>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </div>

            <?php endforeach; ?>
            <button
                type="submit"
                class="submit-btn"
                onclick="return confirm('Bạn có chắc muốn nộp bài?')">
                Nộp bài
            </button>

        </form>

        <br>

        <a href="R.php">← Quay lại danh sách chủ đề</a>

    </div>

</body>

</html>