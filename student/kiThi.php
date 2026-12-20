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

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/examSessionAccess.php';

$studentId = (int) $_SESSION['user_id'];
$_SESSION['exam_csrf'] ??= bin2hex(random_bytes(32));
$exams = [];
$listError = '';

try {
    $stmt = $con->prepare('
    SELECT es.*,a.id aid,a.submitted_at sent,
           es.started_at AS start_at,
           es.ended_at AS end_at
    FROM exam_session_registrations AS r
    INNER JOIN exam_sessions AS es
        ON es.id = r.session_id
    LEFT JOIN attempts a ON a.session_id=es.id AND a.user_id=r.user_id
    WHERE r.user_id = ?
    ORDER BY es.started_at, es.id
');
    $stmt->bind_param('i', $studentId);
    $stmt->execute();
    $exams = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    foreach ($exams as &$exam) {
        $exam['schedule'] = examSessionSchedule($exam);
    }
    unset($exam);

    $priority = ['Đang diễn ra' => 0, 'Sắp diễn ra' => 1];
    usort(
        $exams,
        static fn(array $a, array $b): int => ($priority[$a['schedule']['state']] ?? 2) <=> ($priority[$b['schedule']['state']] ?? 2)
    );
} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    http_response_code(503);
    $listError = 'Chưa tải được danh sách ca thi. Vui lòng thử lại sau.';
}
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kỳ thi của tôi | IELTS Pathway</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #f5f7fc;
            color: #1b2b47;
            font: 16px/1.5 Arial, sans-serif;
        }

        a {
            color: inherit;
            text-decoration: none;
        }

        :focus-visible {
            outline: 3px solid #788aff;
            outline-offset: 3px;
        }

        .topbar {
            background: white;
            border-bottom: 1px solid #e3e9f3;
        }

        .topbar-inner {
            max-width: 1080px;
            margin: auto;
            padding: 16px 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
        }

        .logo {
            font-size: 20px;
            font-weight: 800;
        }

        .logo span {
            color: #4656d8;
        }

        .home-link {
            color: #4656d8;
            font-size: 14px;
            font-weight: 700;
        }

        main {
            max-width: 1080px;
            margin: auto;
            padding: 30px 24px 48px;
        }

        .page-heading {
            padding: clamp(22px, 5vw, 38px);
            border-radius: 18px;
            background: linear-gradient(115deg, #293ca7, #654bc7);
            color: white;
        }

        h1 {
            margin: 0;
            font-size: clamp(28px, 5vw, 40px);
            line-height: 1.2;
        }

        .page-heading p {
            margin: 8px 0 0;
            color: #eef0ff;
        }

        .section-heading {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            flex-wrap: wrap;
            gap: 6px 16px;
            margin: 26px 0 12px;
        }

        h2 {
            margin: 0;
            font-size: 20px;
        }

        .timezone {
            margin: 0;
            color: #53627b;
            font-size: 13px;
        }

        .exam-list {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(min(100%, 300px), 1fr));
            gap: 16px;
        }

        .exam-card {
            display: flex;
            flex-direction: column;
            gap: 16px;
            padding: 20px;
            border: 1px solid #e3e9f3;
            border-top: 3px solid #d7def3;
            border-radius: 14px;
            background: white;
            box-shadow: 0 5px 18px #25375a0a;
        }

        .exam-card.is-current {
            border-top-color: #5265ed;
        }

        .exam-card h3 {
            margin: 0;
            font-size: 18px;
        }

        .schedule {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
            margin: 0;
            padding: 14px;
            border-radius: 10px;
            background: #f3f5fc;
        }

        dt {
            font-size: 13px;
            color: #53627b;
        }

        dd {
            margin: 4px 0 0;
        }

        .time {
            display: block;
            font-size: 22px;
            line-height: 1.2;
        }

        .date {
            color: #53627b;
            font-size: 13px;
        }

        .exam-status {
            align-self: flex-start;
            margin: auto 0 0;
            padding: 5px 10px;
            border-radius: 20px;
            color: #53627b;
            background: #eef1f8;
            font-size: 13px;
            font-weight: 700;
        }

        .exam-card.is-current .exam-status {
            color: #3447b8;
            background: #edf0ff;
        }

        .list-message {
            padding: 16px;
            border: 1px solid #e3e9f3;
            border-radius: 10px;
            background: white;
        }

        .list-message p {
            margin: 0;
        }

        .list-message a {
            display: inline-block;
            margin-top: 8px;
            color: #3447b8;
            font-weight: 700;
        }

        @media (max-width: 480px) {
            .topbar-inner {
                padding: 13px 16px;
            }

            main {
                padding: 18px 16px 32px;
            }
        }

        .join {
            display: inline-block;
            border: 0;
            background: #1d4ed8;
            color: white;
            border-radius: 10px;
            padding: 12px 18px;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none
        }
    </style>
