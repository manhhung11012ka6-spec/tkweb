<?php
if (session_status() == PHP_SESSION_NONE)
  session_start();
?>
<!DOCTYPE html>
<html lang="vi">

<head>
  <meta charset="UTF-8">
  <title>Shop Điện Thoại</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Thêm CSS nhỏ để hiển thị dropdown khi hover trên desktop -->
  <style>
    @media (min-width: 992px) {
      .nav-item.dropdown:hover .dropdown-menu {
        display: block;
      }
    }

    /* tùy chỉnh nhỏ cho menu giống hình */
    .dropdown-menu {
      min-width: 200px;
    }
  </style>
</head>

<body>
  <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">
      <a class="navbar-brand" href="list.php">ShopPhone</a>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"
        aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
        <span class="navbar-toggler-icon"></span>
      </button>

      <div class="collapse navbar-collapse" id="mainNav">
        <ul class="navbar-nav ms-auto align-items-center">
          <!-- nút xem lịch sử đơn hàng -->
          <!-- Nếu user là admin (username == 'admin') hiển thị link Admin -->
          <?php if (isset($_SESSION['username']) && $_SESSION['username'] === 'admin'): ?>
            <li class="nav-item me-2">
              <a class="nav-link" href="admin/index.php">Admin</a>
            </li>
          <?php endif; ?>
          <li class="nav-item me-3">
            <a class="nav-link" href="cart.php">
              🛒 Giỏ hàng
              <?php
              $cartCount = isset($_SESSION['cart']) ? array_sum($_SESSION['cart']) : 0;
              if ($cartCount > 0)
                echo "<span id='cart-count-badge' class='badge bg-danger ms-1'>$cartCount</span>";
              else
                echo "<span id='cart-count-badge' class='badge bg-danger ms-1' style='display:none'>0</span>";
              ?>
            </a>
          </li>

          <?php
          $user = $_SESSION['username'] ?? ($_COOKIE['username'] ?? null);
          if ($user):
            ?>
            <!-- Changed: dropdown hiển thị khi hover/click -->
            <li class="nav-item dropdown">
              <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown"
                aria-expanded="false">
                Xin chào, <strong><?= htmlspecialchars($user) ?></strong>
              </a>
              <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userDropdown">
                <li><a class="dropdown-item" href="profile.php">Tài Khoản Của Tôi</a></li>
                <li><a class="dropdown-item" href="order_history.php">Đơn Mua</a></li>
                <li>
                  <hr class="dropdown-divider">
                </li>
                <li><a class="dropdown-item" href="logout.php">Đăng Xuất</a></li>
              </ul>
            </li>
          <?php else: ?>
            <li class="nav-item"><a class="nav-link" href="login.php">Đăng nhập</a></li>
            <li class="nav-item"><a class="nav-link" href="register.php">Đăng ký</a></li>
          <?php endif; ?>
        </ul>
      </div>
    </div>
  </nav>
</body>

</html>