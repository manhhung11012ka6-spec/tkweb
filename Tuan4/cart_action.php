<?php
if (session_status() == PHP_SESSION_NONE)
    session_start();
include "config.php";

// Helper: sanitize return URL (chỉ cho phép relative URLs)
function safe_return_url($url)
{
    if (empty($url))
        return 'list.php';
    $u = parse_url($url);
    // nếu có host hoặc scheme -> reject
    if (isset($u['host']) || isset($u['scheme']))
        return 'list.php';
    // tránh các chuỗi chứa // (open redirect)
    if (strpos($url, '//') !== false)
        return 'list.php';
    // chỉ giữ path + query + fragment
    $path = $u['path'] ?? '';
    $query = isset($u['query']) ? '?' . $u['query'] : '';
    $frag = isset($u['fragment']) ? '#' . $u['fragment'] : '';
    return $path . $query . $frag ?: 'list.php';
}

// Xử lý GET clear
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action']) && $_GET['action'] === 'clear') {
    unset($_SESSION['cart']);
    $_SESSION['message'] = ['type' => 'success', 'text' => 'Giỏ hàng đã được xóa thành công!'];
    header('Location: cart.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);
    $return_url = safe_return_url($_POST['return_url'] ?? 'list.php');

    if (!isset($_SESSION['cart']))
        $_SESSION['cart'] = [];

    switch ($action) {
        case 'add':
            $qty = max(1, (int) ($_POST['quantity'] ?? 1));
            $success = false;
            $message = 'Thêm sản phẩm thất bại.';

            if ($id > 0 && $qty > 0) {
                $stmt = mysqli_prepare($conn, "SELECT quantity FROM product WHERE id = ?");
                if ($stmt) {
                    mysqli_stmt_bind_param($stmt, 'i', $id);
                    mysqli_stmt_execute($stmt);

                    // hỗ trợ cả hai cách lấy result
                    if (function_exists('mysqli_stmt_get_result')) {
                        $res = mysqli_stmt_get_result($stmt);
                        $product = $res ? mysqli_fetch_assoc($res) : null;
                    } else {
                        mysqli_stmt_bind_result($stmt, $db_qty);
                        $product = null;
                        if (mysqli_stmt_fetch($stmt)) {
                            $product = ['quantity' => $db_qty];
                        }
                    }

                    if ($product) {
                        $current_cart_qty = $_SESSION['cart'][$id] ?? 0;
                        $maxAvailable = (int) $product['quantity'];
                        if ($maxAvailable >= $current_cart_qty + $qty) {
                            $_SESSION['cart'][$id] = $current_cart_qty + $qty;
                            $success = true;
                            $message = 'Đã thêm vào giỏ hàng!';
                        } else {
                            $message = 'Không đủ số lượng trong kho.';
                        }
                    } else {
                        $message = 'Sản phẩm không tồn tại.';
                    }
                    mysqli_stmt_close($stmt);
                } else {
                    $message = 'Lỗi hệ thống.';
                }
            }

            // tổng số lượng trong giỏ (sum quantities)
            $cartCount = array_sum($_SESSION['cart'] ?? []);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => $success,
                'message' => $message,
                'cartCount' => $cartCount,
                'return_url' => $return_url
            ], JSON_UNESCAPED_UNICODE);
            exit;

        case 'reorder':
            $order_id = (int) ($_POST['order_id'] ?? 0);
            if ($order_id <= 0) {
                $_SESSION['message'] = ['type' => 'danger', 'text' => 'Đơn không hợp lệ.'];
                header('Location: cart.php');
                exit;
            }
            // Lấy danh sách sản phẩm từ order_details
            $stmt = mysqli_prepare($conn, "SELECT product_id, quantity FROM order_details WHERE order_id = ?");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, 'i', $order_id);
                mysqli_stmt_execute($stmt);
                $res = mysqli_stmt_get_result($stmt);
                $added = 0;
                $skipped = 0;
                while ($row = mysqli_fetch_assoc($res)) {
                    $pid = (int) $row['product_id'];
                    $qty = max(1, (int) $row['quantity']);
                    // kiểm tra tồn kho
                    $pstmt = mysqli_prepare($conn, "SELECT quantity FROM product WHERE id = ?");
                    $available = 0;
                    if ($pstmt) {
                        mysqli_stmt_bind_param($pstmt, 'i', $pid);
                        mysqli_stmt_execute($pstmt);
                        mysqli_stmt_bind_result($pstmt, $db_qty);
                        if (mysqli_stmt_fetch($pstmt))
                            $available = (int) $db_qty;
                        mysqli_stmt_close($pstmt);
                    }
                    $current = $_SESSION['cart'][$pid] ?? 0;
                    $can_add = max(0, $available - $current);
                    if ($can_add <= 0) {
                        $skipped++;
                        continue;
                    }
                    $to_add = min($qty, $can_add);
                    $_SESSION['cart'][$pid] = $current + $to_add;
                    $added++;
                }
                mysqli_stmt_close($stmt);
                if ($added > 0) {
                    $_SESSION['message'] = ['type' => 'success', 'text' => "Đã thêm $added sản phẩm vào giỏ hàng."];
                } else {
                    $_SESSION['message'] = ['type' => 'warning', 'text' => "Không có sản phẩm nào được thêm (tồn kho không đủ)."];
                }
            } else {
                $_SESSION['message'] = ['type' => 'danger', 'text' => 'Lỗi hệ thống khi lấy đơn.'];
            }
            header('Location: cart.php');
            exit;
            break;

        case 'update':
            $quantities = $_POST['quantities'] ?? [];
            $all_ok = true;
            $err = '';
            foreach ($quantities as $pid => $q) {
                $pid = (int) $pid;
                $q = max(0, (int) $q);
                if (isset($_SESSION['cart'][$pid])) {
                    if ($q > 0) {
                        $stmt = mysqli_prepare($conn, "SELECT quantity FROM product WHERE id = ?");
                        if ($stmt) {
                            mysqli_stmt_bind_param($stmt, 'i', $pid);
                            mysqli_stmt_execute($stmt);
                            if (function_exists('mysqli_stmt_get_result')) {
                                $res = mysqli_stmt_get_result($stmt);
                                $product = $res ? mysqli_fetch_assoc($res) : null;
                            } else {
                                mysqli_stmt_bind_result($stmt, $db_qty);
                                $product = null;
                                if (mysqli_stmt_fetch($stmt))
                                    $product = ['quantity' => $db_qty];
                            }
                            mysqli_stmt_close($stmt);
                            if ($product && $product['quantity'] >= $q) {
                                $_SESSION['cart'][$pid] = $q;
                            } else {
                                $all_ok = false;
                                $err = 'Một số sản phẩm không đủ số lượng tồn kho.';
                            }
                        } else {
                            $all_ok = false;
                            $err = 'Lỗi hệ thống.';
                        }
                    } else {
                        unset($_SESSION['cart'][$pid]);
                    }
                }
            }
            $_SESSION['message'] = $all_ok ? ['type' => 'success', 'text' => 'Giỏ hàng đã được cập nhật!'] : ['type' => 'danger', 'text' => $err];
            header('Location: cart.php');
            exit;

        case 'remove':
            if (isset($_SESSION['cart'][$id]))
                unset($_SESSION['cart'][$id]);
            header('Location: cart.php');
            exit;

        case 'clear':
            unset($_SESSION['cart']);
            header('Location: cart.php');
            exit;
    }
}

// fallback
header('Location: cart.php');
exit;
?>