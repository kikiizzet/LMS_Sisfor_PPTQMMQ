# LMS & Sistem Informasi Akademik PPTQMMQ

Aplikasi web untuk pengelolaan informasi akademik dan kegiatan PPTQMMQ. Proyek ini menggunakan Laravel 12, PHP, MySQL/MariaDB, Blade, dan Vite.

## Fitur utama

- Manajemen data guru, kelas, santri, dan mata pelajaran.
- Input serta rekap nilai Tahfidz dan KMI.
- Penugasan santri kepada ustadz pengampu Tahfidz.
- Pencatatan akhlak, presensi, dan progres hafalan.
- Perhitungan dan pemeringkatan Fuzzy-SAW.
- Laporan, cetak PDF, dan tautan rapor publik.
- Pengiriman informasi WhatsApp melalui Fonnte dan chatbot Gemini AI (opsional).

## Persyaratan

- PHP **8.2 atau lebih baru** dan ekstensi PHP yang dibutuhkan Laravel, termasuk PDO untuk MySQL, OpenSSL, Mbstring, Fileinfo, Ctype, JSON, Tokenizer, dan XML.
- Composer 2.
- MySQL atau MariaDB yang berjalan.
- Node.js **20.19+** atau **22.12+**, beserta npm (dibutuhkan Vite 7).
- Git (opsional, jika mengambil proyek dengan `git clone`).

Di Windows, XAMPP atau Laragon dapat digunakan untuk PHP dan MySQL. Jika Composer melaporkan ekstensi PHP yang kurang, aktifkan ekstensi tersebut pada `php.ini` yang digunakan oleh terminal, lalu buka ulang terminal.

## Instalasi lokal dari awal

### 1. Ambil kode proyek

Pilih salah satu cara berikut:

**Opsi A — menerima folder/ZIP melalui WhatsApp (tanpa Git)**

1. Pengirim mengompres folder proyek menjadi ZIP dan mengirimkannya.
2. Penerima mengunduh lalu mengekstrak ZIP ke folder kerja, misalnya `C:\Projects\LMS_Sisfor_PPTQMMQ`.
3. Buka terminal pada folder hasil ekstrak yang berisi file `artisan` dan `composer.json`.

Untuk mengurangi ukuran kiriman, folder `.git`, `vendor`, dan `node_modules` tidak perlu disertakan. Jangan kirim file `.env` karena berisi konfigurasi dan mungkin rahasia. Pastikan `composer.lock` dan `package-lock.json` tetap disertakan; dependensi akan dipasang kembali pada langkah berikutnya. Sertakan `storage/app/public` hanya jika gambar/file yang ada di dalamnya memang perlu dibagikan dan tidak memuat data pribadi yang tidak boleh dibagikan.

**Opsi B — mengunduh langsung dengan Git**

```bash
git clone https://github.com/kikiizzet/LMS_Sisfor_PPTQMMQ.git
cd LMS_Sisfor_PPTQMMQ
```

Setelah memakai salah satu opsi, lanjutkan ke langkah pembuatan database di bawah ini.

### 2. Buat database

Jalankan MySQL/MariaDB. Buat database kosong menggunakan phpMyAdmin atau klien SQL:

```sql
CREATE DATABASE lms_sisfor
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
```

Catat nama database, nama pengguna, dan kata sandinya. Database harus kosong untuk instalasi baru.

### 3. Siapkan file environment

Salin `.env.example` menjadi `.env`.

PowerShell:

```powershell
Copy-Item .env.example .env
```

Linux/macOS/Git Bash:

```bash
cp .env.example .env
```

Buka `.env` dan sesuaikan konfigurasi berikut. Ganti kredensial database sesuai komputer masing-masing:

```dotenv
APP_NAME="LMS PPTQMMQ"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000
APP_LOCALE=id

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=lms_sisfor
DB_USERNAME=root
DB_PASSWORD=

SESSION_DRIVER=file
CACHE_STORE=file
QUEUE_CONNECTION=sync
MAIL_MAILER=log
```

`MAIL_MAILER=log` hanya mencatat email ke log aplikasi; konfigurasi SMTP diperlukan jika fitur email seperti reset kata sandi akan digunakan.

### 4. Instal dependensi dan buat kunci aplikasi

Jalankan dari folder utama proyek:

```bash
composer install
npm ci
php artisan key:generate
```

Jangan membagikan file `.env` atau `APP_KEY`. Setiap instalasi harus memiliki kunci sendiri.

### 5. Buat tabel database

Pastikan koneksi MySQL pada `.env` benar, lalu jalankan:

```bash
php artisan migrate
```

Periksa status migrasi jika diperlukan:

```bash
php artisan migrate:status
```

Untuk instalasi pertama, jangan gunakan `migrate:fresh` pada database yang berisi data karena perintah tersebut menghapus seluruh tabel.

### 6. Buat akun administrator

Akun admin dibuat oleh seeder khusus, bukan seeder umum. Jalankan:

```bash
php artisan db:seed --class=AdminSeeder
```

Akun awal:

- Email: `admin@pesantren.com`
- Kata sandi: `admin123`

