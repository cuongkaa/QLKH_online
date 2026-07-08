<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require 'inc/db.php';

header('Content-Type: application/json');

$reg_ids = $_SESSION['pending_checkouts'] ?? [];

if (empty($reg_ids)) {
    echo json_encode(['status' => 'error', 'message' => 'Không tìm thấy thông tin đơn hàng cần kiểm tra.']);
    exit;
}

try {
    // Đếm số đơn hàng chưa được "Đã xác nhận"
    $in = str_repeat('?,', count($reg_ids) - 1) . '?';
    $sql = "SELECT COUNT(*) FROM registrations WHERE id IN ($in) AND status != 'Đã xác nhận'";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(array_values($reg_ids));
    $not_confirmed_count = (int)$stmt->fetchColumn();

    if ($not_confirmed_count === 0) {
        // Tất cả đã được thanh toán
        unset($_SESSION['pending_checkouts']);
        echo json_encode(['status' => 'success', 'message' => 'Thanh toán thành công!']);
    } else {
        echo json_encode(['status' => 'pending', 'message' => 'Đang chờ thanh toán...']);
    }
    exit;

} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    exit;
}
?>
