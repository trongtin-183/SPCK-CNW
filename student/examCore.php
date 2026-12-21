<?php
date_default_timezone_set('Asia/Ho_Chi_Minh');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require_once __DIR__ . '/../database.php';
$con->set_charset('utf8mb4');
$con->query("SET time_zone='+07:00'");
const MINUTES = ['listening' => 40, 'reading' => 40, 'writing' => 60, 'speaking' => 15];
function sqlx($sql, ...$args)
{
    global $con;
    $st = $con->prepare($sql);
    $st->execute($args);
    return $st->field_count ? $st->get_result() : $st->affected_rows;
}
function rows($sql, ...$args)
{
    return sqlx($sql, ...$args)->fetch_all(MYSQLI_ASSOC);
}
function one($sql, ...$args)
{
    return sqlx($sql, ...$args)->fetch_assoc();
}
function enc($v)
{
    return json_encode($v, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE);
}
function checkExam($ok, $msg)
{
    if (!$ok) throw new DomainException($msg);
}
function tx($fn)
{
    global $con, $removeAfterCommit, $removeOnRollback;
    $removeAfterCommit = $removeOnRollback = [];
    $committing = false;
    $con->begin_transaction();
    try {
        $v = $fn();
        $committing = true;
        $con->commit();
        foreach ($removeAfterCommit as $old) @unlink($old);
        return $v;
    } catch (Throwable $e) {
        if (!$committing) foreach ($removeOnRollback as $new) @unlink($new);
        $con->rollback();
        throw $e;
    }
}
function authExam($roles = ['student'])
{
    session_start(['gc_maxlifetime' => 12000]);
    if (empty($_SESSION['user_id'])) {
        header('Location: ../login.php');
        exit;
    }
    if (!in_array($_SESSION['role'] ?? '', $roles, true)) {
        http_response_code(403);
        exit('Không có quyền truy cập.');
    }
    $_SESSION['exam_csrf'] ??= bin2hex(random_bytes(32));
    $id = (int)$_SESSION['user_id'];
    session_write_close();
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        checkExam(is_string($_POST['csrf'] ?? null) && hash_equals($_SESSION['exam_csrf'], $_POST['csrf']), 'Phiên không hợp lệ. Hãy tải lại trang hoặc kiểm tra post_max_size.');
    }
    return $id;
}
function privateDir()
{
    $root = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
    $parent = dirname($root);
    if (in_array(strtolower(basename($parent)), ['www', 'htdocs', 'public_html'], true)) $parent = dirname($parent);
    $dir = getenv('EXAM_AUDIO_DIR') ?: $parent . '/nhom2-exam-private';
    if (!is_dir($dir)) @mkdir($dir, 0700, true);
    $dir = realpath($dir);
    checkExam($root && $dir && is_writable($dir) && !str_starts_with(strtolower($dir . DIRECTORY_SEPARATOR), strtolower($root . DIRECTORY_SEPARATOR)), 'Kiểm tra EXAM_AUDIO_DIR ngoài web root và quyền ghi.');
    return $dir;
}
// Chỉ chọn đề có đúng 44 vị trí, mỗi nhóm 10 câu dùng một học liệu.
function paper($eid)
{
    $qs = rows("SELECT q.*,eq.position pos,m.skill ms,m.content passage,m.audio_path mp3
      FROM exam_questions eq JOIN questions q ON q.id=eq.question_id
      LEFT JOIN materials m ON m.id=q.material_id WHERE eq.exam_id=? ORDER BY eq.position", $eid);
    if (count($qs) !== 44) return null;
    $materials = [];
    foreach ($qs as $i => &$q) {
        $s = $i < 20 ? 'listening' : ($i < 40 ? 'reading' : ($i < 42 ? 'writing' : 'speaking'));
        if ($q['pos'] != $i + 1 || $q['skill'] !== $s || trim($q['content']) === '') return null;
        $type = $q['question_type'];
        $q['opts'] = [];
        $q['part'] = null;
        if ($i >= 40) {
            if ($type !== $s . '_prompt') return null;
            continue;
        }
        $part = intdiv($i % 20, 10) + 1;
        $q['part'] = $part;
        $mid = $q['material_id'];
        if (!$mid || $q['ms'] !== $s || ($materials[$s][$part] ?? $mid) != $mid) return null;
        $materials[$s][$part] = $mid;
        if ($part === 2 && $materials[$s][1] == $mid) return null;
        if ($s === 'reading' && !trim((string)$q['passage'])) return null;
        if ($s === 'listening') {
            $file = realpath(__DIR__ . '/../' . $q['mp3']);
            $base = realpath(__DIR__ . '/../audio');
            if (!$base || !$file || !str_starts_with($file, $base . DIRECTORY_SEPARATOR) || !is_readable($file) || !is_file($file) || !filesize($file) || strtolower(pathinfo($file, PATHINFO_EXTENSION)) !== 'mp3') return null;
        }
        if (in_array($type, ['multiple_choice', 'multiple_select'])) {
            $correct = [];
            foreach (rows('SELECT * FROM question_options WHERE question_id=? ORDER BY option_label,id', $q['id']) as $o) {
                $q['opts'][] = ['id' => (string)$o['id'], 'text' => $o['option_label'] . '. ' . $o['option_content']];
                if ($o['is_correct']) $correct[] = (string)$o['id'];
            }
            if (count($q['opts']) < 2 || !$correct || ($type === 'multiple_choice' && count($correct) !== 1)) return null;
            sort($correct, SORT_STRING);
            $q['correct_answer'] = enc($correct);
        } elseif ($type === 'matching') {
            $pairs = json_decode($q['correct_answer'] ?? '', true);
            if (!is_array($pairs) || !$pairs || !array_is_list($pairs)) return null;
            foreach ($pairs as $p) if (!isset($p['left'], $p['right']) || !is_scalar($p['left']) || !is_scalar($p['right']) || trim((string)$p['right']) === '') return null;
            $right = array_values(array_unique(array_map('strval', array_column($pairs, 'right'))));
            shuffle($right);
            $q['opts'] = ['left' => array_column($pairs, 'left'), 'right' => $right];
            $q['correct_answer'] = enc(array_map('strval', array_column($pairs, 'right')));
        } elseif ($type !== 'fill_blank' || trim((string)$q['correct_answer']) === '') return null;
    }
    return $qs;
}
function enterExam($uid, $sid)
{
    global $con;
    $reg = one('SELECT * FROM exam_session_registrations WHERE user_id=? AND session_id=? FOR UPDATE', $uid, $sid);
    checkExam($reg, 'Bạn chưa đăng ký ca này.');
    $a = one('SELECT id FROM attempts WHERE user_id=? AND session_id=? FOR UPDATE', $uid, $sid);
    if ($a) return $a['id'];
    $s = one('SELECT * FROM exam_sessions WHERE id=? LOCK IN SHARE MODE', $sid);
    checkExam($s && !in_array($s['status'], ['closed', 'cancelled', 'canceled', 'completed', 'ended']), 'Ca đã đóng hoặc bị hủy.');
    $start = strtotime($s['started_at']);
    $end = strtotime($s['ended_at']);
    $now = time();
    checkExam($now >= $start, 'Chưa đến giờ thi.');
    checkExam($now < min($start + 600, $end), 'Đã hết hạn vào thi. Bạn được ghi nhận vắng thi.');
    foreach (rows("SELECT id FROM exams WHERE status='published' ORDER BY RAND()") as $exam) {
        $qs = paper($exam['id']);
        if ($qs) break;
    }
    checkExam(!empty($qs), 'Chưa có đề published đủ 44 câu và hai tệp MP3 hợp lệ. Vui lòng liên hệ giảng viên.');
    sqlx("INSERT INTO attempts(user_id,session_id,exam_id,attempt_type,skill,started_at,ended_at,status)
        VALUES(?,?,?,2,0,FROM_UNIXTIME(?),?,'in_progress')", $uid, $sid, $exam['id'], $now, $s['ended_at']);
    $id = $con->insert_id;
    foreach (MINUTES as $skill => $mins) {
        $first = $skill === 'listening';
        sqlx(
            'INSERT INTO attempt_sections(attempt_id,skill,duration_minutes,started_at,ended_at) VALUES(?,?,?,FROM_UNIXTIME(?),FROM_UNIXTIME(?))',
            $id,
            $skill,
            $mins,
            $first ? $start : null,
            $first ? min($start + $mins * 60, $end) : null
        );
    }
    foreach ($qs as $i => $q) {
        if ($i < 40 && $i % 10 === 0) {
            $audio = '';
            if ($i < 20) {
                $src = __DIR__ . '/../' . $q['mp3'];
                $audio = privateDir() . '/' . hash_file('sha256', $src) . '.mp3';
                if (!is_file($audio)) {
                    $tmp = tempnam(privateDir(), 'mp3');
                    checkExam(copy($src, $tmp) && (rename($tmp, $audio) || is_file($audio)), 'Không thể sao lưu MP3.');
                }
            }
            sqlx('INSERT INTO attempt_materials(attempt_id,skill,part_no,material_id,content_snapshot,audio_path_snapshot) VALUES(?,?,?,?,?,?)', $id, $q['skill'], $q['part'], $q['material_id'], $q['skill'] === 'reading' ? $q['passage'] : '', $audio);
        }
        sqlx(
            'INSERT INTO attempt_questions(attempt_id,question_id,skill,position,material_part_no,question_type,content_snapshot,options_snapshot,correct_answer_snapshot,explanation_snapshot) VALUES(?,?,?,?,?,?,?,?,?,?)',
            $id,
            $q['id'],
            $q['skill'],
            $i + 1,
            $q['part'],
            $q['question_type'],
            $q['content'],
            enc($q['opts']),
            $q['correct_answer'],
            $q['explanation']
        );
        sqlx('INSERT INTO attempt_answers(attempt_id,question_id) VALUES(?,?)', $id, $q['id']);
    }
    return $id;
}
function scoreExam($id)
{
    foreach (['listening', 'reading'] as $skill) {
        $count = 0;
        foreach (rows('SELECT question_type t,correct_answer_snapshot c,answer FROM attempt_questions JOIN attempt_answers USING(attempt_id,question_id) WHERE attempt_id=? AND skill=?', $id, $skill) as $r) {
            if ($r['answer'] === null) continue;
            if ($r['t'] === 'fill_blank') $count += strcasecmp(trim($r['answer']), trim($r['c'])) === 0;
            else $count += ($r['answer'] === $r['c']);
        }
        sqlx('INSERT INTO grades(attempt_id,skill,correct_count,question_count,graded_at) VALUES(?,?,?,20,NOW())', $id, $skill, $count);
    }
}
// Gọi trong transaction. Khóa cùng một hàng cho cả lưu, chuyển phần và cron.
function advance($id, $uid, $finish = '')
{
    $a = one('SELECT * FROM attempts WHERE id=? AND user_id=? AND session_id IS NOT NULL FOR UPDATE', $id, $uid);
    checkExam($a, 'Không tìm thấy lượt thi của bạn.');
    if ($a['status'] !== 'in_progress') return null;
    $ca = one('SELECT ended_at,status FROM exam_sessions WHERE id=?', $a['session_id']);
    $limit = min(strtotime($a['ended_at']), strtotime($ca['ended_at']));
    if (in_array($ca['status'], ['cancelled', 'canceled', 'ended', 'completed'])) $limit = min($limit, time());
    $now = time();
    $begin = null;
    foreach (MINUTES as $skill => $minutes) {
        $p = one('SELECT * FROM attempt_sections WHERE attempt_id=? AND skill=? FOR UPDATE', $id, $skill);
        if ($p['submitted_at'] !== null) continue;
        if ($begin !== null) {
            $until = min($limit, $begin + 60 * $p['duration_minutes']);
            sqlx('UPDATE attempt_sections SET started_at=FROM_UNIXTIME(?),ended_at=FROM_UNIXTIME(?) WHERE attempt_id=? AND skill=?', $begin, $until, $id, $skill);
        } else $until = min($limit, strtotime($p['ended_at']));
        if ($now < $until && $finish !== $skill) return ['skill' => $skill, 'deadline' => $until];
        $begin = min($now, $until);
        sqlx('UPDATE attempt_sections SET submitted_at=?,ended_at=FROM_UNIXTIME(?) WHERE attempt_id=? AND skill=?', $begin, $begin, $id, $skill);
        $finish = '';
    }
    submitRecordings($id, $begin);
    sqlx("UPDATE attempts SET status='pending',ended_at=FROM_UNIXTIME(?),submitted_at=FROM_UNIXTIME(?) WHERE id=?", $begin, $begin, $id);
    scoreExam($id);
    return null;
}
function examData($id, $skill)
{
    $qs = rows('SELECT q.question_id id,q.question_type type,q.content_snapshot prompt,q.options_snapshot opts,q.material_part_no part,a.answer,a.revision,a.saved_at IS NOT NULL saved,a.audio_path IS NOT NULL recorded FROM attempt_questions q JOIN attempt_answers a USING(attempt_id,question_id) WHERE q.attempt_id=? AND q.skill=? ORDER BY q.position', $id, $skill);
    foreach ($qs as &$q) {
        if ($skill === 'speaking') {
            if (draftFile($q['answer'])) $q['saved'] = $q['recorded'] = 1;
            $q['answer'] = null;
        }
        $q['opts'] = json_decode($q['opts'], true);
        if (in_array($q['type'], ['multiple_choice', 'multiple_select', 'matching'])) $q['answer'] = json_decode($q['answer'] ?? '[]', true);
    }
    return $qs;
}
function normalizeAnswer($q, $v)
{
    $opts = json_decode($q['options_snapshot'], true);
    $type = $q['question_type'];
    if (in_array($type, ['fill_blank', 'writing_prompt'])) {
        checkExam(is_string($v) && strlen($v) <= 100000, 'Nội dung quá dài.');
        return trim($v) === '' ? null : $v;
    }
    checkExam(is_array($v) && array_is_list($v), 'Sai kiểu đáp án.');
    if ($type === 'matching') {
        checkExam(count($v) === count($opts['left']), 'Thiếu hàng nối.');
        foreach ($v as $x) checkExam($x === '' || in_array($x, $opts['right'], true), 'Sai giá trị nối.');
        return count(array_diff($v, [''])) ? enc($v) : null;
    }
    foreach ($v as $x) checkExam(in_array($x, array_column($opts, 'id'), true), 'Lựa chọn không hợp lệ.');
    checkExam(count($v) === count(array_unique($v)) && ($type !== 'multiple_choice' || count($v) <= 1), 'Sai số lựa chọn.');
    sort($v, SORT_STRING);
    return $v ? enc($v) : null;
}
// WAV PCM mono 16 kHz, 16 bit. Kiểm tra độ dài thật bằng số mẫu.
require_once __DIR__.'/audioStorage.php';
// Kho nháp có cùng đường dẫn khi chạy bằng web hoặc tác vụ CLI chốt ca.
function draftDir() {
    $parent = dirname(__DIR__,2);
    if (in_array(strtolower(basename($parent)), ['www','htdocs','public_html'],true)) $parent=dirname($parent);
    $dir = (getenv('EXAM_AUDIO_DIR') ?: $parent.'/nhom2-exam-private').'/drafts';
    if (!is_dir($dir)) @mkdir($dir,0700,true);
    $dir=realpath($dir);
    $web=realpath($_SERVER['DOCUMENT_ROOT'] ?: dirname(__DIR__));
    checkExam($dir && is_writable($dir) && !str_starts_with(strtolower($dir.DIRECTORY_SEPARATOR),strtolower($web.DIRECTORY_SEPARATOR)), 'Kiểm tra quyền ghi kho nháp bên ngoài web.');
    return $dir;
}
function draftFile($token) {
    if (!preg_match('~^draft_[a-f0-9]{40}[.]wav$~D',(string)$token)) return null;
    $file=draftDir().DIRECTORY_SEPARATOR.$token;
    checkExam(is_file($file) && !is_link($file),'Không tìm thấy bản nháp Speaking. Hãy kiểm tra kho nháp.');
    return $file;
}
function submitRecordings($id,$at) {
    global $removeAfterCommit,$removeOnRollback;
    foreach (rows("SELECT a.question_id,a.answer FROM attempt_answers a JOIN attempt_questions q USING(attempt_id,question_id)
        WHERE a.attempt_id=? AND q.skill='speaking' AND a.answer IS NOT NULL FOR UPDATE",$id) as $r) {
        $src=draftFile($r['answer']);
        if (!$src) continue;
        $dst=studentAudioDir().DIRECTORY_SEPARATOR.'thi_'.bin2hex(random_bytes(20)).'.wav';
        $removeOnRollback[]=$dst;
        checkExam(@copy($src,$dst) && filesize($src)===filesize($dst) && hash_file('sha256',$src)===hash_file('sha256',$dst),'Không chuyển được bản thu. Hãy kiểm tra audioStudent rồi nộp lại.');
        $n=sqlx('UPDATE attempt_answers SET answer=NULL,audio_path=?,saved_at=FROM_UNIXTIME(?) WHERE attempt_id=? AND question_id=?',studentRelativePath($dst),$at,$id,$r['question_id']);
        checkExam($n===1,'Không cập nhật được bản ghi.');
        $removeAfterCommit[]=$src;
    }
}
function acceptWav($file)
{
    checkExam(($file['error'] ?? -1) === UPLOAD_ERR_OK && is_uploaded_file($file['tmp_name']), 'Không nhận được tệp. Kiểm tra php.ini.');
    $n = $file['size'] - 44;
    $header = 'RIFF' . pack('V', $n + 36) . 'WAVEfmt ' . pack('VvvVVvv', 16, 1, 1, 16000, 32000, 2, 16) . 'data' . pack('V', $n);
    checkExam($n >= 16000 && $n <= 32000 * 900 && $n % 2 === 0 && file_get_contents($file['tmp_name'], false, null, 0, 44) === $header, 'Bản ghi phải là WAV hợp lệ từ 0,5 giây đến 15 phút.');
    $path = draftDir() . DIRECTORY_SEPARATOR . 'draft_' . bin2hex(random_bytes(20)) . '.wav';
    checkExam(move_uploaded_file($file['tmp_name'], $path), 'Không lưu được tệp.');
    $GLOBALS['removeOnRollback'][]=$path;
    return $path;
}
function saveExam($id, $skill, $deadline, $file)
{
    global $con;
    $changes = json_decode($_POST['changes'] ?? '', true);
    checkExam(is_array($changes) && count($changes) <= 20, 'Dữ liệu chưa hợp lệ.');
    if ($file !== null) {
        checkExam($skill === 'speaking' && count($changes) === 1, 'Chỉ nhận một bản ghi cho một Part.');
    }
    $audioPath = null;
    $saved = [];
    foreach ($changes as $qid => $item) {
        $q = one('SELECT q.*,a.revision,a.answer AS previous FROM attempt_questions q JOIN attempt_answers a USING(attempt_id,question_id) WHERE q.attempt_id=? AND q.skill=? AND q.question_id=? FOR UPDATE', $id, $skill, $qid);
        checkExam($q && (string)$qid === (string)$q['question_id'], 'Câu hỏi không thuộc phần hiện tại.');
        checkExam(is_array($item) && (int)$q['revision'] === ($item['rev'] ?? -1), 'Bản lưu đã thay đổi. Hãy kiểm tra tab khác rồi tải lại.');
        if ($skill === 'speaking') {
            checkExam(count($changes) === 1 && $file, 'Chưa nhận được bản ghi.');
            $old=draftFile($q['previous']);
            if ($old) $GLOBALS['removeAfterCommit'][]=$old;
            $value=basename($file);
        } else $value = normalizeAnswer($q, $item['value'] ?? null);
        $affected = sqlx('UPDATE attempt_answers SET answer=?,audio_path=?,revision=revision+1,saved_at=IF(?=1,NULL,NOW()) WHERE attempt_id=? AND question_id=? AND revision=? AND UNIX_TIMESTAMP()<?', $value, $audioPath, (int)($skill==='speaking'), $id, $qid, $item['rev'], $deadline);
        checkExam($affected === 1, 'Đã hết hạn lưu hoặc phiên bản đã thay đổi.');
        $saved[$qid] = (int)$item['rev'] + 1;
    }
    return $saved;
}
