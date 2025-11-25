<?php
$conn = mysqli_connect("localhost", "root", "", "tuan3");
if (!$conn) {
  die("Kết nối thất bại: " . mysqli_connect_error());
}

// --- NEW: tự động tạo tài khoản admin mặc định nếu chưa có ---
// Thay đổi $DEFAULT_ADMIN_PASS ngay sau khi chạy lần đầu, sau đó nên xóa/ẩn đoạn này.
$DEFAULT_ADMIN_USER = 'admin';
$DEFAULT_ADMIN_PASS = 'admin';
$DEFAULT_ADMIN_EMAIL = 'admin@example.com';

// Kiểm tra bảng users có tồn tại không
$tbl = mysqli_query($conn, "SHOW TABLES LIKE 'users'");
if ($tbl && mysqli_num_rows($tbl) > 0) {
  // lấy cột của users
  $users_cols = [];
  $uc = mysqli_query($conn, "SHOW COLUMNS FROM `users`");
  if ($uc) {
    while ($r = mysqli_fetch_assoc($uc))
      $users_cols[] = $r['Field'];
  }
  $has_email = in_array('email', $users_cols);
  $has_role = in_array('role', $users_cols);

  // kiểm tra admin user theo username
  $safeUser = mysqli_real_escape_string($conn, $DEFAULT_ADMIN_USER);
  $res = mysqli_query($conn, "SELECT id" . ($has_role ? ", role" : "") . " FROM users WHERE username = '{$safeUser}' LIMIT 1");
  $exists = $res ? mysqli_fetch_assoc($res) : null;

  if ($exists) {
    // nếu user tồn tại và có cột role nhưng không phải admin -> cập nhật
    if ($has_role && isset($exists['role']) && $exists['role'] !== 'admin') {
      $uid = (int) $exists['id'];
      mysqli_query($conn, "UPDATE users SET role = 'admin' WHERE id = $uid");
    }
  } else {
    // tạo admin mới (dùng prepared statement)
    $hash = password_hash($DEFAULT_ADMIN_PASS, PASSWORD_DEFAULT);
    $cols = ['username', 'password'];
    $placeholders = ['?', '?'];
    $types = 'ss';
    $values = [$DEFAULT_ADMIN_USER, $hash];

    if ($has_email) {
      $cols[] = 'email';
      $placeholders[] = '?';
      $types .= 's';
      $values[] = $DEFAULT_ADMIN_EMAIL;
    }
    if ($has_role) {
      $cols[] = 'role';
      $placeholders[] = '?';
      $types .= 's';
      $values[] = 'admin';
    }

    $sql = "INSERT INTO users (" . implode(',', $cols) . ") VALUES (" . implode(',', $placeholders) . ")";
    $stmt = mysqli_prepare($conn, $sql);
    if ($stmt) {
      // bind params dynamically
      $refs = [];
      $refs[] = &$types;
      foreach ($values as $i => $v)
        $refs[] = &$values[$i];
      call_user_func_array('mysqli_stmt_bind_param', array_merge([$stmt], $refs));
      mysqli_stmt_execute($stmt);
      mysqli_stmt_close($stmt);
      // bạn có thể kiểm tra mysqli_affected_rows nếu cần
      error_log("Admin user ensured: {$DEFAULT_ADMIN_USER}");
    } else {
      // nếu prepare thất bại, log để debug
      error_log("Prepare failed creating admin: " . mysqli_error($conn));
    }
  }
}
// --- END NEW ---




/*
FULL SQL ADMIN SETUP (chạy 1 lần trên database của bạn)
Sao lưu DB trước khi chạy. Nếu dùng phpMyAdmin, paste vào SQL và chạy.

-- 1) Thiết lập bảng users
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(100) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `email` VARCHAR(255) DEFAULT NULL,
  `role` ENUM('admin','user') NOT NULL DEFAULT 'user',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2) Bảng product
CREATE TABLE IF NOT EXISTS `product` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(255) NOT NULL,
  `price` DECIMAL(12,2) NOT NULL DEFAULT 0,
  `description` TEXT,
  `image` VARCHAR(255) DEFAULT NULL,
  `quantity` INT NOT NULL DEFAULT 0,
  `idCategory` INT NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (`name`),
  INDEX (`idCategory`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3) Bảng orders
CREATE TABLE IF NOT EXISTS `orders` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `customer_name` VARCHAR(255) DEFAULT NULL,
  `customer_email` VARCHAR(255) DEFAULT NULL,
  `customer_phone` VARCHAR(50) DEFAULT NULL,
  `customer_address` TEXT,
  `total_amount` DECIMAL(12,2) NOT NULL DEFAULT 0,
  `status` VARCHAR(50) NOT NULL DEFAULT 'pending',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (`user_id`),
  INDEX (`created_at`),
  CONSTRAINT `fk_orders_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4) Bảng order_details
CREATE TABLE IF NOT EXISTS `order_details` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `order_id` INT UNSIGNED NOT NULL,
  `product_id` INT UNSIGNED DEFAULT NULL,
  `quantity` INT NOT NULL DEFAULT 1,
  `price_at_purchase` DECIMAL(12,2) NOT NULL DEFAULT 0,
  INDEX (`order_id`),
  INDEX (`product_id`),
  CONSTRAINT `fk_od_order` FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_od_product` FOREIGN KEY (`product_id`) REFERENCES `product`(`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5) Bảng comments (đánh giá)
CREATE TABLE IF NOT EXISTS `comments` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `product_id` INT UNSIGNED NOT NULL,
  `user_name` VARCHAR(150) NOT NULL,
  `content` TEXT NOT NULL,
  `rating` TINYINT UNSIGNED NOT NULL DEFAULT 5,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (`product_id`),
  CONSTRAINT `fk_comments_product` FOREIGN KEY (`product_id`) REFERENCES `product`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6) Tùy chọn: tạo admin mặc định
-- Thay '<BCRYPT_HASH>' bằng giá trị password_hash('your_password', PASSWORD_DEFAULT) sinh ra từ PHP.
-- Ví dụ thực hiện trong PHP:
--   echo password_hash('admin123', PASSWORD_DEFAULT);
INSERT INTO `users` (`username`,`password`,`email`,`role`) VALUES
  ('admin','<BCRYPT_HASH>','admin@example.com','admin')
ON DUPLICATE KEY UPDATE role=VALUES(role);

-- 7) Ví dụ thêm vài product (tuỳ chọn)
INSERT INTO `product` (`name`,`price`,`description`,`image`,`quantity`,`idCategory`) VALUES
  ('Smartphone A', 4990000.00, 'Điện thoại mẫu A', 'phone_a.jpg', 10, 1),
  ('Laptop B', 15990000.00, 'Laptop mẫu B', 'laptop_b.jpg', 5, 2);

-- 8) Tối ưu: tạo view cho thống kê (ví dụ top bán chạy)
CREATE OR REPLACE VIEW `v_top_products` AS
SELECT p.id, p.name, p.image, SUM(od.quantity) AS sold_qty, SUM(od.quantity * od.price_at_purchase) AS revenue
FROM order_details od
LEFT JOIN product p ON p.id = od.product_id
GROUP BY p.id, p.name, p.image;

-- Lưu ý khi chạy:
-- - Nếu bảng hiện có khác cấu trúc, cân nhắc ALTER TABLE thay vì tạo lại.
-- - Thay <BCRYPT_HASH> bằng hash thực bằng PHP (khuyến nghị).
-- - Đảm bảo engine InnoDB nếu muốn FK làm việc.
-- - Sao lưu database trước khi chạy các ALTER/INSERT lớn.
*/
?>