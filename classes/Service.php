<?php
/**
 * @file        Service.php
 * @package     CarWash\Models
 * @author      SparkleWash Team
 * @version     2.0.0
 * @description Model Service (CRUD layanan) dan Booking (CRUD pemesanan)
 *
 * Kriteria OOP yang diterapkan:
 *  - Inheritance   : Service extends BaseModel, Booking extends BaseModel
 *  - Interface     : implements Persistable (via BaseModel)
 *  - Polymorphism  : calculatePrice() — perilaku berbeda per tipe kendaraan
 *  - Overloading   : getService() — parameter $activeOnly opsional
 *  - Properties    : typed private properties dengan getter/setter
 *  - Array         : $validCategories, $vehicleTypes, $validStatuses, $multipliers
 *  - Percabangan   : if-else, match, switch di berbagai method
 *  - Pengulangan   : while, foreach, for
 */

declare(strict_types=1);

namespace CarWash\Models;

require_once __DIR__ . '/BaseModel.php';

// ══════════════════════════════════════════════════════════
/**
 * Class Service
 *
 * Mewakili entitas layanan cuci mobil.
 * Mewarisi BaseModel (inheritance).
 *
 * @package CarWash\Models
 */
class Service extends BaseModel
{
    // ── Tabel database ────────────────────────────────────
    protected string $table = 'services';

    // ── Properties (private) ──────────────────────────────

    /** @var string[] Array kategori layanan yang valid */
    private array $validCategories = ['basic', 'premium', 'ultimate'];

    /** @var string Nama layanan */
    private string $name = '';

    /** @var string Deskripsi layanan */
    private string $description = '';

    /** @var float Harga layanan */
    private float $price = 0.0;

    /** @var int Durasi layanan (menit) */
    private int $duration = 30;

    /** @var string Kategori layanan */
    private string $category = 'basic';

    /** @var int Status aktif: 1=aktif, 0=nonaktif */
    private int $isActive = 1;

    // ── Getters & Setters ─────────────────────────────────
    public function getName(): string         { return $this->name; }
    public function setName(string $v): void  { $this->name = trim($v); }

    public function getPrice(): float         { return $this->price; }
    public function setPrice(float $v): void  { $this->price = $v; }

    public function getDuration(): int        { return $this->duration; }
    public function setDuration(int $v): void { $this->duration = $v; }

    public function getCategory(): string           { return $this->category; }
    public function setCategory(string $v): void    { $this->category = $v; }

    public function getIsActive(): int          { return $this->isActive; }
    public function setIsActive(int $v): void   { $this->isActive = $v; }

    // ══════════════════════════════════════════════════════
    // CREATE
    // ══════════════════════════════════════════════════════

    /**
     * Menambahkan layanan baru ke database
     *
     * @param array<string,mixed> $data Data form layanan
     * @return array<string,mixed>
     */
    public function createService(array $data): array
    {
        $v = $this->validateServiceData($data);
        if (!$v['valid']) {
            return ['success' => false, 'message' => $v['message']];
        }

        $name     = trim($data['name']);
        $desc     = trim($data['description'] ?? '');
        $price    = (float) $data['price'];
        $duration = (int)   $data['duration'];
        $category = $data['category'];
        $active   = isset($data['is_active']) ? (int) $data['is_active'] : 1;

        $stmt = $this->db->prepare(
            "INSERT INTO `{$this->table}` (name, description, price, duration, category, is_active)
             VALUES (?, ?, ?, ?, ?, ?)"
        );
        $stmt->bind_param('ssdisi', $name, $desc, $price, $duration, $category, $active);

        if ($stmt->execute()) {
            return ['success' => true, 'message' => 'Layanan berhasil ditambahkan!', 'id' => $this->db->insert_id];
        }
        return ['success' => false, 'message' => 'Gagal menambahkan layanan: ' . $this->db->error];
    }

    // ══════════════════════════════════════════════════════
    // READ
    // ══════════════════════════════════════════════════════