</head>

<body>
    <header class="topbar">
        <div class="topbar-inner">
            <a class="logo" href="../home.php">IELTS<span>Pathway</span></a>
            <a class="home-link" href="../home.php#student-exams">Đăng ký ca thi</a>
        </div>
    </header>

    <main>
        <header class="page-heading">
            <h1>Kỳ thi của tôi</h1>
            <p>Listening 40 phút · Reading 40 phút · Writing 60 phút · Speaking 15 phút.</p>
        </header>

        <section aria-labelledby="registered-title">
            <div class="section-heading">
                <h2 id="registered-title">Ca thi đã đăng ký</h2>
                <p class="timezone">Giờ Việt Nam (UTC+7)</p>
            </div>

            <?php if ($listError !== ''): ?>
                <p class="list-message" role="alert"><?= examEscape($listError) ?></p>
            <?php elseif (!$exams): ?>
                <div class="list-message">
                    <p>Bạn chưa đăng ký ca thi nào.</p>
                    <a href="../home.php#student-exams">Xem các ca đang mở đăng ký →</a>
                </div>
            <?php else: ?>
                <div class="exam-list">
                    <?php foreach ($exams as $exam):
                        $schedule = $exam['schedule'];
                    ?>
                        <article class="exam-card <?= $schedule['state'] === 'Đang diễn ra' ? 'is-current' : '' ?>">
                            <h3><?= examEscape($exam['title']) ?></h3>
                            <dl class="schedule">
                                <div>
                                    <dt>Bắt đầu lúc</dt>
                                    <dd>
                                        <time datetime="<?= $schedule['start']->format(DATE_ATOM) ?>">
                                            <strong class="time"><?= $schedule['start']->format('H:i') ?></strong>
                                            <span class="date"><?= $schedule['start']->format('d/m/Y') ?></span>
                                        </time>
                                    </dd>
                                </div>
                                <div>
                                    <dt>Kết thúc lúc</dt>
                                    <dd>
                                        <time datetime="<?= $schedule['end']->format(DATE_ATOM) ?>">
                                            <strong class="time"><?= $schedule['end']->format('H:i') ?></strong>
                                            <span class="date"><?= $schedule['end']->format('d/m/Y') ?></span>
                                        </time>
                                    </dd>
                                </div>
                            </dl>
                            <p class="exam-status"><?= examEscape($schedule['state']) ?></p>
                            <?php if ($exam['aid']): ?>
                                <a class="join" href="thi.php?id=<?= (int)$exam['aid'] ?>"><?= $exam['sent'] ? 'Xem bài đã nộp' : 'Tiếp tục / xem trạng thái' ?></a>
                            <?php elseif ($schedule['state'] === 'Đang diễn ra' && time() < $schedule['start']->getTimestamp() + 600): ?>
                                <form method="post" action="thi.php">
                                    <input type="hidden" name="csrf" value="<?= $_SESSION['exam_csrf'] ?>">
                                    <button class="join" name="session" value="<?= (int)$exam['id'] ?>">Vào thi</button>
                                </form>
                            <?php elseif ($schedule['state'] !== 'Đã hủy' && time() >= $schedule['start']->getTimestamp() + 600): ?>
                                <strong>Vắng thi · Đã quá hạn vào ca</strong>
                            <?php else: ?>
                                <small>Vào thi trong 10 phút đầu. Tải lại trang khi đến giờ.</small>
                            <?php endif; ?>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </main>
</body>

</html>