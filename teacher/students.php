<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header('Location: ../index.php');
    exit;
}

require_once __DIR__ . '/../database.php';

function h($value){
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function statusLabel($status) {
    $labels = [
        'in_progress' => 'Đang làm',
        'submitted' => 'Đã nộp',
        'pending' => 'Chờ chấm',
        'graded' => 'Đã chấm'
    ];

    return $labels[$status] ?? $status;
}

$studentId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$student = null;
$students = [];
$attempts = [];

if ($studentId) {
    $stmt = $con->prepare(
        "SELECT id, username, ho_ten, created_at
         FROM users
         WHERE id = ? AND role = 'student'"
    );
    $stmt->bind_param('i', $studentId);
    $stmt->execute();
    $student = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($student) {
        $stmt = $con->prepare(
            "SELECT a.id, a.exam_id, a.session_id, a.started_at, a.submitted_at,
                    a.status, e.title AS exam_title, es.title AS session_title,
                    (SELECT s.skill
                    FROM attempt_sections AS s
                    WHERE s.attempt_id = a.id
                      AND a.exam_id IS NULL
                      AND a.session_id IS NULL
                    ORDER BY s.skill
                    LIMIT 1) AS practice_skill,
                    CASE
                        WHEN a.exam_id IS NULL
                            AND a.session_id IS NULL
                            AND g.graded_skills = 1
                            THEN g.average_band
                        WHEN (a.exam_id IS NOT NULL OR a.session_id IS NOT NULL)
                            AND g.graded_skills = 4
                            THEN ROUND(g.average_band * 2) / 2
                        ELSE NULL
                    END AS score
            FROM attempts AS a
            LEFT JOIN exams AS e ON e.id = a.exam_id
            LEFT JOIN exam_sessions AS es ON es.id = a.session_id
            LEFT JOIN (
                SELECT attempt_id,
                        COUNT(DISTINCT skill) AS graded_skills,
                        AVG(band) AS average_band
                FROM grades
                WHERE band IS NOT NULL
                  AND skill IN ('listening', 'reading', 'writing', 'speaking')
                GROUP BY attempt_id
            ) AS g ON g.attempt_id = a.id
            WHERE a.user_id = ?
            ORDER BY a.started_at DESC"
        );
        $stmt->bind_param('i', $studentId);
        $stmt->execute();
        $result = $stmt->get_result();

        while ($row = $result->fetch_assoc()) {
            $attempts[] = $row;
        }
        $stmt->close();
    }
} else {
    $result = $con->query(
        "SELECT id, username, ho_ten, created_at
         FROM users
         WHERE role = 'student'
         ORDER BY id DESC"
    );

    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $students[] = $row;
        }
    }
}

$fullName = $_SESSION['ho_ten'] ?? 'Giảng viên';
$practiceCount = count(array_filter($attempts, function ($item) {
    return $item['exam_id'] === null && $item['session_id'] === null;
}));

