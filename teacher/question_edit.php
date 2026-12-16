<?php
session_start();
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'teacher') {
    header('Location: ../index.php');
    exit;
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require_once __DIR__ . '/../database.php';

function h(string|int|null $value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function inputText($value): string {
    return is_string($value) ? trim($value) : '';
}

$skills = [
    'listening' => 'Listening',
    'reading' => 'Reading',
    'writing' => 'Writing',
    'speaking' => 'Speaking'
];
$types = [
    'multiple_choice' => 'Chọn một đáp án đúng',
    'multiple_select' => 'Chọn nhiều đáp án đúng',
    'fill_blank' => 'Điền vào chỗ trống',
    'matching' => 'Nối thông tin'
];
$letters = ['A', 'B', 'C', 'D'];

$questionId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1]
]);
$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
$_SESSION['question_edit_token'] ??= bin2hex(random_bytes(32));
$saved = (int) ($_SESSION['question_edit_saved'] ?? 0) === $questionId;
if ($saved) {
    unset($_SESSION['question_edit_saved']);
}

$question = null;
$hasMaterial = false;
$errors = [];
$topics = [];
$optionText = [];
$selectedOptions = [];
$pairs = [];
$audioUrl = null;
$inTransaction = false;

try {
    if (!$questionId) {
        http_response_code(404);
    } else {
        $stmt = $con->prepare(
            'SELECT q.id, q.skill, q.position, q.topic_id, q.question_type, q.content,
                    q.correct_answer, q.explanation, m.title AS material_title,
                    m.content AS passage, m.audio_path, t.name AS topic_name
             FROM questions AS q
             LEFT JOIN materials AS m ON m.id = q.material_id
             LEFT JOIN topics AS t ON t.id = COALESCE(m.topic_id, q.topic_id)
             WHERE q.id = ?'
        );
        $stmt->bind_param('i', $questionId);
        $stmt->execute();
        $question = $stmt->get_result()->fetch_assoc();

        if (!$question) {
            http_response_code(404);
        }
    }

    if ($question) {
        $skill = $question['skill'];
        $hasMaterial = in_array($skill, ['listening', 'reading'], true);
        $type = $question['question_type'];
        $content = $question['content'];
        $explanation = $question['explanation'] ?? '';
        $answer = $type === 'fill_blank' ? ($question['correct_answer'] ?? '') : '';
        $topicId = $question['topic_id'] === null ? null : (int) $question['topic_id'];

        if ($hasMaterial) {
            $stmt = $con->prepare(
                'SELECT option_label, option_content, is_correct
                 FROM question_options WHERE question_id = ? ORDER BY id'
            );
            $stmt->bind_param('i', $questionId);
            $stmt->execute();
            $result = $stmt->get_result();
            while ($option = $result->fetch_assoc()) {
                $label = $option['option_label'];
                $optionText[$label] = $option['option_content'];
                if ((int) $option['is_correct'] === 1) {
                    $selectedOptions[] = $label;
                }
            }

            if ($type === 'matching') {
                $storedPairs = json_decode($question['correct_answer'] ?? '', true);
                if (is_array($storedPairs)) {
                    foreach ($storedPairs as $pair) {
                        $pairs[] = [
                            'left' => inputText($pair['left'] ?? null),
                            'right' => inputText($pair['right'] ?? null)
                        ];
                    }
                }
            }
        } else {
            $result = $con->query("SELECT id, name FROM topics ORDER BY (name = 'Khác'), name");
            while ($topic = $result->fetch_assoc()) {
                $topics[(int) $topic['id']] = $topic['name'];
            }
        }

        $audioPath = $question['audio_path'] ?? '';
        if ($skill === 'listening' && preg_match('~^audio/[^/\\\\:]+$~uD', $audioPath)
            && is_file(__DIR__ . '/../' . $audioPath)) {
            $audioUrl = '../audio/' . rawurlencode(basename($audioPath));
        }
    }

    if ($question && $isPost) {
        $token = inputText($_POST['token'] ?? null);
        if (!hash_equals($_SESSION['question_edit_token'], $token)) {
            $errors[] = 'Phiên biểu mẫu đã hết hạn. Hãy tải lại trang rồi thử lại.';
        }

        $content = inputText($_POST['content'] ?? null);
        $explanation = inputText($_POST['explanation'] ?? null);
        $newOptions = [];
        $correctAnswer = null;

        if ($content === '') {
            $errors[] = 'Vui lòng nhập nội dung câu hỏi.';
        }
        if (mb_strlen($explanation, 'UTF-8') > 200) {
            $errors[] = 'Phần giải thích tối đa 200 ký tự.';
        }

        if (!$hasMaterial) {
            $type = $skill . '_prompt';
            $topicInput = $_POST['topic_id'] ?? '';
            if ($topicInput === '' && $question['topic_id'] === null) {
                // Cho phép sửa nội dung đề cũ chưa từng được gắn chủ đề.
                $topicId = null;
            } else {
                $topicId = filter_var($topicInput, FILTER_VALIDATE_INT);
                if (!$topicId || !isset($topics[$topicId])) {
                    $errors[] = 'Vui lòng chọn một chủ đề hợp lệ.';
                }
            }
        } else {
            $type = inputText($_POST['question_type'] ?? null);
            if (!isset($types[$type])) {
                $errors[] = 'Dạng câu hỏi không hợp lệ.';
            } elseif ($type === 'multiple_choice' || $type === 'multiple_select') {
                $postedOptions = is_array($_POST['options'] ?? null) ? $_POST['options'] : [];
                $selectedOptions = $type === 'multiple_choice'
                    ? [inputText($_POST['single_correct'] ?? null)]
                    : (is_array($_POST['multi_correct'] ?? null) ? $_POST['multi_correct'] : []);
                $correctCount = 0;
                $optionText = [];
                foreach ($letters as $label) {
                    $text = inputText($postedOptions[$label] ?? null);
                    $optionText[$label] = $text;
                    $isCorrect = in_array($label, $selectedOptions, true);
                    if ($text === '') {
                        if ($isCorrect) {
                            $errors[] = "Phương án $label được đánh dấu đúng nhưng chưa có nội dung.";
                        }
                        continue;
                    }
                    $newOptions[$label] = ['text' => $text, 'correct' => (int) $isCorrect];
                    $correctCount += (int) $isCorrect;
                }
                if (count($newOptions) < 2) {
                    $errors[] = 'Nhập ít nhất hai phương án.';
                }
                if ($type === 'multiple_choice' && $correctCount !== 1) {
                    $errors[] = 'Hãy đánh dấu đúng một phương án.';
                }
                if ($type === 'multiple_select' && $correctCount < 2) {
                    $errors[] = 'Hãy đánh dấu ít nhất hai phương án đúng.';
                }
            } elseif ($type === 'fill_blank') {
                $answer = inputText($_POST['answer'] ?? null);
                if ($answer === '') {
                    $errors[] = 'Vui lòng nhập đáp án điền từ.';
                }
                $correctAnswer = $answer;
            } else {
                $left = is_array($_POST['pair_left'] ?? null) ? $_POST['pair_left'] : [];
                $right = is_array($_POST['pair_right'] ?? null) ? $_POST['pair_right'] : [];
                $pairs = [];
                $completePairs = [];
                foreach (array_unique(array_merge(array_keys($left), array_keys($right))) as $index) {
                    $first = inputText($left[$index] ?? null);
                    $second = inputText($right[$index] ?? null);
                    if ($first === '' && $second === '') {
                        continue;
                    }
                    $pair = ['left' => $first, 'right' => $second];
                    $pairs[] = $pair;
                    if ($first === '' || $second === '') {
                        $errors[] = 'Mỗi cặp nối cần đủ hai vế.';
                    } else {
                        $completePairs[] = $pair;
                    }
                }
                if (count($completePairs) < 2) {
                    $errors[] = 'Cần ít nhất hai cặp nối.';
                }
                $correctAnswer = json_encode($completePairs, JSON_UNESCAPED_UNICODE);
                if ($correctAnswer === false) {
                    $errors[] = 'Dữ liệu của các cặp nối không hợp lệ.';
                }
            }
        }
        if (is_string($correctAnswer) && strlen($correctAnswer) > 65535) {
            $errors[] = 'Nội dung đáp án vượt quá dung lượng lưu.';
        }

        if (!$errors) {
            $con->begin_transaction();
            $inTransaction = true;

            $stmt = $con->prepare(
                'UPDATE questions
                 SET topic_id = ?, question_type = ?, content = ?, correct_answer = ?, explanation = ?
                 WHERE id = ?'
            );
            $savedExplanation = $explanation === '' ? null : $explanation;
            $stmt->bind_param('issssi', $topicId, $type, $content, $correctAnswer, $savedExplanation, $questionId);
            $stmt->execute();

            // Dùng lại ID của phương án còn giữ cùng nhãn.
            $stmt = $con->prepare('SELECT id, option_label FROM question_options WHERE question_id = ? ORDER BY id FOR UPDATE');
            $stmt->bind_param('i', $questionId);
            $stmt->execute();
            $result = $stmt->get_result();
            $updateOption = null;
            $deleteOption = null;

            while ($oldOption = $result->fetch_assoc()) {
                $label = $oldOption['option_label'];
                $optionId = (int) $oldOption['id'];
                if (isset($newOptions[$label])) {
                    $updateOption ??= $con->prepare('UPDATE question_options SET option_content = ?, is_correct = ? WHERE id = ?');
                    $text = $newOptions[$label]['text'];
                    $correct = $newOptions[$label]['correct'];
                    $updateOption->bind_param('sii', $text, $correct, $optionId);
                    $updateOption->execute();
                    unset($newOptions[$label]);
                } else {
                    $deleteOption ??= $con->prepare('DELETE FROM question_options WHERE id = ?');
                    $deleteOption->bind_param('i', $optionId);
                    $deleteOption->execute();
                }
            }

            if ($newOptions) {
                $stmt = $con->prepare(
                    'INSERT INTO question_options (question_id, option_label, option_content, is_correct)
                     VALUES (?, ?, ?, ?)'
                );
                foreach ($newOptions as $label => $option) {
                    $stmt->bind_param('issi', $questionId, $label, $option['text'], $option['correct']);
                    $stmt->execute();
                }
            }

            $con->commit();
            $inTransaction = false;
            $_SESSION['question_edit_saved'] = $questionId;
            header('Location: question_edit.php?id=' . $questionId, true, 303);
            exit;
        }
    }
} catch (mysqli_sql_exception $e) {
    if ($inTransaction) {
        $con->rollback();
    }
    error_log($e->getMessage());
    $errors[] = $isPost ? 'Chưa lưu được câu hỏi. Hãy thử lại.' : 'Chưa tải được đầy đủ dữ liệu câu hỏi.';
    if (!$inTransaction) {
        $question = null;
        http_response_code(503);
    }
}

