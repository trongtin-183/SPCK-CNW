<?php
    session_start();
    if (isset($_SESSION['user_id'])) {
      header('Location: home.php');
      exit;
    }
    require_once __DIR__ . '/database.php';
    $username = $_POST["username"] ?? "";
    $password = $_POST["password"] ?? "";
    $error = [];
    if (isset($_POST["btn-login"])) {
        if (trim($username) === '') {
            $error['username'] = 'Vui lòng nhập tên đăng nhập.';
        }
        if ($password === '') {
            $error['password'] = 'Vui lòng nhập mật khẩu.';
        }
        if (count($error) === 0) {
          $sql = "SELECT `id`, `username`, `password`, `ho_ten`, `role`, `created_at` FROM `users` WHERE username = ?";
          $stmt = $con->prepare($sql); //chuẩn bị câu lệnh sql
          $stmt->bind_param('s', $username); //truyền tên đăng nhập vào dấu ? . s là kí hiệu của chuỗi
          $stmt->execute();// Thực thi câu lệnh SQL
          $user = $stmt->get_result()->fetch_assoc(); // Lấy thông tin người dùng dưới dạng mảng kết hợp
          if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['ho_ten'] = $user['ho_ten'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            header('Location: home.php');
            exit;
          }
          $error['login'] = 'Tên đăng nhập hoặc mật khẩu không đúng.';
          $stmt->close();       
        }
    }
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Đăng nhập | IELTS Pathway</title>
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body { min-height: 100vh; display: grid; place-items: center; padding: 24px; font-family: Arial, sans-serif; color: #26344d; background: #f5f8ff; }
    a { color: #3569e8; text-decoration: none; }
    .card { width: min(420px, 100%); padding: 36px; background: white; border: 1px solid #e9edf4; border-radius: 18px; box-shadow: 0 18px 55px #1f38691a; }
    .logo { display: block; margin-bottom: 28px; color: #132542; font-size: 21px; font-weight: bold; text-align: center; }
    .logo span { color: #3569e8; }
    h1 { margin-bottom: 8px; color: #132542; font-size: 27px; text-align: center; }
    .intro { margin-bottom: 25px; color: #6f7d93; text-align: center; font-size: 14px; }
    label { display: block; margin: 16px 0 7px; font-size: 14px; font-weight: bold; }
    input { width: 100%; padding: 12px 13px; border: 1px solid #d9e0eb; border-radius: 9px; font-size: 15px; }
    input:focus { outline: 2px solid #dce7ff; border-color: #3569e8; }
    button { width: 100%; margin-top: 23px; padding: 13px; border: 0; border-radius: 9px; color: white; background: #3569e8; font-size: 15px; font-weight: bold; cursor: pointer; }
    button:hover { background: #2456d1; }
    .switch { margin-top: 20px; color: #6f7d93; text-align: center; font-size: 14px; }
    .back { display: block; margin-top: 17px; color: #6f7d93; text-align: center; font-size: 13px; }
    input.is-invalid { border-color: #dc3545; }
    .error-message { margin-top: 5px; color: #dc3545; font-size: 13px; }
  </style>
</head>
<body>
  <main class="card">
    <a class="logo" href="index.php">IELTS<span>Pathway</span></a>
    <h1>Chào mừng trở lại</h1>
    <p class="intro">Đăng nhập để tiếp tục luyện tập và theo dõi tiến độ.</p>
    <?php if (isset($error['login'])): ?>
      <p class="error-message"><?= htmlspecialchars($error['login']) ?></p>
    <?php endif; ?>
    <form action="login.php" method="post">
      <label for="username">Tên đăng nhập</label>
      <input id="username" name="username" type="text"
          value="<?= htmlspecialchars($username) ?>"
          class="<?= isset($error['username']) ? 'is-invalid' : '' ?>">
      <?php if (isset($error['username'])): ?>
      <p class="error-message"><?= htmlspecialchars($error['username']) ?></p>
      <?php endif; ?>

      <label for="password">Mật khẩu</label>
      <input id="password" name="password" type="password" minlength="8"
          class="<?= isset($error['password']) ? 'is-invalid' : '' ?>" value="<?php if (isset($_POST["btn-login"])) {
              echo $password;
          } ?>">
      <?php if (isset($error['password'])): ?>
      <p class="error-message"><?= htmlspecialchars($error['password']) ?></p>
      <?php endif; ?>
      <button type="submit" name="btn-login">Đăng nhập</button>
    </form>

    <p class="switch">Chưa có tài khoản? <a href="register.php">Đăng ký</a></p>
    <a class="back" href="index.php">← Trở về trang chủ</a>
  </main>
</body>
</html>