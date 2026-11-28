# Kost.In — Aplikasi Pencarian & Booking Kost

Aplikasi web **Kost.In** 
Backend **PHP murni**, antarmuka **XHTML 1.0 Transitional**, **CSS**, dan **JavaScript**

- PHP 7.4 .
- MySQL 5.7+.
- Apache (XAMPP).
- Browser modern dengan dukungan JavaScript dan Geolocation.
- Koneksi internet saat memakai peta interaktif (Leaflet dan tile OpenStreetMap).

## Akun Demo

| Peran | Email | Password |
| --- | --- | --- |
| Admin | `admin@kostin.id` | `password` |
| Pemilik | `sari@email.com` | `password` |
| Pemilik | `hendra@email.com` | `password` |
| Pencari | `diptuy@email.com` | `password` |
| Pencari | `risky@email.com` | `password` |

Halaman login juga menyediakan tombol pintas **Admin**, **Pemilik**, dan **Pencari** untuk mengisi kredensial demo.

## Fitur Utama

### Autentikasi & Akun
- Registrasi dengan pilihan peran **Pencari Kost** atau **Pemilik Kost**.
- Deteksi duplikat **username** dan **email** secara langsung saat mengisi form.
- Password disimpan menggunakan `password_hash()` (bcrypt) dan diverifikasi dengan `password_verify()`.
- Login menggunakan email **atau** username, opsi *Remember Me*, dan logout aman (POST + CSRF).
- Halaman lupa password berisi panduan menghubungi admin.
- Proteksi halaman berdasarkan peran: `pencari`, `pemilik`, `admin`.

### Profil
- Melihat dan memperbarui nama, username, email, serta nomor telepon.
- Validasi keunikan username/email saat memperbarui profil.
- Menambah, mengganti, dan menghapus **foto profil** (JPG/PNG/WEBP, maks. 2 MB).
- Mengganti password dengan verifikasi password lama.

### Pencarian & Booking
- Pencarian kost dengan filter harga, tipe, fasilitas, kota, dan ketersediaan kamar.
- Pengurutan berdasarkan popularitas, harga, dan **jarak terdekat**.
- **Geolokasi**: tombol "Gunakan lokasi saya" memakai `navigator.geolocation`,
  lalu menghitung jarak dan mengurutkan hasil terdekat.
- Peta lokasi memakai **OpenStreetMap embed**.
- Detail kost: galeri foto/ilustrasi, fasilitas, deskripsi, peta, dan ulasan.
- Favorit per akun dengan tombol hati.
- Booking dengan perhitungan total otomatis (harga × durasi + biaya layanan),
  pengurangan kamar tersedia secara transaksional, dan kode booking unik.
- Halaman pesanan pencari: status, rincian, dan pembatalan booking.

### Panel Pemilik
- Dashboard statistik: jumlah kost, kamar tersedia, booking baru, pendapatan.
- Grafik pendapatan 6 bulan dan pendapatan per kost (CSS bar/progress chart).
- **CRUD Kost**: tambah, lihat, edit, hapus listing. unggah hingga 5 foto per kost
  pilih titik lokasi dengan klik/geser pin pada peta atau input koordinat manual, serta opsi gunakan geolokasi. status verifikasi admin.
- Booking masuk: konfirmasi pembayaran, tolak, atau tandai selesai.
- Ulasan: melihat, membalas, dan melaporkan ulasan ke admin.

### Panel Admin
- Dashboard ringkasan platform, grafik booking 6 bulan, dan log aktivitas.
- **Verifikasi kost**: setujui/tolak pengajuan dengan catatan admin.
- **CRUD Pengguna**: tambah, ubah, aktif/nonaktifkan, dan hapus pengguna.
- **Moderasi ulasan**: sembunyikan, tampilkan, hapus, atau abaikan laporan.
- **Pengaturan aplikasi**: nama situs, email/telepon kontak, alamat, biaya layanan,
  dan teks tentang aplikasi.

## Penyempurnaan lanjutan

Versi ini mempertahankan struktur project awal dan menambahkan/menyempurnakan:
- Crop foto kost sebelum disimpan: pengguna dapat mengatur pembesaran melalui slider dan menggeser posisi foto. Hasil crop disimpan sebagai foto galeri.
- Preview foto menampilkan nama file dan hasil penyesuaian sebelum form disimpan.
- Status booking pada halaman Pesanan Saya diperiksa berkala setiap 15 detik. Jika status berubah dari sisi pemilik, halaman penyewa akan diperbarui otomatis.
- Pendapatan dashboard pemilik dihitung berdasarkan waktu pembayaran/verifikasi (fallback ke waktu konfirmasi atau pembuatan untuk data lama), bukan hanya waktu pengajuan booking.
- Validasi stok kamar tetap dilakukan dalam transaksi database ketika booking disetujui, dibatalkan, atau diselesaikan.

Catatan:
- Galeri detail kost menampilkan minimal lima slide. Jika pemilik belum mengunggah lima foto asli, slot sisanya memakai ilustrasi bawaan agar navigasi galeri tetap berfungsi.
- Pastikan folder `uploads/kost` dan `uploads/bukti` dapat ditulisi oleh server web.
- Batas ukuran berkas foto tetap 2 MB per file.
