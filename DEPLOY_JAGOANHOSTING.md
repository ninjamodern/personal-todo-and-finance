# Panduan Deploy ke Jagoan Hosting (`todo.kangmasazy.com`)

Aplikasi ini dibangun dengan **Laravel (PHP 8.2/8.3) + MySQL + Tailwind CSS + Alpine.js** dan dirancang khusus agar ringan dan stabil di **Shared Hosting (cPanel)**.

---

## 1. Persiapan di cPanel Jagoan Hosting

1. **Buat Subdomain:**
   - Masuk ke **cPanel → Domains → Create A New Domain**.
   - Masukkan domain: `todo.kangmasazy.com`.
   - Arahkan *Document Root* ke: `/home/USERNAME_CPANEL/todo.kangmasazy.com/public` (atau folder proyek `/public`).
   - Pastikan **SSL (AutoSSL / Let's Encrypt)** aktif agar bisa diakses lewat `https://todo.kangmasazy.com`.

2. **Pilih Versi PHP:**
   - Masuk ke **Select PHP Version** → pilih **PHP 8.2** atau **PHP 8.3**.
   - Pastikan ekstensi aktif: `pdo_mysql`, `mbstring`, `openssl`, `curl`, `json`, `fileinfo`, `tokenizer`, `ctype`, `xml`, `gd`.

3. **Buat Database MySQL:**
   - Masuk ke **MySQL Databases** → buat database baru, user baru, lalu hubungkan user ke database dengan *All Privileges*.
   - Catat `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD`.

---

## 2. Upload Kode ke Hosting

Sebelum upload dari laptop, pastikan aset frontend sudah dibuild:
```bash
cd /Users/azyathoillahyazid/Documents/App/todolist
npm run build
```

Upload seluruh isi folder proyek ke `/home/USERNAME_CPANEL/todo.kangmasazy.com/` (bisa lewat Git di cPanel atau zip tanpa folder `node_modules/` dan `.git/`).
Pastikan folder `public/build/` dan `vendor/` ikut ter-upload.

---

## 3. Konfigurasi `.env` Produksi

Salin `.env.example` menjadi `.env` di server, lalu sesuaikan:
```env
APP_NAME="Todo KangmasAzy"
APP_ENV=production
APP_KEY=base64:ISI_DARI_KEY_GENERATE
APP_DEBUG=false
APP_URL=https://todo.kangmasazy.com
APP_LOCALE=id
APP_TIMEZONE=Asia/Jakarta

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=nama_db_cpanel
DB_USERNAME=user_db_cpanel
DB_PASSWORD=password_db_cpanel

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=sync

GOOGLE_REDIRECT_URI="https://todo.kangmasazy.com/google/callback"
```

Lalu jalankan via **Terminal cPanel** (di dalam folder proyek):
```bash
php artisan key:generate
php artisan migrate --force --seed
php artisan storage:link
php artisan optimize
```

### Akun Login Awal (WAJIB langsung ganti password setelah login!)
- **Email:** `admin@kangmasazy.com`
- **Password:** `password123`
- Setelah login, masuk ke menu **Pengaturan → Keamanan Akun** untuk mengganti password.

---

## 4. Setup Cron Job di cPanel (Untuk Notifikasi WA Otomatis)

Masuk ke **cPanel → Cron Jobs**, tambahkan 1 cron job dengan jadwal **Once Per Minute (`* * * * *`)**:
```bash
/usr/local/bin/php /home/USERNAME_CPANEL/todo.kangmasazy.com/artisan schedule:run >> /dev/null 2>&1
```
*(Sesuaikan path `php` dan `USERNAME_CPANEL` sesuai info di cPanel kamu.)*

Cron ini otomatis menjalankan:
- **Ringkasan Pagi** tiap jam `07:00 WIB` (bisa diubah di menu Pengaturan).
- **Pengingat Deadline Todo** (default H-1 & 1 jam sebelum + semua pengingat custom).
- **Pengingat Habit** (jam khusus per habit & pengingat malam jam `20:00 WIB` untuk habit yang belum dicentang).
- **Rekap Keuangan Harian** tiap jam `20:00 WIB` (total pengeluaran/pemasukan hari ini, budget bulanan, saldo per rekening, & pengingat transaksi yang belum diinput).

---

## 5. Setup Google Calendar (OAuth 2.0)

1. Buka [Google Cloud Console](https://console.cloud.google.com/) → buat project baru (misal `Todo KangmasAzy`).
2. Aktifkan **Google Calendar API** di menu *APIs & Services → Library*.
3. Masuk ke *OAuth consent screen* → pilih **External** → isi nama aplikasi → tambahkan email Gmail kamu di bagian **Test users**.
4. Masuk ke *Credentials → Create Credentials → OAuth client ID* → pilih **Web application**.
5. Pada **Authorized redirect URIs**, masukkan:
   - `https://todo.kangmasazy.com/google/callback`
   - (Opsional untuk tes lokal: `http://127.0.0.1:8000/google/callback`)
6. Salin **Client ID** dan **Client Secret**, lalu tempel di halaman **Pengaturan → Google Calendar** di aplikasimu → klik **Simpan**, lalu klik **Hubungkan Google Calendar**.

---

## 6. Setup WhatsApp OneSender

1. Login ke dashboard **OneSender** kamu, ambil **API URL** (biasanya berakhiran `/api/v1/messages`) dan **API Key**.
2. Buka halaman **Pengaturan → WhatsApp OneSender** di `https://todo.kangmasazy.com/settings`.
3. Centang **Aktifkan pengiriman notifikasi WhatsApp otomatis**, isi API URL, API Key, dan nomor WA tujuan (format `628xxx` atau `08xxx`).
4. Klik **Simpan Pengaturan WA**, lalu klik **Tes Kirim WA** untuk memastikan pesan masuk ke WhatsApp kamu.

---

## 7. Setup Gemini AI & Keuangan

1. Ambil **Gemini API Key** dari Google AI Studio.
2. Buka **Pengaturan → Gemini AI & Keuangan** di `https://todo.kangmasazy.com/settings`:
   - Tempel **Gemini API Key** (model default sudah `gemini-3.8-flash`).
   - Isi **Batas Budget Bulanan Total (Rp)** dan **Jam Rekap Keuangan WA** (`20:00`).
3. Buka menu **Dompet & Rekening** untuk mengisi saldo awal **Cash** dan menambahkan rekening Bank / E-Wallet beserta nomor rekeningnya.
