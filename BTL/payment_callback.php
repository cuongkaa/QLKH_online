<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require 'inc/db.php';

header('Content-Type: application/json');

$reg_ids = $_SESSION['pending_checkouts'] ?? [];

if (empty($reg_ids)) {
    echo json_encode(['status' => 'error', 'message' => 'Không có đơn hàng nào đang chờ xử lý thanh toán.']);
    exit;
}

try {
    // Giả lập cổng thanh toán cập nhật trạng thái Đã xác nhận
    $in = str_repeat('?,', count($reg_ids) - 1) . '?';
    $sql = "UPDATE registrations SET status = 'Đã xác nhận' WHERE id IN ($in)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(array_values($reg_ids));

    echo json_encode(['status' => 'success', 'message' => 'Giả lập thanh toán thành công!']);
    exit;

} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    exit;
}
?>
