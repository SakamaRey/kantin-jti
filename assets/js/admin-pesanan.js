// Admin: muat ulang daftar otomatis jika ada pesanan baru atau pesanan berubah.

const daftar = document.getElementById("daftar-pesanan");
const alamatCek = daftar.dataset.cek;
const tandaAwal = daftar.dataset.tanda;

async function cekPesanan() {
  try {
    const jawaban = await fetch(alamatCek, { cache: "no-store" });
    if (!jawaban.ok) {
      return;
    }
    const data = await jawaban.json();

    if (data.tanda !== tandaAwal) {
      location.reload();
    }
  } catch (galat) {
    // Koneksi putus sebentar: abaikan, dicoba lagi 5 detik kemudian
  }
}

setInterval(cekPesanan, 5000);