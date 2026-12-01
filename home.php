<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$role = $_SESSION['role'] ?? '';
$fullName = $_SESSION['ho_ten'] ?? 'Giảng viên';

if (!in_array($role, ['teacher', 'student'], true)) {
    http_response_code(403);
    exit('Tài khoản không có quyền truy cập.');
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Trang chủ | IELTS Pathway</title>
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body { font-family: Arial, sans-serif; color: #26344d; background: #f5f7fb; }
    a { color: inherit; text-decoration: none; }
    .layout { min-height: 100vh; display: grid; grid-template-columns: 245px 1fr; }
    .sidebar { padding: 25px 16px; color: #dce5f5; background: #132542; }
    .logo { display: block; margin: 0 10px 35px; color: white; font-size: 20px; font-weight: 800; }
    .logo span { color: #79a0ff; }
    .nav-title { margin: 22px 10px 10px; color: #8fa1bd; font-size: 11px; font-weight: bold; text-transform: uppercase; }
    .nav a { display: block; margin: 5px 0; padding: 12px 11px; border-radius: 8px; font-size: 14px; }
    .nav a:hover, .nav a.active { color: white; background: #263b5d; }
    .sidebar-bottom { margin-top: 35px; padding-top: 18px; border-top: 1px solid #344765; }
    .sidebar-bottom a { display: block; padding: 11px; font-size: 14px; }
    .main { min-width: 0; }
    .topbar { height: 72px; display: flex; align-items: center; justify-content: space-between; padding: 0 32px; background: white; border-bottom: 1px solid #e8edf4; }
    .topbar h1 { color: #132542; font-size: 20px; }
    .user { color: #59677d; font-size: 14px; }
    .content { max-width: 1250px; margin: auto; padding: 30px 32px; }
    .welcome { display: flex; align-items: center; justify-content: space-between; gap: 20px; margin-bottom: 25px; }
    .welcome h2 { margin-bottom: 6px; color: #132542; font-size: 26px; }
    .welcome p, .muted { color: #77849a; font-size: 14px; }
    .button { display: inline-block; padding: 11px 15px; border-radius: 8px; color: white; background: #3569e8; font-size: 13px; font-weight: bold; }
    .button:hover { background: #2456d1; }
    .stats { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; margin-bottom: 22px; }
    .stat, .panel { padding: 20px; background: white; border: 1px solid #e9edf4; border-radius: 12px; }
    .stat span { color: #77849a; font-size: 13px; }
    .stat strong { display: block; margin-top: 10px; color: #132542; font-size: 26px; }
    .grid { display: grid; grid-template-columns: 1.35fr 0.85fr; gap: 18px; }
    .panel h3 { margin-bottom: 16px; color: #132542; font-size: 17px; }
    .table-wrap { overflow-x: auto; }
    table { width: 100%; border-collapse: collapse; font-size: 13px; }
    th, td { padding: 13px 10px; border-bottom: 1px solid #edf0f5; text-align: left; white-space: nowrap; }
    th { color: #748198; font-weight: 600; }
    .empty { padding: 25px 10px; color: #8994a6; text-align: center; }
    .actions { display: grid; gap: 10px; }
    .action-link { display: block; padding: 14px; border: 1px solid #e8edf5; border-radius: 9px; }
    .action-link:hover { border-color: #aabfff; background: #f8faff; }
    .action-link strong { display: block; margin-bottom: 4px; color: #263b61; font-size: 14px; }
    .action-link span { color: #78859a; font-size: 12px; }
    .profile { margin-top: 18px; }
    .profile-row { display: flex; justify-content: space-between; gap: 12px; padding: 10px 0; border-bottom: 1px solid #edf0f5; font-size: 13px; }
    .profile-row span { color: #78859a; }
    @media (max-width: 900px) {
      .layout { grid-template-columns: 200px 1fr; }
      .grid { grid-template-columns: 1fr; }
      .content { padding: 24px 20px; }
    }
    @media (max-width: 650px) {
      .layout { display: block; }
      .sidebar { padding: 15px; }
      .logo { margin: 3px 8px 14px; }
      .nav { display: flex; overflow-x: auto; gap: 5px; }
      .nav-title, .sidebar-bottom { display: none; }
      .nav a { flex: 0 0 auto; }
      .topbar { height: 60px; padding: 0 18px; }
      .stats { grid-template-columns: 1fr; }
      .welcome { align-items: flex-start; flex-direction: column; }
    }
  </style>
</head>
<body>

<?php if ($role === 'teacher'): ?>
<div class="layout">
  <aside class="sidebar">
    <a class="logo" href="home.php">IELTS<span>Pathway</span></a>

    <nav class="nav">
      <p class="nav-title">Tổng quan</p>
      <a class="active" href="home.php">Trang chủ</a>

      <p class="nav-title">Quản lý học viên</p>
      <a href="teacher/students.php">Danh sách sinh viên</a>
      <a href="teacher/history.php">Lịch sử thi và luyện tập</a>
      <a href="teacher/results.php">Điểm và kết quả</a>

      <p class="nav-title">Kỳ thi</p>
      <a href="teacher/exams.php?type=practice">Kỳ thi thử</a>
      <a href="teacher/exams.php?type=official">Kỳ thi chính thức</a>
    </nav>

    <div class="sidebar-bottom">
      <a href="teacher/profile.php">Hồ sơ giảng viên</a>
      <a href="logout.php">Đăng xuất</a>
    </div>
  </aside>

  <main class="main">
    <header class="topbar">
      <h1>Khu vực giảng viên</h1>
      <div class="user">Xin chào, <?= htmlspecialchars($fullName) ?></div>
    </header>

    <div class="content">
      <section class="welcome">
        <div>
          <h2>Tổng quan</h2>
          <p>Quản lý sinh viên, theo dõi kết quả và tổ chức kỳ thi.</p>
        </div>
        <a class="button" href="teacher/exam-create.php">+ Tạo kỳ thi</a>
      </section>

      <section class="stats">
        <div class="stat"><span>Tổng số sinh viên</span><strong>—</strong></div>
        <div class="stat"><span>Bài thi chờ chấm</span><strong>—</strong></div>
        <div class="stat"><span>Kỳ thi đang mở</span><strong>—</strong></div>
      </section>

      <div class="grid">
        <section class="panel">
          <h3>Sinh viên gần đây</h3>
          <div class="table-wrap">
            <table>
              <thead>
                <tr><th>Họ tên</th><th>Tên đăng nhập</th><th>Trạng thái</th><th></th></tr>
              </thead>
              <tbody>
                <tr><td colspan="4" class="empty">Danh sách sinh viên sẽ hiển thị tại đây.</td></tr>
              </tbody>
            </table>
          </div>
          <p class="muted" style="margin-top:14px">
            <a href="teacher/students.php">Mở danh sách sinh viên →</a>
          </p>
        </section>

        <section class="panel">
          <h3>Thao tác nhanh</h3>
          <div class="actions">
            <a class="action-link" href="teacher/students.php">
              <strong>Quản lý sinh viên</strong><span>Xem hồ sơ, khóa hoặc mở tài khoản</span>
            </a>
            <a class="action-link" href="teacher/exams.php?type=practice">
              <strong>Tạo kỳ thi thử</strong><span>Tạo bài thi mô phỏng cho sinh viên</span>
            </a>
            <a class="action-link" href="teacher/exams.php?type=official">
              <strong>Tạo kỳ thi chính thức</strong><span>Thiết lập kỳ thi và thời gian làm bài</span>
            </a>
            <a class="action-link" href="teacher/history.php">
              <strong>Xem lịch sử và điểm</strong><span>Theo dõi các lần thi, luyện tập và kết quả</span>
            </a>
          </div>

          <div class="profile panel">
            <h3>Hồ sơ giảng viên</h3>
            <div class="profile-row"><span>Họ tên</span><strong><?= htmlspecialchars($fullName) ?></strong></div>
            <div class="profile-row"><span>Vai trò</span><strong>Giảng viên</strong></div>
            <p class="muted" style="margin-top:13px">
              <a href="teacher/profile.php">Xem hồ sơ đầy đủ →</a>
            </p>
          </div>
        </section>
      </div>
    </div>
  </main>
</div>

<?php elseif ($role === 'student'): ?>
<main><a href="logout.php">Đăng xuất</a></main>
<?php endif; ?>

</body>
</html>