$pairRows = array_pad($pairs, 2, ['left' => '', 'right' => '']);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Chỉnh sửa câu hỏi | IELTS Pathway</title>
<style>
* { box-sizing:border-box; }
body { margin:0; background:#f5f7fc; color:#26344d; font:14px/1.5 Arial,sans-serif; }
a { color:#405bc9; text-decoration:none; }
button,input,select,textarea { font:inherit; }
.layout { min-height:100vh; display:grid; grid-template-columns:250px minmax(0,1fr); }
.sidebar { position:sticky; top:0; height:100vh; overflow:auto; display:flex; flex-direction:column; padding:22px 14px; background:#142544; }
.logo { margin:4px 10px 24px; color:white; font-size:21px; font-weight:800; }
.logo span { color:#93a7ff; }
.nav-label { margin:16px 10px 6px; color:#a4b3ca; font-size:11px; text-transform:uppercase; letter-spacing:.08em; }
.sidebar nav a,.sidebar-bottom a { display:block; margin:3px 0; padding:10px 12px; border-radius:9px; color:#d7e0f0; transition:.18s; }
.sidebar nav a:hover,.sidebar-bottom a:hover { background:#ffffff18; transform:translateX(2px); }
.sidebar a.active { color:white; background:linear-gradient(110deg,#5067df,#7853c8); }
.sidebar-bottom { margin-top:auto; padding-top:12px; border-top:1px solid #ffffff25; }
.topbar { padding:19px 28px; display:flex; justify-content:space-between; gap:15px; background:white; border-bottom:1px solid #e6eaf2; }
.content { max-width:960px; margin:auto; padding:26px; animation:appear .3s ease; }
h1 { margin:6px 0 18px; color:#142544; font-size:27px; }
h2 { margin:0 0 14px; color:#263b61; font-size:18px; }
.panel,.question { margin:0 0 16px; padding:20px; border:1px solid #e1e6f0; border-radius:14px; background:white; box-shadow:0 5px 18px #25375a08; }
.question { min-width:0; border-left:4px solid #6978dd; }
.question legend { padding:0 7px; font-weight:700; color:#4057bd; }
label { display:block; margin:10px 0; font-weight:600; }
input:not([type=checkbox]):not([type=radio]),select,textarea { display:block; width:100%; padding:10px 12px; margin-top:5px; border:1px solid #cad2e1; border-radius:8px; color:#26344d; background:white; }
textarea { resize:vertical; }
:focus-visible { outline:3px solid #b9c7ff; outline-offset:2px; }
.hint { color:#58677d; font-size:13px; }
.option,.pair { display:grid; align-items:center; gap:9px; margin:6px 0; }
.option { grid-template-columns:22px 1fr; }
.pair { grid-template-columns:1fr auto 1fr; }
input[type=radio],input[type=checkbox] { width:17px; height:17px; accent-color:#526df5; }
.buttons { display:flex; flex-wrap:wrap; align-items:center; gap:10px; }
button,.button { display:inline-block; padding:10px 14px; border:0; border-radius:8px; background:#edf0ff; color:#354bae; font-weight:700; cursor:pointer; transition:.18s; }
button:hover,.button:hover { transform:translateY(-1px); }
.primary { background:#495ed6; color:white; }
button:disabled { cursor:not-allowed; opacity:.55; }
.notice { margin:12px 0; padding:12px 16px; border-radius:9px; }
.error { background:#fff0f1; color:#932637; }
.success { background:#e6f6ed; color:#186443; }
[hidden] { display:none !important; }
@keyframes appear { from { opacity:0; transform:translateY(6px); } to { opacity:1; transform:none; } }
@media(max-width:720px) {
  .layout { display:block; } .sidebar { position:static; height:auto; padding:12px; }
  .logo { margin:0 8px 8px; } .sidebar nav,.sidebar-bottom { display:flex; overflow-x:auto; }
  .sidebar nav a,.sidebar-bottom a { white-space:nowrap; } .nav-label { display:none; }
  .sidebar-bottom { margin-top:6px; padding-top:4px; } .content,.topbar { padding:16px; }
}
@media(prefers-reduced-motion:reduce) { *,*::before,*::after { animation:none!important; transition:none!important; } }
.context p { margin:6px 0; }
.passage { white-space:pre-wrap; max-height:260px; overflow:auto; overflow-wrap:anywhere; }
.option { grid-template-columns:72px minmax(0,1fr); }
.option label { display:flex; align-items:center; gap:4px; font-weight:400; }
.pair { grid-template-columns:minmax(0,1fr) minmax(0,1fr) auto; }
.pair button { padding:8px 10px; }
.error ul { margin:0; padding-left:18px; }
audio { width:100%; margin-top:10px; }
</style>
</head>
<body>
<div class="layout">
  <aside class="sidebar">
    <a class="logo" href="../home.php">IELTS<span>Pathway</span></a>
    <nav>
      <p class="nav-label">Tổng quan</p>
      <a href="../home.php">⌂ &nbsp; Trang chủ</a>
      <p class="nav-label">Quản lý</p>
      <a href="students.php">Quản lý sinh viên</a>
      <a href="submissions.php">Bài nộp và chấm điểm</a>
      <a class="active" href="questions.php" aria-current="page">Quản lý câu hỏi</a>
      <a href="exams.php">Quản lý đề thi</a>
      <a href="sessions.php">Quản lý ca thi</a>
    </nav>
    <div class="sidebar-bottom">
      <a href="profile.php">Hồ sơ giảng viên</a>
      <a href="../logout.php">Đăng xuất</a>
    </div>
  </aside>

  <main>
    <header class="topbar">
      <strong>Ngân hàng câu hỏi</strong>
      <span><?= h($_SESSION['ho_ten'] ?? 'Giảng viên') ?></span>
    </header>

    <div class="content">
      <a href="questions.php">← Danh sách câu hỏi</a>
      <h1>Chỉnh sửa câu hỏi<?= $question ? ' #' . h($questionId) : '' ?></h1>

      <?php if ($saved): ?>
        <p class="notice success" role="status">Đã lưu thay đổi.</p>
      <?php endif; ?>
      <?php if ($errors): ?>
        <div class="notice error" role="alert">
          <ul>
            <?php foreach (array_unique($errors) as $error): ?>
              <li><?= h($error) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <?php if (!$question): ?>
        <?php if (!$errors): ?><p class="panel">Không tìm thấy câu hỏi.</p><?php endif; ?>
      <?php else: ?>
        <section class="panel context">
          <h2><?= h($skills[$skill] ?? $skill) ?></h2>
          <?php if ($hasMaterial): ?>
            <?php if ($question['material_title'] !== null): ?>
              <p><strong>Bộ câu hỏi</strong> · <?= h($question['material_title']) ?></p>
            <?php endif; ?>
            <?php if ($question['topic_name'] !== null): ?>
              <p><strong>Chủ đề</strong> · <?= h($question['topic_name']) ?></p>
            <?php endif; ?>
            <?php if ($question['position'] !== null): ?>
              <p><strong>Vị trí trong bộ</strong> · <?= h($question['position']) ?></p>
            <?php endif; ?>
            <?php if ($skill === 'reading' && $question['passage'] !== null): ?>
              <details>
                <summary>Xem bài đọc</summary>
                <p class="passage"><?= h($question['passage']) ?></p>
              </details>
            <?php endif; ?>
            <?php if ($audioUrl !== null): ?>
              <audio controls preload="none" src="<?= h($audioUrl) ?>"></audio>
            <?php elseif ($skill === 'listening' && !empty($question['audio_path'])): ?>
              <p class="hint">Không tìm thấy tệp nghe <?= h(basename($question['audio_path'])) ?>.</p>
            <?php endif; ?>
          <?php endif; ?>
        </section>

        <form method="post" action="question_edit.php?id=<?= h($questionId) ?>" id="questionForm">
          <input type="hidden" name="token" value="<?= h($_SESSION['question_edit_token']) ?>">
          <section class="panel">
            <?php if ($hasMaterial): ?>
              <label for="questionType">Dạng câu hỏi</label>
              <select id="questionType" name="question_type" required>
                <?php if (!isset($types[$type])): ?><option value="">Chọn dạng câu hỏi</option><?php endif; ?>
                <?php foreach ($types as $code => $label): ?>
                  <option value="<?= h($code) ?>" <?= $type === $code ? 'selected' : '' ?>><?= h($label) ?></option>
                <?php endforeach; ?>
              </select>
            <?php else: ?>
              <label for="topic">Chủ đề</label>
              <select id="topic" name="topic_id" <?= $question['topic_id'] !== null ? 'required' : '' ?>>
                <option value="">Chọn chủ đề</option>
                <?php foreach ($topics as $id => $name): ?>
                  <option value="<?= h($id) ?>" <?= $topicId === $id ? 'selected' : '' ?>><?= h($name) ?></option>
                <?php endforeach; ?>
              </select>
            <?php endif; ?>

            <label for="questionContent"><?= $hasMaterial ? 'Nội dung câu hỏi' : 'Nội dung đề bài' ?></label>
            <textarea id="questionContent" name="content" rows="6" required><?= h($content) ?></textarea>

            <?php if ($hasMaterial): ?>
              <div id="choicesBlock" <?= in_array($type, ['multiple_choice', 'multiple_select'], true) ? '' : 'hidden' ?>>
                <p class="hint">Nhập phương án và đánh dấu đáp án đúng.</p>
                <?php foreach ($letters as $letter):
                    $checked = in_array($letter, $selectedOptions, true);
                ?>
                  <div class="option">
                    <label data-choice="single">
                      <input type="radio" name="single_correct" value="<?= $letter ?>" <?= $checked ? 'checked' : '' ?>>
                      <?= $letter ?>
                    </label>
                    <label data-choice="multiple">
                      <input type="checkbox" name="multi_correct[]" value="<?= $letter ?>" <?= $checked ? 'checked' : '' ?>>
                      <?= $letter ?>
                    </label>
                    <input name="options[<?= $letter ?>]" value="<?= h($optionText[$letter] ?? '') ?>"
                           aria-label="Nội dung phương án <?= $letter ?>" placeholder="Phương án <?= $letter ?>">
                  </div>
                <?php endforeach; ?>
              </div>

              <div id="answerBlock" <?= $type === 'fill_blank' ? '' : 'hidden' ?>>
                <label for="answer">Đáp án điền từ</label>
                <input id="answer" name="answer" value="<?= h($answer) ?>">
              </div>

              <div id="matchingBlock" <?= $type === 'matching' ? '' : 'hidden' ?>>
                <p class="hint">Nhập ít nhất hai cặp. Mỗi dòng là một cặp đúng.</p>
                <div id="pairList">
                  <?php foreach ($pairRows as $pair): ?>
                    <div class="pair">
                      <input name="pair_left[]" value="<?= h($pair['left']) ?>" placeholder="Vế trái" aria-label="Vế trái">
                      <input name="pair_right[]" value="<?= h($pair['right']) ?>" placeholder="Vế phải" aria-label="Vế phải">
                      <button type="button" data-remove-pair>Xóa</button>
                    </div>
                  <?php endforeach; ?>
                </div>
                <button type="button" id="addPair">Thêm cặp nối</button>
                <template id="pairTemplate">
                  <div class="pair">
                    <input name="pair_left[]" placeholder="Vế trái" aria-label="Vế trái">
                    <input name="pair_right[]" placeholder="Vế phải" aria-label="Vế phải">
                    <button type="button" data-remove-pair>Xóa</button>
                  </div>
                </template>
              </div>
            <?php endif; ?>

            <label for="explanation">Giải thích hoặc ghi chú <small>(không bắt buộc)</small></label>
            <textarea id="explanation" name="explanation" rows="3" maxlength="200"><?= h($explanation) ?></textarea>
          </section>

          <div class="buttons">
            <button type="submit" class="primary">Lưu thay đổi</button>
            <a class="button" href="questions.php">Hủy</a>
          </div>
        </form>
      <?php endif; ?>
    </div>
  </main>
</div>

<?php if ($question && $hasMaterial): ?>
<script>
const questionType = document.getElementById('questionType');
const choicesBlock = document.getElementById('choicesBlock');
const answerBlock = document.getElementById('answerBlock');
const matchingBlock = document.getElementById('matchingBlock');
const pairList = document.getElementById('pairList');

function showBlock(block, visible) {
    block.hidden = !visible;
    block.querySelectorAll('input').forEach(input => {
        input.disabled = !visible;
    });
}

function showFieldsForType() {
    const type = questionType.value;
    showBlock(choicesBlock, type === 'multiple_choice' || type === 'multiple_select');
    showBlock(answerBlock, type === 'fill_blank');
    showBlock(matchingBlock, type === 'matching');

    choicesBlock.querySelectorAll('[data-choice]').forEach(label => {
        const visible = label.dataset.choice === 'single'
            ? type === 'multiple_choice'
            : type === 'multiple_select';
        label.hidden = !visible;
        label.querySelector('input').disabled = !visible;
    });
    document.getElementById('answer').required = type === 'fill_blank';
}

questionType.addEventListener('change', showFieldsForType);
showFieldsForType();

document.getElementById('addPair').addEventListener('click', () => {
    const pair = document.getElementById('pairTemplate').content.cloneNode(true);
    pairList.appendChild(pair);
    pairList.lastElementChild.querySelector('input').focus();
});

pairList.addEventListener('click', event => {
    const button = event.target.closest('[data-remove-pair]');
    if (!button) return;

    const pair = button.closest('.pair');
    if (pairList.children.length > 2) {
        pair.remove();
    } else {
        pair.querySelectorAll('input').forEach(input => { input.value = ''; });
    }
});
</script>
<?php endif; ?>
</body>
</html>
