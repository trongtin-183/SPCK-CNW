<?php
session_start(['gc_maxlifetime' => 3600]);

if (!isset($_SESSION['user_id'])) {
    header("Location: ../../login.php");
    exit;
}

if (($_SESSION['role'] ?? '') !== 'student') {
    http_response_code(403);
    exit("Bạn không có quyền truy cập.");
}

require_once __DIR__ . '/../../config.php';

$ho_ten = $_SESSION['ho_ten'] ?? 'Thí sinh';

// Kiểm tra đề Speaking đã random
if (!isset($_SESSION['speaking_question_id'], $_SESSION['speaking_start_time'], $_SESSION['speaking_token'])
    || ($_SESSION['speaking_owner'] ?? null) !== (int)$_SESSION['user_id']) {
    header("Location: S.php");
    exit;
}

$question_id = (int)$_SESSION['speaking_question_id'];

// Chỉ trình duyệt đang đăng nhập đúng lượt được mở bản nháp.
require_once __DIR__.'/../audioStorage.php';
$draft = $_SESSION['speaking_draft'] ?? [];
$version = '';
if (($draft['key'] ?? '') === hash('sha256',$_SESSION['speaking_token'])
    && $draft['uid'] === (int)$_SESSION['user_id'] && $draft['qid'] === $question_id) {
    $source = serverDraftDirectory().'/'.$draft['name'];
    if (is_file($source)) $version = hash('sha256', $draft['name'].'-'.$draft['size']);
}
if (isset($_GET['preview'])) {
    if (!$version || $_GET['preview'] !== $version) { http_response_code(404); exit; }
    guiAmThanh($source);
}

// Lấy thông tin đề Speaking
$sql = "
    SELECT
        q.id,
        q.content,
        q.topic_id,
        t.name AS topic_name

    FROM questions q

    JOIN topics t
        ON q.topic_id = t.id

    WHERE q.id = ?
    AND q.skill = 'speaking'
    AND q.question_type = 'speaking_prompt'
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $question_id);
$stmt->execute();

$question = $stmt->get_result()->fetch_assoc();

if (!$question) {
    exit("Không tìm thấy đề bài Speaking.");
}

// Thời gian làm bài

$duration = 15 * 60;

$remainingTime = max(
    0,
    $duration - (time() - $_SESSION['speaking_start_time'])
);

// Token nộp bài


function e($value): string
{
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        'UTF-8'
    );
}
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Luyện nói | IELTS Pathway</title>

    <style>
        * {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f1f5f9;
    color: #0f294d;
}

.container {
    max-width: 1400px;
    margin: 0 auto;
    padding: 30px;
}

.header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: #ffffff;
    padding: 25px 30px;
    border-radius: 18px;
    border: 1px solid #dbe4f0;
    margin-bottom: 24px;
}

.brand {
    font-size: 13px;
    font-weight: 700;
    letter-spacing: 2px;
    color: #2563eb;
}

.header h1 {
    font-size: 30px;
    margin: 10px 0;
    color: #0f294d;
}

.student-name {
    font-size: 15px;
    color: #64748b;
}
.timer-box {
    background: #eff6ff;
    border: 1px solid #bfdbfe;
    padding: 15px 28px;
    border-radius: 14px;
    text-align: center;
}

.timer-label {
    font-size: 13px;
    color: #64748b;
    margin-bottom: 6px;
}

.timer {
    font-size: 32px;
    font-weight: bold;
    color: #2563eb;
    font-variant-numeric: tabular-nums;
}

.timer.warning {
    color: #dc2626;
}
.speaking-layout {
    display: grid;
    grid-template-columns: 1fr 1.2fr;
    gap: 24px;
    align-items: stretch;
}

.question-box,
.answer-box {
    background: #ffffff;
    border: 1px solid #dbe4f0;
    border-radius: 18px;
    padding: 28px;
    min-width: 0;
}

.section-title {
    font-size: 22px;
    font-weight: 700;
    color: #0f294d;
    margin: 0 0 22px;
    padding-bottom: 16px;
    border-bottom: 1px solid #e2e8f0;
}
.topic-badge {
    display: inline-block;
    background: #eff6ff;
    color: #2563eb;
    padding: 10px 16px;
    border-radius: 20px;
    font-size: 14px;
    font-weight: 600;
    margin-bottom: 22px;
}

