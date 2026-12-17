<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header('Location: ../index.php');
    exit;
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require_once __DIR__ . '/../database.php';

function h($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function filterValue(string $key, string $default = ''): string
{
    $value = $_GET[$key] ?? $default;
    return is_string($value) ? trim($value) : $default;
}

$skills = ['writing' => 'Writing', 'speaking' => 'Speaking'];
$types = ['official' => 'Thi chính thức', 'practice' => 'Luyện tập'];
$statuses = ['pending' => 'Chờ chấm', 'graded' => 'Đã chấm'];

$keyword = filterValue('q');
$selectedSkill = filterValue('skill');
$selectedType = filterValue('type', 'official');
$selectedStatus = filterValue('status', 'latest');

if (!isset($skills[$selectedSkill])) {
    $selectedSkill = '';
}
if (!isset($types[$selectedType])) {
    $selectedType = 'official';
}
if (!isset($statuses[$selectedStatus])) {
    $selectedStatus = 'latest';
}

$submissions = [];
$pendingCount = 0;
$gradedCount = 0;
$listError = '';

try {
    $con->set_charset('utf8mb4');

    // Một kết quả cho mỗi kỹ năng Writing hoặc Speaking của lượt đã nộp.
    $sql = "SELECT a.id AS attempt_id, a.session_id, a.exam_id, a.submitted_at,
                   u.ho_ten, u.username, s.skill, e.title AS exam_title,
                   es.title AS session_title, g.band, g.feedback
            FROM attempts AS a
            JOIN users AS u ON u.id = a.user_id
            JOIN attempt_sections AS s ON s.attempt_id = a.id
            LEFT JOIN exams AS e ON e.id = a.exam_id
            LEFT JOIN exam_sessions AS es ON es.id = a.session_id
            LEFT JOIN grades AS g ON g.attempt_id = a.id AND g.skill = s.skill
            WHERE a.submitted_at IS NOT NULL AND s.skill IN ('writing', 'speaking')
            ORDER BY a.submitted_at DESC, a.id DESC, FIELD(s.skill, 'writing', 'speaking')";

    $result = $con->query($sql);

    while ($row = $result->fetch_assoc()) {
        // Lượt luyện bốc câu từ ngân hàng nên không có mã ca hoặc mã đề.
        $type = $row['session_id'] !== null || $row['exam_id'] !== null ? 'official' : 'practice';
        $status = $row['band'] !== null ? 'graded' : 'pending';

        if ($type !== $selectedType) {
            continue;
        }

        if ($status === 'graded') {
            $gradedCount++;
        } else {
            $pendingCount++;
        }

        if ($selectedStatus !== 'latest' && $status !== $selectedStatus) {
            continue;
        }
        if ($selectedSkill !== '' && $row['skill'] !== $selectedSkill) {
            continue;
        }

        $searchText = $row['ho_ten'] . ' ' . $row['username'];
        if ($keyword !== '' && mb_stripos($searchText, $keyword, 0, 'UTF-8') === false) {
            continue;
        }

        $row['type'] = $type;
        $row['status'] = $status;
        $submissions[] = $row;
    }
} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    $listError = 'Chưa tải được danh sách bài nộp. Vui lòng thử lại sau.';
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Bài nộp và chấm điểm | IELTS Pathway</title>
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
h1, h2 { color: #17284a; margin: 0; }
h1 { font-size: 25px; }
h2 { font-size: 17px; }
.muted, .summary-title, .subtext { color: #5d6e88; }
.intro { margin: 5px 0 18px; }
.view-tabs { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 15px; }
.view-tab { padding: 8px 13px; border: 1px solid #dce4f0; border-radius: 8px; background: white; color: #44546f; font-weight: 700; }
.view-tab:hover { background: #edf0ff; }
.view-tab.active { background: #4c60d5; border-color: #4c60d5; color: white; }
.summary { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; margin-bottom: 16px; }
.stat, .panel { background: white; border: 1px solid #e3e9f4; border-radius: 13px; }
.stat { padding: 15px 17px; }
.stat strong { display: block; color: #17284a; font-size: 23px; }
.filters { display: flex; flex-wrap: wrap; align-items: end; gap: 10px; padding: 16px; border-bottom: 1px solid #edf0f6; }
.field { display: grid; gap: 4px; font-size: 12px; font-weight: bold; }
.field.search { flex: 1; min-width: 190px; }
input, select, button { font: inherit; }
input, select { color: #26344d; background: white; border: 1px solid #d8e1ee; border-radius: 8px; padding: 8px 10px; }
.button { display: inline-block; background: #4c60d5; color: white; border: 0; border-radius: 8px; padding: 8px 12px; font-weight: bold; cursor: pointer; }
.button.secondary { color: #404e9c; background: #edf0ff; }
.button:disabled { color: #5d6a82; background: #eef1f6; cursor: not-allowed; }
:focus-visible { outline: 2px solid #536de7; outline-offset: 2px; }
.list-heading { display: flex; justify-content: space-between; gap: 12px; align-items: baseline; padding: 16px; }
.table-wrap { overflow-x: auto; }
table { width: 100%; border-collapse: collapse; text-align: left; }
th, td { padding: 12px 14px; vertical-align: middle; border-bottom: 1px solid #edf0f6; }
th { color: #526583; background: #f5f7fc; white-space: nowrap; }
tbody tr:last-child td { border-bottom: 0; }
.subtext { display: block; font-size: 12px; margin-top: 3px; }
.badge { display: inline-block; padding: 4px 8px; border-radius: 20px; font-size: 12px; font-weight: bold; white-space: nowrap; }
.pending { color: #815100; background: #fff2d8; }
.graded { color: #106b4b; background: #e0f6ea; }
.skill { color: #434ea1; background: #eef0ff; }
.empty, .error, .grading-hint { padding: 15px 16px; margin: 0; }
.error { background: #fff0f2; color: #922745; border-radius: 9px; }
.grading-hint { border-top: 1px solid #edf0f6; color: #5d6e88; font-size: 13px; }
.feedback { max-width: 240px; margin-top: 5px; }
.feedback summary { color: #415bc5; cursor: pointer; }
.feedback p { white-space: pre-line; overflow-wrap: anywhere; }
@keyframes fadeUp { from { opacity: 0; transform: translateY(12px); } to { opacity: 1; transform: translateY(0); } }
@media(max-width:900px) { .layout { grid-template-columns:215px 1fr; } .content { padding:20px; } }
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
      <a class="active" aria-current="page" href="submissions.php"><span>▤</span>Luyện tập và chấm điểm</a>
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
            <strong>Khu vực giảng viên</strong>
            <span class="user"><?= h($_SESSION['ho_ten'] ?? 'Giảng viên') ?></span>
        </header>
        <div class="content">
            <h1>Bài nộp và chấm điểm</h1>
            <p class="intro muted">Theo dõi các bài Writing và Speaking đã nộp từ thi chính thức và luyện tập.</p>

            <?php if ($listError): ?>
                <p class="error" role="alert"><?= h($listError) ?></p>
            <?php else: ?>
                <nav class="view-tabs" aria-label="Loại bài nộp">
                    <?php foreach (['practice' => 'Bài luyện tập', 'official' => 'Bài thi chính thức'] as $key => $tabLabel): ?>
                        <?php $tabQuery = http_build_query(['type' => $key, 'status' => $selectedStatus, 'skill' => $selectedSkill, 'q' => $keyword]); ?>
                        <a class="view-tab<?= $selectedType === $key ? ' active' : '' ?>"
                           href="submissions.php?<?= h($tabQuery) ?>" <?= $selectedType === $key ? 'aria-current="page"' : '' ?>>
                            <?= h($tabLabel) ?>
                        </a>
                    <?php endforeach; ?>
                </nav>

                <div class="summary">
                    <div class="stat"><span class="summary-title">Chờ chấm</span><strong><?= $pendingCount ?></strong></div>
                    <div class="stat"><span class="summary-title">Đã chấm</span><strong><?= $gradedCount ?></strong></div>
                </div>

                <section class="panel">
                    <form class="filters" method="get" action="submissions.php">
                        <input type="hidden" name="type" value="<?= h($selectedType) ?>">
                        <label class="field search">Tìm thí sinh
                            <input type="search" name="q" value="<?= h($keyword) ?>" placeholder="Họ tên hoặc tên đăng nhập">
                        </label>
                        <label class="field">Kỹ năng
                            <select name="skill">
                                <option value="">Tất cả kỹ năng</option>
                                <?php foreach ($skills as $key => $label): ?>
                                    <option value="<?= h($key) ?>" <?= $selectedSkill === $key ? 'selected' : '' ?>><?= h($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label class="field">Hiển thị
                            <select name="status">
                                <option value="latest" <?= $selectedStatus === 'latest' ? 'selected' : '' ?>>Bài nộp mới nhất</option>
                                <?php foreach ($statuses as $key => $label): ?>
                                    <option value="<?= h($key) ?>" <?= $selectedStatus === $key ? 'selected' : '' ?>><?= $key === 'pending' ? 'Chưa chấm' : 'Đã chấm' ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <button class="button" type="submit">Lọc</button>
                        <a class="button secondary" href="submissions.php?type=<?= h($selectedType) ?>">Đặt lại</a>
                    </form>

                    <div class="list-heading">
                        <h2><?= $selectedType === 'practice' ? 'Bài nộp luyện tập' : 'Bài nộp thi chính thức' ?></h2>
                        <span class="muted"><?= count($submissions) ?> kết quả</span>
                    </div>

                    <?php if (!$submissions): ?>
                        <p class="empty muted">
                            <?= $pendingCount + $gradedCount === 0 ? 'Chưa có bài Writing hoặc Speaking nào trong danh sách này.' : 'Không có bài phù hợp với bộ lọc.' ?>
                        </p>
                    <?php else: ?>
                        <div class="table-wrap">
                            <table aria-label="Bài Writing và Speaking đã nộp">
                                <thead>
                                    <tr>
                                        <th scope="col">Thí sinh</th>
                                        <th scope="col">Bài nộp</th>
                                        <th scope="col">Kỹ năng</th>
                                        <th scope="col">Ngày nộp</th>
                                        <th scope="col">Trạng thái</th>
                                        <th scope="col">Thao tác</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($submissions as $submission): ?>
                                        <tr>
                                            <td>
                                                <strong><?= h($submission['ho_ten']) ?></strong>
                                                <span class="subtext"><?= h($submission['username']) ?></span>
                                            </td>
                                            <td>
                                                <strong><?= h($submission['exam_title'] ?? $types[$submission['type']]) ?></strong>
                                                <?php if ($submission['session_title']): ?>
                                                    <span class="subtext"><?= h($submission['session_title']) ?></span>
                                                <?php endif; ?>
                                                <span class="subtext">Lượt #<?= (int) $submission['attempt_id'] ?></span>
                                            </td>
                                            <td><span class="badge skill"><?= h($skills[$submission['skill']]) ?></span></td>
                                            <td><?= h(date('H:i d/m/Y', strtotime($submission['submitted_at']))) ?></td>
                                            <td>
                                                <span class="badge <?= h($submission['status']) ?>"><?= h($statuses[$submission['status']]) ?></span>
                                                <?php if ($submission['band'] !== null): ?>
                                                    <strong class="subtext">Band <?= h(number_format((float) $submission['band'], 1)) ?></strong>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($submission['status'] === 'pending'): ?>
                                                    <a class="button" href="grade.php?attempt_id=<?= (int) $submission['attempt_id'] ?>&amp;skill=<?= h($submission['skill']) ?>">Chấm bài</a>
                                                <?php else: ?>
                                                    <a class="button secondary" href="grade.php?attempt_id=<?= (int) $submission['attempt_id'] ?>&amp;skill=<?= h($submission['skill']) ?>">Xem điểm</a>
                                                    <?php if (trim((string) $submission['feedback']) !== ''): ?>
                                                    <details class="feedback">
                                                        <summary>Xem nhận xét</summary>
                                                        <p><?= h($submission['feedback']) ?></p>
                                                    </details>
                                                    <?php endif; ?>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>


                </section>
            <?php endif; ?>
        </div>
    </main>
</div>
</body>
</html>
