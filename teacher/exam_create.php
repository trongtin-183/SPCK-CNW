<?php
session_start();
if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'teacher') {
    header('Location: ../index.php');
    exit;
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require_once __DIR__ . '/../database.php';

function h($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function postText(string $key): string {
    return is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : '';
}

$teacherId = (int) $_SESSION['user_id'];
$skills = [
    'listening' => ['name' => 'Listening', 'labels' => ['Part 1', 'Part 2'], 'positions' => [1, 11], 'material' => true],
    'reading' => ['name' => 'Reading', 'labels' => ['Bài đọc 1', 'Bài đọc 2'], 'positions' => [21, 31], 'material' => true],
    'writing' => ['name' => 'Writing', 'labels' => ['Task 1', 'Task 2'], 'positions' => [41, 42], 'material' => false],
    'speaking' => ['name' => 'Speaking', 'labels' => ['Part 1', 'Part 2'], 'positions' => [43, 44], 'material' => false]
];
$objectiveTypes = ['multiple_choice', 'multiple_select', 'fill_blank', 'matching'];
$bank = $drafts = $errors = $selected = [];
$title = $description = $draftWarning = '';
$draftId = filter_var($_GET['draft'] ?? '0', FILTER_VALIDATE_INT);
$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
$_SESSION['exam_token'] ??= bin2hex(random_bytes(32));
$notice = $_SESSION['exam_notice'] ?? '';
unset($_SESSION['exam_notice']);
$ready = false;
$transaction = false;

try {
    $con->set_charset('utf8mb4');
    $stmt = $con->prepare("SELECT id, title, description FROM exams
                           WHERE created_by = ? AND status = 'draft' ORDER BY id DESC");
    $stmt->bind_param('i', $teacherId);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $drafts[(int) $row['id']] = $row;
    }
    if ($draftId === false || ($draftId !== 0 && !isset($drafts[$draftId]))) {
        throw new DomainException('Bản nháp không tồn tại hoặc bạn không có quyền chỉnh sửa.');
    }

    // Mỗi bộ đủ 10 câu được lưu như một lựa chọn.
    $result = $con->query("SELECT m.id AS material_id, m.skill, m.title,
                                 m.content AS passage, m.audio_path, t.name AS topic_name,
                                 q.id AS question_id, q.position, q.skill AS question_skill, q.question_type, q.content AS question_content
                          FROM materials m
                          JOIN questions q ON q.material_id = m.id
                          LEFT JOIN topics t ON t.id = m.topic_id
                          WHERE m.skill IN ('listening','reading')
                          ORDER BY m.id DESC, q.position, q.id");
    $materialRows = [];
    while ($row = $result->fetch_assoc()) {
        $id = (int) $row['material_id'];
        $materialRows[$id][] = $row;
    }

    foreach ($materialRows as $id => $questions) {
        $material = $questions[0];
        $skill = $material['skill'];
        $source = $skill === 'listening' ? $material['audio_path'] : $material['passage'];
        if (count($questions) !== 10 || trim((string) $source) === '') {
            continue;
        }

        $questionIds = [];
        foreach ($questions as $i => $question) {
            if ($question['question_skill'] !== $skill || (int) $question['position'] !== $i + 1
                || !in_array($question['question_type'], $objectiveTypes, true)
                || trim($question['question_content']) === '') {
                continue 2;
            }
            $questionIds[] = (int) $question['question_id'];
        }
        $bank[$skill][$id] = [
            'label' => $material['title'],
            'topic' => $material['topic_name'],
            'preview' => $skill === 'listening' ? basename($source) : $source,
            'question_ids' => $questionIds
        ];
    }

    $result = $con->query("SELECT q.id, q.skill, q.content, t.name AS topic_name
                          FROM questions q LEFT JOIN topics t ON t.id = q.topic_id
                          WHERE q.material_id IS NULL AND (
                            (q.skill = 'writing' AND q.question_type = 'writing_prompt') OR
                            (q.skill = 'speaking' AND q.question_type = 'speaking_prompt')
                          )
                          ORDER BY q.id DESC");
    while ($row = $result->fetch_assoc()) {
        if (trim($row['content']) === '') {
            continue;
        }
        $id = (int) $row['id'];
        $label = preg_replace('/\s+/u', ' ', trim($row['content']));
        $bank[$row['skill']][$id] = [
            'label' => mb_strimwidth($label, 0, 105, '…', 'UTF-8'),
            'topic' => $row['topic_name'],
            'preview' => $row['content'],
            'question_ids' => [$id]
        ];
    }
    $ready = true;

    if ($draftId && !$isPost) {
        $title = $drafts[$draftId]['title'];
        $description = $drafts[$draftId]['description'];
        $stmt = $con->prepare('SELECT question_id, position FROM exam_questions WHERE exam_id = ? ORDER BY position');
        $stmt->bind_param('i', $draftId);
        $stmt->execute();
        $result = $stmt->get_result();
        $saved = [];
        while ($row = $result->fetch_assoc()) {
            $saved[(int) $row['position']] = (int) $row['question_id'];
        }

        $restored = 0;
        foreach ($skills as $key => $config) {
            $size = $config['material'] ? 10 : 1;
            foreach ($config['positions'] as $slot => $position) {
                if (!isset($saved[$position])) {
                    continue;
                }
                $ids = [];
                for ($i = 0; $i < $size && isset($saved[$position + $i]); $i++) {
                    $ids[] = $saved[$position + $i];
                }
                foreach ($bank[$key] ?? [] as $id => $item) {
                    if ($item['question_ids'] === $ids) {
                        $selected[$key][$slot] = $id;
                        $restored += $size;
                        break;
                    }
                }
            }
        }
        if ($restored !== count($saved)) {
            $draftWarning = 'Một số mục cũ không còn khớp cấu trúc đề hoặc nội dung trong ngân hàng. Hãy chọn lại các mục còn thiếu.';
        }
    }

    if ($isPost) {
        $title = postText('title');
        $description = postText('description');
        $status = postText('status');
        if (!hash_equals($_SESSION['exam_token'], postText('token'))) {
            $errors[] = 'Phiên gửi biểu mẫu đã thay đổi. Hãy kiểm tra lại rồi lưu.';
        }
        if (!in_array($status, ['draft', 'published'], true)) {
            $errors[] = 'Vui lòng chọn Lưu bản nháp hoặc Xuất bản đề thi.';
        }
        if ($title === '' || mb_strlen($title, 'UTF-8') > 200) {
            $errors[] = 'Tên đề cần từ 1 đến 200 ký tự.';
        }
        if (mb_strlen($description, 'UTF-8') > 500) {
            $errors[] = 'Mô tả tối đa 500 ký tự.';
        }

        $placements = [];
        foreach ($skills as $key => $config) {
            $used = [];
            foreach ($config['positions'] as $slot => $position) {
                $name = $key . '_' . ($slot + 1);
                $rawId = $_POST[$name] ?? '';
                if ($rawId === '') {
                    if ($status === 'published') {
                        $errors[] = $config['name'] . ' còn thiếu ' . $config['labels'][$slot] . '.';
                    }
                    continue;
                }

                $id = filter_var($rawId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                if ($id === false || !isset($bank[$key][$id])) {
                    $errors[] = $config['name'] . ' ' . $config['labels'][$slot] . ' chưa hợp lệ hoặc không còn trong ngân hàng.';
                    continue;
                }
                $selected[$key][$slot] = $id;
                if (isset($used[$id])) {
                    $errors[] = $config['name'] . ' cần chọn hai mục khác nhau.';
                    continue;
                }
                $used[$id] = true;
                foreach ($bank[$key][$id]['question_ids'] as $offset => $questionId) {
                    $placements[$position + $offset] = $questionId;
                }
            }
        }

        if (!$errors) {
            $con->begin_transaction();
            $transaction = true;
            if ($draftId) {
                $examId = $draftId;
                $stmt = $con->prepare("SELECT id FROM exams WHERE id = ? AND created_by = ? AND status = 'draft' FOR UPDATE");
                $stmt->bind_param('ii', $examId, $teacherId);
                $stmt->execute();
                if (!$stmt->get_result()->num_rows) {
                    throw new DomainException('Bản nháp đã bị xóa hoặc đã được xuất bản.');
                }
                $stmt = $con->prepare('UPDATE exams SET title = ?, description = ?, status = ? WHERE id = ?');
                $stmt->bind_param('sssi', $title, $description, $status, $examId);
                $stmt->execute();
                $stmt = $con->prepare('DELETE FROM exam_questions WHERE exam_id = ?');
                $stmt->bind_param('i', $examId);
                $stmt->execute();
            } else {
                $stmt = $con->prepare('INSERT INTO exams (created_by, title, description, status) VALUES (?, ?, ?, ?)');
                $stmt->bind_param('isss', $teacherId, $title, $description, $status);
                $stmt->execute();
                $examId = $con->insert_id;
            }

            $stmt = $con->prepare('INSERT INTO exam_questions (exam_id, question_id, position) VALUES (?, ?, ?)');
            $stmt->bind_param('iii', $examId, $questionId, $position);
            foreach ($placements as $position => $questionId) {
                $stmt->execute();
            }
            $con->commit();
            $transaction = false;
            unset($_SESSION['exam_token']);

            if ($status === 'draft') {
                $_SESSION['exam_notice'] = 'Đã lưu bản nháp. Bạn có thể tiếp tục chỉnh sửa.';
                header('Location: exam_create.php?draft=' . $examId, true, 303);
            } else {
                $_SESSION['exam_list_notice'] = 'Đã xuất bản đề thi gồm đủ 44 mục.';
                header('Location: exams.php', true, 303);
            }
            exit;
        }
    }
} catch (DomainException | mysqli_sql_exception $e) {
    if ($transaction) {
        $con->rollback();
    }
    error_log($e->getMessage());
    if ($e instanceof DomainException) {
        $errors[] = $e->getMessage();
    } elseif ($ready && $e->getCode() === 1062) {
        $errors[] = 'Không lưu được vì vi phạm index duy nhất của đề. Hãy kiểm tra các index trong bảng exam_questions.';
    } else {
        $errors[] = $ready ? 'Chưa lưu được đề thi. Nội dung đã nhập vẫn còn trên form.' : 'Chưa tải được ngân hàng câu hỏi.';
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Tạo đề thi | IELTS Pathway</title>

<style>
* { box-sizing: border-box; }
body { margin: 0; font-family: Arial, sans-serif; color: #26344d; background: #f5f7fc; }
a { text-decoration: none; }
.layout { min-height: 100vh; display: grid; grid-template-columns: 250px 1fr; }

/* Sidebar */
.sidebar {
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

/* Nội dung */
.main { min-width: 0; }
.topbar {
  height: 70px; display: flex; align-items: center; justify-content: space-between;
  padding: 0 30px; border-bottom: 1px solid #edf0f6; background: white;
}
.topbar strong { color: #142544; font-size: 14px; }
.user { color: #68758a; font-size: 13px; }
.content { width: min(1200px, 100%); margin: auto; padding: 28px 30px 45px; animation: fadeUp .45s ease both; }

body {font-size:14px}
.content{max-width:1150px}
h1,h2,h3 {color:#142544;margin:0} h1{font-size:26px} h2{font-size:17px} h3{font-size:14px}
a,summary{color:#415cd7} summary,button,select,.option{cursor:pointer}
button,input,select,textarea{font:inherit;color:inherit}
button{border:0;font-weight:bold;background:#edf1ff;color:#405ac9;border-radius:9px;padding:11px 14px;transition:.2s}
button:hover{transform:translateY(-2px);box-shadow:0 6px 16px #26396118}
.primary{background:linear-gradient(105deg,#506cf4,#8057e2);color:white}
.row{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}
.grid{display:grid;grid-template-columns:minmax(0,1fr) 268px;gap:20px;align-items:start;margin-top:20px}
.card,.message{background:white;padding:22px;border:1px solid #e5eaf4;border-radius:16px;margin-bottom:16px;box-shadow:0 6px 24px #24386408}
.message{margin-top:14px;background:#fff1f2;color:#a42a44;line-height:1.7}
.ok{background:#e6f8ef;color:#106447}
.field{display:block;margin:16px 0 7px;font-size:13px;font-weight:bold}
input:not([type=checkbox],[type=radio],[type=hidden]),select,textarea{display:block;width:100%;min-width:0;padding:11px;border:1px solid #dbe1ef;border-radius:9px;background:white}
textarea{resize:vertical;line-height:1.55}
:focus-visible{outline:3px solid #becaff;outline-offset:2px}
.hint,small{font-size:13px;color:#62728c;line-height:1.6}
.number{display:inline-block;margin-right:9px;background:#edf0ff;color:#445cd5;border-radius:8px;padding:7px;font-size:12px}
#reading,#listening,#writing,#speaking{scroll-margin-top:15px}
#reading .number{background:#e3f5ff;color:#176998} #writing .number{background:#fff2db;color:#92580a} #speaking .number{background:#f3edff;color:#7342bd}
.option{display:flex;gap:12px;align-items:flex-start;padding:13px;border:1px solid #e4e9f3;border-radius:10px;line-height:1.55;margin-top:9px;transition:.18s;overflow-wrap:anywhere}
.option:hover{border-color:#9daef7}.option:has(:checked){background:#f3f6ff;border-color:#7187ee}
.option input{flex:none;width:17px;height:17px;margin:3px 0;accent-color:#526df5}
small{display:block;font-size:12px;margin-bottom:3px}
.list{max-height:365px;overflow:auto;padding:2px 5px 2px 2px}
.tools{margin:13px 0 4px}.tools button{font-size:12px;padding:7px 9px}
.preview{margin:12px 0;padding:12px;background:#f6f8fc;border-radius:9px;line-height:1.65;overflow-wrap:anywhere}
.preview p{max-height:255px;overflow:auto;white-space:pre-line}
.summary{position:sticky;top:18px;max-height:calc(100vh - 36px);overflow:auto}
.summary a{display:flex;justify-content:space-between;color:#40506b;padding:13px 0;border-bottom:1px solid #edf0f6}
.summary a:hover,.summary b{color:#465ed9}
.summary button{width:100%;margin-top:10px}
progress{width:100%;accent-color:#526df5;height:9px}
[hidden]{display:none!important}
@keyframes fadeUp{from{opacity:0;transform:translateY(10px)}to{opacity:1;transform:none}}
@media(max-width:1050px){.grid{grid-template-columns:minmax(0,1fr)}.summary{position:static;max-height:none}}
@media(max-width:740px){.layout{display:block}.sidebar{position:static;height:auto;padding:12px}.logo{margin-bottom:10px}.nav,.sidebar-bottom{display:flex;overflow:auto}.nav a,.sidebar-bottom a{flex:none}.nav-label{display:none}.sidebar-bottom{padding-top:0}.content,.card,.topbar{padding:15px}.topbar{gap:10px;height:auto}.user{overflow-wrap:anywhere}}
@media(prefers-reduced-motion:reduce){*{animation:none!important;transition:none!important;scroll-behavior:auto}}
.slot-grid { display:grid; grid-template-columns:1fr 1fr; gap:12px; }
.slot-grid select { text-overflow:ellipsis; }
@media(max-width:680px){ .slot-grid { grid-template-columns:1fr; gap:0; } }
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
      <a href="questions.php"><span>☷</span>Quản lý câu hỏi</a>
      <a class="active" aria-current="page" href="exams.php"><span>▦</span>Quản lý đề thi</a>
      <a href="sessions.php"><span>◷</span>Quản lý ca thi</a>
    </nav>

    <div class="sidebar-bottom">
      <a href="profile.php">⚙ &nbsp; Hồ sơ giảng viên</a>
      <a href="../logout.php">⇥ &nbsp; Đăng xuất</a>
    </div>
  </aside>

  <main class="main">
    <header class="topbar">
      <strong>Ngân hàng đề thi</strong>
      <span class="user"><?= h($_SESSION['ho_ten'] ?? 'Giảng viên') ?></span>
    </header>

    <div class="content">
      <div class="row">
        <a href="exams.php">← Danh sách đề thi</a>
        <?php if ($drafts): ?>
        <details><summary>Bản nháp của tôi (<?= count($drafts) ?>)</summary>
          <p><a href="exam_create.php">＋ Tạo đề mới</a></p>
          <?php foreach ($drafts as $id => $item): ?>
            <p><a href="?draft=<?= (int)$id ?>">#<?= (int)$id ?> · <?= h($item['title']) ?></a></p>
          <?php endforeach; ?>
        </details>
        <?php endif; ?>
      </div>
      <h1 style="margin-top:20px"><?= $draftId ? 'Chỉnh sửa bản nháp' : 'Tạo đề thi' ?></h1>
      <?php if ($notice): ?><div class="message ok" role="status"><?= h($notice) ?></div><?php endif; ?>
      <?php if ($errors): ?><div class="message" role="alert">
        <?php foreach (array_unique($errors) as $error): ?><div><?= h($error) ?></div><?php endforeach; ?>
      </div><?php endif; ?>
      <?php if ($draftWarning): ?><div class="message" role="status"><?= h($draftWarning) ?></div><?php endif; ?>
      <?php if ($ready): ?>
      <form class="grid" method="post">
        <input type="hidden" name="token" value="<?= h($_SESSION['exam_token']) ?>">
        <div>
          <section class="card">
            <h2>Thông tin đề thi</h2>
            <label class="field" for="title">Tên đề thi *</label>
            <input id="title" name="title" maxlength="200" placeholder="Nhập tên đề thi" value="<?= h($title) ?>" required>
            <label class="field" for="description">Mô tả (tùy chọn)</label>
            <textarea id="description" name="description" rows="3" maxlength="500" placeholder="Ghi chú về nội dung hoặc phạm vi đề thi"><?= h($description) ?></textarea>
          </section>

          <?php foreach ($skills as $key => $config):
              $items = $bank[$key] ?? [];
          ?>
          <section class="card skill" id="<?= h($key) ?>" data-size="<?= $config['material'] ? 10 : 1 ?>">
            <div class="row">
              <h2><?= h($config['name']) ?></h2>
              <a href="question_create.php?skill=<?= h($key) ?>" target="_blank" rel="noopener">＋ Thêm câu hỏi ↗</a>
            </div>

            <p class="hint">
              <?php if ($config['material']): ?>
                Chọn hai bộ khác nhau. Mỗi bộ đủ 10 câu và được đưa vào đề theo thứ tự đã lưu.
              <?php else: ?>
                Chọn hai đề bài khác nhau trong ngân hàng.
              <?php endif; ?>
            </p>
            <?php if (!$items): ?><p class="hint">Chưa có nội dung đủ điều kiện cho kỹ năng này.</p><?php endif; ?>

            <div class="slot-grid">
              <?php foreach ($config['labels'] as $slot => $label):
                  $field = $key . '_' . ($slot + 1);
              ?>
                <div>
                  <label class="field" for="<?= h($field) ?>"><?= h($label) ?></label>
                  <select name="<?= h($field) ?>" id="<?= h($field) ?>">
                    <option value="">Chưa chọn</option>
                    <?php foreach ($items as $id => $item): ?>
                      <option value="<?= $id ?>" <?= ($selected[$key][$slot] ?? null) === $id ? 'selected' : '' ?>>
                        #<?= $id ?> · <?= h($item['label']) ?><?= $item['topic'] ? ' · ' . h($item['topic']) : '' ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>
              <?php endforeach; ?>
            </div>

            <?php foreach ($items as $id => $item): ?>
              <details class="preview" data-item="<?= $id ?>" hidden>
                <summary>Xem #<?= $id ?><?= $item['topic'] ? ' · ' . h($item['topic']) : '' ?></summary>
                <?php if ($key === 'listening'): ?>
                  <p>Tệp nghe: <?= h($item['preview']) ?></p>
                <?php else: ?>
                  <p><?= h($item['preview']) ?></p>
                <?php endif; ?>
              </details>
            <?php endforeach; ?>
          </section>
          <?php endforeach; ?>
        </div>

        <aside class="card summary">
          <h2>Cấu trúc đề thi</h2>
          <p class="hint" id="progress" aria-live="polite"></p>
          <progress max="8" value="0" aria-label="Số mục đã chọn"></progress>
          <?php foreach ($skills as $key => $config): ?>
            <a href="#<?= h($key) ?>"><?= h($config['name']) ?><b id="n_<?= h($key) ?>">0/2</b></a>
          <?php endforeach; ?>
          <p class="hint">Có thể lưu nháp khi chưa chọn đủ. Đề xuất bản cần đủ 8 mục và 44 câu hoặc nhiệm vụ.</p>
          <button type="submit" name="status" value="draft">Lưu bản nháp</button>
          <button class="primary" type="submit" name="status" value="published">Xuất bản đề thi</button>
        </aside>
      </form>
      <?php endif; ?>
    </div>
  </main>
</div>

<script>
const sections = document.querySelectorAll('.skill');
function updateSelection() {
    let totalItems = 0;
    let totalQuestions = 0;
    sections.forEach(section => {
        const selects = Array.from(section.querySelectorAll('select'));
        const values = selects.map(select => select.value);
        const chosen = new Set(values.filter(Boolean));
        totalItems += chosen.size;
        totalQuestions += chosen.size * Number(section.dataset.size);
        document.getElementById('n_' + section.id).textContent = chosen.size + '/2';
        selects.forEach((select, index) => {
            Array.from(select.options).forEach(option => {
                option.disabled = Boolean(option.value && option.value === values[1 - index] && !option.selected);
            });
        });
        section.querySelectorAll('[data-item]').forEach(preview => {
            preview.hidden = !chosen.has(preview.dataset.item);
        });
    });
    document.querySelector('.summary progress').value = totalItems;
    document.getElementById('progress').textContent = totalItems + '/8 mục · ' + totalQuestions + '/44 câu hoặc nhiệm vụ';
}
if (sections.length) {
    sections.forEach(section => section.addEventListener('change', updateSelection));
    updateSelection();
}
</script>
</body>
</html>
