<?php
session_start();
require_once __DIR__ . '/../database.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header('Location: ../index.php');
    exit;
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

function h($value){
    return htmlspecialchars(is_string($value) || is_int($value) ? (string) $value : '',
        ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function fieldText($value) {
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

//Lấy dữ liệu skill từ URL, nếu không có thì mặc định là null và chuyển hướng về trang questions.php
$skill = fieldText($_GET['skill'] ?? null);
if (!isset($skills[$skill])) {
    header('Location: questions.php');
    exit;
}

$hasMaterial = in_array($skill, ['listening', 'reading'], true);
$questionCount = 10;
$errors = [];
$topics = [];
$audioFiles = [];
$success = $_SESSION['question_create_success'] ?? '';
unset($_SESSION['question_create_success']);

//Lấy danh sách chủ đề
try {
    $result = $con->query("SELECT id, name FROM topics ORDER BY (name = 'Khác'), name");
    while ($topic = $result->fetch_assoc()) {
        $topics[(int) $topic['id']] = $topic['name'];
    }
    if (!$topics) {
        $errors[] = 'Bảng topics chưa có chủ đề. Hãy thêm chủ đề trước khi tạo câu hỏi.';
    }
} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    $errors[] = 'Chưa tải được danh sách chủ đề.';
}

// Nếu là kỹ năng nghe, lấy danh sách tệp âm thanh từ thư mục audio
if ($skill === 'listening') {
    $audioFolder = __DIR__ . '/../audio';
    $extensions = ['mp3', 'wav', 'ogg', 'm4a'];
    foreach (glob($audioFolder . '/*') ?: [] as $file) {
        $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        if (is_file($file) && in_array($extension, $extensions)) {
            $name = basename($file);
            $path = 'audio/' . $name;
            if (mb_strlen($path, 'UTF-8') <= 255) {
                $audioFiles[$path] = $name;
            }
        }
    }
    natcasesort($audioFiles);
}

$title = fieldText($_POST['title'] ?? null);
$topicId = $_POST['topic_id'] ?? null;
$passage = fieldText($_POST['content'] ?? null); //Nội dung bài Reading
$audioPath = fieldText($_POST['audio_path'] ?? null);
$prompt = fieldText($_POST['prompt'] ?? null); //Nội dung đề bài Writing hoặc Speaking

$questions = $_POST['questions'] ?? [];
$ready = [];

if (isset($_POST['btn-save'])) {
    if ($topics && !isset($topics[$topicId])) {
        $errors[] = 'Vui lòng chọn một chủ đề trong danh sách.';
    }

    if ($hasMaterial) {
        if ($title === '' || mb_strlen($title, 'UTF-8') > 200) {
            $errors[] = 'Tên bài cần từ 1 đến 200 ký tự.';
        }
        if ($skill === 'reading' && $passage === '') {
            $errors[] = 'Vui lòng nhập nội dung bài đọc.';
        }
        if ($skill === 'listening' && !isset($audioFiles[$audioPath])) {
            $errors[] = 'Vui lòng chọn một tệp nghe có trong danh sách.';
        }

        foreach ($questions as $i => $row) {
            $prefix = 'Câu ' . ($i + 1) . ': ';
            $type = fieldText($row['type'] ?? null);
            $content = fieldText($row['content'] ?? null);
            $explanation = fieldText($row['explanation'] ?? null);
            $answer = null;
            $options = [];

            if ($content === '') {
                $errors[] = $prefix . 'chưa nhập nội dung.';
            }
            if (mb_strlen($explanation, 'UTF-8') > 200) {
                $errors[] = $prefix . 'giải thích tối đa 200 ký tự.';
            }

            if ($type === 'multiple_choice' || $type === 'multiple_select') {
                $optionsInput = is_array($row['options'] ?? null) ? $row['options'] : [];
                $selected = $type === 'multiple_choice' ? [$row['single'] ?? ''] : ($row['multi'] ?? []);

                foreach (['A', 'B', 'C', 'D'] as $j => $label) {
                    $text = fieldText($optionsInput[$j] ?? null);
                    $correct = in_array((string) $j, $selected, true);
                    if ($text !== '') {
                        $options[] = [$label, $text, (int) $correct];
                    } elseif ($correct) {
                        $errors[] = $prefix . 'phương án được đánh dấu đúng đang để trống.';
                    }
                }

                $correctCount = array_sum(array_column($options, 2));
                if (count($options) < 2) {
                    $errors[] = $prefix . 'cần ít nhất hai phương án có nội dung.';
                }
                if ($type === 'multiple_choice' && $correctCount !== 1) {
                    $errors[] = $prefix . 'hãy đánh dấu đúng một đáp án.';
                }
                if ($type === 'multiple_select' && $correctCount < 2) {
                    $errors[] = $prefix . 'hãy đánh dấu ít nhất hai đáp án đúng.';
                }
            } elseif ($type === 'fill_blank') {
                $answer = fieldText($row['answer'] ?? null);
                if ($answer === '') {
                    $errors[] = $prefix . 'chưa nhập đáp án cho chỗ trống.';
                }
            } else {
                $left = is_array($row['left'] ?? null) ? array_values($row['left']) : [];
                $right = is_array($row['right'] ?? null) ? array_values($row['right']) : [];
                $pairs = [];

                for ($j = 0; $j < max(count($left), count($right)); $j++) {
                    $a = fieldText($left[$j] ?? null);
                    $b = fieldText($right[$j] ?? null);
                    if ($a === '' && $b === '') {
                        continue;
                    }
                    if ($a === '' || $b === '') {
                        $errors[] = $prefix . 'cần điền cả hai vế của từng cặp nối.';
                        continue;
                    }
                    $pairs[] = ['left' => $a, 'right' => $b];
                }

                if (count($pairs) < 2) {
                    $errors[] = $prefix . 'cần ít nhất hai cặp nối.';
                }
                $answer = json_encode($pairs, JSON_UNESCAPED_UNICODE);
                if ($answer === false) {
                    $errors[] = $prefix . 'không đọc được nội dung cặp nối.';
                }
            }

            if (is_string($answer) && strlen($answer) > 65535) {
                $errors[] = $prefix . 'nội dung đáp án vượt quá dung lượng lưu.';
            }

            $ready[] = [
                'type' => $type,
                'content' => $content,
                'answer' => $answer,
                'explanation' => $explanation === '' ? null : $explanation,
                'options' => $options
            ];
        }
    } else {
        if ($prompt === '') {
            $errors[] = 'Vui lòng nhập đề bài ' . $skills[$skill] . '.';
        }
        $ready[] = [
            'type' => $skill . '_prompt',
            'content' => $prompt,
            'answer' => null,
            'explanation' => null,
            'options' => []
        ];
    }

    if (!$errors) {
        try {
            $con->begin_transaction();
            $transactionStarted = true;
            $materialId = null;
            $questionTopicId = $topicId;

            if ($hasMaterial) {
                $readingText = $skill === 'reading' ? $passage : null;
                $listeningFile = $skill === 'listening' ? $audioPath : null;
                $materialStmt = $con->prepare(
                    'INSERT INTO materials (skill, title, topic_id, content, audio_path)
                     VALUES (?, ?, ?, ?, ?)'
                );
                $materialStmt->bind_param('ssiss', $skill, $title, $topicId, $readingText, $listeningFile);
                $materialStmt->execute();
                $materialId = $con->insert_id;
                $questionTopicId = null;
            }

            $questionStmt = $con->prepare(
                'INSERT INTO questions
                    (material_id, topic_id, skill, position, question_type, content, correct_answer, explanation)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $optionStmt = null;

            foreach ($ready as $i => $question) {
                $position = $hasMaterial ? $i + 1 : null;
                $questionStmt->bind_param(
                    'iisissss', $materialId, $questionTopicId, $skill, $position,
                    $question['type'], $question['content'], $question['answer'], $question['explanation']
                );
                $questionStmt->execute();
                $questionId = $con->insert_id;

                foreach ($question['options'] as [$label, $optionText, $isCorrect]) {
                    $optionStmt ??= $con->prepare(
                        'INSERT INTO question_options (question_id, option_label, option_content, is_correct)
                         VALUES (?, ?, ?, ?)'
                    );
                    $optionStmt->bind_param('issi', $questionId, $label, $optionText, $isCorrect);
                    $optionStmt->execute();
                }
            }

            $con->commit();
            $_SESSION['question_create_success'] = $hasMaterial
                ? 'Đã lưu bài và đủ 10 câu hỏi.' : 'Đã lưu đề bài ' . $skills[$skill] . '.';
            header('Location: question_create.php?skill=' . $skill, true, 303);
            exit;
        } catch (mysqli_sql_exception $e) {
            $con->rollback();
            error_log($e->getMessage());
            $errors[] = 'Chưa lưu được bài. Nội dung vừa nhập vẫn còn trên form.';
        }
    }
}

if ($hasMaterial) {
    $questions = array_pad($questions, $questionCount, []);
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Tạo câu hỏi <?= h($skills[$skill]) ?> | IELTS Pathway</title>
<style>
* { box-sizing:border-box; }
body { margin:0; background:#f5f7fc; color:#26344d; font:14px/1.5 Arial,sans-serif; }
a { color:#405bc9; text-decoration:none; }
button,input,select,textarea { font:inherit; }
.layout { min-height:100vh; display:grid; grid-template-columns:250px minmax(0,1fr); }
.sidebar {
  font-size:16px; line-height:normal;
  position: sticky; top: 0; height: 100vh; padding: 22px 14px;
  display: flex; flex-direction: column; overflow-y: auto;
  color: #dce5f5; background: #142544;
}
.logo { display: block; margin: 5px 10px 25px; color: white; font-size: 20px; font-weight: 800; }
.logo span { color: #93a7ff; }
.nav-label { margin: 18px 10px 7px; color: #8292ad; font-size: 10px; font-weight: 700; letter-spacing: 1px; text-transform: uppercase; }
.nav a, .sidebar-bottom a {
  display: flex; align-items: center; gap: 10px; margin: 4px 0; padding: 11px;
  border-radius: 9px; color: #c1cce0; font-size: 13px; line-height: 1.4; transition: .2s;
}
.nav a span { flex: 0 0 18px; text-align: center; }
.nav a:hover, .sidebar-bottom a:hover { color: white; background: #ffffff14; transform: translateX(3px); }
.nav a.active { color: white; background: linear-gradient(110deg, #526df5, #8559e8); }
.sidebar-bottom { margin-top: auto; padding-top: 12px; border-top: 1px solid #ffffff20; }
main { min-width:0; }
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
@media(max-width:900px) {
  .layout { grid-template-columns:215px minmax(0,1fr); }
}
@media(max-width:720px) {
  .content,.topbar { padding:16px; }
}
@media(max-width:700px) {
  .layout { display:block; }
  .sidebar { position:static; height:auto; }
  .nav { display:flex; gap:4px; overflow-x:auto; }
  .nav-label,.sidebar-bottom { display:none; }
  .nav a { flex:0 0 auto; }
  .nav a span { display:none; }
}
@media(prefers-reduced-motion:reduce) { *,*::before,*::after { animation:none!important; transition:none!important; } }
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
      <a href="submissions.php"><span>▤</span>Luyện tập và chấm điểm</a>
      <a class="active" href="questions.php"><span>☷</span>Ngân hàng câu hỏi</a>
      <a href="exams.php"><span>▦</span>Ngân hàng đề thi</a>
      <a href="sessions.php"><span>◷</span>Kỳ thi chính thức</a>
    </nav>

    <div class="sidebar-bottom">
      <a href="profile.php">⚙ &nbsp; Hồ sơ giảng viên</a>
      <a href="../logout.php">⇥ &nbsp; Đăng xuất</a>
    </div>
  </aside>

  <main>
    <header class="topbar">
      <strong>Ngân hàng câu hỏi</strong>
      <span><?= h($_SESSION['ho_ten'] ?? 'Giảng viên') ?></span>
    </header>

    <div class="content">
      <a href="questions.php">← Quay lại</a>
      <h1>Tạo câu hỏi <?= h($skills[$skill]) ?></h1>

      <?php if ($success): ?>
        <div class="notice success" role="status"><?= h($success) ?></div>
      <?php endif; ?>
      <?php if ($errors): ?>
        <div class="notice error" role="alert">
          <?php foreach ($errors as $e): ?><div><?= h($e) ?></div><?php endforeach; ?>
        </div>
      <?php endif; ?>

      <form method="post" action="?skill=<?= h($skill) ?>">
        <section class="panel">
          <label for="topicId">Chủ đề</label>
          <select id="topicId" name="topic_id">
            <option value="">Chọn một chủ đề</option>
            <?php foreach ($topics as $id => $name): ?>
              <option value="<?= $id ?>" <?= $topicId === $id ? 'selected' : '' ?>><?= h($name) ?></option>
            <?php endforeach; ?>
          </select>
        </section>

        <?php if ($hasMaterial): ?>
          <section class="panel">
            <h2><?= $skill === 'reading' ? 'Bài đọc' : 'Bộ nghe' ?></h2>
            <label>Tên bài
              <input name="title" value="<?= h($title) ?>" maxlength="200">
            </label>

            <?php if ($skill === 'reading'): ?>
              <label>Nội dung bài đọc
                <textarea name="content" rows="8"><?= h($passage) ?></textarea>
              </label>
            <?php else: ?>
              <label for="audioFile">Chọn tệp nghe</label>
                <select id="audioFile" name="audio_path">
                    <option value="">-- Chọn tệp nghe --</option>
                    <?php foreach ($audioFiles as $path => $name): ?>
                        <option value="<?= h($path) ?>"
                                data-src="../audio/<?= h(rawurlencode($name)) ?>"
                                <?= $audioPath === $path ? 'selected' : '' ?>>
                            <?= h($name) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (!$audioFiles): ?>
                    <p class="hint">Chưa có tệp nghe. Thêm file vào thư mục audio/ rồi tải lại trang.</p>
                <?php endif; ?>
                <audio id="audioPreview" controls hidden style="width:100%; margin-top:10px"></audio>
            <?php endif; ?>
          </section>

          <h2>Câu hỏi của <?= $skill === 'reading' ? 'bài đọc' : 'bộ nghe' ?></h2>
          <p class="hint">Nhập đủ 10 câu theo thứ tự hiển thị. Hệ thống lưu cả bộ trong một lần.</p>
          <div id="questionList">
          <?php foreach ($questions as $i => $row): ?>
            <?php
              $type = $row['type'] ?? 'multiple_choice';
              $multi = is_array($row['multi'] ?? null) ? $row['multi'] : [];
              $left = is_array($row['left'] ?? null) ? array_values($row['left']) : [];
              $right = is_array($row['right'] ?? null) ? array_values($row['right']) : [];
              $optionsInput = is_array($row['options'] ?? null) ? $row['options'] : [];
            ?>
            <fieldset class="question">
              <legend>Câu <span class="number"><?= $i + 1 ?></span></legend>

              <label>Dạng câu hỏi
                <select name="questions[<?= $i ?>][type]" class="type-select">
                  <?php foreach ($types as $value => $label): ?>
                    <option value="<?= h($value) ?>" <?= $type === $value ? 'selected' : '' ?>><?= h($label) ?></option>
                  <?php endforeach; ?>
                </select>
              </label>

              <label>Nội dung câu hỏi
                <textarea name="questions[<?= $i ?>][content]" rows="2"><?= h($row['content'] ?? '') ?></textarea>
              </label>

              <div data-block="choices">
                <p class="hint">Nhập từ 2 đến 4 lựa chọn và đánh dấu đáp án đúng bên trái.</p>
                <?php foreach (['A', 'B', 'C', 'D'] as $j => $letter): ?>
                  <div class="option">
                    <input class="single" type="radio" name="questions[<?= $i ?>][single]" value="<?= $j ?>"
                          <?= ($row['single'] ?? '') === (string) $j ? 'checked' : '' ?>>
                    <input class="multi" type="checkbox" name="questions[<?= $i ?>][multi][]" value="<?= $j ?>"
                          <?= in_array((string) $j, $multi, true) ? 'checked' : '' ?>>
                    <input name="questions[<?= $i ?>][options][]" value="<?= h($optionsInput[$j] ?? '') ?>"
                          placeholder="Lựa chọn <?= $letter ?>">
                  </div>
                <?php endforeach; ?>
              </div>

              <div data-block="blank">
                <label>Đáp án của chỗ trống
                  <input name="questions[<?= $i ?>][answer]" value="<?= h($row['answer'] ?? '') ?>">
                </label>
              </div>

              <div data-block="pairs">
                <p class="hint">Mỗi dòng là một cặp đúng. Nhập ít nhất hai cặp.</p>
                <div class="pairs-list">
                  <?php for ($j = 0; $j < max(2, count($left), count($right)); $j++): ?>
                    <div class="pair">
                      <input name="questions[<?= $i ?>][left][]" value="<?= h($left[$j] ?? '') ?>"
                            placeholder="Vế trái, ví dụ Anna">
                      <span>↔</span>
                      <input name="questions[<?= $i ?>][right][]" value="<?= h($right[$j] ?? '') ?>"
                            placeholder="Vế phải, ví dụ Music Club">
                    </div>
                  <?php endfor; ?>
                </div>
                <button type="button" data-action="pair">＋ Thêm cặp nối</button>
              </div>

              <label>Giải thích đáp án <small>(không bắt buộc)</small>
                <textarea name="questions[<?= $i ?>][explanation]" rows="2" maxlength="200"><?= h($row['explanation'] ?? '') ?></textarea>
              </label>
            </fieldset>
          <?php endforeach; ?>
          </div>

          <div class="buttons">
            <button class="primary" type="submit" name="btn-save" <?= $topics ? '' : 'disabled' ?>>Lưu bài và 10 câu hỏi</button>
          </div>

        <?php else: ?>
          <section class="panel">
            <label for="prompt"><?= $skill === 'writing' ? 'Đề bài Writing' : 'Chủ đề và câu hỏi gợi ý Speaking' ?></label>
            <textarea id="prompt" name="prompt" rows="8"
                      placeholder="<?= $skill === 'writing' ? 'Nhập yêu cầu bài viết…' : 'Nhập chủ đề nói và các ý thí sinh cần trình bày…' ?>"><?= h($prompt) ?></textarea>
          </section>
          <button class="primary" type="submit" name="btn-save" <?= $topics ? '' : 'disabled' ?>>Lưu đề bài <?= h($skills[$skill]) ?></button>
        <?php endif; ?>
      </form>
    </div>
  </main>
</div>

<?php if ($hasMaterial): ?>
<script>
const list = document.getElementById('questionList');

const audioFile = document.getElementById('audioFile');
const audioPreview = document.getElementById('audioPreview');

if (audioFile && audioPreview) {
    function previewAudio() {
        const src = audioFile.selectedOptions[0]?.dataset.src;
        audioPreview.pause();
        audioPreview.hidden = !src;

        if (src) audioPreview.src = src;
        else audioPreview.removeAttribute('src');

        audioPreview.load();
    }

    audioFile.addEventListener('change', previewAudio);
    previewAudio();
}
function updateCard(card) {
  const type = card.querySelector('.type-select').value;
  const isChoice = type === 'multiple_choice' || type === 'multiple_select';

  for (const block of card.querySelectorAll('[data-block]')) {
    const show = (block.dataset.block === 'choices' && isChoice)
      || (block.dataset.block === 'blank' && type === 'fill_blank')
      || (block.dataset.block === 'pairs' && type === 'matching');

    block.hidden = !show;
    block.querySelectorAll('input').forEach(input => input.disabled = !show);
  }

  card.querySelectorAll('.single, .multi').forEach(input => {
    const show = input.classList.contains('single') ? type === 'multiple_choice' : type === 'multiple_select';
    input.hidden = !show;
    input.disabled = !show;
  });
}

list.querySelectorAll('.question').forEach(updateCard);

list.addEventListener('change', event => {
  if (event.target.matches('.type-select')) updateCard(event.target.closest('.question'));
});

list.addEventListener('click', event => {
  const button = event.target.closest('[data-action="pair"]');
  if (!button) return;

  const pairs = button.closest('.question').querySelector('.pairs-list');
  const pair = pairs.firstElementChild.cloneNode(true);
  pair.querySelectorAll('input').forEach(input => input.value = '');
  pairs.appendChild(pair);
  pair.querySelector('input').focus();
});
</script>
<?php endif; ?>
</body>
</html>
