<?php
session_start();
require_once __DIR__ . '/../database.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header('Location: ../index.php');
    exit;
}

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $topic = trim($_POST['topic'] ?? '');
    $audioPath = trim($_POST['audio_path'] ?? '');
    $questionRows = $_POST['questions'] ?? [];

    if ($title === '') $errors[] = 'Vui lòng nhập tên bộ nghe.';
    if ($audioPath === '') $errors[] = 'Vui lòng nhập đường dẫn file audio.';
    if (!is_array($questionRows) || count($questionRows) === 0) {
        $errors[] = 'Hãy thêm ít nhất một câu hỏi.';
    }

    $preparedQuestions = [];

    if (is_array($questionRows)) {
        foreach ($questionRows as $index => $row) {
            $type = $row['type'] ?? '';
            $content = trim($row['content'] ?? '');
            $answer = trim($row['answer'] ?? '');
            $explanation = trim($row['explanation'] ?? '');

            if ($content === '') {
                $errors[] = 'Câu hỏi ' . ((int) $index + 1) . ': vui lòng nhập nội dung.';
                continue;
            }

            if (!in_array($type, ['multiple_choice', 'fill_blank', 'matching'], true)) {
                $errors[] = 'Câu hỏi ' . ((int) $index + 1) . ': dạng câu hỏi không hợp lệ.';
                continue;
            }

            $options = [];
            $correctIndex = isset($row['correct_index']) ? (string) $row['correct_index'] : '';

            if (in_array($type, ['multiple_choice', 'matching'], true)) {
                $rawOptions = $row['options'] ?? [];

                if (is_array($rawOptions)) {
                    foreach ($rawOptions as $optionIndex => $optionText) {
                        $optionText = trim((string) $optionText);
                        if ($optionText !== '') {
                            $options[(string) $optionIndex] = $optionText;
                        }
                    }
                }

                if (count($options) < 2) {
                    $errors[] = 'Câu hỏi ' . ((int) $index + 1) . ': cần ít nhất hai lựa chọn.';
                } elseif (!array_key_exists($correctIndex, $options)) {
                    $errors[] = 'Câu hỏi ' . ((int) $index + 1) . ': hãy đánh dấu đáp án đúng.';
                }
            } elseif ($answer === '') {
                $errors[] = 'Câu hỏi ' . ((int) $index + 1) . ': vui lòng nhập đáp án chuẩn.';
            }

            $preparedQuestions[] = [
                'type' => $type,
                'content' => $content,
                'answer' => $type === 'fill_blank' ? $answer : null,
                'explanation' => $explanation !== '' ? $explanation : null,
                'options' => $options,
                'correct_index' => $correctIndex
            ];
        }
    }

    if (!$errors) {
        try {
            $con->begin_transaction();

            $skill = 'listening';
            $topicValue = $topic !== '' ? $topic : null;

            $materialStmt = $con->prepare(
                "INSERT INTO materials (skill, title, topic, content, audio_path)
                 VALUES (?, ?, ?, NULL, ?)"
            );
            $materialStmt->bind_param('ssss', $skill, $title, $topicValue, $audioPath);
            $materialStmt->execute();
            $materialId = $con->insert_id;
            $materialStmt->close();

            $questionStmt = $con->prepare(
                "INSERT INTO questions
                    (material_id, skill, question_type, content, correct_answer, explanation)
                 VALUES (?, ?, ?, ?, ?, ?)"
            );

            $optionStmt = $con->prepare(
                "INSERT INTO question_options
                    (question_id, option_label, option_content, is_correct)
                 VALUES (?, ?, ?, ?)"
            );

            foreach ($preparedQuestions as $question) {
                $questionSkill = 'listening';
                $questionStmt->bind_param(
                    'isssss',
                    $materialId,
                    $questionSkill,
                    $question['type'],
                    $question['content'],
                    $question['answer'],
                    $question['explanation']
                );
                $questionStmt->execute();
                $questionId = $con->insert_id;

                $labels = ['A', 'B', 'C', 'D'];

                foreach ($question['options'] as $optionIndex => $optionText) {
                    $label = $labels[(int) $optionIndex] ?? (string) ((int) $optionIndex + 1);
                    $isCorrect = ((string) $optionIndex === $question['correct_index']) ? 1 : 0;

                    $optionStmt->bind_param(
                        'issi',
                        $questionId,
                        $label,
                        $optionText,
                        $isCorrect
                    );
                    $optionStmt->execute();
                }
            }

            $questionStmt->close();
            $optionStmt->close();
            $con->commit();

            $success = 'Đã lưu bộ nghe và các câu hỏi thành công.';
        } catch (Throwable $e) {
            $con->rollback();
            $errors[] = 'Không lưu được dữ liệu. Hãy kiểm tra cấu trúc bảng và kiểu dữ liệu.';
        }
    }
}

