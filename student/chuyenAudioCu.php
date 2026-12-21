<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__.'/examCore.php';
$apply = ($argv[1] ?? '') === '--apply';
echo $apply ? "Sao chép và cập nhật\n" : "Xem trước, chưa thay đổi dữ liệu\n";
$dir=studentAudioDir();
$root=dirname(__DIR__,3);
foreach(rows("SELECT a.attempt_id,a.question_id,a.audio_path,t.exam_id,t.session_id
    FROM attempt_answers a JOIN attempt_questions q USING(attempt_id,question_id)
    JOIN attempts t ON t.id=a.attempt_id
    WHERE q.skill='speaking' AND a.audio_path<>'' AND a.audio_path NOT LIKE 'audioStudent/%'") as $r) {
    $old=$r['audio_path'];
    $name=basename(str_replace(chr(92),'/',$old));
    echo "Lượt {$r['attempt_id']} câu {$r['question_id']} ";
    if(!preg_match('~^[a-f0-9]{40}[.](webm|ogg|wav)$~D',$name)){echo "Bỏ qua tên lạ\n";continue;}
    $src=resolveRecording($old);
    foreach(['nhom2-speaking','nhom2-exam-private','nhom2-exam-private/audioStudent.php'] as $folder){
        $src ??= resolveRecording("$root/$folder/$name");
    }
    if(!$src || !is_readable($src) || !filesize($src)){echo "Thiếu tệp $old\n";continue;}
    $new=($r['session_id'] || $r['exam_id'] ? 'thi_' : 'luyen_').bin2hex(random_bytes(20)).'.'.pathinfo($name,PATHINFO_EXTENSION);
    if(!$apply){echo "$src -> audioStudent/\n";continue;}
    $dest=$dir.'/'.$new;
    if(!copy($src,$dest) || !hash_file('sha256',$src) || hash_file('sha256',$src)!==hash_file('sha256',$dest)){
        echo "Lỗi sao chép, giữ đường dẫn cũ\n";continue;
    }
    $n=sqlx("UPDATE attempt_answers SET audio_path=? WHERE attempt_id=? AND question_id=? AND audio_path=?",
        studentRelativePath($dest),$r['attempt_id'],$r['question_id'],$old);
    echo $n ? "Đã chuyển $new\n" : "Dữ liệu đã thay đổi, bỏ qua\n";
}
