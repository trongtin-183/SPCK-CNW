<?php
session_start();

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'teacher') {
    header('Location: ../login.php');
    exit;
}

require_once __DIR__ . '/../database.php';



$sessions = [];
$sessionResult = $con->query(
    "SELECT id, title, start_at, end_at, capacity, status
     FROM exam_sessions
     ORDER BY start_at DESC"
);
if ($sessionResult) {
    while ($row = $sessionResult->fetch_assoc()) {
        $sessions[] = $row;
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
<title>Luyện tập và kỳ thi | IELTS Pathway</title>
<style>
* { box-sizing: border-box; }
body { margin: 0; font-family: Arial, sans-serif; color: #26344d; background: #f5f7fc; }
a { text-decoration: none; }
.layout { min-height: 100vh; display: grid; grid-template-columns: 250px 1fr; }
.sidebar { position: sticky; top: 0; height: 100vh; padding: 22px 14px; display: flex; flex-direction: column; overflow-y: auto; color: #dce5f5; background: #142544; }
.logo { display: block; margin: 5px 10px 25px; color: white; font-size: 20px; font-weight: 800; }
.logo span { color: #93a7ff; }
.nav-label { margin: 18px 10px 7px; color: #8292ad; font-size: 10px; font-weight: 700; letter-spacing: 1px; text-transform: uppercase; }
.nav a, .sidebar-bottom a { display: flex; gap: 10px; align-items: center; margin: 4px 0; padding: 11px; border-radius: 9px; color: #c1cce0; font-size: 13px; line-height: 1.4; transition: .2s; }
.nav a span { flex: 0 0 18px; text-align: center; }
.nav a:hover, .sidebar-bottom a:hover { color: white; background: #ffffff14; transform: translateX(3px); }
.nav a.active { color: white; background: linear-gradient(110deg, #526df5, #8559e8); }
.sidebar-bottom { margin-top: auto; padding-top: 12px; border-top: 1px solid #ffffff20; }
.main { min-width: 0; }
.topbar { height: 70px; display: flex; align-items: center; justify-content: space-between; padding: 0 30px; border-bottom: 1px solid #edf0f6; background: white; }
.topbar strong { color: #142544; font-size: 14px; }
.user { color: #68758a; font-size: 13px; }
.content { width: min(1200px, 100%); margin: auto; padding: 28px 30px 45px; animation: fadeUp .45s ease both; }
.heading { margin-bottom: 20px; }
.heading h1 { margin: 0 0 7px; color: #142544; font-size: 25px; }
.heading p { margin: 0; color: #8490a5; font-size: 13px; }
.section { margin: 18px 0; padding: 19px; border: 1px solid #edf0f6; border-radius: 13px; background: white; box-shadow: 0 5px 15px #25375a07; scroll-margin-top: 20px; }
.section-head { display: flex; justify-content: space-between; align-items: center; gap: 12px; margin-bottom: 15px; }
.section-head h2 { margin: 0; color: #142544; font-size: 16px; }
.btn { display: inline-block; padding: 10px 13px; border-radius: 9px; color: white; background: #526df5; font-size: 12px; font-weight: 700; transition: .2s; }
.btn:hover { transform: translateY(-3px); box-shadow: 0 8px 18px #526df540; }
.btn.purple { background: #8559e8; }
.table-wrap { overflow-x: auto; }
table { width: 100%; border-collapse: collapse; font-size: 12px; }
th, td { padding: 13px 11px; border-bottom: 1px solid #f0f2f7; text-align: left; white-space: nowrap; }
th { color: #8591a5; background: #fbfcfe; font-size: 11px; }
.badge { display: inline-block; padding: 5px 9px; border-radius: 30px; color: #58677e; background: #eef1f6; font-size: 10px; }
.badge.active, .badge.open { color: #16805b; background: #e7f7ef; }
.badge.scheduled { color: #9a6800; background: #fff4d9; }
.empty { padding: 30px 12px; color: #8994a6; text-align: center; white-space: normal; }
.actions { display: flex; gap: 12px; }
.actions a {font-weight: 700; }
@keyframes fadeUp { from { opacity: 0; transform: translateY(12px); } to { opacity: 1; transform: translateY(0); } }
@media (prefers-reduced-motion: reduce) { *, *::before, *::after { animation: none !important; transition: none !important; } }
@media (max-width: 800px) { .layout { grid-template-columns: 215px 1fr; } .content { padding: 20px; } }
@media (max-width: 650px) {
  .layout { display: block; }
  .sidebar { position: static; height: auto; }
  .nav { display: flex; overflow-x: auto; gap: 4px; }
  .nav-label, .sidebar-bottom { display: none; }
  .nav a { flex: 0 0 auto; }
  .section-head { align-items: flex-start; flex-direction: column; }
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

      <p class="nav-label">Luyện tập</p>
      <a class="active" href="#practice"><span>✎</span>Luyện tập</a>

      <p class="nav-label">Kỳ thi chính thức</p>
      <a href="#official"><span>◷</span>Kỳ thi chính thức</a>
    </nav>
    <div class="sidebar-bottom">
      <a href="profile.php">⚙ &nbsp; Hồ sơ giảng viên</a>
      <a href="../logout.php">⇥ &nbsp; Đăng xuất</a>
    </div>
  </aside>

  <main class="main">
    <header class="topbar">
      <strong>Quản lý bài luyện tập và kỳ thi</strong>
      <span class="user"><?= h($_SESSION['ho_ten'] ?? 'Giảng viên') ?></span>
    </header>

    <div class="content">
      <div class="heading">
        <h1>Bài luyện tập và kỳ thi chính thức</h1>
        <p>Quản lý bài luyện tập tự chọn và lịch tổ chức kỳ thi chính thức.</p>
      </div>

      <section class="section" id="practice">
        <div class="section-head">
          <h2>Danh sách bài luyện tập</h2>
          <a class="btn" href="practice-create.php">＋ Tạo bài luyện tập</a>
        </div>

        <div class="table-wrap">
          <table>
            <thead>
              <tr><th>Tên bài</th><th>Kỹ năng</th><th>Trạng thái</th><th>Ngày tạo</th><th>Thao tác</th></tr>
            </thead>
            <tbody>
            
            </tbody>
          </table>
        </div>
      </section>

      <section class="section" id="official">
        <div class="section-head">
          <h2>Ca thi chính thức</h2>
          <div class="actions">
            <a class="btn" href="session-create.php">＋ Tạo ca thi</a>
          </div>
        </div>

        <div class="table-wrap">
          <table>
            <thead>
              <tr><th>Tên ca</th><th>Bắt đầu</th><th>Kết thúc</th><th>Sức chứa</th><th>Trạng thái</th><th>Thao tác</th></tr>
            </thead>
            <tbody>
            <?php if ($sessions): ?>
              <?php foreach ($sessions as $item): ?>
                <tr>
                  <td><?= h($item['title']) ?></td>
                  <td><?= h($item['start_at']) ?></td>
                  <td><?= h($item['end_at']) ?></td>
                  <td><?= h($item['capacity']) ?></td>
                  <td><span class="badge <?= h($item['status']) ?>"><?= h($item['status']) ?></span></td>
                  <td class="actions">
                    <a href="session-detail.php?id=<?= (int) $item['id'] ?>">Xem</a>
                    <a href="session-edit.php?id=<?= (int) $item['id'] ?>">Quản lý</a>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr><td colspan="6" class="empty">Chưa có ca thi chính thức nào.</td></tr>
            <?php endif; ?>
            </tbody>
          </table>
        </div>
      </section>
    </div>
  </main>
</div>
</body>
</html>