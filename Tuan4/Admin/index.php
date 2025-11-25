<?php
include "../config.php";
session_start();
if (!isset($_SESSION['username']) || $_SESSION['username'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}
include "../header.php";
?>
<div class="container my-5">
    <h2>Admin Dashboard</h2>
    <div class="row g-3 mt-3">
        <div class="col-md-3">
            <a href="products.php" class="btn btn-outline-primary w-100">Quản lý sản phẩm</a>
        </div>
        <div class="col-md-3">
            <a href="orders.php" class="btn btn-outline-secondary w-100">Quản lý đơn hàng</a>
        </div>
        <div class="col-md-3">
            <a href="customers.php" class="btn btn-outline-success w-100">Quản lý khách hàng</a>
        </div>
        <div class="col-md-3">
            <a href="stats.php" class="btn btn-outline-warning w-100">Thống kê bán hàng</a>
        </div>
    </div>
</div>