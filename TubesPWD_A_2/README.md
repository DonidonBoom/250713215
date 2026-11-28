# Kost.In — Aplikasi Pencarian & Booking Kost

Aplikasi web **Kost.In** 
Backend **PHP murni**, antarmuka **XHTML 1.0 Transitional**, **CSS**, dan **JavaScript**

## Kebutuhan

- PHP 7.4 atau lebih baru (disarankan PHP 8.x) dengan ekstensi `pdo_mysql`, `mbstring`, dan `fileinfo`.
- MySQL 5.7+ / MariaDB 10.3+.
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
- Deteksi duplikat **username** dan **email** secara langsung (AJAX ke `check.php`) saat mengisi form.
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
  lalu menghitung jarak dengan rumus Haversine dan mengurutkan hasil terdekat.
- Peta lokasi memakai **OpenStreetMap embed**.
- Detail kost: galeri foto/ilustrasi, fasilitas, deskripsi, peta, dan ulasan.
- Favorit per akun dengan tombol hati (AJAX, `fav.php`).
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

## Struktur Folder

```
final/
├── config.php                 # Konfigurasi database & aplikasi
├── functions.php              # Helper inti, auth, upload, render kartu
├── database.sql               # Skema + data demo
├── header.php / footer.php    # Layout publik (XHTML)
├── dash-header.php / dash-footer.php  # Layout dashboard admin & pemilik
├── index.php                  # Beranda
├── cari.php                   # Pencarian + filter + geolokasi
├── detail.php                 # Detail kost, peta, ulasan
├── booking.php                # Form booking
├── sukses.php                 # Konfirmasi booking berhasil
├── favorit.php                # Daftar favorit
├── login.php / daftar.php / logout.php / lupa.php
├── profil.php                 # Profil + foto + password
├── pesanan.php                # Pesanan pencari
├── check.php                  # Endpoint AJAX cek username/email
├── fav.php                    # Endpoint AJAX favorit
├── admin.php
├── admin-verifikasi.php
├── admin-pengguna.php
├── admin-ulasan.php
├── admin-pengaturan.php
├── pemilik.php
├── kost-saya.php
├── kost-form.php
├── booking-masuk.php
├── ulasan.php
├── css/
│   └── style.css
├── js/
│   └── app.js
└── uploads/
│   ├── avatars/
│   └── kost/
├── xhtml/
    └── tentang-isi.xhtml/
```

Semua halaman yang menghasilkan HTML menggunakan `<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" ...>`
dan elemen XHTML (atribut selalu diberi nilai, tag kosong ditutup `/>`).

## Keamanan

- PDO dengan **prepared statements** untuk seluruh query yang melibatkan input pengguna.
- **CSRF token** pada semua form POST dan endpoint favorit.
- Escaping output dengan `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`.
- Validasi tipe dan ukuran file upload menggunakan `getimagesize()` dan batas 2 MB.
- Nama file upload dibuat acak. file lama dihapus saat diganti.
- Session cookie `HttpOnly`, `SameSite=Lax`, dan `Secure` otomatis saat HTTPS.
- Redirect `next` dibatasi agar hanya menuju halaman `.php` internal.

## Catatan Pengembangan

- Tidak ada framework atau Composer. Peta pemilihan lokasi memakai Leaflet dari CDN. tile peta berasal dari OpenStreetMap.
- Ikon memakai inline SVG; ilustrasi kamar dibuat dengan CSS.
- Font Poppins dimuat dari Google Fonts. jika offline, browser memakai font sistem.
- Data demo sudah mencakup kost, booking, ulasan, favorit, dan log aktivitas.
- Untuk menguji ulang dari awal, impor ulang `database.sql` (tabel akan dibuat ulang).

## Alur Uji Cepat

1. Buka beranda → cari kost → buka detail → booking (login sebagai pencari).
2. Daftar akun baru dan coba isi username/email yang sudah dipakai untuk melihat validasi AJAX.
3. Login sebagai pemilik → tambah kost → atur lokasi → unggah foto → tunggu verifikasi.
4. Login sebagai admin → setujui kost → kelola pengguna dan moderasi ulasan.
5. Login sebagai pencari → cek Pesanan dan Favorit.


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


### Perbaikan bug tambahan
- Tombol **Mengerti** pada popup flash dapat menutup popup secara langsung; popup juga tetap dapat ditutup dengan klik area luar atau tombol Escape.
- Konfirmasi ditampilkan sebelum logout pada navigasi publik maupun dashboard.
- Email kontak default dan email lama `halo@kostin.id` diarahkan ke `psdonix4@gmail.com` email khusus yang disimpan admin tetap dipakai.
- Tombol lonceng admin dan menu Notifikasi diarahkan ke `notifikasi.php`.
- Form kost menyediakan peta interaktif: klik peta untuk menaruh pin, geser pin, atau isi latitude/longitude manual.
- Foto yang dipilih dapat dihapus dari daftar sebelum submit, galeri dibatasi maksimal 5 foto total per kost.
