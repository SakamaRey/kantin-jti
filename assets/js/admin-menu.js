// Admin: ubah menu Tersedia / Tidak Tersedia tanpa memuat ulang halaman.

const daftarMenu = document.getElementById("daftar-menu");

// Ubah tulisan dan warna label sesuai status
function tampilkanStatus(kartu, tersedia) {
  const label = kartu.querySelector(".pil-status");
  label.textContent = tersedia ? "Tersedia" : "Tidak Tersedia";
  label.classList.toggle("mati", !tersedia);
}

daftarMenu.addEventListener("change", async function (kejadian) {
  const saklar = kejadian.target.closest("input[data-id]");
  if (!saklar) {
    return;
  }

  const kartu = saklar.closest("article");
  const dikirim = new FormData();
  dikirim.append("csrf", daftarMenu.dataset.csrf);
  dikirim.append("aksi", "toggle:" + saklar.dataset.id);
  dikirim.append("tersedia", saklar.checked ? "1" : "0");

  saklar.disabled = true;

  try {
    const jawaban = await fetch(daftarMenu.dataset.aksi, { method: "POST", body: dikirim });
    const data = await jawaban.json();

    if (!jawaban.ok || !data.ok) {
      throw new Error("gagal");
    }

    saklar.checked = data.tersedia;
    tampilkanStatus(kartu, data.tersedia);
  } catch (galat) {
    // Gagal: kembalikan saklar ke posisi semula
    saklar.checked = !saklar.checked;
    alert("Gagal mengubah ketersediaan menu. Coba lagi.");
  } finally {
    saklar.disabled = false;
  }
});