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

$teacherId = (int) $_SESSION['user_id'];
$teacher = null;
$errors = [];
$_SESSION['profile_token'] ??= bin2hex(random_bytes(32));
$success = $_SESSION['profile_success'] ?? '';
unset($_SESSION['profile_success']);

try {
    $stmt = $con->prepare("SELECT ho_ten, username, created_at, password
                           FROM users WHERE id = ? AND role = 'teacher'");
    $stmt->bind_param('i', $teacherId);
    $stmt->execute();
    $teacher = $stmt->get_result()->fetch_assoc();

    if ($teacher && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST['token'] ?? '';
        $current = is_string($_POST['current_password'] ?? null) ? $_POST['current_password'] : '';
        $new = is_string($_POST['new_password'] ?? null) ? $_POST['new_password'] : '';
        $confirm = is_string($_POST['confirm_password'] ?? null) ? $_POST['confirm_password'] : '';

        if (!is_string($token) || !hash_equals($_SESSION['profile_token'], $token)) {
            $errors['form'] = 'Phiên gửi biểu mẫu đã hết hạn. Vui lòng nhập lại.';
        }
        if ($current === '' || str_contains($current, "\0") || !password_verify($current, $teacher['password'])) {
            $errors['current_password'] = 'Mật khẩu hiện tại chưa đúng.';
        }
        if (mb_strlen($new, 'UTF-8') < 8 || strlen($new) > 72 || str_contains($new, "\0")) {
            $errors['new_password'] = 'Dùng ít nhất 8 ký tự và tối đa 72 byte.';
        } elseif (!isset($errors['form']) && !isset($errors['current_password'])
            && password_verify($new, $teacher['password'])) {
            $errors['new_password'] = 'Mật khẩu mới phải khác mật khẩu hiện tại.';
        }
        if ($new !== $confirm || $confirm === '') {
            $errors['confirm_password'] = 'Mật khẩu xác nhận chưa khớp.';
        }

        if (!$errors) {
            $hash = password_hash($new, PASSWORD_DEFAULT);
            $stmt = $con->prepare("UPDATE users SET password = ?
                                  WHERE id = ? AND role = 'teacher' AND BINARY password = ?");
            $stmt->bind_param('sis', $hash, $teacherId, $teacher['password']);
            $stmt->execute();
            if ($stmt->affected_rows === 1) {
                session_regenerate_id(true);
                unset($_SESSION['profile_token']);
                $_SESSION['profile_success'] = 'Đã đổi mật khẩu.';
                header('Location: profile.php', true, 303);
                exit;
            }
            $errors['form'] = 'Mật khẩu đã thay đổi ở lần gửi khác. Vui lòng thử lại.';
        }
    }
} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    $errors['form'] = $teacher ? 'Chưa đổi được mật khẩu.' : 'Chưa tải được hồ sơ.';
}

$initial = $teacher ? mb_strtoupper(mb_substr(trim($teacher['ho_ten']), 0, 1, 'UTF-8'), 'UTF-8') : '';
$created = $teacher ? strtotime($teacher['created_at'] ?? '') : false;
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Hồ sơ giảng viên | IELTS Pathway</title>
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



.sidebar-bottom a.active { color:white; background:linear-gradient(110deg,#526df5,#8559e8); }
h1 { margin:0 0 18px; color:#142544; font-size:25px; }
.card { padding:24px; margin-bottom:17px; border:1px solid #e8edf5; border-radius:15px; background:white; box-shadow:0 6px 20px #25375a08; }
.identity { display:flex; align-items:center; gap:16px; }
.avatar { flex:0 0 58px; display:grid; place-items:center; height:58px; border-radius:15px; color:#fff; background:linear-gradient(110deg,#526df5,#8559e8); font-size:24px; font-weight:700; }
.name { margin:0 0 5px; color:#142544; font-size:21px; overflow-wrap:anywhere; }
.account { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:12px; margin:22px 0 0; }
.account div { padding:13px; background:#f5f7fc; border-radius:9px; }
dt { font-size:12px; color:#596980; margin-bottom:7px; }
dd { margin:0; font-size:14px; font-weight:bold; overflow-wrap:anywhere; }
summary { color:#142544; font-weight:700; cursor:pointer; }
details[open] summary { margin-bottom:15px; }
form { max-width:440px; }
label { display:block; margin:13px 0 6px; font-size:13px; font-weight:700; }
input { box-sizing:border-box; width:100%; padding:11px; color:#26344d; background:white; border:1px solid #dbe2ee; border-radius:8px; font:inherit; }
input[aria-invalid=true] { border-color:#af3450; }
:focus-visible { outline:2px solid #526df5; outline-offset:2px; }
.btn { margin-top:16px; padding:11px 15px; border:0; border-radius:9px; color:white; background:linear-gradient(110deg,#526df5,#8559e8); font:700 13px Arial,sans-serif; cursor:pointer; transition:.2s; }
.btn:hover { transform:translateY(-2px); box-shadow:0 6px 16px #526df540; }
.field-error { color:#a42a44; margin:5px 0 0; font-size:13px; }
.message { padding:12px; border-radius:9px; background:#ffebef; color:#a42a44; font-size:14px; }
.success { background:#e2f8ef; color:#136b4a; }
@keyframes fadeUp { from {opacity:0;transform:translateY(12px)} to {opacity:1;transform:translateY(0)} }
@media(max-width:900px) { .layout {grid-template-columns:215px 1fr} .content {padding:20px} }
@media(max-width:690px) { .layout {display:block} .sidebar {position:static;height:auto} .nav,.sidebar-bottom {display:flex;overflow:auto} .nav-label {display:none} .nav a,.sidebar-bottom a {flex:none} .topbar {padding:0 20px} }
@media(max-width:480px) { .account {grid-template-columns:1fr} .card {padding:17px} }
@media(prefers-reduced-motion:reduce) { *,*::before,*::after {animation:none!important;transition:none!important} }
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
      <a href="sessions.php"><span>◷</span>Kỳ thi chính thức</a>
    </nav>
    <div class="sidebar-bottom">
      <a class="active" aria-current="page" href="profile.php">⚙ &nbsp; Hồ sơ giảng viên</a>
      <a href="../logout.php">⇥ &nbsp; Đăng xuất</a>
    </div>
  </aside>

  <main class="main">
    <header class="topbar">
      <strong>Hồ sơ giảng viên</strong>
      <span class="user"><?= h($_SESSION['ho_ten'] ?? 'Giảng viên') ?></span>
    </header>



    <div class="content">
      <h1>Hồ sơ của tôi</h1>
      <?php if ($success): ?><p class="message success" role="status"><?= h($success) ?></p><?php endif; ?>
      <?php if (isset($errors['form'])): ?><p class="message" role="alert"><?= h($errors['form']) ?></p><?php endif; ?>
      <?php if ($teacher): ?>
        <section class="card" aria-labelledby="teacher-name">
          <div class="identity">
            <div class="avatar" aria-hidden="true"><?= h($initial ?: 'GV') ?></div>
            <h2 class="name" id="teacher-name"><?= h($teacher['ho_ten']) ?></h2>
          </div>
          <dl class="account">
            <div><dt>Tên đăng nhập</dt><dd><?= h($teacher['username']) ?></dd></div>
            <div><dt>Vai trò</dt><dd>Giảng viên</dd></div>
            <div><dt>Ngày tạo tài khoản</dt><dd><?= $created === false ? 'Chưa có dữ liệu' : date('d/m/Y', $created) ?></dd></div>
          </dl>
        </section>

        <details class="card" <?= $errors ? 'open' : '' ?>>
          <summary>Đổi mật khẩu</summary>
          <form method="post" action="profile.php">
            <input type="hidden" name="token" value="<?= h($_SESSION['profile_token']) ?>">
            <?php
            $fields = [
                'current_password' => ['Mật khẩu hiện tại', 'current-password'],
                'new_password' => ['Mật khẩu mới', 'new-password'],
                'confirm_password' => ['Xác nhận mật khẩu mới', 'new-password']
            ];
            foreach ($fields as $key => [$label, $autocomplete]):
            ?>
              <label for="<?= $key ?>"><?= h($label) ?></label>
              <input id="<?= $key ?>" name="<?= $key ?>" type="password" autocomplete="<?= $autocomplete ?>"
                     <?= $key !== 'current_password' ? 'minlength="8"' : '' ?>
                     <?= isset($errors[$key]) ? 'aria-invalid="true" aria-describedby="'.$key.'_error"' : '' ?> required>
              <?php if (isset($errors[$key])): ?>
                <p class="field-error" id="<?= $key ?>_error"><?= h($errors[$key]) ?></p>
              <?php endif; ?>
            <?php endforeach; ?>
            <button class="btn" type="submit">Lưu mật khẩu</button>
          </form>
        </details>
      <?php elseif (!isset($errors['form'])): ?>
        <p class="message" role="alert">Không tìm thấy tài khoản giảng viên. Vui lòng đăng xuất và đăng nhập lại.</p>
      <?php endif; ?>
    </div>
  </main>
</div>
</body>
</html>
