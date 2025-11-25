<?php
if (session_status() == PHP_SESSION_NONE)
    session_start();
include "config.php";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_SESSION['cart'])) {
    mysqli_begin_transaction($conn);

    try {
        // 1. Lấy thông tin khách hàng
        $sess_username = $_SESSION['username'] ?? null; // <-- lưu username nếu đã đăng nhập
        $sess_user_id = $_SESSION['user_id'] ?? null;
        $sess_email = $_SESSION['email'] ?? null;

        $name = mysqli_real_escape_string($conn, $_POST['customer_name']);
        $phone = mysqli_real_escape_string($conn, $_POST['customer_phone']);
        $address = mysqli_real_escape_string($conn, $_POST['customer_address']);

        // 2. Tính tổng tiền
        $cart = $_SESSION['cart'];
        $product_ids = array_keys($cart);
        $sql = "SELECT * FROM product WHERE id IN (" . implode(',', $product_ids) . ")";
        $result = mysqli_query($conn, $sql);

        $totalAmount = 0;
        $products = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $products[$row['id']] = $row;
            $totalAmount += $row['price'] * $cart[$row['id']];
        }

        // --- NEW: xác định cấu trúc bảng orders và users ---
        $orders_cols = [];
        $cres = mysqli_query($conn, "SHOW COLUMNS FROM `orders`");
        if ($cres) {
            while ($c = mysqli_fetch_assoc($cres))
                $orders_cols[] = $c['Field'];
        }
        $users_cols = [];
        $ures = mysqli_query($conn, "SHOW COLUMNS FROM `users`");
        if ($ures) {
            while ($u = mysqli_fetch_assoc($ures))
                $users_cols[] = $u['Field'];
        }
        $users_has_email = in_array('email', $users_cols);
        // nếu cần user_id nhưng session không có, cố gắng lấy từ users theo username
        if (in_array('user_id', $orders_cols) && !$sess_user_id && $sess_username) {
            if ($users_has_email) {
                $ust = mysqli_prepare($conn, "SELECT id, email FROM users WHERE username = ? LIMIT 1");
                if ($ust) {
                    mysqli_stmt_bind_param($ust, "s", $sess_username);
                    mysqli_stmt_execute($ust);
                    mysqli_stmt_bind_result($ust, $uid, $uemail);
                    if (mysqli_stmt_fetch($ust)) {
                        $sess_user_id = $uid;
                        if (!$sess_email && $uemail)
                            $sess_email = $uemail;
                    }
                    mysqli_stmt_close($ust);
                }
            } else {
                $ust = mysqli_prepare($conn, "SELECT id FROM users WHERE username = ? LIMIT 1");
                if ($ust) {
                    mysqli_stmt_bind_param($ust, "s", $sess_username);
                    mysqli_stmt_execute($ust);
                    mysqli_stmt_bind_result($ust, $uid);
                    if (mysqli_stmt_fetch($ust))
                        $sess_user_id = $uid;
                    mysqli_stmt_close($ust);
                }
            }
        }
        // nếu cần email và session không có, cố gắng lấy từ users
        if ((in_array('customer_email', $orders_cols) || in_array('email', $orders_cols)) && !$sess_email && $sess_username && $users_has_email) {
            $ust = mysqli_prepare($conn, "SELECT email FROM users WHERE username = ? LIMIT 1");
            if ($ust) {
                mysqli_stmt_bind_param($ust, "s", $sess_username);
                mysqli_stmt_execute($ust);
                mysqli_stmt_bind_result($ust, $uemail);
                if (mysqli_stmt_fetch($ust))
                    $sess_email = $uemail;
                mysqli_stmt_close($ust);
            }
        }
        // --- END NEW ---

        // 3. Tạo đơn hàng trong bảng `orders` (dùng prepared statement) - dynamic columns
        $cols = [];
        $placeholders = [];
        $values = [];
        $types = '';

        // ưu tiên lưu user_id nếu có cột và giá trị
        if (in_array('user_id', $orders_cols) && $sess_user_id) {
            $cols[] = 'user_id';
            $placeholders[] = '?';
            $values[] = $sess_user_id;
            $types .= 'i';
        } elseif (in_array('username', $orders_cols) && $sess_username) {
            // nếu không có user_id nhưng có username cột
            $cols[] = 'username';
            $placeholders[] = '?';
            $values[] = $sess_username;
            $types .= 's';
        }

        // nếu có cột customer_email hoặc email và có giá trị email
        if (in_array('customer_email', $orders_cols) && $sess_email) {
            $cols[] = 'customer_email';
            $placeholders[] = '?';
            $values[] = $sess_email;
            $types .= 's';
        } elseif (in_array('email', $orders_cols) && $sess_email) {
            $cols[] = 'email';
            $placeholders[] = '?';
            $values[] = $sess_email;
            $types .= 's';
        }

        // Chỉ thêm các trường customer_* nếu cột tồn tại trong bảng orders
        if (in_array('customer_name', $orders_cols)) {
            $cols[] = 'customer_name';
            $placeholders[] = '?';
            $values[] = $name;
            $types .= 's';
        }
        if (in_array('customer_phone', $orders_cols)) {
            $cols[] = 'customer_phone';
            $placeholders[] = '?';
            $values[] = $phone;
            $types .= 's';
        }
        if (in_array('customer_address', $orders_cols)) {
            $cols[] = 'customer_address';
            $placeholders[] = '?';
            $values[] = $address;
            $types .= 's';
        }

        // tìm cột tổng tiền hợp lệ trong orders
        $total_candidates = ['total_amount', 'total', 'amount'];
        $total_col = null;
        foreach ($total_candidates as $tc) {
            if (in_array($tc, $orders_cols)) {
                $total_col = $tc;
                break;
            }
        }
        // Nếu có cột tổng tiền thì thêm vào insert, nếu không -> sẽ tạo order trước rồi cập nhật sau
        $will_update_total_after = false;
        if ($total_col) {
            $cols[] = $total_col;
            $placeholders[] = '?';
            $values[] = $totalAmount;
            $types .= 'd';
        } else {
            // không có cột tổng trong orders, đánh dấu để cập nhật sau (nếu bảng sau được thay đổi)
            $will_update_total_after = true;
        }

        // nếu không có cột nào để insert (rất hiếm), dùng DEFAULT VALUES
        $use_default_values = empty($cols);

        // build sql
        if ($use_default_values) {
            // Insert with default values (MySQL cho phép INSERT INTO orders () VALUES (); nếu bảng không có NOT NULL without default -> nếu lỗi sẽ bị catch)
            if (!mysqli_query($conn, "INSERT INTO orders () VALUES ()")) {
                throw new Exception("Insert order (default) failed: " . mysqli_error($conn));
            }
            $order_id = mysqli_insert_id($conn);
        } else {
            $sqlCols = implode(',', $cols);
            $sqlPlace = implode(',', $placeholders);
            $insertSql = "INSERT INTO orders ($sqlCols) VALUES ($sqlPlace)";
            $stmtOrder = mysqli_prepare($conn, $insertSql);
            if (!$stmtOrder)
                throw new Exception("Prepare order failed: " . mysqli_error($conn));
            // bind params dynamically
            if ($types !== '') {
                $bind_params = [];
                $bind_params[] = $types;
                foreach ($values as $k => $v)
                    $bind_params[] = &$values[$k];
                call_user_func_array('mysqli_stmt_bind_param', array_merge([$stmtOrder], $bind_params));
            }
            if (!mysqli_stmt_execute($stmtOrder))
                throw new Exception("Insert order failed: " . mysqli_stmt_error($stmtOrder));
            $order_id = mysqli_insert_id($conn);
            mysqli_stmt_close($stmtOrder);
        }

        // Nếu ban đầu không có cột tổng nhưng sau khi insert muốn lưu tổng (ví dụ admin đã thêm cột), thử cập nhật
        if ($will_update_total_after && !$use_default_values) {
            // kiểm tra lại có cột tổng bây giờ không
            $cres2 = mysqli_query($conn, "SHOW COLUMNS FROM `orders`");
            $cols_now = [];
            if ($cres2) {
                while ($cc = mysqli_fetch_assoc($cres2))
                    $cols_now[] = $cc['Field'];
            }
            foreach ($total_candidates as $tc) {
                if (in_array($tc, $cols_now)) {
                    $total_col = $tc;
                    break;
                }
            }
            if ($total_col) {
                $upd = mysqli_prepare($conn, "UPDATE orders SET {$total_col} = ? WHERE id = ?");
                if ($upd) {
                    mysqli_stmt_bind_param($upd, "di", $totalAmount, $order_id);
                    mysqli_stmt_execute($upd);
                    mysqli_stmt_close($upd);
                }
            }
        } elseif ($will_update_total_after && $use_default_values) {
            // nếu insert bằng DEFAULT VALUES, thử cập nhật tổng nếu cột xuất hiện
            $cres2 = mysqli_query($conn, "SHOW COLUMNS FROM `orders`");
            $cols_now = [];
            if ($cres2) {
                while ($cc = mysqli_fetch_assoc($cres2))
                    $cols_now[] = $cc['Field'];
            }
            foreach ($total_candidates as $tc) {
                if (in_array($tc, $cols_now)) {
                    $total_col = $tc;
                    break;
                }
            }
            if ($total_col) {
                mysqli_query($conn, "UPDATE orders SET {$total_col} = " . ((float) $totalAmount) . " WHERE id = " . (int) $order_id);
            }
        }

        // 4. Thêm chi tiết đơn hàng vào `order_details` và cập nhật số lượng sản phẩm
        // Xác định tên cột lưu giá trong order_details
        $od_cols = [];
        $odres = mysqli_query($conn, "SHOW COLUMNS FROM `order_details`");
        if ($odres) {
            while ($c = mysqli_fetch_assoc($odres))
                $od_cols[] = $c['Field'];
        }
        $price_candidates = ['price_at_purchase', 'price', 'unit_price', 'price_at_order', 'price_per_unit'];
        $price_col = null;
        foreach ($price_candidates as $pc) {
            if (in_array($pc, $od_cols)) {
                $price_col = $pc;
                break;
            }
        }
        // Nếu không tìm được, dùng 'price' như fallback (MySQL có thể lỗi nếu cột không tồn tại; nhưng đây là fallback)
        if (!$price_col)
            $price_col = 'price';

        // chuẩn bị INSERT động
        $stmtDetail = mysqli_prepare($conn, "INSERT INTO order_details (order_id, product_id, quantity, {$price_col}) VALUES (?, ?, ?, ?)");
        if (!$stmtDetail)
            throw new Exception("Prepare detail failed: " . mysqli_error($conn));

        foreach ($products as $product) {
            $product_id = $product['id'];
            $quantity = $cart[$product_id];
            $price = $product['price'];

            // Thêm chi tiết (bind as double for price)
            mysqli_stmt_bind_param($stmtDetail, "iiid", $order_id, $product_id, $quantity, $price);
            if (!mysqli_stmt_execute($stmtDetail))
                throw new Exception("Insert detail failed: " . mysqli_stmt_error($stmtDetail));

            // Cập nhật số lượng
            $sql_update_qty = "UPDATE product SET quantity = quantity - $quantity WHERE id = $product_id";
            if (!mysqli_query($conn, $sql_update_qty)) {
                throw new Exception("Không thể cập nhật số lượng sản phẩm: " . mysqli_error($conn));
            }
        }
        mysqli_stmt_close($stmtDetail);

        // 5. Commit transaction và xóa giỏ hàng
        mysqli_commit($conn);
        unset($_SESSION['cart']);

        // Chuyển hướng đến trang lịch sử đơn và highlight đơn mới
        header("Location: order_history.php?highlight=" . $order_id);
        exit;

    } catch (Exception $e) {
        mysqli_rollback($conn);
        echo "Đặt hàng thất bại: " . $e->getMessage();
    }
} else {
    header("Location: cart.php");
    exit;
}
?>