    /**
     * Mengambil semua layanan yang aktif
     * Pengulangan: while loop
     *
     * @return array<int, array<string,mixed>>
     */
    public function getActiveServices(): array
    {
        $rows   = [];
        $result = $this->db->query(
            "SELECT * FROM `{$this->table}` WHERE is_active = 1 ORDER BY price ASC"
        );

        // Pengulangan: while
        while ($row = $result->fetch_assoc()) {
            $rows[] = $row;
        }

        return $rows;
    }

    /**
     * Mengambil layanan dikelompokkan per kategori
     * Pengulangan: foreach + percabangan: array_key_exists
     *
     * @return array<string, array<int, array<string,mixed>>>
     */
    public function getGroupedByCategory(): array
    {
        // Array asosiatif untuk pengelompokan
        $grouped = [
            'basic'   => [],
            'premium' => [],
            'ultimate'=> [],
        ];

        $services = $this->getActiveServices();

        // Pengulangan: foreach
        foreach ($services as $svc) {
            $cat = $svc['category'];
            if (array_key_exists($cat, $grouped)) {
                $grouped[$cat][] = $svc;
            }
        }

        return $grouped;
    }

    /**
     * Mengambil satu layanan berdasarkan ID
     *
     * Overloading: parameter $activeOnly bersifat opsional.
     * Jika TRUE, hanya layanan aktif yang dikembalikan.
     *
     * @param int  $id
     * @param bool $activeOnly Hanya layanan aktif? (default: FALSE) — parameter opsional (overloading)
     * @return array<string,mixed>|null
     */
    public function getService(int $id, bool $activeOnly = false): ?array
    {
        // Percabangan: if
        $sql = "SELECT * FROM `{$this->table}` WHERE id = ?";
        if ($activeOnly) {
            $sql .= " AND is_active = 1";
        }

        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ?: null;
    }

    // ══════════════════════════════════════════════════════
    // UPDATE
    // ══════════════════════════════════════════════════════

    /**
     * Memperbarui data layanan berdasarkan ID
     *
     * @param int                 $id   ID layanan
     * @param array<string,mixed> $data Data baru
     * @return array<string,mixed>
     */
    public function updateService(int $id, array $data): array
    {
        if ($id <= 0) {
            return ['success' => false, 'message' => 'ID layanan tidak valid!'];
        }

        if (!$this->getService($id)) {
            return ['success' => false, 'message' => 'Layanan tidak ditemukan!'];
        }

        $v = $this->validateServiceData($data);
        if (!$v['valid']) {
            return ['success' => false, 'message' => $v['message']];
        }

        $name     = trim($data['name']);
        $desc     = trim($data['description'] ?? '');
        $price    = (float) $data['price'];
        $duration = (int)   $data['duration'];
        $category = $data['category'];
        $active   = isset($data['is_active']) ? (int) $data['is_active'] : 1;

        $stmt = $this->db->prepare(
            "UPDATE `{$this->table}`
             SET name = ?, description = ?, price = ?, duration = ?, category = ?, is_active = ?
             WHERE id = ?"
        );
        $stmt->bind_param('ssdisii', $name, $desc, $price, $duration, $category, $active, $id);

        return $stmt->execute()
            ? ['success' => true,  'message' => 'Layanan berhasil diperbarui!']
            : ['success' => false, 'message' => 'Gagal memperbarui layanan!'];
    }

    // ══════════════════════════════════════════════════════
    // DELETE
    // ══════════════════════════════════════════════════════