Ganti kata sandi segera setelah berhasil masuk. Seeder tidak membuat akun duplikat jika alamat email itu sudah ada.

### 7. Siapkan penyimpanan file dan aset web

```bash
php artisan storage:link
npm run build
```

Tautan storage diperlukan agar gambar yang diunggah dapat ditampilkan. Build Vite menyiapkan CSS dan JavaScript untuk penggunaan lokal maupun server.

### 8. Jalankan aplikasi

```bash
php artisan serve
```

Buka `http://127.0.0.1:8000` di browser, lalu masuk melalui `http://127.0.0.1:8000/login`.

Untuk mengembangkan tampilan dengan Vite, jalankan `npm run dev` di terminal kedua selama aplikasi sedang dikembangkan.

## Pengaturan awal setelah masuk

1. Pastikan data kelas dan guru tersedia di menu master data.
2. Tambahkan atau periksa data santri dan statusnya.
3. Buka menu **Pengampu Tahfidz**, lalu tetapkan ustadz untuk santri aktif.
4. Lengkapi data KMI, Tahfidz, akhlak, dan presensi sesuai kebutuhan.
5. Periksa rekap nilai serta hasil pemeringkatan sebelum membagikan laporan.

Data master tidak otomatis diisi oleh `php artisan db:seed`; masukkan melalui menu aplikasi atau siapkan seeder sendiri.

## Konfigurasi layanan opsional

Fitur inti dapat dijalankan tanpa API eksternal. Jangan menaruh token atau API key asli di README, source code, atau repositori.

### Gemini AI

Untuk mengaktifkan chatbot, buat API key Gemini melalui layanan resmi Google dan isi pada `.env`:

```dotenv
GEMINI_API_KEYS=API_KEY_ANDA
GEMINI_MODEL=gemini-2.5-flash
GEMINI_CACHE_TTL=3600
```

Beberapa key dapat dipisahkan dengan koma. Batasi akses key dan jangan pernah mengunggahnya ke Git.

### WhatsApp melalui Fonnte

Untuk pengiriman pesan WhatsApp, isi token Fonnte pada `.env`:

```dotenv
FONNTE_TOKEN=TOKEN_FONNTE_ANDA
```

Pastikan nomor WhatsApp orang tua/wali pada data santri benar. Jadwal pengiriman mingguan dan semester didefinisikan di `routes/console.php`. Untuk menjalankan scheduler saat pengembangan:

```bash
php artisan schedule:work
```

Di server produksi, jalankan scheduler Laravel melalui cron setiap menit dan sesuaikan zona waktu server. Pengiriman WhatsApp bergantung pada token, koneksi internet, dan layanan Fonnte.

## Pengujian

Jalankan tes proyek dengan:

```bash
php artisan test
```

Tes menggunakan SQLite in-memory sesuai konfigurasi `phpunit.xml`, sehingga tidak menggunakan database aplikasi lokal.

## Pembaruan aplikasi

Setelah mengambil pembaruan kode:

```bash
composer install
npm ci
php artisan migrate
npm run build
php artisan optimize:clear
```

Cadangkan database dan file unggahan sebelum memperbarui aplikasi yang berisi data penting.

## Catatan keamanan sebelum digunakan oleh banyak pengguna

- **Jangan langsung membuka aplikasi ini ke internet tanpa meninjau autentikasi dan hak akses.** Pendaftaran publik saat ini tersedia, dan migrasi role menetapkan role default `admin`. Nonaktifkan pendaftaran publik atau ubah alur pemberian role agar pengguna baru tidak otomatis menjadi administrator sebelum server dipublikasikan.
- Ganti kata sandi admin bawaan, gunakan HTTPS, dan jangan aktifkan `APP_DEBUG` pada produksi.
- Pada server produksi, atur `APP_ENV=production`, `APP_DEBUG=false`, serta `APP_URL` ke domain HTTPS yang benar. Simpan `.env` di server dan jangan pernah ikut mengirimkannya.
- Batasi akses database dan API key hanya kepada pihak yang memerlukan. Buat backup database dan direktori `storage/app/public` secara berkala.
- Jangan menjalankan `php artisan migrate:fresh` pada server yang menyimpan data.

## Pemecahan masalah singkat

- **Database connection refused:** pastikan MySQL aktif, lalu periksa `DB_HOST`, `DB_PORT`, dan kredensial di `.env`.
- **Unknown database:** buat database dengan nama yang sama dengan `DB_DATABASE`.
- **Could not find driver:** aktifkan ekstensi PHP PDO yang sesuai (umumnya `pdo_mysql`) pada `php.ini`.
- **Vite manifest not found:** jalankan `npm ci` lalu `npm run build`.
- **Gambar tidak tampil:** jalankan `php artisan storage:link` dan pastikan folder `storage` dapat ditulis oleh PHP.
- **Perubahan `.env` tidak terbaca:** jalankan `php artisan optimize:clear`, lalu mulai ulang server.

Untuk diagnosis lebih lanjut, periksa `storage/logs/laravel.log` dan jangan kirimkan `.env`, kata sandi, token, maupun API key ke publik.