$officialCount = count($attempts) - $practiceCount;
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Quản lý sinh viên | IELTS Pathway</title>
<style>
* { box-sizing: border-box; }
body { margin: 0; font-family: Arial, sans-serif; color: #26344d; background: #f5f7fc; }
a { text-decoration: none; }
.layout { min-height: 100vh; display: grid; grid-template-columns: 250px 1fr; }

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

.main { min-width: 0; }
.topbar {
  height: 70px; display: flex; align-items: center; justify-content: space-between;
  padding: 0 30px; border-bottom: 1px solid #edf0f6; background: white;
}
.topbar strong { color: #142544; font-size: 14px; }
.user { color: #68758a; font-size: 13px; }
.content { width: min(1200px, 100%); margin: auto; padding: 28px 30px 45px; animation: appear .4s ease both; }
.heading { display: flex; justify-content: space-between; align-items: center; gap: 15px; margin-bottom: 20px; }
.heading h1 { margin: 0 0 7px; color: #142544; font-size: 25px; }
.heading p { margin: 0; color: #8490a5; font-size: 13px; }
.back-link { color: #526df5; font-size: 12px; font-weight: 700; }
.back-link:hover { text-decoration: underline; }

.panel { overflow: hidden; border: 1px solid #e8edf5; border-radius: 14px; background: white; box-shadow: 0 8px 24px #25375a0a; }
.panel-head { display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 17px 19px; border-bottom: 1px solid #edf0f6; }
.panel-head h2 { margin: 0; color: #142544; font-size: 15px; }
.search { width: 240px; padding: 10px 11px; border: 1px solid #dfe4ed; border-radius: 8px; font-size: 12px; }
.search:focus { outline: 2px solid #e1e7ff; border-color: #526df5; }

.table-wrap { overflow-x: auto; }
.data-table { width: 100%; border-collapse: separate; border-spacing: 0; font-size: 13px; }
.data-table th { padding: 14px 16px; color: #76839a; background: #f8f9fd; border-bottom: 1px solid #e9edf4; font-size: 11px; text-align: left; white-space: nowrap; }
.data-table td { padding: 14px 16px; color: #3d4a61; border-bottom: 1px solid #f0f2f7; vertical-align: middle; }
.data-table tbody tr { transition: background .18s; }
.data-table tbody tr:hover { background: #f8faff; }
.data-table tbody tr:last-child td { border-bottom: 0; }
.student-name { color: #263b61; font-weight: 700; }
.muted { display: block; margin-top: 4px; color: #909bad; font-size: 11px; }
.action-link { display: inline-block; padding: 7px 10px; border-radius: 7px; color: #526df5; background: #edf0ff; font-size: 11px; font-weight: 700; transition: .18s; }
.action-link:hover { color: white; background: #526df5; transform: translateY(-1px); }
.table-empty { padding: 36px 14px !important; color: #8994a6 !important; text-align: center; }

.profile-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 13px; margin-bottom: 18px; }
.profile-item { padding: 17px; border: 1px solid #edf0f6; border-radius: 11px; background: white; }
.profile-item small { color: #8490a5; font-size: 11px; }
.profile-item strong { display: block; margin-top: 7px; color: #263b61; font-size: 14px; }
.badge { display: inline-block; padding: 5px 9px; border-radius: 30px; color: #68758a; background: #eef1f6; font-size: 10px; font-weight: 700; }
.badge.submitted { color: #9a6800; background: #fff4d9; }
.badge.grading { color: #9258c9; background: #f2eaff; }
.badge.graded { color: #16805b; background: #e7f7ef; }
.badge.in_progress { color: #526df5; background: #edf0ff; }

@keyframes appear { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
@media (prefers-reduced-motion: reduce) { *, *::before, *::after { animation: none !important; transition: none !important; } }
@media (max-width: 850px) {
  .layout { grid-template-columns: 215px 1fr; }
  .content { padding: 22px 18px; }
  .profile-grid { grid-template-columns: 1fr 1fr; }
}
@media (max-width: 650px) {
  .layout { display: block; }
  .sidebar { position: static; height: auto; }
  .nav { display: flex; gap: 4px; overflow-x: auto; }
  .nav-label, .sidebar-bottom { display: none; }
  .nav a { flex: 0 0 auto; }
  .nav a span { display: none; }
  .panel-head { align-items: flex-start; flex-direction: column; }
  .search { width: 100%; }
}
@media (max-width: 480px) {
  .heading { align-items: flex-start; flex-direction: column; }
  .profile-grid { grid-template-columns: 1fr; }
  .content { padding: 17px 12px; }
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
      <a class="active" href="students.php"><span>♙</span>Quản lý sinh viên</a>
      <a href="submissions.php"><span>▤</span>Luyện tập và chấm điểm</a>
      <a href="questions.php"><span>☷</span>Ngân hàng câu hỏi</a>
      <a href="exams.php"><span>▦</span>Ngân hàng đề thi</a>
      <a href="sessions.php"><span>◷</span>Kỳ thi chính thức</a>
    </nav>

    <div class="sidebar-bottom">
      <a href="profile.php">⚙ &nbsp; Hồ sơ giảng viên</a>
      <a href="../logout.php">⇥ &nbsp; Đăng xuất</a>
    </div>
  </aside>

  <main class="main">
    <header class="topbar">
      <strong><?= $student ? 'Hồ sơ sinh viên' : 'Danh sách sinh viên' ?></strong>
      <span class="user"><?= h($fullName) ?></span>
    </header>

    <div class="content">
      <?php if ($student): ?>
        <section class="heading">
          <div>
            <h1><?= h($student['ho_ten']) ?></h1>
            <p>Thông tin tài khoản và lịch sử làm bài của sinh viên.</p>
          </div>
          <a class="back-link" href="students.php">← Trở về danh sách</a>
        </section>

        <section class="profile-grid">
          <div class="profile-item"><small>Mã sinh viên</small><strong><?= (int) $student['id'] ?></strong></div>
          <div class="profile-item"><small>Họ và tên</small><strong><?= h($student['ho_ten']) ?></strong></div>
          <div class="profile-item"><small>Tên đăng nhập</small><strong><?= h($student['username']) ?></strong></div>
          <div class="profile-item"><small>Ngày tạo tài khoản</small><strong><?= h($student['created_at']) ?></strong></div>
          <div class="profile-item"><small>Số kỳ thi đã dự</small><strong><?= $officialCount ?></strong></div>
          <div class="profile-item"><small>Tổng lượt làm luyện tập</small><strong><?= $practiceCount ?></strong></div>
        </section>

        <section class="panel">
          <div class="panel-head"><h2>Lịch sử thi và luyện tập</h2></div>
          <div class="table-wrap">
            <table class="data-table">
              <thead>
                <tr><th>Loại bài</th><th>Tên đề/bài</th><th>Bắt đầu</th><th>Nộp bài</th><th>Trạng thái</th><th>Band</th></tr>
              </thead>
              <tbody>
              <?php if ($attempts): ?>
                <?php foreach ($attempts as $attempt): ?>
                  <?php
                    $isPractice = $attempt['exam_id'] === null && $attempt['session_id'] === null;
                    $displayStatus = $attempt['status'];
                    if (
                        $isPractice
                        && $attempt['submitted_at'] !== null
                        && $attempt['score'] !== null
                        && in_array($displayStatus, ['pending', 'submitted', 'grading'], true)
                    ) {
                        $displayStatus = 'graded';
                    }

                    $statusClass = in_array(
                        $displayStatus,
                        ['submitted', 'grading', 'graded', 'in_progress'],
                        true
                    ) ? $displayStatus : '';
                  ?>
                  <tr>
                    <td><?= $isPractice ? 'Luyện tập' : 'Thi chính thức' ?></td>
                    <td class="student-name"><?php if ($isPractice): ?>
                      <?= h(ucfirst($attempt['practice_skill'] ?? 'Bài luyện tập')) ?>
                      <?php else: ?>
                        <?= h(($attempt['session_title'] ?? 'Ca thi') . ' - ' . ($attempt['exam_title'] ?? 'Đề thi')) ?>
                      <?php endif; ?>
                    </td>
                    <td><?= h($attempt['started_at']) ?></td>
                    <td><?= h($attempt['submitted_at'] ?? '—') ?></td>
                    <td><span class="badge <?= h($statusClass) ?>"><?= h(statusLabel($displayStatus)) ?></span></td>
                    <td><?= $attempt['score'] !== null ? h(number_format((float) $attempt['score'], 1)) : 'Chưa có' ?></td>
                  </tr>
                <?php endforeach; ?>
              <?php else: ?>
                <tr><td colspan="6" class="table-empty">Sinh viên chưa có lượt làm bài nào.</td></tr>
              <?php endif; ?>
              </tbody>
            </table>
          </div>
        </section>

      <?php elseif ($studentId): ?>
        <section class="heading">
          <div><h1>Không tìm thấy sinh viên</h1><p>Tài khoản có thể không tồn tại hoặc không phải tài khoản sinh viên.</p></div>
          <a class="back-link" href="students.php">← Trở về danh sách</a>
        </section>

      <?php else: ?>
        <section class="heading">
          <div>
            <h1>Quản lý sinh viên</h1>
            <p>Xem danh sách tài khoản và mở hồ sơ, lịch sử làm bài của từng sinh viên.</p>
          </div>
        </section>

        <section class="panel">
          <div class="panel-head">
            <h2>Danh sách sinh viên (<?= count($students) ?>)</h2>
            <input class="search" id="searchInput" type="search" placeholder="Tìm theo tên hoặc username...">
          </div>
          <div class="table-wrap">
            <table class="data-table" id="studentsTable">
              <thead>
                <tr><th>Mã</th><th>Họ và tên</th><th>Tên đăng nhập</th><th>Ngày tạo tài khoản</th><th>Hồ sơ</th></tr>
              </thead>
              <tbody>
              <?php if ($students): ?>
                <?php foreach ($students as $item): ?>
                  <tr>
                    <td><?= (int) $item['id'] ?></td>
                    <td class="student-name"><?= h($item['ho_ten']) ?></td>
                    <td><?= h($item['username']) ?></td>
                    <td><?= h($item['created_at']) ?></td>
                    <td><a class="action-link" href="students.php?id=<?= (int) $item['id'] ?>">Xem hồ sơ</a></td>
                  </tr>
                <?php endforeach; ?>
              <?php else: ?>
                <tr><td colspan="5" class="table-empty">Chưa có tài khoản sinh viên.</td></tr>
              <?php endif; ?>
              </tbody>
            </table>
          </div>
        </section>
      <?php endif; ?>
    </div>
  </main>
</div>

<script>
const searchInput = document.getElementById('searchInput');

if (searchInput) {
  searchInput.addEventListener('input', function () {
    const keyword = this.value.toLowerCase();

    document.querySelectorAll('#studentsTable tbody tr').forEach(row => {
      row.style.display = row.innerText.toLowerCase().includes(keyword) ? '' : 'none';
    });
  });
}
</script>
</body>
</html>