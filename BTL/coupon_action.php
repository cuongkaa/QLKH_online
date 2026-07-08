<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require 'inc/db.php';
require 'inc/functions.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Vui lòng đăng nhập để sử dụng mã giảm giá.']);
    exit;
}

$code = trim($_POST['code'] ?? '');
$cart_total = (float)($_POST['total'] ?? 0);

if (empty($code)) {
    echo json_encode(['status' => 'error', 'message' => 'Vui lòng nhập mã giảm giá.']);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT * FROM coupons WHERE code = ? AND status = 1 LIMIT 1");
    $stmt->execute([$code]);
    $coupon = $stmt->fetch();

    if (!$coupon) {
        echo json_encode(['status' => 'error', 'message' => 'Mã giảm giá không tồn tại hoặc đã bị vô hiệu hóa.']);
        exit;
    }

    // Kiểm tra hạn sử dụng
    if (!empty($coupon['expiry_date']) && strtotime($coupon['expiry_date']) < time()) {
        echo json_encode(['status' => 'error', 'message' => 'Mã giảm giá đã hết hạn sử dụng.']);
        exit;
    }

    // Kiểm tra giá trị đơn hàng tối thiểu
    if ($cart_total < (float)$coupon['min_order_value']) {
        echo json_encode([
            'status' => 'error', 
            'message' => 'Đơn hàng chưa đạt giá trị tối thiểu ' . number_format($coupon['min_order_value'], 0, ',', '.') . ' VNĐ để sử dụng mã này.'
        ]);
        exit;
    }

    // Tính toán số tiền giảm giá
    $discount = 0;
    if ($coupon['type'] === 'percentage') {
        $discount = $cart_total * ((float)$coupon['value'] / 100);
    } elseif ($coupon['type'] === 'fixed') {
        $discount = (float)$coupon['value'];
    }

    if ($discount > $cart_total) {
        $discount = $cart_total;
    }

    // Lưu mã giảm giá đã áp dụng vào session để xử lý khi checkout thực tế
    $_SESSION['applied_coupon'] = [
        'code' => $coupon['code'],
        'type' => $coupon['type'],
        'value' => (float)$coupon['value'],
        'discount' => $discount
    ];

    echo json_encode([
        'status' => 'success',
        'message' => 'Áp dụng mã giảm giá thành công!',
        'code' => $coupon['code'],
        'discount' => $discount,
        'discount_formatted' => number_format($discount, 0, ',', '.') . ' VNĐ',
        'new_total' => $cart_total - $discount,
        'new_total_formatted' => number_format($cart_total - $discount, 0, ',', '.') . ' VNĐ'
    ]);
    exit;

} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => 'Lỗi hệ thống: ' . $e->getMessage()]);
    exit;
}
