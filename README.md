# Safety — PT Yahata Fastener Indonesia (YFI)

Portal pintu masuk tunggal (*Single Sign-On Gateway*) untuk seluruh sistem informasi internal di lingkungan **PT Yahata Fastener Indonesia (YFI)**. 

Karyawan cukup login satu kali (*Single Sign-On*) menggunakan **NIK** dan **Password** di portal ini, kemudian memilih card sistem yang dituju (misal: *Safety Patrol & 5S/5R*, *Sistem Mesin*, *Tooling*, dsb.) untuk langsung masuk tanpa perlu memasukkan kredensial login lagi.

---

## 🚀 Fitur Utama

- **Single Sign-On (SSO) Terpusat:** Menghubungkan berbagai sistem internal dengan tiket aman berbasis `HMAC-SHA256` bertenggat waktu (*expiring ticket*).
- **Manajemen Akses Fleksibel (Superadmin):**
  - Manajemen akun karyawan (NIK, Nama, Departemen, Peran, Status Aktif/Nonaktif, dan Reset Password).
  - Pembagian hak akses per sistem untuk tiap NIK.
- **Layar Monitor Office (Admin):** Tampilan rekap analitik dan grafik performa bulanan untuk monitor ruangan kantor tanpa mengekspos data pribadi karyawan.
- **Desain UI Monokrom & Responsif:** Mengikuti identitas merek YFI (warna dominan `gray-900`), bersih, modern, dan optimal diakses dari Desktop maupun perangkat mobile (HP).

---

## 🛠️ Tech Stack

