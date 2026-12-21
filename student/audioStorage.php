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
