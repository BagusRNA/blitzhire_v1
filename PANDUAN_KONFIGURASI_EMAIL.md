# Panduan Konfigurasi & Pengujian Email — BlitzHire

Dokumen ini berisi panduan lengkap bagi **developer maupun tester** untuk mengaktifkan, mengonfigurasi, dan menguji seluruh fitur email di aplikasi **BlitzHire** (Laravel 13 + Inertia React) menggunakan **Gmail SMTP** di lingkungan lokal (`localhost`) tanpa perlu deploy terlebih dahulu.

---

## 1. Daftar Fitur Email yang Tersedia

| No | Fitur | Pemicu | Isi & Lampiran |
|---|---|---|---|
| 1 | **OTP Reset Kata Sandi** | User klik *Lupa Kata Sandi* di `/forgot-password` (atau tombol *Kirim ulang kode OTP*) | Kode OTP acak 6 digit (berlaku 10 menit, di-hash di DB), tombol **Masukkan Kode OTP** (signed link), dan batas 5x percobaan salah |
| 2 | **Hasil Tahap Screening** | HRD meloloskan pelamar ke Wawancara, lanjut tanpa wawancara, atau menolak dari status `Screening` | Badge status + info tahap berikutnya (jika lolos). Jika **tidak lolos**, otomatis melampirkan PDF `Surat_Pemberitahuan_Hasil_Screening_XXXX.pdf` |
| 3 | **Jadwal Wawancara** | HRD menjadwalkan wawancara baru, menyetujui jadwal ulang, atau menolak pengajuan jadwal ulang | Hari, tanggal, jam (WIB), format, link meeting / lokasi, nama pewawancara, dan catatan HRD |
| 4 | **Hasil Tahap Wawancara** | HRD melanjutkan kandidat ke tahap Penawaran atau menolak kandidat setelah tahap wawancara | Hasil evaluasi + catatan HRD (jika diisi). Jika **tidak lolos**, otomatis melampirkan PDF `Surat_Pemberitahuan_Hasil_Wawancara_XXXX.pdf` |
| 5 | **Keputusan Diterima + SK** | HRD menerima kandidat (`Diterima`) atau mengunggah file SK PDF baru | Hanya tombol **Buka Dashboard** (tombol unduh SK ada di dalam sistem). Otomatis melampirkan PDF **Surat Keputusan Penerimaan** (file upload HRD atau hasil generate otomatis) |

> Semua email dikirim secara **sinkron** (tanpa perlu menjalankan `php artisan queue:work`) dan menggunakan header dengan logo **Cybers Blitz Nusantara** (`logo-cbn-icon-gitlab-dark.png`) yang di-embed langsung (*inline CID*) agar tampil di Gmail meskipun dikirim dari lokal.

---

## 2. Prasyarat

- Aplikasi BlitzHire sudah terpasang di lokal (`composer install`, `npm install`, `npm run build`).
- MySQL/MariaDB aktif (XAMPP / Laragon / service lokal).
- Koneksi internet aktif (dibutuhkan untuk terhubung ke `smtp.gmail.com`).
- 1 akun **Gmail pengirim** yang aktif (untuk membuat *App Password*).
- 1 alamat email **penerima** (boleh sama dengan akun pengirim atau akun lain) yang inbox-nya bisa diakses tester.

---

## 3. Membuat Gmail App Password

Gmail **tidak menerima password login akun biasa** untuk SMTP. Wajib membuat **App Password**:

1. Login ke akun Google pengirim, lalu buka **Keamanan**: <https://myaccount.google.com/security>
2. Aktifkan **2-Step Verification (Verifikasi 2 Langkah)** jika belum aktif.
3. Setelah aktif, buka **App Passwords (Sandi Aplikasi)**: <https://myaccount.google.com/apppasswords>
4. Masukkan nama aplikasi (contoh: `BlitzHire Local`), lalu klik **Create / Buat**.
5. Salin **16 karakter** password yang muncul dan **hapus semua spasi**.
   - Contoh di Google: `abcd efgh ijkl mnop`
   - Yang ditulis di `.env`: `abcdefghijklmnop`

> **Penting:** Jangan pernah commit file `.env` atau membagikan App Password asli di grup publik / repository Git. File `blitzhire/.env` sudah masuk `.gitignore`.

---

## 4. Konfigurasi File `blitzhire/.env`

Buka file `blitzhire/.env`, lalu sesuaikan bagian berikut:

```env
APP_URL=http://127.0.0.1:8000

MAIL_MAILER=smtp
MAIL_SCHEME=smtps
MAIL_HOST=smtp.gmail.com
MAIL_PORT=465
MAIL_USERNAME=emailpengirim@gmail.com
MAIL_PASSWORD=xxxxxxxxxxxxxxxx
MAIL_FROM_ADDRESS="emailpengirim@gmail.com"
MAIL_FROM_NAME="BlitzHire"
```

