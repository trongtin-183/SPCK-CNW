<?php
session_start();
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'teacher') {
    header('Location: ../login.php');
    exit;
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require_once __DIR__ . '/../database.php';

function h($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$timezone = new DateTimeZone('Asia/Ho_Chi_Minh');
$now = new DateTimeImmutable('now', $timezone);
// Thời lượng mô phỏng tính theo phút. Dùng cùng cấu hình khi viết phần làm bài.
$sectionMinutes = ['listening' => 40, 'reading' => 40, 'writing' => 60, 'speaking' => 15];
$duration = array_sum($sectionMinutes);
$_SESSION['session_create_token'] ??= bin2hex(random_bytes(32));
$success = $_SESSION['session_create_success'] ?? '';
$cancelError = $_SESSION['session_cancel_error'] ?? '';
unset($_SESSION['session_create_success'], $_SESSION['session_cancel_error']);

$sessions = [];
$listError = '';
$errors = [];
$title = $startInput = $capacityInput = '';
$showForm = isset($_GET['create']);

// Xóa trên giao diện bằng cách hủy ca để giữ lịch sử đăng ký.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel_session') {
    $token = $_POST['token'] ?? '';
    $sessionId = filter_var($_POST['session_id'] ?? null, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1]
    ]);

    if (!is_string($token) || !hash_equals($_SESSION['session_create_token'], $token)) {
        $_SESSION['session_cancel_error'] = 'Phiên gửi đã hết hạn. Vui lòng thử lại.';
    } elseif (!$sessionId) {
        $_SESSION['session_cancel_error'] = 'Mã ca thi không hợp lệ.';
    } else {
        try {
            $currentTime = (new DateTimeImmutable('now', $timezone))->format('Y-m-d H:i:s');
            $stmt = $con->prepare(
                "UPDATE exam_sessions
                 SET status = 'cancelled'
                 WHERE id = ? AND status = 'scheduled' AND started_at > ?"
            );
            $stmt->bind_param('is', $sessionId, $currentTime);
            $stmt->execute();

            if ($stmt->affected_rows === 1) {
                $_SESSION['session_create_success'] = 'Đã hủy ca thi. Thí sinh đã đăng ký sẽ thấy thông báo trong Kỳ thi của tôi.';
            } else {
                $_SESSION['session_cancel_error'] = 'Ca thi không còn có thể hủy. Chỉ hủy được ca đã lên lịch và chưa đến giờ mở.';
            }
        } catch (mysqli_sql_exception $e) {
            error_log($e->getMessage());
            $_SESSION['session_cancel_error'] = 'Chưa hủy được ca thi. Vui lòng thử lại.';
        }
    }

    header('Location: sessions.php#official', true, 303);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $showForm = true;
    $title = is_string($_POST['title'] ?? null) ? trim($_POST['title']) : '';
    $startInput = is_string($_POST['started_at'] ?? null) ? $_POST['started_at'] : '';
    $capacityInput = is_string($_POST['capacity'] ?? null) ? $_POST['capacity'] : '';
    $token = $_POST['token'] ?? '';
    $start = preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/D', $startInput)
        ? DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $startInput, $timezone)
        : false;
    $capacity = filter_var($capacityInput, FILTER_VALIDATE_INT, ['options' => [
        'min_range' => 1, 'max_range' => 2147483647
    ]]);

    if (!is_string($token) || !hash_equals($_SESSION['session_create_token'], $token)) {
        $errors[] = 'Phiên gửi đã hết hạn. Hãy lưu lại từ biểu mẫu này.';
    }
    if ($title === '' || mb_strlen($title, 'UTF-8') > 150) {
        $errors[] = 'Tên ca thi cần từ 1 đến 150 ký tự.';
    }
    if (!$start || $start->format('Y-m-d\TH:i') !== $startInput
        || (int) $start->format('Y') < 1000 || (int) $start->format('Y') > 9999) {
        $errors[] = 'Vui lòng chọn giờ mở ca hợp lệ.';
    }
    if ($capacity === false) {
        $errors[] = 'Số thí sinh tối đa phải là một số nguyên dương hợp lệ.';
    }

    if (!$errors) {
        $startAt = $start->format('Y-m-d H:i:s');
        $entryDeadlineAt = $start->modify('+10 minutes')->format('Y-m-d H:i:s');
        $endAt = $start->modify("+$duration minutes")->format('Y-m-d H:i:s');

        try {
            $stmt = $con->prepare(
                "INSERT INTO exam_sessions (title, started_at, entry_deadline_at, ended_at, capacity, status)
                 VALUES (?, ?, ?, ?, ?, 'scheduled')"
            );
            $stmt->bind_param('ssssi', $title, $startAt, $entryDeadlineAt, $endAt, $capacity);
            $stmt->execute();
            unset($_SESSION['session_create_token']);
            $_SESSION['session_create_success'] = 'Đã tạo ca thi.';
            header('Location: sessions.php', true, 303);
            exit;
        } catch (mysqli_sql_exception $e) {
            error_log($e->getMessage());
            $errors[] = 'Chưa tạo được ca thi. Hãy kiểm tra cấu trúc bảng exam_sessions trong nhật ký PHP.';
        }
    }
}

