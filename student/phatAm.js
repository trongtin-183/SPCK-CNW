// Dữ liệu âm thanh nằm ngay trong JSON, trình phát không gọi đường dẫn MP3/WAV.
async function phatAm(player, url, status) {
    if (!status) {
        status = document.createElement('small');
        status.setAttribute('role', 'status');
        player.after(status);
    }
    player.setAttribute('controlslist', 'nodownload');
    const oldSrc = player.getAttribute('src');
    status.textContent = 'Đang chuẩn bị âm thanh…';

    try {
        const response = await fetch(url, {cache: 'no-store', headers: {Accept: 'application/json'}});
        if (response.redirected || response.status === 401) throw Error('Phiên đã hết. Hãy đăng nhập lại.');
        if (response.status === 403) throw Error('Không có quyền phát hoặc đã hết thời gian làm bài.');
        if (response.status === 404) throw Error('Không tìm thấy bản ghi trên máy chủ. Kiểm tra tệp và audio_path.');
        if (!response.ok) throw Error('Không đọc được tệp. HTTP ' + response.status);

        const data = await response.json();
        if (!/^data:audio\/(mpeg|wav|webm|ogg);base64,/.test(data.src)) throw Error('Sai định dạng âm thanh.');
        if (oldSrc !== player.getAttribute('src')) return;
        player.onerror = () => status.textContent = 'Trình duyệt không giải mã được bản ghi. Hãy kiểm tra tệp gốc.';
        player.src = data.src;
        status.textContent = '';
    } catch (error) {
        status.textContent = error instanceof SyntaxError ? 'Dữ liệu âm thanh bị lỗi. Kiểm tra bản PHP trên máy chủ.' :
            error instanceof TypeError ? 'Kết nối bị gián đoạn.' : error.message;
        const retry = document.createElement('button');
        retry.type = 'button';
        retry.textContent = 'Thử lại';
        retry.onclick = () => phatAm(player, url, status);
        status.append(' ', retry);
    }
}
document.querySelectorAll('audio[data-playback]').forEach(a => phatAm(a, a.dataset.playback));
