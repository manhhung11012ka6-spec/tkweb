<?php
include "../config.php";
session_start();
if (!isset($_SESSION['username']) || $_SESSION['username'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}
include "../header.php";

$res = mysqli_query($conn, "SELECT * FROM product ORDER BY id DESC");
?>
<div class="container my-5">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3>Quản lý sản phẩm</h3>
        <a href="../add.php" class="btn btn-success">Thêm sản phẩm mới</a>
    </div>
    <table class="table table-striped">
        <thead>
            <tr>
                <th>ID</th>
                <th>Ảnh</th>
                <th>Tên</th>
                <th>Giá</th>
                <th>Số lượng</th>
                <th>Hành động</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($p = mysqli_fetch_assoc($res)): ?>
                <tr>
                    <td><?= $p['id'] ?></td>
                    <td style="width:90px"><img src="../images/<?= htmlspecialchars($p['image']) ?>"
                            style="height:60px;object-fit:contain"></td>
                    <td><?= htmlspecialchars($p['name']) ?></td>
                    <td><?= number_format($p['price']) ?></td>
                    <td><?= (int) $p['quantity'] ?></td>
                    <td>
                        <a href="../edit.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-warning">Sửa</a>
                        <form method="post" action="../delete.php" style="display:inline"
                            onsubmit="return confirm('Xóa sản phẩm?');">
                            <input type="hidden" name="id" value="<?= $p['id'] ?>">
                            <button class="btn btn-sm btn-danger">Xóa</button>
                        </form>
                    </td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>