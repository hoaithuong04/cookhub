<?php
// ========== 1. SESSION ==========
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ========== 2. CẤU HÌNH DATABASE ==========
$DB_HOST = 'localhost';
$DB_NAME = 'cookhub_db';    // Đổi đúng tên database của bạn
$DB_USER = 'root';       // Tài khoản XAMPP mặc định
$DB_PASS = '';           // Password mặc định XAMPP là rỗng

$dsn = "mysql:host={$DB_HOST};dbname={$DB_NAME};charset=utf8mb4";

try {
    $pdo = new PDO($dsn, $DB_USER, $DB_PASS, [
        PDO::ATTR_ERRMODE              => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE   => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES     => false,
    ]);
} catch (PDOException $e) {
    die('Kết nối database thất bại: ' . $e->getMessage());
}

// ========== 3. HÀM HỖ TRỢ CHUNG ==========

/**
 * Chuyển hướng và thoát luôn.
 */
function redirect(string $url): void
{
    header("Location: {$url}");
    exit;
}

/**
 * Escape HTML để in ra an toàn.
 */
function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

/**
 * Lấy thông tin user đang đăng nhập.
 */
function current_user(): ?array
{
    // Nếu đã lưu sẵn nguyên mảng user trong session:
    if (!empty($_SESSION['user']) && is_array($_SESSION['user'])) {
        return $_SESSION['user'];
    }

    // Nếu chỉ lưu user_id -> lấy lại từ DB
    if (!empty($_SESSION['user_id'])) {
        static $cachedUser = null; // cache trong 1 request

        if ($cachedUser !== null) {
            return $cachedUser;
        }

        global $pdo;
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();

        if ($user) {
            $cachedUser = $user;
            return $cachedUser;
        }
    }

    return null;
}