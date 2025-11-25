<?php
// Nếu người dùng vào trang này, chuyển hướng về order_history và highlight đơn (nếu có)
$order_id = (int) ($_GET['order_id'] ?? 0);
if ($order_id > 0) {
    header("Location: order_history.php?highlight=" . $order_id);
    exit;
} else {
    header("Location: order_history.php");
    exit;
}
?>
<?php include "header.php"; ?>

<div class="container my-5 text-center">
    <div class="card mx-auto" style="max-width: 500px;">
        <div class="card-body p-5">
            <h1 class="text-success">✅</h1>
            <h2 class="card-title">Đặt hàng thành công!</h2>
            <p>Cảm ơn bạn đã mua hàng. Đơn hàng của bạn với mã
                <strong>#<?php echo htmlspecialchars($_GET['order_id'] ?? 'N/A'); ?></strong>
                đã được ghi nhận.
            </p>
            <a href="list.php" class="btn btn-primary mt-3">Tiếp tục mua sắm</a>
        </div>
    </div>
</div>