// Pratinjau foto di kotak unggah dan pemeriksaan ukuran sebelum dikirim.
(function () {
    var input = document.querySelector('.kotak-foto input[type="file"]');
    var gambar = document.getElementById('pratinjau');
    var ikon = document.getElementById('ikon-foto');
    if (!input || !gambar) return;

    var srcAsli = gambar.getAttribute('src') || '';

    function kembalikan() {
        if (srcAsli) {
            gambar.src = srcAsli;
            gambar.hidden = false;
            if (ikon) ikon.style.display = 'none';
        } else {
            gambar.hidden = true;
            if (ikon) ikon.style.display = '';
        }
    }

    input.addEventListener('change', function () {
        var berkas = input.files && input.files[0];
        if (!berkas) {
            kembalikan();
            return;
        }
        if (berkas.size > 2 * 1024 * 1024) {
            alert('Ukuran foto terlalu besar, maksimal 2 MB.');
            input.value = '';
            kembalikan();
            return;
        }
        var url = URL.createObjectURL(berkas);
        gambar.onload = function () { URL.revokeObjectURL(url); };
        gambar.src = url;
        gambar.hidden = false;
        if (ikon) ikon.style.display = 'none';
    });
})();
