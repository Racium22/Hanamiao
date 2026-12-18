<?php
declare(strict_types=1);

/**
 * FILE: actions/cart_action.php
 * Nhiệm vụ: Xử lý thêm / cập nhật / xóa sản phẩm trong giỏ hàng Session (POST - Redirect - GET).
 */

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../functions/helpers.php';
require_once __DIR__ . '/../functions/business_functions.php';

initSession();

// Hỗ trợ phản hồi kép: trả JSON khi gọi qua AJAX hoặc chuyển hướng PRG khi gửi form thường
$isAjax = (
    (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower((string)$_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
    || ((string)($_POST['ajax'] ?? '') === '1')
);

$respond = static function (bool $ok, string $message, string $redirectTarget) use ($isAjax): void {
    if ($isAjax) {
        header('Content-Type: application/json; charset=UTF-8');
        if (!$ok) {
            http_response_code(400);
        }
        echo json_encode([
            'ok' => $ok,
            'message' => $message,
            'cart_count' => getCartCount(),
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
    setFlash($ok ? 'success' : 'error', $message);
    header('Location: ' . $redirectTarget);
    exit;
};

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php?page=cart');
    exit;
}

$token = $_POST['csrf_token'] ?? null;
if (!verifyCsrfToken(is_string($token) ? $token : null)) {
    $respond(false, 'Phiên biểu mẫu không hợp lệ. Vui lòng thử lại.', '../index.php?page=cart');
}

$action = trim((string)($_POST['action'] ?? ''));
$idSp = filter_input(INPUT_POST, 'id_sp', FILTER_VALIDATE_INT);
$qty = filter_input(INPUT_POST, 'qty', FILTER_VALIDATE_INT);
$redirect = trim((string)($_POST['redirect'] ?? 'cart'));

$allowedRedirects = [
    'cart' => '../index.php?page=cart',
    'checkout' => '../index.php?page=checkout',
    'products' => '../index.php?page=products',
    'flower_types' => '../index.php?page=flower_types',
    'home' => '../index.php?page=home',
];
$redirectUrl = $allowedRedirects[$redirect] ?? '../index.php?page=cart';

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

if ($action === 'clear') {
    $_SESSION['cart'] = [];
    setFlash('success', 'Đã làm trống giỏ hàng.');
    header('Location: ../index.php?page=cart');
    exit;
}

if ($action === 'remove') {
    if ($idSp !== false && $idSp !== null && isset($_SESSION['cart'][$idSp])) {
        unset($_SESSION['cart'][$idSp]);
        setFlash('success', 'Đã xóa sản phẩm khỏi giỏ hàng.');
    }
    header('Location: ../index.php?page=cart');
    exit;
}

if ($idSp === false || $idSp === null || $idSp <= 0) {
    $respond(false, 'Sản phẩm không hợp lệ.', $redirectUrl);
}

try {
    $pdo = getConnection();
    $product = getProductDetailById($pdo, $idSp);

    if ($product === null) {
        $respond(false, 'Sản phẩm không tồn tại hoặc đã ngừng kinh doanh.', $redirectUrl);
    }

    if ($product['GiaBanHienTai'] === null) {
        $respond(false, 'Sản phẩm chưa có giá bán hiệu lực, chưa thể đặt mua.', $redirectUrl);
    }

    $maxPerOrder = 50;
    $todayStock = (int)$product['SoLuongKhaDung'];

    if ($action === 'add') {
        $addQty = ($qty === false || $qty === null || $qty < 1) ? 1 : $qty;
        $currentQty = (int)($_SESSION['cart'][$idSp] ?? 0);
        $newQty = min($maxPerOrder, $currentQty + $addQty);

        $_SESSION['cart'][$idSp] = $newQty;
        $msg = ($newQty > $todayStock)
            ? 'Đã thêm "' . $product['TenSanPham'] . '" vào giỏ hàng (đặt trước giao từ ngày mai).'
            : 'Đã thêm "' . $product['TenSanPham'] . '" vào giỏ hàng.';
        $respond(true, $msg, $redirectUrl);
    } elseif ($action === 'update') {
        if ($qty === false || $qty === null || $qty <= 0) {
            unset($_SESSION['cart'][$idSp]);
            $respond(true, 'Đã xóa "' . $product['TenSanPham'] . '" khỏi giỏ hàng.', $redirectUrl);
        } else {
            $newQty = min($maxPerOrder, $qty);
            $_SESSION['cart'][$idSp] = $newQty;
            $msg = ($newQty > $todayStock)
                ? 'Đã cập nhật số lượng cho "' . $product['TenSanPham'] . '". Với số lượng này, bạn có thể chọn ngày giao từ ngày mai trở đi để tiệm nhập thêm hoa tươi.'
                : 'Đã cập nhật số lượng cho "' . $product['TenSanPham'] . '".';
            $respond(true, $msg, $redirectUrl);
        }
    }
    $respond(false, 'Thao tác giỏ hàng không hợp lệ.', $redirectUrl);
} catch (PDOException $exception) {
    error_log('[Hanamiao Cart Action] ' . $exception->getMessage());
    $respond(false, 'Không thể cập nhật giỏ hàng lúc này. Vui lòng thử lại.', $redirectUrl);
}

