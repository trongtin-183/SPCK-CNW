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
$ho_ten = $_SESSION['ho_ten'] ?? 'Thí sinh';
require_once __DIR__ . '/../../config.php';

if (!isset($_SESSION['listening_material_id'], $_SESSION['listening_token'], $_SESSION['listening_start_time'])
    || ($_SESSION['listening_owner'] ?? null) !== $_SESSION['user_id']) {
    header("Location: L.php");
    exit;
}

$material_id = (int)$_SESSION['listening_material_id'];

function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
$sql = "
    SELECT
        m.id,
        m.title,
        m.audio_path,
        t.name AS topic_name

    FROM materials m

    JOIN topics t
        ON m.topic_id = t.id

    WHERE m.id = ?
    AND m.skill = 'listening'
";

$stmt = $conn->prepare($sql);

$stmt->bind_param("i", $material_id);

$stmt->execute();

$material = $stmt->get_result()->fetch_assoc();

if (!$material) {
    exit("Không tìm thấy bài nghe.");
}
$sql = "
    SELECT
        id,
        content,
        question_type,
        position,
        correct_answer

    FROM questions

    WHERE material_id = ?

    AND skill = 'listening'

    ORDER BY position ASC, id ASC
";

$stmt = $conn->prepare($sql);

$stmt->bind_param("i", $material_id);

$stmt->execute();

$questions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$sql = "
    SELECT
        o.id,
        o.question_id,
        o.option_label,
        o.option_content

    FROM question_options o

    JOIN questions q
        ON o.question_id = q.id

    WHERE q.material_id = ?
    AND q.skill = 'listening'

    ORDER BY o.question_id, o.option_label
";

$stmt = $conn->prepare($sql);

$stmt->bind_param("i", $material_id);

$stmt->execute();

$result = $stmt->get_result();

$options = [];

while ($row = $result->fetch_assoc()) {
    $options[$row['question_id']][] = $row;
}

