<?php
/**
 * @file        User.php
 * @package     CarWash\Models
 * @author      SparkleWash Team
 * @version     2.0.0
 * @description Model pengguna dengan autentikasi dan CRUD profil
 *
 * Kriteria OOP yang diterapkan:
 *  - Inheritance   : User extends BaseModel
 *  - Interface     : implements Persistable (via BaseModel)
 *  - Properties    : private dengan getter/setter (enkapsulasi)
 *  - Hak Akses     : private, protected, public
 *  - Overloading   : updateProfile() — parameter opsional $fields
 *  - Percabangan   : if-else di validate*, login, register
 *  - Pengulangan   : foreach di getAllUsers()
 */

declare(strict_types=1);

namespace CarWash\Models;

require_once __DIR__ . '/BaseModel.php';

/**
 * Class User
 *
 * Mewakili entitas pengguna sistem.
 * Mewarisi BaseModel (inheritance) dan mengimplementasikan
 * interface Persistable melalui pewarisan.
 *
 * @package CarWash\Models
 */
class User extends BaseModel
{
    // ── Tabel database ────────────────────────────────────
    protected string $table = 'users';

    // ── Properties (private — enkapsulasi) ────────────────

    /** @var string Nama lengkap pengguna */
    private string $name = '';

    /** @var string Alamat email (unik) */
    private string $email = '';

    /** @var string Nomor telepon */
    private string $phone = '';

    /** @var string Password ter-hash (bcrypt) */
    private string $password = '';

    /** @var string Role: 'admin' atau 'customer' */
    private string $role = 'customer';

    /** @var string[] Daftar role yang valid */
    private array $validRoles = ['admin', 'customer'];

    // ── Getters & Setters ─────────────────────────────────

    /** @return string */
    public function getName(): string  { return $this->name; }

    /**
     * @param string $name Nama minimal 3 karakter
     * @return void
     */
    public function setName(string $name): void
    {
        $this->name = trim($name);
    }

    /** @return string */
    public function getEmail(): string { return $this->email; }

    /**
     * @param string $email Harus berformat email yang valid
     * @return void
     */
    public function setEmail(string $email): void
    {
        $this->email = strtolower(trim($email));
    }

    /** @return string */
    public function getPhone(): string { return $this->phone; }

    /**
     * @param string $phone Hanya angka, 10–13 digit
     * @return void
     */
    public function setPhone(string $phone): void
    {
        $this->phone = trim($phone);
    }

    /** @return string */
    public function getRole(): string  { return $this->role; }

    /**
     * @param string $role Harus 'admin' atau 'customer'
     * @return void
     */
    public function setRole(string $role): void
    {
        // Percabangan: validasi role
        if (in_array($role, $this->validRoles)) {
            $this->role = $role;
        }
    }

    /**
     * Set dan hash password menggunakan bcrypt
     *
     * @param string $plainText Password plain text
     * @return void
     */
    public function setPassword(string $plainText): void
    {
        $this->password = password_hash($plainText, PASSWORD_BCRYPT, ['cost' => 10]);
    }

    // ══════════════════════════════════════════════════════
    // CREATE
    // ══════════════════════════════════════════════════════

    /**
     * Mendaftarkan pengguna baru ke sistem
     * Menerapkan percabangan (if-else) dan pemanggilan prosedur validasi
     *
     * @param array<string,string> $data Data form: name, email, phone, password, confirm_password
     * @return array<string,mixed>       ['success'=>bool, 'message'=>string]
     */
    public function register(array $data): array
    {
        // Validasi input
        $validation = $this->validateRegistration($data);
        if (!$validation['valid']) {
            return ['success' => false, 'message' => $validation['message']];
        }

        // Cek duplikat email
        if ($this->findByEmail($data['email'])) {
            return ['success' => false, 'message' => 'Email sudah terdaftar di sistem!'];
        }

        // Set properti dan simpan
        $this->setName($data['name']);
        $this->setEmail($data['email']);
        $this->setPhone($data['phone']);
        $this->setPassword($data['password']);

        if ($this->save()) {
            return ['success' => true, 'message' => 'Registrasi berhasil! Silakan login.'];
        } else {
            return ['success' => false, 'message' => 'Registrasi gagal, silakan coba lagi.'];
        }
    }

    // ══════════════════════════════════════════════════════
    // READ
    // ══════════════════════════════════════════════════════

