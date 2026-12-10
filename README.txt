# Harvora - PHP + MySQL + Google Sign-In

## Kebutuhan
- XAMPP (Apache, MySQL, PHP)
- Composer
- Koneksi internet untuk Google Identity Services dan Google Fonts

## Instalasi lokal
1. Salin folder `harvora_php_mysql` ke `C:\xampp\htdocs\` lalu ubah nama folder menjadi `harvora`.
2. Jalankan Apache dan MySQL dari XAMPP.
3. Buka phpMyAdmin, pilih tab Import, lalu import `database/db_harvora.sql`.
4. Periksa `config/database.php`. Default XAMPP biasanya `root` dengan password kosong.
5. Buka terminal di `C:\xampp\htdocs\harvora` dan jalankan:
   `composer require google/apiclient`
6. Buka `http://localhost/harvora/` untuk mencoba.

## Mengaktifkan Google Sign-In
1. Buka Google Cloud Console: https://console.cloud.google.com/
2. Buat/pilih project dan siapkan OAuth consent screen / Google Auth Platform.
3. Buat OAuth Client ID dengan tipe **Web application**.
4. Tambahkan Authorized JavaScript origin:
   `http://localhost`
   (Jika menggunakan port khusus, sertakan port tersebut.)
5. Salin Client ID dan tempel ke `GOOGLE_CLIENT_ID` di `config/database.php`.
6. Muat ulang halaman login. Tombol Google akan muncul.

Google Sign-In memakai Google Identity Services. Browser mengirim ID token ke `auth/google-login.php`; PHP memverifikasi token menggunakan `google/apiclient` sebelum membuat/mencari akun di MySQL. Jangan pernah mempercayai email/nama yang hanya dikirim dari JavaScript tanpa verifikasi token.

## Akun demo
Versi ini tidak membuat akun demo otomatis. Daftar melalui Sign Up atau gunakan Google Sign-In.

## Catatan
- Password akun lokal disimpan memakai `password_hash()` dan diverifikasi memakai `password_verify()`.
- Akun Google tidak menyimpan password Google di database. Yang disimpan adalah Google subject ID (`google_sub`), nama, email, dan provider.
- Jika email Google terverifikasi cocok dengan akun lokal yang sudah ada, sistem menautkan Google ke akun tersebut.
- "Remember me" belum dibuat sebagai sesi jangka panjang.
- Forgot Password belum diimplementasikan.
- Dashboard mempertahankan data lot/statistik contoh dari desain awal; belum mengambil data operasional dari tabel lain.
- Untuk produksi, gunakan HTTPS, proteksi CSRF/cookie/session yang sesuai, validasi server tambahan, dan jangan menampilkan detail error database ke pengguna.
