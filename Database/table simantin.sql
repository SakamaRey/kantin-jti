-- Database: kantin_jti


CREATE TABLE users(
	users_id serial primary key,
	email varchar(50) NOT NULL UNIQUE,
	username varchar (50) NOT NULL UNIQUE,
	password varchar (100) NOT NULL ,
	role varchar(15) NOT NULL DEFAULT 'pelanggan'
	CHECK (role IN('pelanggan', 'admin')),
	create_account TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
	security_question VARCHAR(255) NOT NULL,
	security_answer VARCHAR(255) NOT NULL,
	no_hp varchar(15)
);

CREATE TABLE pesanan(
	id_pesanan serial primary key,
	kode varchar(15) NOT NULL UNIQUE,
	users_id int NOT NULL REFERENCES users(users_id),
	status varchar(10) NOT NULL DEFAULT 'menunggu'
	CHECK (status IN('menunggu', 'diterima', 'ditolak', 'dibatalkan', 'selesai')),
	jam_ambil time NOT NULL,
	total int NOT NULL CHECK (total >= 0),
	create_pesanan timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE menu(
	id_menu serial primary key,
	nama_menu varchar(20) NOT NULL,
	deskripsi varchar(150) NOT NULL,
	harga int NOT NULL CHECK (harga >= 0),
	gambar text NOT NULL,
	tersedia boolean NOT NULL
);

CREATE TABLE item_pesanan(
	id_item serial primary key,
	id_pesanan int NOT NULL REFERENCES pesanan(id_pesanan) ON DELETE CASCADE,
	id_menu int NOT NULL REFERENCES menu(id_menu),
	jumlah int NOT NULL CHECK (jumlah > 0),
	harga int NOT NULL CHECK (harga > 0),
	catatan varchar(200)
);

INSERT INTO menu (nama_menu, deskripsi, harga, gambar, tersedia) VALUES
    ('Paket 1', 'Nasi + Ayam Pedas Kemangi + Telur',           10000, 'paket-1.jpg', true),
    ('Paket 2', 'Nasi Goreng + Telur + Sosis + Udang + Sayur', 15000, 'paket-2.jpg', true),
    ('Paket 3', 'Nasi + Ayam Bawang Krispi',                   10000, 'paket-3.jpg', true),
    ('Paket 4', 'Mie Pangsit + Ayam Kecap + Sayur',            15000, 'paket-4.jpg', true),
    ('Paket 5', 'Nasi + Ayam Pedas Kemangi + Telur',           10000, 'paket-1.jpg', true);


--menambahkan kolom baru pada users
ALTER TABLE users
ADD COLUMN IF NOT EXISTS security_question VARCHAR(255),
ADD COLUMN IF NOT EXISTS security_answer VARCHAR(255),
ADD COLUMN IF NOT EXISTS no_hp varchar(15);

-- Menambahkan nilai true pada tabel menu & memperlebar kolom gambar untuk penyimpanan foto berbasis database
ALTER TABLE menu ALTER COLUMN tersedia SET DEFAULT TRUE;
ALTER TABLE menu ALTER COLUMN gambar TYPE TEXT;


-- 1. Constraint aturan dasar pada item_pesanan dan pesanan
ALTER TABLE pesanan
    ADD CONSTRAINT uq_pesanan_kode UNIQUE (kode),
    ADD CONSTRAINT chk_pesanan_total CHECK (total >= 0);

ALTER TABLE item_pesanan
    ADD CONSTRAINT chk_item_jumlah CHECK (jumlah > 0 AND jumlah <= 20),
    ADD CONSTRAINT chk_item_harga CHECK (harga >= 0);

-- 2. Fungsi Trigger: Cek ketersediaan menu & kunci harga asli dari tabel menu
CREATE OR REPLACE FUNCTION fn_validasi_item_pesanan()
RETURNS TRIGGER AS $$
DECLARE
    v_tersedia BOOLEAN;
    v_harga_asli NUMERIC;
    v_nama_menu TEXT;
BEGIN
    -- Kunci baris menu sebentar agar tidak bentrok jika admin sedang mematikan menu
    SELECT tersedia, harga, nama_menu
    INTO v_tersedia, v_harga_asli, v_nama_menu
    FROM menu
    WHERE id_menu = NEW.id_menu
    FOR SHARE;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'Menu dengan ID % tidak ditemukan.', NEW.id_menu;
    END IF;

    IF v_tersedia IS NOT TRUE THEN
        RAISE EXCEPTION 'Maaf, menu "%" baru saja habis atau dinonaktifkan.', v_nama_menu;
    END IF;

    -- Pastikan harga yang masuk selalu harga resmi terbaru dari tabel menu
    NEW.harga := v_harga_asli;

    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trg_before_insert_item_pesanan
BEFORE INSERT ON item_pesanan
FOR EACH ROW
EXECUTE FUNCTION fn_validasi_item_pesanan();

-- 3. Fungsi Trigger: Hitung ulang total pesanan otomatis di tabel pesanan
CREATE OR REPLACE FUNCTION fn_update_total_pesanan()
RETURNS TRIGGER AS $$
DECLARE
    v_id_pesanan INT;
BEGIN
    v_id_pesanan := COALESCE(NEW.id_pesanan, OLD.id_pesanan);

    UPDATE pesanan
    SET total = COALESCE((
        SELECT SUM(jumlah * harga)
        FROM item_pesanan
        WHERE id_pesanan = v_id_pesanan
    ), 0)
    WHERE id_pesanan = v_id_pesanan;

    RETURN NULL;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trg_after_change_item_pesanan
AFTER INSERT OR UPDATE OR DELETE ON item_pesanan
FOR EACH ROW
EXECUTE FUNCTION fn_update_total_pesanan();