### Penjelasan Setiap Variabel

| Variabel | Keterangan |
|---|---|
| `APP_URL` | **Samakan dengan alamat server lokal** yang dibuka tester (misalnya `http://127.0.0.1:8000` atau `http://localhost:8000`) agar tombol **Masukkan Kode OTP** dan **Buka Dashboard** di email mengarah ke alamat yang benar. |
| `MAIL_MAILER=smtp` | Mengaktifkan pengiriman email lewat server SMTP sungguhan. *(Isi `log` jika ingin tes offline; isi email akan ditulis ke `storage/logs/laravel.log`.)* |
| `MAIL_SCHEME=smtps` | Mengaktifkan enkripsi SSL/TLS sejak awal koneksi (khusus Laravel 12/13, menggantikan `MAIL_ENCRYPTION`). |
| `MAIL_HOST=smtp.gmail.com` | Server SMTP resmi Gmail. |
| `MAIL_PORT=465` | Port SSL standar Gmail. |
| `MAIL_USERNAME` | Alamat Gmail pengirim yang tadi dibuatkan App Password. |
| `MAIL_PASSWORD` | 16 karakter App Password **tanpa spasi**. |
| `MAIL_FROM_ADDRESS` | Alamat email pengirim yang tampil di inbox. Untuk Gmail, **samakan** dengan `MAIL_USERNAME`. |
| `MAIL_FROM_NAME` | Nama pengirim yang terlihat oleh penerima (misal `"BlitzHire"`). |

### Opsi Cadangan Jika Port `465` Diblokir Jaringan/Wi-Fi

Ganti 2 baris berikut di `blitzhire/.env`:

```env
MAIL_SCHEME=null
MAIL_PORT=587
```

Symfony Mailer akan otomatis menggunakan **STARTTLS** pada port `587`.

---

## 5. Terapkan Perubahan & Jalankan Migrasi

Jalankan perintah berikut di terminal dari folder `blitzhire`:

```bash
cd blitzhire
php artisan config:clear
php artisan migrate
```

Pastikan migrasi `password_reset_otps` berhasil dibuat di database.

---

## 6. Tes Cepat Koneksi SMTP

Sebelum mencoba seluruh alur UI, pastikan kredensial Gmail sudah berfungsi:

```bash
php artisan tinker
```

Lalu jalankan perintah berikut (ganti `emailtujuan@gmail.com` dengan email tester):

```php
Illuminate\Support\Facades\Mail::raw('Tes SMTP BlitzHire berhasil.', function ($m) {
    $m->to('emailtujuan@gmail.com')->subject('Tes SMTP BlitzHire');
});
```

Jika tidak muncul error dan email masuk ke **Inbox** (atau folder **Spam/Promosi**), konfigurasi SMTP siap digunakan.

---

## 7. Skenario Pengujian Lengkap untuk Tester

### Persiapan Akun Uji
1. Jalankan server aplikasi:
   ```bash
   composer run dev
   ```
   *(atau jalankan `php artisan serve` dan `npm run dev` di dua terminal terpisah)*
2. Daftarkan 1 akun **Pelamar** baru di `/kandidat/register` memakai **email aktif milik tester**.
3. Pastikan akun **HRD** bisa login di `/hrd-login`.

### Checklist Uji Fitur Email

