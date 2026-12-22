<?php
// Trang lịch sử và phiếu điểm. Không ghi dữ liệu và không lấy user_id từ URL.
session_start();
header('Cache-Control: private, no-store');
header('Content-Type: text/html; charset=UTF-8');
if (empty($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}
if (($_SESSION['role'] ?? '') !== 'student') {
    http_response_code(403);
    exit('Chỉ thí sinh được xem kết quả cá nhân.');
}
$uid = (int) $_SESSION['user_id'];
$name = trim((string)($_SESSION['ho_ten'] ?? '')) ?: 'Thí sinh';
$receipt=$_SESSION['receipt_result'] ?? null;
if (($receipt['uid']??null)!==$uid || ($receipt['id']??null)!==(int)($_GET['attempt_id']??0)) $receipt=null;
if ($receipt) unset($_SESSION['receipt_result']);
session_write_close();
date_default_timezone_set('Asia/Ho_Chi_Minh');

// Nếu đã cài bộ chấm thi, luôn dùng chung bảng quy đổi của hệ thống.
if (is_file(__DIR__.'/bandIELTS.php')) {
    require_once __DIR__.'/bandIELTS.php';
} else {
    // Chỉ dùng cho Listening và Reading của đề thi mô phỏng 20 câu.
    define('BAND_IELTS_20', [
        0 => 0.0, 1 => 1.0, 2 => 2.0, 3 => 2.5, 4 => 3.0,
        5 => 3.5, 6 => 4.0, 7 => 4.5, 8 => 5.0,
        9 => 5.5, 10 => 5.5, 11 => 5.5, 12 => 6.0,
        13 => 6.5, 14 => 6.5, 15 => 7.0, 16 => 7.5, 17 => 7.5,
        18 => 8.0, 19 => 8.5, 20 => 9.0
    ]);

    function bandMoPhong20(mixed $correct,mixed $total): ?float
    {
        if ((string)$total !== '20' || !is_numeric($correct)) return null;
        $n = filter_var($correct, FILTER_VALIDATE_INT);
        return $n === false ? null : (BAND_IELTS_20[$n] ?? null);
    }

    // Một kỹ năng chưa có band khác với kỹ năng được chấm 0.0.
    function tinhOverall(array $bands): ?float
    {
        $sum = 0.0;
        foreach (['listening','reading','writing','speaking'] as $skill) {
            $v = $bands[$skill] ?? null;
            if (!is_numeric($v) || $v<0 || $v>9) return null;
            $sum += (float)$v;
        }
        return round(($sum / 4) * 2, 0, PHP_ROUND_HALF_UP) / 2;
    }
}

const SKILLS = ['listening'=>'Listening', 'reading'=>'Reading', 'writing'=>'Writing', 'speaking'=>'Speaking'];
const STATES = ['done'=>'Đã có kết quả', 'grading'=>'Chờ chấm', 'band'=>'Chờ band'];
const CRITERIA = [
    'task_response'=>'Đáp ứng đề bài', 'coherence_cohesion'=>'Mạch lạc và liên kết',
    'lexical_resource'=>'Vốn từ vựng', 'grammatical_range_accuracy'=>'Phạm vi và độ chính xác ngữ pháp',
    'fluency_coherence'=>'Độ trôi chảy và mạch lạc', 'pronunciation'=>'Phát âm'
];
function h(mixed $s): string {
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function dbRows(string $sql, array $args=[]): array {
    global $con;
    $stmt = $con->prepare($sql);
    $stmt->execute($args);
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}
function fmtTime(mixed $date, string $format='H:i:s · d/m/Y'): string {
    $ts = strtotime((string)$date);
    return $ts ? date($format,$ts) : '—';
}
function duration(mixed $start, mixed $end): string {
    $from = strtotime((string)$start);
    $to = strtotime((string)$end);
    if (!$from || !$to || $from>$to) return '—';
    $s = $to-$from;
    $parts=[];
    if ($s>=3600) $parts[]=intdiv($s,3600).' giờ';
    if ($s%3600>=60) $parts[]=intdiv($s%3600,60).' phút';
    if ($s%60 || !$s) $parts[]=($s%60).' giây';
    return implode(' ',$parts);
}
function bandText(mixed $band): string {
    return number_format((float)$band,1,'.','');
}
function numericBand(mixed $band): bool {
    return is_numeric($band) && $band>=0 && $band<=9;
}
function linkTo(array $new=[]): string {
    global $filter;
    $q = http_build_query(array_filter(array_replace($filter,$new),fn($v)=>$v!=='' && $v!==null));
    return h('ketQua.php'.($q!==''?'?'.$q:''));
}
function objective(mixed $k): bool {
    return $k==='listening' || $k==='reading';
}
// Điểm thang 10 của lượt luyện tập không được dùng làm band của bài thi.
function summarize(array $a): array {
    $official = $a['official'];
    $skills = $official ? array_keys(SKILLS) : [$a['single']];
    $bands = [];
    $missing = [];
    $waiting = false;
    foreach ($skills as $k) {
        $g = $a['grades'][$k] ?? [];
        $band = numericBand($g['band'] ?? null) ? (float)$g['band'] : null;
        $raw = objective($k) && isset($g['correct_count'],$g['question_count'])
            && $g['question_count']>0 && $g['correct_count']>=0 && $g['correct_count']<=$g['question_count'];
        // Nếu đủ dữ liệu gốc của đề thi 20 câu, luôn dùng bảng mô phỏng,
        // kể cả khi band lưu từ phiên bản cũ bị thiếu hoặc dùng thang khác.
        if ($official && objective($k) && isset($g['question_count']) && (int)$g['question_count']===20
            && isset($g['correct_count'])) {
            $band = bandMoPhong20($g['correct_count'], $g['question_count']);
        }
        $count = $raw ? (int)$g['correct_count'].'/'.(int)$g['question_count'] : '';
        $hasScore = $raw || $band!==null;
        $state = !$hasScore ? 'grading' : (($official && $band===null) ? 'band' : 'done');
        if (!$hasScore) $waiting=true;
        if ($band!==null) $bands[$k]=$band;
        else $missing[]=SKILLS[$k];
        $a['parts'][$k] = [
            'band'=>$band, 'count'=>$count, 'state'=>$state,
            'feedback'=>$hasScore ? trim((string)($g['feedback'] ?? '')) : '',
            'grade_id'=>$hasScore ? ($g['grade_id'] ?? null) : null,
            'practiceScore'=>!$official && $raw ? round(10*$g['correct_count']/$g['question_count'],2) : null
        ];
    }
    $a['state'] = $waiting ? 'grading' : ($official && $missing ? 'band' : 'done');
    // Chỉ lấy đúng 4 kỹ năng khác nhau của cùng một kỳ thi. Làm tròn đến 0,5 gần nhất.
    $a['overall'] = $official ? tinhOverall($bands) : null;
    $a['missing']=$missing;
    $a['title']=$official ? (trim((string)$a['exam']) ?: 'Kỳ thi chính thức') : SKILLS[$a['single']];
    $a['start']=fmtTime($a['started_at']);
    // submitted_at của một số lượt cũ tự đổi khi chấm. ended_at ghi nhận mốc kết thúc thực.
    $a['finish']=$a['ended_at'] ?: $a['submitted_at'];
    $a['duration']=duration($a['started_at'],$a['finish']);
    return $a;
}
function displayAnswer(array $q): string {
    $answer=(string)($q['answer'] ?? '');
    if (trim($answer)==='') return 'Chưa trả lời';
    $opts=json_decode($q['options_snapshot'] ?? '[]',true);
    $items=json_decode($answer,true);
    if (in_array($q['question_type'],['multiple_choice','multiple_select'],true)) {
        $map=[];
        foreach ((array)$opts as $opt) {
            if (isset($opt['id'],$opt['text'])) $map[(string)$opt['id']]=$opt['text'];
        }
        $out=[];
        foreach (is_array($items)?$items:[$answer] as $id) {
            if (is_scalar($id)) $out[]=$map[(string)$id] ?? (string)$id;
        }
        return $out ? implode(' · ',$out) : 'Chưa trả lời';
    }
    if ($q['question_type']==='matching' && is_array($items)) {
        $out=[];
        foreach ($items as $i=>$v) {
            if (is_scalar($v)) $out[]=($opts['left'][$i] ?? 'Mục '.(count($out)+1)).' → '.($v===''?'Chưa nối':$v);
        }
        return $out ? implode("\n",$out) : 'Chưa trả lời';
    }
    return $answer;
}

$reqId = $_GET['attempt_id'] ?? $_GET['id'] ?? null;
$id = $reqId===null ? 0 : filter_var($reqId,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
$type = in_array($_GET['type']??'',['practice','official'],true) ? $_GET['type'] : '';
$skill = in_array($_GET['skill']??'',array_keys(SKILLS),true) ? $_GET['skill'] : '';
if ($skill) $type='practice';
$state = in_array($_GET['status']??'',['done','waiting'],true) ? $_GET['status'] : '';
$page = max(1, (int)filter_var($_GET['page']??1,FILTER_VALIDATE_INT));
$filter = ['type'=>$type,'skill'=>$skill,'status'=>$state,'page'=>$page===1?null:$page];
$error = '';
$list = $tasks = $criteria = [];
$detail = null;
$hasAudio = false;
$passage = '';
$counts=[''=>0,'done'=>0,'waiting'=>0];
$visible=[];
$offset=0;
$total=0;
$revision='';
try {
    if ($uid<1) throw new OutOfBoundsException();
    if ($id===false || (isset($_GET['attempt_id'],$_GET['id']) && $_GET['attempt_id']!==$_GET['id'])) {
        throw new InvalidArgumentException();
    }
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    require_once __DIR__.'/../database.php';
    $con = $con ?? $conn;
    $con->set_charset('utf8mb4');
    $con->query("SET time_zone='+07:00'");
    // Schema nhom2 hiện tại: grade.php ghi graded_at khi trả điểm, không có bước lưu nháp.
    // Nếu hệ thống bổ sung cờ công bố riêng, chỉ đọc điểm đã được mở cho thí sinh.
    $columns = array_column(dbRows('SHOW COLUMNS FROM grades'),'Field');
    $published = 'g.graded_at IS NOT NULL AND g.graded_at <= NOW()';
    foreach (['published_at','released_at'] as $column) {
        if (in_array($column,$columns,true)) $published.=" AND g.$column <= NOW()";
    }
    foreach (['is_published','is_released'] as $column) {
        if (in_array($column,$columns,true)) $published.=" AND g.$column = 1";
    }
    if (in_array('status',$columns,true)) $published.=" AND g.status IN ('published','released')";
    $sql="SELECT a.id,a.started_at,a.ended_at,a.submitted_at,a.session_id,a.exam_id,a.attempt_type,a.skill skill_no,
        e.title exam, es.title session_title,
        (SELECT MIN(s.skill) FROM attempt_sections s WHERE s.attempt_id=a.id) section_skill,
        g.id grade_id,g.skill,g.band,g.correct_count,g.question_count,".($id?'g.feedback':'NULL')." feedback
        FROM attempts a
        LEFT JOIN exams e ON e.id=a.exam_id
        LEFT JOIN exam_sessions es ON es.id=a.session_id
        LEFT JOIN grades g ON g.attempt_id=a.id AND $published
        WHERE a.user_id=? AND a.submitted_at IS NOT NULL
        AND a.status NOT IN ('in_progress','draft','cancelled','canceled','void')";
    $args=[$uid];
    if ($id) { $sql.=' AND a.id=?'; $args[]=$id; }
    $sql.=' ORDER BY a.ended_at DESC,a.id DESC,g.graded_at DESC,g.id DESC';
    foreach (dbRows($sql,$args) as $row) {
        $n=(int)$row['id'];
        if (!isset($list[$n])) {
            $row['official']=$row['session_id']!==null || $row['exam_id']!==null || (int)$row['attempt_type']===2;
            $row['single']=$row['section_skill'] ?? (array_keys(SKILLS)[(int)$row['skill_no']-1] ?? $row['skill']);
            if (!$row['official'] && !isset(SKILLS[$row['single']])) continue;
            $list[$n]=$row;
            $list[$n]['grades']=[];
        }
        if (isset(SKILLS[$row['skill']])) $list[$n]['grades'][$row['skill']] ??= $row;
    }
    if ($id) {
        if (!isset($list[$id])) throw new OutOfBoundsException();
        $detail=summarize($list[$id]);
        // Phiếu đang chờ chỉ tải lại khi có thay đổi ở điểm đã công bố.
        if ($detail['official']) {
            $revision = hash('sha256', serialize($detail['parts']));
            if (isset($_GET['check'])) {
                header('Content-Type: application/json; charset=UTF-8');
                echo json_encode(['revision'=>$revision]);
                exit;
            }
            $answered=[];
            $progress=dbRows("SELECT q.skill, COUNT(*) AS total,
                   COUNT(COALESCE(NULLIF(a.answer,''),NULLIF(a.audio_path,''))) AS done
                FROM attempt_questions q JOIN attempts t ON t.id=q.attempt_id
                LEFT JOIN attempt_answers a USING(attempt_id,question_id)
                WHERE t.user_id=? AND q.attempt_id=? AND t.submitted_at IS NOT NULL
                GROUP BY q.skill",[$uid,$id]);
            foreach ($progress as $r) $answered[$r['skill']]=$r['done'].'/'.$r['total'];
        }
        // Câu hỏi đã lưu ở lần làm. Không tải đáp án chuẩn hay đề thi chính thức.
        if (!$detail['official']) {
            $tasks=dbRows("SELECT q.question_id,q.position,q.content_snapshot,q.question_type,q.options_snapshot,
                    a.answer, (a.audio_path IS NOT NULL AND a.audio_path<>'') recorded
                FROM attempt_questions q JOIN attempts t ON t.id=q.attempt_id
                LEFT JOIN attempt_answers a USING(attempt_id,question_id)
                WHERE q.attempt_id=? AND t.user_id=? AND t.submitted_at IS NOT NULL AND q.skill=?
                ORDER BY q.position,q.question_id",[$id,$uid,$detail['single']]);
            if ($detail['single']==='reading') {
                $passage=dbRows("SELECT m.content_snapshot FROM attempt_materials m JOIN attempts a ON a.id=m.attempt_id
                    WHERE a.id=? AND a.user_id=? AND m.skill='reading' ORDER BY m.part_no LIMIT 1",[$id,$uid])[0]['content_snapshot']??'';
            }
            $hasAudio=$detail['single']==='speaking' && is_file(__DIR__.'/phatAm.js') && is_file(__DIR__.'/audioThi.php');
        }
        $gradeIds=array_filter(array_column($detail['parts'],'grade_id'));
        if ($gradeIds && dbRows("SHOW TABLES LIKE 'grade_criteria_scores'")) {
            $marks=implode(',',array_fill(0,count($gradeIds),'?'));
            foreach (dbRows("SELECT g.skill,c.target_no,c.criterion_code,c.score
                FROM grade_criteria_scores c JOIN grades g ON c.grade_id=g.id
                JOIN attempts a ON a.id=g.attempt_id
                WHERE a.id=? AND a.user_id=? AND g.id IN ($marks) AND $published
                ORDER BY c.target_no,c.criterion_code",[$id,$uid,...array_values($gradeIds)]) as $c) {
                $criteria[$c['skill']][$c['target_no']][$c['criterion_code']]=$c['score'];
            }
        }
    } else {
        $list=array_map('summarize',$list);
        $base=array_filter($list,fn($r)=> ($type==='' || ($type==='official')===$r['official']) && (!$skill || $r['single']===$skill));
        $done=count(array_filter($base,fn($r)=>$r['state']==='done'));
        $counts=[''=>count($base),'done'=>$done,'waiting'=>count($base)-$done];
        $shown=array_filter($base,fn($r)=>$state==='' || ($state==='done')===($r['state']==='done'));
        $size=8; $total=count($shown); $pages=max(1,(int)ceil($total/$size));
        $page=min($page,$pages);
        $offset=($page-1)*$size;
        $visible=array_slice($shown,$offset,$size);
    }
} catch (InvalidArgumentException $e) {
    http_response_code(400);
    $error='Mã lượt không hợp lệ.';
} catch (OutOfBoundsException $e) {
    http_response_code(404);
    $error='Không tìm thấy lượt đã nộp thuộc tài khoản của bạn.';
} catch (Throwable $e) {
    error_log('ketQua: '.$e->getMessage());
    http_response_code(500);
    $error='Chưa tải được kết quả. Hãy thử lại sau hoặc báo quản trị viên.';
}

function icon(string $key): string {
    $paths=[
        'official'=>'M7 5H5a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2M8 3h8v4H8ZM8 14l3 3 5-6',
        'user'=>'M16 8a4 4 0 1 1-8 0 4 4 0 1 1 8 0ZM4 21c0-9 16-9 16 0',
        'listening'=>'M3 14v-2a9 9 0 1 1 18 0v2M3 13h5v8H5a2 2 0 0 1-2-2Zm18 0h-5v8h3a2 2 0 0 0 2-2Z',
        'reading'=>'M12 6C9 4 6 4 2 4v15c4 0 7 0 10 2 3-2 6-2 10-2V4c-4 0-7 0-10 2Zm0 0v15',
        'writing'=>'M4 15 16 3a2 2 0 0 1 3 0l2 2a2 2 0 0 1 0 3L9 20l-6 1Zm10-10 5 5M4 15l5 5',
        'speaking'=>'M8 6a4 4 0 1 1 8 0v5a4 4 0 0 1-8 0ZM5 11a7 7 0 0 0 14 0m-7 7v4m-3 0h6',
        'right'=>'m9 6 6 6-6 6','left'=>'m15 6-6 6 6 6',
        'back'=>'M21 12H3m7-7-7 7 7 7',
        'done'=>'M21 12a9 9 0 1 1-18 0 9 9 0 1 1 18 0ZM8 12l3 3 5-6',
        'time'=>'M21 12a9 9 0 1 1-18 0 9 9 0 1 1 18 0ZM12 7v5l3 2',
        'all'=>'M5 4h14v16H5ZM9 8h6m-6 4h6m-6 4h3',
        'print'=>'M6 9V3h12v6M6 17H3V9h18v8h-3m-12-3h12v7H6Z',
        'chat'=>'M5 18H3V4h18v14h-9l-6 4v-4M8 9h8m-8 4h5',
        'calendar'=>'M4 6h16v15H4ZM8 3v5m8-5v5M4 11h16'
    ];
    return '<svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="'.($paths[$key] ?? $paths['time']).'"/></svg>';
}
function badge(mixed $state): string {
    return '<span class="pill '.$state.'">'.icon($state==='done'?'done':'time').STATES[$state].'</span>';
}
function tile(mixed $k): string {
    return '<span class="tile '.$k.'">'.icon($k).'</span>';
}
function resultText(array $r): string {
    if ($r['official']) {
        if ($r['overall']!==null) return 'Overall '.bandText($r['overall']);
        return (4-count($r['missing'])).'/4 band';
    }
    $part=$r['parts'][$r['single']];
    if ($part['band']!==null) return 'Band '.bandText($part['band']);
    return $part['count']!=='' ? $part['count'].' đúng' : '—';
}
?>
<!doctype html>
<html lang="vi">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $detail?'Phiếu điểm #'.$id:'Kết quả và nhận xét' ?> · IELTS Pathway</title>
<style>
*{box-sizing:border-box}
:root{--navy:#142544;--muted:#5c6c86;--line:#e2e8f3;--blue:#4057dc;--bg:#f5f7fc}
body{margin:0;background:var(--bg);color:var(--navy);font:14px/1.55 "Segoe UI",Arial,sans-serif;font-variant-numeric:tabular-nums}
a,button,select{color:inherit;text-decoration:none;font:inherit;cursor:pointer}
button,select{background:white;border:1px solid #d5ddec;border-radius:9px;padding:8px 12px}
a:focus-visible,button:focus-visible,select:focus-visible,summary:focus-visible{outline:3px solid #8f99ff;outline-offset:2px}
svg{width:19px;height:19px;flex:none;vertical-align:middle}
h1,h2,h3,p{margin:0}h1{font-size:clamp(24px,2.3vw,32px);letter-spacing:-.75px;line-height:1.22}
h2{font-size:19px}h3{font-size:16px}small,.muted{color:var(--muted)}small{font-size:13px}
.row,.between,.tile,.avatar,.pill,.button{display:flex;align-items:center;gap:10px}
.between{justify-content:space-between;flex-wrap:wrap}
/* Menu thí sinh cùng kiểu với home.php */
:root{--menu-width:250px}
.sidebar{
    position:fixed;inset:0 auto 0 0;width:var(--menu-width);max-width:100%;
    display:flex;flex-direction:column;overflow-y:auto;overscroll-behavior:contain;
    padding:22px 14px;color:#dce5f5;background:#142544;
    font:16px/normal Arial,sans-serif;z-index:10
}
.sidebar>*{flex-shrink:0}
.logo{display:block;margin:5px 10px 25px;color:white;font-size:20px;font-weight:800}
.logo span{color:#93a7ff}
.nav-label{
    margin:18px 10px 7px;color:#8292ad;font-size:10px;
    font-weight:700;letter-spacing:1px;text-transform:uppercase
}
.nav a,.sidebar-bottom a{
    display:flex;align-items:center;gap:10px;margin:4px 0;padding:11px;
    border-radius:9px;color:#c1cce0;font-size:13px;line-height:1.4;
    transition:background-color .2s,color .2s,transform .2s
}
.nav a span,.sidebar-bottom a span{font-family:"Segoe UI Symbol","DejaVu Sans",sans-serif;line-height:1}
.nav a span{flex:0 0 18px;text-align:center}
.nav a:hover,.sidebar-bottom a:hover{color:white;background:#ffffff14;transform:translateX(3px)}
.nav a[aria-current="page"]{color:white;background:linear-gradient(110deg,#526df5,#8559e8)}
.sidebar-bottom{margin-top:auto;padding-top:12px;border-top:1px solid #ffffff20}
.menu-open,.menu-close,.menu-shade{display:none}
main{margin-left:var(--menu-width);min-width:0}
header{height:70px;background:white;border-bottom:1px solid var(--line);padding:0 3.3%}
header .row{font-size:13px}.crumb a{color:var(--muted)}.crumb svg{width:15px;color:#91a0bc}
.avatar,.tile{justify-content:center;flex:none;border-radius:12px;width:42px;height:42px;background:#e9edff;color:var(--blue)}
.avatar{width:36px;height:36px;border-radius:50%}.profile{line-height:1.35}.profile strong{display:block;max-width:260px;overflow:hidden;white-space:nowrap;text-overflow:ellipsis}.profile small{font-size:12px}
.content{width:min(1180px,94%);margin:31px auto 60px}
.intro p{color:var(--muted);margin:7px 0 0}
.panel,.stat{background:white;border:1px solid var(--line);border-radius:16px;box-shadow:0 4px 12px #273b6d05}
.stats,.parts{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px;margin:23px 0}
.stat{display:flex;gap:16px;align-items:center;padding:19px 22px;position:relative}
.stat strong{display:block;font-size:28px;line-height:1.25;margin-top:3px}
.stat[aria-current],.stat:hover{border-color:#8799ff;box-shadow:0 0 0 1px #8799ff}
.stat[aria-current]{background:linear-gradient(105deg,#fff 50%,#f3f5ff)}
.stat .tile{height:50px;width:50px;border-radius:15px}.stat .tile svg{width:25px;height:25px}
.tile.reading,.tile.done{background:#e0f6f0;color:#07816a}
.tile.waiting,.tile.writing{background:#fff1da;color:#ad6109}
.tile.listening{background:#e4efff;color:#2263cb}
.tile.speaking{background:#f3eaff;color:#8646cc}
.tile.official{background:#eaeaff;color:#524fcd}
.tools{padding:16px 22px 0;border-bottom:1px solid var(--line);gap:12px}
.tabs{gap:24px}.tabs a{padding:10px 0 18px;color:var(--muted);font-weight:600;border-bottom:3px solid transparent}
.tabs a[aria-current],.tabs a:hover{border-color:var(--blue);color:var(--blue)}
.tools form{margin:0 0 12px}.tools select{font-size:13px;max-width:100%}
.grid{display:grid;grid-template-columns:minmax(175px,2fr) 1.04fr 1.05fr 1fr 1.18fr 18px;align-items:center;gap:13px;padding:16px 22px}
.colhead{background:#f8fafe;color:var(--muted);font-size:12px;font-weight:600;padding-block:12px}
.attempt{border-top:1px solid #ecf0f7;font-size:13px}
.attempt:hover{background:#f6f8ff}.attempt>svg{color:#7283a2;width:17px}
.attempt small,.sub{display:block;font-size:12px;color:var(--muted);margin-top:2px}
.title,.title span:not(.tile){min-width:0}.title b,.title small{display:block;text-overflow:ellipsis;white-space:nowrap;overflow:hidden}
.title b,.value{font-size:14px}.title{gap:13px}.value{color:#304dc4}
.pill{display:inline-flex;justify-self:start;width:max-content;max-width:100%;color:#955400;background:#fff4db;border-radius:30px;padding:5px 10px;font-size:12px;font-weight:600;gap:6px;white-space:nowrap}
.pill svg{width:14px;height:14px}.pill.done{color:#07715c;background:#e6f8f1}.pill.band{color:#5e43b2;background:#f0edff}
.foot{padding:15px 22px;border-top:1px solid var(--line)}.pagination a,.button,.print{display:inline-flex;align-items:center;justify-content:center;gap:7px;border:1px solid #dbe1ed;background:white;border-radius:9px;font-size:13px;font-weight:600;padding:8px 13px}
.pagination a{padding:6px}.pagination a:hover,.print:hover,.button:hover{background:#eef2ff}
.link{color:var(--blue);font-weight:600;font-size:14px}.link:hover{text-decoration:underline}
.empty{text-align:center;padding:46px 20px}.empty .tile{margin:0 auto 15px}.empty p{margin:6px 0 16px;color:var(--muted)}
.sheet{margin-top:20px;overflow:hidden}
.summary{background:linear-gradient(108deg,#233c8f,#454fca 65%,#624ac0);color:white;position:relative;isolation:isolate;padding:26px 30px;flex-wrap:nowrap;gap:20px;}
.summary:after{content:"";position:absolute;z-index:-1;width:255px;height:255px;right:-16px;top:-48px;border-radius:100%;background:repeating-radial-gradient(circle,#ffffff15 0 1px,transparent 2px 14px);pointer-events:none}
.summary h1{margin:8px 0;overflow-wrap:anywhere}.summary small,.summary p{color:#e0e6ff}.summary small{letter-spacing:.8px;text-transform:uppercase;font-size:12px;font-weight:bold}
.score{min-width:166px;flex:none;align-self:center;text-align:center;padding:14px;border:1px solid #ffffff45;border-radius:14px;background:#ffffff12}
.score b{display:block;font-size:26px;letter-spacing:-.6px;line-height:1.35}
.meta{display:flex;gap:22px;flex-wrap:wrap;position:relative;background:white;padding:18px 28px;align-items:center}
.meta>div{flex:1}.meta b{display:block;font-size:14px}.meta small{font-size:12px}
.section{margin:26px 0 13px}.parts{grid-template-columns:repeat(4,minmax(0,1fr));margin:0;gap:13px}
.part,.block{padding:20px}.part strong{font-size:23px;display:block;margin:11px 0 0}.part small{display:block;margin:4px 0 12px}.part .tile{width:34px;height:34px;border-radius:9px}
.bands-help{font-size:13px;margin:14px 0 0;padding:14px 18px}
.bands-help[open] summary{margin-bottom:12px}
.bands-help p{color:var(--muted);margin:8px 0}
.scale{display:grid;grid-template-columns:repeat(auto-fit,minmax(114px,1fr));gap:6px}
.scale span{display:flex;justify-content:space-between;align-items:center;background:#f2f5fc;padding:7px 10px;border-radius:7px}
.scale b{color:#2e4cc5}
.part .progress{font-size:12px;line-height:1.5;margin:2px 0 12px}
.part small:has(+.progress){margin-bottom:0}
.note{margin-top:12px;background:#edf1ff;color:#364994;border-radius:10px;padding:12px 16px}
.block{margin-bottom:14px}.block h3{margin-bottom:10px}.comment{padding:14px 18px;border-left:3px solid #8193ee;background:#f6f8ff;border-radius:0 10px 10px 0}
.text{white-space:pre-wrap;line-height:1.75;overflow-wrap:anywhere}
details{padding:15px 0;border-top:1px solid var(--line)}details:first-child{border-top:0}details:last-child{padding-bottom:0}
summary{font-weight:600;cursor:pointer;color:#2c448c;overflow-wrap:anywhere}
details[open] summary{margin-bottom:10px}.answer{margin-top:11px;border-radius:10px;background:#f4f7fc;padding:14px 16px}
audio{width:100%;margin-top:10px}.criteria{margin-top:14px}.criteria p{border-bottom:1px dashed var(--line);padding:8px 0}
.criteria b{color:var(--blue)}.review{padding-top:3px}
@media(max-width:1150px){
.grid{grid-template-columns:minmax(155px,1.55fr) 1fr .9fr 1.08fr 16px;gap:8px;padding-inline:15px}
.grid .dur{display:none}.parts{grid-template-columns:1fr 1fr}.stat{padding:16px 14px;gap:12px}
}
@media(max-width:960px){
    main{margin-left:0}.content{margin-top:20px}header{height:56px}
    .sidebar{position:relative;width:100%;padding:16px 14px}
    .nav-ready .sidebar{display:none;position:fixed;width:var(--menu-width);padding:22px 14px}
    .nav-ready .menu-open,.nav-ready .menu-close{
        display:grid;place-items:center;padding:0;width:40px;height:40px;
        border:0;background:transparent;line-height:1;font-size:22px
    }
    .menu-open{margin-left:-8px}.menu-close{position:absolute;top:19px;right:10px;color:white}
    .menu-open:hover{background:#eef2ff}.menu-close:hover{background:#ffffff14}
    body.menu-visible{overflow:hidden}
    .menu-visible .sidebar{display:flex}
    .menu-visible .menu-shade{display:block;position:fixed;inset:0;background:#0e1c3866;z-index:9}
    header .crumb{gap:6px}
    .nav a,.sidebar-bottom a{min-height:44px}
}
@media(max-width:720px){
.content{width:calc(100% - 28px)}.stats{gap:7px;margin:17px 0}.stat{display:block;padding:11px 10px;border-radius:12px}
.stat .tile{width:30px;height:30px;margin-bottom:6px;border-radius:8px}.stat .tile svg{width:17px;height:17px}.stat small{font-size:11px;line-height:1.3;display:block}
.stat strong{font-size:22px}.tools{padding:12px 14px;gap:10px}.tabs{gap:18px;font-size:13px}.tabs a{padding:6px 0}
.tools form{margin:0;width:100%}.tools select{width:100%}.colhead{display:none}
.grid.attempt{grid-template-columns:minmax(0,1fr) auto 14px;grid-template-areas:"title value next" "date state next";padding:15px 12px;gap:8px 6px}
.title{grid-area:title;gap:8px}.title b{font-size:14px}.title .tile{width:34px;height:34px}.attempt .date{grid-area:date;font-size:12px;color:var(--muted)}.attempt .date small{display:inline}
.value{grid-area:value;text-align:right}.attempt .pill{grid-area:state;justify-self:end}.attempt>svg{grid-area:next;width:14px}
.foot{padding:14px;gap:10px}.foot small{font-size:11px}.pagination{gap:6px}.crumb a,.crumb svg{display:none}
.profile strong{max-width:140px}.summary{padding:20px;display:block}.summary:after{right:-130px}.score{display:flex;align-items:center;justify-content:space-between;margin-top:14px;padding:9px 13px}.score b{font-size:22px}
.meta{display:grid;grid-template-columns:1fr 1fr;gap:12px;padding:16px}.meta b{font-size:12px}
.part,.block{padding:14px}.part h3{font-size:14px}.part .row{gap:6px}.part .tile{width:26px;height:26px}.part .tile svg{width:16px;height:16px}.part strong{font-size:19px}.part .pill{font-size:11px;padding:4px 7px}
.parts{gap:8px}.print{font-size:12px}.note{font-size:13px}
}
@media(max-width:375px){.parts{grid-template-columns:1fr}.tabs{gap:11px}header .profile strong{max-width:100px}.stat small{min-height:28px}}
@media(prefers-reduced-motion:reduce){.nav a,.sidebar-bottom a{transition:none}}
@media print{body.menu-visible{overflow:visible}aside,.menu-shade,header,.print,.link,.button,audio,script{display:none!important}main{margin:0}.content{width:100%}.summary,.summary p,.summary small{background:white;color:black}.summary:after{display:none}.block,.part{break-inside:avoid}}
</style>
</head>
<body>
<aside class="sidebar" id="student-menu" aria-label="Menu thí sinh">
    <button class="menu-close" type="button" aria-label="Đóng menu">×</button>
    <a class="logo" href="../home.php">IELTS<span>Pathway</span></a>
    <nav class="nav" aria-label="Điều hướng chính">
        <p class="nav-label">Tổng quan</p>
        <a href="../home.php"><span aria-hidden="true">⌂</span>Trang chủ</a>

        <p class="nav-label">Học tập</p>
        <a href="Luyện%20tập/luyenTap.php"><span aria-hidden="true">✎</span>Luyện tập</a>

        <p class="nav-label">Thi chính thức</p>
        <a href="kiThi.php"><span aria-hidden="true">▣</span>Kỳ thi của tôi</a>
        <a href="ketQua.php" aria-current="page"><span aria-hidden="true">▦</span>Kết quả &amp; nhận xét</a>
        <a href="lichSu.php"><span aria-hidden="true">◷</span>Lịch sử bài thi</a>
    </nav>
    <div class="sidebar-bottom">
        <a href="hoSo.php"><span aria-hidden="true">⚙&#xfe0e;</span>Hồ sơ cá nhân</a>
        <a href="../logout.php"><span aria-hidden="true">⇥</span>Đăng xuất</a>
    </div>
</aside>
<div class="menu-shade" aria-hidden="true"></div>
<main>

<script>
// Trên điện thoại, chỉ để menu chiếm chỗ khi thí sinh mở nó.
(() => {
    const openBtn = document.querySelector('.menu-open');
    const closeBtn = document.querySelector('.menu-close');
    const main = document.querySelector('main');
    const mobile = matchMedia('(max-width:960px)');
    function toggleMenu(open) {
        document.body.classList.toggle('menu-visible',open);
        openBtn.setAttribute('aria-expanded',String(open));
        main.inert = open;
        if (open) closeBtn.focus();
        else if (mobile.matches) openBtn.focus();
    }
    openBtn.addEventListener('click', () => toggleMenu(true));
    closeBtn.addEventListener('click', () => toggleMenu(false));
    document.querySelector('.menu-shade').addEventListener('click', () => toggleMenu(false));
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && main.inert) toggleMenu(false);
    });
    mobile.addEventListener('change', () => { if (main.inert) toggleMenu(false); });
    document.body.classList.add('nav-ready');
})();
</script>
<div class="content">
<?php if ($error): ?>
    <section class="panel empty" role="alert">
        <?= tile('all') ?><h1>Không thể mở kết quả</h1>
        <p><?= h($error) ?></p><a href="ketQua.php" class="link">Về danh sách kết quả</a>
    </section>
<?php elseif (!$detail): ?>
    <div class="intro">
        <h1>Kết quả và nhận xét</h1>
        <p>Chọn một lượt đã nộp để xem điểm và phản hồi của giảng viên.</p>
    </div>
    <nav class="stats" aria-label="Lọc theo trạng thái">
        <?php foreach ([''=>['all','Đã nộp'],'done'=>['done','Đã có kết quả'],'waiting'=>['waiting','Đang chờ']] as $key=>[$symbol,$label]): ?>
        <a class="stat" href="<?= linkTo(['status'=>$key,'page'=>null]) ?>" <?= $key===$state?'aria-current="true"':'' ?>>
            <?= tile($symbol) ?><div><small><?= $label ?></small><strong><?= $counts[$key] ?></strong></div>
        </a>
        <?php endforeach; ?>
    </nav>
    <section class="panel" aria-label="Lịch sử kết quả">
        <div class="tools between">
            <nav class="tabs row" aria-label="Loại lượt">
                <?php foreach ([''=>'Tất cả','practice'=>'Luyện tập','official'=>'Thi chính thức'] as $key=>$label): ?>
                    <a href="<?= linkTo(['type'=>$key,'skill'=>null,'page'=>null]) ?>" <?= $type===$key?'aria-current="page"':'' ?>><?= $label ?></a>
                <?php endforeach; ?>
            </nav>
            <?php if ($type!=='official'): ?>
            <form method="get" class="row">
                <input type="hidden" name="type" value="<?= h($type) ?>">
                <input type="hidden" name="status" value="<?= h($state) ?>">
                <select name="skill" aria-label="Lọc bài luyện theo kỹ năng" onchange="this.form.submit()">
                    <option value=""><?= $type==='practice'?'Tất cả kỹ năng':'Lọc bài luyện theo kỹ năng' ?></option>
                    <?php foreach (SKILLS as $k=>$label): ?><option value="<?= $k ?>" <?= $k===$skill?'selected':'' ?>><?= $label ?></option><?php endforeach; ?>
                </select>
                <noscript><button>Lọc</button></noscript>
            </form>
            <?php endif; ?>
        </div>
        <?php if (!$visible): ?>
        <div class="empty">
            <?= tile('all') ?>
            <?php if (!$list): ?>
                <h2>Bạn chưa nộp bài nào</h2><p>Bài luyện tập và bài thi sẽ xuất hiện tại đây sau khi nộp.</p>
                <a class="button" href="Luyện%20tập/luyenTap.php">Bắt đầu luyện tập <?= icon('right') ?></a>
            <?php else: ?>
                <h2>Chưa có lượt phù hợp</h2><p>Hãy thử chọn kỹ năng hoặc trạng thái khác.</p><a class="link" href="ketQua.php">Xóa bộ lọc</a>
            <?php endif; ?>
        </div>
        <?php else: ?>
        <div class="grid colhead" aria-hidden="true">
            <span>Bài làm</span><span>Thời điểm nộp</span><span class="dur">Thời gian làm</span><span>Kết quả</span><span>Trạng thái</span><span></span>
        </div>
        <?php foreach ($visible as $item): ?>
        <a class="grid attempt" href="<?= linkTo(['attempt_id'=>(int)$item['id']]) ?>">
            <span class="title row">
                <?= tile($item['official']?'official':$item['single']) ?>
                <span><b title="<?= h($item['title']) ?>"><?= h($item['title']) ?></b>
                <small><?= $item['official']?'Thi chính thức':'Luyện tập' ?> · #<?= (int)$item['id'] ?></small></span>
            </span>
            <span class="date"><?= fmtTime($item['finish'],'d/m/Y') ?> <small><?= fmtTime($item['finish'],'H:i') ?></small></span>
            <span class="dur"><?= h($item['duration']) ?></span>
            <strong class="value"><?= h(resultText($item)) ?></strong>
            <?= badge($item['state']).icon('right') ?>
        </a>
        <?php endforeach; ?>
        <div class="foot between">
            <small>Hiển thị <?= $offset+1 ?>–<?= $offset+count($visible) ?> trong <?= $total ?> lượt</small>
            <?php if ($pages>1): ?>
            <nav aria-label="Phân trang" class="row pagination">
                <?php if ($page>1): ?><a aria-label="Trang trước" href="<?= linkTo(['page'=>$page-1]) ?>"><?= icon('left') ?></a><?php endif; ?>
                <small>Trang <?= $page ?>/<?= $pages ?></small>
                <?php if ($page<$pages): ?><a aria-label="Trang sau" href="<?= linkTo(['page'=>$page+1]) ?>"><?= icon('right') ?></a><?php endif; ?>
            </nav>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </section>
<?php else:
    $official=$detail['official'];
    $part=$official?null:$detail['parts'][$detail['single']];
?>
    <div class="between">
        <a class="link row" href="<?= linkTo() ?>"><?= icon('back') ?>Danh sách kết quả</a>
    </div>
    <?php if ($receipt): ?>
        <?php if ($receipt['late']): ?><p class="note">Đã hết giờ. Hệ thống chấm theo bản lưu cuối cùng trước hạn.</p><?php endif; ?>
        <script>
        try {
            const savedKey=<?= json_encode($receipt['key'],JSON_HEX_TAG) ?>;
            sessionStorage.removeItem(savedKey);
            sessionStorage.removeItem(savedKey+'_audio');
        } catch {}
        </script>
    <?php endif; ?>
    <section class="sheet panel">
        <div class="summary between">
            <div>
                <small><?= $official?'Thi chính thức':'Luyện tập' ?> · Lượt #<?= (int)$id ?></small>
                <h1><?= h($detail['title']) ?></h1>
                <p><?= h($name) ?><?= $official && $detail['session_title']?' · '.h($detail['session_title']):'' ?></p>
            </div>
            <div class="score">
                <?php if ($official && $detail['overall']!==null): ?>
                    <small>Overall</small><b><?= bandText($detail['overall']) ?></b>
                <?php elseif ($official): ?>
                    <small>Đã có band</small><b><?= 4-count($detail['missing']) ?> / 4</b>
                <?php elseif ($part['band']!==null): ?>
                    <small>Điểm band</small><b><?= bandText($part['band']) ?></b>
                <?php elseif ($part['practiceScore']!==null): ?>
                    <small>Điểm luyện tập</small><b><?= $part['practiceScore'] ?> / 10</b>
                <?php else: ?><small>Trạng thái</small><b>Chờ chấm</b><?php endif; ?>
            </div>
        </div>
        <div class="meta">
            <div><small>Bắt đầu</small><b><?= $detail['start'] ?></b></div>
            <div><small>Nộp bài</small><b><?= fmtTime($detail['finish']) ?></b></div>
            <div><small>Thời gian làm bài</small><b><?= $detail['duration'] ?></b></div>
            <?= badge($detail['state']) ?>
        </div>
    </section>
    <?php if ($official): ?>
        <h2 class="section">Kết quả từng kỹ năng</h2>
        <div class="parts">
        <?php foreach ($detail['parts'] as $k=>$g): ?>
            <article class="panel part">
                <div class="row"><?= tile($k) ?><h3><?= SKILLS[$k] ?></h3></div>
                <strong><?= $g['band']!==null?'Band '.bandText($g['band']):($g['count']!==''?$g['count'].' đúng':'—') ?></strong>
                <small><?= $g['count']!==''?($g['band']!==null?$g['count'].' câu đúng':'Số câu đúng'):(objective($k)?'Chấm tự động':'Giảng viên chấm') ?></small>
                <?php if (isset($answered[$k])): ?><small class="progress">Đã trả lời <?= h($answered[$k]) ?></small><?php endif; ?>
                <?= badge($g['state']) ?>
            </article>
        <?php endforeach; ?>
        </div>
        <?php if ($detail['missing']): ?>
        <p class="note">Đang chờ điểm <?= h(implode(', ',$detail['missing'])) ?>. Overall sẽ hiện khi có đủ 4 band.</p>
        <script>
        // Khi giáo viên trả điểm, cập nhật cả điểm lẫn nhận xét, không nộp lại bài.
        const revision = <?= json_encode($revision) ?>;
        let checking = false;
        async function checkBands() {
            if (document.hidden || checking) return;
            checking = true;
            try {
                const result = await fetch('ketQua.php?attempt_id=<?= (int)$id ?>&check=1', {cache:'no-store'});
                if (result.ok && !result.redirected && (await result.json()).revision !== revision) location.reload();
            } catch (_) { /* Thử lại sau khi có mạng. */ }
            finally { checking = false; }
        }
        setInterval(checkBands,30000);
        document.addEventListener('visibilitychange',checkBands);
        </script>
        <?php else:
            $four = array_column($detail['parts'],'band');
            $mean = array_sum($four)/4;
        ?>
        <p class="note"><b>Overall <?= bandText($detail['overall']) ?></b> &nbsp;·&nbsp;
            (<?= h(implode(' + ',array_map('bandText',$four))) ?>) ÷ 4 = <?= h($mean) ?><?= $mean!=$detail['overall']?' → '.bandText($detail['overall']):'' ?>
        </p>
        <?php endif; ?>
        <details class="panel bands-help">
            <summary>Bảng quy đổi band mô phỏng và cách tính Overall</summary>
            <p>Listening và Reading · Số câu đúng trên 20 → Band</p>
            <div class="scale">
            <?php for ($i=0; $i<=20; $i++):
                $first=$i;
                while ($i<20 && BAND_IELTS_20[$i]===BAND_IELTS_20[$i+1]) $i++;
            ?>
                <span><?= $first=== $i ? $i : $first.'–'.$i ?> → <b><?= bandText(BAND_IELTS_20[$i]) ?></b></span>
            <?php endfor; ?>
            </div>
            <p>Writing và Speaking dùng band giảng viên đã công bố. Overall là trung bình của bốn band, làm tròn đến 0.5 gần nhất. Ví dụ, 6.25 thành 6.5 và 6.75 thành 7.0.</p>
        </details>
        <p style="margin-top:12px"><a class="link" href="kiThi.php">Kỳ thi của tôi <?= icon('right') ?></a></p>
    <?php elseif (objective($detail['single']) && $part['count']!==''): ?>
        <p class="note">Bạn đã trả lời đúng <strong><?= h($part['count']) ?></strong> câu.</p>
    <?php endif; ?>

    <?php if (!$official): ?>
        <h2 class="section"><?= objective($detail['single'])?'Câu hỏi đã luyện':'Nhiệm vụ đã luyện' ?></h2>
        <section class="panel block review">
            <?php if (trim($passage)!==''): ?><details><summary>Đoạn văn đã đọc</summary><div class="text"><?= h($passage) ?></div></details><?php endif; ?>
            <?php if (!$tasks): ?><p class="muted" style="padding-top:12px">Lượt này chưa có bản lưu nội dung đề.</p><?php endif; ?>
            <?php foreach ($tasks as $index=>$q):
                $k=$detail['single'];
                $label=objective($k)?'Câu':($k==='writing'?'Task':'Part');
            ?>
            <details <?= !$index || count($tasks)<=2?'open':'' ?>>
                <summary><?= $label.' '.($index+1) ?></summary>
                <div class="text"><?= h($q['content_snapshot']) ?></div>
                <?php if (objective($k) && in_array($q['question_type'],['multiple_choice','multiple_select'],true)): ?>
                    <?php foreach ((array)json_decode($q['options_snapshot']??'[]',true) as $opt): ?>
                        <?php if (isset($opt['text'])): ?><p class="muted text"><?= h($opt['text']) ?></p><?php endif; ?>
                    <?php endforeach; ?>
                <?php endif; ?>
                <div class="answer">
                    <?php if ($k==='speaking'): ?>
                        <b><?= $q['recorded']?'Bản ghi đã nộp':'Chưa có bản ghi' ?></b>
                        <?php if ($hasAudio && $q['recorded']): ?>
                            <audio controls preload="metadata" data-playback="audioThi.php?id=<?= $id ?>&amp;q=<?= (int)$q['question_id'] ?>"></audio>
                        <?php endif; ?>
                    <?php else: ?>
                        <small><?= $k==='writing'?'Bài viết của bạn':'Câu trả lời của bạn' ?></small>
                        <div class="text"><?= h(displayAnswer($q)) ?></div>
                    <?php endif; ?>
                </div>
            </details>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>

    <?php $comments=array_filter($detail['parts'],fn($g,$k)=>!objective($k) || $g['feedback']!=='' || !empty($criteria[$k]),ARRAY_FILTER_USE_BOTH);
    if ($comments): ?>
        <h2 class="section">Nhận xét của giảng viên</h2>
        <?php foreach ($comments as $k=>$g): ?>
        <article class="panel block">
            <h3 class="row"><?= icon('chat') ?><?= SKILLS[$k] ?></h3>
            <?php if ($g['state']==='grading'): ?>
                <p class="muted">Đang chờ giảng viên chấm bài và trả nhận xét.</p>
            <?php elseif ($g['feedback']!==''): ?>
                <div class="comment text"><?= h($g['feedback']) ?></div>
            <?php else: ?><p class="muted">Giảng viên chưa để lại nhận xét.</p><?php endif; ?>
            <?php foreach ($criteria[$k]??[] as $target=>$scores): ?>
            <details class="criteria">
                <summary>Điểm theo tiêu chí<?= $target>0?' · Task '.(int)$target:'' ?></summary>
                <?php foreach ($scores as $code=>$value): ?>
                    <p class="between"><span><?= h(CRITERIA[$code]??$code) ?></span><b><?= bandText($value) ?></b></p>
                <?php endforeach; ?>
            </details>
            <?php endforeach; ?>
        </article>
        <?php endforeach; ?>
    <?php endif; ?>
    <?php if (!$official): ?>
        <a class="button" href="Luyện%20tập/<?= ['reading'=>'R','listening'=>'L','writing'=>'W','speaking'=>'S'][$detail['single']] ?>.php">Luyện tập tiếp <?= icon('right') ?></a>
    <?php endif; ?>
    <?php if ($hasAudio): ?><script src="phatAm.js?v=3"></script><?php endif; ?>
<?php endif; ?>
</div>
</main>
</body>
</html>
