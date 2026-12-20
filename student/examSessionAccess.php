<?php

function examEscape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function examSessionSchedule(array $session): array
{
    $timezone = new DateTimeZone('Asia/Ho_Chi_Minh');
    $now = new DateTimeImmutable('now', $timezone);

    // Lấy thời gian bắt đầu và kết thúc
    $startAt = $session['started_at'] ?? $session['start_at'] ?? null;
    $endAt = $session['ended_at'] ?? $session['end_at'] ?? null;

    if (empty($startAt)) {
        throw new RuntimeException('Thiếu thời gian bắt đầu ca thi.');
    }

    $start = new DateTimeImmutable($startAt, $timezone);

    $end = !empty($endAt)
        ? new DateTimeImmutable($endAt, $timezone)
        : $start->modify('+155 minutes');

    $status = strtolower(trim($session['status'] ?? ''));

    $state = match (true) {
        in_array($status, ['cancelled', 'canceled'], true)
            => 'Đã hủy',

        in_array($status, ['ended', 'completed'], true),
        $now >= $end
            => 'Đã kết thúc',

        $status === 'closed'
            => 'Ca thi đã đóng',

        $now < $start
            => 'Sắp diễn ra',

        default
            => 'Đang diễn ra',
    };

    return [
        'start' => $start,
        'end' => $end,
        'state' => $state,
    ];
}