| Kode | Skenario | Langkah | Hasil yang Diharapkan |
|---|---|---|---|
| E-01 | **Kirim OTP Reset Password** | Buka `/forgot-password` → masukkan email pelamar aktif → klik **Kirim** | Email masuk dengan kode OTP 6 digit, logo CBN tampil di header, dan ada tombol **Masukkan Kode OTP** |
| E-02 | **Link OTP di Email** | Buka tab/browser baru (incognito) → klik tombol **Masukkan Kode OTP** di email | Langsung diarahkan ke langkah input OTP (tanpa perlu isi ulang email) |
| E-03 | **OTP Salah / Bypass `123456`** | Masukkan kode `123456` atau kode acak salah | Ditolak dengan pesan `Kode OTP tidak valid!` |
| E-04 | **Kirim Ulang OTP** | Cek tombol kirim ulang pada langkah OTP | Countdown 60 detik berjalan; setelah habis bisa mengirim OTP baru |
| E-05 | **OTP Valid → Reset Password** | Masukkan OTP 6 digit dari email → klik **Kirim** → buat kata sandi baru → login | Berhasil ganti kata sandi dan bisa login dengan kata sandi baru |
| E-06 | **Screening Lolos + Jadwal Wawancara** | Pelamar melamar lowongan → di panel HRD, jadwalkan wawancara | Masuk 2 email: (1) **Lolos Tahap Screening** dan (2) **Undangan Jadwal Wawancara** lengkap dengan tanggal, jam, link meeting, & pewawancara |
| E-07 | **Jadwal Ulang Wawancara** | Di panel HRD, setujui jadwal ulang / tolak pengajuan jadwal ulang | Masuk email pembaruan jadwal atau info penolakan jadwal ulang beserta alasan HRD |
| E-08 | **Screening Tidak Lolos** | Di panel HRD, tolak kandidat yang masih berstatus `Screening` | Masuk email **Tidak Lolos Tahap Screening** + lampiran PDF `Surat_Pemberitahuan_Hasil_Screening_XXXX.pdf` berlogo CBN |
| E-09 | **Hasil Wawancara Lolos** | Di panel HRD, lanjutkan kandidat dari tahap Wawancara ke Penawaran | Masuk email **Lolos Tahap Wawancara** beserta catatan evaluasi HRD (jika diisi) |
| E-10 | **Hasil Wawancara Tidak Lolos** | Di panel HRD, tolak kandidat dari tahap Wawancara/Penawaran | Masuk email **Tidak Lolos Tahap Wawancara** + lampiran PDF `Surat_Pemberitahuan_Hasil_Wawancara_XXXX.pdf` berlogo CBN |
| E-11 | **Diterima + SK (PDF)** | Di panel HRD, terima kandidat (`Diterima`) | Masuk email **Resmi Diterima**: **hanya ada tombol `Buka Dashboard`** (tidak ada tombol unduh di email) + lampiran PDF `Surat_Keputusan_Penerimaan_XXXX.pdf` berlogo CBN |
| E-12 | **Upload SK Resmi Baru** | Di detail kandidat yang sudah `Diterima`, unggah file SK PDF baru | Masuk email pemberitahuan SK resmi terbaru beserta lampiran file PDF yang diunggah |

### Pengujian Otomatis (Tanpa Mengirim Email Sungguhan)

Pengujian otomatis menggunakan `MAIL_MAILER=array` dan database SQLite in-memory:

```bash
php artisan test tests/Feature/EmailNotificationsTest.php tests/Feature/QATestCasesFase1Test.php
```

---

## 8. Troubleshooting Umum

| Gejala / Error | Penyebab | Solusi |
|---|---|---|
| `535-5.7.8 Username and Password not accepted` | Memakai password Gmail biasa, spasi belum dihapus, atau 2-Step Verification mati | Buat ulang App Password 16 karakter, tulis **tanpa spasi** di `MAIL_PASSWORD`, lalu jalankan `php artisan config:clear` |
| `Connection could not be established` / timeout | Port `465` diblokir Wi-Fi/firewall/antivirus | Ganti ke `MAIL_SCHEME=null` dan `MAIL_PORT=587`, lalu `php artisan config:clear` |
| Email tidak ada di Inbox | Masuk folder lain | Cek folder **Spam**, **Promosi**, atau **Updates** di Gmail |
| Tombol email mengarah ke alamat salah / signature invalid | `APP_URL` di `.env` tidak cocok dengan URL server lokal | Samakan `APP_URL` dengan URL yang dibuka (misal `http://127.0.0.1:8000`), lalu `php artisan config:clear` |
| Error `no such table: password_reset_otps` | Migrasi belum dijalankan | Nyalakan MySQL lalu jalankan `php artisan migrate` |
| Error gagal kirim email saat klik aksi HRD | Error jaringan/SMTP | Aksi HRD tetap tersimpan (tidak gagal); cek detail error di `storage/logs/laravel.log` |
| Perubahan `.env` tidak berpengaruh | Cache konfigurasi lama masih aktif | Jalankan `php artisan config:clear` dan restart `php artisan serve` |

---

## 9. Catatan Keamanan & Deploy

1. **Cabut App Password sementara:** Jika App Password pernah dibagikan saat testing internal, segera revoke di <https://myaccount.google.com/apppasswords> dan buat yang baru.
2. **Batas Gmail pribadi:** Akun `@gmail.com` standar dibatasi sekitar **500 email/hari**. Untuk demo, PKL, dan skala kecil sudah cukup.
3. **Saat deploy ke server/production:**
   - Ubah `APP_URL` ke domain HTTPS asli (contoh: `https://blitzhire.domainmu.com`).
   - Jika hosting memblokir port SMTP Gmail (`465`/`587`), cukup ganti variabel `MAIL_*` di `.env` server ke penyedia *transactional email* (misalnya Brevo, Resend, atau Mailgun) **tanpa mengubah kode aplikasi**.
