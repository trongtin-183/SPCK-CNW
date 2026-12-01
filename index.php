<?php
    session_start();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>IELTS Pathway</title>
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body { font-family: Arial, sans-serif; color: #26344d; line-height: 1.6; }
    a { color: inherit; text-decoration: none; }
    .container { width: min(1100px, 90%); margin: auto; }
    header { padding: 18px 0; border-bottom: 1px solid #eee; }
    nav, .links, .buttons { display: flex; align-items: center; justify-content: space-between; gap: 20px; }
    .logo { color: #132542; font-size: 22px; font-weight: bold; }
    .logo span, h1 span { color: #3569e8; }
    .button { display: inline-block; padding: 11px 18px; border-radius: 9px; font-weight: bold; }
    .primary { color: white; background: #3569e8; }
    .outline { border: 1px solid #d9e0eb; }
    .hero { padding: 80px 0; background: #f5f8ff; }
    .hero-grid { display: grid; grid-template-columns: 1fr 1fr; align-items: center; gap: 40px; }
    h1 { margin: 14px 0; color: #132542; font-size: clamp(38px, 5vw, 60px); line-height: 1.1; }
    p { color: #6f7d93; }
    .hero p { max-width: 550px; margin-bottom: 22px; font-size: 17px; }
    .card { padding: 28px; background: white; border-radius: 18px; box-shadow: 0 15px 45px #1f38691a; }
    .skills, .stats { display: grid; grid-template-columns: repeat(4, 1fr); gap: 18px; }
    section { padding: 65px 0; }
    h2 { margin-bottom: 12px; color: #132542; text-align: center; }
    .skill, .stat { padding: 22px; border: 1px solid #e9edf4; border-radius: 14px; }
    .skill h3 { margin-bottom: 8px; color: #132542; }
    .cta { padding: 45px 0; color: white; background: #132542; text-align: center; }
    .cta p { margin: 8px 0 20px; color: #c1cbe0; }
    footer { padding: 25px 0; color: #8490a4; text-align: center; }
    @media (max-width: 700px) {
      .hero-grid { grid-template-columns: 1fr; }
      .skills, .stats { grid-template-columns: repeat(2, 1fr); }
      .links { display: none; }
    }
    @media (max-width: 450px) {
      .skills, .stats { grid-template-columns: 1fr; }
      .buttons { gap: 7px; }
      .button { padding: 9px 11px; font-size: 13px; }
    }
  </style>
</head>
<body>
  <header>
    <nav class="container">
      <a class="logo" href="index.php">IELTS<span>Pathway</span></a>
      <div class="links"><a href="#intro">Giới thiệu</a><a href="#skills">Kỹ năng</a><a href="#about">Lợi ích</a></div>
      <div class="buttons"><a class="button outline" href="login.php">Đăng nhập</a><a class="button primary" href="register.php">Đăng ký</a></div>
    </nav>
  </header>

  <main>
    <section class="hero" id="intro">
      <div class="container hero-grid">
        <div>
          <p>NỀN TẢNG LUYỆN THI IELTS TRỰC TUYẾN</p>
          <h1>Chinh phục IELTS<br><span>theo cách của bạn.</span></h1>
          <p>Luyện đủ bốn kỹ năng Nghe, Nói, Đọc, Viết với bài tập, bài thi thử và theo dõi tiến độ.</p>
          <a class="button primary" href="login.php">Bắt đầu luyện tập</a>
        </div>
        <div class="card">
          <p>Tiến độ luyện tập</p><h1>7.5 <small>/ 9.0</small></h1>
          <div class="stats">
            <div class="stat">Listening<br><b>8.0</b></div><div class="stat">Reading<br><b>7.5</b></div>
            <div class="stat">Writing<br><b>6.5</b></div><div class="stat">Speaking<br><b>7.0</b></div>
          </div>
        </div>
      </div>
    </section>

    <section id="skills">
      <div class="container">
        <h2>Luyện tập bốn kỹ năng</h2>
        <div class="skills">
          <article class="skill"><h3>Listening</h3><p>Luyện nghe và trả lời các dạng câu hỏi.</p></article>
          <article class="skill"><h3>Reading</h3><p>Đọc hiểu văn bản và tìm thông tin.</p></article>
          <article class="skill"><h3>Writing</h3><p>Thực hành viết và lưu lại bài làm.</p></article>
          <article class="skill"><h3>Speaking</h3><p>Luyện nói theo chủ đề và ghi âm.</p></article>
        </div>
      </div>
    </section>

    <section class="cta" id="about">
      <div class="container">
        <h2 style="color:white">Bắt đầu hành trình IELTS của bạn</h2>
        <p>Đăng ký tài khoản để luyện tập và theo dõi kết quả.</p>
        <a class="button primary" href="register.php">Tạo tài khoản</a>
      </div>
    </section>
  </main>

  <footer>© 2026 IELTS Pathway</footer>
  <script>
    document.querySelectorAll('a[href^="#"]').forEach(a => a.addEventListener('click', e => {
      const target = document.querySelector(a.getAttribute('href'));
      if (target) { e.preventDefault(); target.scrollIntoView({ behavior: 'smooth' }); }
    }));
  </script>
</body>
</html>