<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

if (($_SESSION['role'] ?? '') !== 'student') {
    http_response_code(403);
    exit('Bạn không có quyền truy cập trang này.');
}

$ho_ten = $_SESSION['ho_ten'] ?? 'Thí sinh';
$uid = (int) $_SESSION['user_id'];

function h(mixed $v): string {
    return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

date_default_timezone_set('Asia/Ho_Chi_Minh');
$history = [];
$error = '';

try {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    require_once __DIR__ . '/../database.php';
    $con->set_charset('utf8mb4');
    $con->query("SET time_zone='+07:00'");

    // Chỉ lấy điểm đã công bố (cùng điều kiện với ketQua.php).
    $columns = array_column($con->query('SHOW COLUMNS FROM grades')->fetch_all(MYSQLI_ASSOC), 'Field');
    $published = 'g.graded_at IS NOT NULL AND g.graded_at <= NOW()';
    foreach (['published_at', 'released_at'] as $c) {
        if (in_array($c, $columns, true)) $published .= " AND g.$c <= NOW()";
    }
    foreach (['is_published', 'is_released'] as $c) {
        if (in_array($c, $columns, true)) $published .= " AND g.$c = 1";
    }
    if (in_array('status', $columns, true)) $published .= " AND g.status IN ('published','released')";

    // Mỗi lượt thi có nhiều dòng điểm (mỗi kỹ năng một dòng) nên dùng LEFT JOIN.
    $stmt = $con->prepare("SELECT a.id, a.session_id, a.ended_at, a.submitted_at,
               es.title AS session_title, e.title AS exam_title,
               g.skill, g.band, g.correct_count, g.question_count
        FROM attempts a
        LEFT JOIN exam_sessions es ON es.id = a.session_id
        LEFT JOIN exams e ON e.id = a.exam_id
        LEFT JOIN grades g ON g.attempt_id = a.id AND $published
        WHERE a.user_id = ?
          AND (a.session_id IS NOT NULL OR a.exam_id IS NOT NULL OR a.attempt_type = 2)
          AND a.submitted_at IS NOT NULL
          AND a.status NOT IN ('in_progress','draft','cancelled','canceled','void')
        ORDER BY COALESCE(a.ended_at, a.submitted_at) DESC, a.id DESC, g.graded_at DESC, g.id DESC");
    $stmt->bind_param('i', $uid);
    $stmt->execute();

    // Gom các dòng điểm về đúng lượt thi.
    foreach ($stmt->get_result() as $row) {
        $id = (int) $row['id'];
        $history[$id] ??= $row + ['grades' => []];
        if ($row['skill'] !== null) $history[$id]['grades'][$row['skill']] ??= $row; // giữ điểm mới nhất
    }
} catch (mysqli_sql_exception $e) {
    error_log('lichSu: ' . $e->getMessage());
    http_response_code(503);
    $error = 'Chưa tải được lịch sử bài thi. Vui lòng thử lại sau.';
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Lịch sử bài thi | IELTS Pathway</title>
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

.line{margin-top:5px;white-space:nowrap}
td{vertical-align:top}
</style>
</head>
<body>
<div class="layout">
    <aside class="sidebar">
        <a class="logo" href="../home.php">IELTS<span>Pathway</span></a>
        <nav class="nav">
            <p class="nav-label">Tổng quan</p>
            <a href="../home.php"><span>⌂</span>Trang chủ</a>

            <p class="nav-label">Học tập</p>
            <a class="" href="Luyện%20tập/luyenTap.php"><span>✎</span>Luyện tập</a>

            <p class="nav-label">Thi chính thức</p>
            <a href="kiThi.php"><span>▣</span>Kỳ thi của tôi</a>

            <a class="" href="ketQua.php"><span>▦</span>Kết quả & nhận xét</a>
            <a class="active" href="lichSu.php"><span>◷</span>Lịch sử bài thi</a>
        </nav>
        <div class="sidebar-bottom">
            <a href="hoSo.php">⚙ &nbsp; Hồ sơ cá nhân</a>
            <a href="../logout.php">⇥ &nbsp; Đăng xuất</a>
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
                    <h1>Lịch sử bài thi</h1>
                    <p>Xem lại các lượt thi chính thức đã nộp, kết quả và trạng thái chấm của từng kỹ năng.</p>
                </div>
            </section>


            <section class="panel">
                <h2>Các lượt thi đã nộp</h2>
                <p class="panel-subtitle">Danh sách các lượt thi chính thức, mã dự thi, thời điểm nộp và trạng thái chấm.</p>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Tên kỳ thi</th>
                                <th>Mã ca</th>
                                <th>Mã dự thi</th>
                                <th>Ngày nộp</th>
                                <th>Trạng thái</th>
                                <th>Kết quả</th>
                            </tr>
                        </thead>
                        <tbody>
<?php if ($error !== ''): ?>
                            <tr><td colspan="6" role="alert"><?= h($error) ?></td></tr>
<?php elseif (!$history): ?>
                            <tr>
                                <td colspan="6">
                                    <div class="empty">
                                        <strong>Chưa có lịch sử bài thi</strong>
                                        <p>Sau khi bạn nộp bài thi chính thức, các lượt thi sẽ được lưu và hiển thị tại bảng này.</p>
                                    </div>
                                </td>
                            </tr>
<?php else: foreach ($history as $id => $a):
    $time = strtotime((string) ($a['ended_at'] ?: $a['submitted_at']));
    $grades = $a['grades'];
?>
                            <tr>
                                <td><strong><?= h($a['session_title'] ?: ($a['exam_title'] ?: 'Kỳ thi chính thức')) ?></strong></td>
                                <td><?= $a['session_id'] !== null ? sprintf('CA-%04d', $a['session_id']) : '—' ?></td>
                                <td><?= sprintf('DT-%06d', $id) ?></td>
                                <td><?= $time ? date('d/m/Y H:i', $time) : '—' ?></td>
                                <td>
                                    <span class="status pending">Đã nộp</span>
                                    <?php foreach (['writing' => 'Writing', 'speaking' => 'Speaking'] as $k => $label):
                                        $graded = is_numeric($grades[$k]['band'] ?? null); ?>
                                        <div class="line"><span class="status <?= $graded ? 'done' : 'wait' ?>"><?= $label ?>: <?= $graded ? 'Đã chấm' : 'Chờ chấm' ?></span></div>
                                    <?php endforeach; ?>
                                </td>
                                <td>
                                    <?php foreach (['listening' => 'Listening', 'reading' => 'Reading', 'writing' => 'Writing', 'speaking' => 'Speaking'] as $k => $label):
                                        $g = $grades[$k] ?? [];
                                        if (is_numeric($g['band'] ?? null)) $text = 'Band ' . number_format((float) $g['band'], 1);
                                        elseif (isset($g['correct_count'], $g['question_count'])) $text = (int) $g['correct_count'] . '/' . (int) $g['question_count'] . ' câu đúng';
                                        else $text = '—'; ?>
                                        <div class="line"><?= $label ?>: <strong><?= $text ?></strong></div>
                                    <?php endforeach; ?>
                                    <a class="action-link" href="ketQua.php?attempt_id=<?= $id ?>">Xem điểm &amp; nhận xét</a>
                                </td>
                            </tr>
<?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
            <a class="back-link" href="../home.php">← Quay về trang chủ</a>
        </div>
    </main>
</div>
</body>
</html>