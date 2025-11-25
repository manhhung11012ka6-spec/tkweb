<?php
include "../config.php";
session_start();
if (!isset($_SESSION['username']) || $_SESSION['username'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}
include "../header.php";

$res = mysqli_query($conn, "SELECT * FROM orders ORDER BY id DESC");
?>
<div class="container my-5">
    <h3>Quản lý đơn hàng</h3>
    <table class="table table-hover mt-3">
        <thead>
            <tr>
                <th>ID</th>
                <th>Khách</th>
                <th>Ngày</th>
                <th>Tổng</th>
                <th>Chi tiết</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($o = mysqli_fetch_assoc($res)): ?>
                <tr>
                    <td><?= $o['id'] ?></td>
                    <td><?= htmlspecialchars($o['customer_name'] ?? $o['customer_email'] ?? '') ?></td>
                    <td><?= $o['created_at'] ?? '' ?></td>
                    <td><?= number_format($o['total_amount'] ?? 0) ?></td>
                    <td><a href="orders.php?view=<?= $o['id'] ?>" class="btn btn-sm btn-outline-primary">Xem</a></td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>