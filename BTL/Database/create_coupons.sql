-- 1. Tạo bảng coupons
CREATE TABLE IF NOT EXISTS `coupons` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `code` varchar(50) NOT NULL UNIQUE,
  `type` enum('percentage', 'fixed') NOT NULL DEFAULT 'percentage',
  `value` decimal(10,2) NOT NULL,
  `min_order_value` decimal(10,2) NOT NULL DEFAULT 0.00,
  `expiry_date` date DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Thêm dữ liệu mẫu cho coupons
INSERT IGNORE INTO `coupons` (`code`, `type`, `value`, `min_order_value`, `expiry_date`, `status`) VALUES
('GIAM10', 'percentage', 10.00, 0.00, '2030-12-31', 1),
('EDU50K', 'fixed', 50000.00, 200000.00, '2030-12-31', 1);

-- 3. Cập nhật mã hóa mật khẩu cho admin (mật khẩu admin123)
UPDATE `admins` SET `password_hash` = '$2y$10$E.qJ4P6b.Qp1i/1a3f.C5uG01M0zS8.J3R.YY.l/dPFU3b9Yg0j8m' WHERE `username` = 'admin';

-- 4. Thêm các cột price_paid và coupon_code vào registrations
ALTER TABLE `registrations` 
ADD COLUMN IF NOT EXISTS `price_paid` decimal(10,2) DEFAULT NULL,
ADD COLUMN IF NOT EXISTS `coupon_code` varchar(50) DEFAULT NULL;
