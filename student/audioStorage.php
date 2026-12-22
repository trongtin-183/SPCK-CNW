<?php
function studentAudioDir(): string {
    $root = dirname(__DIR__);
    $dir = $root . DIRECTORY_SEPARATOR . 'audioStudent';
    if (!is_dir($dir)) @mkdir($dir,0750,true);
    if (!is_dir($dir) || is_link($dir) || dirname(realpath($dir))!==$root || !is_writable($dir)) {
        throw new DomainException('Kiểm tra quyền ghi vào audioStudent.');
    }
    if (!is_file($dir.'/.htaccess')) {
        throw new DomainException('Hãy chép cả file .htaccess vào audioStudent trước khi lưu.');
    }
    return $dir;
}
function studentRelativePath(string $file): string {
    return 'audioStudent/' . basename($file);
}
// Chỉ đọc tệp do ứng dụng tạo, không nhận đường dẫn từ URL.
function resolveRecording(string $path): ?string {
    $root=dirname(__DIR__);
    if (preg_match('~^audioStudent/[a-zA-Z0-9_-]+[.](wav|webm|ogg)$~D',$path)) {
        $folder=$root.'/audioStudent';
        if(is_link($folder))return null;
        $base=realpath($folder);
        $actual=realpath($root.'/'.$path);
        return $base && $actual && dirname($actual)===$base && is_file($actual) ? $actual : null;
    }
    // Tương thích kho riêng cũ trên Laragon.
    $parent=dirname($root);
    $outside=in_array(strtolower(basename($parent)),['www','htdocs','public_html'],true)?dirname($parent):$parent;
    $oldExam=getenv('EXAM_AUDIO_DIR') ?: $outside.'/nhom2-exam-private';
    $oldPractice=getenv('SPEAKING_DIR') ?: $outside.'/nhom2-speaking';
    if(preg_match('~^audioStudent[.]php/[a-f0-9]{40}[.]wav$~D',$path))$path=$oldExam.'/'.$path;
    if(!preg_match('~^[a-f0-9]{40}[.](wav|webm|ogg)$~D',basename($path)))return null;
    $real=realpath($path);
    if(!$real || !is_file($real))return null;
    foreach([$oldExam,$oldExam.'/audioStudent.php',$oldPractice,$parent.'/nhom2-speaking'] as $dir){
        if(realpath($dir)===dirname($real))return $real;
    }
    return null;
}
function playbackRecording(string $value): ?string {
    $path=str_replace(chr(92),'/',trim($value));
    if ($path==='' || str_contains($path,chr(0))) return null;
    $found=resolveRecording($path);
    if ($found) return $found;
    // Khi đổi ổ đĩa chỉ tìm trong các kho ghi âm cho phép.
    $name=basename($path);
    if (preg_match('~(?:^|/)audioStudent/[^/]+$~iD',$path)) {
        return resolveRecording('audioStudent/'.$name);
    }
    if (!preg_match('~^[a-f0-9]{40}[.](wav|webm|ogg)$~D',$name)) return null;
    $parent=dirname(__DIR__,2);
    $base=in_array(strtolower(basename($parent)),['www','htdocs','public_html'],true)?dirname($parent):$parent;
    $exam=getenv('EXAM_AUDIO_DIR') ?: $base.'/nhom2-exam-private';
    foreach ([$exam,$exam.'/audioStudent.php',getenv('SPEAKING_DIR') ?: $base.'/nhom2-speaking',$parent.'/nhom2-speaking'] as $dir) {
        $found=resolveRecording($dir.'/'.$name);
        if ($found) return $found;
    }
    return resolveRecording('audioStudent/'.$name);
}
// Chỉ gọi sau khi đã kiểm tra quyền và tìm tệp trong kho của hệ thống.
function guiAmThanh(string $path): never
{
    $types = ['mp3'=>'audio/mpeg', 'wav'=>'audio/wav', 'webm'=>'audio/webm', 'ogg'=>'audio/ogg'];
    $type = $types[strtolower(pathinfo($path, PATHINFO_EXTENSION))] ?? null;
    if (!$type || !is_file($path) || !is_readable($path) || !filesize($path)) {
        http_response_code(404);
        exit;
    }

    // Mã hóa dần để PHP không phải giữ cả bản ghi dài trong RAM.
    $file = fopen($path, 'rb');
    if (!$file || !stream_filter_append($file, 'convert.base64-encode', STREAM_FILTER_READ)) {
        http_response_code(500);
        exit;
    }
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: private, no-store');
    header('X-Content-Type-Options: nosniff');
    echo '{"src":"data:'.$type.';base64,';
    fpassthru($file);
    echo '"}';
    fclose($file);
    exit;
}
// Kho nháp có cùng đường dẫn khi chạy bằng web hoặc tác vụ CLI chốt ca.
function serverDraftDirectory() {
    $parent = dirname(__DIR__,2);
    if (in_array(strtolower(basename($parent)), ['www','htdocs','public_html'],true)) $parent=dirname($parent);
    $dir = (getenv('EXAM_AUDIO_DIR') ?: $parent.'/nhom2-exam-private').'/drafts';
    if (!is_dir($dir)) @mkdir($dir,0700,true);
    $dir=realpath($dir);
    $web=realpath($_SERVER['DOCUMENT_ROOT'] ?: dirname(__DIR__));
    if (!$dir || !is_writable($dir) || str_starts_with(strtolower($dir.DIRECTORY_SEPARATOR),strtolower($web.DIRECTORY_SEPARATOR))) {
        throw new DomainException('Kiểm tra quyền ghi kho nháp bên ngoài web.');
    }
    return $dir;
}