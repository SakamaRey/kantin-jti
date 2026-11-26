// Pratinjau foto di kotak unggah dan pemeriksaan ukuran sebelum dikirim.
(function () {
    var input = document.querySelector('.kotak-foto input[type="file"]');
    var gambar = document.getElementById('pratinjau');
    var ikon = document.getElementById('ikon-foto');
    if (!input || !gambar) return;

    input.addEventListener('change', function () {
        var berkas = input.files && input.files[0];
        if (!berkas) {
            gambar.hidden = true;
            if (ikon) ikon.style.display = '';
            return;
        }
        if (berkas.size > 2 * 1024 * 1024) {
            alert('Ukuran foto terlalu besar, maksimal 2 MB.');
            input.value = '';
            gambar.hidden = true;
            if (ikon) ikon.style.display = '';
            return;
        }
        var url = URL.createObjectURL(berkas);
        gambar.onload = function () { URL.revokeObjectURL(url); };
        gambar.src = url;
        gambar.hidden = false;
        if (ikon) ikon.style.display = 'none';
    });
})();