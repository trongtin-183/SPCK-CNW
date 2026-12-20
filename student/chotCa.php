<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/examCore.php';

$errors = 0;

foreach (
    rows("
        SELECT id, user_id
        FROM attempts
        WHERE session_id IS NOT NULL
        AND status = 'in_progress'
    ") as $a
) {
    try {

        tx(
            fn() => advance(
                $a['id'],
                $a['user_id']
            )
        );

    } catch (Throwable $e) {

        error_log($e->getMessage());

        $errors++;
    }
}

exit($errors ? 1 : 0);