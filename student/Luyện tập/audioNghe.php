<?php
session_start(['gc_maxlifetime'=>3600]);
$id=(int)($_GET['id']??0);
if (empty($_SESSION['user_id'])) {http_response_code(401);exit;}
if (($_SESSION['role']??'')!=='student' || ($_SESSION['listening_owner']??null)!==$_SESSION['user_id']
    || !$id || (int)($_SESSION['listening_material_id']??0)!==$id || empty($_SESSION['listening_token'])
    || time()>=(int)($_SESSION['listening_start_time']??0)+2400) {http_response_code(403);exit;}
session_write_close();
require __DIR__.'/../../config.php';
$stmt=$conn->prepare("SELECT audio_path FROM materials WHERE id=? AND skill='listening'");
$stmt->bind_param('i',$id);
$stmt->execute();
$raw=trim($stmt->get_result()->fetch_assoc()['audio_path']??'');
$base=realpath(dirname(__DIR__,2).'/audio');
$path=false;
foreach ([$raw,rawurldecode($raw)] as $entry) {
    $entry=str_replace(chr(92),'/',$entry);
    if (!$base || str_contains($entry,chr(0)) || !preg_match('~[.]mp3$~iD',$entry)) continue;
    $name=preg_replace('~^.*?\baudio/~i','',$entry);
    $file=realpath($base.'/'.$name);
    if ($file && str_starts_with($file,$base.DIRECTORY_SEPARATOR) && is_file($file) && is_readable($file)
        && strtolower(pathinfo($file,PATHINFO_EXTENSION))==='mp3') { $path=$file; break; }
}
if (!$path) {http_response_code(404);exit;}
require_once __DIR__.'/../audioStorage.php';
guiAmThanh($path);
