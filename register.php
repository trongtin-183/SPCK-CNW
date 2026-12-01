<?php
    session_start();
    if (isset($_SESSION['user_id'])) {
      header('Location: trangchu.php');
      exit;
    }
    require_once __DIR__ . '/database.php';
    $ho_ten = $_POST["ho_ten"] ?? "";
    $username = $_POST["username"] ?? "";
    $password = $_POST["password"] ?? "";
    $confirm_password = $_POST["confirm_password"] ?? "";
    $error = [];
    if (isset($_POST["btn-register"])) {
        if (trim($ho_ten) === '') {
            $error['ho_ten'] = 'Vui lòng nhập đầy đủ họ và tên.';
        }

        if (trim($username) === '') {
            $error['username'] = 'Vui lòng nhập tên đăng nhập.';
        }
        if ($password === '') {
            $error['password'] = 'Vui lòng nhập mật khẩu.';
        }
        
        if ($confirm_password === '') {
            $error['confirm_password'] = 'Vui lòng xác nhận lại mật khẩu.';
        } elseif ($password !== $confirm_password) {
            $error['confirm_password'] = 'Mật khẩu chưa chính xác.';
        }
        if (count($error) === 0) {
            $sql = "SELECT id FROM users WHERE username = ?";
            $check = $con->prepare($sql);
            $check->bind_param("s", $username);
            $check->execute();
            $check->store_result();

            if ($check->num_rows > 0) {
                $error['username'] = "Tên đăng nhập này đã được sử dụng.";
            }

            $check->close();
        }
        if (count($error) == 0) {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $sql = "INSERT INTO `users` (`username`, `password`, `ho_ten`, `role`)
                    VALUES (?, ?, ?, ?)";

            $stmt = $con->prepare($sql);
            $stmt->bind_param("ssss", $username, $hashedPassword, $ho_ten, $role);

            $role = "student";
            if ($stmt->execute()) {
                $success = "Đăng ký thành công. Bạn có thể đăng nhập.";
            } else {
                $error['general'] = "Không thể đăng ký tài khoản.";
            }
        }
    }
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Đăng ký | IELTS Pathway</title>
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body { min-height: 100vh; display: grid; place-items: center; padding: 24px; font-family: Arial, sans-serif; color: #26344d; background: #f5f8ff; }
    a { color: #3569e8; text-decoration: none; }
    .card { width: min(440px, 100%); padding: 34px 36px; background: white; border: 1px solid #e9edf4; border-radius: 18px; box-shadow: 0 18px 55px #1f38691a; }
    .logo { display: block; margin-bottom: 25px; color: #132542; font-size: 21px; font-weight: bold; text-align: center; }
    .logo span { color: #3569e8; }
    h1 { margin-bottom: 8px; color: #132542; font-size: 27px; text-align: center; }
    .intro { margin-bottom: 21px; color: #6f7d93; text-align: center; font-size: 14px; }
    label { display: block; margin: 14px 0 7px; font-size: 14px; font-weight: bold; }
    input { width: 100%; padding: 11px 13px; border: 1px solid #d9e0eb; border-radius: 9px; font-size: 15px; }
    input:focus { outline: 2px solid #dce7ff; border-color: #3569e8; }
    button { width: 100%; margin-top: 21px; padding: 13px; border: 0; border-radius: 9px; color: white; background: #3569e8; font-size: 15px; font-weight: bold; cursor: pointer; }
    button:hover { background: #2456d1; }
    .switch { margin-top: 19px; color: #6f7d93; text-align: center; font-size: 14px; }
    .back { display: block; margin-top: 16px; color: #6f7d93; text-align: center; font-size: 13px; }
    input.is-invalid { border-color: #dc3545; }
    .error-message { margin-top: 5px; color: #dc3545; font-size: 13px; }
    .success-message {
        margin-bottom: 16px;
        padding: 12px 14px;
        color: #176b45;
        background: #e8f7ef;
        border: 1px solid #b9e5cc;
        border-radius: 8px;
        font-size: 14px;
    }
  </style>
</head>
<body>
  <main class="card">
    <a class="logo" href="index.php">IELTS<span>Pathway</span></a>
    <h1>Tạo tài khoản</h1>
    <p class="intro">Đăng ký để bắt đầu luyện thi IELTS trực tuyến.</p>
    <?php if (!empty($success)): ?>
        <div class="success-message">
            <?= htmlspecialchars($success) ?>
            <a href="login.php">Đăng nhập</a>
        </div>
    <?php endif; ?>
    <form action="register.php" method="post">
        <label for="ho_ten">Họ và tên</label>
        <input id="ho_ten" name="ho_ten" type="text"
            value="<?= htmlspecialchars($ho_ten) ?>"
            class="<?= isset($error['ho_ten']) ? 'is-invalid' : '' ?>">
        <?php if (isset($error['ho_ten'])): ?>
        <p class="error-message"><?= htmlspecialchars($error['ho_ten']) ?></p>
        <?php endif; ?>
        <label for="username">Tên đăng nhập</label>
        <input id="username" name="username" type="text"
            value="<?= htmlspecialchars($username) ?>"
            class="<?= isset($error['username']) ? 'is-invalid' : '' ?>">
        <?php if (isset($error['username'])): ?>
        <p class="error-message"><?= htmlspecialchars($error['username']) ?></p>
        <?php endif; ?>

        <label for="password">Mật khẩu</label>
        <input id="password" name="password" type="password" minlength="8"
            class="<?= isset($error['password']) ? 'is-invalid' : '' ?>" value="<?php if (isset($_POST["btn-register"])) {
                echo $password;
            } ?>">
        <?php if (isset($error['password'])): ?>
        <p class="error-message"><?= htmlspecialchars($error['password']) ?></p>
        <?php endif; ?>

        <label for="confirm_password">Nhập lại mật khẩu</label>
        <input id="confirm_password" name="confirm_password" type="password" minlength="8"
            class="<?= isset($error['confirm_password']) ? 'is-invalid' : '' ?>" value="<?php if (isset($_POST["btn-register"])) {
                echo $confirm_password;
            } ?>">
        <?php if (isset($error['confirm_password'])): ?>
        <p class="error-message"><?= htmlspecialchars($error['confirm_password']) ?></p>
        <?php endif; ?>

        <button type="submit" name="btn-register">Đăng ký</button>
    </form>

    <p class="switch">Đã có tài khoản? <a href="login.php">Đăng nhập</a></p>
    <a class="back" href="index.php">← Trở về trang chủ</a>
  </main>
</body>
</html>