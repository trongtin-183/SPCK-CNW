<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ../../login.php');
    exit;
}

if (($_SESSION['role'] ?? '') !== 'student') {
    http_response_code(403);
    exit('Bạn không có quyền truy cập trang này.');
}

$_SESSION['s_csrf'] ??= bin2hex(random_bytes(24));
$resume = isset($_SESSION['speaking_token']) && ($_SESSION['speaking_owner'] ?? null) === (int)$_SESSION['user_id'];
$ho_ten = $_SESSION['ho_ten'] ?? 'Thí sinh';
require_once __DIR__ . '/../../config.php';

$sql = "
    SELECT
        t.id,
        t.name,
        COUNT(q.id) AS total_lessons

    FROM topics t

    LEFT JOIN questions q
        ON t.id = q.topic_id
        AND TRIM(q.content) <> '' AND q.skill = 'speaking'
        AND q.question_type = 'speaking_prompt'
    WHERE t.id <> 11
    GROUP BY t.id, t.name

    ORDER BY t.id ASC
";

$result = $conn->query($sql);

if (!$result) {
    die("Không thể lấy danh sách chủ đề.");
}

$topics = [];

while ($row = $result->fetch_assoc()) {
    $topics[] = $row;
}
$totalTopics = count($topics);

$totalLessons = 0;
$availableTopics = 0;

foreach ($topics as $topic) {
    $totalLessons += (int)$topic['total_lessons'];

    if ($topic['total_lessons'] > 0) {
        $availableTopics++;
    }
}


