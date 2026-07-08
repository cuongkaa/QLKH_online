<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require 'inc/db.php';
require_once 'inc/functions.php';

// Lấy danh sách ID trong giỏ
$cart_ids = $_SESSION['cart'] ?? [];
$courses_in_cart = [];
$total_price = 0;

if (!empty($cart_ids)) {
    $in = str_repeat('?,', count($cart_ids) - 1) . '?';
    $sql = "SELECT * FROM courses WHERE id IN ($in)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(array_values($cart_ids));
    $courses_in_cart = $stmt->fetchAll();

    foreach ($courses_in_cart as $c) {
        $total_price += $c['fee'];
    }
}

require 'inc/header.php';
?>

<link rel="stylesheet" href="css/cart.css">

<div class="container">
    <h1 class="section-title">Giỏ hàng của bạn</h1>

    <?php if (empty($courses_in_cart)): ?>
        <div class="empty-cart">
            <img src="https://cdn-icons-png.flaticon.com/512/11329/11329060.png" alt="Empty Cart">
            <p>Giỏ hàng của bạn đang trống.</p>
            <a href="index.php" class="btn btn-primary">Tìm khóa học ngay</a>
        </div>
    <?php else: ?>
        <form id="cartForm" action="cart_action.php" method="POST">
            <input type="hidden" name="action" value="checkout">
            <div class="cart-container">

                <div class="cart-items">
                    <div class="cart-header">
                        Khóa học (<?php echo count($courses_in_cart); ?>)
                    </div>
                    <?php foreach ($courses_in_cart as $item): ?>
                        <?php
                        $img = !empty($item['image_url']) ? $item['image_url'] : 'https://via.placeholder.com/150';
                        ?>
                        <div class="cart-item">

                            <div class="item-image">
                                <img src="<?php echo h($img); ?>" alt="Ảnh khóa học">
                            </div>
                            <div class="item-details">
                                <h3><?php echo h($item['name']); ?></h3>
                                <p>Thời lượng: <?php echo h($item['duration']); ?></p>
                                <div class="item-price"><?php echo number_format($item['fee'], 0, ',', '.'); ?> VNĐ</div>
                            </div>

                            <div class="item-actions">
                                <input type="checkbox" name="selected_courses[]" value="<?php echo $item['id']; ?>"
                                    class="item-checkbox course-check" data-price="<?php echo $item['fee']; ?>" checked
                                    onclick="updateTotal()">

                                <a href="cart_action.php?action=remove&id=<?php echo $item['id']; ?>" class="btn-remove"
                                    onclick="return confirm('Xóa khóa học này?');">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor"
                                        viewBox="0 0 16 16">
                                        <path
                                            d="M5.5 5.5A.5.5 0 0 1 6 6v6a.5.5 0 0 1-1 0V6a.5.5 0 0 1 .5-.5m2.5 0a.5.5 0 0 1 .5.5v6a.5.5 0 0 1-1 0V6a.5.5 0 0 1 .5-.5m3 .5a.5.5 0 0 0-1 0v6a.5.5 0 0 0 1 0z" />
                                        <path
                                            d="M14.5 3a1 1 0 0 1-1 1H13v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V4h-.5a1 1 0 0 1-1-1V2a1 1 0 0 1 1-1H6a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1h3.5a1 1 0 0 1 1 1zM4.118 4 4 4.059V13a1 1 0 0 0 1 1h6a1 1 0 0 0 1-1V4.059L11.882 4z" />
                                    </svg>
                                    Xóa
                                </a>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="cart-summary">
                    <div class="summary-row">
                        <span>Tạm tính:</span>
                        <span id="subtotal-price"><?php echo number_format($total_price, 0, ',', '.'); ?> VNĐ</span>
                    </div>
                    <div class="summary-row">
                        <span>Giảm giá:</span>
                        <span id="discount-amount">0 VNĐ</span>
                    </div>
                    <div class="summary-row total">
                        <span>Thành tiền:</span>
                        <span id="final-price"><?php echo number_format($total_price, 0, ',', '.'); ?> VNĐ</span>
                    </div>

                    <!-- Coupon Code Section -->
                    <div class="coupon-section" style="margin-top: 1.5rem; margin-bottom: 1.5rem; padding-top: 1.5rem; border-top: 1px solid var(--border-color);">
                        <label style="display: block; margin-bottom: 0.5rem; font-weight: 600; font-size: 0.9rem; color: var(--dark-color);">Mã giảm giá</label>
                        <div style="display: flex; gap: 8px;">
                            <input type="text" id="couponCode" placeholder="Nhập mã..." style="flex: 1; padding: 0.5rem 0.85rem; border-radius: var(--rounded-md); border: 1px solid var(--border-color); background: var(--surface-2); color: var(--dark-color); font-size: 0.9rem; outline: none;">
                            <button type="button" onclick="applyCoupon()" style="background-color: var(--primary-color); color: #fff; border: none; padding: 0.5rem 1rem; border-radius: var(--rounded-md); cursor: pointer; font-weight: 600; font-size: 0.9rem; transition: background 0.2s;">Áp dụng</button>
                        </div>
                        <div id="couponMessage" style="margin-top: 8px; font-size: 0.85rem; display: none;"></div>
                    </div>

                    <button type="button" class="btn-checkout" onclick="openQR()">Thanh toán ngay</button>
                </div>
            </div>
        </form> <?php endif; ?>
