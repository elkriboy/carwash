<?php
/**
 * @file        BaseModel.php
 * @package     CarWash\Models
 * @author      SparkleWash Team
 * @version     2.0.0
 * @description Interface Persistable dan Abstract BaseModel sebagai fondasi OOP
 *
 * Namespace: CarWash\Models  ← namespace kedua dari 2 namespace yang digunakan
 *
 * Kriteria OOP yang diterapkan di file ini:
 *  - Interface       : Persistable (kontrak CRUD dasar)
 *  - Abstract Class  : BaseModel (inheritance)
 *  - Hak Akses       : private, protected, public
 *  - Properties      : typed properties dengan getter
 *  - Pengulangan     : while loop di findAll()
 *  - Percabangan     : if-else di findAll() validasi dir
 */

declare(strict_types=1);

namespace CarWash\Models;

use CarWash\Config\Database;

// ══════════════════════════════════════════════════════════
/**
 * Interface Persistable
 *
 * Mendefinisikan kontrak (interface) yang WAJIB diimplementasikan
 * oleh semua model yang dapat disimpan ke database.
 *
 * @package CarWash\Models
 */
interface Persistable
{
    /**
     * Menyimpan record baru ke database
     *
     * @return bool TRUE jika berhasil
     */
    public function save(): bool;

    /**
     * Menghapus record dari database berdasarkan $id
     *
     * @return bool TRUE jika berhasil
     */
    public function delete(): bool;

    /**
     * Mengonversi properti objek ke dalam bentuk array asosiatif
     *
     * @return array<string, mixed>
     */
    public function toArray(): array;
}

// ══════════════════════════════════════════════════════════
/**
 * Abstract Class BaseModel
 *
 * Kelas dasar abstrak untuk seluruh model data.
 * Mengimplementasikan interface Persistable dan menyediakan
 * operasi database generik yang dapat digunakan ulang (inheritance).
 *
 * Hak akses:
 *  - private   : properti $id (hanya dapat diakses dalam class ini)
 *  - protected : $db, $table (dapat diwarisi subclass)
 *  - public    : metode yang dapat dipanggil dari luar
 *
 * @package CarWash\Models
 */
abstract class BaseModel implements Persistable
{
    /**
     * @var \mysqli Koneksi database — protected agar bisa dipakai subclass
     */
    protected \mysqli $db;

    /**
     * @var string Nama tabel — di-override oleh setiap subclass
     */
    protected string $table = '';

    /**
     * @var int|null ID record aktif — private, diakses melalui getId()
     */
    private ?int $id = null;

    // ── Constructor ───────────────────────────────────────

    /**
     * Menginisialisasi koneksi database dari Singleton
     */
    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    // ── Property Getter ───────────────────────────────────

    /**
     * Mendapatkan nilai ID record (getter untuk private $id)
     *
     * @return int|null
     */
    public function getId(): ?int
    {
        return $this->id;
    }

    /**
     * Menetapkan ID record (setter, akses protected)
     *
     * @param int $id
     * @return void
     */
    protected function setId(int $id): void
    {
        $this->id = $id;
    }

    // ── Generic CRUD (READ) ───────────────────────────────

    /**
     * Mencari satu record berdasarkan ID (Primary Key)
     *
     * @param int $id ID record yang dicari
     * @return array<string,mixed>|null  Array data atau NULL jika tidak ditemukan
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM `{$this->table}` WHERE id = ?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $row    = $result->fetch_assoc();
        $stmt->close();
        // Percabangan: if-else
        return $row ?: null;
    }

    /**
     * Mendapatkan semua record dari tabel
     * Menerapkan pengulangan (while loop) dan percabangan (if-else)
     *
     * @param string $orderBy Nama kolom untuk pengurutan (default: 'id')
     * @param string $dir     Arah pengurutan: 'ASC' atau 'DESC'
     * @return array<int, array<string,mixed>>
     */
    public function findAll(string $orderBy = 'id', string $dir = 'ASC'): array
    {
        $rows = [];

        // Percabangan: validasi arah sort
        if (strtoupper($dir) === 'DESC') {
            $dir = 'DESC';
        } else {
            $dir = 'ASC';
        }

        $result = $this->db->query("SELECT * FROM `{$this->table}` ORDER BY `{$orderBy}` {$dir}");

        // Pengulangan: while loop membaca baris demi baris
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $rows[] = $row;
            }
        }

        return $rows;
    }

    /**
     * Menghitung total record dalam tabel
     *
     * @return int
     */
    public function count(): int
    {
        $result = $this->db->query("SELECT COUNT(*) AS total FROM `{$this->table}`");
        return (int) $result->fetch_assoc()['total'];
    }

    // ── Utility ───────────────────────────────────────────

    /**
     * Men-escape string untuk keamanan query (anti SQL-injection cadangan)
     *
     * @param  string $value Nilai yang akan di-escape
     * @return string
     */
    protected function escape(string $value): string
    {
        return $this->db->real_escape_string($value);
    }
}
