<?php

include "config.php";

// NEW: chỉ admin mới được truy cập
if (session_status() == PHP_SESSION_NONE)
  session_start();
if (!isset($_SESSION['username']) || $_SESSION['username'] !== 'admin') {
  header('Location: list.php');
  exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $id = (int) ($_POST['id'] ?? 0);
  $name = mysqli_real_escape_string($conn, trim($_POST['name'] ?? ''));
  $price = (float) ($_POST['price'] ?? 0);
  $desc = mysqli_real_escape_string($conn, trim($_POST['description'] ?? ''));
  $qty = (int) ($_POST['quantity'] ?? 0);
  $cat = (int) ($_POST['idCategory'] ?? 0);

  // lấy ảnh cũ
  $res = mysqli_query($conn, "SELECT image FROM product WHERE id = $id");
  $old = mysqli_fetch_assoc($res);
  $imageName = $old['image'] ?? '';

  // xử lý file mới (nếu có)
  if (!empty($_FILES['image']['name']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
    $orig = basename($_FILES['image']['name']);
    $orig = preg_replace('/[^A-Za-z0-9._-]/', '_', $orig);
    $imageName = time() . '_' . $orig;
    $targetDir = __DIR__ . '/images/';
    if (!is_dir($targetDir))
      mkdir($targetDir, 0755, true);
    $targetPath = $targetDir . $imageName;
    if (move_uploaded_file($_FILES['image']['tmp_name'], $targetPath)) {
      // xóa file cũ nếu tồn tại
      if (!empty($old['image']) && file_exists($targetDir . $old['image'])) {
        @unlink($targetDir . $old['image']);
      }
    } else {
      // không thể upload -> giữ ảnh cũ
      $imageName = $old['image'] ?? '';
    }
  }

  $sql = "UPDATE product SET name='{$name}', price='{$price}', description='{$desc}', image='{$imageName}', quantity={$qty}, idCategory={$cat} WHERE id={$id}";
  mysqli_query($conn, $sql);
  header("Location: list.php");
  exit;
}

// GET: hiển thị form
$id = (int) ($_GET['id'] ?? 0);
$res = mysqli_query($conn, "SELECT * FROM product WHERE id = $id");
$product = mysqli_fetch_assoc($res) ?: null;
include "header.php";
?>
<div class="container my-5">
  <h2 class="mb-4">✏️ Sửa sản phẩm</h2>

  <?php if (!$product) {
    echo "<div class='alert alert-danger'>Sản phẩm không tồn tại.</div>";
    exit;
  } ?>

  <form method="post" enctype="multipart/form-data" class="shadow p-4 rounded bg-white">
    <input type="hidden" name="id" value="<?php echo $product['id']; ?>">
    <div class="mb-3">
      <label class="form-label">Tên sản phẩm</label>
      <input type="text" name="name" class="form-control" required
        value="<?php echo htmlspecialchars($product['name']); ?>">
    </div>

    <div class="mb-3">
      <label class="form-label">Giá (VND)</label>
      <input type="number" name="price" class="form-control" required
        value="<?php echo htmlspecialchars($product['price']); ?>">
    </div>

    <div class="mb-3">
      <label class="form-label">Số lượng</label>
      <input type="number" name="quantity" class="form-control" min="0" required
        value="<?php echo htmlspecialchars($product['quantity']); ?>">
    </div>

    <div class="mb-3">
      <label class="form-label">Danh mục</label>
      <select name="idCategory" class="form-select" required>
        <option value="1" <?php if ($product['idCategory'] == 1)
          echo 'selected'; ?>>📱 Điện thoại</option>
        <option value="2" <?php if ($product['idCategory'] == 2)
          echo 'selected'; ?>>💻 Laptop</option>
        <option value="3" <?php if ($product['idCategory'] == 3)
          echo 'selected'; ?>>🖥 Máy tính bảng</option>
      </select>
    </div>

    <div class="mb-3">
      <label class="form-label">Mô tả</label>
      <textarea name="description" class="form-control"
        rows="4"><?php echo htmlspecialchars($product['description']); ?></textarea>
    </div>

    <div class="mb-3">
      <label class="form-label">Ảnh hiện tại</label><br>
      <?php if (!empty($product['image'])): ?>
        <img src="images/<?php echo htmlspecialchars($product['image']); ?>"
          style="height:120px; object-fit:contain; border:1px solid #eee; padding:6px;">
      <?php else: ?>
        <div class="text-muted">Chưa có ảnh.</div>
      <?php endif; ?>
    </div>

    <div class="mb-3">
      <label class="form-label">Thay ảnh (không bắt buộc)</label>
      <input type="file" name="image" class="form-control">
    </div>

    <button type="submit" class="btn btn-primary">Lưu thay đổi</button>
    <a href="list.php" class="btn btn-secondary ms-2">Hủy</a>
  </form>
</div>