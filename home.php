<?php
session_start();
require_once __DIR__ . '/database.php';
// Kiểm tra nếu chưa đăng nhập thì thoát
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$role = $_SESSION['role'] ?? '';
$ho_ten = $_SESSION['ho_ten'];

//Đếm tổng số sinh viên
$sql = "SELECT COUNT(*) AS total FROM users WHERE role = 'student'";
$result = $con->query($sql);
$studentCount = (int) $result->fetch_assoc()['total'];

//Danh sách tài khoản sinh viên
$studentResult = $con->query(
    "SELECT id, ho_ten, username, created_at
     FROM users
     WHERE role = 'student'
     ORDER BY created_at DESC"
);
//Đếm số bài đã nộp

?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Trang chủ | IELTS Pathway</title>

<style>
:root {
  --navy: #142544;
  --blue: #526df5;
  --purple: #8a5cf6;
  --text: #24324a;
  --muted: #8490a5;
  --line: #edf0f6;
  --bg: #f6f7fc;
}
* { box-sizing: border-box; }
body { margin: 0; font-family: Arial, sans-serif; color: var(--text); background: var(--bg); }
a { color: inherit; text-decoration: none; }
button, a { -webkit-tap-highlight-color: transparent; }
.layout { min-height: 100vh; display: grid; grid-template-columns: 255px 1fr; }