    /**
     * Menghapus layanan dari database
     *
     * Logika:
     *  - Jika ada booking aktif: soft delete (is_active = 0)
     *  - Jika tidak ada: hard delete (DELETE)
     *
     * @param int $id
     * @return array<string,mixed>
     */
    public function deleteService(int $id): array
    {
        if ($id <= 0) {
            return ['success' => false, 'message' => 'ID tidak valid!'];
        }

        if (!$this->getService($id)) {
            return ['success' => false, 'message' => 'Layanan tidak ditemukan!'];
        }

        // Cek booking aktif yang masih menggunakan layanan ini
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) AS total
             FROM bookings
             WHERE service_id = ? AND status NOT IN ('cancelled','completed')"
        );
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $activeCount = (int) $stmt->get_result()->fetch_assoc()['total'];
        $stmt->close();

        // Percabangan: if-else (soft vs hard delete)
        if ($activeCount > 0) {
            // Soft delete
            $stmt2 = $this->db->prepare("UPDATE `{$this->table}` SET is_active = 0 WHERE id = ?");
            $stmt2->bind_param('i', $id);
            return $stmt2->execute()
                ? ['success' => true,  'message' => 'Layanan dinonaktifkan karena ada booking aktif.']
                : ['success' => false, 'message' => 'Gagal menonaktifkan layanan!'];
        } else {
            // Hard delete
            $stmt3 = $this->db->prepare("DELETE FROM `{$this->table}` WHERE id = ?");
            $stmt3->bind_param('i', $id);
            return $stmt3->execute()
                ? ['success' => true,  'message' => 'Layanan berhasil dihapus permanen!']
                : ['success' => false, 'message' => 'Gagal menghapus layanan!'];
        }
    }

    // ══════════════════════════════════════════════════════
    // PRIVATE — Validasi
    // ══════════════════════════════════════════════════════

    /**
     * Memvalidasi data formulir layanan
     * Percabangan: if-else berantai
     *
     * @param array<string,mixed> $data
     * @return array{valid: bool, message: string}
     */
    private function validateServiceData(array $data): array
    {
        if (empty($data['name']) || strlen(trim($data['name'])) < 3) {
            return ['valid' => false, 'message' => 'Nama layanan minimal 3 karakter!'];
        } elseif (empty($data['price']) || (float) $data['price'] <= 0) {
            return ['valid' => false, 'message' => 'Harga harus lebih dari 0!'];
        } elseif (empty($data['duration']) || (int) $data['duration'] <= 0) {
            return ['valid' => false, 'message' => 'Durasi harus lebih dari 0 menit!'];
        } elseif (!in_array($data['category'] ?? '', $this->validCategories)) {
            return ['valid' => false, 'message' => 'Kategori tidak valid! Pilih: basic, premium, atau ultimate.'];
        } else {
            return ['valid' => true, 'message' => ''];
        }
    }

    // ══════════════════════════════════════════════════════
    // IMPLEMENTASI Interface Persistable
    // ══════════════════════════════════════════════════════

    /** {@inheritDoc} */
    public function save(): bool
    {
        $stmt = $this->db->prepare(
            "INSERT INTO `{$this->table}` (name, description, price, duration, category, is_active)
             VALUES (?, ?, ?, ?, ?, ?)"
        );
        $stmt->bind_param(
            'ssdisi',
            $this->name, $this->description,
            $this->price, $this->duration,
            $this->category, $this->isActive
        );
        if ($stmt->execute()) {
            $this->setId($this->db->insert_id);
            return true;
        }
        return false;
    }

    /** {@inheritDoc} */
    public function delete(): bool
    {
        if ($this->getId() === null) return false;
        $id   = $this->getId();
        $stmt = $this->db->prepare("DELETE FROM `{$this->table}` WHERE id = ?");
        $stmt->bind_param('i', $id);
        return $stmt->execute();
    }

    /** {@inheritDoc} */
    public function toArray(): array
    {
        return [
            'id'          => $this->getId(),
            'name'        => $this->name,
            'description' => $this->description,
            'price'       => $this->price,
            'duration'    => $this->duration,
            'category'    => $this->category,
            'is_active'   => $this->isActive,
        ];
    }
}


// ══════════════════════════════════════════════════════════
/**
 * Class Booking
 *
 * Mewakili entitas pemesanan layanan cuci mobil.
 * Mewarisi BaseModel (inheritance).
 *
 * Polymorphism diterapkan pada calculatePrice():
 * metode ini berperilaku berbeda tergantung tipe kendaraan
 * yang diberikan sebagai parameter — meniru method overriding.
 *
 * @package CarWash\Models
 */
