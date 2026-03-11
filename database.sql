-- =============================================================
-- SparkleWash - Database Schema
-- @package    CarWash
-- @version    2.0.0
-- @description Schema lengkap sistem booking cuci mobil
-- =============================================================

CREATE DATABASE IF NOT EXISTS carwash_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE carwash_db;

-- -------------------------------------------------------------
-- Tabel: users
-- Menyimpan data pengguna (admin & customer)
-- -------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id          INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    name        VARCHAR(100)    NOT NULL                    COMMENT 'Nama lengkap pengguna',
    email       VARCHAR(150)    NOT NULL                    COMMENT 'Email unik pengguna',
    phone       VARCHAR(20)     NOT NULL                    COMMENT 'Nomor telepon',
    password    VARCHAR(255)    NOT NULL                    COMMENT 'Password hash bcrypt',
    role        ENUM('admin','customer') NOT NULL DEFAULT 'customer',
    created_at  TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -------------------------------------------------------------
-- Tabel: services
-- Menyimpan paket layanan cuci mobil
-- -------------------------------------------------------------
CREATE TABLE IF NOT EXISTS services (
    id          INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    name        VARCHAR(100)    NOT NULL                    COMMENT 'Nama layanan',
    description TEXT                                        COMMENT 'Deskripsi layanan',
    price       DECIMAL(12,2)   NOT NULL                    COMMENT 'Harga dasar layanan',
    duration    INT UNSIGNED    NOT NULL DEFAULT 30         COMMENT 'Estimasi durasi (menit)',
    category    ENUM('basic','premium','ultimate') NOT NULL DEFAULT 'basic',
    is_active   TINYINT(1)      NOT NULL DEFAULT 1          COMMENT '1=aktif, 0=nonaktif',
    created_at  TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -------------------------------------------------------------
-- Tabel: bookings
-- Menyimpan data pemesanan layanan
-- -------------------------------------------------------------
CREATE TABLE IF NOT EXISTS bookings (
    id              INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    booking_code    VARCHAR(25)     NOT NULL                COMMENT 'Kode booking unik',
    user_id         INT UNSIGNED    NOT NULL,
    service_id      INT UNSIGNED    NOT NULL,
    vehicle_plate   VARCHAR(15)     NOT NULL                COMMENT 'Plat nomor kendaraan',
    vehicle_type    ENUM('sedan','suv','mpv','truck','motorcycle') NOT NULL,
    booking_date    DATE            NOT NULL                COMMENT 'Tanggal layanan',
    booking_time    TIME            NOT NULL                COMMENT 'Jam layanan',
    status          ENUM('pending','confirmed','in_progress','completed','cancelled') NOT NULL DEFAULT 'pending',
    notes           TEXT                                    COMMENT 'Catatan pelanggan',
    total_price     DECIMAL(12,2)   NOT NULL                COMMENT 'Harga setelah multiplier',
    created_at      TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_booking_code (booking_code),
    CONSTRAINT fk_booking_user    FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE CASCADE,
    CONSTRAINT fk_booking_service FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -------------------------------------------------------------
-- Data Awal: Admin
-- Password: password  (bcrypt hash)
-- -------------------------------------------------------------
INSERT INTO users (name, email, phone, password, role) VALUES
('Admin SparkleWash', 'admin@sparklewash.com', '08123456789',
 '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');

-- -------------------------------------------------------------
-- Data Awal: Layanan
-- -------------------------------------------------------------
INSERT INTO services (name, description, price, duration, category) VALUES
('Basic Wash',      'Cuci eksterior standar dengan sabun premium dan pembilasan menyeluruh',                     35000.00,  30,  'basic'),
('Interior Clean',  'Pembersihan interior lengkap: vakum karpet, lap dashboard, dan jok',                       75000.00,  45,  'basic'),
('Premium Wash',    'Cuci eksterior + poles bodi + wax pelindung cat',                                          120000.00, 60,  'premium'),
('Full Detail',     'Layanan lengkap: cuci, poles, interior deep clean, dan coating',                           250000.00, 120, 'premium'),
('Ultimate Package','Paket terlengkap: full detail + engine wash + coating nano ceramic',                        450000.00, 180, 'ultimate'),
('Engine Wash',     'Pembersihan ruang mesin dengan tekanan tinggi dan degreaser khusus',                        85000.00,  45,  'basic');