.question-content {
    background: #f8fafc;
    padding: 24px;
    border-radius: 14px;
    border-left: 4px solid #2563eb;
    font-size: 18px;
    line-height: 1.9;
    color: #1e293b;
    overflow-wrap: anywhere;
    max-height: 450px;
    overflow-y: auto;
}

.instruction {
    margin-top: 24px;
    padding: 18px;
    background: #fffbeb;
    border: 1px solid #fde68a;
    border-radius: 12px;
    color: #92400e;
    font-size: 15px;
    line-height: 1.8;
}

.instruction ul {
    padding-left: 20px;
    margin-bottom: 0;
}.answer-box {
    display: flex;
    flex-direction: column;
}

.speaking-area {
    width: 100%;
    min-height: 430px;
    flex: 1;
    padding: 22px;
    border: 1px solid #cbd5e1;
    border-radius: 14px;
    background: #ffffff;
    font-family: Arial, sans-serif;
    font-size: 17px;
    line-height: 1.8;
    color: #1e293b;
    resize: vertical;
    outline: none;
    transition: 0.2s;
}

.speaking-area:focus {
    border-color: #2563eb;
    box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.08);
}

.speaking-area::placeholder {
    color: #94a3b8;
}

.answer-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-top: 18px;
    gap: 12px;
    flex-wrap: wrap;
}

.word-count {
    font-size: 15px;
    font-weight: 600;
    color: #64748b;
}

.word-count.completed {
    color: #16a34a;
}

.save-status {
    color: #64748b;
    font-size: 14px;
}

.progress-bar {
    height: 6px;
    background: #e2e8f0;
    border-radius: 10px;
    margin-top: 16px;
    overflow: hidden;
}

.progress-fill {
    width: 0%;
    height: 100%;
    background: #2563eb;
    border-radius: 10px;
    transition: width 0.3s;
}
.action-bar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-top: 24px;
    background: white;
    padding: 20px 28px;
    border: 1px solid #dbe4f0;
    border-radius: 18px;
}

.back-btn {
    text-decoration: none;
    color: #64748b;
    font-weight: 600;
    font-size: 15px;
}

.back-btn:hover {
    color: #2563eb;
}

.submit-btn {
    background: #2563eb;
    color: white;
    border: none;
    padding: 15px 35px;
    border-radius: 12px;
    font-size: 16px;
    font-weight: 600;
    cursor: pointer;
    transition: 0.2s;
}

.submit-btn:hover {
    background: #1d4ed8;
    transform: translateY(-2px);
}

.submit-btn:disabled {
    background: #94a3b8;
    cursor: not-allowed;
}
@media (max-width: 900px) {
    .speaking-layout {
        grid-template-columns: 1fr;
    }

    .container {
        padding: 15px;
    }

    .question-box,
    .answer-box {
        padding: 20px;
    }

    .speaking-area {
        min-height: 350px;
    }
}

