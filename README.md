# SparkleWash — Sistem Booking Cuci Mobil Online

## 📋 Deskripsi
SparkleWash adalah aplikasi web booking cuci mobil berbasis PHP, Tailwind CSS, dan JavaScript vanilla. Sistem ini memungkinkan pelanggan melakukan pemesanan layanan cuci mobil secara online dan admin mengelola pemesanan.

---

## 🗂️ Struktur Proyek
```
carwash/
├── index.html              # Frontend SPA (Single Page Application)
├── api.php                 # Endpoint API REST (namespace CarWash\API)
├── database.sql            # Schema & data awal database
├── includes/
│   └── config.php          # Konfigurasi database (namespace CarWash\Config)
└── classes/
    ├── BaseModel.php        # Abstract model + Interface (namespace CarWash\Models)
    └── Service.php          # Model Service & Booking
```

---

## ✅ Pemenuhan Kriteria

### a. Sesuai Rancangan
- Use Case: Admin (kelola booking, ubah status) dan Customer (daftar, login, booking, lihat pesanan)
- Data Flow: Frontend → api.php → Model → MySQL

### b. Coding Guidelines
- PHP: PSR-12, DocBlocks lengkap di semua class/method, namespace
- JavaScript: JSDoc, IIFE Module Pattern, camelCase naming

### c. Interface Input & Output
- Form registrasi & login
- Form booking 3-step (layanan → kendaraan → jadwal)
- Tabel admin dengan filter dan update status
- Halaman "Pesanan Saya" dengan status real-time

### d. Tipe Data, Syntax, Percabangan & Pengulangan
- PHP: `string`, `int`, `float`, `array`, `bool`, `?int` (nullable)
- Percabangan: `if-else`, `match()`, `switch` di berbagai method
- Pengulangan: `while`, `foreach`, `for` di loadServices, getAllBookings, dll

### e. Prosedur, Fungsi, Method
- PHP: `formatRupiah()`, `generateBookingCode()`, `validateBooking()`, `calculatePrice()`
- JS: `apiCall()`, `formatRupiah()`, `getStatusBadge()`, `setLoading()`, `goToStep()`

### f. Array
- PHP: `$validStatuses[]`, `$vehicleTypes[]`, `$grouped[]`, `$stats[]`
- JS: `servicesCache[]`, `multipliers{}`, `cards[]`, `labels{}`

### g. Simpan & Baca Data
- Penyimpanan: `INSERT INTO bookings...`, `INSERT INTO users...`
- Pembacaan: `SELECT * FROM bookings JOIN services...`
- Media: MySQL database

### h. OOP: Hak Akses, Properties, Inheritance, Polymorphism, Interface
- **Interface** `Persistable`: mendefinisikan kontrak `save()`, `delete()`, `toArray()`
- **Inheritance**: `User`, `Service`, `Booking` mewarisi `BaseModel`
- **Properties**: getter/setter dengan akses `private` di `User`
- **Polymorphism**: `calculatePrice()` berperilaku beda per tipe kendaraan
- **Overloading**: `getService(int $id, bool $activeOnly = false)` dengan parameter default

### i. Namespace/Package
- `CarWash\Config` — konfigurasi dan database
- `CarWash\Models` — semua model data
- `CarWash\API`  — endpoint REST

### j. External Library
- **Tailwind CSS** (CDN) — framework CSS utility
- **Lucide Icons** (unpkg) — icon set
- **SweetAlert2** (jsdelivr) — dialog/alert interaktif
- **PHP password_hash/verify** — bcrypt dari PHP standard library

### k. Basis Data
- MySQL database `carwash_db`
- Tabel: `users`, `services`, `bookings`
- Relasi: `bookings.user_id → users.id`, `bookings.service_id → services.id`

### l. Dokumentasi
- PHP DocBlocks: `@file`, `@package`, `@param`, `@return`, `@description`
- JavaScript JSDoc: `@namespace`, `@type`, `@param`, `@returns`
- Komentar inline di setiap logika penting

---

## 🚀 Cara Instalasi

### Prasyarat
- PHP 8.0+
- MySQL 5.7+
- Web server (Apache/Nginx) atau `php -S localhost:8000`

### Langkah
1. Copy folder `carwash/` ke direktori web server (htdocs/www)
2. Import database:
   ```sql
   mysql -u root -p < database.sql
   ```
3. Edit kredensial di `includes/config.php` jika diperlukan
4. Buka browser: `http://localhost/carwash`

### Akun Demo
| Role    | Email                    | Password |
|---------|--------------------------|----------|
| Admin   | admin@sparklewash.com    | password |
| Customer| Daftar akun baru        | —        |

---

## 🔧 Fitur
- ✅ Registrasi & Login dengan bcrypt
- ✅ Booking 3-step dengan kalkulasi harga otomatis
- ✅ Kode booking unik (SW-YYYYMMDD-XXXXX)
- ✅ Dashboard admin dengan statistik
- ✅ Update status booking real-time
- ✅ Filter booking per status
- ✅ Validasi slot waktu (maks 3 booking/slot)
- ✅ Harga dinamis berdasarkan tipe kendaraan
