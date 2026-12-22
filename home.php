<?php
session_start();
require_once __DIR__ . '/database.php';
$con->query("SET time_zone='+07:00'");
$_SESSION['exam_csrf'] ??= bin2hex(random_bytes(32));
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$role = $_SESSION['role'] ?? '';
$ho_ten = $_SESSION['ho_ten'] ?? ($role === 'teacher' ? 'Giảng viên' : ($role === 'student' ? 'Thí sinh' : 'Quản trị viên'));

$adminCounts = ['student' => 0, 'teacher' => 0];
if ($role === 'admin') {
    $sql = "SELECT role, COUNT(*) AS total
            FROM users
            WHERE role IN ('student', 'teacher')
            GROUP BY role";

    $result = $con->query($sql);

    while ($row = $result->fetch_assoc()) {
        $adminCounts[$row['role']] = (int) $row['total'];
    }
}

$studentCount = 0;
$submittedCount = 0;
$pendingCount = 0;
if ($role === 'teacher') {
    $sql = "SELECT COUNT(*) AS total FROM users WHERE role = 'student'";
    $kq = mysqli_query($con, $sql);
    if ($kq) {
        $studentCount = (int) $kq->fetch_assoc()['total'];
    }

    // Mỗi lượt thi hoặc luyện tập đã nộp được tính là một bài.
    $sql = "SELECT COUNT(*) AS total
            FROM attempts
            WHERE submitted_at IS NOT NULL";
    $kq = mysqli_query($con, $sql);
    if ($kq) {
        $submittedCount = (int) $kq->fetch_assoc()['total'];
    }

    // Mỗi phần Writing/Speaking chưa có band được tính là một phần chờ chấm.
    $sql = "SELECT COUNT(*) AS total
            FROM attempts AS a
            JOIN attempt_sections AS s ON s.attempt_id = a.id
            LEFT JOIN grades AS g ON g.attempt_id = a.id AND g.skill = s.skill
            WHERE a.submitted_at IS NOT NULL
              AND s.skill IN ('writing', 'speaking')
              AND g.band IS NULL";
    $kq = mysqli_query($con, $sql);
    if ($kq) {
        $pendingCount = (int) $kq->fetch_assoc()['total'];
    }
}

