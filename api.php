<?php
/**
 * @file        api.php
 * @package     CarWash\API
 * @author      SparkleWash Team
 * @version     2.0.0
 * @description Endpoint REST API — menerima request AJAX dari frontend
 *
 * Routing berdasarkan parameter 'action' di query string / POST body.
 * Seluruh respons dalam format JSON.
 *
 * Namespace yang digunakan (kriteria i — 2+ namespace):
 *  1. CarWash\Config  (Database, config)
 *  2. CarWash\Models  (User, Service, Booking)
 */

declare(strict_types=1);

namespace CarWash\API;

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/classes/BaseModel.php';
require_once __DIR__ . '/classes/User.php';
require_once __DIR__ . '/classes/Service.php';

use CarWash\Config\Database;
use CarWash\Models\User;
use CarWash\Models\Service;
use CarWash\Models\Booking;

// ── Inisialisasi ───────────────────────────────────────────
session_start();
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

// Inisialisasi koneksi (Singleton)
Database::getInstance();

// Ambil action dan method
$action = $_REQUEST['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

// ══════════════════════════════════════════════════════════
// Fungsi Helper
// ══════════════════════════════════════════════════════════

/**
 * Mengirim respons JSON dan menghentikan eksekusi
 *
 * @param array<string,mixed> $data
 * @param int                 $httpCode HTTP status code
 * @return void
 */
function sendJson(array $data, int $httpCode = 200): void
{
    http_response_code($httpCode);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Memeriksa apakah user sudah login (ada sesi aktif)
 *
 * @return bool
 */
function isLoggedIn(): bool
{
    return !empty($_SESSION['user_id']);
}

/**
 * Memeriksa apakah user yang login adalah admin
 *
 * @return bool
 */
function isAdmin(): bool
{
    return isLoggedIn() && $_SESSION['user_role'] === 'admin';
}

/**
 * Memastikan request adalah POST; jika bukan, kirim error 405
 *
 * @return void
 */
function requirePost(): void
{
    global $method;
    if ($method !== 'POST') {
        sendJson(['success' => false, 'message' => 'Method tidak diizinkan.'], 405);
    }
}

// ══════════════════════════════════════════════════════════
// ROUTER — switch berdasarkan action
// Percabangan: switch-case
// ══════════════════════════════════════════════════════════
switch ($action) {

    // ┌────────────────────────────────────────────────────┐
    // │  AUTH                                              │
    // └────────────────────────────────────────────────────┘

    /**
     * POST action=register
     * Mendaftarkan pengguna baru
     */
    case 'register':
        requirePost();
        $user   = new User();
        $result = $user->register($_POST);
        sendJson($result);
        break;

    /**
     * POST action=login
     * Autentikasi pengguna
     */
    case 'login':
        requirePost();
        $user   = new User();
        $result = $user->login(
            (string)($_POST['email']    ?? ''),
            (string)($_POST['password'] ?? '')
        );
        sendJson($result);
        break;

    /**
     * GET/POST action=logout
     * Mengakhiri sesi pengguna
     */
    case 'logout':
        session_destroy();
        sendJson(['success' => true, 'message' => 'Logout berhasil.']);
        break;

    /**
     * GET action=check_session
     * Memeriksa status sesi aktif
     */
    case 'check_session':
        if (isLoggedIn()) {
            sendJson([
                'success'    => true,
                'logged_in'  => true,
                'user'       => [
                    'id'    => (int)    $_SESSION['user_id'],
                    'name'  => (string) $_SESSION['user_name'],
                    'role'  => (string) $_SESSION['user_role'],
                    'email' => (string) $_SESSION['user_email'],
                ],
            ]);
        } else {
            sendJson(['success' => true, 'logged_in' => false]);
        }
        break;

    // ┌────────────────────────────────────────────────────┐
    // │  SERVICES — CRUD (Admin)                           │
    // └────────────────────────────────────────────────────┘

    /**
     * GET action=get_services
     * Mengambil layanan aktif (publik)
     */
    case 'get_services':
        $svc  = new Service();
        $list = $svc->getActiveServices();
        sendJson(['success' => true, 'data' => $list]);
        break;

    /**
     * GET action=get_all_services
     * Mengambil semua layanan termasuk nonaktif (admin only)
     */
    case 'get_all_services':
        if (!isAdmin()) sendJson(['success' => false, 'message' => 'Akses ditolak.'], 403);
        $svc  = new Service();
        $list = $svc->findAll('id', 'ASC');
        sendJson(['success' => true, 'data' => $list]);
        break;

    /**
     * POST action=create_service
     * Menambahkan layanan baru (admin only)
     */
    case 'create_service':
        if (!isAdmin()) sendJson(['success' => false, 'message' => 'Akses ditolak.'], 403);
        requirePost();
        $svc    = new Service();
        $result = $svc->createService($_POST);
        sendJson($result);
        break;

    /**
     * POST action=update_service
     * Memperbarui data layanan (admin only)
     */
    case 'update_service':
        if (!isAdmin()) sendJson(['success' => false, 'message' => 'Akses ditolak.'], 403);
        requirePost();
        $svc    = new Service();
        $result = $svc->updateService((int)($_POST['id'] ?? 0), $_POST);
        sendJson($result);
        break;

    /**
     * POST action=delete_service
     * Menghapus atau menonaktifkan layanan (admin only)
     */
    case 'delete_service':
        if (!isAdmin()) sendJson(['success' => false, 'message' => 'Akses ditolak.'], 403);
        requirePost();
        $svc    = new Service();
        $result = $svc->deleteService((int)($_POST['id'] ?? 0));
        sendJson($result);
        break;

    // ┌────────────────────────────────────────────────────┐
    // │  BOOKINGS — CRUD                                   │
    // └────────────────────────────────────────────────────┘

    /**
     * POST action=create_booking
     * Membuat booking baru (customer/admin)
     */
    case 'create_booking':
        if (!isLoggedIn()) sendJson(['success' => false, 'message' => 'Silakan login terlebih dahulu.'], 401);
        requirePost();
        $data            = $_POST;
        $data['user_id'] = (string) $_SESSION['user_id'];
        $booking         = new Booking();
        $result          = $booking->createBooking($data);
        sendJson($result);
        break;

    /**
     * GET action=get_my_bookings
     * Mengambil riwayat booking milik user yang login
     */
    case 'get_my_bookings':
        if (!isLoggedIn()) sendJson(['success' => false, 'message' => 'Unauthorized.'], 401);
        $booking = new Booking();
        $list    = $booking->getBookingsByUser((int) $_SESSION['user_id']);
        sendJson(['success' => true, 'data' => $list]);
        break;

    /**
     * GET action=get_all_bookings
     * Mengambil semua booking (admin only), dengan filter status opsional
     */
    case 'get_all_bookings':
        if (!isAdmin()) sendJson(['success' => false, 'message' => 'Akses ditolak.'], 403);
        $status  = (string)($_GET['status'] ?? '');
        $booking = new Booking();
        $list    = $booking->getAllBookings($status);
        sendJson(['success' => true, 'data' => $list]);
        break;

    /**
     * POST action=update_booking_status
     * Memperbarui status booking (admin only)
     */
    case 'update_booking_status':
        if (!isAdmin()) sendJson(['success' => false, 'message' => 'Akses ditolak.'], 403);
        requirePost();
        $bookingId = (int)    ($_POST['booking_id'] ?? 0);
        $status    = (string) ($_POST['status']     ?? '');
        $booking   = new Booking();
        $ok        = $booking->updateStatus($bookingId, $status);
        sendJson($ok
            ? ['success' => true,  'message' => 'Status booking berhasil diperbarui!']
            : ['success' => false, 'message' => 'Gagal memperbarui status booking!']
        );
        break;

    /**
     * POST action=delete_booking
     * Menghapus booking secara permanen (admin only)
     */
    case 'delete_booking':
        if (!isAdmin()) sendJson(['success' => false, 'message' => 'Akses ditolak.'], 403);
        requirePost();
        $booking = new Booking();
        $result  = $booking->deleteBooking((int)($_POST['booking_id'] ?? 0));
        sendJson($result);
        break;

    /**
     * GET action=get_statistics
     * Mengambil statistik dashboard admin
     */
    case 'get_statistics':
        if (!isAdmin()) sendJson(['success' => false, 'message' => 'Akses ditolak.'], 403);
        $booking = new Booking();
        $stats   = $booking->getStatistics();
        sendJson(['success' => true, 'data' => $stats]);
        break;

    /**
     * GET action=calculate_price
     * Menghitung estimasi harga (publik — digunakan saat booking)
     */
    case 'calculate_price':
        $svcId      = (int)    ($_GET['service_id']   ?? 0);
        $vehicleType= (string) ($_GET['vehicle_type'] ?? 'sedan');
        $svc        = new Service();
        $service    = $svc->getService($svcId, true);
        if (!$service) sendJson(['success' => false, 'message' => 'Layanan tidak ditemukan!']);
        $booking    = new Booking();
        $price      = $booking->calculatePrice((float) $service['price'], $vehicleType);
        sendJson(['success' => true, 'price' => $price, 'base_price' => $service['price']]);
        break;

    // ┌────────────────────────────────────────────────────┐
    // │  Default — action tidak dikenal                    │
    // └────────────────────────────────────────────────────┘
    default:
        sendJson(['success' => false, 'message' => "Action '{$action}' tidak dikenal."], 404);
}
