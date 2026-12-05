<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

if (($_SESSION['role'] ?? '') !== 'student') {
    http_response_code(403);
    exit('Bạn không có quyền truy cập trang này.');
}

$ho_ten = $_SESSION['ho_ten'] ?? 'Thí sinh';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Luyện tập độc lập | IELTS Pathway</title>
<style>

*{box-sizing:border-box}
body{margin:0;font-family:Arial,sans-serif;color:#26344d;background:#f5f7fc}
a{text-decoration:none}
.layout{min-height:100vh;display:grid;grid-template-columns:250px 1fr}
.sidebar{position:sticky;top:0;height:100vh;padding:22px 14px;display:flex;flex-direction:column;overflow-y:auto;color:#dce5f5;background:#142544}
.logo{display:block;margin:5px 10px 25px;color:white;font-size:20px;font-weight:800}
.logo span{color:#93a7ff}
.nav-label{margin:18px 10px 7px;color:#8292ad;font-size:10px;font-weight:700;letter-spacing:1px;text-transform:uppercase}
.nav a,.sidebar-bottom a{display:flex;gap:10px;align-items:center;margin:4px 0;padding:11px;border-radius:9px;color:#c1cce0;font-size:13px;line-height:1.4;transition:.2s}
.nav a span{flex:0 0 18px;text-align:center}
.nav a:hover,.sidebar-bottom a:hover{color:white;background:#ffffff14;transform:translateX(3px)}
.nav a.active{color:white;background:linear-gradient(110deg,#526df5,#8559e8)}
.sidebar-bottom{margin-top:auto;padding-top:12px;border-top:1px solid #ffffff20}
.main{min-width:0}
.topbar{height:70px;display:flex;align-items:center;justify-content:space-between;padding:0 30px;border-bottom:1px solid #edf0f6;background:white}
.user{color:#68758a;font-size:13px}
.role{padding:7px 12px;border-radius:20px;color:#526df5;background:#edf0ff;font-size:11px;font-weight:700}
.content{width:min(1200px,100%);margin:auto;padding:30px;animation:fadeUp .4s ease both}
.page-heading{display:flex;justify-content:space-between;align-items:center;gap:18px;margin-bottom:22px;padding:25px 27px;border-radius:16px;color:white;background:linear-gradient(115deg,#405de3,#8559e8);box-shadow:0 12px 28px #5a62de30}
.page-heading h1{margin:0 0 8px;font-size:24px}
.page-heading p{margin:0;color:#e7eaff;font-size:13px;line-height:1.6}
.page-kicker{display:inline-block;margin-bottom:9px;padding:5px 9px;border:1px solid #ffffff45;border-radius:20px;color:#fff;font-size:10px;font-weight:700;letter-spacing:.5px}
.panel{padding:20px;border:1px solid #edf0f6;border-radius:13px;background:white;box-shadow:0 5px 15px #25375a07}
.panel h2{margin:0 0 14px;color:#142544;font-size:16px}
.panel-subtitle{margin:-6px 0 15px;color:#8490a5;font-size:12px;line-height:1.5}
.empty{padding:27px 20px;border:1px dashed #d9e0eb;border-radius:12px;background:#fbfcff;text-align:center}
.empty strong{display:block;margin-bottom:8px;color:#34425b;font-size:13px}
.empty p{max-width:700px;margin:0 auto;color:#8490a5;font-size:12px;line-height:1.7}
.cards{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
.card{padding:18px;border:1px solid #edf0f6;border-radius:12px;background:white;box-shadow:0 5px 15px #25375a07;transition:.2s}
.card:hover{border-color:#cbd4ff;transform:translateY(-2px)}
.card h3{margin:0 0 8px;color:#142544;font-size:14px}
.card p{margin:0;color:#8490a5;font-size:12px;line-height:1.6}
.skill-mark{display:grid;width:43px;height:43px;place-items:center;margin-bottom:12px;border-radius:11px;color:#526df5;background:#edf0ff;font-size:20px;font-weight:700}
.action-link{display:inline-block;margin-top:13px;padding:9px 12px;border-radius:8px;color:white;background:#526df5;font-size:11px;font-weight:700}
.action-link.secondary{color:#526df5;background:#eef1ff}
.status{display:inline-block;padding:5px 9px;border-radius:20px;font-size:10px;font-weight:700}
.status.wait{color:#9b6a12;background:#fff5df}
.status.done{color:#218447;background:#e8f7ee}
.status.pending{color:#365cc7;background:#eaf0ff}
.status.neutral{color:#69758a;background:#eef1f6}
.table-wrap{overflow-x:auto}
table{width:100%;border-collapse:collapse;min-width:650px}
th,td{padding:13px 12px;border-bottom:1px solid #edf0f6;text-align:left;font-size:12px}
th{color:#68758a;background:#f8f9fc;font-weight:700}
td{color:#52617a}
.back-link{display:inline-block;margin-top:18px;color:#526df5;font-size:12px;font-weight:700}
.info-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;margin-bottom:16px}
.info-box{padding:15px;border:1px solid #edf0f6;border-radius:10px;background:white}
.info-box small{display:block;margin-bottom:7px;color:#8490a5;font-size:11px}
.info-box strong{color:#142544;font-size:15px}
@keyframes fadeUp{from{opacity:0;transform:translateY(10px)}to{opacity:1;transform:translateY(0)}}
@media(prefers-reduced-motion:reduce){*,*::before,*::after{animation:none!important;transition:none!important}}
@media(max-width:900px){.info-grid{grid-template-columns:1fr 1fr}}
@media(max-width:800px){.layout{grid-template-columns:215px 1fr}.content{padding:20px}}
@media(max-width:650px){
.layout{display:block}.sidebar{position:static;height:auto;padding:14px}
.logo{margin:4px 8px 12px}.nav{display:flex;overflow-x:auto;gap:4px}
.nav-label,.sidebar-bottom{display:none}.nav a{flex:0 0 auto;white-space:nowrap}
.topbar{padding:0 16px}.content{padding:16px}
.page-heading{align-items:flex-start;flex-direction:column}
.cards{grid-template-columns:1fr}.info-grid{grid-template-columns:1fr}
}

</style>
</head>
<body>
<div class="layout">
    <aside class="sidebar">
        <a class="logo" href="home.php">IELTS<span>Pathway</span></a>
        <nav class="nav">
            <p class="nav-label">Tổng quan</p>
            <a href="home.php"><span>⌂</span>Trang chủ</a>

            <p class="nav-label">Học tập</p>
            <a class="active" href="luyenTap.php"><span>✎</span>Luyện tập</a>

            <p class="nav-label">Thi chính thức</p>
            <a href="home.php#student-exams"><span>▣</span>Kỳ thi của tôi</a>
            <a class="" href="phongThi.php"><span>▤</span>Phòng thi</a>
            <a class="" href="ketQua.php"><span>▦</span>Kết quả & nhận xét</a>
            <a class="" href="lichSu.php"><span>◷</span>Lịch sử bài thi</a>
        </nav>
        <div class="sidebar-bottom">
            <a href="h.php">⚙ &nbsp; Hồ sơ cá nhân</a>
            <a href="logout.php">⇥ &nbsp; Đăng xuất</a>
        </div>
    </aside>

    <main class="main">
        <header class="topbar">
            <span class="user">Xin chào, <strong><?= htmlspecialchars($ho_ten, ENT_QUOTES, 'UTF-8') ?></strong></span>
            <span class="role">THÍ SINH</span>
        </header>

        <div class="content">
            <section class="page-heading">
                <div>
                    <span class="page-kicker">IELTS PATHWAY · THÍ SINH</span>
                    <h1>Luyện tập độc lập</h1>
                    <p>Chọn một kỹ năng IELTS để xem bài luyện đang mở. Mỗi lượt luyện có lịch sử riêng và có thể thực hiện ngoài lịch ca thi.</p>
                </div>
            </section>


            <section class="cards">
                <article class="card">
                    <div class="skill-mark">L</div>
                    <h3>Listening</h3>
                    <p>Luyện nghe, phát âm thanh và trả lời câu hỏi trắc nghiệm, điền từ hoặc nối đáp án.</p>
                    <a class="action-link" href="luyenTap.php?skill=listening">Xem bài luyện</a>
                </article>
                <article class="card">
                    <div class="skill-mark">R</div>
                    <h3>Reading</h3>
                    <p>Luyện đọc hiểu, trả lời câu hỏi, lưu đáp án và xem giải thích sau khi nộp.</p>
                    <a class="action-link" href="luyenTap.php?skill=reading">Xem bài luyện</a>
                </article>
                <article class="card">
                    <div class="skill-mark">W</div>
                    <h3>Writing</h3>
                    <p>Nhập bài viết, theo dõi số từ, lưu bản nháp và gửi bài đến giảng viên chấm.</p>
                    <a class="action-link" href="luyenTap.php?skill=writing">Xem bài luyện</a>
                </article>
                <article class="card">
                    <div class="skill-mark">S</div>
                    <h3>Speaking</h3>
                    <p>Ghi âm câu trả lời, nghe lại bản ghi và nộp bài để nhận phản hồi.</p>
                    <a class="action-link" href="luyenTap.php?skill=speaking">Xem bài luyện</a>
                </article>
            </section>

            <section class="panel" style="margin-top:16px">
                <h2>Tiếp tục lượt luyện</h2>
                <p class="panel-subtitle">Các lượt luyện độc lập được lưu riêng, không phụ thuộc vào ca thi chính thức.</p>
                <div class="empty">
                    <strong>Chưa có lượt luyện nào được hiển thị</strong>
                    <p>Khi dữ liệu bài luyện và lượt luyện được kết nối, các lượt đang làm hoặc đã nộp sẽ xuất hiện tại đây để bạn tiếp tục hoặc xem lại.</p>
                </div>
            </section>


            <a class="back-link" href="home.php">← Quay về trang chủ</a>
        </div>
    </main>
</div>
</body>
</html>