/* Sidebar */
.sidebar {
  position: sticky; top: 0; height: 100vh; padding: 25px 16px;
  color: #dbe3f2; background: var(--navy);
}
.logo { display: block; margin: 4px 10px 38px; color: white; font-size: 21px; font-weight: 800; }
.logo span { color: #93a7ff; }
.nav-label { margin: 22px 10px 9px; color: #8190aa; font-size: 10px; font-weight: 800; letter-spacing: 1.2px; }
.nav a {
  display: flex; align-items: center; gap: 12px; margin: 4px 0; padding: 12px;
  border: 1px solid transparent; border-radius: 10px; color: #bdc9dc;
  font-size: 13px; transition: .22s ease;
}
.nav a:hover { color: white; background: #ffffff12; transform: translateX(3px); }
.nav a.active { color: white; background: linear-gradient(110deg, #526df5, #795cf4); box-shadow: 0 8px 22px #526df54a; }
.nav-icon { width: 20px; text-align: center; font-size: 16px; }
.sidebar-bottom { position: absolute; right: 16px; bottom: 20px; left: 16px; padding-top: 13px; border-top: 1px solid #ffffff1c; }
.sidebar-bottom a { display: block; padding: 11px 12px; color: #c8d2e2; font-size: 13px; transition: .2s; }
.sidebar-bottom a:hover { color: white; transform: translateX(3px); }

/* Main */
.main { min-width: 0; }
.topbar {
  height: 75px; display: flex; align-items: center; justify-content: space-between;
  padding: 0 35px; background: #ffffffd9; border-bottom: 1px solid var(--line);
  backdrop-filter: blur(12px);
}
.topbar-title { color: var(--navy); font-size: 15px; font-weight: 700; }
.user-chip { display: flex; align-items: center; gap: 10px; color: #58657c; font-size: 13px; }
.avatar { width: 36px; height: 36px; display: grid; place-items: center; border-radius: 12px; color: white; background: linear-gradient(135deg, #526df5, #9a65f5); font-weight: 700; }
.content { max-width: 1320px; margin: auto; padding: 32px 35px 45px; animation: fadeUp .55s ease both; }

/* Welcome banner */
.welcome {
  position: relative; overflow: hidden; display: flex; align-items: center;
  justify-content: space-between; gap: 25px; margin-bottom: 23px; padding: 30px;
  border-radius: 18px; color: white;
  background: linear-gradient(115deg, #415fe8 0%, #6b5cec 58%, #9a5bea 100%);
  box-shadow: 0 15px 35px #5e64df33;
}
.welcome::before, .welcome::after { content: ""; position: absolute; border-radius: 50%; background: #ffffff12; }
.welcome::before { width: 230px; height: 230px; top: -125px; right: 15%; }
.welcome::after { width: 145px; height: 145px; right: -30px; bottom: -90px; }
.welcome-copy, .welcome-action { position: relative; z-index: 1; }
.welcome-tag { margin-bottom: 10px; color: #e2e7ff; font-size: 11px; font-weight: 700; letter-spacing: 1.1px; text-transform: uppercase; }
.welcome h1 { margin: 0 0 9px; font-size: clamp(24px, 3vw, 31px); }
.welcome p { margin: 0; color: #e7eaff; font-size: 13px; }
.primary-button {
  display: inline-flex; align-items: center; gap: 8px; padding: 12px 16px;
  border-radius: 10px; color: #4e5cdb; background: white; font-size: 12px;
  font-weight: 800; box-shadow: 0 7px 18px #26327d29; transition: .2s;
}
.primary-button:hover { transform: translateY(-3px); box-shadow: 0 11px 22px #26327d40; }

/* Statistic cards */
.stats { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; margin-bottom: 19px; }
.stat-card {
  display: flex; align-items: center; gap: 15px; padding: 19px;
  border: 1px solid var(--line); border-radius: 15px; background: white;
  box-shadow: 0 5px 16px #25375a06; transition: .25s;
  animation: fadeUp .55s ease both;
}
.stat-card:nth-child(2) { animation-delay: .08s; }
.stat-card:nth-child(3) { animation-delay: .16s; }
.stat-card:hover { transform: translateY(-4px); box-shadow: 0 12px 24px #25375a10; }
.stat-icon { width: 45px; height: 45px; display: grid; place-items: center; border-radius: 13px; font-size: 19px; }
.icon-blue { color: #526df5; background: #edf0ff; }
.icon-orange { color: #ed9a3c; background: #fff4e6; }
.icon-green { color: #20a47a; background: #e9f8f2; }
.stat-label { color: var(--muted); font-size: 12px; }
.stat-number { margin-top: 5px; color: var(--navy); font-size: 22px; font-weight: 800; }

/* Panels */
.columns { display: grid; grid-template-columns: 1.25fr .85fr; gap: 18px; }
.panel { padding: 21px; border: 1px solid var(--line); border-radius: 15px; background: white; box-shadow: 0 5px 16px #25375a06; }
.panel-heading { display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 17px; }
.panel-heading h2 { margin: 0; color: var(--navy); font-size: 15px; }
.text-link { color: var(--blue); font-size: 12px; font-weight: 700; }
.table-wrap { overflow-x: auto; }
table { width: 100%; border-collapse: collapse; font-size: 12px; }
th { padding: 11px 9px; color: #8a95a8; border-bottom: 1px solid var(--line); text-align: left; font-weight: 600; }
td { padding: 13px 9px; border-bottom: 1px solid #f1f3f7; white-space: nowrap; }
.empty { padding: 30px 10px; color: #9aa4b5; text-align: center; white-space: normal; }
.quick-actions { display: grid; gap: 10px; }
.action-card {
  display: flex; align-items: center; gap: 12px; padding: 13px;
  border: 1px solid #edf0f6; border-radius: 11px; transition: .22s;
}
.action-card:hover { border-color: #cbd4ff; background: #fafbff; transform: translateY(-2px); }
.action-icon { width: 39px; height: 39px; display: grid; place-items: center; border-radius: 11px; color: #536cf0; background: #eef0ff; font-size: 17px; }
.action-card strong { display: block; margin-bottom: 4px; color: #34425b; font-size: 12px; }
.action-card small { color: #8b96a9; font-size: 11px; }
.profile-mini { display: flex; align-items: center; gap: 12px; margin-top: 15px; padding: 14px; border-radius: 12px; background: #f7f8fc; }
.profile-mini .avatar { flex: 0 0 38px; }
.profile-mini strong { display: block; color: #35435a; font-size: 12px; }
.profile-mini small { color: #8994a7; font-size: 11px; }
.student-empty { min-height: 100vh; display: flex; justify-content: flex-end; padding: 22px; }
.logout-button { height: fit-content; padding: 11px 16px; border-radius: 9px; color: white; background: #526df5; font-size: 13px; font-weight: 700; transition: .2s; }
.logout-button:hover { background: #4059dc; transform: translateY(-2px); }

@keyframes fadeUp { from { opacity: 0; transform: translateY(13px); } to { opacity: 1; transform: translateY(0); } }
@media (prefers-reduced-motion: reduce) { *, *::before, *::after { animation-duration: .01ms !important; transition-duration: .01ms !important; } }
@media (max-width: 950px) {
  .layout { grid-template-columns: 215px 1fr; }
  .columns { grid-template-columns: 1fr; }
  .content { padding: 25px 20px; }
  .topbar { padding: 0 20px; }
}
@media (max-width: 650px) {
  .layout { display: block; }
  .sidebar { position: static; height: auto; padding: 14px; }
  .logo { margin: 3px 8px 13px; }
  .nav { display: flex; gap: 5px; overflow-x: auto; }
  .nav-label, .sidebar-bottom { display: none; }
  .nav a { flex: 0 0 auto; padding: 10px; }
  .nav-icon { display: none; }
  .topbar { height: 60px; }
  .stats { grid-template-columns: 1fr; }
  .welcome { align-items: flex-start; flex-direction: column; padding: 24px; }
  .content { padding: 18px 14px 30px; }
}
</style>
</head>
<body>

<?php if ($role === 'teacher'): ?>
<div class="layout">
  <aside class="sidebar">
    <a class="logo" href="home.php">IELTS<span>Pathway</span></a>
    <nav class="nav">
      <div class="nav-label">Tổng quan</div>
      <a class="active" href="home.php"><span class="nav-icon">⌂</span>Trang chủ</a>

      <div class="nav-label">Học viên</div>
      <a href="teacher/students.php"><span class="nav-icon">♙</span>Quản lý sinh viên</a>
      <a href="teacher/history.php"><span class="nav-icon">◷</span>Lịch sử thi và luyện tập</a>
      <a href="teacher/results.php"><span class="nav-icon">▤</span>Điểm và kết quả</a>

      <div class="nav-label">Kỳ thi</div>
      <a href="teacher/exams.php?type=practice"><span class="nav-icon">✎</span>Kỳ thi thử</a>
      <a href="teacher/exams.php?type=official"><span class="nav-icon">◎</span>Kỳ thi chính thức</a>
    </nav>
    <div class="sidebar-bottom">
      <a href="teacher/profile.php">⚙ &nbsp; Hồ sơ giảng viên</a>
      <a href="logout.php">⇥ &nbsp; Đăng xuất</a>
    </div>
  </aside>

  <main class="main">
    <header class="topbar">
      <div class="topbar-title">Bảng điều khiển</div>
      <div class="user-chip">
        <span class="avatar"><?= htmlspecialchars(mb_substr($ho_ten, 0, 1)) ?></span>
        <?= htmlspecialchars($ho_ten) ?>
      </div>
    </header>

    <div class="content">
      <section class="welcome">
        <div class="welcome-copy">
          <div class="welcome-tag">IELTS Pathway · Khu vực giảng viên</div>
          <h1>Xin chào, <?= htmlspecialchars($ho_ten) ?> 👋</h1>
          <p>Quản lý học viên, theo dõi tiến độ và tổ chức kỳ thi tại đây.</p>
        </div>
        <a class="primary-button" href="teacher/sessions.php">＋ Tạo kỳ thi</a>
      </section>

      <section class="stats">
        <article class="stat-card">
          <div class="stat-icon icon-blue">♙</div>
          <div><div class="stat-label">Tổng số sinh viên</div><div class="stat-number"><div class="stat-number"><?= $studentCount ?></div></div></div>
        </article>
        <article class="stat-card">
          <div class="stat-icon icon-orange">◷</div>
          <div><div class="stat-label">Bài đang chờ chấm</div><div class="stat-number">—</div></div>
        </article>
        <article class="stat-card">
          <div class="stat-icon icon-blue">▤</div>
          <div>
            <div class="stat-label">Bài đã nộp</div>
            <div class="stat-number"></div>
          </div>
        </article>
        <article class="stat-card">
          <div class="stat-icon icon-green">▤</div>
          <div><div class="stat-label">Kỳ thi đang mở</div><div class="stat-number">—</div></div>
        </article>
      </section>

      <div class="columns">
        <section class="panel">
          <div class="panel-heading">
            <h2>Sinh viên gần đây</h2>
            <a class="text-link" href="teacher/students.php">Xem danh sách →</a>
          </div>
          <div class="table-wrap">
            <table>
              <thead><tr><th>Họ tên</th><th>Tên đăng nhập</th><th>Ngày tạo tài khoản</th></tr></thead>
              <tbody>
                <?php if ($studentResult && $studentResult->num_rows > 0): ?>
                  <?php while ($student = $studentResult->fetch_assoc()): ?>
                    <tr>
                      <td><?= htmlspecialchars($student['ho_ten']) ?></td>
                      <td><?= htmlspecialchars($student['username']) ?></td>
                      <td><?= htmlspecialchars($student['created_at']) ?></td>
                    </tr>
                  <?php endwhile; ?>
                <?php else: ?>
                  <tr>
                    <td colspan="3" class="empty">Chưa có tài khoản sinh viên.</td>
                  </tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </section>

        <section class="panel">
          <div class="panel-heading"><h2>Thao tác nhanh</h2></div>
          <div class="quick-actions">
            <a class="action-card" href="teacher/students.php">
              <span class="action-icon">♙</span><span><strong>Quản lý sinh viên</strong><small>Xem hồ sơ, khóa hoặc mở tài khoản</small></span>
            </a>
            <a class="action-card" href="teacher/exam-create.php?type=practice">
              <span class="action-icon">✎</span><span><strong>Tạo kỳ thi thử</strong><small>Tạo bài thi mô phỏng cho học viên</small></span>
            </a>
            <a class="action-card" href="teacher/exam-create.php?type=official">
              <span class="action-icon">◎</span><span><strong>Tạo kỳ thi chính thức</strong><small>Thiết lập kỳ thi và thời gian làm bài</small></span>
            </a>
            <a class="action-card" href="teacher/history.php">
              <span class="action-icon">◷</span><span><strong>Lịch sử và điểm</strong><small>Xem bài thi, luyện tập và kết quả</small></span>
            </a>
          </div>

          <a class="profile-mini" href="teacher/profile.php">
            <span class="avatar"><?= htmlspecialchars(mb_substr($ho_ten, 0, 1)) ?></span>
            <span><strong><?= htmlspecialchars($ho_ten) ?></strong><small>Hồ sơ giảng viên · Xem chi tiết</small></span>
          </a>
        </section>
      </div>
    </div>
  </main>
</div>

<?php elseif ($role === 'student'): ?>
<main class="student-empty">
  <a class="logout-button" href="logout.php">Đăng xuất</a>
</main>
<?php endif; ?>

</body>
</html>