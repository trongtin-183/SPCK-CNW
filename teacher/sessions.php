<?php
session_start();

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'teacher') {
    header('Location: ../login.php');
    exit;
}

require_once __DIR__ . '/../database.php';

$sql = "SELECT s.id, s.title AS session_title, e.title AS exam_title,
               s.start_at, s.end_at, s.capacity, s.status
        FROM exam_sessions AS s
        JOIN exams AS e ON e.id = s.exam_id
        ORDER BY s.start_at DESC";

$result = $con->query($sql);
$sessions = [];

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $sessions[] = $row;
    }
}

$totalSessions = count($sessions);
$openSessions = 0;
$upcomingSessions = 0;

foreach ($sessions as $item) {
    if ($item['status'] === 'open') $openSessions++;
    if ($item['status'] === 'scheduled') $upcomingSessions++;
}

function h($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function statusLabel($status) {
    $labels = [
        'scheduled' => 'Sắp diễn ra',
        'open' => 'Đang mở',
        'closed' => 'Đã kết thúc',
        'cancelled' => 'Đã hủy'
    ];

    return $labels[$status] ?? $status;
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Quản lý ca thi | IELTS Pathway</title>

<style>
* { box-sizing: border-box; }
body { margin: 0; font-family: Arial, sans-serif; color: #26344d; background: #f5f7fc; }
a { text-decoration: none; }

.layout { min-height: 100vh; display: grid; grid-template-columns: 250px 1fr; }
.sidebar { position: sticky; top: 0; height: 100vh; padding: 24px 15px; color: #dce5f5; background: #142544; }
.logo { display: block; margin: 5px 10px 30px; color: white; font-size: 20px; font-weight: 800; }
.logo span { color: #93a7ff; }
.nav-label { margin: 20px 10px 8px; color: #8292ad; font-size: 10px; font-weight: 700; letter-spacing: 1px; text-transform: uppercase; }
.nav a, .sidebar-bottom a { display: flex; align-items: center; gap: 11px; margin: 4px 0; padding: 11px; border-radius: 9px; color: #c1cce0; font-size: 13px; transition: .2s ease; }
.nav a span { width: 18px; text-align: center; }
.nav a:hover, .sidebar-bottom a:hover { color: white; background: #ffffff14; transform: translateX(3px); }
.nav a.active { color: white; background: linear-gradient(110deg, #526df5, #8559e8); box-shadow: 0 7px 18px #526df540; }
.sidebar-bottom { position: absolute; right: 15px; bottom: 18px; left: 15px; padding-top: 12px; border-top: 1px solid #ffffff20; }

.main { min-width: 0; }
.topbar { height: 70px; display: flex; align-items: center; justify-content: space-between; padding: 0 30px; border-bottom: 1px solid #edf0f6; background: #ffffffdc; backdrop-filter: blur(10px); }
.topbar-title { color: #142544; font-size: 14px; font-weight: 700; }
.user { color: #68758a; font-size: 13px; }
.content { width: min(1200px, 100%); margin: auto; padding: 30px; animation: fadeUp .45s ease both; }

.page-heading { display: flex; justify-content: space-between; align-items: center; gap: 18px; margin-bottom: 22px; }
.page-heading h1 { margin: 0 0 7px; color: #142544; font-size: 26px; }
.page-heading p { margin: 0; color: #8490a5; font-size: 13px; }

.buttons { display: flex; flex-wrap: wrap; gap: 9px; }
.btn { display: inline-flex; align-items: center; gap: 7px; padding: 11px 14px; border-radius: 9px; color: white; background: #526df5; font-size: 12px; font-weight: 700; transition: .2s ease; }
.btn:hover { transform: translateY(-3px); box-shadow: 0 8px 18px #526df540; }
.btn.purple { background: #8559e8; }
.btn.light { color: #4b5fd1; background: #edf0ff; }

.hero { position: relative; overflow: hidden; margin-bottom: 18px; padding: 23px 25px; border-radius: 15px; color: white; background: linear-gradient(115deg, #405de3, #7558e8 65%, #9a5bea); box-shadow: 0 14px 32px #5a62de30; }
.hero::after { content: ""; position: absolute; width: 190px; height: 190px; top: -115px; right: 10%; border-radius: 50%; background: #ffffff16; }
.hero h2, .hero p { position: relative; z-index: 1; }
.hero h2 { margin: 0 0 7px; font-size: 20px; }
.hero p { max-width: 680px; margin: 0; color: #e7eaff; font-size: 13px; line-height: 1.6; }

.stats { display: grid; grid-template-columns: repeat(3, 1fr); gap: 14px; margin-bottom: 18px; }
.stat { display: flex; align-items: center; gap: 13px; padding: 17px; border: 1px solid #edf0f6; border-radius: 13px; background: white; box-shadow: 0 5px 15px #25375a07; transition: .22s; }
.stat:hover { transform: translateY(-3px); box-shadow: 0 10px 22px #25375a11; }
.stat-icon { width: 42px; height: 42px; display: grid; place-items: center; border-radius: 12px; font-size: 18px; }
.blue { color: #526df5; background: #edf0ff; }
.green { color: #19966d; background: #e8f7f0; }
.orange { color: #d78a26; background: #fff3df; }
.stat small { color: #8490a5; font-size: 11px; }
.stat strong { display: block; margin-top: 4px; color: #142544; font-size: 21px; }

.panel { overflow: hidden; border: 1px solid #edf0f6; border-radius: 14px; background: white; box-shadow: 0 7px 20px #25375a07; }
.panel-head { display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 17px 19px; border-bottom: 1px solid #edf0f6; }
.panel-head h2 { margin: 0; color: #142544; font-size: 15px; }
.filters { display: flex; gap: 8px; }
input, select { padding: 10px 11px; border: 1px solid #dfe4ed; border-radius: 8px; color: #26344d; background: white; font-size: 12px; }
input { width: 220px; }
input:focus, select:focus { outline: 2px solid #e1e7ff; border-color: #526df5; }

.table-wrap { overflow-x: auto; }
table { width: 100%; border-collapse: collapse; font-size: 12px; }
th, td { padding: 14px 15px; border-bottom: 1px solid #f0f2f7; text-align: left; white-space: nowrap; }
th { color: #8591a5; background: #fbfcfe; font-size: 11px; }
tbody tr { transition: background .18s; }
tbody tr:hover { background: #fafbff; }
.badge { display: inline-block; padding: 5px 9px; border-radius: 30px; font-size: 10px; font-weight: 700; }
.badge.open { color: #16805b; background: #e7f7ef; }
.badge.scheduled { color: #9a6800; background: #fff4d9; }
.badge.closed, .badge.cancelled { color: #727e91; background: #eef0f4; }
.row-actions { display: flex; gap: 12px; }
.row-actions a { color: #526df5; font-size: 11px; font-weight: 700; }
.row-actions a:hover { text-decoration: underline; }
.empty { padding: 38px 15px; color: #8994a6; text-align: center; white-space: normal; }

@keyframes fadeUp { from { opacity: 0; transform: translateY(12px); } to { opacity: 1; transform: translateY(0); } }
@media (prefers-reduced-motion: reduce) { *, *::before, *::after { animation: none !important; transition: none !important; } }
@media (max-width: 850px) {
  .layout { grid-template-columns: 215px 1fr; }
  .content { padding: 22px 18px; }
  .topbar { padding: 0 18px; }
  .page-heading { align-items: flex-start; flex-direction: column; }
}
@media (max-width: 650px) {
  .layout { display: block; }
  .sidebar { position: static; height: auto; padding: 14px; }
  .logo { margin: 3px 8px 13px; }
  .nav { display: flex; gap: 4px; overflow-x: auto; }
  .nav-label, .sidebar-bottom { display: none; }
  .nav a { flex: 0 0 auto; }
  .nav a span { display: none; }
  .stats { grid-template-columns: 1fr; }
  .panel-head { align-items: flex-start; flex-direction: column; }
  .filters { width: 100%; }
  input { flex: 1; width: auto; }
}
@media (max-width: 480px) {
  .filters { flex-direction: column; }
  select { width: 100%; }
  .buttons { width: 100%; }
  .btn { flex: 1; justify-content: center; }
  .content { padding: 18px 12px; }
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

      <p class="nav-label">Sinh viên</p>
      <a href="students.php"><span>♙</span>Danh sách sinh viên</a>
      <a href="student-detail.php"><span>▣</span>Hồ sơ sinh viên</a>

      <p class="nav-label">Bài làm</p>
      <a href="submissions.php"><span>▤</span>Bài đã nộp</a>
      <a href="grade.php"><span>✓</span>Chấm bài</a>

      <p class="nav-label">Ngân hàng câu hỏi</p>
      <a href="questions.php"><span>☷</span>Danh sách câu hỏi</a>
      <a href="question-create.php"><span>＋</span>Thêm câu hỏi</a>

      <p class="nav-label">Kỳ thi</p>
      <a href="exams.php"><span>▦</span>Quản lý đề thi</a>
      <a class="active" href="session.php"><span>◷</span>Quản lý ca thi</a>

      <p class="nav-label">Tài khoản</p>
      <a href="profile.php"><span>⚙</span>Hồ sơ giảng viên</a>
    </nav>

    <div class="sidebar-bottom">
      <a href="../logout.php">⇥ &nbsp; Đăng xuất</a>
    </div>
  </aside>

  <main class="main">
    <header class="topbar">
      <div class="topbar-title">Khu vực giảng viên</div>
      <div class="user"><?= h($_SESSION['ho_ten'] ?? 'Giảng viên') ?></div>
    </header>

    <div class="content">
      <section class="page-heading">
        <div>
          <h1>Quản lý ca thi</h1>
          <p>Tổ chức lịch thi, theo dõi trạng thái và quản lý thí sinh tham gia.</p>
        </div>

        <div class="buttons">
          <a class="btn" href="exam-create.php?type=practice">＋ Tạo kỳ thi thử</a>
          <a class="btn purple" href="exam-create.php?type=official">＋ Tạo kỳ thi chính thức</a>
          <a class="btn light" href="session-create.php">＋ Tạo ca thi</a>
        </div>
      </section>

      <section class="hero">
        <h2>Lịch tổ chức kỳ thi</h2>
        <p>Mỗi ca thi gắn với một đề thi, có thời gian và sức chứa riêng. Dùng nút “Xem” để mở thông tin hoặc “Quản lý” để cập nhật ca thi.</p>
      </section>

      <section class="stats">
        <article class="stat">
          <div class="stat-icon blue">▤</div>
          <div><small>Tổng số ca thi</small><strong><?= $totalSessions ?></strong></div>
        </article>
        <article class="stat">
          <div class="stat-icon green">●</div>
          <div><small>Đang mở</small><strong><?= $openSessions ?></strong></div>
        </article>
        <article class="stat">
          <div class="stat-icon orange">◷</div>
          <div><small>Sắp diễn ra</small><strong><?= $upcomingSessions ?></strong></div>
        </article>
      </section>

      <section class="panel">
        <div class="panel-head">
          <h2>Danh sách ca thi</h2>
          <div class="filters">
            <input id="searchInput" type="search" placeholder="Tìm tên ca hoặc đề thi...">
            <select id="statusFilter">
              <option value="">Tất cả trạng thái</option>
              <option value="scheduled">Sắp diễn ra</option>
              <option value="open">Đang mở</option>
              <option value="closed">Đã kết thúc</option>
              <option value="cancelled">Đã hủy</option>
            </select>
          </div>
        </div>

        <div class="table-wrap">
          <table id="sessionsTable">
            <thead>
              <tr>
                <th>Ca thi</th><th>Đề thi</th><th>Bắt đầu</th><th>Kết thúc</th>
                <th>Sức chứa</th><th>Trạng thái</th><th>Thao tác</th>
              </tr>
            </thead>
            <tbody>
            <?php if ($sessions): ?>
              <?php foreach ($sessions as $session): ?>
                <?php
                  $status = $session['status'];
                  $statusClass = in_array($status, ['open', 'scheduled', 'closed', 'cancelled'], true)
                      ? $status : '';
                ?>
                <tr data-status="<?= h($status) ?>">
                  <td><?= h($session['session_title']) ?></td>
                  <td><?= h($session['exam_title']) ?></td>
                  <td><?= h($session['start_at']) ?></td>
                  <td><?= h($session['end_at']) ?></td>
                  <td><?= h($session['capacity']) ?></td>
                  <td><span class="badge <?= h($statusClass) ?>"><?= h(statusLabel($status)) ?></span></td>
                  <td class="row-actions">
                    <a href="session-detail.php?id=<?= (int) $session['id'] ?>">Xem</a>
                    <a href="session-edit.php?id=<?= (int) $session['id'] ?>">Quản lý</a>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr><td colspan="7" class="empty">Chưa có ca thi. Tạo đề thi trước, rồi tạo ca cho đề đó.</td></tr>
            <?php endif; ?>
            </tbody>
          </table>
        </div>
      </section>
    </div>
  </main>
</div>

<script>
const searchInput = document.getElementById('searchInput');
const statusFilter = document.getElementById('statusFilter');

function filterSessions() {
  const keyword = searchInput.value.toLowerCase();
  const status = statusFilter.value;

  document.querySelectorAll('#sessionsTable tbody tr[data-status]').forEach(row => {
    const matchesText = row.innerText.toLowerCase().includes(keyword);
    const matchesStatus = !status || row.dataset.status === status;
    row.style.display = matchesText && matchesStatus ? '' : 'none';
  });
}

searchInput.addEventListener('input', filterSessions);
statusFilter.addEventListener('change', filterSessions);
</script>
</body>
</html>