<?php
session_start();
require_once __DIR__ . '/../database.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header('Location: ../index.php');
    exit;
}

//Danh sách câu hỏi
$questions = [];
$sql = "SELECT q.id, q.skill, q.question_type, q.content,
               m.title, t.name AS topic_name
        FROM questions AS q
        LEFT JOIN materials AS m ON m.id = q.material_id
        LEFT JOIN topics AS t ON t.id = COALESCE(m.topic_id, q.topic_id)
        ORDER BY q.id DESC";
$result = $con->query($sql);

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $questions[] = $row;
    }
}

function h($value){
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
//Hiển thị
$skills = [
    'listening' => 'Listening',
    'reading'   => 'Reading',
    'writing'   => 'Writing',
    'speaking'  => 'Speaking'
];
$types = [
    'multiple_choice' => 'Multiple choice',
    'multiple_select' => 'Multiple select',
    'fill_blank'      => 'Fill blank',
    'matching'        => 'Maching',
    'writing_prompt'  => 'Writing prompt',
    'speaking_prompt' => 'Speaking prompt'
];
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Quản lý câu hỏi | IELTS Pathway</title>

<style>
* { box-sizing: border-box; }
body { margin: 0; font-family: Arial, sans-serif; color: #26344d; background: #f5f7fc; }
a { text-decoration: none; }
.layout { min-height: 100vh; display: grid; grid-template-columns: 250px 1fr; }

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
.create-btn.reading { background: #3989c9; }
.create-btn.writing { background: #e29437; }
.create-btn.speaking { background: #8559e8; }

.panel { overflow: hidden; border: 1px solid #e8edf5; border-radius: 14px; background: white; box-shadow: 0 8px 24px #25375a0a; }
.panel-head {
  display: flex; align-items: center; justify-content: space-between; gap: 12px;
  padding: 17px 19px; border-bottom: 1px solid #edf0f6;
}
.panel-head h2 { margin: 0; color: #142544; font-size: 15px; }
.filters { display: flex; gap: 8px; }
input, select {
  padding: 10px 11px; border: 1px solid #dfe4ed; border-radius: 8px;
  color: #26344d; background: white; font-size: 12px;
}
input { width: 230px; }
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
.question-content { min-width: 220px; max-width: 390px; line-height: 1.5; }
.question-content span { display: -webkit-box; overflow: hidden; -webkit-box-orient: vertical;}
.table-title { color: #263b61; font-weight: 700; }
.table-subtitle { display: block; margin-top: 4px; color: #909bad; font-size: 11px; }
.skill-badge { display: inline-block; padding: 5px 9px; border-radius: 30px; color: #526df5; background: #edf0ff; font-size: 10px; font-weight: 700; }
.type-text { color: #68758a; font-size: 12px; }
.table-actions { display: flex; gap: 8px; white-space: nowrap; }
.table-actions a { padding: 7px 10px; border-radius: 7px; color: #526df5; background: #edf0ff; font-size: 11px; font-weight: 700; transition: .18s; }
.table-actions a:hover { color: white; background: #526df5; transform: translateY(-1px); }
.table-empty { padding: 36px 14px !important; color: #8994a6 !important; text-align: center; }

@keyframes fadeUp { from { opacity: 0; transform: translateY(12px); } to { opacity: 1; transform: translateY(0); } }
@media (prefers-reduced-motion: reduce) { *, *::before, *::after { animation: none !important; transition: none !important; } }
@media (max-width: 900px) {
  .layout { grid-template-columns: 215px 1fr; }
  .content { padding: 22px 18px; }
}
@media (max-width: 700px) {
  .layout { display: block; }
  .sidebar { position: static; height: auto; }
  .nav { display: flex; gap: 4px; overflow-x: auto; }
  .nav-label, .sidebar-bottom { display: none; }
  .nav a { flex: 0 0 auto; }
  .nav a span { display: none; }
  .panel-head { align-items: flex-start; flex-direction: column; }
  .filters { width: 100%; }
  input { flex: 1; width: auto; }
}
@media (max-width: 480px) {
  .filters { flex-direction: column; }
  select { width: 100%; }
  .create-buttons { display: grid; grid-template-columns: 1fr 1fr; }
  .create-btn { justify-content: center; }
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
      <a href="students.php"><span>♙</span>Quản lý sinh viên</a>
      <a href="submissions.php"><span>▤</span>Luyện tập và chấm điểm</a>
      <a class="active" href="questions.php"><span>☷</span>Ngân hàng câu hỏi</a>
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
      <strong>Ngân hàng câu hỏi</strong>
      <span class="user"><?= h($_SESSION['ho_ten']) ?></span>
    </header>

    <div class="content">
      <section class="page-heading">
        <h1>Quản lý câu hỏi</h1>
        <p>Tìm kiếm câu hỏi trong ngân hàng hoặc tạo câu hỏi theo kỹ năng.</p>

        <div class="create-buttons">
          <a class="create-btn" href="question_create.php?skill=listening">＋ Tạo Listening</a>
          <a class="create-btn reading" href="question_create.php?skill=reading">＋ Tạo Reading</a>
          <a class="create-btn writing" href="question_create.php?skill=writing">＋ Tạo Writing</a>
          <a class="create-btn speaking" href="question_create.php?skill=speaking">＋ Tạo Speaking</a>
        </div>
      </section>

      <section class="panel">
        <div class="panel-head">
          <h2>Danh sách câu hỏi (<?= count($questions) ?>)</h2>
          <div class="filters">
            <input id="searchInput" type="search" placeholder="Tìm nội dung câu hỏi...">
            <select id="skillFilter">
              <option value="">Tất cả kỹ năng</option>
              <option value="listening">Listening</option>
              <option value="reading">Reading</option>
              <option value="writing">Writing</option>
              <option value="speaking">Speaking</option>
            </select>
          </div>
        </div>

        <div class="table-wrap">
          <table class="data-table" id="questionsTable">
            <thead>
              <tr>
                <th>Mã</th>
                <th>Kỹ năng</th>
                <th>Dạng câu hỏi</th>
                <th>Nội dung</th>
                <th>Chủ đề</th>
                <th>Bài đọc/bài nghe</th>
                <th>Thao tác</th>
              </tr>
            </thead>
            <tbody>
            <?php if ($questions): ?>
              <?php foreach ($questions as $question): ?>
                <tr data-skill="<?= h($question['skill']) ?>">
                  <td><?= (int) $question['id'] ?></td>
                  <td><span class="skill-badge"><?= h($skills[$question['skill']]) ?></span></td>
                  <td class="type-text"><?= h($types[$question['question_type']]) ?></td>
                  <td class="question-content"><span><?= h($question['content']) ?></span></td>
                  <td><?= h($question['topic_name'] ?? '---') ?></td>
                  <td><?= h($question['title'] ?? '---') ?></td>
                  <td class="table-actions">
                    <a href="question_edit.php?id=<?= (int) $question['id'] ?>">Sửa</a>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr><td colspan="7" class="table-empty">Chưa có câu hỏi. Hãy tạo câu hỏi đầu tiên theo kỹ năng.</td></tr>
            <?php endif; ?>
            </tbody>
          </table>
        </div>
      </section>
    </div>
  </main>
</div>

<script>
const searchInput = document.getElementById('searchInput');
const skillFilter = document.getElementById('skillFilter');

function filterQuestions() {
  const keyword = searchInput.value.toLowerCase();
  const skill = skillFilter.value;

  document.querySelectorAll('#questionsTable tbody tr[data-skill]').forEach(row => {
    const matchesText = row.innerText.toLowerCase().includes(keyword);
    const matchesSkill = !skill || row.dataset.skill === skill;
    row.style.display = matchesText && matchesSkill ? '' : 'none';
  });
}

searchInput.addEventListener('input', filterQuestions);
skillFilter.addEventListener('change', filterQuestions);
</script>
</body>
</html>