class Booking extends BaseModel
{
    protected string $table = 'bookings';

    // ── Array konstanta ───────────────────────────────────

    /** @var string[] Tipe kendaraan yang valid */
    private array $vehicleTypes = ['sedan', 'suv', 'mpv', 'truck', 'motorcycle'];

    /** @var string[] Status booking yang valid */
    private array $validStatuses = ['pending', 'confirmed', 'in_progress', 'completed', 'cancelled'];

    /**
     * @var array<string,float> Multiplier harga per tipe kendaraan
     *                          (digunakan untuk polymorphism harga)
     */
    private array $multipliers = [
        'motorcycle' => 0.7,
        'sedan'      => 1.0,
        'mpv'        => 1.2,
        'suv'        => 1.3,
        'truck'      => 1.5,
    ];

    // ══════════════════════════════════════════════════════
    // CREATE
    // ══════════════════════════════════════════════════════

    /**
     * Membuat booking baru
     * Menerapkan percabangan, pengulangan (foreach validasi), dan pemanggilan fungsi
     *
     * @param array<string,mixed> $data
     * @return array<string,mixed>
     */
    public function createBooking(array $data): array
    {
        // Validasi data input
        $v = $this->validateBooking($data);
        if (!$v['valid']) {
            return ['success' => false, 'message' => $v['message']];
        }

        // Cek ketersediaan slot waktu
        if (!$this->isSlotAvailable($data['booking_date'], $data['booking_time'])) {
            return ['success' => false, 'message' => 'Slot waktu sudah penuh! Pilih waktu lain.'];
        }

        // Ambil data layanan
        $svcModel = new Service();
        $service  = $svcModel->getService((int) $data['service_id'], true);
        if (!$service) {
            return ['success' => false, 'message' => 'Layanan tidak ditemukan atau tidak aktif!'];
        }

        // Hitung harga dengan multiplier (Polymorphism)
        $totalPrice  = $this->calculatePrice((float) $service['price'], $data['vehicle_type']);
        $bookingCode = $this->generateBookingCode();
        $notes       = $data['notes'] ?? '';

        $stmt = $this->db->prepare(
            "INSERT INTO bookings
             (booking_code, user_id, service_id, vehicle_plate, vehicle_type,
              booking_date, booking_time, notes, total_price)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->bind_param(
            'siisssssd',
            $bookingCode,
            $data['user_id'],
            $data['service_id'],
            $data['vehicle_plate'],
            $data['vehicle_type'],
            $data['booking_date'],
            $data['booking_time'],
            $notes,
            $totalPrice
        );

        if ($stmt->execute()) {
            return [
                'success'      => true,
                'message'      => 'Booking berhasil dibuat!',
                'booking_code' => $bookingCode,
                'total_price'  => $totalPrice,
            ];
        }

        return ['success' => false, 'message' => 'Gagal membuat booking: ' . $this->db->error];
    }

    // ══════════════════════════════════════════════════════
    // READ
    // ══════════════════════════════════════════════════════

    /**
     * Mengambil riwayat booking milik pelanggan tertentu
     * Pengulangan: while loop
     *
     * @param int $userId
     * @return array<int, array<string,mixed>>
     */
    public function getBookingsByUser(int $userId): array
    {
        $rows = [];
        $stmt = $this->db->prepare(
            "SELECT b.*, s.name AS service_name, s.duration
             FROM bookings b
             JOIN services s ON b.service_id = s.id
             WHERE b.user_id = ?
             ORDER BY b.created_at DESC"
        );
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $result = $stmt->get_result();

        // Pengulangan: while
        while ($row = $result->fetch_assoc()) {
            $rows[] = $row;
        }

        $stmt->close();
        return $rows;
    }

    /**
     * Mengambil semua booking (untuk admin), dengan filter status opsional
     * Percabangan: if-else untuk filter, pengulangan: while
     *
     * @param string $status Filter status (opsional)
     * @return array<int, array<string,mixed>>
     */
    public function getAllBookings(string $status = ''): array
    {
        $rows = [];
        $sql  = "SELECT b.*, s.name AS service_name,
                        u.name AS customer_name, u.phone AS customer_phone
                 FROM bookings b
                 JOIN services s ON b.service_id = s.id
                 JOIN users    u ON b.user_id    = u.id";

        // Percabangan: if
        if (!empty($status) && in_array($status, $this->validStatuses)) {
            $sql .= " WHERE b.status = '" . $this->escape($status) . "'";
        }

        $sql .= " ORDER BY b.booking_date ASC, b.booking_time ASC";

        $result = $this->db->query($sql);

        // Pengulangan: while
        while ($row = $result->fetch_assoc()) {
            $rows[] = $row;
        }

        return $rows;
    }

    /**
     * Mengambil statistik booking untuk dashboard admin
     * Array asosiatif untuk akumulasi data
     *
     * @return array<string,int|float>
     */
    public function getStatistics(): array
    {
        // Array asosiatif untuk menyimpan semua statistik
        $stats = [
            'total'       => 0,
            'pending'     => 0,
            'confirmed'   => 0,
            'in_progress' => 0,
            'completed'   => 0,
            'cancelled'   => 0,
            'revenue'     => 0.0,
        ];

        $result = $this->db->query(
            "SELECT status, COUNT(*) AS cnt, SUM(total_price) AS rev
             FROM bookings
             GROUP BY status"
        );

        // Pengulangan: while
        while ($row = $result->fetch_assoc()) {
            $s = $row['status'];
            if (array_key_exists($s, $stats)) {
                $stats[$s]      = (int) $row['cnt'];
                $stats['total'] += (int) $row['cnt'];
                // Percabangan: if
                if ($s === 'completed') {
                    $stats['revenue'] = (float) $row['rev'];
                }
            }
        }

        return $stats;
    }

    // ══════════════════════════════════════════════════════
    // UPDATE
    // ══════════════════════════════════════════════════════

    /**
     * Memperbarui status booking (admin)
     * Percabangan: if validasi status
     *
     * @param int    $bookingId
     * @param string $status
     * @return bool
     */
    public function updateStatus(int $bookingId, string $status): bool
    {
        // Percabangan: if — validasi status
        if (!in_array($status, $this->validStatuses)) {
            return false;
        }

        $stmt = $this->db->prepare("UPDATE bookings SET status = ? WHERE id = ?");
        $stmt->bind_param('si', $status, $bookingId);
        return $stmt->execute();
    }

    // ══════════════════════════════════════════════════════
    // DELETE
    // ══════════════════════════════════════════════════════

    /**
     * Menghapus booking secara permanen (admin only)
     *
     * @param int $bookingId
     * @return array<string,mixed>
     */
    public function deleteBooking(int $bookingId): array
    {
        if ($bookingId <= 0) {
            return ['success' => false, 'message' => 'ID booking tidak valid!'];
        }

        $stmt = $this->db->prepare("SELECT id FROM bookings WHERE id = ?");
        $stmt->bind_param('i', $bookingId);
        $stmt->execute();

        if (!$stmt->get_result()->fetch_assoc()) {
            return ['success' => false, 'message' => 'Booking tidak ditemukan!'];
        }

        $stmt->close();
        $stmt2 = $this->db->prepare("DELETE FROM bookings WHERE id = ?");
        $stmt2->bind_param('i', $bookingId);

        return $stmt2->execute()
            ? ['success' => true,  'message' => 'Booking berhasil dihapus!']
            : ['success' => false, 'message' => 'Gagal menghapus booking!'];
    }

    // ══════════════════════════════════════════════════════
    // POLYMORPHISM — calculatePrice()
    // ══════════════════════════════════════════════════════

    /**
     * Menghitung harga layanan berdasarkan tipe kendaraan
     *
     * POLYMORPHISM: method ini menunjukkan perilaku polimorfik —
     * hasil yang dikembalikan berbeda-beda bergantung pada nilai
     * $vehicleType yang diterima (sedan, suv, mpv, truck, motorcycle).
     * Setiap tipe memiliki multiplier berbeda yang mengubah harga akhir.
     *
     * @param float  $basePrice   Harga dasar layanan dari tabel services
     * @param string $vehicleType Tipe kendaraan (menentukan multiplier)
     * @return float              Harga final setelah dikalikan multiplier
     */
    public function calculatePrice(float $basePrice, string $vehicleType): float
    {
        // Percabangan: match (PHP 8+) — mirip switch tapi lebih ketat
        $multiplier = match (true) {
            $vehicleType === 'motorcycle' => $this->multipliers['motorcycle'],
            $vehicleType === 'sedan'      => $this->multipliers['sedan'],
            $vehicleType === 'mpv'        => $this->multipliers['mpv'],
            $vehicleType === 'suv'        => $this->multipliers['suv'],
            $vehicleType === 'truck'      => $this->multipliers['truck'],
            default                       => 1.0,
        };

        return round($basePrice * $multiplier, 2);
    }

    /**
     * Mendapatkan label harga untuk setiap tipe kendaraan
     * Pengulangan: for loop iterasi array $vehicleTypes
     *
     * @return array<string, string> Pasangan tipe => label harga
     */
    public function getPriceLabels(float $basePrice): array
    {
        $labels = [];

        // Pengulangan: for loop
        for ($i = 0; $i < count($this->vehicleTypes); $i++) {
            $type         = $this->vehicleTypes[$i];
            $price        = $this->calculatePrice($basePrice, $type);
            $labels[$type] = 'Rp ' . number_format($price, 0, ',', '.');
        }

        return $labels;
    }

    // ══════════════════════════════════════════════════════
    // PRIVATE — Helper
    // ══════════════════════════════════════════════════════

    /**
     * Cek ketersediaan slot waktu (maks 3 booking per slot)
     *
     * @param string $date Format: YYYY-MM-DD
     * @param string $time Format: HH:MM:SS
     * @return bool TRUE jika slot tersedia
     */
    private function isSlotAvailable(string $date, string $time): bool
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) AS c
             FROM bookings
             WHERE booking_date = ? AND booking_time = ? AND status != 'cancelled'"
        );
        $stmt->bind_param('ss', $date, $time);
        $stmt->execute();
        $count = (int) $stmt->get_result()->fetch_assoc()['c'];
        $stmt->close();
        return $count < 3;
    }

    /**
     * Membuat kode booking unik dengan format SW-YYYYMMDD-XXXXX
     *
     * @return string Kode booking unik
     */
    private function generateBookingCode(): string
    {
        return 'SW-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -5));
    }

    /**
     * Memvalidasi data formulir booking
     * Pengulangan: foreach, percabangan: if-else
     *
     * @param array<string,mixed> $data
     * @return array{valid: bool, message: string}
     */
    private function validateBooking(array $data): array
    {
        // Array field yang wajib ada
        $required = ['user_id', 'service_id', 'vehicle_plate', 'vehicle_type', 'booking_date', 'booking_time'];

        // Pengulangan: foreach validasi field wajib
        foreach ($required as $field) {
            if (empty($data[$field])) {
                return ['valid' => false, 'message' => "Field '{$field}' wajib diisi!"];
            }
        }

        // Percabangan: if validasi tipe kendaraan
        if (!in_array($data['vehicle_type'], $this->vehicleTypes)) {
            return ['valid' => false, 'message' => 'Tipe kendaraan tidak valid!'];
        }

        // Percabangan: if validasi tanggal
        if (strtotime($data['booking_date']) < strtotime(date('Y-m-d'))) {
            return ['valid' => false, 'message' => 'Tanggal booking tidak boleh di masa lalu!'];
        }

        return ['valid' => true, 'message' => ''];
    }

    // ══════════════════════════════════════════════════════
    // IMPLEMENTASI Interface Persistable
    // ══════════════════════════════════════════════════════

    /** {@inheritDoc} */
    public function save(): bool   { return false; }

    /** {@inheritDoc} */
    public function delete(): bool { return false; }

    /** {@inheritDoc} */
    public function toArray(): array { return []; }
}
