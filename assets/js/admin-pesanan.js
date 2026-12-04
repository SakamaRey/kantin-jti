const daftar = document.getElementById("daftar-pesanan");

if (daftar) {
  const alamatCek = daftar.dataset.cek;
  const tandaAwal = daftar.dataset.tanda;

  // Pop-up konfirmasi sebelum menolak atau membatalkan pesanan
  daftar.addEventListener("click", function (kejadian) {
    const tombol = kejadian.target.closest("button[data-konfirmasi]");
    if (tombol && !confirm(tombol.dataset.konfirmasi)) {
      kejadian.preventDefault();
    }
  });

  async function cekPesanan() {
    try {
      const jawaban = await fetch(alamatCek, { cache: "no-store" });
      if (!jawaban.ok) return;
      const data = await jawaban.json();

      if (data.tanda !== tandaAwal) {
        location.reload();
      }
    } catch (galat) {
    }
  }

  setInterval(cekPesanan, 5000);
}