@media (max-width: 600px) {
    .header {
        flex-direction: column;
        align-items: flex-start;
        gap: 20px;
        padding: 20px;
    }

    .header h1 {
        font-size: 24px;
    }

    .timer-box {
        width: 100%;
    }

    .question-content {
        font-size: 16px;
        padding: 16px;
    }

    .action-bar {
        padding: 16px;
    }

    .submit-btn {
        padding: 13px 22px;
    }
}    
.answer-box {min-width:0}
.controls {display:flex;flex-wrap:wrap;gap:12px;margin:18px 0}
.controls button {border:1px solid #bfdbfe;background:#eff6ff;color:#1647a5;padding:13px 18px;border-radius:12px;font-weight:700;cursor:pointer}
.controls #record {background:#1d4ed8;color:white}
.controls #stop {background:#fff1f2;color:#be123c;border-color:#fecdd3}
.controls button:disabled {opacity:.45;cursor:default}
#elapsed {font:bold 34px monospace;color:#0f294d}
#status {line-height:1.6;color:#475569;margin:18px 0}
#player {width:100%}
</style>
</head>

<body>
    <div class="container">

    <div class="header">

        <div>
            <div class="brand">
                IELTS PATHWAY · THÍ SINH
            </div>

            <h1>Speaking Practice</h1>

            <div class="student-name">
                Thí sinh:
                <strong><?= e($ho_ten) ?></strong>
            </div>
        </div>

        <div class="timer-box">
            <div class="timer-label">
                Thời gian còn lại
            </div>

            <div class="timer" id="timer">
                <?= gmdate('i:s', $remainingTime) ?>
            </div>
        </div>

    </div>
    <form action="nopBaiNoi.php"
      method="POST" enctype="multipart/form-data"
      id="speakingForm">

    <input
        type="hidden"
        name="question_id"
        value="<?= (int)$question['id'] ?>"
    >

    <input
        type="hidden"
        name="token"
        value="<?= e($_SESSION['speaking_token']) ?>"
    >

    <div class="speaking-layout">
        <div class="question-box">

    <h2 class="section-title">
        Đề bài Speaking
    </h2>

    <div class="topic-badge">
        Chủ đề: <?= e($question['topic_name']) ?>
    </div>

    <div class="question-content">
        <?= nl2br(e($question['content'])) ?>
    </div>

    <div class="instruction">

        <strong>Hướng dẫn làm bài</strong>

        <ul>
            <li>Đọc đề và trả lời bằng tiếng Anh.</li>
            <li>Cho phép dùng micro. Nhấn Dừng để nghe lại trước khi nộp.</li>
            <li>Ghi lại sẽ thay thế bản thu cũ khi có âm thanh mới.</li>
            <li>Hết giờ, micro sẽ dừng. Bạn vẫn cần nhấn Nộp bài.</li>
        </ul>
    </div>
</div>
<div class="answer-box">
    <h2 class="section-title">Bản ghi của bạn</h2>
    <div id="elapsed">00:00</div>
    <div class="controls">
        <button type="button" id="record" disabled>● Ghi âm</button>
        <button type="button" id="stop" disabled>■ Dừng và nghe lại</button>
    </div>
    <audio id="player" controls controlslist="nodownload" hidden></audio>

    <p role="status" id="status">Đang kiểm tra bản nháp…</p>
    <button type="submit" class="submit-btn" id="send" disabled>Nộp bài nói</button>
    <p><a href="S.php">← Danh sách chủ đề</a></p>
</div>
</div>
</form>
</div>
<script src="../phatAm.js?v=3"></script>
<script>
const byId = id => document.getElementById(id);
const form = byId('speakingForm'), rec = byId('record'), stopBtn = byId('stop');
const player = byId('player'), send = byId('send'), note = byId('status');
const timer = byId('timer'), elapsed = byId('elapsed');
const deadline = Date.now() + <?= (int)$remainingTime ?> * 1000;
let version = <?= json_encode($version) ?>;
let recorder, stream, started, busy = false, unsaved = null;
const mime = window.MediaRecorder && ['audio/webm;codecs=opus','audio/ogg;codecs=opus']
    .find(t => MediaRecorder.isTypeSupported(t));
const supported = mime && navigator.mediaDevices?.getUserMedia;
function clock(seconds) {
    return [Math.floor(seconds/60),seconds%60].map(n=>String(n).padStart(2,'0')).join(':');
}
function tick() {
    const left = Math.max(0,Math.ceil((deadline-Date.now())/1000));
    timer.textContent = clock(left);
    timer.classList.toggle('warning',left<=300);
    if (recorder?.state==='recording') {
        elapsed.textContent = clock(Math.floor((Date.now()-started)/1000));
        if (!left) stopRecording();
    }
    rec.disabled = busy || !left || !supported;
    stopBtn.disabled = recorder?.state!=='recording';
    send.disabled = busy || (!version && !unsaved);
}

// Dùng chung biểu mẫu, token và phiên bản để tránh gửi nhầm bản ghi ở tab khác.
async function request(action, chunk, first) {
    const body = new FormData(form);
    body.set('version',version);
    body.set('action',action);
    if (chunk) {
        body.set('recording',chunk,'part');
        body.set('first',first?'1':'0');
    }
    const result = await fetch(form.action,{method:'POST',body});
    if (result.redirected && result.url.endsWith('/nopBaiNoi.php')) {
        location.replace(result.url);
        return;
    }
    if (result.redirected) throw Error('Phiên đã hết. Hãy đăng nhập lại.');
    if (!result.ok) throw Error(new DOMParser().parseFromString(await result.text(),'text/html').body.textContent.slice(0,180));
    version = (await result.json()).version;
}

function stopRecording() {
    if (recorder?.state==='recording') recorder.stop();
    stream?.getTracks().forEach(t=>t.stop());
    stopBtn.disabled=true;
}
stopBtn.onclick=stopRecording;
rec.onclick=async()=>{
    if (busy || Date.now()>=deadline || ((version || unsaved) && !confirm('Thay bản thu hiện tại?'))) return;
    player.pause();
    busy=true;
    tick();
    try {
        stream=await navigator.mediaDevices.getUserMedia({audio:true});
        if (Date.now()>=deadline) throw Error();
        recorder=new MediaRecorder(stream,{mimeType:mime,audioBitsPerSecond:24000});
        const parts=[];
        let queue=Promise.resolve(), failed=false;
        recorder.ondataavailable=e=>{
            if (!e.data.size) return;
            const first = parts.push(e.data)===1;
            // Gửi đúng thứ tự. Nếu mất mạng, giữ tạm bản thu trong RAM để thử lại.
            queue=queue.then(async()=>{
                if (failed) return;
                await request('draft',e.data,first);
                note.textContent='Đang ghi âm. Máy chủ đã nhận phần vừa ghi.';
            }).catch(()=>{
                failed=true;
                note.textContent='Chưa lưu được nháp. Giữ trang này để thử lại khi nộp.';
            });
        };
        recorder.onstop=async()=>{
            stream.getTracks().forEach(t=>t.stop());
            note.textContent='Đang hoàn tất bản thu…';
            await queue;
            if (parts.length) {
                const clip=new Blob(parts,{type:mime});
                if (player.src.startsWith('blob:')) URL.revokeObjectURL(player.src);
                player.src=URL.createObjectURL(clip);
                player.hidden=false;
                rec.textContent='● Ghi lại';
                unsaved=failed?clip:null;
                note.textContent=failed?'Chưa lưu xong. Nhấn Nộp bài nói để thử gửi lại.':
                    'Đã lưu nháp trên máy chủ. Hãy nghe lại rồi nhấn Nộp bài nói.';
            } else note.textContent='Không thu được âm thanh mới.';
            busy=false;
            tick();
        };
        started=Date.now();
        recorder.start(5000);
        note.textContent='Đang ghi âm. Tự lưu lên máy chủ mỗi 5 giây.';
    } catch {
        stream?.getTracks().forEach(t=>t.stop());
        busy=false;
        note.textContent='Không mở được micro. Hãy kiểm tra thời gian, thiết bị và quyền truy cập.';
    }
    tick();
};
form.onsubmit=async e=>{
    e.preventDefault();
    if (busy || (!version && !unsaved) || !confirm('Nộp bản ghi này cho giảng viên?')) return;
    busy=true;
    tick();
    note.textContent='Đang nộp bài…';
    try {
        if (unsaved) {
            await request('draft',unsaved,true);
            unsaved=null;
        }
        await request('submit');
    } catch (err) {
        note.textContent='Chưa xác nhận nộp bài. '+err.message;
        busy=false;
        tick();
    }
};
if (version) {
    player.hidden=false;
    rec.textContent='● Ghi lại';
    phatAm(player,'lamBaiNoi.php?preview='+encodeURIComponent(version),note);
} else note.textContent=supported?'Sẵn sàng ghi âm.':'Hãy dùng Chrome/Edge với HTTPS hoặc localhost và cho phép micro.';
window.addEventListener('beforeunload',e=>{
    if(recorder?.state==='recording' || unsaved) { e.preventDefault(); e.returnValue=''; }
});
window.addEventListener('pagehide',stopRecording);
window.addEventListener('pageshow',e=>{if(e.persisted) location.reload();});
tick();
setInterval(tick,250);
setInterval(()=>fetch('lamBaiNoi.php',{method:'HEAD',cache:'no-store'}).catch(()=>{}),300000);
</script>
</body>
</html>