</div>

<div class="qr-overlay" id="qrModal">
    <div class="qr-box">
        <div class="qr-header">
            <h3>Quét mã để thanh toán</h3>
            <span class="qr-close" onclick="closeQR()">×</span>
        </div>
        <div class="qr-body">
            <!-- Trạng thái chờ thanh toán -->
            <div id="paymentStatusBox" style="margin-bottom: 15px; padding: 12px; border-radius: var(--rounded-md); background: var(--surface-2); border: 1px solid var(--border-color);">
                <div style="display: flex; align-items: center; justify-content: center; gap: 10px; color: var(--secondary-color); font-size: 0.9rem;">
                    <div class="polling-spinner"></div>
                    <span id="paymentStatusText">Đang chờ xác thực chuyển khoản...</span>
                </div>
                <!-- Giả lập callback cho môi trường Localhost -->
                <button type="button" onclick="simulatePaymentSuccess()" style="margin-top: 10px; background: rgba(34, 197, 94, 0.15); color: var(--success-color); border: 1px solid rgba(34, 197, 94, 0.3); padding: 8px 12px; border-radius: var(--rounded-sm); cursor: pointer; font-size: 0.8rem; font-weight: 600; width: 100%; transition: all 0.2s;">
                    ⚡ Giả lập thanh toán thành công (Localhost)
                </button>
            </div>

            <!-- Trạng thái thành công -->
            <div id="paymentSuccessBox" style="display: none; margin-bottom: 15px; padding: 20px; border-radius: var(--rounded-md); background: rgba(39, 166, 68, 0.1); border: 1px solid rgba(39, 166, 68, 0.2); text-align: center;">
                <div style="width: 48px; height: 48px; border-radius: 50%; background: var(--success-color); display: flex; align-items: center; justify-content: center; margin: 0 auto 10px auto; color: #fff; font-size: 1.5rem; font-weight: bold;">✓</div>
                <h4 style="color: var(--success-color); margin: 0 0 5px 0;">Thanh toán thành công!</h4>
                <p style="color: var(--text-color); font-size: 0.85rem; margin: 0;">Khóa học đã được mở khóa tự động.</p>
            </div>

            <img id="qrImage" src="" alt="Mã QR Thanh Toán" class="qr-image">

            <p class="qr-note">Tổng tiền cần thanh toán:</p>
            <div class="qr-amount" id="qrAmount">0 VNĐ</div>
        </div>
        <div class="qr-footer">
            <button class="btn-qr-cancel" onclick="closeQR()">Hủy</button>
        </div>
    </div>
</div>

<div style="height: 300px;"></div>

<style>
.polling-spinner {
    width: 16px;
    height: 16px;
    border: 2px solid var(--border-color-strong);
    border-top-color: var(--primary-color-hover);
    border-radius: 50%;
    animation: spin 1s linear infinite;
}
@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}
</style>

