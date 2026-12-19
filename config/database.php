<?php
declare(strict_types=1);

/**
 * FILE: config/database.php
 * Nhiệm vụ: Khởi tạo kết nối MySQL duy nhất cho toàn dự án Hanamiao bằng PDO.
 */

// Thiết lập múi giờ mặc định của PHP sang giờ Việt Nam (UTC+7) cho toàn dự án
date_default_timezone_set('Asia/Ho_Chi_Minh');

/**
 * Khởi tạo và trả về kết nối PDO tới CSDL MySQL (mẫu Singleton trong phạm vi 1 HTTP request).
 */
function getConnection(): PDO
{
    // Lưu kết nối trong biến static để tránh mở nhiều kết nối trùng lặp trong cùng một trang
    static $connection = null;

    if ($connection instanceof PDO) {
        return $connection;
    }

    // Thông số kết nối máy chủ MySQL cục bộ (XAMPP)
    $host = '127.0.0.1';
    $port = '3306';
    $database = 'hanamiao_db';
    $username = 'root';
    $password = '';

    // Chuỗi DSN chỉ định driver MySQL, địa chỉ, tên CSDL và bảng mã utf8mb4 hỗ trợ đầy đủ tiếng Việt
    $dsn = "mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4";

    // Cấu hình an toàn cho PDO: ném Exception khi lỗi SQL, trả mảng kết hợp và dùng Prepared Statement thật
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    // Tạo đối tượng PDO và lưu lại cho các lần gọi kế tiếp
    $connection = new PDO($dsn, $username, $password, $options);
    // Đồng bộ múi giờ phiên kết nối MySQL sang giờ Việt Nam (UTC+7)
    $connection->exec("SET time_zone = '+07:00'");
    return $connection;
}