try {
    $result = $con->query("SELECT id, title, started_at, entry_deadline_at, ended_at, capacity, status
                           FROM exam_sessions ORDER BY started_at DESC, id DESC");
    while ($row = $result->fetch_assoc()) {
        $sessions[] = $row;
    }
} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    $listError = 'Chưa tải được danh sách ca thi.';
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


.heading,.form-actions { display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin-bottom:18px; }
h1 { margin:0; color:#142544; font-size:25px; }
h2 { margin:0 0 15px; color:#142544; font-size:17px; }
.panel { padding:20px; border:1px solid #e8edf5; border-radius:14px; background:white; margin-bottom:16px; box-shadow:0 6px 20px #25375a08; }
.btn { display:inline-block; padding:11px 15px; border:0; border-radius:9px; color:white; background:linear-gradient(110deg,#526df5,#8559e8); font:700 13px Arial,sans-serif; cursor:pointer; transition:.2s; }
.btn:hover { transform:translateY(-2px); box-shadow:0 6px 16px #526df540; }
.secondary { color:#4255b8; background:#edf0ff; }
.form-fields { display:grid; grid-template-columns:2fr 1.2fr 1fr; gap:12px; }
label { display:grid; gap:7px; color:#344563; font-size:13px; font-weight:700; }
input { width:100%; min-width:0; padding:10px; border:1px solid #dfe5f0; border-radius:8px; color:#26344d; background:white; font:inherit; }
:focus-visible { outline:2px solid #526df5; outline-offset:2px; }
.form-actions { margin:16px 0 0; justify-content:flex-end; }
.table-wrap { overflow-x:auto; }
table { width:100%; border-collapse:collapse; font-size:13px; }
th,td { padding:14px 12px; border-bottom:1px solid #edf0f6; text-align:left; }
th { color:#546783; background:#f5f7fc; white-space:nowrap; }
td:first-child { min-width:155px; overflow-wrap:anywhere; }
td:not(:first-child) { white-space:nowrap; }
tbody tr:hover { background:#f8faff; }
.badge { display:inline-block; border-radius:30px; padding:6px 9px; color:#4b5872; background:#eef1f6; font-size:11px; font-weight:700; }
.scheduled { color:#875400; background:#fff4d9; }
.active { color:#136c4b; background:#e4f8ee; }
.cancelled { color:#9c2d46; background:#fde9ee; }
.cancel-form { margin:0; }
.cancel-btn { background:#fde9ee; color:#9c2d46; }
.notice { padding:12px; border-radius:9px; background:#e4f8ee; color:#136c4b; font-size:13px; }
.error { background:#fde9ee; color:#9c2d46; }
.empty { color:#5c6b83; padding:18px 12px; }
@keyframes fadeUp { from { opacity:0; transform:translateY(12px); } to { opacity:1; transform:translateY(0); } }
@media(max-width:900px) { .layout { grid-template-columns:215px 1fr; } .content { padding:20px; } .form-fields { grid-template-columns:1fr; } }
@media(max-width:690px) { .layout { display:block; } .sidebar { position:static; height:auto; } .nav,.sidebar-bottom { display:flex; overflow:auto; } .nav-label { display:none; } .nav a,.sidebar-bottom a { flex:none; } .topbar { padding:0 20px; } }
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
      <a href="questions.php"><span>☷</span>Ngân hàng câu hỏi</a>
      <a href="exams.php"><span>▦</span>Ngân hàng đề thi</a>
      <a class="active" aria-current="page" href="sessions.php"><span>◷</span>Kỳ thi chính thức</a>
    </nav>
    <div class="sidebar-bottom">
      <a href="profile.php">⚙ &nbsp; Hồ sơ giảng viên</a>
      <a href="../logout.php">⇥ &nbsp; Đăng xuất</a>
    </div>
  </aside>

  <main class="main">
    <header class="topbar">
      <strong>Quản lý ca thi</strong>
      <span class="user"><?= h($_SESSION['ho_ten'] ?? 'Giảng viên') ?></span>
    </header>


    <div class="content">
      <div class="heading">
        <h1>Danh sách ca thi</h1>
        <?php if (!$showForm): ?>
          <a class="btn" href="?create=1#tao-ca">＋ Tạo ca thi</a>
        <?php endif; ?>
      </div>

      <?php if ($success): ?>
        <p class="notice" role="status"><?= h($success) ?></p>
      <?php endif; ?>

      <?php if ($cancelError): ?>
        <p class="notice error" role="alert"><?= h($cancelError) ?></p>
      <?php endif; ?>

      <?php if ($showForm): ?>
      <section class="panel" id="tao-ca">
        <h2>Tạo ca thi</h2>
        <?php if ($errors): ?>
          <ul class="notice error" role="alert">
            <?php foreach ($errors as $error): ?><li><?= h($error) ?></li><?php endforeach; ?>
          </ul>
        <?php endif; ?>
        <form method="post" action="sessions.php#tao-ca">
          <input type="hidden" name="token" value="<?= h($_SESSION['session_create_token']) ?>">
          <div class="form-fields">
            <label>Tên ca thi <input name="title" maxlength="150" value="<?= h($title) ?>" required></label>
            <label>Giờ mở ca (Việt Nam) <input type="datetime-local" name="started_at" value="<?= h($startInput) ?>" required></label>
            <label>Số thí sinh tối đa <input type="number" name="capacity" min="1" max="2147483647" value="<?= h($capacityInput) ?>" required></label>
          </div>
          <div class="form-actions">
            <a class="btn secondary" href="sessions.php">Hủy</a>
            <button class="btn" type="submit">Lưu ca thi</button>
          </div>
        </form>
      </section>
      <?php endif; ?>

      <section class="panel" id="official" aria-label="Ca thi chính thức">
        <?php if ($listError): ?>
          <p class="notice error" role="alert"><?= h($listError) ?></p>
        <?php else: ?>
        <div class="table-wrap">
          <table>
            <thead><tr><th scope="col">Tên ca</th><th scope="col">Giờ mở</th><th scope="col">Hạn bắt đầu</th><th scope="col">Giờ kết thúc</th><th scope="col">Sức chứa</th><th scope="col">Trạng thái</th><th scope="col">Thao tác</th></tr></thead>
            <tbody>
            <?php foreach ($sessions as $item):
                $startAt = new DateTimeImmutable($item['started_at'], $timezone);
                $joinUntil = new DateTimeImmutable($item['entry_deadline_at'], $timezone);
                $endAt = new DateTimeImmutable($item['ended_at'], $timezone);
                if (in_array($item['status'], ['cancelled', 'canceled'], true)) {
                    $label = 'Đã hủy';
                    $class = 'cancelled';
                } elseif ($now < $startAt) {
                    $label = 'Chưa đến giờ';
                    $class = 'scheduled';
                } elseif ($now >= $endAt) {
                    $label = 'Đã kết thúc';
                    $class = '';
                } elseif ($now >= $joinUntil) {
                    $label = 'Đang thi · Hết hạn vào';
                    $class = 'active';
                } else {
                    $label = 'Đang mở vào thi';
                    $class = 'active';
                }
            ?>
              <tr>
                <td><strong><?= h($item['title']) ?></strong></td>
                <td><?= h($startAt->format('H:i d/m/Y')) ?></td>
                <td><?= h($joinUntil->format('H:i d/m/Y')) ?></td>
                <td><?= h($endAt->format('H:i d/m/Y')) ?></td>
                <td><?= (int) $item['capacity'] ?></td>
                <td><span class="badge <?= h($class) ?>"><?= h($label) ?></span></td>
                <td>
                  <?php if ($item['status'] === 'scheduled' && $now < $startAt): ?>
                    <form class="cancel-form" method="post" action="sessions.php#official"
                          onsubmit="return confirm('Hủy ca thi này? Thí sinh đã đăng ký sẽ thấy thông báo trong Kỳ thi của tôi.')">
                      <input type="hidden" name="action" value="cancel_session">
                      <input type="hidden" name="token" value="<?= h($_SESSION['session_create_token']) ?>">
                      <input type="hidden" name="session_id" value="<?= (int) $item['id'] ?>">
                      <button type="submit" class="btn cancel-btn">Xóa ca thi</button>
                    </form>
                  <?php else: ?>
                    —
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
            <?php if (!$sessions): ?><tr><td colspan="7" class="empty">Chưa có ca thi nào.</td></tr><?php endif; ?>
            </tbody>
          </table>
        </div>
        <?php endif; ?>
      </section>
    </div>
  </main>
</div>
</body>
</html>