- **Frontend:** [React 19](https://react.dev/) + [Vite 8](https://vite.dev/) + [Tailwind CSS v4](https://tailwindcss.com/) + [Lucide React](https://lucide.dev/)
- **Backend:** [Laravel 13](https://laravel.com/) (Mode API) + [Laravel Sanctum](https://laravel.com/docs/sanctum)
- **Database:** [PostgreSQL 16](https://www.postgresql.org/) (driver `pdo_pgsql`)
- **Runtime & Tooling:** PHP 8.3+ (Laragon / Standalone), Node.js v18+, Composer, Concurrently

---

## 📋 Prasyarat Sistem (*Prerequisites*)

Pastikan perangkat Anda sudah terinstal:
1. **PHP:** Versi 8.3 atau 8.4 (aktifkan ekstensi `pdo_pgsql`, `pgsql`, `mbstring`, `openssl`).
2. **Composer:** Versi 2.x
3. **Node.js & npm:** Versi Node 18+ dan npm 9+
4. **PostgreSQL:** Service aktif di port lokal (default project: `5434` atau `5432`).

---

## ⚙️ Langkah Instalasi & Setup Lokal

### 1. Clone Repository
```bash
git clone https://github.com/username/YFI-superAPP.git
cd YFI-superAPP
```

### 2. Salin Konfigurasi Environment
Salin file `.env.example` menjadi `.env`:
```bash
copy .env.example .env
```
Sesuaikan konfigurasi database dan port di file `.env`:
```ini
APP_URL=http://localhost:8001

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5434
DB_DATABASE=yfi-superapp
DB_USERNAME=admin
DB_PASSWORD=root

SEED_PASSWORD=rahasia123
SSO_SECRET_SAFETY=kunci_rahasia_minimal_32_karakter
URL_SECURITY=http://192.168.2.106:3000
SSO_SECRET_SECURITY=kunci_rahasia_lain_minimal_32_karakter
```

### 3. Install Dependensi Backend (PHP)
```bash
composer install
php artisan key:generate
```

### 4. Install Dependensi Frontend (JavaScript)
```bash
npm install
```

### 5. Migrasi dan Seeder Database
Jalankan migrasi tabel dan data awal:
```bash
php artisan migrate --seed
```

---

## 🖥️ Cara Menjalankan Project

Tersedia beberapa cara untuk menjalankan project di lingkungan lokal:

### Cara 1: Menggunakan Script Otomatis (Background)
Jalankan script di terminal tanpa membuka jendela pop-up baru:
* **Menjalankan:**
  ```bash
  .\start.bat
  ```
* **Menghentikan:**
  ```bash
  .\stop.bat
  ```

### Cara 2: Satu Terminal Bersamaan (*Integrated Terminal*)
Jalankan perintah ini di terminal bawaan code editor (VS Code, Antigravity, Cursor):
```bash
npm run dev
```
*Script ini menggunakan `concurrently` untuk memutar backend Laravel (port 8001) dan frontend Vite (port 5174) secara bersamaan dalam satu jendela terminal.*

### Cara 3: Dua Terminal Terpisah
- **Terminal 1 (Backend Laravel):**
  ```bash
  php artisan serve --port=8001
  ```
- **Terminal 2 (Frontend React):**
  ```bash
  npm run dev:frontend
  ```

---

## 🌐 Alamat & Port Layanan

| Komponen | URL Lokal | Keterangan |
|---|---|---|
| **Frontend Portal** | `http://localhost:5174` | Halaman antarmuka Safety |
| **Backend API** | `http://127.0.0.1:8001` | API Laravel (diteruskan via proxy Vite `/api`) |
| **Sistem Safety Patrol** | `http://localhost:5173` | Sistem tujuan uji coba SSO |

---

## 👥 Akun Uji Coba Awal (*Default Seeder*)

Password awal seluruh akun: **`rahasia123`** *(sesuai nilai `SEED_PASSWORD` di `.env`)*.

| Akun / Departemen | Peran (*Role*) | NIK | Hak Akses |
|---|---|---|---|
| **Superadmin** | `superadmin` | `90000` | Kelola akun, reset password, atur izin akses |
| **Admin Office** | `admin` | `90100` | Khusus layar monitor display rekap office |
| **Engineering 1 / 2** | `user` | `90011` / `90012` | Akses card sistem sesuai izin |
| **HRGA 1 / 2** | `user` | `90021` / `90022` | Akses card sistem sesuai izin |
| **Maintenance 1 / 2** | `user` | `90031` / `90032` | Akses card sistem sesuai izin |
| **PPIC 1 / 2** | `user` | `90041` / `90042` | Akses card sistem sesuai izin |
| **Produksi 1 / 2** | `user` | `90051` / `90052` | Akses card sistem sesuai izin |
| **Purchasing 1 / 2** | `user` | `90061` / `90062` | Akses card sistem sesuai izin |
| **Quality 1 / 2** | `user` | `90071` / `90072` | Akses card sistem sesuai izin |
| **Sales & Marketing 1 / 2** | `user` | `90081` / `90082` | Akses card sistem sesuai izin |

---

## 🔐 Arsitektur Tiket SSO

Alur Single Sign-On bekerja secara aman melalui browser redirect tanpa mengirimkan token/secret ke sisi client:

```
[Browser] --- (1) Minta Tiket Sistem X (Bearer Token) ---> [Laravel Safety]
[Browser] <--- (2) Berikan URL: /sso#tiket=<tiket> -------- [Laravel Safety]
[Browser] === (3) Redirect ke Sistem Tujuan ==============>> [Safety Patrol / Sistem Lain]
```

**Format Tiket:**
```
tiket = B . "." . hex( HMAC-SHA256(B, SSO_SECRET_sistem) )
B     = base64url("<nik>|<exp>")  (tanpa padding "=", exp = detik unix UTC)
```
- Tiket ditaruh setelah tanda pagar (`#tiket=...`) agar tidak tersimpan di log server.
- Tiket memiliki batas kedaluwarsa 60 detik dan hanya dapat digunakan 1 kali (*one-time use*).

---

## 🧪 Pengujian (*Automated Tests*)

Jalankan test suite backend:
```bash
php artisan test
```

Build produksi frontend:
```bash
npm run build
```

---

## 📄 Lisensi

Hak Cipta © 2026 **PT Yahata Fastener Indonesia**. Seluruh hak cipta dilindungi undang-undang.
