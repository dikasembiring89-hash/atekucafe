# Cafe Ateku — Sistem Pemesanan dan Reservasi (Tahap 2)

Persyaratan: PHP 7.4+ (disarankan 8.x) dengan ekstensi PDO MySQL, MySQL/MariaDB 5.7+, Apache (hosting cPanel/XAMPP).

## A. Menjalankan di komputer (XAMPP)
1. Salin folder `cafe_ateku` ke `C:\xampp\htdocs\`, jalankan Apache dan MySQL.
2. Buka phpMyAdmin, buat database `cafe_ateku` (collation `utf8mb4_unicode_ci`), lalu **Import** `database/cafe_ateku.sql`.
3. Buka `http://localhost/cafe_ateku/setup_admin.php` dan buat akun admin (password minimal 10 karakter). File ini menghapus dirinya sendiri setelah berhasil.
4. Buka `http://localhost/cafe_ateku/`.

Jika database lama dari Tahap 1 sudah diimpor, tidak perlu impor ulang: struktur tabel tidak berubah. Indeks tambahan boleh dijalankan manual dari bagian `CREATE INDEX` di file SQL.

## B. Deploy ke hosting
1. Di panel hosting buat database MySQL beserta user-nya, catat nama database, user, dan password.
2. Impor `database/cafe_ateku.sql` lewat phpMyAdmin (pilih database dulu).
3. Edit `config/config.php`: isi `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`. Biarkan `APP_DEBUG` = `false`.
4. Unggah seluruh isi folder ke `public_html` (atau subfolder). Pastikan file `.htaccess` ikut terunggah (aktifkan "tampilkan file tersembunyi").
5. Buka `https://domainanda/setup_admin.php` untuk membuat admin, lalu pastikan file tersebut sudah terhapus.
6. Aktifkan SSL (Let's Encrypt) di hosting, lalu ubah `FORCE_HTTPS` menjadi `true`.
7. Pilih PHP 8.x pada pengaturan PHP hosting. Jika deteksi folder keliru, isi `APP_BASE` (mis. `'/cafe'`).

Hosting Nginx tidak membaca `.htaccess`: blokir akses ke folder `config/`, `database/`, `partials/` dan file `.sql` lewat konfigurasi server.

## C. Akun dan peran
- **Pelanggan**: daftar sendiri di `auth/register.php`.
- **Admin**: dibuat lewat `setup_admin.php`.
- **Kasir dan Bar/Dapur**: akun sudah otomatis dibuat saat `database/cafe_ateku.sql` diimpor (atau impor `database/akun_staf.sql` jika database sudah ada). Kasir: `kasir` / `Kasir@Ateku2026`. Bar/Dapur: `bardapur` / `BarDapur@Ateku2026`. Segera ganti lewat Profil > Ganti Password.
- **Pelayan**: daftarkan sebagai pelanggan lalu ubah kolom `peran` di tabel `pengguna` lewat phpMyAdmin.
- **Dashboard**: Kasir membuka Dashboard Kasir (pembayaran, ringkasan), Bar/Dapur membuka Dashboard Bar/Dapur (antrean 3 kolom, filter Bar/Dapur, refresh 10 detik).

## D. Fitur Tahap 2
- Pelanggan: menu dengan pencarian dan filter kategori, keranjang dengan tombol jumlah, checkout dengan pilihan meja, status pesanan (otomatis refresh), riwayat pesanan, reservasi dengan pengecekan bentrok jadwal.
- Panel Staf (`staff/index.php`, sesuai peran): pesanan dan ubah status, tandai lunas (Kasir/Admin), dapur hanya melihat pesanan lunas, kelola status meja, konfirmasi reservasi, kelola stok dan tambah menu (Admin).

## E. Perbaikan keamanan dan hosting
- Token CSRF di semua formulir, termasuk logout (kini POST).
- Pesan error database tidak lagi ditampilkan ke pengunjung (dicatat di error log).
- Cookie sesi `HttpOnly`, `SameSite=Lax`, dan `Secure` saat HTTPS. Pembatasan percobaan login (5 kali, kunci 5 menit per sesi).
- URL tidak lagi memakai path relatif (`../`), sehingga aman di folder mana pun. Sebelumnya redirect login dari halaman utama keluar dari aplikasi.
- Metode pembayaran divalidasi di server. Meja diperiksa dan dikunci saat checkout. Pembayaran berstatus Menunggu sampai kasir mengonfirmasi.
- Zona waktu WIB, `.htaccess` (blokir folder dan file sensitif, header keamanan, kompresi, cache), `robots.txt`, favicon, font tidak lagi memblokir render CSS, foto dioptimalkan (324 KB menjadi puluhan KB).

## F0. Gambar menu (baru)
- 10 menu bawaan sudah punya ilustrasi sendiri di `assets/images/` (tampil di Beranda, Menu, Keranjang, Panel Staf). Jika file foto hilang, otomatis tampil gambar pengganti.
- Admin dapat mengunggah foto sendiri (JPG/PNG/WEBP, maks. 2 MB) saat menambah menu atau lewat tombol "Ganti" di Panel Staf > Kelola Menu. Pastikan folder `assets/images/` bisa ditulis oleh server (izin 755/775).
- File `database/cafe_ateku.sql` kini aman diimpor ulang: menu yang sudah ada tidak digandakan, dan menu lama otomatis diberi foto.

## F. Batasan yang perlu diketahui
- QRIS dan E-Wallet masih simulasi (belum payment gateway).
- Batas percobaan login berbasis sesi; untuk produksi serius tambahkan proteksi di level server/Cloudflare.
- Belum ada fitur kelola pengguna staf dan laporan grafik.
- Kode ditulis dan diperiksa manual, tetapi belum dijalankan di server PHP. Uji alur lengkap (daftar, pesan, bayar, ubah status, reservasi) di XAMPP sebelum dipakai.

## G. Kapasitas meja (40 meja)
- Meja 1-10: 2 orang, Meja 11-20: 4 orang, Meja 21-30: 6 orang, Meja 31-35: 10 orang, Meja 36-40: 20 orang (total 270 kursi). Reservasi maksimal 20 orang; sistem menolak jumlah orang yang melebihi kapasitas meja, dan pilihan meja yang terlalu kecil otomatis dinonaktifkan. Pilihan meja di formulir reservasi dikelompokkan per ukuran.
- Database yang sudah berjalan: import `database/upgrade_meja.sql` sekali (menambah kolom `kapasitas` dan Meja 7-40, memperbarui kapasitas semua meja; status meja tidak diubah). Database baru cukup mengimpor `cafe_ateku.sql`.
- Panel Staf > Status Meja menampilkan kapasitas dan ringkasan meja kosong per ukuran.

## H. Login dengan Google (opsional)
Tombol Login dengan Google aktif jika `GOOGLE_CLIENT_ID` dan `GOOGLE_CLIENT_SECRET` di `config/config.php` terisi dan `database/upgrade_login_sosial.sql` sudah di-import. Jika belum, tombol tampil abu-abu "segera hadir".
1. Google Cloud Console: buat project, atur Google Auth Platform (External), tambahkan email penguji di Audience > Test users.
2. Clients > Create client > Web application. Authorized redirect URI: `https://DOMAINANDA/cafe_ateku/auth/google.php` (XAMPP: `http://localhost/NAMA_FOLDER/auth/google.php`, harus sama persis).
3. Isi Client ID dan Client Secret di `config/config.php`. Jangan membagikan secret.
4. Pengguna baru lewat Google otomatis menjadi **Pelanggan**. Akun Pelanggan lama ditautkan hanya jika email Google terverifikasi sama dengan kolom `email`. Akun staf tidak pernah dibuat atau ditautkan lewat Google.
5. Server membutuhkan cURL atau `allow_url_fopen` aktif.
