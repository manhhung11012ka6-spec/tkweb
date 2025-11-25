<?php
include "config.php";

$product_id = 0;
$isAjax = (
    !empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
    strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest'
) || (strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false);

$response = ['success' => false, 'message' => 'Yêu cầu không hợp lệ'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $product_id = (int) ($_POST['product_id'] ?? 0);
    $user_name = trim($_POST['user_name'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $rating = (int) ($_POST['rating'] ?? 5);
    if ($rating < 1)
        $rating = 1;
    if ($rating > 5)
        $rating = 5;

    if ($product_id <= 0 || $user_name === '' || $content === '') {
        $response['message'] = 'Vui lòng điền đủ thông tin.';
    } else {
        $sql = "INSERT INTO comments (product_id, user_name, content, rating) VALUES (?, ?, ?, ?)";
        $stmt = mysqli_prepare($conn, $sql);
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "issi", $product_id, $user_name, $content, $rating);
            if (mysqli_stmt_execute($stmt)) {
                $insert_id = mysqli_insert_id($conn);
                // Lấy lại comment vừa thêm để trả về
                $res = mysqli_query($conn, "SELECT id, product_id, user_name, content, rating, created_at FROM comments WHERE id = " . (int) $insert_id);
                $newComment = mysqli_fetch_assoc($res);

                $response['success'] = true;
                $response['message'] = 'Thêm bình luận thành công.';
                $response['comment'] = $newComment;

                mysqli_stmt_close($stmt);
            } else {
                $response['message'] = 'Lỗi khi lưu bình luận.';
                mysqli_stmt_close($stmt);
            }
        } else {
            $response['message'] = 'Lỗi hệ thống.';
        }
    }
}

// Nếu là AJAX trả JSON, ngược lại redirect về detail
if ($isAjax) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($response, JSON_UNESCAPED_UNICODE);
    exit;
} else {
    // redirect về trang chi tiết
    header("Location: detail.php?id=" . ($product_id ?? 0) . "#comments");
    exit;
}