$studentExams = []; //mang ca thi
$examTimezone = new DateTimeZone('Asia/Ho_Chi_Minh');
$flashMessage = ''; //biến thông báo
$flashType = 'success';
if ($role === 'student') {
    $studentId = $_SESSION['user_id'];
    if ((!is_int($studentId) && !is_string($studentId)) || trim((string) $studentId) === '') {
        exit('Phiên đăng nhập không hợp lệ. Vui lòng đăng nhập lại.');
    }
    $studentId = (string) $studentId;
    $check = $con->prepare("SELECT id FROM users WHERE id = ? AND role = 'student'");
    $check->bind_param('s', $studentId);
    $check->execute();
    $account = $check->get_result()->fetch_assoc();
    $check->close();
    if (!$account || (string) $account['id'] !== $studentId) {
        exit('Không tìm thấy tài khoản thí sinh khớp với phiên hiện tại. Vui lòng đăng nhập lại hoặc liên hệ quản trị viên.');
    }
    // Xử lý đăng ký ca thi
    if ($_SERVER['REQUEST_METHOD'] === 'POST'  && isset($_POST['register_session_id'])) {
        $sessionId = (int) $_POST['register_session_id'];
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        try {
            // BƯỚC 1: Bắt đầu giao dịch với database
            $con->begin_transaction();
            if (!is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['exam_csrf'], $_POST['csrf'])) throw new DomainException('Tải lại trang để đăng ký.');
            // Xử lý lần lượt các yêu cầu đăng ký của cùng một thí sinh.
            $stmt = $con->prepare("SELECT id FROM users WHERE id = ? AND role = 'student' FOR UPDATE");
            $stmt->bind_param("s", $studentId);
            $stmt->execute();
            $student = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if (!$student) {
                throw new DomainException('Tài khoản thí sinh không còn hợp lệ. Vui lòng đăng nhập lại.');
            }

            // BƯỚC 2: Kiểm tra ca thi có tồn tại không
            $sql = "SELECT * FROM exam_sessions WHERE id = ? FOR UPDATE";
            $stmt = $con->prepare($sql);
            $stmt->bind_param("i", $sessionId);
            $stmt->execute();
            $result = $stmt->get_result();
            $session = $result->fetch_assoc();
            $stmt->close();

            if (!$session) {
                $con->rollback();
                echo "Ca thi không tồn tại.";
                exit;
            }

            // BƯỚC 3: Kiểm tra trạng thái và giờ kết thúc của ca thi
            $status = strtolower(trim((string) $session['status']));
            if (in_array($status, ['cancelled', 'canceled'], true)) {
                throw new DomainException('Ca thi đã bị hủy.');
            }

            $endTime = new DateTimeImmutable($session['ended_at'], $examTimezone);
            $currentTime = new DateTimeImmutable('now', $examTimezone);
            if ($currentTime >= (new DateTimeImmutable($session['started_at'], $examTimezone))->modify('+10 minutes')) throw new DomainException('Đã hết hạn vào thi.');
            if (in_array($status, ['closed', 'ended', 'completed'], true) || $endTime <= $currentTime) {
                throw new DomainException('Ca thi đã kết thúc hoặc đóng đăng ký.');
            }

            // BƯỚC 4: Kiểm tra thí sinh đã đăng ký chưa
            $sql = "SELECT * FROM exam_session_registrations WHERE session_id = ? AND user_id = ?";

            $stmt = $con->prepare($sql);
            $stmt->bind_param("is", $sessionId, $studentId);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows > 0) {
                throw new DomainException("Bạn đã đăng ký ca thi này rồi.");
            }

            $stmt->close();


            // Hai ca liền nhau được phép có chung mốc kết thúc và bắt đầu.
            $sql = "SELECT es.title, es.started_at, es.ended_at
        FROM exam_session_registrations r
        JOIN exam_sessions es ON es.id = r.session_id
        WHERE r.user_id = ?
          AND es.started_at < ?
          AND es.ended_at > ?
          AND LOWER(TRIM(COALESCE(es.status, '')))
              NOT IN ('cancelled', 'canceled')
          AND NOT EXISTS (
              SELECT 1
              FROM attempts a
              WHERE a.session_id = es.id
                AND a.user_id = r.user_id
                AND a.submitted_at IS NOT NULL
          )
        LIMIT 1";
            $stmt = $con->prepare($sql);
            $stmt->bind_param("sss", $studentId, $session['ended_at'], $session['started_at']);
            $stmt->execute();
            $conflict = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if ($conflict) {
                $from = new DateTimeImmutable($conflict['started_at'], $examTimezone);
                $to = new DateTimeImmutable($conflict['ended_at'], $examTimezone);
                throw new DomainException(sprintf(
                    'Không thể đăng ký vì trùng thời gian với ca thi “%s” bạn đã đăng ký (từ %s đến %s).',
                    $conflict['title'],
                    $from->format('H:i d/m/Y'),
                    $to->format('H:i d/m/Y')
                ));
            }

            // BƯỚC 5: Đếm số người đã đăng ký ca thi
            $sql = "SELECT COUNT(*) AS total
            FROM exam_session_registrations
            WHERE session_id = ?";

            $stmt = $con->prepare($sql);
            $stmt->bind_param("i", $sessionId);
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc();
            $registered = $row['total'];

            $stmt->close();


            // BƯỚC 6: Kiểm tra ca thi còn chỗ không
            if ($registered >= $session['capacity']) {
                throw new DomainException("Ca thi đã đủ số lượng thí sinh.");
            }


            // BƯỚC 7: Lưu thông tin đăng ký vào database
            $sql = "INSERT INTO exam_session_registrations
            (session_id, user_id, registered_at)
            VALUES (?, ?, NOW())";

            $stmt = $con->prepare($sql);
            $stmt->bind_param("is", $sessionId, $studentId);
            $stmt->execute();
            $stmt->close();

            // BƯỚC 8: Xác nhận đăng ký thành công
            $con->commit();

            $_SESSION['flash_message'] = "Đăng ký ca thi thành công!";
            $_SESSION['flash_type'] = 'success';
        } catch (Throwable $e) {
            // Nếu có lỗi thì hủy giao dịch
            $con->rollback();
            // Lưu thông báo lỗi
            if ($e instanceof DomainException) {
                $_SESSION['flash_message'] = $e->getMessage();
            } else {
                error_log('register_session: ' . $e->getMessage());
                $_SESSION['flash_message'] = 'Không thể đăng ký ca thi. Vui lòng thử lại hoặc liên hệ quản trị viên.';
            }
            $_SESSION['flash_type'] = 'error';
        }

        header("Location: home.php#student-exams");
        exit;
    }
    // Lấy danh sách ca thi và số người đã đăng ký
    $sqlExams = "
        SELECT
            es.id,
            es.title,
            es.started_at,
            es.ended_at,
            es.capacity,
            es.status,
            COUNT(esr.user_id) AS registered_count,
            MAX(
                CASE
                    WHEN esr.user_id = ?
                    THEN 1 ELSE 0
                END
            ) AS is_registered

        FROM exam_sessions es

        LEFT JOIN exam_session_registrations esr
            ON es.id = esr.session_id

        GROUP BY
            es.id,
            es.title,
            es.started_at,
            es.ended_at,
            es.capacity,
            es.status

        ORDER BY es.started_at ASC
    ";

    $stmt = $con->prepare($sqlExams);

    $stmt->bind_param("s", $studentId);
    $stmt->execute();
    $resultExams = $stmt->get_result();

    while ($row = $resultExams->fetch_assoc()) {
        $studentExams[] = $row;
    }

    $stmt->close();
}
// Lấy thông báo sau khi đăng ký
if (isset($_SESSION['flash_message'])) {
    $flashMessage = $_SESSION['flash_message'];
    $flashType = $_SESSION['flash_type'] ?? 'success';

    unset($_SESSION['flash_message']);
    unset($_SESSION['flash_type']);
}

