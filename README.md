# Portal Berita TNI AU

Aplikasi PHP + MySQL sederhana untuk mengelola berita dengan alur approval 3 user (A, B, C).

## Cara install (contoh pakai XAMPP/Laragon)

1. Taruh folder `tniau-news` ini di dalam `htdocs` (XAMPP) atau `www` (Laragon).
2. Buat database baru di phpMyAdmin, lalu import file **database.sql** yang ada di folder ini.
3. Buka `config/db.php`, sesuaikan `$db_user` dan `$db_pass` dengan pengaturan MySQL kamu (default XAMPP: user `root`, password kosong).
4. Jalankan `http://localhost/tniau-news/setup.php` di browser sekali saja — ini akan membuat 3 akun contoh.
5. Setelah itu **hapus file `setup.php`** demi keamanan.
6. Login lewat `http://localhost/tniau-news/login.php` dengan salah satu akun berikut:

| Role | Email | Password |
|------|-------|----------|
| A (redaktur / pembuat berita) | usera@tniau.mil.id | password123 |
| B (korektor tahap 1) | userb@tniau.mil.id | password123 |
| C (pejabat / korektor tahap 2) | userc@tniau.mil.id | password123 |

## Alur kerja

1. **User A** membuat berita → bisa disimpan sebagai **draft** dulu, atau langsung **diajukan** ke User B.
2. **User B** membuka berita yang diajukan, bisa memberi **komentar** dan **koreksi kata/kalimat**, lalu memilih keputusan: **Oke**, **Tidak oke**, atau **Proses**.
   - *Tidak oke* → berita dikembalikan ke User A, User A mendapat notifikasi untuk revisi.
   - *Oke* → berita diteruskan ke User C, semua User C mendapat notifikasi.
   - *Proses* → berita masih di tahap review B (belum ada keputusan final).
3. **User C** melakukan hal yang sama seperti User B (komentar, koreksi, keputusan). Jika *Oke*, berita berstatus **dipublikasikan**.
4. Jika User A merevisi berita (dari status revisi_b/revisi_c) dan mengajukan ulang, alurnya kembali dicek dari User B lagi — supaya semua tahap tetap berurutan.

## Struktur folder

```
tniau-news/
├── database.sql          -> skema database, import ini duluan
├── setup.php              -> jalankan sekali untuk buat akun contoh
├── config/db.php          -> kredensial koneksi database
├── includes/              -> header, footer, fungsi bantuan
├── assets/css/style.css   -> tema navy-gold
├── assets/img/logo.png    -> logo TNI AU
├── login.php / logout.php
├── news_list.php          -> daftar & pencarian berita
├── news_create.php        -> User A: buat berita
├── news_edit.php          -> User A: edit draft / revisi
├── news_detail.php        -> lihat berita, komentar, koreksi, keputusan
└── notifications.php      -> daftar notifikasi user
```

## Catatan

- Fitur pencarian pakai MySQL `FULLTEXT` index di kolom judul & konten.
- Field gambar berupa URL teks (bukan upload file) supaya tetap sederhana — bisa dikembangkan ke upload file kalau perlu.
- Semua password disimpan ter-hash pakai `password_hash()` PHP, jangan simpan plain text.
