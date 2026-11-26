# Kostly - Website Booking Kost (PHP + MySQL)

Pengembangan dari desain `KostlyXHTML`. Tampilan (CSS) tetap sama, tapi sekarang semua data
diambil dari **MySQL** dan pengguna bisa daftar, login, favorit, dan booking.

## Cara menjalankan (XAMPP / Laragon)

1. Salin folder `kostly` ke `htdocs` (XAMPP) atau `www` (Laragon).
2. Nyalakan **Apache** dan **MySQL**.
3. Buka `http://localhost/phpmyadmin` > tab **Import** > pilih `database.sql` > **Go**.
   (Cukup satu kali.)
4. Kalau MySQL kamu memakai password, ubah 4 baris di atas file `koneksi.php`.
5. Buka `http://localhost/kostly/`.

## Menambah data kost (inputan ke MySQL)

Lewat phpMyAdmin > database `kostly` > tabel `kost` > tab **SQL**:

```sql
INSERT INTO kost (nama, tipe, alamat, kota, harga, rating, jumlah_ulasan,
                  fasilitas, deskripsi, kamar_tersedia, pemilik)
VALUES ('Kost Cempaka', 'putri', 'Sleman', 'Yogyakarta', 1100000, 4.6, 12,
        'WiFi,AC,Dapur', 'Kost bersih dan dekat kampus.', 4, 'Bu Rina');
```

Begitu disimpan, kost langsung muncul di **Home (Kost Terbaru)**, **Cari Kost**, dan bisa dibooking.

Aturan pengisian:
- `tipe` hanya: `putra`, `putri`, `campur`, `eksklusif`
- `fasilitas` dipisah koma **tanpa spasi** setelah koma (`WiFi,AC,Parkir`)
- `kamar_tersedia = 0` artinya penuh (tombol booking nonaktif)

Mengubah status pesanan: tabel `booking`, kolom `status` (`menunggu` / `dikonfirmasi` / `dibatalkan`).

## Struktur file

| File | Fungsi |
|---|---|
| `koneksi.php` | Setting DB, session, fungsi bantu, tampilan kartu kost |
| `header.php` / `footer.php` | Navbar dan bagian bawah (dipakai semua halaman) |
| `index.php` | Home: pencarian, kategori, kost populer & terbaru |
| `cari.php` | Pencarian + filter + urutkan |
| `detail.php` | Detail satu kost |
| `booking.php` | Form booking, simpan ke MySQL |
| `sukses.php` | Bukti booking |
| `pesanan.php` | Riwayat booking pengguna |
| `favorit.php`, `favorit_toggle.php` | Daftar favorit dan tombol hati |
| `login.php`, `daftar.php`, `logout.php` | Autentikasi |
| `database.sql` | Struktur tabel + data contoh |
| `style.css`, `app.js` | Tampilan dan 1 fungsi JS (hitung total) |

## Tabel database

```
users (id, nama, email, telepon, password)
kost  (id, nama, tipe, alamat, kota, harga, rating, jumlah_ulasan, fasilitas,
       deskripsi, ukuran_kamar, kamar_tersedia, pemilik)
ulasan  (id, kost_id -> kost, nama, bintang, isi)
favorit (user_id -> users, kost_id -> kost)          <- tabel penghubung
booking (id, user_id -> users, kost_id -> kost, nama, telepon,
         tgl_checkin, durasi, total, status)
```

## Alur utama (bahan presentasi)

1. **Lihat kost**: `index.php` / `cari.php` menjalankan `SELECT` ke tabel `kost`, hasilnya
   ditampilkan memakai satu fungsi `kartu()`.
2. **Filter**: form memakai method GET. Setiap filter yang diisi menambah satu kondisi `WHERE`
   (tipe, kota, harga, fasilitas, kamar tersedia).
3. **Daftar / Login**: password disimpan dengan `password_hash()`, dicek dengan `password_verify()`.
   Status login disimpan di `$_SESSION`.
4. **Favorit**: klik hati -> `favorit_toggle.php` menambah/menghapus baris di tabel `favorit`.
5. **Booking**: wajib login. Server menghitung total (`harga x durasi + biaya layanan`),
   mengurangi `kamar_tersedia`, lalu menyimpan ke tabel `booking`.

## Keamanan dasar yang dipakai

- **Prepared statement** (`q()` di `koneksi.php`) -> aman dari SQL Injection.
- **`e()`** (`htmlspecialchars`) pada semua teks yang ditampilkan -> aman dari XSS.
- **Password di-hash**, bukan disimpan apa adanya.
- **Total harga dihitung di server**, bukan dipercaya dari browser.
- **Transaksi database** saat booking: kamar berkurang dan booking tersimpan bersamaan.
- Halaman booking, favorit, pesanan wajib login; booking hanya bisa dilihat pemiliknya.

## Perbedaan dari versi XHTML awal

- Data kost tidak lagi ditulis manual di HTML, tapi dari MySQL (1 file `detail.php` menggantikan `detail-0` s/d `detail-5`, begitu juga `booking.php`).
- Favorit tersimpan di database (sebelumnya `localStorage`), jadi ikut akun pengguna.
- Filter, urutan, dan pencarian dijalankan oleh MySQL (sebelumnya JavaScript).
- Dihapus karena belum berfungsi: "Remember Me", "Lupa Password", dan kolom tanggal di pencarian Home.
- Ditambah: halaman **Pesanan Saya** dan menu Logout.
- Markup tetap XHTML 1.0 Transitional.
