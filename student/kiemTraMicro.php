<?php if (!isset($_SESSION['user_id'])) { http_response_code(403); exit; } ?>
<div style="margin:12px 0;padding:16px;background:white;border:1px solid #dbe4ef;border-radius:14px">
    <b>Micro Speaking</b>
    <button id="testMic" type="button" style="padding:9px 16px;margin:4px;border:none;border-radius:9px;background:#1d4ed8;color:white;cursor:pointer">Thử micro</button>
    <span role="status" id="micMsg"></span>
    <div id="micHint" hidden>Nếu bạn dùng Laragon trên máy này, hãy mở
        <a href="http://localhost/SPCK-CNW/student/kiThi.php" target="_blank" rel="noopener noreferrer">Kỳ thi qua localhost</a>,
        đăng nhập lại cùng tài khoản và chọn Tiếp tục. Đồng hồ thi vẫn chạy.
    </div>
</div>
<script>
window.examMic = (() => {
    const msg = document.getElementById('micMsg'), test = document.getElementById('testMic');
    function show(t,error=true) {
        msg.style.color = error ? '#b42318' : '#14734b';
        msg.textContent = t;
        return t;
    }
    function report(e) {
            return show(({
            NotAllowedError:'Micro bị chặn. Mở quyền trang web cạnh thanh địa chỉ, chọn Micro → Cho phép và kiểm tra quyền micro của hệ điều hành.',
            NotFoundError:'Không tìm thấy micro. Hãy kết nối thiết bị đầu vào rồi thử lại.',
            NotReadableError:'Không mở được micro. Hãy kiểm tra thiết bị mặc định hoặc đóng ứng dụng đang giữ micro.',
            AbortError:'Micro bị ngắt. Hãy kết nối lại và thử lần nữa.',
            SecurityError:'Trình duyệt đang chặn quyền thu âm.',
            NotSupportedError:'Trình duyệt không hỗ trợ định dạng thu âm này. Thử Chrome hoặc Edge mới.'
        })[e?.name] || 'Không thể ghi âm. Hãy kiểm tra micro và dùng Chrome hoặc Edge mới.');
    }
    function available() {
        if (!window.isSecureContext) {
            show('Trang HTTP này bị chặn micro. Hãy dùng HTTPS có chứng chỉ hợp lệ hoặc localhost.');
            document.getElementById('micHint').hidden = location.hostname !== 'spck-cnw.test';
            return false;
        }
        if (!navigator.mediaDevices?.getUserMedia || !window.MediaRecorder || !window.OfflineAudioContext) {
            show('Trình duyệt thiếu chức năng thu âm. Hãy cập nhật Chrome hoặc Edge.');
            return false;
        }
        return true;
    }
    const ok = () => show('Đã mở được micro.',false);
    test.onclick = async () => {
        if (!available()) return;
        test.disabled = true;
        let stream;
        try {
            stream = await navigator.mediaDevices.getUserMedia({audio:true});
            ok();
        } catch(e) { report(e); }
        finally { stream?.getTracks().forEach(t=>t.stop()); test.disabled=false; }
    };
    available();
    return {available,report,ok};
})();
</script>