$remaining = max(0, $_SESSION['listening_start_time'] + 40 * 60 - time());
$draftKey = 'listening_' . hash('sha256', $_SESSION['listening_token']);
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport"
        content="width=device-width, initial-scale=1">

    <title>Làm bài Listening</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f1f5f9;
            color: #1e293b;
        }

        .container {
            max-width: 900px;
            margin: 40px auto;
            padding: 20px;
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

        .audio-box,
        .question {
            background: white;
            padding: 24px;
            margin-bottom: 20px;
            border-radius: 15px;
            border: 1px solid #e2e8f0;
        }

        audio {
            width: 100%;
        }

        label {
            display: block;
            padding: 12px;
            cursor: pointer;
        }

        label:hover {
            background: #eff6ff;
        }

        input[type="text"],
        select {
            padding: 12px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            max-width: 100%;
        }

        .submit-btn {
            background: #2563eb;
            color: white;
            padding: 14px 30px;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            cursor: pointer;
        }

        /* Khung chứa bài nghe */
        .listening-box {
            background: #ffffff;
            padding: 28px;
            margin-bottom: 24px;
            border-radius: 18px;
            border: 1px solid #dbe4f0;
            box-sizing: border-box;
        }

        /* Tên bài nghe */
        .listening-title {
            font-size: 36px;
            font-weight: 700;
            color: #0f294d;
            margin: 20px 0 24px;
            line-height: 1.4;
        }

        /* Thông tin bài nghe */
        .listening-info {
            font-size: 18px;
            color: #0f294d;
            margin: 0 0 16px;
            line-height: 1.5;
        }

        /* Giao diện điện thoại */
        @media (max-width: 768px) {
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

            .listening-box {
                padding: 18px;
            }

            .listening-title {
                font-size: 26px;
            }

            .listening-info {
                font-size: 16px;
            }


        }
    </style>
</head>

<body>

    <div class="container">
        <div class="header">

            <div>
                <div class="brand">
                    IELTS PATHWAY · THÍ SINH
                </div>

                <h1>Listening Practice</h1>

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
                    <?= gmdate('i:s', $remaining) ?>
                </div>
            </div>

        </div>
        <div id="saveStatus" role="status" style="margin-bottom:14px;color:#475569"></div>
        <div class="listening-box">
            <h1 class="listening-title">
                <?= e($material['title']) ?>
            </h1>
            <p class="listening-info">
                Chủ đề: <?= e($material['topic_name']) ?>
            </p>
            <p class="listening-info">
                Số câu hỏi: <?= count($questions) ?>
            </p>
            <audio id="track" controls preload="metadata" src="../../<?= e($material['audio_path']) ?>">
                Trình duyệt không hỗ trợ phát âm thanh.
            </audio>
            <p id="audioStatus" role="status" style="font-size:14px;color:#475569"></p>
        </div>
        <form id="listening" autocomplete="off" action="nopBaiNghe.php" method="POST">
            <input type="hidden" name="token" value="<?= e($_SESSION['listening_token']) ?>">

            <input type="hidden" name="material_id" value="<?= (int)$material_id ?>">
            <?php foreach ($questions as $index => $q): ?>

                <?php $qid = (int)$q['id']; ?>

                <div class="question">

                    <h3>
                        Câu <?= $index + 1 ?>.
                        <?= e($q['content']) ?>
                    </h3>

                    <?php if ($q['question_type'] === 'multiple_choice'): ?>

                        <?php foreach ($options[$qid] ?? [] as $op): ?>

                            <label>
                                <input
                                    type="radio"
                                    name="answers[<?= $qid ?>]"
                                    value="<?= (int)$op['id'] ?>">

                                <?= e($op['option_label']) ?>.
                                <?= e($op['option_content']) ?>
                            </label>

                        <?php endforeach; ?>

                    <?php elseif ($q['question_type'] === 'multiple_select'): ?>

                        <p>Chọn các đáp án đúng.</p>

                        <?php foreach ($options[$qid] ?? [] as $op): ?>

                            <label>
                                <input
                                    type="checkbox"
                                    name="answers[<?= $qid ?>][]"
                                    value="<?= (int)$op['id'] ?>">

                                <?= e($op['option_label']) ?>.
                                <?= e($op['option_content']) ?>
                            </label>

                        <?php endforeach; ?>

                    <?php elseif ($q['question_type'] === 'fill_blank'): ?>

                        <input
                            type="text"
                            name="answers[<?= $qid ?>]"
                            placeholder="Nhập câu trả lời"
                            autocomplete="off">

                    <?php elseif ($q['question_type'] === 'matching'): ?>

                        <?php
                        $pairs = json_decode($q['correct_answer'], true);

                        if (!is_array($pairs)) {
                            $pairs = [];
                        }

                        $rightAnswers = array_unique(
                            array_column($pairs, 'right')
                        );

                        shuffle($rightAnswers);
                        ?>

                        <?php foreach ($pairs as $i => $pair): ?>

                            <label>
                                <?= e($pair['left']) ?>

                                <select name="answers[<?= $qid ?>][<?= $i ?>]">

                                    <option value="">
                                        -- Chọn đáp án --
                                    </option>

                                    <?php foreach ($rightAnswers as $right): ?>

                                        <option value="<?= e($right) ?>">
                                            <?= e($right) ?>
                                        </option>

                                    <?php endforeach; ?>

                                </select>
                            </label>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </div>

            <?php endforeach; ?>
            <button
                type="submit"
                class="submit-btn">
                Nộp bài
            </button>

        </form>

        <br>

        <a href="L.php">← Quay lại danh sách chủ đề</a>

    </div>

<script>
const form = document.getElementById('listening');
const clock = document.getElementById('timer');
const statusBox = document.getElementById('saveStatus');
const key = <?= json_encode($draftKey) ?>;
// Chỉ khôi phục vị trí, để thí sinh chủ động bấm phát.
const track = document.getElementById('track');
const audioStatus = document.getElementById('audioStatus');
const audioKey = key + '_audio';
let ready = false;
async function restoreAudio() {
    let position = 0;
    try { position = Number(sessionStorage.getItem(audioKey)); } catch {}
    if (position > 0 && position < track.duration) {
        try {
            if (!track.seekable.length || track.seekable.end(track.seekable.length - 1) < position) {
                // Máy chủ không hỗ trợ Range. Tải toàn bộ MP3 khi cần tua lại.
                audioStatus.textContent = 'Đang tải lại âm thanh để tiếp tục nghe…';
                track.controls = false;
                const response = await fetch(track.src);
                if (!response.ok) throw Error();
                const blob = await response.blob();
                await new Promise((resolve, reject) => {
                    track.addEventListener('loadedmetadata', resolve, {once:true});
                    track.addEventListener('error', reject, {once:true});
                    track.src = URL.createObjectURL(blob);
                });
            }
            track.currentTime = position;
            audioStatus.textContent = 'Đã khôi phục vị trí nghe. Nhấn Phát để tiếp tục.';
        } catch {
            audioStatus.textContent = 'Không thể tự tua. Vị trí đã lưu là giây ' + Math.floor(position) + '.';
        } finally { track.controls = true; }
    }
    ready = true;
}
function rememberAudio() {
    if (!ready || track.seeking || track.error) return;
    try { sessionStorage.setItem(audioKey, String(track.currentTime)); } catch {}
}
function audioError() {
    audioStatus.textContent = 'Không tải được âm thanh. Hãy kiểm tra tệp và đường dẫn audio_path.';
}
if (track.error) audioError();
track.addEventListener('error', audioError);
if (track.readyState >= 1) restoreAudio();
else track.addEventListener('loadedmetadata', restoreAudio, {once:true});
track.addEventListener('play', () => audioStatus.textContent = '');
for (const event of ['timeupdate','pause','seeked']) track.addEventListener(event, rememberAudio);
window.addEventListener('pagehide', rememberAudio);

const fields = [...form.querySelectorAll('input:not([type=hidden]), select')];
const isChoice = el => ['radio','checkbox'].includes(el.type);
let deadline = Date.now() + <?= $remaining ?> * 1000;
let sending = false, saving = false, queued = false, debounce;
let localOK = true;

// Khôi phục theo tên câu và giá trị, kể cả khi thứ tự lựa chọn thay đổi.
let draft = <?= json_encode($_SESSION['listening_draft'] ?? [], JSON_HEX_TAG | JSON_INVALID_UTF8_SUBSTITUTE) ?>;
try {
    const saved = sessionStorage.getItem(key);
    if (saved !== null) draft = JSON.parse(saved);
} catch (e) { localOK = false; }
for (const el of fields) {
    const [, id, part] = el.name.match(/^answers\[(\d+)\](?:\[(\d*)\])?$/);
    const value = part ? draft[id]?.[part] : draft[id];
    if (isChoice(el)) el.checked = [].concat(value ?? []).includes(el.value);
    else el.value = value ?? '';
}
statusBox.textContent = Object.keys(draft).length ? 'Đã khôi phục câu trả lời.' : 'Bài làm được lưu tự động.';

function changed() {
    if (sending || Date.now() >= deadline) return;
    const data = {};
    for (const el of fields) {
        const [, id, part] = el.name.match(/^answers\[(\d+)\](?:\[(\d*)\])?$/);
        if (isChoice(el) && !el.checked) continue;
        if (part === '') (data[id] ??= []).push(el.value);
        else if (part !== undefined) (data[id] ??= {})[part] = el.value;
        else data[id] = el.value;
    }
    try {
        sessionStorage.setItem(key, JSON.stringify(data));
        localOK = true;
    } catch (e) { localOK = false; }
    statusBox.textContent = localOK ? 'Đã lưu trong tab này.' : 'Đang lưu lên máy chủ…';
    clearTimeout(debounce);
    debounce = setTimeout(syncDraft, 250);
}

async function syncDraft() {
    if (sending) return;
    if (saving) { queued = true; return; }
    saving = true;
    const body = new FormData(form);
    body.set('save_draft','1');
    try {
        const response = await fetch(form.action, {method:'POST', body});
        if (!response.ok) throw Error();
        const {remaining} = await response.json();
        deadline = Math.min(deadline, Date.now() + remaining * 1000);
        if (!queued && remaining > 0) statusBox.textContent = 'Đã lưu trong phiên làm bài.';
    } catch (e) {
        statusBox.textContent = localOK ? 'Chưa đồng bộ được. Hãy giữ tab này mở.' : 'Không lưu được. Hãy kiểm tra kết nối.';
    } finally {
        saving = false;
        if (queued) { queued = false; syncDraft(); }
    }
}
form.addEventListener('input', changed);
form.addEventListener('change', changed);
form.addEventListener('submit', event => {
    if (sending || (Date.now() < deadline && !confirm('Bạn có chắc muốn nộp bài?'))) {
        event.preventDefault();
        return;
    }
    sending = true;
});
function tick() {
    const left = Math.max(0, Math.ceil((deadline - Date.now()) / 1000));
    clock.textContent = [Math.floor(left/60),left%60].map(n=>String(n).padStart(2,'0')).join(':');
    clock.classList.toggle('warning', left <= 300);
    if (!left && !sending) {
        track.pause();
        sending = true;
        statusBox.textContent = 'Hết giờ. Đang nộp bài…';
        form.submit();
    }
}
window.addEventListener('pageshow', e => { if (e.persisted) location.reload(); });
document.addEventListener('visibilitychange', tick);
if (Object.keys(draft).length && deadline > Date.now()) syncDraft();
setInterval(syncDraft, 60000);
setInterval(tick, 250);
tick();
</script>

</body>

</html>