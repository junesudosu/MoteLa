<div align="center">

# 🏨 MoteLa

**Fondasi aplikasi pemesanan hotel berbasis Laravel, lengkap dengan autentikasi email, login Google, dan isi saldo via QRIS.**

![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-8.3+-777BB4?style=for-the-badge&logo=php&logoColor=white)
![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-4-06B6D4?style=for-the-badge&logo=tailwindcss&logoColor=white)
![Vite](https://img.shields.io/badge/Vite-8-646CFF?style=for-the-badge&logo=vite&logoColor=white)

![Status](https://img.shields.io/badge/status-dalam%20pengembangan-orange?style=flat-square)

[Fitur](#-fitur) •
[Instalasi](#-instalasi) •
[Konfigurasi](#%EF%B8%8F-konfigurasi) •
[Top Up](#-uji-coba-top-up-qris) •
[Rute](#%EF%B8%8F-daftar-rute) •
[Rencana](#%EF%B8%8F-rencana-pengembangan)

</div>

<!-- Tambahkan screenshot di sini, contoh:
![Halaman login](docs/login.png)
![Halaman daftar](docs/register.png)
-->

---

## 📖 Tentang Proyek

**MoteLa** adalah aplikasi web pemesanan hotel yang sedang dibangun. Sistem akun dan **isi saldo dengan QRIS (Midtrans Sandbox)** sudah dibuat. Struktur data hotel sudah disiapkan untuk tahap berikutnya.

## ✨ Fitur

| Fitur | Keterangan |
| --- | --- |
| 📝 **Registrasi** | Nama, email, kata sandi dengan konfirmasi, serta persetujuan syarat dan ketentuan |
| 📧 **Verifikasi email** | Dashboard hanya bisa diakses setelah email terverifikasi, tautan dapat dikirim ulang |
| 🔐 **Login** | Dilengkapi opsi *Ingat saya* dan regenerasi sesi |
| 🌐 **Login Google** | Via Laravel Socialite, otomatis tertaut ke akun dengan email yang sama |
| 🛡️ **Pembatasan percobaan** | 5 kali gagal login dari satu IP akan dijeda hingga 60 detik |
| 📱 **Tampilan responsif** | Halaman login dan daftar menyesuaikan ponsel maupun desktop |
| 💰 **Saldo** | Saldo pengguna tampil di dashboard |
| 📲 **Top up QRIS** | Nominal cepat atau bebas (Rp10.000 sampai Rp5.000.000), QR tampil dalam popup |
| 🔄 **Status otomatis** | Popup memeriksa status transaksi secara berkala; saldo bertambah setelah notifikasi Midtrans diterima |
| 🧾 **Riwayat top up** | 5 transaksi terakhir, QR yang masih menunggu bisa dibuka lagi |

## 🔄 Alur Autentikasi

```mermaid
flowchart LR
    A([Pengunjung]) --> B[Daftar]
    A --> C[Login]
    A --> D[Login Google]
    B --> E[Verifikasi email]
    C --> F{Sudah terverifikasi?}
    D --> F
    F -- Belum --> E
    F -- Sudah --> G([Dashboard])
    E --> G
```

## 💳 Alur Top Up

```mermaid
sequenceDiagram
    actor U as Pengguna
    participant A as MoteLa
    participant M as Midtrans
    U->>A: Pilih nominal (POST /topup)
    A->>M: Buat transaksi QRIS
    M-->>A: URL kode QR
    A-->>U: Tampilkan QR
    U->>M: Bayar
    M->>A: POST /midtrans/notification
    A->>A: Verifikasi tanda tangan, tambah saldo
    U->>A: Cek status berkala
    A-->>U: Pembayaran berhasil
```

Status transaksi: `pending`, `paid`, `expired`, `cancel`, `deny`. Notifikasi hanya diproses untuk transaksi `pending`, sehingga saldo tidak bertambah dua kali.

## 🧰 Teknologi

- **Backend:** Laravel 13, PHP 8.3+, Laravel Socialite
- **Pembayaran:** Midtrans Core API (QRIS, Sandbox)
- **Frontend:** Blade, Tailwind CSS 4, Vite 8
- **Database:** SQLite (bawaan `.env.example`) atau MySQL

## 🚀 Instalasi

### Prasyarat

- PHP **8.3** atau lebih baru
- [Composer](https://getcomposer.org/)
- Node.js **20.19+** atau **22.12+**
- SQLite atau MySQL

### Langkah-langkah

```bash
# 1. Clone repositori
git clone https://github.com/arjunamash/MoteLa.git
cd MoteLa

# 2. Pasang dependensi
composer install
npm install

# 3. Siapkan file environment
cp .env.example .env        # Windows: copy .env.example .env
php artisan key:generate

# 4. Buat tabel dan data awal (atur database di .env terlebih dahulu)
php artisan migrate --seed

# 5. Bangun aset dan jalankan
npm run build
composer run dev
```

Buka **http://localhost:8000** di browser. 🎉

> [!NOTE]
> Jika memakai SQLite dan file database belum ada, Laravel akan menawarkan untuk membuatnya saat migrasi. Jawab **yes**.

## ⚙️ Konfigurasi

### Database (MySQL)

Buat database kosong, lalu ubah `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=motela
DB_USERNAME=root
DB_PASSWORD=
```

### Login Google

1. Buka [Google Cloud Console](https://console.cloud.google.com/apis/credentials).
2. Buat **OAuth client ID** bertipe *Web application*.
3. Tambahkan *Authorized redirect URI*: `http://localhost:8000/auth/google/callback`
4. Tambahkan baris berikut ke `.env`:

```env
GOOGLE_CLIENT_ID=isi-client-id-anda
GOOGLE_CLIENT_SECRET=isi-client-secret-anda
GOOGLE_REDIRECT_URI=http://localhost:8000/auth/google/callback
```

### Email Verifikasi

Secara bawaan `MAIL_MAILER=log`, sehingga tautan verifikasi tidak dikirim, melainkan ditulis ke `storage/logs/laravel.log`. Untuk mengirim email sungguhan lewat Gmail:

```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=emailanda@gmail.com
MAIL_PASSWORD=app-password-anda
MAIL_FROM_ADDRESS="emailanda@gmail.com"
```

> [!IMPORTANT]
> Simpan semua kredensial **hanya di file `.env`**. File tersebut tidak boleh di-commit.

### Midtrans (Sandbox)

Ambil *Server Key* dan *Client Key* di [dashboard Midtrans Sandbox](https://dashboard.sandbox.midtrans.com/), lalu tambahkan ke `.env`:

```env
MIDTRANS_SERVER_KEY=isi-server-key-sandbox
MIDTRANS_CLIENT_KEY=isi-client-key-sandbox
MIDTRANS_SIGNATURE_KEY=isi-server-key-sandbox
MIDTRANS_IS_PRODUCTION=false
```

- `MIDTRANS_SIGNATURE_KEY` diisi **sama dengan Server Key**, karena dipakai untuk memverifikasi tanda tangan notifikasi.
- URL API saat ini selalu mengarah ke Sandbox. `MIDTRANS_IS_PRODUCTION` belum berpengaruh.

## 🧪 Uji Coba Top Up QRIS

Midtrans tidak bisa mengakses `localhost`, jadi notifikasi butuh URL publik.

1. Jalankan aplikasi, lalu buka *tunnel*, misalnya `ngrok http 8000`.
2. Di dashboard Sandbox, isi *Payment Notification URL* dengan `https://alamat-tunnel-anda/midtrans/notification`.
3. Login, pilih nominal, lalu klik **Buat QRIS**.
4. Salin alamat gambar QR ke [simulator QRIS Midtrans](https://simulator.sandbox.midtrans.com/qris/index) dan selesaikan pembayaran.
5. Popup akan berubah menjadi berhasil dan saldo bertambah.

> [!NOTE]
> Tanpa notifikasi dari Midtrans, transaksi tetap berstatus `pending`.

## 👤 Akun Uji Coba

Dibuat oleh perintah `php artisan migrate --seed`:

| Peran | Email | Kata sandi | Saldo awal |
| --- | --- | --- | --- |
| Admin | `admin@gmail.com` | `Admin12345!` | - |
| User | `user@gmail.com` | `User12345!` | Rp100.000 |

> [!WARNING]
> Akun ini hanya untuk pengembangan lokal. Jangan dipakai di server produksi.

## 🗺️ Daftar Rute

| Metode | URL | Fungsi | Akses |
| --- | --- | --- | --- |
| GET | `/` | Halaman awal | Publik |
| GET, POST | `/register` | Pendaftaran akun | Tamu |
| GET, POST | `/login` | Masuk | Tamu |
| GET | `/auth/google` | Mulai login Google | Tamu |
| GET | `/auth/google/callback` | Balasan dari Google | Tamu |
| GET | `/email/verify` | Pemberitahuan verifikasi | Login |
| GET | `/email/verify/{id}/{hash}` | Proses verifikasi | Login, tautan bertanda tangan |
| POST | `/email/verification-notification` | Kirim ulang tautan | Login, maks. 6 kali per menit |
| GET | `/dashboard` | Dashboard | Login dan terverifikasi |
| POST | `/topup` | Buat transaksi QRIS | Login dan terverifikasi |
| GET | `/topup/{transaksi}` | Detail dan status transaksi | Login, terverifikasi, pemilik transaksi |
| POST | `/midtrans/notification` | Notifikasi pembayaran | Publik, cek tanda tangan (tanpa CSRF) |
| POST | `/logout` | Keluar | Login |

## 📂 Struktur Penting

```text
MoteLa/
├── app/
│   ├── Http/Controllers/
│   │   ├── AuthController.php                # Logika autentikasi
│   │   ├── TransaksiController.php           # Top up dan notifikasi Midtrans
│   │   └── HotelController.php               # Masih kosong
│   └── Models/                               # User, Saldo, Transaksi, Hotel
├── database/
│   ├── migrations/                           # Struktur tabel
│   └── seeders/DatabaseSeeder.php            # Akun uji coba
├── resources/views/
│   ├── auth/                                 # Login, daftar, verifikasi
│   ├── components/layout.blade.php           # Kerangka halaman
│   └── dashboard.blade.php                   # Saldo, form top up, riwayat
└── routes/web.php                            # Daftar rute
```

## 🛣️ Rencana Pengembangan

- [x] Registrasi, login, dan logout
- [x] Verifikasi email
- [x] Login dengan Google
- [ ] Lupa kata sandi
- [x] Tampilan saldo di dashboard
- [x] Top up saldo dengan QRIS (Sandbox)
- [x] Riwayat top up
- [ ] Hak akses admin dan user
- [ ] Daftar hotel dan kamar
- [ ] Pemesanan kamar
- [ ] Pembayaran pemesanan dengan saldo
- [ ] Midtrans mode produksi

## 🤝 Kontribusi

Saran dan perbaikan sangat diterima. *Fork* repositori ini, buat *branch* baru, lalu kirim *Pull Request*.

---

<div align="center">

Dibuat oleh [**arjunamash**](https://github.com/arjunamash)

</div>