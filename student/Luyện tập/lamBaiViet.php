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

$ho_ten = $_SESSION['ho_ten'] ?? 'Thí sinh';

// Kiểm tra đề Writing đã random
if (!isset($_SESSION['writing_question_id'], $_SESSION['writing_start_time'], $_SESSION['writing_token'])
    || ($_SESSION['writing_owner'] ?? null) !== (int)$_SESSION['user_id']) {
    header("Location: W.php");
    exit;
}

$question_id = (int)$_SESSION['writing_question_id'];

// Lấy thông tin đề Writing
$sql = "
    SELECT
        q.id,
        q.content,
        q.topic_id,
        t.name AS topic_name

    FROM questions q

    JOIN topics t
        ON q.topic_id = t.id

    WHERE q.id = ?
    AND q.skill = 'writing'
    AND q.question_type = 'writing_prompt'
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $question_id);
$stmt->execute();

$question = $stmt->get_result()->fetch_assoc();

if (!$question) {
    exit("Không tìm thấy đề bài Writing.");
}

// Thời gian làm bài


$duration = 60 * 60;

$remainingTime = max(
    0,
    $duration - (time() - $_SESSION['writing_start_time'])
);

// Token nộp bài


function e($value): string
{
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        'UTF-8'
    );
}
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Luyện viết | IELTS Pathway</title>

    <style>
        * {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f1f5f9;
    color: #0f294d;
}

.container {
    max-width: 1400px;
    margin: 0 auto;
    padding: 30px;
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
.writing-layout {
    display: grid;
    grid-template-columns: 1fr 1.2fr;
    gap: 24px;
    align-items: stretch;
}

.question-box,
.answer-box {
    background: #ffffff;
    border: 1px solid #dbe4f0;
    border-radius: 18px;
    padding: 28px;
    min-width: 0;
}

.section-title {
    font-size: 22px;
    font-weight: 700;
    color: #0f294d;
    margin: 0 0 22px;
    padding-bottom: 16px;
    border-bottom: 1px solid #e2e8f0;
}
.topic-badge {
    display: inline-block;
    background: #eff6ff;
    color: #2563eb;
    padding: 10px 16px;
    border-radius: 20px;
    font-size: 14px;
    font-weight: 600;
    margin-bottom: 22px;
}

.question-content {
    background: #f8fafc;
    padding: 24px;
    border-radius: 14px;
    border-left: 4px solid #2563eb;
    font-size: 18px;
    line-height: 1.9;
    color: #1e293b;
    overflow-wrap: anywhere;
    max-height: 450px;
    overflow-y: auto;
}

.instruction {
    margin-top: 24px;
    padding: 18px;
    background: #fffbeb;
    border: 1px solid #fde68a;
    border-radius: 12px;
    color: #92400e;
    font-size: 15px;
    line-height: 1.8;
}

.instruction ul {
    padding-left: 20px;
    margin-bottom: 0;
}.answer-box {
    display: flex;
    flex-direction: column;
}

.writing-area {
    width: 100%;
    min-height: 430px;
    flex: 1;
    padding: 22px;
    border: 1px solid #cbd5e1;
    border-radius: 14px;
    background: #ffffff;
    font-family: Arial, sans-serif;
    font-size: 17px;
    line-height: 1.8;
    color: #1e293b;
    resize: vertical;
    outline: none;
    transition: 0.2s;
}

.writing-area:focus {
    border-color: #2563eb;
    box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.08);
}

.writing-area::placeholder {
    color: #94a3b8;
}

.answer-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-top: 18px;
    gap: 12px;
    flex-wrap: wrap;
}

.word-count {
    font-size: 15px;
    font-weight: 600;
    color: #64748b;
}

.word-count.completed {
    color: #16a34a;
}

.save-status {
    color: #64748b;
    font-size: 14px;
}

.progress-bar {
    height: 6px;
    background: #e2e8f0;
    border-radius: 10px;
    margin-top: 16px;
    overflow: hidden;
}

.progress-fill {
    width: 0%;
    height: 100%;
    background: #2563eb;
    border-radius: 10px;
    transition: width 0.3s;
}
.action-bar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-top: 24px;
    background: white;
    padding: 20px 28px;
    border: 1px solid #dbe4f0;
    border-radius: 18px;
}

.back-btn {
    text-decoration: none;
    color: #64748b;
    font-weight: 600;
    font-size: 15px;
}

.back-btn:hover {
    color: #2563eb;
}

.submit-btn {
    background: #2563eb;
    color: white;
    border: none;
    padding: 15px 35px;
    border-radius: 12px;
    font-size: 16px;
    font-weight: 600;
    cursor: pointer;
    transition: 0.2s;
}

.submit-btn:hover {
    background: #1d4ed8;
    transform: translateY(-2px);
}

.submit-btn:disabled {
    background: #94a3b8;
    cursor: not-allowed;
}
@media (max-width: 900px) {
    .writing-layout {
        grid-template-columns: 1fr;
    }

    .container {
        padding: 15px;
    }

    .question-box,
    .answer-box {
        padding: 20px;
    }

    .writing-area {
        min-height: 350px;
    }
}

