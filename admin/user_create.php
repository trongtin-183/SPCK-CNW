<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

if (($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    exit('Bạn không có quyền truy cập trang này.');
}

function h($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

function fieldText($value): string
{
    return is_string($value) ? trim($value) : '';
}

$roles = [
    'student' => 'Thí sinh',
    'teacher' => 'Giảng viên'
];

$hoTen = fieldText($_POST['ho_ten'] ?? '');
$username = fieldText($_POST['username'] ?? '');
$selectedRole = fieldText($_POST['role'] ?? 'student');

$password = is_string($_POST['password'] ?? null)
    ? $_POST['password']
    : '';

$confirmPassword = is_string($_POST['confirm_password'] ?? null)
    ? $_POST['confirm_password']
    : '';

$errors = [];
$databaseReady = false;

$_SESSION['admin_create_token'] ??= bin2hex(random_bytes(32));

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    require_once __DIR__ . '/../database.php';

    // Kiểm tra lại quyền admin trong database.
    $adminId = (int) $_SESSION['user_id'];

    $stmt = $con->prepare(
        "SELECT id FROM users WHERE id = ? AND role = 'admin'"
    );
    $stmt->bind_param('i', $adminId);
    $stmt->execute();

    if (!$stmt->get_result()->fetch_assoc()) {
        http_response_code(403);
        exit('Tài khoản hiện tại không có quyền quản trị.');
    }

    $databaseReady = true;

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST['token'] ?? '';

        if (
            !is_string($token)
            || !hash_equals($_SESSION['admin_create_token'], $token)
        ) {
            $errors['form'] = 'Phiên gửi biểu mẫu không hợp lệ. Hãy tải lại trang.';
        }

        if ($hoTen === '') {
            $errors['ho_ten'] = 'Vui lòng nhập họ và tên.';
        } elseif (mb_strlen($hoTen, 'UTF-8') > 100) {
            $errors['ho_ten'] = 'Họ và tên tối đa 100 ký tự.';
        }

        if ($username === '') {
            $errors['username'] = 'Vui lòng nhập tên đăng nhập.';
        } elseif (mb_strlen($username, 'UTF-8') > 255) {
            $errors['username'] = 'Tên đăng nhập tối đa 255 ký tự.';
        }

        // Chỉ cho phép tạo thí sinh và giảng viên.
        if (!isset($roles[$selectedRole])) {
            $errors['role'] = 'Vui lòng chọn vai trò hợp lệ.';
        }

        if ($password === '') {
            $errors['password'] = 'Vui lòng nhập mật khẩu.';
        } elseif (
            mb_strlen($password, 'UTF-8') < 8
            || strlen($password) > 72
            || str_contains($password, "\0")
        ) {
            $errors['password'] =
                'Mật khẩu cần ít nhất 8 ký tự, tối đa 72 byte và không chứa ký tự null.';
        }

        if ($confirmPassword === '') {
            $errors['confirm_password'] = 'Vui lòng xác nhận mật khẩu.';
        } elseif ($password !== $confirmPassword) {
            $errors['confirm_password'] = 'Mật khẩu xác nhận chưa khớp.';
        }

        if (!$errors) {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $con->prepare(
                "INSERT INTO users (username, password, ho_ten, role)
                 VALUES (?, ?, ?, ?)"
            );

            $stmt->bind_param(
                'ssss',
                $username,
                $hashedPassword,
                $hoTen,
                $selectedRole
            );

            $stmt->execute();
            $newUserId = $con->insert_id;

            $_SESSION['admin_user_success'] =
                'Đã tạo tài khoản ' . $username . '.';

            header(
                'Location: users.php?user_id=' . $newUserId . '#profile',
                true,
                303
            );
            exit;
        }
    }

} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());

    if ((int) $e->getCode() === 1062) {
        $errors['username'] = 'Tên đăng nhập đã tồn tại.';
    } else {
        $errors['form'] =
            'Chưa thực hiện được yêu cầu. Hãy kiểm tra kết nối database và thử lại.';
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Tạo tài khoản | IELTS Pathway</title>

<style>
* { box-sizing:border-box; }
body { margin:0; font-family:Arial,sans-serif; color:#26344d; background:#f5f7fc; }
a { color:inherit; text-decoration:none; }
button,input,select { font:inherit; }

.layout { min-height:100vh; display:grid; grid-template-columns:250px minmax(0,1fr); }
.sidebar { position:sticky; top:0; height:100vh; padding:22px 14px; display:flex; flex-direction:column; overflow-y:auto; color:#dce5f5; background:#142544; }
.logo { display:block; margin:5px 10px 25px; color:white; font-size:20px; font-weight:800; }
.logo span { color:#93a7ff; }
.nav-label { margin:18px 10px 7px; color:#8292ad; font-size:10px; font-weight:700; letter-spacing:1px; text-transform:uppercase; }
.nav a,.sidebar-bottom a { display:flex; align-items:center; gap:10px; margin:4px 0; padding:11px; border-radius:9px; color:#c1cce0; font-size:13px; line-height:1.4; transition:.2s; }
.nav a span { flex:0 0 18px; text-align:center; }
.nav a:hover,.sidebar-bottom a:hover { color:white; background:#ffffff14; transform:translateX(3px); }
.nav a.active { color:white; background:linear-gradient(110deg,#526df5,#8559e8); }
.sidebar-bottom { margin-top:auto; padding-top:12px; border-top:1px solid #ffffff20; }

.main { min-width:0; }
.topbar { min-height:70px; padding:18px 30px; display:flex; align-items:center; justify-content:space-between; gap:15px; border-bottom:1px solid #edf0f6; background:white; font-size:13px; }
.user { color:#68758a; }
.content { width:min(1000px,100%); margin:auto; padding:30px; animation:fadeUp .4s ease both; }
.back-link { display:inline-block; margin-bottom:20px; color:#526df5; font-size:13px; font-weight:700; }
h1 { margin:0 0 8px; color:#142544; font-size:25px; }
.intro { margin:0 0 24px; color:#68758a; font-size:13px; line-height:1.6; }

.panel { overflow:hidden; border:1px solid #e8edf5; border-radius:14px; background:white; box-shadow:0 6px 20px #25375a07; }
.panel-heading { padding:20px 24px; border-bottom:1px solid #edf0f6; }
.panel-heading h2 { margin:0; color:#142544; font-size:17px; }
.account-form { padding:24px; }
.form-grid { display:grid; grid-template-columns:1fr 1fr; gap:20px; }
.field { min-width:0; }
.field.full { grid-column:1/-1; }
label { display:block; margin-bottom:8px; color:#42536c; font-size:13px; font-weight:700; }
input,select { width:100%; min-height:43px; padding:11px 12px; border:1px solid #dce3ee; border-radius:8px; color:#26344d; background:white; font-size:14px; }
input:focus,select:focus { outline:2px solid #dce4ff; border-color:#526df5; }
:focus-visible { outline:2px solid #526df5; outline-offset:3px; }
.field-error { margin:7px 0 0; color:#bd334c; font-size:12px; line-height:1.5; }
.hint { margin:7px 0 0; color:#748297; font-size:12px; line-height:1.6; }

.form-actions { display:flex; justify-content:flex-end; flex-wrap:wrap; gap:10px; margin-top:26px; padding-top:20px; border-top:1px solid #edf0f6; }
.button { display:inline-flex; justify-content:center; align-items:center; min-height:40px; padding:10px 15px; border:0; border-radius:8px; color:white; background:#526df5; font-size:12px; font-weight:700; cursor:pointer; transition:.2s; }
.button:hover { transform:translateY(-2px); box-shadow:0 6px 15px #526df530; }
.button.secondary { color:#465bc4; background:#edf0ff; }
.button:disabled { opacity:.55; cursor:not-allowed; transform:none; }
.message { margin:0 0 20px; padding:13px 16px; border-radius:9px; color:#982d45; background:#fff0f3; font-size:13px; line-height:1.6; }

@keyframes fadeUp { from { opacity:0; transform:translateY(10px); } to { opacity:1; transform:none; } }
@media(max-width:900px) {
    .layout { grid-template-columns:215px minmax(0,1fr); }
    .content { padding:22px; }
}
@media(max-width:650px) {
    .layout { display:block; }
    .sidebar { position:static; height:auto; padding:14px; }
    .logo { margin:4px 8px 12px; }
    .nav { display:flex; overflow-x:auto; gap:4px; }
    .nav-label { display:none; }
    .nav a { flex:0 0 auto; white-space:nowrap; }
    .sidebar-bottom { margin-top:10px; }
    .topbar { padding:16px; }
    .content { padding:16px; }
    .account-form,.panel-heading { padding:20px; }
    .form-grid { grid-template-columns:1fr; }
}
@media(prefers-reduced-motion:reduce) {
    *,*::before,*::after { animation:none!important; transition:none!important; }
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
            <a href="users.php">
                <span>☷</span>Danh sách tài khoản
            </a>
            <a class="active" href="user_create.php">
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
            <a class="back-link" href="users.php">← Danh sách tài khoản</a>

            <h1>Tạo tài khoản</h1>
            <p class="intro">
                Cấp tài khoản mới cho thí sinh hoặc giảng viên.
            </p>

            <?php if (isset($errors['form'])): ?>
                <p class="message" role="alert">
                    <?= h($errors['form']) ?>
                </p>
            <?php endif; ?>

            <section class="panel">
                <div class="panel-heading">
                    <h2>Thông tin tài khoản</h2>
                </div>

                <form class="account-form" action="user_create.php" method="post">
                    <input type="hidden" name="token"
                           value="<?= h($_SESSION['admin_create_token']) ?>">

                    <div class="form-grid">
                        <div class="field full">
                            <label for="ho_ten">Họ và tên</label>
                            <input id="ho_ten" name="ho_ten" type="text"
                                   value="<?= h($hoTen) ?>"
                                   maxlength="100" autocomplete="off" required>

                            <?php if (isset($errors['ho_ten'])): ?>
                                <p class="field-error">
                                    <?= h($errors['ho_ten']) ?>
                                </p>
                            <?php endif; ?>
                        </div>

                        <div class="field">
                            <label for="username">Tên đăng nhập</label>
                            <input id="username" name="username" type="text"
                                   value="<?= h($username) ?>"
                                   maxlength="255" autocomplete="off" required>

                            <?php if (isset($errors['username'])): ?>
                                <p class="field-error">
                                    <?= h($errors['username']) ?>
                                </p>
                            <?php endif; ?>
                        </div>

                        <div class="field">
                            <label for="role">Vai trò</label>
                            <select id="role" name="role" required>
                                <?php foreach ($roles as $value => $label): ?>
                                    <option value="<?= h($value) ?>"
                                        <?= $selectedRole === $value ? 'selected' : '' ?>>
                                        <?= h($label) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>

                            <?php if (isset($errors['role'])): ?>
                                <p class="field-error">
                                    <?= h($errors['role']) ?>
                                </p>
                            <?php endif; ?>
                        </div>

                        <div class="field">
                            <label for="password">Mật khẩu</label>
                            <input id="password" name="password" type="password"
                                   minlength="8" maxlength="72"
                                   autocomplete="new-password" required>

                            <?php if (isset($errors['password'])): ?>
                                <p class="field-error">
                                    <?= h($errors['password']) ?>
                                </p>
                            <?php endif; ?>

                            <p class="hint">Sử dụng ít nhất 8 ký tự.</p>
                        </div>

                        <div class="field">
                            <label for="confirm_password">Xác nhận mật khẩu</label>
                            <input id="confirm_password" name="confirm_password"
                                   type="password" minlength="8" maxlength="72"
                                   autocomplete="new-password" required>

                            <?php if (isset($errors['confirm_password'])): ?>
                                <p class="field-error">
                                    <?= h($errors['confirm_password']) ?>
                                </p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="form-actions">
                        <a class="button secondary" href="users.php">Hủy</a>
                        <button class="button" type="submit"
                            <?= !$databaseReady ? 'disabled' : '' ?>>
                            Tạo tài khoản
                        </button>
                    </div>
                </form>
            </section>
        </div>
    </main>
</div>
</body>
</html>