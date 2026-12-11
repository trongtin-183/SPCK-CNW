<?php

function examEscape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function examSessionSchedule(array $session): array
{
    $timezone = new DateTimeZone('Asia/Ho_Chi_Minh');
    $now = new DateTimeImmutable('now', $timezone);
    $start = new DateTimeImmutable($session['start_at'], $timezone);

    $end = !empty($session['end_at'])
        ? new DateTimeImmutable($session['end_at'], $timezone)
        : $start->modify('+164 minutes');

    $status = strtolower(trim($session['status']));

    $state = match (true) {
        in_array($status, ['cancelled', 'canceled'], true) => 'Đã hủy',
        in_array($status, ['ended', 'completed'], true), $now >= $end => 'Đã kết thúc',
        $status === 'closed' => 'Ca thi đã đóng',
        $now < $start => 'Sắp diễn ra',
        default => 'Đang diễn ra',
    };

    return [
        'start' => $start,
        'end' => $end,
        'state' => $state,
    ];
}