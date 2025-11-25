<?php
include "config.php";
include "header.php";
?>

<?php
// NEW: chỉ admin mới được truy cập
if (session_status() == PHP_SESSION_NONE)
  session_start();
if (!isset($_SESSION['username']) || $_SESSION['username'] !== 'admin') {
  header('Location: list.php');
  exit;
}
?>

<h1 class="my-4 text-center">➕ Thêm sản phẩm mới</h1>

<?php
if ($_SERVER["REQUEST_METHOD"] == "POST") {
  $name = trim($_POST['name'] ?? '');
  $price = (float) ($_POST['price'] ?? 0);
  $desc = trim($_POST['description'] ?? '');
  $qty = (int) ($_POST['quantity'] ?? 0);
  $cat = (int) ($_POST['idCategory'] ?? 0);

  // xử lý upload an toàn
  $imageName = '';
  if (!empty($_FILES['image']['name']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
    $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    if (in_array($ext, $allowed)) {
      $targetDir = __DIR__ . '/images/';
      if (!is_dir($targetDir))
        mkdir($targetDir, 0755, true);
      $safe = preg_replace('/[^A-Za-z0-9._-]/', '_', basename($_FILES['image']['name']));
      $imageName = time() . '_' . $safe;
      $targetPath = $targetDir . $imageName;
      if (!move_uploaded_file($_FILES['image']['tmp_name'], $targetPath)) {
        $imageName = '';
        echo "<div class='alert alert-danger'>❌ Upload ảnh thất bại!</div>";
      }
    } else {
      echo "<div class='alert alert-danger'>❌ Định dạng ảnh không hợp lệ.</div>";
    }
  } else {
    echo "<div class='alert alert-warning'>⚠️ Vui lòng chọn ảnh sản phẩm.</div>";
  }

  // Chỉ insert khi có image và tên (có thể điều chỉnh theo yêu cầu)
  if ($name !== '' && ($imageName !== '')) {
    $stmt = mysqli_prepare($conn, "INSERT INTO product (name, price, description, image, quantity, idCategory) VALUES (?, ?, ?, ?, ?, ?)");
    if ($stmt) {
      mysqli_stmt_bind_param($stmt, 'sdssii', $name, $price, $desc, $imageName, $qty, $cat);
      if (mysqli_stmt_execute($stmt)) {
        echo "<div class='alert alert-success'>✅ Thêm sản phẩm thành công!</div>";
        // chuyển hướng về danh sách (tuỳ chọn)
        // header("Location: list.php"); exit;
      } else {
        echo "<div class='alert alert-danger'>❌ Lỗi DB: " . htmlspecialchars(mysqli_error($conn)) . "</div>";
      }
      mysqli_stmt_close($stmt);
    } else {
      echo "<div class='alert alert-danger'>❌ Lỗi chuẩn bị truy vấn.</div>";
    }
  }
}
?>

<form method="post" enctype="multipart/form-data" class="shadow p-4 rounded bg-white"
  style="max-width:650px;margin:20px auto;">
  <div class="mb-3">
    <label class="form-label">Tên sản phẩm</label>
    <input type="text" name="name" class="form-control" required>
  </div>

  <div class="mb-3">
    <label class="form-label">Giá (VND)</label>
    <input type="number" name="price" class="form-control" required step="0.01">
  </div>

  <div class="mb-3">
    <label class="form-label">Số lượng</label>
    <input type="number" name="quantity" class="form-control" min="0" required>
  </div>

  <div class="mb-3">
    <label class="form-label">Danh mục</label>
    <select name="idCategory" class="form-select" required>
      <option value="1">📱 Điện thoại</option>
      <option value="2">💻 Laptop</option>
      <option value="3">🖥 Máy tính bảng</option>
    </select>
  </div>

  <div class="mb-3">
    <label class="form-label">Mô tả</label>
    <textarea name="description" class="form-control" rows="3"></textarea>
  </div>

  <div class="mb-3">
    <label class="form-label">Ảnh sản phẩm</label>
    <input type="file" name="image" class="form-control" accept="image/*" required>
  </div>

  <button type="submit" class="btn btn-success w-100">💾 Lưu sản phẩm</button>
</form>

<style>
  body {
    background: #f5f7fa;
    font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
  }

  h1 {
    text-align: center;
    font-weight: bold;
    color: #4a4a8a;
  }

  form {
    max-width: 650px;
    margin: 30px auto;
    background: #fff;
    border-radius: 15px;
    padding: 25px 30px;
    box-shadow: 0 6px 15px rgba(0, 0, 0, 0.1);
  }

  .form-label {
    font-weight: 600;
    color: #333;
  }

  .form-control,
  .form-select,
  textarea {
    border-radius: 10px;
    padding: 10px 12px;
    border: 1px solid #ccc;
    transition: all 0.2s ease-in-out;
  }

  .form-control:focus,
  .form-select:focus,
  textarea:focus {
    border-color: #4a90e2;
    box-shadow: 0 0 5px rgba(74, 144, 226, 0.4);
  }

  button {
    font-size: 16px;
    font-weight: bold;
    border-radius: 12px;
    padding: 12px;
    background: linear-gradient(135deg, #28a745, #20c997);
    border: none;
    transition: 0.3s;
  }

  button:hover {
    background: linear-gradient(135deg, #20c997, #28a745);
    transform: translateY(-2px);
  }

  /* Ẩn mũi tên tăng giảm trên input number */
  input[type=number]::-webkit-inner-spin-button,
  input[type=number]::-webkit-outer-spin-button {
    -webkit-appearance: none;
    margin: 0;
  }

  input[type=number] {
    -moz-appearance: textfield;
  }
</style>