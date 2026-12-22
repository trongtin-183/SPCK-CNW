<?php
function saveObjectivePractice(mysqli $conn, int $userId, string $skill, int $startedAt,
                               int $submittedAt, int $correct, int $total): void
{
    if ($total < 1 || $correct < 0 || $correct > $total) {
        throw new RuntimeException('Số câu luyện tập không hợp lệ.');
    }

    $skillId = ['listening' => 1, 'reading' => 2][$skill];
    $bands = [
        0.0, 1.0, 2.0, 2.5, 3.0, 3.5, 4.0, 4.5, 5.0, 5.5, 5.5,
        5.5, 6.0, 6.5, 6.5, 7.0, 7.5, 7.5, 8.0, 8.5, 9.0
    ];
    $band = $bands[(int) round($correct * 20 / $total)];

    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $conn->begin_transaction();

    try {
        $stmt = $conn->prepare(
            "INSERT INTO attempts
                (user_id, attempt_type, skill, started_at, ended_at, submitted_at, status)
             VALUES (?, 1, ?, FROM_UNIXTIME(?), FROM_UNIXTIME(?), FROM_UNIXTIME(?), 'graded')"
        );
        $stmt->execute([$userId, $skillId, $startedAt, $submittedAt, $submittedAt]);
        $attemptId = $conn->insert_id;

        $stmt = $conn->prepare(
            'INSERT INTO attempt_sections
                (attempt_id, skill, duration_minutes, started_at, ended_at, submitted_at)
             VALUES (?, ?, 40, FROM_UNIXTIME(?), FROM_UNIXTIME(?), ?)'
        );
        $stmt->execute([$attemptId, $skill, $startedAt, $submittedAt, $submittedAt]);

        $stmt = $conn->prepare(
            'INSERT INTO grades
                (attempt_id, skill, correct_count, question_count, band, graded_at)
             VALUES (?, ?, ?, ?, ?, NOW())'
        );
        $stmt->execute([$attemptId, $skill, $correct, $total, $band]);

        $conn->commit();
    } catch (Throwable $error) {
        $conn->rollback();
        throw $error;
    }
}
