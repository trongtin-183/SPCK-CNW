<?php
session_start();
require_once __DIR__ . '/../database.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header('Location: ../index.php');
    exit;
}

function h($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$skills = [
    'listening' => 'Listening',
    'reading'   => 'Reading',
    'writing'   => 'Writing',
    'speaking'  => 'Speaking'
];

$types = [
    'multiple_choice' => 'Chọn một đáp án đúng',
    'multiple_select' => 'Chọn nhiều đáp án đúng',
    'fill_blank'      => 'Điền vào chỗ trống',
    'matching'        => 'Nối thông tin'
];

$skill = $_GET['skill'] ?? '';
if (!isset($skills[$skill])) {
    header('Location: questions.php');
    exit;
}

$audioFiles = [];
if ($skill === 'listening') {
    $audioFolder = __DIR__ . '/../audio';
    $extensions = ['mp3', 'wav', 'ogg', 'm4a'];
    foreach (glob($audioFolder . '/*') ?: [] as $file) {
        $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        if (is_file($file) && in_array($extension, $extensions, true)) {
            $name = basename($file);
            $audioFiles['audio/' . $name] = $name;
        }
    }
    natcasesort($audioFiles);
}

$hasMaterial = in_array($skill, ['listening', 'reading'], true);
$skillName = $skills[$skill];
$errors = [];
$success = '';

$title = trim($_POST['title'] ?? '');
$topic = trim($_POST['topic'] ?? '');
$passage = trim($_POST['passage'] ?? '');
$audioPath = trim($_POST['audio_path'] ?? '');
$prompt = trim($_POST['prompt'] ?? '');

$postedRows = $_POST['questions'] ?? [];
$rows = is_array($postedRows) ? array_values(array_filter($postedRows, 'is_array')) : [];
$ready = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    

    if ($hasMaterial) {
        if ($title === '') $errors[] = 'Vui lòng nhập tên bài.';
        if ($skill === 'reading' && $passage === '') $errors[] = 'Vui lòng nhập nội dung bài đọc.';
        if ($skill === 'listening' && !isset($audioFiles[$audioPath])) $errors[] = 'Vui lòng chọn một tệp nghe có trong danh sách.';
        if (!$rows) $errors[] = 'Mỗi bài đọc hoặc bộ nghe cần ít nhất một câu hỏi.';

        foreach ($rows as $i => $row) {
            $prefix = 'Câu ' . ($i + 1) . ': ';
            $type = trim($row['type'] ?? '');
            $content = trim($row['content'] ?? '');
            $explanation = trim($row['explanation'] ?? '');
            $answer = null;
            $options = [];

            if (!isset($types[$type])) {
                $errors[] = $prefix . 'dạng câu hỏi không hợp lệ.';
                continue;
            }
            if ($content === '') $errors[] = $prefix . 'chưa nhập nội dung.';

            if ($type === 'multiple_choice' || $type === 'multiple_select') {
                $optionsInput = is_array($row['options'] ?? null) ? $row['options'] : [];
                $selected = $type === 'multiple_choice'
                    ? [$row['single'] ?? '']
                    : ($row['multi'] ?? []);
                $selected = is_array($selected) ? $selected : [];

                for ($j = 0; $j < 4; $j++) {
                    $text = $optionsInput[$j] ?? '';
                    $correct = in_array((string) $j, $selected, true);

                    if ($text === '') {
                        if ($correct) $errors[] = $prefix . 'lựa chọn được đánh dấu đúng đang để trống.';
                        continue;
                    }
                    $options[] = [chr(65 + $j), $text, (int) $correct];
                }

                $correctCount = array_sum(array_column($options, 2));
                if (count($options) < 2) $errors[] = $prefix . 'cần ít nhất hai lựa chọn.';
                if ($type === 'multiple_choice' && $correctCount !== 1) {
                    $errors[] = $prefix . 'hãy đánh dấu đúng một đáp án.';
                }
                if ($type === 'multiple_select' && $correctCount < 2) {
                    $errors[] = $prefix . 'hãy đánh dấu ít nhất hai đáp án đúng.';
                }
            } elseif ($type === 'fill_blank') {
                $answer = trim($row['answer'] ?? '');
                if ($answer === '') $errors[] = $prefix . 'chưa nhập đáp án cho chỗ trống.';
            } else {
                $left = is_array($row['left'] ?? null) ? $row['left'] : [];
                $right = is_array($row['right'] ?? null) ? $row['right'] : [];
                $pairs = [];

                foreach ($left as $j => $value) {
                    $a = $value;
                    $b = $right[$j] ?? '';

                    if ($a === '' && $b === '') continue;
                    if ($a === '' || $b === '') {
                        $errors[] = $prefix . 'cần điền cả hai vế của từng cặp nối.';
                        continue;
                    }
                    $pairs[] = ['left' => $a, 'right' => $b];
                }

                if (count($pairs) < 2) $errors[] = $prefix . 'cần ít nhất hai cặp nối.';
                $answer = json_encode($pairs, JSON_UNESCAPED_UNICODE);
            }

            $ready[] = [
                'type' => $type, 'content' => $content, 'answer' => $answer,
                'explanation' => $explanation === '' ? null : $explanation,
                'options' => $options
            ];
        }
    } else {
        if ($prompt === '') $errors[] = 'Vui lòng nhập đề bài ' . $skillName . '.';

        $ready[] = [
            'type' => $skill . '_prompt', 'content' => $prompt,
            'answer' => null, 'explanation' => null, 'options' => []
        ];
    }

    if (!$errors) {
        $con->begin_transaction();

        try {
            $materialId = null;

            if ($hasMaterial) {
                $readingText = $skill === 'reading' ? $passage : null;
                $listeningFile = $skill === 'listening' ? $audioPath : null;
                $materialStmt = $con->prepare(
                    'INSERT INTO materials (skill, title, topic, content, audio_path)
                     VALUES (?, ?, ?, ?, ?)'
                );
                $materialStmt->bind_param('sssss', $skill, $title, $topic, $readingText, $listeningFile);
                $materialStmt->execute();
                $materialId = $con->insert_id;
            }

            $questionStmt = $con->prepare(
                'INSERT INTO questions (material_id, skill, question_type, content, correct_answer, explanation)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $optionStmt = null;

            foreach ($ready as $q) {
                $questionStmt->bind_param(
                    'isssss', $materialId, $skill, $q['type'], $q['content'], $q['answer'], $q['explanation']
                );
                $questionStmt->execute();
                $questionId = $con->insert_id;

                foreach ($q['options'] as [$label, $optionText, $isCorrect]) {
                    $optionStmt ??= $con->prepare(
                        'INSERT INTO question_options (question_id, option_label, option_content, is_correct)
                         VALUES (?, ?, ?, ?)'
                    );
                    $optionStmt->bind_param('issi', $questionId, $label, $optionText, $isCorrect);
                    $optionStmt->execute();
                }
            }

            $con->commit();
            $success = 'Đã lưu câu hỏi thành công.';
            
        } catch (mysqli_sql_exception $e) {
            $con->rollback();
            error_log($e->getMessage());
            $errors[] = 'Chưa lưu được bài. Nội dung bạn vừa nhập vẫn còn trên form.';
        }
    }
}

if (!$rows) $rows = [[]];
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Tạo câu hỏi <?= h($skillName) ?> | IELTS Pathway</title>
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
.remove { color:#a13242; background:#fff0f1; }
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
</style>
</head>
<body>
<div class="layout">
  <aside class="sidebar">
    <a class="logo" href="../home.php">IELTS<span>Pathway</span></a>
    <nav aria-label="Menu giảng viên">
      <p class="nav-label">Tổng quan</p>
      <a href="../home.php">⌂ &nbsp; Trang chủ</a>
      <p class="nav-label">Quản lý</p>
      <a href="students.php">Quản lý sinh viên</a>
      <a href="submissions.php">Luyện tập và chấm điểm</a>
      <a class="active" href="questions.php">Quản lý câu hỏi</a>
      <a href="exams.php">Quản lý đề thi</a>
      <a href="sessions.php">Luyện tập và ca thi</a>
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
      <a href="questions.php">← Quay lại</a>
      <h1>Tạo câu hỏi <?= h($skillName) ?></h1>

      <?php if ($success): ?>
        <div class="notice success" role="status"><?= h($success) ?></div>
      <?php endif; ?>
      <?php if ($errors): ?>
        <div class="notice error" role="alert">
          <?php foreach ($errors as $message): ?><div><?= h($message) ?></div><?php endforeach; ?>
        </div>
      <?php endif; ?>

      <form method="post" action="?skill=<?= h($skill) ?>">

        <?php if ($hasMaterial): ?>
          <section class="panel">
            <h2><?= $skill === 'reading' ? 'Bài đọc' : 'Bộ nghe' ?></h2>
            <label>Tên bài
              <input name="title" value="<?= h($title) ?>" maxlength="100" required>
            </label>
            <label>Chủ đề
              <input name="topic" value="<?= h($topic) ?>" maxlength="100" placeholder="Ví dụ: Education">
            </label>

            <?php if ($skill === 'reading'): ?>
              <label>Nội dung bài đọc
                <textarea name="passage" rows="8" required><?= h($passage) ?></textarea>
              </label>
            <?php else: ?>
              <label for="audioFile">Chọn tệp nghe</label>
                <select id="audioFile" name="audio_path" required>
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

          <div id="questionList">
          <?php foreach ($rows as $i => $row): ?>
            <?php
              $type = $row['type'] ?? 'multiple_choice';
              $multi = is_array($row['multi'] ?? null) ? $row['multi'] : [];
              $left = is_array($row['left'] ?? null) ? array_values($row['left']) : [];
              $right = is_array($row['right'] ?? null) ? array_values($row['right']) : [];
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
                <textarea name="questions[<?= $i ?>][content]" rows="2" required><?= h($row['content'] ?? '') ?></textarea>
              </label>

              <div data-block="choices">
                <p class="hint">Nhập từ 2 đến 4 lựa chọn và đánh dấu đáp án đúng bên trái.</p>
                <?php foreach (['A', 'B', 'C', 'D'] as $j => $letter): ?>
                  <div class="option">
                    <input class="single" type="radio" name="questions[<?= $i ?>][single]" value="<?= $j ?>"
                           aria-label="Chọn <?= $letter ?> làm đáp án đúng"
                           <?= (string) ($row['single'] ?? '') === (string) $j ? 'checked' : '' ?>>
                    <input class="multi" type="checkbox" name="questions[<?= $i ?>][multi][]" value="<?= $j ?>"
                           aria-label="Đánh dấu <?= $letter ?> đúng" <?= in_array((string) $j, $multi, true) ? 'checked' : '' ?>>
                    <input name="questions[<?= $i ?>][options][]" value="<?= h($row['options'][$j] ?? '') ?>"
                           aria-label="Nội dung lựa chọn <?= $letter ?>" placeholder="Lựa chọn <?= $letter ?>">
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
                  <?php for ($j = 0; $j < max(2, count($left)); $j++): ?>
                    <div class="pair">
                      <input name="questions[<?= $i ?>][left][]" value="<?= h($left[$j] ?? '') ?>"
                             aria-label="Vế trái" placeholder="Vế trái, ví dụ Anna">
                      <span aria-hidden="true">↔</span>
                      <input name="questions[<?= $i ?>][right][]" value="<?= h($right[$j] ?? '') ?>"
                             aria-label="Vế phải" placeholder="Vế phải, ví dụ Music Club">
                    </div>
                  <?php endfor; ?>
                </div>
                <button type="button" data-action="pair">＋ Thêm cặp nối</button>
              </div>

              <label>Giải thích đáp án <small>(không bắt buộc)</small>
                <textarea name="questions[<?= $i ?>][explanation]" rows="2"><?= h($row['explanation'] ?? '') ?></textarea>
              </label>
              <button class="remove" type="button" data-action="remove">Xóa câu này</button>
            </fieldset>
          <?php endforeach; ?>
          </div>

          <div class="buttons">
            <button type="button" id="addQuestion">＋ Thêm câu hỏi cùng bài</button>
            <button class="primary" type="submit">Lưu bài và câu hỏi</button>
          </div>

        <?php else: ?>
          <section class="panel">
            <label for="prompt"><?= $skill === 'writing' ? 'Đề bài Writing' : 'Chủ đề và câu hỏi gợi ý Speaking' ?></label>
            <textarea id="prompt" name="prompt" rows="8" required
                      placeholder="<?= $skill === 'writing' ? 'Nhập yêu cầu bài viết…' : 'Nhập chủ đề nói và các ý thí sinh cần trình bày…' ?>"><?= h($prompt) ?></textarea>
          </section>
          <button class="primary" type="submit">Lưu đề bài <?= h($skillName) ?></button>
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
const blankCard = list.querySelector('.question').cloneNode(true);
let nextIndex = list.children.length;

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
  card.querySelector('[data-block="blank"] input').required = type === 'fill_blank';
}

function refreshNumbers() {
  const cards = list.querySelectorAll('.question');
  cards.forEach((card, i) => {
    card.querySelector('.number').textContent = i + 1;
    card.querySelector('[data-action="remove"]').hidden = cards.length === 1;
  });
}

list.querySelectorAll('.question').forEach(updateCard);
refreshNumbers();

list.addEventListener('change', event => {
  if (event.target.matches('.type-select')) updateCard(event.target.closest('.question'));
});

list.addEventListener('click', event => {
  const button = event.target.closest('[data-action]');
  if (!button) return;
  const card = button.closest('.question');

  if (button.dataset.action === 'remove' && list.children.length > 1) {
    card.remove();
    refreshNumbers();
  }
  if (button.dataset.action === 'pair') {
    const pairs = card.querySelector('.pairs-list');
    const pair = pairs.firstElementChild.cloneNode(true);
    pair.querySelectorAll('input').forEach(input => input.value = '');
    pairs.appendChild(pair);
    pair.querySelector('input').focus();
  }
});

document.getElementById('addQuestion').addEventListener('click', () => {
  const card = blankCard.cloneNode(true);
  const index = nextIndex++;

  card.querySelectorAll('.pair').forEach((pair, i) => { if (i >= 2) pair.remove(); });
  card.querySelectorAll('[name]').forEach(input => {
    input.name = input.name.replace(/^questions\[\d+\]/, `questions[${index}]`);
    if (input.matches('select')) input.selectedIndex = 0;
    else if (input.matches('[type="radio"], [type="checkbox"]')) input.checked = false;
    else input.value = '';
  });

  list.appendChild(card);
  updateCard(card);
  refreshNumbers();
  card.querySelector('.type-select').focus();
});
</script>
<?php endif; ?>
</body>
</html>