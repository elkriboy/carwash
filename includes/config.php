<?php
/**
 * @file        config.php
 * @package     CarWash\Config
 * @author      SparkleWash Team
 * @version     2.0.0
 * @description Konfigurasi aplikasi dan koneksi database (Singleton Pattern)
 *
 * Namespace: CarWash\Config  ← namespace pertama dari 2 namespace yang digunakan
 */

declare(strict_types=1);

namespace CarWash\Config;

// ── Konstanta Koneksi Database ─────────────────────────────
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'carwash_db');

// ── Konstanta Aplikasi ─────────────────────────────────────
define('APP_NAME',    'SparkleWash');
define('APP_VERSION', '2.0.0');

// ── Zona Waktu ─────────────────────────────────────────────
date_default_timezone_set('Asia/Jakarta');

// ══════════════════════════════════════════════════════════
/**
 * Class Database
 *
 * Mengelola koneksi tunggal ke MySQL menggunakan Singleton Pattern.
 * Memastikan hanya ada satu koneksi aktif sepanjang siklus request.
 *
 * @package CarWash\Config
 */
class Database
{
    /**
     * @var Database|null Instance tunggal kelas ini (Singleton)
     */
    private static ?Database $instance = null;

    /**
     * @var \mysqli Objek koneksi MySQLi
     */
    private \mysqli $connection;

    // ── Properties (hak akses private) ────────────────────

    /**
     * @var string Host database — private, hanya bisa dibaca lewat getter
     */
    private string $host;

    /**
     * @var string Nama database yang sedang digunakan
     */
    private string $dbName;

    /**
     * Constructor private — mencegah instantiasi langsung (Singleton)
     * Hak akses: private
     */
    private function __construct()
    {
        $this->host   = DB_HOST;
        $this->dbName = DB_NAME;

        $this->connection = new \mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

        if ($this->connection->connect_error) {
            http_response_code(500);
            die(json_encode([
                'success' => false,
                'message' => 'Koneksi database gagal: ' . $this->connection->connect_error,
            ]));
        }

        $this->connection->set_charset('utf8mb4');
    }

    // ── Getter (property access) ───────────────────────────

    /**
     * Mendapatkan nama host database
     *
     * @return string
     */
    public function getHost(): string
    {
        return $this->host;
    }

    /**
     * Mendapatkan nama database aktif
     *
     * @return string
     */
    public function getDbName(): string
    {
        return $this->dbName;
    }

    // ── Singleton Method ───────────────────────────────────

    /**
     * Mendapatkan instance Database (Singleton)
     * Membuat instance baru hanya jika belum ada.
     *
     * @return Database
     */
    public static function getInstance(): Database
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Mendapatkan objek koneksi MySQLi
     *
     * @return \mysqli
     */
    public function getConnection(): \mysqli
    {
        return $this->connection;
    }

    /**
     * Menutup koneksi database
     *
     * @return void
     */
    public function close(): void
    {
        $this->connection->close();
    }

    /**
     * Mencegah kloning objek (bagian dari Singleton)
     */
    private function __clone() {}
}
