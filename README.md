# CLASS — Classroom Listing, Availability, and Scheduling System

CLASS adalah aplikasi Laravel 12 untuk pengelolaan ruangan kampus dan alur peminjaman ruang kelas. Antarmuka Blade/JavaScript dipertahankan, sedangkan penyimpanan data utama dilakukan melalui Laravel Eloquent ke MySQL.

## Modul dan penyimpanan

| Modul | Penyimpanan |
|---|---|
| Akun dan role | `users`, `roles`, `sessions`, dan sesi Laravel |
| Ruangan dan fasilitas | `rooms` |
| Mata kuliah | `courses` |
| Jadwal reguler | `course_schedules` |
| Pengajuan peminjaman | `bookings` |
| Persetujuan dosen/admin | `approvals` |
| Permohonan perubahan jadwal | `reschedule_requests` |
| Notifikasi | `notifications` |
| Riwayat aktivitas | `activity_logs` |

Perubahan data dilakukan melalui endpoint Laravel khusus. Browser tidak lagi mengirim keseluruhan array tampilan untuk ditulis ulang ke database.

## Persyaratan

- PHP 8.2 atau lebih baru.
- Ekstensi PHP yang dibutuhkan Laravel, termasuk `mbstring`, `openssl`, `pdo`, `pdo_mysql`, `fileinfo`, dan `tokenizer`.
- Composer.
- MySQL 8 atau MariaDB yang kompatibel.
- Node.js hanya diperlukan apabila proses asset frontend dijalankan melalui Vite.

## Instalasi lokal

1. Ekstrak folder project dan buka terminal di folder `class-app`.
2. Buat file `.env` dari contoh:
   ```bash
   cp .env.example .env
   ```
   Pada Windows PowerShell:
   ```powershell
   Copy-Item .env.example .env
   ```
3. Atur koneksi MySQL pada `.env`:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=class_db
   DB_USERNAME=root
   DB_PASSWORD=
   SESSION_DRIVER=database
   ```
4. Buat database kosong bernama `class_db` melalui phpMyAdmin atau MySQL.
5. Pastikan folder kompilasi Blade tersedia (folder ini sudah disertakan dalam paket), lalu jalankan:
   ```bash
   composer install
   php artisan key:generate
   php artisan optimize:clear
   php artisan view:clear
   php artisan migrate
   ```
   Konfigurasi Blade berada di `config/view.php` dan menggunakan `storage/framework/views`. Jika sebelumnya muncul `View path not found`, periksa agar `VIEW_COMPILED_PATH` tidak diisi dengan nilai kosong yang menimpa konfigurasi default.
6. Untuk database pengembangan yang benar-benar baru dan ingin diisi akun serta data contoh, jalankan satu kali:
   ```bash
   php artisan db:seed
   ```
7. Jalankan aplikasi:
   ```bash
   php artisan serve
   ```
8. Buka `http://127.0.0.1:8000`.

**Peringatan database:** Hindari `migrate:fresh`, `db:wipe`, atau menghapus database jika sudah ada data yang perlu dipertahankan. `migrate:fresh` menghapus seluruh tabel dan isi database.

## Akun demo

Akun di bawah tersedia setelah seeder dijalankan pada database pengembangan:

| Role | Email | Password awal |
|---|---|---|
| Mahasiswa/Komti | `komti@kampus.ac.id` | `123` |
| Dosen | `dosen@kampus.ac.id` | `123` |
| Admin | `admin@kampus.ac.id` | `123` |

Akun pengguna baru dibuat admin memakai password yang dimasukkan melalui dialog Kelola Pengguna (minimal 8 karakter dan konfirmasi password wajib). Saat mengedit akun, admin dapat membiarkan kolom password kosong untuk mempertahankan password lama atau mengisi password baru untuk menggantinya. Data mahasiswa meliputi NPM dan tahun angkatan; data dosen dapat menyimpan NIP/NIDN serta penugasan mata kuliah.

## Alur autentikasi dan data

- Setelah login berhasil, Laravel membuat ulang session ID dan memberikan token CSRF yang baru.
- Saat halaman dimuat ulang, frontend memeriksa sesi aktif dan memuat ulang data dari database.
- Logout mengakhiri sesi, mengganti token CSRF, lalu memuat halaman awal kembali.
- Hak akses ditentukan dari role akun yang terautentikasi di server; perubahan role tampilan di browser tidak dapat menaikkan hak akses.
- Operasi tulis menggunakan validasi Laravel dan transaksi database untuk perubahan yang saling terkait.
- Admin dapat menambah, melihat, mengubah, dan menonaktifkan pengguna; menambah, melihat, mengubah, dan menghapus master ruangan serta mata kuliah.
- ID entitas yang digunakan antarmuka berasal dari respons database, bukan `Date.now()`.

## Endpoint utama

Semua endpoint berikut membutuhkan sesi login dan perlindungan CSRF untuk operasi tulis.

| Method | Endpoint | Fungsi |
|---|---|---|
| `POST` | `/login` | Login menggunakan email/NIM/NIP |
| `POST` | `/logout` | Logout dan invalidasi sesi |
| `GET` | `/api/session` | Memulihkan sesi saat halaman dimuat ulang |
| `GET` | `/api/class-state` | Membaca data tampilan dari tabel relasional |
| `POST/PUT/DELETE` | `/api/rooms` | Tambah, ubah, dan hapus/nonaktifkan ruangan |
| `POST/PUT/DELETE` | `/api/courses` | Tambah, ubah, dan hapus/nonaktifkan mata kuliah |
| `POST/PUT/DELETE` | `/api/users` | Tambah, ubah, dan nonaktifkan akun |
| `POST` | `/api/bookings` | Mengajukan peminjaman |
| `PATCH` | `/api/bookings/{id}/decision` | Menyetujui, menolak, atau membatalkan pengajuan |
| `POST` | `/api/bookings/{id}/reschedule` | Mengajukan perubahan jadwal |
| `POST` | `/api/notifications/read-all` | Menandai notifikasi akun sebagai dibaca |

Penghapusan master data menggunakan *soft delete* atau penonaktifan agar referensi riwayat transaksi tetap dipertahankan. Ruangan/mata kuliah yang masih dipakai pengajuan aktif atau peminjaman disetujui tidak dapat dihapus.

## Pemeriksaan setelah instalasi

Jalankan:

```bash
php artisan config:clear
php artisan migrate:status
php artisan route:list
```

Kemudian uji alur berikut pada browser:

1. Login, refresh halaman, dan pastikan sesi tetap aktif.
2. Logout, lalu login lagi dengan akun yang sama.
3. Tambahkan ruangan dan mata kuliah sebagai admin; refresh halaman dan pastikan data masih ada.
4. Tambahkan pengguna; catat password awal yang ditampilkan, kemudian uji login pengguna tersebut.
5. Ajukan peminjaman sebagai Komti; pastikan data muncul pada akun dosen yang ditugaskan.
6. Setujui/ tolak sebagai dosen dan pastikan status, notifikasi, serta riwayat berubah.
7. Lanjutkan persetujuan sebagai admin dan pastikan bentrok jadwal serta kapasitas diperiksa di backend.
8. Ajukan perubahan jadwal dari peminjaman yang telah disetujui, kemudian proses sesuai tahap approval.
9. Tandai notifikasi sudah dibaca dan refresh halaman untuk memeriksa persistensinya.

## Keamanan file konfigurasi

File `.env` tidak disertakan dalam paket. Buat `.env` lokal dari `.env.example` dan gunakan kredensial sendiri. Jangan mengunggah `.env`, `APP_KEY`, atau password database ke repositori maupun membagikannya secara publik.
