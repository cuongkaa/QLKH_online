<?php
// Bắt đầu bộ đệm đầu ra để tránh lỗi header/whitespace
ob_start();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require 'inc/db.php';
require 'inc/functions.php';

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Kiểm tra AJAX
$is_ajax = isset($_POST['ajax']) && $_POST['ajax'] == 1;
$action = $_POST['action'] ?? ($_GET['action'] ?? '');

try {
    switch ($action) {
        case 'add':
            // 1. CHẶN ADMIN
            if (isset($_SESSION['admin_id'])) {
                $msg = "Bạn đang là Quản trị viên. Không thể mua hàng.";
                if ($is_ajax)
                    send_json_response('error', $msg);
                else {
                    add_flash_message($msg, 'error');
                    header("Location: index.php");
                }
                exit;
            }

            // 2. KIỂM TRA ĐĂNG NHẬP
            if (!isset($_SESSION['user_id'])) {
                if ($is_ajax)
                    send_json_response('error', 'login_required');
                else {
                    add_flash_message("Vui lòng đăng nhập.", 'error');
                    header("Location: user_login.php");
                }
                exit;
            }

            // 3. KIỂM TRA KHÓA
            $stmt = $pdo->prepare("SELECT status, student_code FROM users WHERE id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $user_data = $stmt->fetch();

            if ($user_data['status'] === 'locked') {
                unset($_SESSION['user_id']);
                $msg = "Tài khoản bị khóa. Liên hệ 19002005.";
                if ($is_ajax)
                    send_json_response('error', $msg);
                else {
                    add_flash_message($msg, 'error');
                    header("Location: user_login.php");
                }
                exit;
            }

            $course_id = (int) ($_POST['course_id'] ?? 0);

            if ($course_id > 0) {
                // 4. KIỂM TRA ĐÃ MUA
                $stmt_check = $pdo->prepare("SELECT id FROM registrations WHERE student_code = ? AND course_id = ?");
                $stmt_check->execute([$user_data['student_code'], $course_id]);

                if ($stmt_check->fetch()) {
                    if ($is_ajax)
                        send_json_response('error', 'Bạn đã sở hữu khóa học này rồi!');
                    else
                        add_flash_message("Bạn đã mua khóa học này rồi.", 'error');
                    exit;
                }

                // Thêm vào giỏ
                if (!in_array($course_id, $_SESSION['cart'])) {
                    $_SESSION['cart'][] = $course_id;
                    if (!$is_ajax)
                        add_flash_message("Đã thêm vào giỏ hàng!", 'success');
                } else {
                    if ($is_ajax)
                        send_json_response('error', 'Khóa học đã có trong giỏ hàng.');
                    else
                        add_flash_message("Khóa học đã có trong giỏ hàng.", 'error');
                    exit;
                }
            }

            // Thành công
            if ($is_ajax) {
                send_json_response('success', '', count($_SESSION['cart']));
            }
            header("Location: cart.php");
            exit;

        // ... (Các case remove, checkout giữ nguyên logic cũ) ...
        case 'remove':
            $course_id = (int) ($_GET['id'] ?? 0);
            if (($key = array_search($course_id, $_SESSION['cart'])) !== false) {
                unset($_SESSION['cart'][$key]);
                add_flash_message("Đã xóa khóa học.", 'success');
            }
            header("Location: cart.php");
            exit;

        case 'checkout':
            if (!isset($_SESSION['user_id'])) {
                if ($is_ajax) {
                    send_json_response('error', 'Vui lòng đăng nhập.');
                } else {
                    header("Location: user_login.php");
                }
                exit;
            }
            if (isset($_SESSION['admin_id'])) {
                if ($is_ajax) {
                    send_json_response('error', 'Quản trị viên không thể thực hiện giao dịch.');
                } else {
                    header("Location: index.php");
                }
                exit;
            }
            $selected_ids = $_POST['selected_courses'] ?? [];
            if (empty($selected_ids)) {
                if ($is_ajax) {
                    send_json_response('error', 'Vui lòng chọn ít nhất 1 khóa học để thanh toán.');
                } else {
                    add_flash_message("Vui lòng chọn ít nhất 1 khóa học để thanh toán.", 'error');
                    header("Location: cart.php");
                }
                exit;
            }
            $stmt_u = $pdo->prepare("SELECT * FROM users WHERE id = ?");
            $stmt_u->execute([$_SESSION['user_id']]);
            $user = $stmt_u->fetch();

            if ($user['status'] === 'locked') {
                unset($_SESSION['user_id']);
                if ($is_ajax) {
                    send_json_response('error', 'Tài khoản của bạn đã bị khóa.');
                } else {
                    header("Location: user_login.php");
                }
                exit;
            }
            if (empty($_SESSION['cart'])) {
                if ($is_ajax) {
                    send_json_response('error', 'Giỏ hàng của bạn đang trống.');
                } else {
                    header("Location: index.php");
                }
                exit;
            }
            if (empty($user['student_code'])) {
                $new_code = '177102' . str_pad(rand(0, 9999), 4, '0', STR_PAD_LEFT);
                $pdo->prepare("UPDATE users SET student_code = ? WHERE id = ?")->execute([$new_code, $user['id']]);
                $user['student_code'] = $new_code;
            }

            // --- TÍNH TOÁN GIẢM GIÁ (COUPON) ---
            $applied_coupon = $_SESSION['applied_coupon'] ?? null;
            $total_original_fee = 0;
            if (!empty($selected_ids)) {
                $in = str_repeat('?,', count($selected_ids) - 1) . '?';
                $stmt_fees = $pdo->prepare("SELECT SUM(fee) FROM courses WHERE id IN ($in)");
                $stmt_fees->execute(array_values($selected_ids));
                $total_original_fee = (float)$stmt_fees->fetchColumn();
            }

            $discount_ratio = 0;
            $coupon_code = null;
            if ($applied_coupon && $total_original_fee > 0) {
                $discount_ratio = $applied_coupon['discount'] / $total_original_fee;
                $coupon_code = $applied_coupon['code'];
            }

            $success_count = 0;
            $new_reg_ids = [];
            foreach ($selected_ids as $c_id) {
                $c_id = (int) $c_id;
                if (in_array($c_id, $_SESSION['cart'])) {
                    $chk = $pdo->prepare("SELECT id FROM registrations WHERE student_code = ? AND course_id = ?");
                    $chk->execute([$user['student_code'], $c_id]);
                    if (!$chk->fetch()) {
                        // Tính học phí thực tế đã thanh toán cho từng khóa sau giảm giá
                        $stmt_c = $pdo->prepare("SELECT fee FROM courses WHERE id = ?");
                        $stmt_c->execute([$c_id]);
                        $c_fee = (float)$stmt_c->fetchColumn();
                        $price_paid = $c_fee - ($c_fee * $discount_ratio);

                        $invoice_code = strtoupper(bin2hex(random_bytes(4)));
                        $sql = "INSERT INTO registrations (course_id, invoice_code, student_code, student_name, student_email, student_phone, status, price_paid, coupon_code) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
                        $stmt = $pdo->prepare($sql);

                        if (
                            $stmt->execute([
                                $c_id,
                                $invoice_code,
                                $user['student_code'],
                                $user['full_name'],
                                $user['email'],
                                $user['phone'],
                                'Đang xử lý',
                                $price_paid,
                                $coupon_code
                            ])
                        ) {
                            $success_count++;
                            $new_reg_ids[] = $pdo->lastInsertId();

                            // Xóa khỏi giỏ hàng sau khi mua thành công
                            $key = array_search($c_id, $_SESSION['cart']);
                            if ($key !== false) {
                                unset($_SESSION['cart'][$key]);
                            }
                        }

                    } else {
                        // Nếu đã mua rồi nhưng vẫn còn trong giỏ -> Xóa khỏi giỏ
                        $key = array_search($c_id, $_SESSION['cart']);
                        if ($key !== false)
                            unset($_SESSION['cart'][$key]);
                    }
                }
            }
            $_SESSION['cart'] = array_values($_SESSION['cart']);
            
            // Lưu ID đơn hàng mới tạo vào session để phục vụ chức năng Polling kiểm tra thanh toán
            $_SESSION['pending_checkouts'] = $new_reg_ids;

            // Xóa coupon đã dùng khỏi session
            unset($_SESSION['applied_coupon']);

            if ($success_count > 0) {
                if ($is_ajax) {
                    send_json_response('success', 'Tạo hóa đơn thành công!', $success_count);
                } else {
                    add_flash_message("Thanh toán thành công $success_count khóa học! Vui lòng chờ duyệt.", 'success');
                    header("Location: profile.php?tab=courses#courses");
                }
            } else {
                if ($is_ajax) {
                    send_json_response('error', 'Không có đơn hàng nào được tạo.');
                } else {
                    add_flash_message("Không có đơn hàng nào được tạo.", 'info');
                    header("Location: cart.php");
                }
            }
            exit;
    }
} catch (Exception $e) {
    if ($is_ajax)
        send_json_response('error', $e->getMessage());
    else {
        add_flash_message("Lỗi: " . $e->getMessage(), 'error');
        header("Location: cart.php");
    }
    exit;
}

// Hàm trả về JSON sạch
function send_json_response($status, $message = '', $count = 0)
{
    // Xóa mọi output trước đó (khoảng trắng, warning...)
    ob_end_clean();
    header('Content-Type: application/json');
    echo json_encode(['status' => $status, 'message' => $message, 'count' => $count]);
    exit;
}
?>