<script>
    let currentDiscount = 0;
    let currentCouponCode = null;
    let pollInterval = null;

    // Tính lại tiền khi check/uncheck
    function updateTotal() {
        const checkboxes = document.querySelectorAll('.course-check');
        let total = 0;
        let count = 0;

        checkboxes.forEach(cb => {
            if (cb.checked) {
                total += parseInt(cb.getAttribute('data-price'));
                count++;
            }
        });

        // Nếu đã áp dụng coupon thì phải reset để tránh gian lận giá trị tối thiểu
        if (currentCouponCode) {
            resetCoupon();
        }

        document.getElementById('subtotal-price').innerText = total.toLocaleString('vi-VN') + ' VNĐ';
        document.getElementById('final-price').innerText = total.toLocaleString('vi-VN') + ' VNĐ';

        const checkoutBtn = document.querySelector('.btn-checkout');
        if (checkoutBtn) {
            checkoutBtn.disabled = (count === 0);
        }
    }

    // Reset coupon
    function resetCoupon() {
        currentDiscount = 0;
        currentCouponCode = null;
        document.getElementById('couponCode').value = '';
        document.getElementById('couponMessage').style.display = 'none';
        document.getElementById('discount-amount').innerText = '0 VNĐ';
        
        fetch('coupon_action.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'code='
        });
    }

    // Áp dụng coupon qua AJAX
    function applyCoupon() {
        const code = document.getElementById('couponCode').value.trim();
        const subtotalText = document.getElementById('subtotal-price').innerText;
        const subtotal = parseInt(subtotalText.replace(/[^0-9]/g, ''));
        const msgElement = document.getElementById('couponMessage');

        if (!code) {
            msgElement.innerText = 'Vui lòng nhập mã giảm giá.';
            msgElement.style.color = 'var(--danger-color)';
            msgElement.style.display = 'block';
            return;
        }

        fetch('coupon_action.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `code=${encodeURIComponent(code)}&total=${subtotal}`
        })
        .then(res => res.json())
        .then(data => {
            msgElement.style.display = 'block';
            if (data.status === 'success') {
                msgElement.innerText = data.message;
                msgElement.style.color = 'var(--success-color)';
                
                currentDiscount = data.discount;
                currentCouponCode = data.code;
                
                document.getElementById('discount-amount').innerText = data.discount_formatted;
                document.getElementById('final-price').innerText = data.new_total_formatted;
            } else {
                msgElement.innerText = data.message;
                msgElement.style.color = 'var(--danger-color)';
                currentDiscount = 0;
                currentCouponCode = null;
                document.getElementById('discount-amount').innerText = '0 VNĐ';
                document.getElementById('final-price').innerText = subtotal.toLocaleString('vi-VN') + ' VNĐ';
            }
        })
        .catch(err => {
            console.error(err);
            msgElement.innerText = 'Đã xảy ra lỗi khi kiểm tra mã.';
            msgElement.style.color = 'var(--danger-color)';
            msgElement.style.display = 'block';
        });
    }

    // Mở popup QR và submit AJAX Checkout nháp
    function openQR() {
        const form = document.getElementById('cartForm');
        const formData = new FormData(form);
        formData.append('ajax', '1');

        const checkoutBtn = document.querySelector('.btn-checkout');
        checkoutBtn.disabled = true;
        checkoutBtn.innerText = 'Đang xử lý...';

        fetch('cart_action.php', {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            checkoutBtn.disabled = false;
            checkoutBtn.innerText = 'Thanh toán ngay';

            if (data.status === 'success') {
                const finalPriceText = document.getElementById('final-price').innerText;
                const finalPrice = parseInt(finalPriceText.replace(/[^0-9]/g, ''));

                // Cập nhật link VietQR
                const qrUrl = `https://img.vietqr.io/image/MB-123456789-compact2.jpg?amount=${finalPrice}&addInfo=Thanh toan khoa hoc&accountName=ADMIN`;
                document.getElementById('qrImage').src = qrUrl;
                document.getElementById('qrAmount').innerText = finalPrice.toLocaleString('vi-VN') + ' VNĐ';

                // Reset UI modal
                document.getElementById('paymentStatusBox').style.display = 'block';
                document.getElementById('paymentSuccessBox').style.display = 'none';

                document.getElementById('qrModal').classList.add('show');

                // Bắt đầu Polling
                startPaymentPolling();
            } else {
                alert(data.message || 'Có lỗi xảy ra.');
            }
        })
        .catch(err => {
            checkoutBtn.disabled = false;
            checkoutBtn.innerText = 'Thanh toán ngay';
            console.error(err);
            alert('Lỗi kết nối máy chủ.');
        });
    }

    // Hủy đóng modal
    function closeQR() {
        document.getElementById('qrModal').classList.remove('show');
        if (pollInterval) {
            clearInterval(pollInterval);
            pollInterval = null;
        }
    }

    // Polling kiểm tra trạng thái thanh toán tự động
    function startPaymentPolling() {
        if (pollInterval) clearInterval(pollInterval);
        
        pollInterval = setInterval(() => {
            fetch('check_payment.php')
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    clearInterval(pollInterval);
                    pollInterval = null;
                    
                    document.getElementById('paymentStatusBox').style.display = 'none';
                    document.getElementById('paymentSuccessBox').style.display = 'block';
                    
                    setTimeout(() => {
                        window.location.href = 'profile.php?tab=courses#courses';
                    }, 2000);
                }
            })
            .catch(err => console.error('Polling error:', err));
        }, 2000);
    }

    // Giả lập thanh toán thành công
    function simulatePaymentSuccess() {
        fetch('payment_callback.php', { method: 'POST' })
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') {
                console.log('Simulated payment callback successful.');
            } else {
                alert(data.message);
            }
        })
        .catch(err => console.error(err));
    }
</script>
<?php require 'inc/footer.php'; ?>