function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Speaking Practice | IELTS Pathway</title>
    <style>
        :root {
            --navy: #142544;
            --primary: #526df5;
            --purple: #8559e8;
            --text: #26344d;
            --muted: #8490a5;
            --line: #edf0f6;
            --page: #f5f7fc;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            color: var(--text);
            background: var(--page);
            font-family: Arial, sans-serif;
        }

        a {
            color: inherit;
            text-decoration: none;
        }

        .layout {
            display: grid;
            grid-template-columns: 250px minmax(0, 1fr);
            min-height: 100vh;
        }

        .sidebar {
            position: sticky;
            top: 0;
            display: flex;
            flex-direction: column;
            height: 100vh;
            padding: 22px 14px;
            overflow-y: auto;
            color: #dce5f5;
            background: var(--navy);
        }

        .logo {
            display: block;
            margin: 5px 10px 25px;
            color: white;
            font-size: 20px;
            font-weight: 800;
        }

        .logo span {
            color: #93a7ff;
        }

        .nav-label {
            margin: 18px 10px 7px;
            color: #8292ad;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        .nav a,
        .sidebar-bottom a {
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 4px 0;
            padding: 11px;
            border-radius: 9px;
            color: #c1cce0;
            font-size: 13px;
            line-height: 1.4;
            transition: .2s;
        }

        .nav a span {
            flex: 0 0 18px;
            text-align: center;
        }

        .nav a:hover,
        .sidebar-bottom a:hover {
            color: white;
            background: #ffffff14;
            transform: translateX(3px);
        }

        .nav a.active {
            color: white;
            background: linear-gradient(110deg, var(--primary), var(--purple));
        }

        .sidebar-bottom {
            margin-top: auto;
            padding-top: 12px;
            border-top: 1px solid #ffffff20;
        }

        .main {
            min-width: 0;
        }

        .topbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            min-height: 70px;
            padding: 0 30px;
            border-bottom: 1px solid var(--line);
            background: white;
        }

        .user {
            color: #68758a;
            font-size: 13px;
        }

        .role {
            padding: 7px 12px;
            border-radius: 20px;
            color: var(--primary);
            background: #edf0ff;
            font-size: 11px;
            font-weight: 700;
        }

        .content {
            width: min(1150px, 100%);
            margin: auto;
            padding: 30px;
            animation: fadeUp .4s ease both;
        }

        .page-heading {
            margin-bottom: 20px;
            padding: 25px 27px;
            border-radius: 16px;
            color: white;
            background: linear-gradient(115deg, #405de3, var(--purple));
            box-shadow: 0 12px 28px #5a62de30;
        }

        .page-kicker {
            display: inline-block;
            margin-bottom: 9px;
            padding: 5px 9px;
            border: 1px solid #ffffff45;
            border-radius: 20px;
            color: white;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: .5px;
        }

        .page-heading h1 {
            margin: 0 0 8px;
            font-size: 25px;
        }

        .page-heading p {
            max-width: 650px;
            margin: 0;
            color: #e7eaff;
            font-size: 13px;
            line-height: 1.6;
        }

        .summary {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 12px;
            margin-bottom: 20px;
        }

        .summary-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 14px 16px;
            border: 1px solid var(--line);
            border-radius: 11px;
            background: white;
        }

        .summary-dot {
            width: 10px;
            height: 10px;
            flex: 0 0 10px;
            border-radius: 50%;
        }

        .summary-dot.progress {
            background: #526df5;
        }

        .summary-dot.done {
            background: #25a568;
        }

        .summary-dot.new {
            background: #d69b36;
        }

        .summary-item strong {
            display: block;
            margin-bottom: 3px;
            color: var(--navy);
            font-size: 18px;
        }

        .summary-item span:last-child {
            color: var(--muted);
            font-size: 11px;
        }

        .toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            margin-bottom: 14px;
        }

        .search-box {
            display: flex;
            align-items: center;
            gap: 9px;
            width: min(360px, 100%);
            padding: 11px 13px;
            border: 1px solid #e3e8f1;
            border-radius: 10px;
            background: white;
        }

        .search-box span {
            color: #8490a5;
            font-size: 15px;
        }

        .search-box input {
            width: 100%;
            border: 0;
            outline: 0;
            color: var(--text);
            background: transparent;
            font-size: 12px;
        }

        .search-box input::placeholder {
            color: #a0aabc;
        }

        .list-heading {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin: 20px 0 12px;
        }

        .list-heading h2 {
            margin: 0;
            color: var(--navy);
            font-size: 16px;
        }

        .list-heading span {
            color: var(--muted);
            font-size: 11px;
        }

        .lesson-list {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .lesson-row {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 135px 112px;
            align-items: center;
            gap: 18px;
            padding: 16px 18px;
            border: 1px solid var(--line);
            border-radius: 12px;
            background: white;
            box-shadow: 0 4px 13px #25375a06;
            transition: border-color .2s, transform .2s, box-shadow .2s;
        }

        .lesson-row:hover {
            transform: translateY(-2px);
            border-color: #d4dcff;
            box-shadow: 0 8px 20px #25375a0d;
        }

        .lesson-info {
            min-width: 0;
        }

        .lesson-title {
            display: block;
            margin-bottom: 5px;
            color: var(--navy);
            font-size: 14px;
            font-weight: 700;
            line-height: 1.4;
        }

        .lesson-description {
            color: var(--muted);
            font-size: 11px;
            line-height: 1.5;
        }

        .lesson-duration {
            display: inline-block;
            margin-top: 7px;
            color: #8b96a8;
            font-size: 10px;
        }

        .status {
            display: inline-flex;
            justify-content: center;
            align-items: center;
            gap: 6px;
            width: fit-content;
            min-width: 105px;
            padding: 7px 10px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 700;
            white-space: nowrap;
        }

        .status::before {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            content: "";
        }

        .status.in-progress {
            color: #4059dc;
            background: #edf0ff;
        }

        .status.in-progress::before {
            background: #526df5;
        }

        .status.completed {
            color: #218447;
            background: #e8f7ee;
        }

        .status.completed::before {
            background: #25a568;
        }

        .status.not-started {
            color: #9b6a12;
            background: #fff5df;
        }

        .status.not-started::before {
            background: #d69b36;
        }

        .lesson-action {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 104px;
            padding: 10px 13px;
            border: 0;
            border-radius: 8px;
            color: white;
            background: var(--primary);
            font-size: 11px;
            font-weight: 700;
            white-space: nowrap;
            transition: background .2s, transform .2s;
        }

        .lesson-action:hover {
            transform: translateY(-1px);
            background: #4059dc;
        }

        .lesson-action.review {
            color: #526df5;
            background: #eef1ff;
        }

        .lesson-action.review:hover {
            background: #e1e7ff;
        }

        .no-results {
            display: none;
            padding: 25px 18px;
            border: 1px dashed #d9e0eb;
            border-radius: 12px;
            color: var(--muted);
            background: #fbfcff;
            text-align: center;
            font-size: 12px;
        }

        .back-link {
            display: inline-block;
            margin-top: 22px;
            color: var(--primary);
            font-size: 12px;
            font-weight: 700;
        }

        .detail-panel {
            padding: 22px;
            border: 1px solid var(--line);
            border-radius: 14px;
            background: white;
            box-shadow: 0 5px 15px #25375a07;
        }

        .detail-panel h2 {
            margin: 0 0 8px;
            color: var(--navy);
            font-size: 20px;
        }

        .detail-panel p {
            color: var(--muted);
            font-size: 13px;
            line-height: 1.6;
        }

        .detail-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 9px;
            margin-top: 18px;
        }

        .notice {
            margin-top: 15px;
            padding: 13px 15px;
            border-radius: 9px;
            color: #66748a;
            background: #f5f7fc;
            font-size: 11px;
            line-height: 1.6;
        }

        .secondary-link {
            display: inline-flex;
            align-items: center;
            padding: 10px 14px;
            border-radius: 8px;
            color: var(--primary);
            background: #eef1ff;
            font-size: 11px;
            font-weight: 700;
        }

        @keyframes fadeUp {
            from {
                opacity: 0;
                transform: translateY(10px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @media (prefers-reduced-motion: reduce) {

            *,
            *::before,
            *::after {
                animation: none !important;
                transition: none !important;
            }
        }

        @media (max-width: 900px) {
            .layout {
                grid-template-columns: 215px minmax(0, 1fr);
            }

            .content {
                padding: 22px;
            }

            .lesson-row {
                grid-template-columns: minmax(0, 1fr) 120px 105px;
                gap: 12px;
            }
        }

        @media (max-width: 650px) {
            .layout {
                display: block;
            }

            .sidebar {
                position: static;
                height: auto;
                padding: 14px;
            }

            .logo {
                margin: 4px 8px 12px;
            }

            .nav {
                display: flex;
                gap: 4px;
                overflow-x: auto;
            }

            .nav-label,
            .sidebar-bottom {
                display: none;
            }

            .nav a {
                flex: 0 0 auto;
                white-space: nowrap;
            }

            .topbar {
                padding: 0 16px;
            }

            .content {
                padding: 16px;
            }

            .page-heading {
                padding: 21px;
            }

            .page-heading h1 {
                font-size: 22px;
            }

            .summary {
                gap: 7px;
            }

            .summary-item {
                gap: 7px;
                padding: 11px 9px;
            }

            .summary-item strong {
                font-size: 16px;
            }

            .summary-item span:last-child {
                font-size: 9px;
            }

            .lesson-row {
                grid-template-columns: minmax(0, 1fr) auto;
                gap: 10px 12px;
                padding: 14px;
            }

            .lesson-info {
                grid-column: 1 / -1;
            }

            .lesson-row .status {
                grid-column: 1;
                grid-row: 2;
            }

            .lesson-action {
                grid-column: 2;
                grid-row: 2;
            }

            .toolbar {
                align-items: stretch;
            }

            .search-box {
                width: 100%;
            }
        }

        @media (max-width: 390px) {
            .summary-item {
                flex-direction: column;
                align-items: flex-start;
            }

            .lesson-row {
                padding: 12px;
            }
        }

        .topic-stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 28px;
        }

        .topic-stat {
            background: white;
            padding: 24px;
            border-radius: 16px;
            border: 1px solid #e2e8f0;
        }

        .topic-stat strong {
            display: block;
            font-size: 30px;
            color: #2563eb;
            margin-bottom: 6px;
        }

        .topic-stat span {
            color: #64748b;
            font-size: 14px;
        }

        .lesson-action {
            border: none;
            cursor: pointer;
            font-family: inherit;
        }

        .disabled-btn {
            background: #cbd5e1 !important;
            color: #64748b !important;
            cursor: not-allowed;
        }

        .lesson-row form {
            margin: 0;
        }

        @media (max-width: 768px) {
            .topic-stats {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>
    <div class="layout">
        <aside class="sidebar">
            <a class="logo" href="../../home.php">IELTS<span>Pathway</span></a>

            <nav class="nav">
                <p class="nav-label">Tổng quan</p>
                <a href="../../home.php"><span>⌂</span>Trang chủ</a>

                <p class="nav-label">Học tập</p>
                <a href="luyenTap.php"><span>✎</span>Luyện tập</a>
                <a href="L.php"><span>▤</span>Listening</a>
                <a href="R.php"><span>▤</span>Reading</a>
                <a href="W.php"><span>✎</span>Writing</a>
                <a class="active" href="S.php"><span>◉</span>Speaking</a>

                <p class="nav-label">Thi chính thức</p>
                <a href="../kiThi.php"><span>▣</span>Kỳ thi của tôi</a>

                <a href="../ketQua.php"><span>▦</span>Kết quả & nhận xét</a>
                <a href="../lichSu.php"><span>◷</span>Lịch sử bài thi</a>
            </nav>

            <div class="sidebar-bottom">
                <a href="../hoSo.php">⚙ &nbsp; Hồ sơ cá nhân</a>
                <a href="../../logout.php">⇥ &nbsp; Đăng xuất</a>
            </div>
        </aside>

        <main class="main">
            <header class="topbar">
                <span class="user">Xin chào, <strong><?= e($ho_ten) ?></strong></span>
                <span class="role">THÍ SINH</span>
            </header>

            <div class="content">
                <section class="page-heading">
                    <span class="page-kicker">
                        IELTS PATHWAY · THÍ SINH
                    </span>

                    <h1>Speaking Practice</h1>
                    <?php if ($resume): ?>
                    <a style="color:inherit;text-decoration:underline" href="lamBaiNoi.php">Tiếp tục bài nói đang làm</a>
                    <?php endif; ?>

                    <p>
                        Chọn chủ đề yêu thích để bắt đầu luyện nói.
                        Hệ thống sẽ chọn ngẫu nhiên một đề thuộc chủ đề đó.
                    </p>
                </section>
                <div class="topic-stats">

                    <div class="topic-stat">
                        <strong><?= $totalTopics ?></strong>
                        <span>Tổng chủ đề</span>
                    </div>

                    <div class="topic-stat">
                        <strong><?= $totalLessons ?></strong>
                        <span>Tổng bài nói</span>
                    </div>

                    <div class="topic-stat">
                        <strong><?= $availableTopics ?></strong>
                        <span>Chủ đề có bài nói</span>
                    </div>

                </div>
                <div class="lesson-list">

                    <?php foreach ($topics as $topic): ?>

                        <article class="lesson-row">

                            <div>
                                <h3 class="lesson-title">
                                    <?= e($topic['name']) ?>
                                </h3>

                                <div class="lesson-description">
                                    Luyện nói theo chủ đề
                                    <?= e($topic['name']) ?>
                                </div>

                                <span class="lesson-duration">
                                    <?= (int)$topic['total_lessons'] ?> đề thi
                                </span>
                            </div>

                            <?php if ($topic['total_lessons'] > 0): ?>

                                <span class="status completed">
                                    Có thể luyện tập
                                </span>

                                <form action="randomBaiNoi.php" method="POST" <?= $resume ? 'onsubmit="return confirm(&quot;Bắt đầu đề mới sẽ kết thúc lượt đang làm. Tiếp tục?&quot;)"' : '' ?>>
                                    <input type="hidden" name="csrf" value="<?= e($_SESSION['s_csrf']) ?>">

                                    <input
                                        type="hidden"
                                        name="topic_id"
                                        value="<?= (int)$topic['id'] ?>">

                                    <button
                                        type="submit"
                                        class="lesson-action">
                                        Bắt đầu
                                    </button>

                                </form>

                            <?php else: ?>

                                <span class="status not-started">
                                    Chưa có đề
                                </span>

                                <button
                                    class="lesson-action disabled-btn"
                                    disabled>
                                    Chưa khả dụng
                                </button>

                            <?php endif; ?>

                        </article>

                    <?php endforeach; ?>

                </div>

                <a class="back-link" href="luyenTap.php">← Quay về Luyện tập</a>
            </div>
        </main>
    </div>
</body>

</html>