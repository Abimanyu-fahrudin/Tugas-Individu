document.addEventListener('DOMContentLoaded', function () {
    const pos = localStorage.getItem('photo_scroll');
    if (pos !== null) {
        window.scrollTo(0, parseInt(pos));
        localStorage.removeItem('photo_scroll');
    }
});

function handleUploadConfirm(btn) {
    if (confirm('Upload foto DAN tandai pesanan sebagai SELESAI?')) {
        document.getElementById('mark_completed').value = '1';
        return true; // LANJUT submit normal
    }
    return false; // BATAL submit
}