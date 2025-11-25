<?php
include "../config.php";
session_start();
if (!isset($_SESSION['username']) || $_SESSION['username'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}
include "../header.php";

$res = mysqli_query($conn, "SELECT id, username, email, created_at FROM users ORDER BY id DESC");
?>
<div class="container my-5">
    <h3>Quản lý khách hàng</h3>
    <table class="table table-striped mt-3">
        <thead>
            <tr>
                <th>ID</th>
                <th>Username</th>
                <th>Email</th>
                <th>Ngày tạo</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($u = mysqli_fetch_assoc($res)): ?>
                <tr>
                    <td><?= $u['id'] ?></td>
                    <td><?= htmlspecialchars($u['username']) ?></td>
                    <td><?= htmlspecialchars($u['email'] ?? '') ?></td>
                    <td><?= $u['created_at'] ?? '' ?></td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>