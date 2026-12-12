<?php
session_start();
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'teacher') {
    header('Location: ../index.php');
    exit;
}
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require_once __DIR__ . '/../database.php';

function h(mixed $value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$statuses = ['draft'=>'Bản nháp', 'published'=>'Đã xuất bản', 'closed'=>'Đã đóng'];
$skills = ['listening'=>'Listening', 'reading'=>'Reading', 'writing'=>'Writing', 'speaking'=>'Speaking'];
$teacherId = (int) $_SESSION['user_id'];
$_SESSION['exam_status_token'] ??= bin2hex(random_bytes(32));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['token'] ?? '';
    $examId = filter_var($_POST['exam_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $action = $_POST['action'] ?? '';

    if (!is_string($token) || !hash_equals($_SESSION['exam_status_token'], $token)) {
        $_SESSION['exam_list_error'] = 'Phiên gửi biểu mẫu đã thay đổi. Hãy thử lại.';
    } elseif (!$examId || !in_array($action, ['close', 'to_draft'], true)) {
        $_SESSION['exam_list_error'] = 'Thao tác hoặc mã đề không hợp lệ.';
    } else {
        try {
            if ($action === 'close') {
                $stmt = $con->prepare("UPDATE exams SET status = 'closed'
                                       WHERE id = ? AND created_by = ? AND status = 'published'");
                $message = 'Đã đóng đề thi. Đề không được cấp cho lượt thi mới.';
            } else {
                $stmt = $con->prepare("UPDATE exams SET status = 'draft'
                                       WHERE id = ? AND created_by = ? AND status NOT IN ('draft', 'published')");
                $message = 'Đã chuyển đề về bản nháp. Mở bản nháp để kiểm tra và xuất bản lại.';
            }
            $stmt->bind_param('ii', $examId, $teacherId);
            $stmt->execute();

            if ($stmt->affected_rows === 1) {
                $_SESSION['exam_list_notice'] = $message;
            } else {
                $_SESSION['exam_list_error'] = 'Đề đã đổi trạng thái hoặc bạn không có quyền cập nhật.';
            }
        } catch (mysqli_sql_exception $e) {
            error_log($e->getMessage());
            $_SESSION['exam_list_error'] = 'Chưa đổi được trạng thái đề thi.';
        }
    }
    header('Location: exams.php', true, 303);
    exit;
}

$exams = [];
$notice = $_SESSION['exam_list_notice'] ?? '';
$actionError = $_SESSION['exam_list_error'] ?? '';
unset($_SESSION['exam_list_notice'], $_SESSION['exam_list_error']);
$failed = false;
$sql = "SELECT e.id, e.title, e.description, e.status, e.created_by, u.ho_ten,
               COUNT(q.id) AS total,
               SUM(CASE WHEN q.skill='listening' THEN 1 ELSE 0 END) AS listening,
               SUM(CASE WHEN q.skill='reading' THEN 1 ELSE 0 END) AS reading,
               SUM(CASE WHEN q.skill='writing' THEN 1 ELSE 0 END) AS writing,
               SUM(CASE WHEN q.skill='speaking' THEN 1 ELSE 0 END) AS speaking
        FROM exams e
        LEFT JOIN users u ON u.id = e.created_by
        LEFT JOIN exam_questions eq ON eq.exam_id = e.id
        LEFT JOIN questions q ON q.id = eq.question_id
        GROUP BY e.id, e.title, e.description, e.status, e.created_by, u.ho_ten
        ORDER BY e.id DESC";
try {
    $result = $con->query($sql);
    if (!$result) throw new RuntimeException($con->error);
    while ($row = $result->fetch_assoc()) {
        $exams[] = $row;
    }
} catch (mysqli_sql_exception | RuntimeException $e) {
    error_log($e->getMessage());
    $failed = true;
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Quản lý đề thi | IELTS Pathway</title>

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

.page-heading { margin-bottom: 20px; }
.page-heading h1 { margin: 0 0 7px; color: #142544; font-size: 25px; }
.page-heading p { margin: 0; color: #8490a5; font-size: 13px; }

.create-btn {
  display: inline-flex; align-items: center; gap: 7px; padding: 10px 13px;
  border-radius: 9px; color: white; background: #526df5;
  font-size: 12px; font-weight: 700; transition: .2s;
}
.create-btn:hover { transform: translateY(-3px); box-shadow: 0 8px 18px #526df540; }
.panel { overflow: hidden; border: 1px solid #e8edf5; border-radius: 14px; background: white; box-shadow: 0 8px 24px #25375a0a; }
.panel-head {
  display: flex; align-items: center; justify-content: space-between; gap: 12px;
  padding: 17px 19px; border-bottom: 1px solid #edf0f6;
}
.panel-head h2 { margin: 0; color: #142544; font-size: 15px; }
.filters { display: flex; gap: 8px; }
input, select {
  padding: 10px 11px; border: 1px solid #dfe4ed; border-radius: 8px;
  color: #26344d; background: white; font-size: 12px;
}
input { width: 230px; }
input:focus, select:focus { outline: 2px solid #e1e7ff; border-color: #526df5; }

.table-wrap { overflow-x: auto; }
.data-table { width: 100%; border-collapse: separate; border-spacing: 0; font-size: 13px; }
.data-table th {
  padding: 14px 16px; color: #76839a; background: #f8f9fd;
  border-bottom: 1px solid #e9edf4; font-size: 11px; font-weight: 700;
  text-align: left; white-space: nowrap;
}
.data-table td { padding: 14px 16px; color: #3d4a61; border-bottom: 1px solid #f0f2f7; vertical-align: middle; }
.data-table tbody tr { transition: background .18s; }
.data-table tbody tr:hover { background: #f8faff; }
.data-table tbody tr:last-child td { border-bottom: 0; }
.table-empty { padding: 36px 14px !important; color: #8994a6 !important; text-align: center; }
.exam-action { margin: 0; }
.action-link { display: inline-block; padding: 7px 10px; border: 0; border-radius: 8px; background: #edf0ff; color: #414d9e; font: 700 12px/1.4 Arial, sans-serif; cursor: pointer; white-space: nowrap; }
.action-link:hover { background: #e3e9ff; }
.action-close { color: #9c244c; background: #ffebef; }
.action-close:hover { background: #ffdae4; }
.notice { padding: 12px 16px; border-radius: 10px; background: #e2f8ef; color: #167356; }
.notice-error { background: #ffebef; color: #9c244c; }

@keyframes fadeUp { from { opacity: 0; transform: translateY(12px); } to { opacity: 1; transform: translateY(0); } }
@media (prefers-reduced-motion: reduce) { *, *::before, *::after { animation: none !important; transition: none !important; } }
@media (max-width: 900px) {
  .layout { grid-template-columns: 215px 1fr; }
  .content { padding: 22px 18px; }
}
@media (max-width: 700px) {
  .layout { display: block; }
  .sidebar { position: static; height: auto; }
  .nav { display: flex; gap: 4px; overflow-x: auto; }
  .nav-label, .sidebar-bottom { display: none; }
  .nav a { flex: 0 0 auto; }
  .nav a span { display: none; }
  .panel-head { align-items: flex-start; flex-direction: column; }
  .filters { width: 100%; }
  input { flex: 1; width: auto; }
}
@media (max-width: 480px) {
  .filters { flex-direction: column; }
  select { width: 100%; }
  .create-buttons { display: grid; grid-template-columns: 1fr 1fr; }
  .create-btn { justify-content: center; }
  .content { padding: 17px 12px; }
}
.page-heading { display:flex; align-items:center; justify-content:space-between; gap:16px; flex-wrap:wrap; }
.create-btn { padding:13px 18px; background:linear-gradient(110deg,#526df5,#7955df); font-size:13px; }
.page-heading p { line-height:1.6; color:#63728b; }
.count { display:inline-block; margin-left:6px; padding:4px 9px; border-radius:12px; background:#edf0ff; color:#4158c9; font-size:12px; }
.name { min-width:185px; max-width:320px; overflow-wrap:anywhere; line-height:1.5; }
.name strong { color:#182e50; }
small { display:block; margin-top:5px; color:#67768e; font-size:12px; line-height:1.5; }
.skills { display:grid; grid-template-columns:1fr 1fr; gap:5px; min-width:162px; }
.skills span { display:flex; justify-content:space-between; gap:6px; padding:5px 7px; border-radius:6px; font-size:11px; }
.listening { background:#eef1ff; color:#4055bb; }
.reading { background:#e7f6ff; color:#206899; }
.writing { background:#fff4e3; color:#90550c; }
.speaking { background:#f3edff; color:#7041b5; }
.badge { display:inline-block; border-radius:20px; padding:6px 10px; background:#eff2f7; color:#536079; font-weight:bold; font-size:11px; white-space:nowrap; }
.published { background:#e2f8ef; color:#167356; }
.draft { background:#fff4d9; color:#85570c; }
.closed { background:#ffebef; color:#ac3455; }
.data-table th { color:#526580; }
.data-table td { padding:18px 15px; }
.author { min-width:110px; overflow-wrap:anywhere; }
@media(max-width:700px){
  .sidebar-bottom { display:flex; flex-wrap:wrap; margin-top:8px; padding-top:4px; }
  .topbar { padding:0 16px; gap:10px; }
  .user { overflow-wrap:anywhere; }
  input { min-width:0; }
  .page-heading h1 { font-size:22px; }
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
      <a href="submissions.php"><span>▤</span>Luyện tập và chấm điểm</a>
      <a href="questions.php"><span>☷</span>Ngân hàng câu hỏi</a>
      <a class="active" aria-current="page" href="exams.php"><span>▦</span>Ngân hàng đề thi</a>
      <a href="sessions.php"><span>◷</span>Kỳ thi chính thức</a>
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
      <section class="page-heading">
        <div>
          <h1>Quản lý đề thi</h1>
          <p>Giảng viên ghép câu hỏi từ bốn kỹ năng để tạo đề thi chính thức.</p>
        </div>
        <a class="create-btn" href="exam_create.php">＋ Tạo đề thi</a>
      </section>

      <?php if ($notice): ?>
        <p class="notice" role="status"><?= h($notice) ?></p>
      <?php endif; ?>
      <?php if ($actionError): ?>
        <p class="notice notice-error" role="alert"><?= h($actionError) ?></p>
      <?php endif; ?>

      <section class="panel">
        <div class="panel-head">
          <h2>Danh sách đề thi <?php if (!$failed): ?><span class="count" id="count" aria-live="polite"><?= count($exams) ?></span><?php endif; ?></h2>
          <div class="filters">
            <input id="search" type="search" placeholder="Tìm tên đề, mã đề, người tạo…" aria-label="Tìm tên đề, mã đề hoặc người tạo">
            <select id="status" aria-label="Lọc theo trạng thái">
              <option value="">Tất cả trạng thái</option>
              <?php foreach ($statuses as $key => $label): ?>
                <option value="<?= h($key) ?>"><?= h($label) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="table-wrap">
          <table class="data-table" aria-label="Danh sách đề thi chính thức">
            <thead><tr>
              <th>Mã đề</th><th>Tên đề thi</th><th>Câu hỏi theo kỹ năng</th>
              <th>Người tạo</th><th>Trạng thái</th><th>Thao tác</th>
            </tr></thead>
            <tbody>
            <?php foreach ($exams as $exam):
                $code = 'DE' . str_pad((string)$exam['id'], 3, '0', STR_PAD_LEFT);
                $status = (string) $exam['status'];
                $statusLabel = $statuses[$status] ?? null;
                $canEdit = (int) $exam['created_by'] === $teacherId;
            ?>
              <tr data-status="<?= h($status) ?>" data-search="<?= h($code.' '.$exam['title'].' '.$exam['ho_ten']) ?>">
                <td><?= h($code) ?></td>
                <td class="name">
                  <strong><?= h($exam['title']) ?></strong>
                  <?php if (trim((string)$exam['description']) !== ''): ?>
                    <small><?= h($exam['description']) ?></small>
                  <?php endif; ?>
                  <small><?= (int)$exam['total'] ?> câu hỏi</small>
                </td>
                <td><div class="skills">
                  <?php foreach ($skills as $key => $label): ?>
                    <span class="<?= h($key) ?>"><?= h($label) ?> <b><?= (int)$exam[$key] ?></b></span>
                  <?php endforeach; ?>
                </div></td>
                <td class="author"><?= h($exam['ho_ten'] ?? 'Chưa rõ') ?></td>
                <td>
                  <?php if ($statusLabel !== null): ?>
                    <span class="badge <?= h($status) ?>"><?= h($statusLabel) ?></span>
                  <?php else: ?>
                    —
                  <?php endif; ?>
                </td>
                <td>
                  <?php if (!$canEdit): ?>
                    —
                  <?php elseif ($status === 'draft'): ?>
                    <a class="action-link" href="exam_create.php?draft=<?= (int) $exam['id'] ?>">Mở bản nháp</a>
                  <?php else: ?>
                    <form class="exam-action" method="post" action="exams.php">
                      <input type="hidden" name="exam_id" value="<?= (int) $exam['id'] ?>">
                      <input type="hidden" name="token" value="<?= h($_SESSION['exam_status_token']) ?>">
                      <?php if ($status === 'published'): ?>
                        <button class="action-link action-close" type="submit" name="action" value="close">Đóng đề</button>
                      <?php else: ?>
                        <button class="action-link" type="submit" name="action" value="to_draft">Chuyển về bản nháp</button>
                      <?php endif; ?>
                    </form>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
            <?php if (!$exams): ?>
              <tr><td colspan="6" class="table-empty"><?= $failed ? 'Không tải được danh sách đề thi. Hãy kiểm tra nhật ký PHP.' : 'Chưa có đề thi. Nhấn “Tạo đề thi” để tạo đề đầu tiên.' ?></td></tr>
            <?php endif; ?>
              <tr id="noMatch" hidden><td colspan="6" class="table-empty">Không tìm thấy đề phù hợp. Hãy đổi từ khóa hoặc bộ lọc.</td></tr>
            </tbody>
          </table>
        </div>
      </section>
    </div>
  </main>
</div>
<script>
const search = document.getElementById('search');
const statusFilter = document.getElementById('status');
const rows = document.querySelectorAll('tr[data-status]');
function normalizeText(text) {
    return text.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/g, 'd').trim();
}
function filterExams() {
    if (!rows.length) return;
    const keyword = normalizeText(search.value);
    let count = 0;
    rows.forEach(row => {
        const match = normalizeText(row.dataset.search).includes(keyword);
        const valid = !statusFilter.value || row.dataset.status === statusFilter.value;
        row.hidden = !(match && valid);
        if (!row.hidden) count++;
    });
    document.getElementById('count').textContent = count;
    document.getElementById('noMatch').hidden = count !== 0;
}
search.addEventListener('input', filterExams);
statusFilter.addEventListener('change', filterExams);
filterExams();
</script>
</body>
</html>