    /**
     * Autentikasi pengguna berdasarkan email dan password
     *
     * @param string $email
     * @param string $password Password plain text
     * @return array<string,mixed>
     */
    public function login(string $email, string $password): array
    {
        // Percabangan: cek email
        $user = $this->findByEmail($email);
        if (!$user) {
            return ['success' => false, 'message' => 'Email tidak ditemukan!'];
        }

        // Percabangan: verifikasi password
        if (!password_verify($password, $user['password'])) {
            return ['success' => false, 'message' => 'Password salah!'];
        }

        // Simpan ke sesi PHP
        $_SESSION['user_id']    = $user['id'];
        $_SESSION['user_name']  = $user['name'];
        $_SESSION['user_role']  = $user['role'];
        $_SESSION['user_email'] = $user['email'];

        return ['success' => true, 'message' => 'Login berhasil!', 'role' => $user['role']];
    }

    /**
     * Mencari pengguna berdasarkan alamat email
     *
     * @param string $email
     * @return array<string,mixed>|null
     */
    public function findByEmail(string $email): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM `{$this->table}` WHERE email = ? LIMIT 1");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ?: null;
    }

    /**
     * Mengambil seluruh data pengguna (untuk admin)
     * Menerapkan pengulangan (foreach)
     *
     * @return array<int, array<string,mixed>>
     */
    public function getAllUsers(): array
    {
        $users  = [];
        $result = $this->db->query(
            "SELECT id, name, email, phone, role, created_at
             FROM `{$this->table}`
             ORDER BY created_at DESC"
        );

        // Pengulangan: foreach
        foreach ($result as $row) {
            $users[] = $row;
        }

        return $users;
    }

    // ══════════════════════════════════════════════════════
    // UPDATE — Overloading: parameter opsional $fields
    // ══════════════════════════════════════════════════════

    /**
     * Memperbarui profil pengguna
     *
     * Overloading: parameter $fields opsional.
     * Jika $fields kosong, semua kolom diperbarui.
     * Jika $fields diisi, hanya kolom tersebut yang diperbarui.
     *
     * @param int                  $userId ID pengguna
     * @param array<string,string> $data   Data baru: name, email, phone
     * @param array<string>        $fields Kolom spesifik yang ingin diperbarui (opsional/overloading)
     * @return array<string,mixed>
     */
    public function updateProfile(int $userId, array $data, array $fields = []): array
    {
        $name  = trim($data['name']  ?? '');
        $email = strtolower(trim($data['email'] ?? ''));
        $phone = trim($data['phone'] ?? '');

        // Validasi
        if (strlen($name) < 3) {
            return ['success' => false, 'message' => 'Nama minimal 3 karakter!'];
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'Format email tidak valid!'];
        }
        if (!preg_match('/^[0-9]{10,13}$/', $phone)) {
            return ['success' => false, 'message' => 'Nomor telepon tidak valid (10–13 digit)!'];
        }

        // Cek email duplikat (kecuali milik user sendiri)
        $existing = $this->findByEmail($email);
        if ($existing && (int)$existing['id'] !== $userId) {
            return ['success' => false, 'message' => 'Email sudah digunakan akun lain!'];
        }

        // Overloading: jika $fields spesifik, hanya update kolom tersebut
        if (!empty($fields)) {
            $setClauses = [];
            $types      = '';
            $params     = [];

            // Pengulangan: foreach kolom yang diminta
            foreach ($fields as $field) {
                if ($field === 'name')  { $setClauses[] = 'name = ?';  $types .= 's'; $params[] = $name;  }
                if ($field === 'email') { $setClauses[] = 'email = ?'; $types .= 's'; $params[] = $email; }
                if ($field === 'phone') { $setClauses[] = 'phone = ?'; $types .= 's'; $params[] = $phone; }
            }

            if (empty($setClauses)) {
                return ['success' => false, 'message' => 'Tidak ada field yang valid untuk diperbarui!'];
            }

            $sql      = "UPDATE `{$this->table}` SET " . implode(', ', $setClauses) . " WHERE id = ?";
            $types   .= 'i';
            $params[] = $userId;

            $stmt = $this->db->prepare($sql);
            $stmt->bind_param($types, ...$params);
        } else {
            // Update semua kolom (default)
            $stmt = $this->db->prepare(
                "UPDATE `{$this->table}` SET name = ?, email = ?, phone = ? WHERE id = ?"
            );
            $stmt->bind_param('sssi', $name, $email, $phone, $userId);
        }

        return $stmt->execute()
            ? ['success' => true,  'message' => 'Profil berhasil diperbarui!']
            : ['success' => false, 'message' => 'Gagal memperbarui profil!'];
    }

    /**
     * Mengganti password pengguna
     *
     * @param int    $userId          ID pengguna
     * @param string $oldPassword     Password lama (plain text)
     * @param string $newPassword     Password baru (plain text)
     * @param string $confirmPassword Konfirmasi password baru
     * @return array<string,mixed>
     */
    public function changePassword(int $userId, string $oldPassword, string $newPassword, string $confirmPassword): array
    {
        // Percabangan: validasi semua kondisi
        if (empty($oldPassword) || empty($newPassword)) {
            return ['success' => false, 'message' => 'Semua field password wajib diisi!'];
        }
        if (strlen($newPassword) < 6) {
            return ['success' => false, 'message' => 'Password baru minimal 6 karakter!'];
        }
        if ($newPassword !== $confirmPassword) {
            return ['success' => false, 'message' => 'Konfirmasi password tidak cocok!'];
        }

        $user = $this->findById($userId);
        if (!$user || !password_verify($oldPassword, $user['password'])) {
            return ['success' => false, 'message' => 'Password lama tidak sesuai!'];
        }

        $hashed = password_hash($newPassword, PASSWORD_BCRYPT, ['cost' => 10]);
        $stmt   = $this->db->prepare("UPDATE `{$this->table}` SET password = ? WHERE id = ?");
        $stmt->bind_param('si', $hashed, $userId);

        return $stmt->execute()
            ? ['success' => true,  'message' => 'Password berhasil diubah!']
            : ['success' => false, 'message' => 'Gagal mengubah password!'];
    }

    // ══════════════════════════════════════════════════════
    // DELETE
    // ══════════════════════════════════════════════════════

    /**
     * Menghapus pengguna berdasarkan ID (admin only)
     *
     * @param int $userId
     * @return array<string,mixed>
     */
    public function deleteUser(int $userId): array
    {
        if ($userId <= 0) {
            return ['success' => false, 'message' => 'ID pengguna tidak valid!'];
        }

        $user = $this->findById($userId);
        if (!$user) {
            return ['success' => false, 'message' => 'Pengguna tidak ditemukan!'];
        }

        $stmt = $this->db->prepare("DELETE FROM `{$this->table}` WHERE id = ?");
        $stmt->bind_param('i', $userId);

        return $stmt->execute()
            ? ['success' => true,  'message' => "Pengguna {$user['name']} berhasil dihapus!"]
            : ['success' => false, 'message' => 'Gagal menghapus pengguna!'];
    }

    // ══════════════════════════════════════════════════════
    // PRIVATE — Validasi
    // ══════════════════════════════════════════════════════

    /**
     * Memvalidasi data formulir registrasi
     * Menggunakan percabangan if-else berantai
     *
     * @param array<string,string> $data
     * @return array{valid: bool, message: string}
     */
    private function validateRegistration(array $data): array
    {
        // Percabangan: if-else untuk setiap aturan
        if (empty($data['name']) || strlen(trim($data['name'])) < 3) {
            return ['valid' => false, 'message' => 'Nama minimal 3 karakter!'];
        } elseif (!filter_var($data['email'] ?? '', FILTER_VALIDATE_EMAIL)) {
            return ['valid' => false, 'message' => 'Format email tidak valid!'];
        } elseif (empty($data['phone']) || !preg_match('/^[0-9]{10,13}$/', $data['phone'])) {
            return ['valid' => false, 'message' => 'Nomor telepon tidak valid (10–13 digit)!'];
        } elseif (strlen($data['password'] ?? '') < 6) {
            return ['valid' => false, 'message' => 'Password minimal 6 karakter!'];
        } elseif (($data['password'] ?? '') !== ($data['confirm_password'] ?? '')) {
            return ['valid' => false, 'message' => 'Konfirmasi password tidak cocok!'];
        } else {
            return ['valid' => true, 'message' => ''];
        }
    }

    // ══════════════════════════════════════════════════════
    // IMPLEMENTASI Interface Persistable
    // ══════════════════════════════════════════════════════

    /**
     * Menyimpan record pengguna baru ke database
     * {@inheritDoc}
     *
     * @return bool
     */
    public function save(): bool
    {
        $stmt = $this->db->prepare(
            "INSERT INTO `{$this->table}` (name, email, phone, password, role)
             VALUES (?, ?, ?, ?, ?)"
        );
        $stmt->bind_param('sssss', $this->name, $this->email, $this->phone, $this->password, $this->role);

        if ($stmt->execute()) {
            $this->setId($this->db->insert_id);
            return true;
        }
        return false;
    }

    /**
     * Menghapus record pengguna berdasarkan ID aktif
     * {@inheritDoc}
     *
     * @return bool
     */
    public function delete(): bool
    {
        if ($this->getId() === null) {
            return false;
        }
        $id   = $this->getId();
        $stmt = $this->db->prepare("DELETE FROM `{$this->table}` WHERE id = ?");
        $stmt->bind_param('i', $id);
        return $stmt->execute();
    }

    /**
     * Mengonversi properti User ke array
     * {@inheritDoc}
     *
     * @return array<string,mixed>
     */
    public function toArray(): array
    {
        return [
            'id'    => $this->getId(),
            'name'  => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'role'  => $this->role,
        ];
    }
}
