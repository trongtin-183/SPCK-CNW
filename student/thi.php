<?php
require __DIR__ . '/examCore.php';
function h($s)
{
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
// Đổi đáp án đã lưu (ID lựa chọn / JSON) thành chữ để thí sinh đọc được.
function answerText(string $type, ?string $value, array $opts): string
{
    if ($value === null || trim($value) === '') return 'Chưa trả lời';
    if ($type === 'fill_blank') return $value;
    $items = json_decode($value, true);
    if (!is_array($items)) return $value;
    $out = [];
    if ($type === 'matching') {
        foreach ($items as $i => $x) $out[] = ($opts['left'][$i] ?? 'Mục ' . ($i + 1)) . ' → ' . ($x === '' ? 'Chưa nối' : $x);
    } else {
        $map = array_column($opts, 'text', 'id');
        foreach ($items as $x) $out[] = $map[$x] ?? $x;
    }
    return implode("\n", $out);
}
$api = isset($_GET['api']);
$file = null;
header('Cache-Control: no-store');
try {
    $uid = authExam();
    if (isset($_POST['session'])) {
        $id = tx(fn() => enterExam($uid, (int)$_POST['session']));
        header("Location: thi.php?id=$id", true, 303);
        exit;
    }
    $id = (int)($_GET['id'] ?? 0);
    if ($api) {
        header('Content-Type: application/json');
        checkExam($_SERVER['REQUEST_METHOD'] === 'POST', 'Cần gửi POST.');
        $skill = $_POST['skill'] ?? '';
        $result = tx(function () use ($uid, $id, $skill, &$file) {
            $current = advance($id, $uid);
            if (($current['skill'] ?? null) !== $skill || !$current) return ['reload' => true];
            if (isset($_FILES['audio'])) {
                checkExam($skill === 'speaking', 'Sai kỹ năng.');
                $file = acceptWav($_FILES['audio']);
            }
            $saved = saveExam($id, $skill, $current['deadline'], $file);
            if (isset($_POST['finish'])) {
                advance($id, $uid, $skill);
                return ['reload' => true];
            }
            return ['saved' => $saved, 'left' => max(0, $current['deadline'] - time())];
        });
        echo enc($result);
        exit;
    }
    $state = tx(fn() => advance($id, $uid));
    $a = one('SELECT * FROM attempts WHERE id=? AND user_id=?', $id, $uid);
    if ($state) {
        $skill = $state['skill'];
        $model = [
            'id' => $id,
            'skill' => $skill,
            'csrf' => $_SESSION['exam_csrf'],
            'left' => max(0, $state['deadline'] - time()),
            'questions' => examData($id, $skill),
            'materials' => rows('SELECT content_snapshot content,part_no FROM attempt_materials WHERE attempt_id=? AND skill=? ORDER BY part_no', $id, $skill)
        ];
    }
} catch (Throwable $e) {

    error_log($e->getMessage());
    $msg = $e instanceof DomainException ? $e->getMessage() : 'Chưa xử lý được. Kiểm tra cơ sở dữ liệu và nhật ký máy chủ.';
    http_response_code(409);
    if ($api) {
        header('Content-Type: application/json');
        exit(enc(['error' => $msg]));
    }
    exit('<meta charset="utf-8"><p>' . h($msg) . '</p><a href="kiThi.php">Về kỳ thi của tôi</a>');
}
?>
<!doctype html>
<html lang="vi">
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Thi chính thức · IELTS Pathway</title>
<style>
    summary { display: inline-block; padding: 10px 18px; border-radius: 10px; background: #1754c8; color: white; font-weight: 600; cursor: pointer }
    .q { margin-top: 10px; padding: 14px; border-left: 5px solid; border-radius: 8px; overflow-wrap: anywhere }
    .q div { white-space: pre-wrap; margin-top: 6px }
    .q.right { border-color: #15803d; background: #f0fdf4 }
    .q.wrong { border-color: #b42318; background: #fef3f2 }
    * {
        box-sizing: border-box
    }

    body {
        background: #f1f5fb;
        color: #163052;
        margin: 0;
        font: 16px/1.55 system-ui, sans-serif
    }

    main {
        max-width: 1040px;
        padding: 16px;
        margin: 16px auto 80px
    }

    header,
    section,
    footer {
        background: white;
        border: 1px solid #dbe4ef;
        padding: 24px;
        border-radius: 18px;
        margin-bottom: 16px
    }

    header,
    footer,
    nav {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap
    }

    header,
    footer {
        position: sticky;
        top: 0;
        z-index: 2;
        box-shadow: 0 4px 16px #1526590a
    }

    footer {
        bottom: 0;
        top: auto
    }

    nav {
        margin: 20px 0
    }

    nav span {
        flex: 1;
        text-align: center;
        padding: 10px;
        border-radius: 12px;
        background: #dfe8f6
    }

    .active,
    button {
        background: #1d4ed8;
        color: white
    }

    small,
    a,
    #time {
        color: #1954cc;
        font-weight: 700
    }

    #time {
        font: 700 32px monospace;
        display: block
    }

    h1,
    h2,
    h3,
    p {
        margin: 4px 0 12px
    }

    article {
        padding: 18px 0;
        border-top: 1px solid #e2e8f0;
        overflow-wrap: anywhere
    }

    label {
        display: block;
        padding: 8px
    }

    label:hover {
        background: #eff6ff
    }

    input,
    select,
    textarea,
    button {
        font: inherit;
        max-width: 100%;
        padding: 10px;
        border: 1px solid #bccbde;
        border-radius: 10px;
        accent-color: #1754c8
    }

    textarea {
        width: 100%;
        min-height: 280px
    }

    audio {
        display: block;
        width: 100%;
        margin: 12px 0
    }

    button {
        padding: 11px 18px;
        border: none;
        font-weight: 600;
        cursor: pointer;
        margin: 4px
    }

    button:disabled {
        opacity: .48;
        cursor: default
    }

    .passage {
        background: #f5f8ff;
        max-height: 45vh;
        overflow: auto;
        padding: 20px;
        border-radius: 12px;
        white-space: pre-wrap
    }

    p {
        white-space: pre-wrap
    }

    .error {
        color: #b42318 !important
    }

    @media(max-width:660px) {
        main {
            padding: 6px
        }

        header,
        section,
        footer {
            padding: 12px
        }

        header small {
            display: none
        }

        h1 {
            font-size: 21px
        }

        header {
            font-size: 13px
        }

        #time {
            font-size: 22px
        }

        nav span {
            flex: 40%
        }

        footer {
            font-size: 14px
        }
    }
</style>
<main>
    <header>
        <div><small>IELTS PATHWAY &nbsp; / &nbsp; KỲ THI CHÍNH THỨC</small>
            <h1><?= $state ? ucfirst($skill) : 'Đã nộp bài thi' ?></h1>
            <?= h($_SESSION['ho_ten'] ?? 'Thí sinh') ?> · Lượt #<?= $id ?> · Đề #<?= (int)$a['exam_id'] ?>
        </div>
        <?php if ($state): ?><div>Thời gian còn lại<b id="time"></b></div><?php endif ?>
    </header>
    <?php if (!$state): ?>
        <section>
            <h2><?= $a['status'] === 'graded' ? 'Đã chấm' : 'Chờ giảng viên chấm' ?></h2>
            <p>Đã khóa bài lúc <?= h($a['submitted_at']) ?> (giờ Việt Nam)</p>
            <?php $showAnswers = $a['submitted_at'] !== null; // Điều kiện mở đáp án ?>
            <?php foreach (MINUTES as $s => $m):
                $r = one("SELECT COUNT(*) total, COUNT(COALESCE(answer,audio_path)) done FROM attempt_answers JOIN attempt_questions USING(attempt_id,question_id) WHERE attempt_id=? AND skill=?", $id, $s);
                $g = one('SELECT * FROM grades WHERE attempt_id=? AND skill=?', $id, $s); ?>
                <article><b><?= ucfirst($s) ?></b> · Đã trả lời <?= $r['done'] . '/' . $r['total'] ?> ·
                    <?= isset($g['correct_count']) ? 'Đúng ' . (int)$g['correct_count'] . '/20' : (isset($g['band']) ? 'Band ' . h($g['band']) : 'Chờ chấm') ?>
                    <p><?= nl2br(h($g['feedback'] ?? '')) ?></p>
                    <?php // Chỉ Listening, Reading và chỉ khi bài đã nộp mới gửi đáp án ra trình duyệt.
                    if ($showAnswers && in_array($s, ['listening', 'reading'], true)):
                        $review = rows('SELECT q.question_type type, q.content_snapshot prompt, q.options_snapshot opts,
                                q.correct_answer_snapshot correct, q.explanation_snapshot explanation, x.answer
                            FROM attempt_questions q JOIN attempt_answers x USING(attempt_id,question_id)
                            WHERE q.attempt_id=? AND q.skill=? ORDER BY q.position', $id, $s); ?>
                        <details>
                            <summary>Xem đáp án <?= ucfirst($s) ?></summary>
                            <?php foreach ($review as $n => $q):
                                $opts = json_decode($q['opts'] ?? '[]', true) ?: [];
                                $empty = $q['answer'] === null;
                                // So sánh giống hệt hàm scoreExam() để khớp với số câu đúng.
                                $ok = !$empty && ($q['type'] === 'fill_blank'
                                    ? strcasecmp(trim($q['answer']), trim($q['correct'])) === 0
                                    : $q['answer'] === $q['correct']); ?>
                                <div class="q <?= $ok ? 'right' : 'wrong' ?>">
                                    <b>Câu <?= $n + 1 ?>: <?= $ok ? '✓ Đúng' : ($empty ? '✗ Chưa trả lời' : '✗ Sai') ?></b>
                                    <div><?= h($q['prompt']) ?></div>
                                    <div>Bạn chọn: <b><?= h(answerText($q['type'], $q['answer'], $opts)) ?></b></div>
                                    <div>Đáp án đúng: <b><?= h(answerText($q['type'], $q['correct'], $opts)) ?></b></div>
                                    <?php if (trim((string)$q['explanation']) !== ''): ?>
                                        <div>Giải thích: <?= h($q['explanation']) ?></div>
                                    <?php endif ?>
                                </div>
                            <?php endforeach ?>
                        </details>
                    <?php endif ?>
                </article>
            <?php endforeach ?>
            <a href="kiThi.php">Kỳ thi của tôi</a>
        </section>
    <?php else: ?>
        <nav><?php foreach (MINUTES as $s => $m): ?><span class="<?= $s === $skill ? 'active' : '' ?>"><?= ucfirst($s) ?> · <?= $m ?>′</span><?php endforeach ?></nav>
        <?php if ($skill === 'speaking') require __DIR__ . '/kiemTraMicro.php'; ?>
        <div id="work"></div>
        <footer><span id="info" role="status">Chỉ dữ liệu đã lưu trước hạn mới được chấm.</span>
            <button id="finish"><?= $skill === 'speaking' ? 'Nộp toàn bài' : 'Hoàn thành và chuyển phần →' ?></button>
        </footer>
        <script src="phatAm.js?v=3"></script>
        <script type="application/json" id="model">
            <?= json_encode($model, JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>
        </script> 
        <script>
            'use strict';
            const model = JSON.parse(document.querySelector('#model').textContent);
            const {
                id,
                skill,
                questions,
                materials
            } = model;
            const info = document.querySelector('#info'),
                finish = document.querySelector('#finish');
            let deadline = Date.now() + model.left * 1000,
                busy = false,
                closing = false,
                recording = false,
                retry;
            const pending = new Map(),
                marks = new Map(),
                tracks = [];

            function node(parent, tag, text, cls) {
                const e = document.createElement(tag);
                if (text != null) e.textContent = text;
                if (cls) e.className = cls;
                parent.append(e);
                return e;
            }

            function notice(text, error = false) {
                info.textContent = text;
                info.classList.toggle('error', error);
            }

            function stash(q) {
                return 'official-' + id + '-' + q.id;
            }

            function queue(q, value) {
                const item = {
                    value,
                    rev: Number(q.revision)
                };
                pending.set(q.id, item);
                try {
                    sessionStorage.setItem(stash(q), JSON.stringify(item));
                } catch {}
                marks.get(q.id).textContent = 'Chưa lưu';
                clearTimeout(retry);
                retry = setTimeout(() => sync(), 300);
            }
            async function sync(final = false, audio = null) {
                if (busy || closing) return false;
                busy = true;
                finish.disabled = true;
                const batch = audio ? new Map([
                    [audio.q.id, {
                        rev: Number(audio.q.revision)
                    }]
                ]) : new Map(pending);
                const data = new FormData();
                data.set('csrf', model.csrf);
                data.set('skill', skill);
                data.set('changes', JSON.stringify(Object.fromEntries(batch)));
                if (final) data.set('finish', '1');
                if (audio) data.set('audio', audio.blob, 'part.wav');
                if (final) {
                    document.querySelector('#work').inert = true;
                    notice('Đang chốt phần thi…');
                }
                try {
                    const res = await fetch('thi.php?api=1&id=' + id, {
                        method: 'POST',
                        body: data,
                        signal: typeof AbortSignal.timeout === 'function' ? AbortSignal.timeout(audio ? 90000 : 12000) : undefined
                    });
                    if (res.redirected) throw Error('Phiên đăng nhập đã hết hạn.');
                    if (res.status === 413) throw Error('Tệp quá lớn. Kiểm tra giới hạn tải lên trên máy chủ.');
                    const result = await res.json();
                    if (result.error) throw Error(result.error);
                    if (result.reload) {
                        closing = true;
                        for (const q of questions) try {
                            sessionStorage.removeItem(stash(q));
                        } catch {}
                        location.reload();
                        return true;
                    }
                    deadline = Date.now() + result.left * 1000;
                    for (const [qid, item] of batch) {
                        const q = questions.find(q => q.id === qid);
                        q.revision = result.saved[qid];
                        if (!audio && pending.get(qid) !== item) {
                            pending.get(qid).rev = q.revision;
                            try {
                                sessionStorage.setItem(stash(q), JSON.stringify(pending.get(qid)));
                            } catch {}
                            continue;
                        }
                        pending.delete(qid);
                        try {
                            sessionStorage.removeItem(stash(q));
                        } catch {}
                        marks.get(qid).textContent = (skill==='speaking'?'Đã lưu nháp':'Đã lưu');
                    }
                    if (batch.size) notice(pending.size ? 'Đang đồng bộ…' : (skill==='speaking'?'Đã lưu nháp':'Đã lưu'));
                    return true;
                } catch (e) {
                    notice('Chưa lưu. ' + e.message, true);
                    return false;
                } finally {
                    busy = false;
                    if (!closing) {
                        finish.disabled = recording;
                        document.querySelector('#work').inert = false;
                        if (pending.size) {
                            clearTimeout(retry);
                            retry = setTimeout(() => sync(), 1400);
                        }
                    }
                }
            }

            function audioElement(parent, url) {
                const a = node(parent, 'audio');
                a.controls = true;
                a.setAttribute('controlslist','nodownload');
                a.preload = 'metadata';
                if(url.startsWith('blob:')) a.src=url; else phatAm(a,url);
                a.onerror = () => notice('Không phát được âm thanh. Kiểm tra kết nối hoặc tệp âm thanh.', true);
                a.onplay = () => tracks.forEach(t => {
                    if (t !== a) t.pause();
                });
                tracks.push(a);
                return a;
            }

            function question(box, q, i) {
                const row = node(box, 'article');
                node(row, 'p', (i + 1) + '. ' + q.prompt);
                const mark = node(row, 'small', Number(q.saved) ? (skill==='speaking'?'Đã lưu nháp':'Đã lưu') : 'Chưa trả lời');
                marks.set(q.id, mark);
                let v = q.answer;
                try {
                    const local = JSON.parse(sessionStorage.getItem(stash(q)));
                    if (local && local.rev === Number(q.revision) && skill !== 'speaking') {
                        v = local.value;
                        queue(q, v);
                    }
                } catch {}
                if (q.type === 'speaking_prompt') {
                    speaker(row, q);
                    return;
                }
                if (q.type === 'writing_prompt' || q.type === 'fill_blank') {
                    const writing = q.type === 'writing_prompt';
                    const field = node(row, writing ? 'textarea' : 'input');
                    field.value = v ?? '';
                    field.placeholder = writing ? 'Write your answer here…' : 'Nhập đáp án';
                    field.maxLength = writing ? 20000 : 500;
                    field.autocomplete = 'off';
                    const count = node(row, 'span');
                    const words = () => {
                        if (writing) count.textContent = ' ' + (field.value.trim().match(/\S+/g) || []).length + ' từ';
                    };
                    words();
                    field.oninput = () => {
                        words();
                        queue(q, field.value);
                    };
                } else if (q.type === 'matching') {
                    const selects = q.opts.left.map((name, j) => {
                        const label = node(row, 'label', name + '  ');
                        const select = node(label, 'select');
                        select.add(new Option('Chọn đáp án', ''));
                        q.opts.right.forEach(x => select.add(new Option(x, x)));
                        select.value = v?.[j] ?? '';
                        select.onchange = () => queue(q, selects.map(e => e.value));
                        return select;
                    });
                } else {
                    for (const opt of q.opts) {
                        const label = node(row, 'label'),
                            field = node(label, 'input');
                        field.type = q.type === 'multiple_choice' ? 'radio' : 'checkbox';
                        field.name = 'q' + q.id;
                        field.value = opt.id;
                        field.checked = v?.includes(opt.id) || false;
                        label.append(' ' + opt.text);
                        field.onchange = () => queue(q, [...row.querySelectorAll('input:checked')].map(el => el.value));
                    }
                }
            }
            // Chuẩn hóa bản ghi tại trình duyệt thành PCM mono 16 kHz.
            async function wav(blob) {
                const decoder = new OfflineAudioContext(1, 1, 16000);
                const buffer = await decoder.decodeAudioData(await blob.arrayBuffer());
                const pcm = buffer.getChannelData(0);
                const n = pcm.length * 2,
                    bytes = new ArrayBuffer(n + 44),
                    v = new DataView(bytes);
                const tag = (pos, t) => [...t].forEach((ch, i) => v.setUint8(pos + i, ch.charCodeAt(0)));
                tag(0, 'RIFF');
                v.setUint32(4, n + 36, true);
                tag(8, 'WAVEfmt ');
                v.setUint32(16, 16, true);
                v.setUint16(20, 1, true);
                v.setUint16(22, 1, true);
                v.setUint32(24, 16000, true);
                v.setUint32(28, 32000, true);
                v.setUint16(32, 2, true);
                v.setUint16(34, 16, true);
                tag(36, 'data');
                v.setUint32(40, n, true);
                for (let i = 0; i < pcm.length; i++) v.setInt16(44 + i * 2, Math.max(-1, Math.min(1, pcm[i])) * 32767, true);
                return new Blob([bytes], {
                    type: 'audio/wav'
                });
            }

            function speaker(row, q) {
                const btn = node(row, 'button', 'Ghi âm'),
                    again = node(row, 'button', 'Thử gửi lại');
                again.hidden = true;
                let recorder, stream, blob, preview;
                const remote = () => 'audioThi.php?id=' + id + '&q=' + q.id + '&v=' + q.revision;
                if (Number(q.recorded)) preview = audioElement(row, remote());
                async function upload() {
                    if (busy || recording) return;
                    recording = true;
                    again.disabled = true;
                    marks.get(q.id).textContent = 'Đang tải lên…';
                    const ok = await sync(false, {
                        q,
                        blob
                    });
                    recording = false;
                    finish.disabled = false;
                    again.disabled = false;
                    again.hidden = ok;
                    if (ok) {
                        q.recorded = 1;
                        // Bản vừa thu đã có sẵn để nghe lại. Khi F5 mới đọc từ máy chủ.
                        blob = null;
                    } else marks.get(q.id).textContent = 'Bản mới chưa lưu. Chỉ bản đã nhận trước hạn được chấm.';
                }
                again.onclick = upload;
                btn.onclick = async () => {
                    if (recorder?.state === 'recording') {
                        recorder.stop();
                        return;
                    }
                    if (busy || recording) return;
                    if (!window.examMic.available()) return;
                    recording = true;
                    finish.disabled = true;
                    btn.disabled = true;
                    const mark = marks.get(q.id);
                    const reset = () => {
                        stream?.getTracks().forEach(t => t.stop());
                        recording = false;
                        btn.disabled = false;
                        finish.disabled = busy;
                        btn.textContent = preview ? 'Ghi lại' : 'Ghi âm';
                    };
                    try {
                        mark.textContent = 'Đang mở micro…';
                        stream = await navigator.mediaDevices.getUserMedia({audio:true});
                        if (closing || Date.now() >= deadline) { reset(); return; }
                        recorder = new MediaRecorder(stream);
                        const chunks = [];
                        let failed = false;
                        recorder.ondataavailable = e => {if (e.data.size) chunks.push(e.data);};
                        recorder.onerror = event => {
                            failed = true;
                            window.examMic.report(event.error);
                        };
                        recorder.onstop = async () => {
                            stream.getTracks().forEach(t => t.stop());
                            btn.disabled = true;
                            try {
                                if (failed || !chunks.length) throw Error();
                                mark.textContent = 'Đang xử lý âm thanh…';
                                const next = await wav(new Blob(chunks,{type:recorder.mimeType}));
                                if (next.size < 16044) {
                                    mark.textContent = 'Bản thu quá ngắn. Hãy ghi ít nhất 1 giây.';
                                    return;
                                }
                                blob = next;
                                const url = URL.createObjectURL(blob);
                                if (preview) {
                                    if (preview.src.startsWith('blob:')) URL.revokeObjectURL(preview.src);
                                    preview.src = url;
                                }
                                else preview = audioElement(row,url);
                                recording = false;
                                await upload();

                            } catch {
                                mark.textContent = 'Không xử lý được âm thanh. Hãy thử ghi lại bằng Chrome hoặc Edge.';
                            } finally { reset(); }
                        };
                        tracks.forEach(t => t.pause());
                        recorder.start();
                        window.examMic.ok();
                        btn.disabled = false;
                        btn.textContent = 'Dừng và lưu nháp';
                        mark.textContent = 'Đang ghi. Dừng trước hạn để tải lên.';
                    } catch (err) {
                        reset();
                        mark.textContent = window.examMic.report(err);
                    }
                };
            }
            for (let part = 1; part <= 2; part++) {
                const box = node(document.querySelector('#work'), 'section');
                node(box, 'h2', (skill === 'writing' ? 'Task ' : 'Part ') + part);
                if (skill === 'listening') audioElement(box, 'audioThi.php?id=' + id + '&part=' + part);
                if (skill === 'reading') node(box, 'p', materials[part - 1].content, 'passage');
                questions.forEach((q, i) => {
                    if (Number(q.part ?? i + 1) === part) question(box, q, i);
                });
            }
            finish.onclick = () => {
                const missing = questions.filter(q => !Number(q.recorded)).length;
                const msg = skill === 'speaking' ? 'Còn ' + missing + ' phần nói chưa có bản lưu. Nộp toàn bài từ các bản đã lưu?' : 'Khóa phần này và chuyển ngay sang phần tiếp theo? Bạn không thể quay lại.';
                if (!busy && !recording && confirm(msg)) sync(true);
            };

            function tick() {
                const seconds = Math.max(0, Math.ceil((deadline - Date.now()) / 1000));
                const time = document.querySelector('#time');
                time.textContent = [Math.floor(seconds / 60), seconds % 60].map(n => String(n).padStart(2, '0')).join(':');
                time.classList.toggle('error', seconds <= 300);
                if (!seconds && !closing) {
                    document.querySelector('#work').inert = true;
                    finish.disabled = true;
                    tracks.forEach(a => a.pause());
                    if (!busy) {
                        closing = true;
                        location.reload();
                    }
                }
            }
            window.onpageshow = e => {
                if (e.persisted) location.reload();
            };
            window.onbeforeunload = e => {
                if (!closing && (recording || pending.size)) {
                    e.preventDefault();
                    e.returnValue = '';
                }
            };
            setInterval(() => {
                if (!recording && !busy && !closing) sync();
            }, 15000);
            setInterval(tick, 300);
            tick();
        </script>
    <?php endif ?>
</main>

</html>