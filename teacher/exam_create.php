<?php
session_start();
if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'teacher') {
    header('Location: ../index.php');
    exit;
}
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require_once __DIR__ . '/../database.php';

function h(mixed $value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function postText(string $key): string {
    return is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : '';
}

$teacher = (int)$_SESSION['user_id'];
$skills = ['listening'=>'Listening', 'reading'=>'Reading', 'writing'=>'Writing', 'speaking'=>'Speaking'];
$types = ['multiple_choice'=>'Chọn một đáp án', 'multiple_select'=>'Chọn nhiều đáp án',
          'fill_blank'=>'Điền từ', 'matching'=>'Nối thông tin', 'writing_prompt'=>'Đề viết', 'speaking_prompt'=>'Đề nói'];
$bank = $materials = $drafts = $errors = $selected = $source = [];
$title = $description = '';
$draft = filter_input(INPUT_GET, 'draft', FILTER_VALIDATE_INT) ?? 0;
$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
$_SESSION['exam_token'] ??= bin2hex(random_bytes(32));
$notice = $_SESSION['exam_notice'] ?? '';
unset($_SESSION['exam_notice']);
$ready = false;
$transaction = false;

try {
    // Chỉ mở lại bản nháp của chính giảng viên đang đăng nhập.
    $stmt = $con->prepare("SELECT id, title, description FROM exams
                           WHERE created_by=? AND status='draft' ORDER BY id DESC");
    $stmt->bind_param('i', $teacher);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) $drafts[$row['id']] = $row;
    if ($draft !== 0 && !isset($drafts[$draft])) {
        throw new DomainException('Bản nháp không còn khả dụng hoặc bạn không có quyền chỉnh sửa.');
    }

    $result = $con->query("SELECT q.id, q.skill, q.material_id, q.question_type, q.content,
                                 m.title, m.topic, m.content AS passage, m.audio_path
                          FROM questions q LEFT JOIN materials m ON m.id=q.material_id
                          WHERE (q.skill IN ('listening','reading') AND q.skill=m.skill)
                             OR (q.skill IN ('writing','speaking') AND q.material_id IS NULL)
                          ORDER BY q.id ASC");
    while ($q = $result->fetch_assoc()) {
        $key = $q['skill'];
        $mid = (int)$q['material_id'];
        $bank[$key][$q['id']] = $q;
        if ($mid) $materials[$key][$mid] = $q;
    }
    $ready = true;
    if ($draft && !$isPost) {
        $title = $drafts[$draft]['title'];
        $description = $drafts[$draft]['description'];
        $stmt = $con->prepare('SELECT question_id FROM exam_questions WHERE exam_id=?');
        $stmt->bind_param('i', $draft);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $id = $row['question_id'];
            foreach ($skills as $key => $label) {
                if (!isset($bank[$key][$id])) continue;
                $selected[$key][$id] = true;
                $source[$key] = (int)$bank[$key][$id]['material_id'];
            }
        }
    }

    if ($isPost) {
        $title = postText('title');
        $description = postText('description');
        $status = postText('status');
        if (!hash_equals($_SESSION['exam_token'], postText('token'))) $errors[] = 'Phiên gửi đã hết hạn. Hãy kiểm tra và lưu lại.';
        if (!in_array($status, ['draft','published'], true)) $errors[] = 'Vui lòng chọn cách lưu đề.';
        if ($title === '' || mb_strlen($title, 'UTF-8') > 200) $errors[] = 'Tên đề cần từ 1 đến 200 ký tự.';
        if (mb_strlen($description, 'UTF-8') > 500) $errors[] = 'Mô tả tối đa 500 ký tự.';

        foreach ($skills as $key => $label) {
            $multi = in_array($key, ['listening','reading'], true);
            $source[$key] = (int)postText('source_'.$key);
            $ids = $_POST[$key] ?? [];
            if (!is_array($ids)) $ids = [$ids];
            foreach ($ids as $id) {
                if (!is_string($id) || !ctype_digit($id) || !isset($bank[$key][$id])) {
                    $errors[] = "Câu hỏi $label không còn hợp lệ.";
                    continue;
                }
                if ($multi && (int)$bank[$key][$id]['material_id'] !== $source[$key]) {
                    $errors[] = "Hãy chọn các câu $label thuộc cùng một bài.";
                    continue;
                }
                $selected[$key][$id] = true;
            }
            $count = count($selected[$key] ?? []);
            if (!$multi && $count > 1) $errors[] = "Chỉ chọn một đề $label.";
            if ($status === 'published' && !$count) $errors[] = "Cần chọn ít nhất một câu $label trước khi xuất bản.";
        }

        if (!$errors) {
            $con->begin_transaction();
            $transaction = true;
            if ($draft) {
                $examId = $draft;
                $stmt = $con->prepare("SELECT id FROM exams WHERE id=? AND created_by=? AND status='draft' FOR UPDATE");
                $stmt->bind_param('ii', $examId, $teacher);
                $stmt->execute();
                if (!$stmt->get_result()->num_rows) throw new DomainException('Bản nháp đã bị xóa hoặc xuất bản.');
                $stmt = $con->prepare('UPDATE exams SET title=?, description=?, status=? WHERE id=?');
                $stmt->bind_param('sssi', $title, $description, $status, $examId);
                $stmt->execute();
                $stmt = $con->prepare('DELETE FROM exam_questions WHERE exam_id=?');
                $stmt->bind_param('i', $examId);
                $stmt->execute();
            } else {
                $stmt = $con->prepare('INSERT INTO exams (created_by,title,description,status,created_at) VALUES (?,?,?,?,NOW())');
                $stmt->bind_param('isss', $teacher, $title, $description, $status);
                $stmt->execute();
                $examId = $con->insert_id;
            }
            $stmt = $con->prepare('INSERT INTO exam_questions (exam_id,question_id) VALUES (?,?)');
            $stmt->bind_param('ii', $examId, $questionId);
            foreach ($selected as $group) {
                foreach (array_keys($group) as $questionId) $stmt->execute();
            }
            $con->commit();
            $transaction = false;
            unset($_SESSION['exam_token']);
            if ($status === 'draft') {
                $_SESSION['exam_notice'] = 'Đã lưu bản nháp. Bạn có thể tiếp tục chỉnh sửa.';
                header('Location: exam_create.php?draft='.$examId);
            } else {
                header('Location: exams.php');
            }
            exit;
        }
    }
} catch (Throwable $e) {
    if ($transaction) $con->rollback();
    error_log($e->getMessage());
    $errors[] = $e instanceof DomainException ? $e->getMessage() :
        ($ready ? 'Chưa lưu được đề. Hãy kiểm tra nhật ký PHP.' : 'Không tải được ngân hàng câu hỏi.');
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
      <h1 style="margin-top:20px"><?= $draft ? 'Chỉnh sửa bản nháp' : 'Tạo đề thi' ?></h1>
      <?php if ($notice): ?><div class="message ok" role="status"><?= h($notice) ?></div><?php endif; ?>
      <?php if ($errors): ?><div class="message" role="alert">
        <?php foreach (array_unique($errors) as $error): ?><div><?= h($error) ?></div><?php endforeach; ?>
      </div><?php endif; ?>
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

          <?php $number = 0; foreach ($skills as $key => $label):
              $multi = in_array($key, ['listening','reading'], true);
              $items = $bank[$key] ?? [];
          ?>
          <section class="card skill" id="<?= $key ?>">
            <div class="row">
              <h2><span class="number">0<?= ++$number ?></span><?= $label ?></h2>
              <a href="question_create.php?skill=<?= $key ?>" target="_blank" rel="noopener">＋ Thêm câu hỏi ↗</a>
            </div>
            <?php if (!$items): ?>
              <p class="hint">Chưa có câu hỏi <?= $label ?>. Hãy lưu nháp trước khi tải lại trang để lấy câu hỏi mới.</p>
            <?php else: ?>
              <?php if ($multi): ?>
                <label class="field" for="source_<?= $key ?>"><?= $key === 'listening' ? 'Chọn bài nghe' : 'Chọn bài đọc' ?></label>
                <select name="source_<?= $key ?>" id="source_<?= $key ?>">
                  <option value="">Chọn một bài trong ngân hàng</option>
                  <?php foreach ($materials[$key] as $mid => $m): ?>
                    <option value="<?= $mid ?>" <?= ($source[$key] ?? 0) == $mid ? 'selected' : '' ?>>
                      #<?= $mid ?> · <?= h($m['title']) ?> <?= $m['topic'] ? ' · '.h($m['topic']) : '' ?>
                    </option>
                  <?php endforeach; ?>
                </select>
                <?php foreach ($materials[$key] as $mid => $m): ?>
                  <div class="preview" data-mid="<?= $mid ?>" hidden>
                    <?php if ($key === 'reading'): ?>
                      <details><summary>Xem nội dung bài đọc</summary><p><?= h($m['passage']) ?></p></details>
                    <?php else: ?>
                      Tệp nghe · <?= h(basename((string)$m['audio_path'])) ?>
                    <?php endif; ?>
                  </div>
                <?php endforeach; ?>
              <?php else: ?>
                <p class="hint">Chọn một đề <?= $label ?>.</p>
                <input type="search" aria-label="Tìm đề <?= $label ?>" placeholder="Tìm theo nội dung đề…">
              <?php endif; ?>
              <div class="tools row">
                <span class="hint counter"></span>
                <div>
                  <?php if ($multi): ?><button type="button" class="all">Chọn tất cả</button><?php endif; ?>
                  <button type="button" class="clear">Bỏ chọn</button>
                </div>
              </div>
              <div class="list">
                <?php foreach ($items as $id => $q): ?>
                  <label class="option" data-mid="<?= (int)$q['material_id'] ?>">
                    <input type="<?= $multi ? 'checkbox' : 'radio' ?>" name="<?= $key ?><?= $multi ? '[]' : '' ?>"
                           value="<?= $id ?>" <?= isset($selected[$key][$id]) ? 'checked' : '' ?>>
                    <span><small>#<?= $id ?> · <?= h($types[$q['question_type']] ?? $q['question_type']) ?></small><?= nl2br(h($q['content'])) ?></span>
                  </label>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </section>
          <?php endforeach; ?>
        </div>
        <aside class="card summary">
          <h2>Cấu trúc đề thi</h2>
          <p class="hint" id="progress" aria-live="polite"></p>
          <progress max="4" value="0" aria-label="Số kỹ năng đã chọn"></progress>
          <?php foreach ($skills as $key => $label): ?>
            <a href="#<?= $key ?>"><?= $label ?><b id="n_<?= $key ?>">0 câu</b></a>
          <?php endforeach; ?>
          <p class="hint">Mỗi phần Nghe và Đọc cần ít nhất một câu. Mỗi phần Viết và Nói cần đúng một đề bài.</p>
          <button name="status" value="draft">Lưu bản nháp</button>
          <button class="primary" name="status" value="published">Xuất bản đề thi</button>
        </aside>
      </form>
      <?php endif; ?>
    </div>
  </main>
</div>
<script>
const sections = document.querySelectorAll('.skill');
function updateCounts() {
    let total = 0, done = 0;
    sections.forEach(section => {
        const count = section.querySelectorAll('.option input:checked').length;
        document.getElementById('n_' + section.id).textContent = count + ' câu';
        total += count;
        if (count) done++;
    });
    document.querySelector('progress').value = done;
    document.getElementById('progress').textContent = done + '/4 kỹ năng · ' + total + ' câu hỏi';
}
sections.forEach(section => {
    const select = section.querySelector('select');
    const search = section.querySelector('input[type=search]');
    const options = section.querySelectorAll('.option');
    if (!options.length) return;

    function filter() {
        let visible = 0;
        const text = search ? search.value.toLowerCase().trim() : '';
        section.querySelectorAll('.preview').forEach(box => box.hidden = box.dataset.mid !== select.value);
        options.forEach(row => {
            const input = row.querySelector('input');
            row.hidden = select ? row.dataset.mid !== select.value : !row.textContent.toLowerCase().includes(text);
            if (select && row.hidden) input.checked = false;
            if (!row.hidden) visible++;
        });
        section.querySelector('.counter').textContent = select && !select.value
            ? 'Chọn bài để xem câu hỏi' : visible + ' câu hỏi hiển thị';
        if (select) section.querySelector('.all').disabled = !visible;
        updateCounts();
    }
    function mark(checked) {
        options.forEach(row => row.querySelector('input').checked = checked && !row.hidden);
        updateCounts();
    }
    section.querySelector('.clear').onclick = () => mark(false);
    if (select) {
        select.onchange = filter;
        section.querySelector('.all').onclick = () => mark(true);
    } else {
        search.oninput = filter;
    }
    section.addEventListener('change', updateCounts);
    filter();
});
if (sections.length) updateCounts();
</script>
</body>
</html>