function h($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Tạo câu hỏi Listening | IELTS Pathway</title>
<style>
* { box-sizing: border-box; }
body { margin: 0; font-family: Arial, sans-serif; color: #26344d; background: #f5f7fc; }
a { text-decoration: none; }
.layout { min-height: 100vh; display: grid; grid-template-columns: 250px 1fr; }
.sidebar { position: sticky; top: 0; height: 100vh; padding: 22px 14px; display: flex; flex-direction: column; overflow-y: auto; color: #dce5f5; background: #142544; }
.logo { display: block; margin: 5px 10px 25px; color: white; font-size: 20px; font-weight: 800; }
.logo span { color: #93a7ff; }
.nav-label { margin: 18px 10px 7px; color: #8292ad; font-size: 10px; font-weight: 700; letter-spacing: 1px; text-transform: uppercase; }
.nav a, .sidebar-bottom a { display: flex; align-items: center; gap: 10px; margin: 4px 0; padding: 11px; border-radius: 9px; color: #c1cce0; font-size: 13px; transition: .2s; }
.nav a span { flex: 0 0 18px; text-align: center; }
.nav a:hover, .sidebar-bottom a:hover { color: white; background: #ffffff14; transform: translateX(3px); }
.nav a.active { color: white; background: linear-gradient(110deg, #526df5, #8559e8); }
.sidebar-bottom { margin-top: auto; padding-top: 12px; border-top: 1px solid #ffffff20; }

.main { min-width: 0; }
.topbar { height: 70px; display: flex; align-items: center; justify-content: space-between; padding: 0 30px; border-bottom: 1px solid #edf0f6; background: white; }
.topbar strong { color: #142544; font-size: 14px; }
.user { color: #68758a; font-size: 13px; }
.content { width: min(1000px, 100%); margin: auto; padding: 28px 30px 45px; animation: fadeUp .4s ease both; }
.heading { margin-bottom: 20px; }
.heading h1 { margin: 0 0 7px; color: #142544; font-size: 25px; }
.heading p { margin: 0; color: #8490a5; font-size: 13px; }

.panel { margin-bottom: 16px; padding: 20px; border: 1px solid #e8edf5; border-radius: 14px; background: white; box-shadow: 0 8px 24px #25375a0a; }
.panel h2 { margin: 0 0 16px; color: #142544; font-size: 15px; }
.form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
.field { margin-bottom: 13px; }
.field.full { grid-column: 1 / -1; }
label { display: block; margin-bottom: 7px; color: #45536b; font-size: 12px; font-weight: 700; }
input, select, textarea { width: 100%; padding: 11px 12px; border: 1px solid #dfe4ed; border-radius: 8px; color: #26344d; background: white; font: inherit; font-size: 13px; }
textarea { min-height: 88px; resize: vertical; line-height: 1.5; }
input:focus, select:focus, textarea:focus { outline: 2px solid #e1e7ff; border-color: #526df5; }
.question-card { margin: 14px 0; padding: 17px; border: 1px solid #e9edf5; border-radius: 12px; background: #fbfcff; }
.question-title { display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px; color: #263b61; font-size: 13px; font-weight: 700; }
.option-row { display: grid; grid-template-columns: 25px 1fr 70px; align-items: center; gap: 8px; margin: 8px 0; }
.option-row input[type="radio"] { width: auto; accent-color: #526df5; }
.option-row input[type="text"] { padding: 9px 10px; }
.correct-label { color: #8490a5; font-size: 10px; }
.answer-field { display: none; margin-top: 12px; }
.question-card[data-type="fill_blank"] .answer-field { display: block; }
.question-card[data-type="fill_blank"] .options-field { display: none; }
.small-note { margin-top: 7px; color: #8793a7; font-size: 11px; line-height: 1.5; }
.btn { display: inline-flex; align-items: center; gap: 7px; padding: 11px 14px; border: 0; border-radius: 9px; color: white; background: #526df5; font-size: 12px; font-weight: 700; cursor: pointer; transition: .2s; }
.btn:hover { transform: translateY(-2px); box-shadow: 0 8px 18px #526df540; }
.btn.secondary { color: #526df5; background: #edf0ff; }
.btn.remove { padding: 7px 10px; color: #bf4b55; background: #fff0f1; font-size: 11px; }
.form-actions { display: flex; justify-content: space-between; gap: 10px; margin-top: 18px; }
.notice { margin-bottom: 14px; padding: 12px 14px; border-radius: 9px; font-size: 13px; }
.notice.error { color: #a32f38; background: #fff0f1; border: 1px solid #f2c9cc; }
.notice.success { color: #176b45; background: #e9f8f0; border: 1px solid #bfe8d0; }
@keyframes fadeUp { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
@media (prefers-reduced-motion: reduce) { *, *::before, *::after { animation: none !important; transition: none !important; } }
@media (max-width: 850px) { .layout { grid-template-columns: 215px 1fr; } .content { padding: 22px 18px; } }
@media (max-width: 650px) {
  .layout { display: block; }
  .sidebar { position: static; height: auto; }
  .nav { display: flex; gap: 4px; overflow-x: auto; }
  .nav-label, .sidebar-bottom { display: none; }
  .nav a { flex: 0 0 auto; }
  .nav a span { display: none; }
  .form-grid { grid-template-columns: 1fr; }
  .field.full { grid-column: auto; }
}
@media (max-width: 450px) {
  .content { padding: 17px 12px; }
  .panel { padding: 15px; }
  .option-row { grid-template-columns: 22px 1fr 55px; gap: 5px; }
  .form-actions { align-items: stretch; flex-direction: column; }
  .form-actions .btn { justify-content: center; }
}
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
      <a href="submissions.php"><span>▤</span>Bài nộp và chấm điểm</a>
      <a class="active" href="questions.php"><span>☷</span>Quản lý câu hỏi</a>
      <a href="exams.php"><span>▦</span>Quản lý đề thi</a>
      <a href="sessions.php"><span>◷</span>Luyện tập và ca thi</a>
    </nav>
    <div class="sidebar-bottom">
      <a href="profile.php">⚙ &nbsp; Hồ sơ giảng viên</a>
      <a href="../logout.php">⇥ &nbsp; Đăng xuất</a>
    </div>
  </aside>

  <main class="main">
    <header class="topbar">
      <strong>Tạo câu hỏi Listening</strong>
      <span class="user"><?= h($_SESSION['ho_ten'] ?? 'Giảng viên') ?></span>
    </header>

    <div class="content">
      <section class="heading">
        <h1>Tạo bộ nghe và câu hỏi</h1>
        <p>Nhập thông tin audio, sau đó thêm một hoặc nhiều câu hỏi thuộc bộ nghe này.</p>
      </section>

      <?php if ($errors): ?>
        <div class="notice error">
          <?php foreach ($errors as $error): ?>
            <div><?= h($error) ?></div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <?php if ($success): ?>
        <div class="notice success">
          <?= h($success) ?> <a href="questions.php"><strong>Quay lại ngân hàng câu hỏi</strong></a>
        </div>
      <?php endif; ?>

      <form method="post">
        <section class="panel">
          <h2>Thông tin bộ nghe</h2>
          <div class="form-grid">
            <div class="field">
              <label for="title">Tên bộ nghe</label>
              <input id="title" name="title" type="text" required placeholder="Ví dụ: Campus tour">
            </div>
            <div class="field">
              <label for="topic">Chủ đề</label>
              <input id="topic" name="topic" type="text" placeholder="Ví dụ: Education">
            </div>
            <div class="field full">
              <label for="audio_path">Đường dẫn file audio</label>
              <input id="audio_path" name="audio_path" type="text" required placeholder="assets/audio/listening/campus-tour.mp3">
              <p class="small-note">Đặt file audio trong thư mục dự án rồi nhập đường dẫn tương đối từ thư mục gốc website.</p>
            </div>
          </div>
        </section>

        <section class="panel">
          <h2>Câu hỏi trong bộ nghe</h2>
          <div id="questionsContainer">
            <div class="question-card" data-question-card data-type="multiple_choice">
              <div class="question-title">
                <span class="question-number">Câu hỏi 1</span>
              </div>

              <div class="form-grid">
                <div class="field">
                  <label>Dạng câu hỏi</label>
                  <select name="questions[0][type]" data-type-select>
                    <option value="multiple_choice">Chọn một đáp án</option>
                    <option value="fill_blank">Điền từ</option>
                    <option value="matching">Nối thông tin</option>
                  </select>
                </div>

                <div class="field full">
                  <label>Nội dung câu hỏi</label>
                  <textarea name="questions[0][content]" required placeholder="Nhập câu hỏi..."></textarea>
                </div>

                <div class="field full options-field">
                  <label>Các lựa chọn — chọn nút tròn cạnh đáp án đúng</label>
                  <?php foreach (['A', 'B', 'C', 'D'] as $i => $label): ?>
                    <div class="option-row">
                      <input type="radio" name="questions[0][correct_index]" value="<?= $i ?>" <?= $i === 0 ? 'checked' : '' ?> aria-label="Đáp án đúng <?= $label ?>">
                      <input type="text" name="questions[0][options][<?= $i ?>]" placeholder="Lựa chọn <?= $label ?>">
                      <span class="correct-label"><?= $label ?></span>
                    </div>
                  <?php endforeach; ?>
                </div>

                <div class="field full answer-field">
                  <label>Đáp án chuẩn</label>
                  <input type="text" name="questions[0][answer]" placeholder="Nhập từ/cụm từ đúng">
                </div>

                <div class="field full">
                  <label>Giải thích (không bắt buộc)</label>
                  <textarea name="questions[0][explanation]" placeholder="Giải thích đáp án..."></textarea>
                </div>
              </div>
            </div>
          </div>

          <button class="btn secondary" type="button" id="addQuestion">＋ Thêm câu hỏi</button>
        </section>

        <div class="form-actions">
          <a class="btn secondary" href="questions.php">← Quay lại</a>
          <button class="btn" type="submit">Lưu bộ nghe và câu hỏi</button>
        </div>
      </form>
    </div>
  </main>
</div>

<script>
const container = document.getElementById('questionsContainer');
let questionIndex = 1;

function updateQuestionCard(card) {
  const select = card.querySelector('[data-type-select]');
  card.dataset.type = select.value;

  const answerInput = card.querySelector('.answer-field input');
  if (answerInput) answerInput.required = select.value === 'fill_blank';
}

container.addEventListener('change', function (event) {
  if (event.target.matches('[data-type-select]')) {
    updateQuestionCard(event.target.closest('[data-question-card]'));
  }
});

container.addEventListener('click', function (event) {
  if (event.target.matches('[data-remove-question]')) {
    event.target.closest('[data-question-card]').remove();
    renumberQuestions();
  }
});

function renumberQuestions() {
  container.querySelectorAll('[data-question-card]').forEach((card, index) => {
    card.querySelector('.question-number').textContent = 'Câu hỏi ' + (index + 1);
  });
}

document.getElementById('addQuestion').addEventListener('click', function () {
  const i = questionIndex++;
  const card = document.createElement('div');

  card.className = 'question-card';
  card.dataset.questionCard = '';
  card.dataset.type = 'multiple_choice';
  card.innerHTML = `
    <div class="question-title">
      <span class="question-number">Câu hỏi</span>
      <button class="btn remove" type="button" data-remove-question>Xóa câu</button>
    </div>
    <div class="form-grid">
      <div class="field">
        <label>Dạng câu hỏi</label>
        <select name="questions[${i}][type]" data-type-select>
          <option value="multiple_choice">Chọn một đáp án</option>
          <option value="fill_blank">Điền từ</option>
          <option value="matching">Nối thông tin</option>
        </select>
      </div>
      <div class="field full">
        <label>Nội dung câu hỏi</label>
        <textarea name="questions[${i}][content]" required placeholder="Nhập câu hỏi..."></textarea>
      </div>
      <div class="field full options-field">
        <label>Các lựa chọn — chọn nút tròn cạnh đáp án đúng</label>
        ${['A','B','C','D'].map((label, optionIndex) => `
          <div class="option-row">
            <input type="radio" name="questions[${i}][correct_index]" value="${optionIndex}" ${optionIndex === 0 ? 'checked' : ''} aria-label="Đáp án đúng ${label}">
            <input type="text" name="questions[${i}][options][${optionIndex}]" placeholder="Lựa chọn ${label}">
            <span class="correct-label">${label}</span>
          </div>
        `).join('')}
      </div>
      <div class="field full answer-field">
        <label>Đáp án chuẩn</label>
        <input type="text" name="questions[${i}][answer]" placeholder="Nhập từ/cụm từ đúng">
      </div>
      <div class="field full">
        <label>Giải thích (không bắt buộc)</label>
        <textarea name="questions[${i}][explanation]" placeholder="Giải thích đáp án..."></textarea>
      </div>
    </div>
  `;

  container.appendChild(card);
  updateQuestionCard(card);
  renumberQuestions();
});
</script>
</body>
</html>