?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Trang chủ | IELTS Pathway</title>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            color: #26344d;
            background: #f5f7fc;
        }

        a {
            text-decoration: none;
        }

        .layout {
            min-height: 100vh;
            display: grid;
            grid-template-columns: 250px 1fr;
        }

        .sidebar {
            position: sticky;
            top: 0;
            height: 100vh;
            padding: 22px 14px;
            display: flex;
            flex-direction: column;
            overflow-y: auto;
            color: #dce5f5;
            background: #142544;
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
            gap: 10px;
            align-items: center;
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
            background: linear-gradient(110deg, #526df5, #8559e8);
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
            height: 70px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 30px;
            border-bottom: 1px solid #edf0f6;
            background: white;
        }

        .topbar strong {
            color: #142544;
            font-size: 14px;
        }

        .user {
            color: #68758a;
            font-size: 20px;
        }

        .content {
            width: min(1200px, 100%);
            margin: auto;
            padding: 30px;
            animation: fadeUp .45s ease both;
        }

        .welcome {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            margin-bottom: 20px;
            padding: 25px;
            border-radius: 16px;
            color: white;
            background: linear-gradient(115deg, #405de3, #8559e8);
            box-shadow: 0 12px 28px #5a62de30;
        }

        .welcome h1 {
            margin: 0 0 8px;
            font-size: 25px;
        }

        .welcome p {
            margin: 0;
            color: #e7eaff;
            font-size: 13px;
        }

        .btn {
            display: inline-block;
            padding: 11px 15px;
            border-radius: 9px;
            color: #4b5fd1;
            background: white;
            font-size: 12px;
            font-weight: 700;
            transition: .2s;
        }

        .btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 18px #26327d35;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 14px;
            margin-bottom: 18px;
        }

        .stat,
        .panel {
            padding: 19px;
            border: 1px solid #edf0f6;
            border-radius: 13px;
            background: white;
            box-shadow: 0 5px 15px #25375a07;
        }

        .stat {
            transition: .2s;
        }

        .stat:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 22px #25375a11;
        }

        .stat small {
            color: #8490a5;
            font-size: 12px;
        }

        .stat strong {
            display: block;
            margin-top: 8px;
            color: #142544;
            font-size: 24px;
        }

        .panel h2 {
            margin: 0 0 15px;
            color: #142544;
            font-size: 16px;
        }

        .shortcuts {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
        }

        .shortcut {
            padding: 15px;
            border: 1px solid #edf0f6;
            border-radius: 10px;
            color: #34425b;
            transition: .2s;
        }

        .shortcut:hover {
            border-color: #cbd4ff;
            background: #fafbff;
            transform: translateY(-2px);
        }

        .shortcut strong {
            display: block;
            margin-bottom: 5px;
            font-size: 13px;
        }

        .shortcut small {
            color: #8490a5;
            font-size: 11px;
        }

        .student-view {
            min-height: 100vh;
            padding: 20px;
        }

        .logout {
            padding: 11px 16px;
            border-radius: 9px;
            color: white;
            background: #526df5;
            font-size: 13px;
        }

        @keyframes fadeUp {
            from {
                opacity: 0;
                transform: translateY(12px);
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

        @media (max-width: 800px) {
            .layout {
                grid-template-columns: 215px 1fr;
            }

            .content {
                padding: 20px;
            }
        }

        @media (max-width: 650px) {
            .layout {
                display: block;
            }

            .sidebar {
                position: static;
                height: auto;
            }

            .nav {
                display: flex;
                overflow-x: auto;
                gap: 4px;
            }

            .nav-label,
            .sidebar-bottom {
                display: none;
            }

            .nav a {
                flex: 0 0 auto;
            }

            .stats {
                grid-template-columns: 1fr;
            }

            .welcome {
                align-items: flex-start;
                flex-direction: column;
            }
        }

        @media (max-width: 450px) {
            .shortcuts {
                grid-template-columns: 1fr;
            }

            .content {
                padding: 14px;
            }
        }


        .student-top-actions {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .student-role {
            display: inline-flex;
            align-items: center;
            padding: 7px 12px;
            border-radius: 20px;
            color: #526df5;
            background: #edf0ff;
            font-size: 11px;
            font-weight: 700;
            white-space: nowrap;
        }

        .student-section {
            margin-top: 25px;
        }

        .student-section-head {
            display: flex;
            justify-content: space-between;
            align-items: end;
            gap: 14px;
            margin-bottom: 13px;
        }

        .student-section-head h2 {
            margin: 0 0 5px;
            color: #142544;
            font-size: 17px;
        }

        .student-section-head p {
            margin: 0;
            color: #8490a5;
            font-size: 12px;
            line-height: 1.5;
        }

        /* Danh sách ca thi: tối đa 3 thẻ mỗi dòng */
        .student-exam-list {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 18px;
        }

        /* Thẻ ca thi */
        .student-exam-card {
            display: flex;
            flex-direction: column;
            gap: 12px;
            padding: 20px;
            border: 1px solid #edf0f6;
            border-radius: 15px;
            background: white;
            box-shadow: 0 5px 15px #25375a08;
            transition: .2s;
            min-width: 0;
        }

        .student-exam-card:hover {
            transform: translateY(-4px);
            border-color: #cbd4ff;
            box-shadow: 0 10px 25px #25375a12;
        }

        .student-exam-card h3 {
            margin: 0;
            color: #142544;
            font-size: 17px;
            line-height: 1.5;
        }

        .student-exam-meta {
            color: #68758a;
            font-size: 12px;
            line-height: 1.8;
        }

        .student-exam-facts {
            display: flex;
            flex-wrap: wrap;
            gap: 7px;
        }

        .student-exam-facts span {
            padding: 8px 10px;
            border-radius: 8px;
            color: #52617a;
            background: #f5f7fc;
            font-size: 11px;
        }

        .student-status {
            display: inline-block;
            width: fit-content;
            padding: 6px 11px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
        }

        .student-status.open {
            color: #218447;
            background: #e8f7ee;
        }

        .student-status.submitted {
            color: #69758a;
            background: #eef1f6;
        }

        .student-status.ended {
            color: #cf3c3c;
            background: #fdecec;
        }

        .student-exam-action {
            margin-top: auto;
        }

        .student-action {
            display: block;
            width: 100%;
            padding: 12px;
            border: none;
            border-radius: 9px;
            color: white;
            background: linear-gradient(110deg, #526df5, #8559e8);
            font-size: 12px;
            font-weight: 700;
            text-align: center;
            cursor: pointer;
            transition: .2s;
        }

        .student-action:hover {
            opacity: .9;
            transform: translateY(-2px);
        }

        .student-action:disabled {
            color: #68758a;
            background: #e9edf4;
            cursor: not-allowed;
            transform: none;
        }

        .student-empty {
            grid-column: 1 / -1;
            padding: 30px;
            border: 1px dashed #d9e0eb;
            border-radius: 12px;
            background: #fbfcff;
            text-align: center;
        }

        .student-empty strong {
            display: block;
            margin-bottom: 8px;
            color: #34425b;
            font-size: 14px;
        }

        .student-empty p {
            margin: 0;
            color: #8490a5;
            font-size: 12px;
        }

        /* Thông báo đăng ký */
        .exam-message {
            margin-bottom: 15px;
            padding: 12px 15px;
            border-radius: 9px;
            font-size: 13px;
        }

        .exam-message.success {
            color: #218447;
            background: #e8f7ee;
        }

        .exam-message.error {
            color: #c03939;
            background: #fdecec;
        }

        /* Responsive */
        @media (max-width: 1000px) {
            .student-exam-list {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 650px) {
            .student-exam-list {
                grid-template-columns: 1fr;
            }
        }

        .student-exam-card {
            display: grid;
            grid-template-columns: minmax(210px, 1.15fr) minmax(260px, 1fr) auto;
            align-items: center;
            gap: 18px;
            padding: 18px;
            border: 1px solid #edf0f6;
            border-radius: 13px;
            background: white;
            box-shadow: 0 5px 15px #25375a07;
        }

        .student-exam-card h3 {
            margin: 7px 0;
            color: #142544;
            font-size: 15px;
        }

        .student-exam-meta {
            color: #8490a5;
            font-size: 11px;
            line-height: 1.8;
        }

        .student-status {
            display: inline-block;
            padding: 5px 9px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 700;
        }

        .student-status.open {
            color: #218447;
            background: #e8f7ee;
        }

        .student-status.upcoming {
            color: #9b6a12;
            background: #fff5df;
        }

        .student-status.progress {
            color: #365cc7;
            background: #eaf0ff;
        }

        .student-status.submitted {
            color: #69758a;
            background: #eef1f6;
        }

        .student-exam-facts,
        .student-exam-skills {
            display: flex;
            flex-wrap: wrap;
            gap: 7px;
        }

        .student-exam-facts {
            margin-bottom: 9px;
        }

        .student-exam-facts span,
        .student-exam-skills span {
            display: inline-block;
            padding: 7px 9px;
            border-radius: 7px;
            color: #59677e;
            background: #f5f7fc;
            font-size: 10px;
        }

        .student-exam-action {
            text-align: right;
        }

        .student-action {
            display: inline-block;
            padding: 10px 13px;
            border-radius: 8px;
            color: white;
            background: #526df5;
            font-size: 11px;
            font-weight: 700;
            text-align: center;
            white-space: nowrap;
            transition: .2s;
        }

        .student-action:hover {
            background: #4059dc;
            transform: translateY(-2px);
        }

        .student-action.secondary {
            color: #526df5;
            background: #eef1ff;
        }

        .student-empty {
            padding: 25px 20px;
            border: 1px dashed #d9e0eb;
            border-radius: 12px;
            background: #fbfcff;
            text-align: center;
        }

        .student-empty strong {
            display: block;
            margin-bottom: 7px;
            color: #34425b;
            font-size: 13px;
        }

        .student-empty p {
            max-width: 650px;
            margin: 0 auto;
            color: #8490a5;
            font-size: 12px;
            line-height: 1.6;
        }

        .student-welcome-btn {
            white-space: nowrap;
        }

        @media (max-width: 1050px) {
            .student-exam-card {
                grid-template-columns: minmax(0, 1fr) auto;
            }

            .student-exam-middle {
                grid-column: 1;
            }

            .student-exam-action {
                grid-column: 2;
                grid-row: 1 / span 2;
            }
        }

        @media (max-width: 650px) {
            .student-exam-card {
                grid-template-columns: 1fr;
            }

            .student-exam-middle,
            .student-exam-action {
                grid-column: auto;
                grid-row: auto;
            }

            .student-exam-action {
                text-align: left;
            }

            .student-section-head {
                align-items: flex-start;
                flex-direction: column;
            }

            .student-welcome-btn {
                white-space: normal;
            }
        }

        @media (max-width: 450px) {
            .student-role {
                display: none;
            }
        }

        /* ===== FIX GIAO DIỆN THẺ CA THI ===== */

        /* Danh sách: tối đa 3 thẻ mỗi dòng */
        .student-exam-list {
            display: grid !important;
            grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
            gap: 20px;
            width: 100%;
            min-width: 0;
        }

        /* Khung thẻ */
        .student-exam-card {
            display: flex !important;
            flex-direction: column !important;
            align-items: stretch !important;
            gap: 14px !important;

            width: 100%;
            min-width: 0;
            max-width: 100%;

            padding: 20px;
            border: 1px solid #edf0f6;
            border-radius: 15px;
            background: white;

            box-shadow: 0 5px 15px #25375a08;
            transition: .2s;
            overflow: hidden;
        }

        .student-exam-card:hover {
            transform: translateY(-3px);
            border-color: #cbd4ff;
        }

        /* Tiêu đề */
        .student-exam-card h3 {
            display: block;
            width: 100%;
            min-width: 0;
            margin: 0;

            color: #142544;
            font-size: 17px;
            line-height: 1.5;
            overflow-wrap: anywhere;
        }

        /* Giờ mở và giờ kết thúc */
        .student-exam-meta {
            display: flex !important;
            flex-direction: column !important;
            gap: 7px;

            width: 100%;
            min-width: 0;

            color: #68758a;
            font-size: 12px;
            line-height: 1.6;
            overflow-wrap: anywhere;
        }

        .student-exam-meta strong {
            color: #34425b;
        }

        /* Sức chứa */
        .student-exam-facts {
            display: flex !important;
            flex-wrap: wrap;
            width: 100%;
            min-width: 0;
        }

        .student-exam-facts span {
            display: inline-block;
            max-width: 100%;
            padding: 8px 10px;

            border-radius: 8px;
            color: #52617a;
            background: #f5f7fc;

            font-size: 11px;
            line-height: 1.5;
            overflow-wrap: anywhere;
        }

        /* Trạng thái */
        .student-status {
            display: inline-block;
            width: fit-content;
            max-width: 100%;
            padding: 6px 11px;

            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
        }

        .student-status.open {
            color: #218447;
            background: #e8f7ee;
        }

        .student-status.ended {
            color: #cf3c3c;
            background: #fdecec;
        }

        .student-status.cancelled {
            color: #9c2d46;
            background: #fce8ef;
        }

        /* Nút đăng ký */
        .student-exam-action {
            display: block !important;
            width: 100%;
            min-width: 0;
            margin-top: auto;
            text-align: left !important;
        }

        .student-exam-action form {
            display: block;
            width: 100%;
        }

        .student-action {
            display: block;
            width: 100%;
            min-width: 0;

            padding: 12px;
            border: none;
            border-radius: 9px;

            color: white;
            background: linear-gradient(110deg, #526df5, #8559e8);

            font-size: 12px;
            font-weight: 700;
            text-align: center;
            white-space: normal;
            cursor: pointer;
        }

        .student-action:disabled {
            color: #68758a;
            background: #e9edf4;
            cursor: not-allowed;
        }

        /* Không để nội dung bên trong tràn khỏi thẻ */
        .student-exam-card>* {
            min-width: 0;
            max-width: 100%;
        }

        /* Máy tính bảng: 2 thẻ mỗi dòng */
        @media (max-width: 1000px) {
            .student-exam-list {
                grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
            }
        }

        /* Điện thoại: 1 thẻ mỗi dòng */
        @media (max-width: 650px) {
            .student-exam-list {
                grid-template-columns: 1fr !important;
            }
        }
    </style>
</head>

<body>
    <!-- ===== GIAO DIỆN TRANG ADMIN ===== -->
    <?php if ($role === 'admin'): ?>
        <div class="layout">
            <aside class="sidebar">
                <a class="logo" href="home.php">IELTS<span>Pathway</span></a>

                <nav class="nav">
                    <p class="nav-label">Tổng quan</p>
                    <a class="active" href="home.php"><span>⌂</span>Trang chủ</a>

                    <p class="nav-label">Quản lý tài khoản</p>
                    <a href="admin/users.php">
                        <span>☷</span>Danh sách tài khoản
                    </a>
                    <a href="admin/user_create.php">
                        <span>＋</span>Tạo tài khoản
                    </a>
                </nav>

                <div class="sidebar-bottom">
                    <a href="logout.php">⇥ &nbsp; Đăng xuất</a>
                </div>
            </aside>

            <main class="main">
                <header class="topbar">
                    <span class="user">
                        Xin chào, <?= htmlspecialchars($ho_ten, ENT_QUOTES, 'UTF-8') ?>
                    </span>
                </header>

                <div class="content">
                    <section class="welcome">
                        <div>
                            <h1>Trang quản trị</h1>
                            <p>Theo dõi và quản lý tài khoản thí sinh, giảng viên.</p>
                        </div>
                        <a class="btn" href="admin/user_create.php">
                            ＋ Tạo tài khoản
                        </a>
                    </section>

                    <section class="stats">
                        <article class="stat">
                            <small>Tổng tài khoản thí sinh và giảng viên</small>
                            <strong><?= array_sum($adminCounts) ?></strong>
                        </article>

                        <article class="stat">
                            <small>Tổng số thí sinh</small>
                            <strong><?= $adminCounts['student'] ?></strong>
                        </article>

                        <article class="stat">
                            <small>Tổng số giảng viên</small>
                            <strong><?= $adminCounts['teacher'] ?></strong>
                        </article>
                    </section>

                    <section class="panel">
                        <h2>Truy cập nhanh</h2>

                        <div class="shortcuts">
                            <a class="shortcut" href="admin/users.php">
                                <strong>Danh sách tài khoản</strong>
                                <small>Xem hồ sơ và đổi mật khẩu tài khoản</small>
                            </a>

                            <a class="shortcut" href="admin/user_create.php">
                                <strong>Tạo tài khoản</strong>
                                <small>Cấp tài khoản thí sinh hoặc giảng viên</small>
                            </a>
                        </div>
                    </section>
                </div>
            </main>
        </div>

        <!-- ===== GIAO DIỆN TRANG GIÁO VIÊN ===== -->
    <?php elseif ($role === 'teacher'): ?>
        <div class="layout">
            <aside class="sidebar">
                <a class="logo" href="home.php">IELTS<span>Pathway</span></a>
                <nav class="nav">
                    <p class="nav-label">Tổng quan</p>
                    <a class="active" href="home.php"><span>⌂</span>Trang chủ</a>

                    <p class="nav-label">Quản lý</p>
                    <a href="teacher/students.php"><span>♙</span>Quản lý sinh viên</a>
                    <a href="teacher/submissions.php"><span>▤</span>Luyện tập và chấm điểm</a>
                    <a href="teacher/questions.php"><span>☷</span>Ngân hàng câu hỏi</a>
                    <a href="teacher/exams.php"><span>▦</span>Ngân hàng đề thi</a>
                    <a href="teacher/sessions.php"><span>◷</span>Kỳ thi chính thức</a>
                </nav>

                <div class="sidebar-bottom">
                    <a href="teacher/profile.php">⚙ &nbsp; Hồ sơ giảng viên</a>
                    <a href="logout.php">⇥ &nbsp; Đăng xuất</a>
                </div>
            </aside>

            <main class="main">
                <header class="topbar">
                    <span class="user">Xin chào, <?= htmlspecialchars($ho_ten) ?></span>
                </header>

                <div class="content">
                    <section class="welcome">
                        <div>
                            <h1>Chào mừng, <?= htmlspecialchars($ho_ten) ?> 👋</h1>
                            <p>Theo dõi sinh viên, bài nộp và các kỳ thi tại đây.</p>
                        </div>
                        <a class="btn" href="teacher/sessions.php">Quản lý kỳ thi →</a>
                    </section>

                    <section class="stats">
                        <article class="stat"><small>Tổng số tài khoản sinh viên</small><strong><?= $studentCount ?></strong></article>
                        <article class="stat"><small title="Mỗi lượt thi hoặc luyện tập đã nộp tính là một bài, gồm cả chờ chấm và đã chấm">Tổng số bài đã nộp</small><strong><?= $submittedCount ?></strong></article>
                        <article class="stat"><small title="Mỗi phần Writing hoặc Speaking đã nộp nhưng chưa có điểm band">Phần Writing/Speaking chờ chấm</small><strong><?= $pendingCount ?></strong></article>
                    </section>

                    <section class="panel">
                        <h2>Truy cập nhanh</h2>
                        <div class="shortcuts">
                            <a class="shortcut" href="teacher/students.php"><strong>Quản lý sinh viên</strong><small>Xem danh sách và hồ sơ học viên</small></a>
                            <a class="shortcut" href="teacher/submissions.php"><strong>Luyện tập và chấm điểm</strong><small>Mở bài cần chấm, nhập điểm và nhận xét</small></a>
                            <a class="shortcut" href="teacher/exams.php"><strong>Quản lý đề thi</strong><small>Xem và tạo đề thi</small></a>
                            <a class="shortcut" href="teacher/sessions.php#official"><strong>Kỳ thi chính thức</strong><small>Xem và tạo ca thi</small></a>
                        </div>
                    </section>
                </div>
            </main>
        </div>

        <!-- ===== GIAO DIỆN TRANG CHỦ THÍ SINH ===== -->
    <?php elseif ($role === 'student'): ?>
        <div class="layout">
            <aside class="sidebar">
                <a class="logo" href="home.php">IELTS<span>Pathway</span></a>
                <nav class="nav">
                    <p class="nav-label">Tổng quan</p>
                    <a class="active" href="home.php"><span>⌂</span>Trang chủ</a>

                    <p class="nav-label">Học tập</p>
                    <a href="./student/Luyện tập/luyenTap.php"><span>✎</span>Luyện tập</a>

                    <p class="nav-label">Thi chính thức</p>
                    <a href="./student/kiThi.php"><span>▣</span>Kỳ thi của tôi</a>
                    <a href="./student/ketQua.php"><span>▦</span>Kết quả & nhận xét</a>
                    <a href="student/lichSu.php"><span>◷</span>Lịch sử bài thi</a>
                </nav>

                <div class="sidebar-bottom">
                    <a href="./student/hoSo.php">⚙ &nbsp; Hồ sơ cá nhân</a>
                    <a href="logout.php">⇥ &nbsp; Đăng xuất</a>
                </div>
            </aside>

            <main class="main">
                <header class="topbar">
                    <span class="user">
                        Xin chào, <?= htmlspecialchars($ho_ten, ENT_QUOTES, 'UTF-8') ?>
                    </span>
                    <div class="student-top-actions">
                        <span class="student-role">THÍ SINH</span>
                    </div>
                </header>

                <div class="content">
                    <section class="welcome">
                        <div>
                            <h1>Chào mừng trở lại, <?= htmlspecialchars($ho_ten, ENT_QUOTES, 'UTF-8') ?> 👋</h1>
                            <p>Chúc bạn học tập hiệu quả và đạt kết quả tốt trong các kỳ thi IELTS.</p>
                        </div>
                        <a class="btn student-welcome-btn" href="./student/kiThi.php">Xem kỳ thi của tôi →</a>
                    </section>

                    <section>

                    </section>

                    <section class="student-section" id="student-exams">
                        <div class="student-section-head">
                            <div>
                                <h2>Các ca thi hiện có</h2>
                                <p>Xem lịch thi, sức chứa và đăng ký ca thi phù hợp.</p>
                            </div>
                        </div>
                        <?php if (!empty($flashMessage)): ?>
                            <div class="exam-message <?= htmlspecialchars($flashType) ?>">
                                <?= htmlspecialchars($flashMessage) ?>
                            </div>
                        <?php endif; ?>
                        <div class="student-exam-list">
                            <?php if (empty($studentExams)): ?>
                                <div class="student-empty">
                                    <strong>Hiện chưa có ca thi nào</strong>
                                    <p>Vui lòng quay lại sau khi giảng viên tạo ca thi mới.</p>
                                </div>
                            <?php else: ?>
                                <?php $currentTime = new DateTimeImmutable('now', $examTimezone); ?>
                                <?php foreach ($studentExams as $exam): ?>
                                    <?php
                                    $status = strtolower(trim((string) $exam['status']));
                                    $startTime = new DateTimeImmutable($exam['started_at'], $examTimezone);
                                    $endTime = new DateTimeImmutable($exam['ended_at'], $examTimezone);
                                    $isCancelled = in_array($status, ['cancelled', 'canceled'], true);
                                    $isEnded = in_array($status, ['closed', 'ended', 'completed'], true)
                                        || $endTime <= $currentTime;
                                    $isFull = (int) $exam['registered_count'] >= (int) $exam['capacity'];
                                    $isRegistered = (bool) $exam['is_registered'];
                                    ?>
                                    <article class="student-exam-card">
                                        <h3>
                                            <?= htmlspecialchars($exam['title'], ENT_QUOTES, 'UTF-8') ?>
                                        </h3>
                                        <div class="student-exam-meta">
                                            <div>
                                                <strong>Giờ mở:</strong>
                                                <?= $startTime->format('d/m/Y H:i') ?>
                                            </div>
                                            <div>
                                                <strong>Giờ kết thúc:</strong>
                                                <?= $endTime->format('d/m/Y H:i') ?>
                                            </div>
                                        </div>

                                        <div class="student-exam-facts">
                                            <span>
                                                <strong>Sức chứa:</strong>
                                                <?= (int)$exam['registered_count'] ?>/<?= (int)$exam['capacity'] ?> người
                                            </span>
                                        </div>
                                        <?php if ($isCancelled): ?>
                                            <span class="student-status cancelled">
                                                Đã hủy
                                            </span>
                                        <?php elseif ($isEnded): ?>
                                            <span class="student-status ended">
                                                Kết thúc
                                            </span>
                                        <?php else: ?>
                                            <span class="student-status open">
                                                Đang mở
                                            </span>
                                        <?php endif; ?>

                                        <div class="student-exam-action">
                                            <?php if ($isCancelled): ?>
                                                <button class="student-action" disabled>
                                                    Ca thi đã bị hủy
                                                </button>
                                            <?php elseif ($isEnded): ?>
                                                <button class="student-action" disabled>
                                                    Ca thi đã kết thúc
                                                </button>
                                            <?php elseif ($isRegistered): ?>
                                                <a class="student-action" href="student/kiThi.php">Xem ca đã đăng ký →</a>
                                            <?php elseif ($currentTime >= $startTime->modify('+10 minutes')): ?>
                                                <button class="student-action" disabled>Đã hết hạn vào thi</button>
                                            <?php elseif ($isFull): ?>
                                                <button class="student-action" disabled>
                                                    Ca thi đã đủ người
                                                </button>
                                            <?php else: ?>
                                                <form method="POST" action="home.php#student-exams"><input type="hidden" name="csrf" value="<?= $_SESSION['exam_csrf'] ?>">
                                                    <input
                                                        type="hidden"
                                                        name="register_session_id"
                                                        value="<?= (int)$exam['id'] ?>">
                                                    <button type="submit" class="student-action">
                                                        Đăng ký ca thi
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    </article>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </section>
                </div>
            </main>
        </div>

    <?php else: ?>

        <?php http_response_code(403); ?>

        <div class="content">
            <section class="panel">
                <h2>Bạn không có quyền truy cập trang này.</h2>
            </section>
        </div>

    <?php endif; ?>

</body>
</html>