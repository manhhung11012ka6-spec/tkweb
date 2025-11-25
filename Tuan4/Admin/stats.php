<?php
include "../config.php";
session_start();
if (!isset($_SESSION['username']) || $_SESSION['username'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}
include "../header.php";

// xác định cột giá trong order_details (nếu có)
$od_cols = [];
$od_res = mysqli_query($conn, "SHOW COLUMNS FROM `order_details`");
if ($od_res) {
    while ($oc = mysqli_fetch_assoc($od_res))
        $od_cols[] = $oc['Field'];
}
$price_candidates = ['price_at_purchase', 'price', 'unit_price', 'price_at_order', 'price_per_unit'];
$price_col = null;
foreach ($price_candidates as $pc) {
    if (in_array($pc, $od_cols)) {
        $price_col = $pc;
        break;
    }
}

// xây dựng biểu thức giá an toàn
if ($price_col) {
    $price_expr = "COALESCE(od.`" . str_replace('`', '', $price_col) . "`, p.`price`)";
} else {
    $price_expr = "p.`price`";
}

// truy vấn thống kê dùng biểu thức giá động
$sql = "SELECT p.id, p.name, p.image,
               SUM(od.quantity) AS sold_qty,
               SUM(od.quantity * {$price_expr}) AS revenue
        FROM order_details od
        LEFT JOIN product p ON p.id = od.product_id
        GROUP BY p.id, p.name, p.image
        ORDER BY sold_qty DESC
        LIMIT 20";
$res = mysqli_query($conn, $sql);
?>
<div class="container my-5">
    <h3>Thống kê bán hàng</h3>
    <table class="table mt-3">
        <thead>
            <tr>
                <th>Ảnh</th>
                <th>Sản phẩm</th>
                <th>Đã bán</th>
                <th>Doanh thu</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($r = mysqli_fetch_assoc($res)): ?>
                <tr>
                    <td style="width:80px"><img src="../images/<?= htmlspecialchars($r['image']) ?>"
                            style="height:50px;object-fit:contain"></td>
                    <td><?= htmlspecialchars($r['name']) ?></td>
                    <td><?= (int) $r['sold_qty'] ?></td>
                    <td><?= number_format((float) $r['revenue']) ?></td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>