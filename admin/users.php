<?php
session_start();
require_once __DIR__ . '/../database.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../index.php');
    exit;
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

function h($value){
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function fieldText($value): string {
    return is_string($value) ? trim($value) : '';
}

$roles = [
    'student' => 'Thí sinh',
    'teacher' => 'Giảng viên'
];

$users = [];
$profile = null;
$errors = [];
$loadError = '';

$keyword = fieldText($_GET['q'] ?? '');
$selectedRole = fieldText($_GET['role'] ?? '');

if (!isset($roles[$selectedRole])) {
    $selectedRole = '';
}

// Khi gửi form đổi mật khẩu, lấy ID từ chính form đó.
$selectedId = filter_var(
    isset($_POST['btn-change-password']) ? ($_POST['user_id'] ?? null) : ($_GET['user_id'] ?? null),
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

// Thông báo và mã bảo vệ biểu mẫu
$success = $_SESSION['admin_user_success'] ?? '';
unset($_SESSION['admin_user_success']);


// Truy vấn và xử lý tài khoản
try {
    // Lấy hồ sơ thí sinh hoặc giảng viên được chọn.
    if ($selectedId) {
        $stmt = $con->prepare(
            "SELECT id, username, password, ho_ten, role, created_at
             FROM users
             WHERE id = ? AND role IN ('student', 'teacher')"
        );
        $stmt->bind_param('i', $selectedId);
        $stmt->execute();

        $profile = $stmt->get_result()->fetch_assoc();

        if (!$profile) {
            $errors[] = 'Không tìm thấy tài khoản được chọn.';
        }
    }

    // Xử lý đổi mật khẩu.
    if (isset($_POST['btn-change-password'])) {
        if (!$profile && !$errors) {
            $errors[] = 'Vui lòng chọn tài khoản cần đổi mật khẩu.';
        }
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $confirmPassword = is_string($_POST['confirm_password'] ?? null) ? $_POST['confirm_password'] : '';

        if (strlen($password) < 8) {
            $errors[] = 'Mật khẩu cần ít nhất 8 ký tự.';
        }

        if ($password !== $confirmPassword) {
            $errors[] = 'Mật khẩu xác nhận chưa khớp.';
        }

        if (!$errors) {
            if (password_verify($password, $profile['password'])) {
                $errors[] = 'Mật khẩu mới phải khác mật khẩu hiện tại.';
            } else {
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                $oldHash = $profile['password'];

                // Điều kiện password giúp phát hiện thay đổi đồng thời.
                $stmt = $con->prepare(
                    "UPDATE users
                     SET password = ?
                     WHERE id = ?
                       AND role IN ('student', 'teacher')
                       AND password = ?"
                );
                $stmt->bind_param(
                    'sis',
                    $hashedPassword,
                    $selectedId,
                    $oldHash
                );
                $stmt->execute();

                if ($stmt->affected_rows === 1) {
                    $_SESSION['admin_user_success'] =
                        'Đã đổi mật khẩu cho tài khoản '
                        . $profile['username'] . '.';

                    header(
                        'Location: users.php?user_id=' . $selectedId . '#profile',
                        true,
                        303
                    );
                    exit;
                }
                // Nếu không có hàng nào bị ảnh hưởng, nghĩa là mật khẩu đã thay đổi từ nơi khác.
                $errors[] = 'Tài khoản vừa có thay đổi. Hãy tải lại trang và thử lại.';
            }
        }
    }

    // Lấy danh sách tài khoản theo từ khóa và vai trò.
    $stmt = $con->prepare(
        "SELECT id, username, password, ho_ten, role, created_at
         FROM users
         WHERE role IN ('student', 'teacher')
           AND (? = '' OR role = ?)
           AND (? = '' OR LOCATE(?, ho_ten) > 0 OR LOCATE(?, username) > 0
           )
         ORDER BY created_at DESC, id DESC"
    );

    $stmt->bind_param(
        'sssss',
        $selectedRole,
        $selectedRole,
        $keyword,
        $keyword,
        $keyword
    );

    $stmt->execute();
    $users = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    $loadError = 'Chưa thực hiện được yêu cầu. Vui lòng kiểm tra kết nối database và thử lại.';
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Quản lý tài khoản | IELTS Pathway</title>

<style>
* { box-sizing: border-box; }
body { margin: 0; font-family: Arial, sans-serif; color: #26344d; background: #f5f7fc; }
a { text-decoration: none; }
.layout { min-height: 100vh; display: grid; grid-template-columns: 250px minmax(0, 1fr); }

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

.create-buttons { display: flex; flex-wrap: wrap; gap: 9px; margin-top: 17px; }
.create-btn {
  display: inline-flex; align-items: center; gap: 7px; padding: 10px 13px;
  border-radius: 9px; color: white; background: #526df5;
  font-size: 12px; font-weight: 700; transition: .2s;
}
.create-btn:hover { transform: translateY(-3px); box-shadow: 0 8px 18px #526df540; }
/* Danh sách tài khoản */
.panel + .panel { margin-top: 22px; }
.filters .button { min-height: 36px; padding: 8px 10px; white-space: nowrap; }
.data-table .table-title { display: block; overflow-wrap: anywhere; }
.panel { overflow: hidden; border: 1px solid #e8edf5; border-radius: 14px; background: white; box-shadow: 0 8px 24px #25375a0a; }
.panel-head {
  display: flex; align-items: center; justify-content: space-between; gap: 12px;
  padding: 17px 19px; border-bottom: 1px solid #edf0f6;
}
.panel-head h2 { margin: 0; color: #142544; font-size: 15px; }
.filters { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
input, select {
  padding: 10px 11px; border: 1px solid #dfe4ed; border-radius: 8px;
  color: #26344d; background: white; font-size: 12px;
}
.filters input { width: 215px; }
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
.table-title { color: #263b61; font-weight: 700; }
.table-subtitle { display: block; margin-top: 4px; color: #909bad; font-size: 11px; }
.table-actions a { padding: 7px 10px; border-radius: 7px; color: #526df5; background: #edf0ff; font-size: 11px; font-weight: 700; transition: .18s; }
.table-actions a:hover { color: white; background: #526df5; transform: translateY(-1px); }
.table-empty { padding: 36px 14px !important; color: #8994a6 !important; text-align: center; }
.badge { display:inline-block; padding:6px 10px; border-radius:20px; font-size:11px; white-space:nowrap; }
.badge.student { color:#316eac; background:#eaf4ff; }
.badge.teacher { color:#754db5; background:#f2ecff; }

/* Nút thao tác và hồ sơ */
.button { display:inline-flex; justify-content:center; align-items:center; min-height:40px; padding:10px 14px; border:0; border-radius:8px; color:white; background:#526df5; font-size:12px; font-weight:700; transition:.2s; }
.button:hover { transform:translateY(-2px); box-shadow:0 6px 15px #526df530; }
.button.secondary { color:#465bc4; background:#edf0ff; }
.button:disabled { cursor:not-allowed; opacity:.55; transform:none; }

.intro { margin: 0; color: #68758a; font-size: 13px; line-height: 1.6; }
.password-form input { width: 100%; }
.password-form label { display: grid; gap: 7px; font-size: 13px; font-weight: 700; }
#profile { scroll-margin-top:20px; }
.profile-grid { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:24px; margin:0; padding:24px 20px; }
dt { margin-bottom:8px; color:#748297; font-size:12px; }
dd { margin:0; color:#26344d; font-size:14px; font-weight:700; overflow-wrap:anywhere; }
.password-section { padding:22px 20px; border-top:1px solid #edf0f6; }
.password-section h2 { margin-bottom:9px; }
.password-form { max-width:650px; margin-top:20px; }
.form-grid { display:grid; grid-template-columns:1fr 1fr; gap:16px; }
.form-actions { display:flex; flex-wrap:wrap; gap:10px; margin-top:18px; }

.message { margin:0 0 18px; padding:13px 16px; border-radius:9px; font-size:13px; line-height:1.6; }
.message p { margin:3px 0; }
.message.success { color:#16664c; background:#e4f6ec; }
.message.error { color:#982d45; background:#fff0f3; }

@keyframes fadeUp { from { opacity: 0; transform: translateY(12px); } to { opacity: 1; transform: translateY(0); } }
@media (max-width: 900px) {
  .layout { grid-template-columns: 215px minmax(0, 1fr); }
  .content { padding: 22px 18px; }
  .profile-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
@media (max-width: 700px) {
  .layout { display: block; }
  .sidebar { position: static; height: auto; }
  .nav { display: flex; gap: 4px; overflow-x: auto; }
  .nav-label { display: none; }
  .nav a { flex: 0 0 auto; white-space: nowrap; }
  .nav a span { display: none; }
  .sidebar-bottom { margin-top: 8px; }
  .topbar { padding: 0 18px; }
  .panel-head { align-items: flex-start; flex-direction: column; }
  .form-grid { grid-template-columns: 1fr; }
}
@media (max-width: 480px) {
  .content { padding: 17px 12px; }
  .filters { width: 100%; }
  .filters input { width: 100%; }
  .profile-grid { grid-template-columns: 1fr; }
}
@media (prefers-reduced-motion: reduce) {
  *, *::before, *::after { animation: none !important; transition: none !important; }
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

      <p class="nav-label">Quản lý tài khoản</p>
      <a class="active" href="users.php">
        <span>☷</span>Danh sách tài khoản
      </a>
      <a href="user_create.php">
        <span>＋</span>Tạo tài khoản
      </a>
    </nav>

    <div class="sidebar-bottom">
      <a href="../logout.php">⇥ &nbsp; Đăng xuất</a>
    </div>
  </aside>

  <main class="main">
    <header class="topbar">
      <strong>Khu vực quản trị</strong>
      <span class="user">
        <?= h($_SESSION['ho_ten'] ?? 'Quản trị viên') ?>
      </span>
    </header>

    <div class="content">
      <section class="page-heading">
        <h1>Quản lý tài khoản</h1>
        <p>Tra cứu hồ sơ và đổi mật khẩu cho thí sinh, giảng viên.</p>

        <div class="create-buttons">
          <a class="create-btn" href="user_create.php">＋ Tạo tài khoản</a>
        </div>
      </section>

      <?php if ($success): ?>
        <p class="message success" role="status"><?= h($success) ?></p>
      <?php endif; ?>

      <?php if ($loadError): ?>
        <p class="message error" role="alert"><?= h($loadError) ?></p>
      <?php endif; ?>

      <?php if ($errors): ?>
        <div class="message error" role="alert">
          <?php foreach ($errors as $error): ?>
            <p><?= h($error) ?></p>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <section class="panel">
        <div class="panel-head">
          <h2>Danh sách tài khoản (<?= count($users) ?>)</h2>
          <form class="filters" method="get" action="users.php">
            <input type="search" name="q" value="<?= h($keyword) ?>"
                 placeholder="Họ tên hoặc tên đăng nhập" aria-label="Tìm tài khoản">

            <select name="role" aria-label="Vai trò">
              <option value="">Tất cả vai trò</option>
              <?php foreach ($roles as $value => $label): ?>
                <option value="<?= h($value) ?>" <?= $selectedRole === $value ? 'selected' : '' ?>>
                  <?= h($label) ?>
                </option>
              <?php endforeach; ?>
            </select>

            <button class="button" type="submit">Tìm kiếm</button>
            <a class="button secondary" href="users.php">Đặt lại</a>
          </form>
        </div>

        <div class="table-wrap">
          <table class="data-table">
            <thead>
              <tr>
                <th>Tài khoản</th>
                <th>Tên đăng nhập</th>
                <th>Vai trò</th>
                <th>Ngày tạo</th>
                <th>Thao tác</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($users as $user): ?>
                <?php
                $profileUrl = 'users.php?' . http_build_query([
                  'q' => $keyword,
                  'role' => $selectedRole,
                  'user_id' => $user['id']
                ]) . '#profile';
                ?>
                <tr>
                  <td>
                    <strong class="table-title"><?= h($user['ho_ten']) ?></strong>
                    <small class="table-subtitle">#<?= (int) $user['id'] ?></small>
                  </td>
                  <td><?= h($user['username']) ?></td>
                  <td>
                    <span class="badge <?= h($user['role']) ?>">
                      <?= h($roles[$user['role']]) ?>
                    </span>
                  </td>
                  <td>
                    <?= h(date('d/m/Y H:i', strtotime($user['created_at']))) ?>
                  </td>
                  <td class="table-actions"><a href="<?= h($profileUrl) ?>">Xem hồ sơ</a></td>
                </tr>
              <?php endforeach; ?>

              <?php if (!$users): ?>
                <tr>
                  <td colspan="5" class="table-empty">
                    <?= $loadError
                      ? 'Chưa tải được danh sách tài khoản.'
                      : 'Không tìm thấy tài khoản phù hợp.' ?>
                  </td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </section>

      <?php if ($profile): ?>
        <section class="panel" id="profile">
          <div class="panel-head">
            <h2>Hồ sơ tài khoản</h2>
            <span class="badge <?= h($profile['role']) ?>">
              <?= h($roles[$profile['role']]) ?>
            </span>
          </div>

          <dl class="profile-grid">
            <div>
              <dt>Mã tài khoản</dt>
              <dd>#<?= (int) $profile['id'] ?></dd>
            </div>
            <div>
              <dt>Họ và tên</dt>
              <dd><?= h($profile['ho_ten']) ?></dd>
            </div>
            <div>
              <dt>Tên đăng nhập</dt>
              <dd><?= h($profile['username']) ?></dd>
            </div>
            <div>
              <dt>Vai trò</dt>
              <dd><?= h($roles[$profile['role']]) ?></dd>
            </div>
            <div>
              <dt>Ngày tạo</dt>
              <dd>
                <?= h(date('d/m/Y H:i', strtotime($profile['created_at']))) ?>
              </dd>
            </div>
          </dl>

          <div class="password-section">
            <h2>Đổi mật khẩu</h2>
            <p class="intro">
              Đặt mật khẩu mới cho tài khoản
              <strong><?= h($profile['username']) ?></strong>.
            </p>

            <form class="password-form"
                action="users.php#profile" method="post">

              <input type="hidden" name="user_id"
                   value="<?= (int) $profile['id'] ?>">

              <div class="form-grid">
                <label>
                  Mật khẩu mới
                  <input type="password" name="password"
                      maxlength="72"
                      autocomplete="new-password">
                </label>

                <label>
                  Xác nhận mật khẩu mới
                  <input type="password" name="confirm_password"
                      maxlength="72"
                      autocomplete="new-password">
                </label>
              </div>

              <div class="form-actions">
                <button class="button" type="submit" name="btn-change-password" value="1" <?= $loadError ? 'disabled' : '' ?>>Lưu mật khẩu</button>

                <a class="button secondary" href="users.php">
                  Đóng hồ sơ
                </a>
              </div>
            </form>
          </div>
        </section>
      <?php endif; ?>
    </div>
  </main>
</div>
</body>
</html>