@media (max-width: 600px) {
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

    .question-content {
        font-size: 16px;
        padding: 16px;
    }

    .action-bar {
        padding: 16px;
    }

    .submit-btn {
        padding: 13px 22px;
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

            <h1>Writing Practice</h1>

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
    <form action="nopBaiViet.php"
      method="POST"
      id="writingForm">

    <input
        type="hidden"
        name="question_id"
        value="<?= (int)$question['id'] ?>"
    >

    <input
        type="hidden"
        name="token"
        value="<?= e($_SESSION['writing_token']) ?>"
    >

    <div class="writing-layout">
        <div class="question-box">

    <h2 class="section-title">
        Đề bài Writing
    </h2>

    <div class="topic-badge">
        Chủ đề: <?= e($question['topic_name']) ?>
    </div>

    <div class="question-content">
        <?= nl2br(e($question['content'])) ?>
    </div>

    <div class="instruction">

        <strong>Hướng dẫn làm bài</strong>

        <ul>
            <li>Viết bài bằng tiếng Anh.</li>
            <li>Viết tối thiểu 250 từ.</li>
            <li>Trình bày đầy đủ các luận điểm.</li>
            <li>Kiểm tra bài viết trước khi nộp.</li>
        </ul>

    </div>

</div>
<div class="answer-box">

    <h2 class="section-title">
        Bài làm của bạn
    </h2>

    <textarea
        class="writing-area"
        id="answer"
        name="answer"
        placeholder="Write your answer here..."
        spellcheck="false"
    ></textarea>

    <div class="progress-bar">
        <div class="progress-fill"
             id="progressFill">
        </div>
    </div>

    <div class="answer-footer">

        <div class="word-count" id="wordCount">
            0 / 250 từ
        </div>

        <div class="save-status" id="saveStatus">
            Chưa có bản nháp
        </div>

    </div>

</div>

</div>
    <div class="action-bar">

        <a href="W.php" class="back-btn">
            ← Quay lại
        </a>

        <button
            type="submit"
            class="submit-btn"
            id="submitBtn"
        >
            Nộp bài
        </button>

    </div>

</form>

</div>
<script>

const answer = document.getElementById("answer");
const wordCount = document.getElementById("wordCount");
const progressFill = document.getElementById("progressFill");
const saveStatus = document.getElementById("saveStatus");

const writingForm = document.getElementById("writingForm");
const submitBtn = document.getElementById("submitBtn");

const minWords = 250;

function updateWordCount() {

    const text = answer.value.trim();

    const count = text === ""
        ? 0
        : text.split(/\s+/).length;

    wordCount.textContent = count + " / 250 từ";

    const percent = Math.min(
        (count / minWords) * 100,
        100
    );

    progressFill.style.width = percent + "%";

    if (count >= minWords) {

        wordCount.classList.add("completed");

        progressFill.style.background = "#16a34a";

    } else {

        wordCount.classList.remove("completed");

        progressFill.style.background = "#2563eb";
    }

    return count;
}

answer.addEventListener("input", updateWordCount);
const draftKey =
    "writing_draft_<?= (int)$_SESSION['user_id'] ?>_<?= (int)$question_id ?>_<?= hash('sha256', $_SESSION['writing_token']) ?>";

try {
    const savedDraft = localStorage.getItem(draftKey);

    if (savedDraft !== null) {

        answer.value = savedDraft;

        saveStatus.textContent = "✓ Đã khôi phục bản nháp";
    }

} catch (error) {
    saveStatus.textContent = "Không thể đọc bản nháp";
}

answer.addEventListener("input", function () {

    try {

        localStorage.setItem(draftKey, answer.value);

        saveStatus.textContent = "✓ Đã lưu trên trình duyệt này";

        saveStatus.style.color = "#16a34a";

    } catch (error) {

        saveStatus.textContent = "Không thể lưu bản nháp";

        saveStatus.style.color = "#dc2626";
    }
});

updateWordCount();
const timer = document.getElementById("timer");

const deadline = Date.now()
    + <?= (int)$remainingTime ?> * 1000;

function updateTimer() {

    const timeLeft = Math.max(
        0,
        Math.ceil((deadline - Date.now()) / 1000)
    );

    const minutes = Math.floor(timeLeft / 60);

    const seconds = timeLeft % 60;

    timer.textContent =
        String(minutes).padStart(2, "0")
        + ":"
        + String(seconds).padStart(2, "0");

    if (timeLeft <= 300) {
        timer.classList.add("warning");
    }

    if (timeLeft <= 0) {

        clearInterval(timerInterval);

        answer.readOnly = true;

        timer.textContent = "Hết giờ";

        alert("Đã hết thời gian làm bài. Vui lòng nộp bài.");
    }
}

const timerInterval = setInterval(updateTimer, 1000);

updateTimer();
writingForm.addEventListener("submit", function (event) {

    const count = updateWordCount();

    let message = "Bạn có chắc chắn muốn nộp bài không?";

    if (count === 0) {

        event.preventDefault();

        alert("Bạn chưa nhập nội dung bài viết.");

        answer.focus();

        return;
    }

    if (count < 250) {

        message =
            "Bạn mới viết " + count + " từ.\n"
            + "Bài viết chưa đủ 250 từ.\n"
            + "Bạn vẫn muốn nộp bài?";
    }

    if (!confirm(message)) {

        event.preventDefault();

        return;
    }

    submitBtn.disabled = true;

    submitBtn.textContent = "Đang nộp bài...";

});
window.addEventListener('pageshow', event => {
    if (event.persisted) {
        submitBtn.disabled = false;
        submitBtn.textContent = 'Nộp bài';
        updateTimer();
    }
});
</script>

</body>
</html>