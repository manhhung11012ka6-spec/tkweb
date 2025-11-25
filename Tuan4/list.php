<?php
include "config.php";
include "header.php";

if (session_status() === PHP_SESSION_NONE)
  session_start();
$username = $_SESSION['username'] ?? ($_COOKIE['username'] ?? null);

// Lấy keyword an toàn
$keyword = trim($_GET['keyword'] ?? '');
$keyword_sql = mysqli_real_escape_string($conn, $keyword);

// Pagination
$productsPerPage = 8;
$currentPage = max(1, (int) ($_GET['page'] ?? 1));
$offset = ($currentPage - 1) * $productsPerPage;

// Kiểm tra bảng product tồn tại không
$table_check = mysqli_query($conn, "SHOW TABLES LIKE 'product'");
if (mysqli_num_rows($table_check) == 0) {
  echo "<div class='alert alert-danger'>❌ Bảng <strong>product</strong> không tồn tại trong database!</div>";
  exit;
}

// Lấy tổng số sản phẩm
$countResult = mysqli_query($conn, "SELECT COUNT(*) AS total FROM product WHERE name LIKE '%$keyword_sql%'");
$totalProducts = (int) (mysqli_fetch_assoc($countResult)['total'] ?? 0);
$totalPages = ceil($totalProducts / $productsPerPage);

// Lấy danh sách sản phẩm
$result = mysqli_query($conn, "SELECT * FROM product WHERE name LIKE '%$keyword_sql%' ORDER BY id DESC LIMIT $productsPerPage OFFSET $offset");
?>



<div class="container my-5">
  <div class="row mb-4 align-items-center">
    <div class="col-md-8">
      <h2 class="fw-bold">📱 Danh sách sản phẩm</h2>
    </div>
    <div class="col-md-4 text-end">
      <form method="get">
        <div class="input-group">
          <input type="text" class="form-control" name="keyword" placeholder="🔍 Tìm sản phẩm..."
            value="<?= htmlspecialchars($keyword) ?>">
          <button class="btn btn-primary" type="submit">Tìm</button>
        </div>
      </form>
    </div>
  </div>

  <div class="row">
    <?php if (mysqli_num_rows($result) > 0): ?>
      <?php while ($row = mysqli_fetch_assoc($result)):
        $qty = (int) ($row['quantity'] ?? 0);
        $descShort = trim($row['description'] ?? '');
        if (mb_strlen($descShort) > 80)
          $descShort = mb_substr($descShort, 0, 80) . '...';
        ?>
        <div class="col-md-3 mb-4 product-card" id="product-<?= $row['id'] ?>">
          <div class="card h-100 shadow-sm">
            <a href="detail.php?id=<?= $row['id'] ?>">
              <img src="images/<?= htmlspecialchars($row['image']) ?>" class="card-img-top p-3"
                alt="<?= htmlspecialchars($row['name']) ?>" style="height:220px; object-fit:contain;">
            </a>
            <div class="card-body text-center">
              <p class="product-desc mb-2"><?= htmlspecialchars($descShort) ?></p>
              <h5 class="card-title text-truncate"><?= htmlspecialchars($row['name']) ?></h5>
              <p class="card-text text-danger fw-bold mb-2"><?= number_format($row['price']) ?> VND</p>
              <p class="stock-badge mb-3">
                <?php if ($qty > 0): ?>
                  <span class="stock in-stock"><?= $qty ?> Còn lại</span>
                <?php else: ?>
                  <span class="stock out-stock">Hết hàng</span>
                <?php endif; ?>
              </p>
              <div class="d-flex justify-content-center gap-2 mb-2">
                <a href="detail.php?id=<?= $row['id'] ?>" class="btn btn-outline-primary btn-sm rounded-pill">Xem</a>
                <!-- Sửa/Xóa bị ẩn khỏi giao diện public; quản lý sản phẩm ở /admin/products.php -->
              </div>

              <?php if ($qty > 0): ?>
                <!-- AJAX form: onsubmit disabled, nút type=button -->
                <form method="post" action="cart_action.php" class="product-form" onsubmit="return false;">
                  <input type="hidden" name="action" value="add">
                  <input type="hidden" name="id" value="<?= $row['id'] ?>">
                  <input type="hidden" name="return_url"
                    value="<?= htmlspecialchars($_SERVER['REQUEST_URI'] . '#product-' . $row['id']) ?>">
                  <div class="input-group input-group-sm justify-content-center">
                    <button class="btn btn-outline-secondary btn-minus" type="button">-</button>
                    <input type="number" name="quantity" class="form-control text-center quantity-input" value="1" min="1"
                      max="<?= $qty ?>" style="max-width:50px;">
                    <button class="btn btn-outline-secondary btn-plus" type="button">+</button>
                    <button type="button" class="btn btn-primary ajax-add-btn">Thêm</button>
                  </div>
                </form>
              <?php endif; ?>
            </div>
          </div>
        </div>
      <?php endwhile; ?>
    <?php else: ?>
      <div class="col-12 text-center text-muted">
        <p>😥 Không tìm thấy sản phẩm nào!</p>
      </div>
    <?php endif; ?>
  </div>

  <!-- Pagination -->
  <?php if ($totalPages > 1): ?>
    <div class="row mt-5">
      <div class="col-12">
        <nav>
          <ul class="pagination justify-content-center">
            <?php if ($currentPage > 1): ?>
              <li class="page-item"><a class="page-link"
                  href="?page=<?= $currentPage - 1 ?>&keyword=<?= urlencode($keyword) ?>">&laquo;</a></li>
            <?php endif; ?>
            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
              <li class="page-item <?= ($i == $currentPage) ? 'active' : '' ?>"><a class="page-link"
                  href="?page=<?= $i ?>&keyword=<?= urlencode($keyword) ?>"><?= $i ?></a></li>
            <?php endfor; ?>
            <?php if ($currentPage < $totalPages): ?>
              <li class="page-item"><a class="page-link"
                  href="?page=<?= $currentPage + 1 ?>&keyword=<?= urlencode($keyword) ?>">&raquo;</a></li>
            <?php endif; ?>
          </ul>
        </nav>
      </div>
    </div>
  <?php endif; ?>
</div>

<style>
  body {
    background: #f8f9fa;
  }

  .product-card {
    transition: transform .2s, box-shadow .2s;
  }

  .product-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15);
  }

  .card-title {
    font-size: 1rem;
    font-weight: 600;
    color: #333;
  }

  .card-text {
    font-size: .95rem;
  }

  .product-desc {
    color: #6c757d;
    font-size: .9rem;
    min-height: 40px;
    overflow: hidden;
    text-overflow: ellipsis;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
  }

  .stock-badge {
    display: flex;
    justify-content: center;
  }

  .stock {
    display: inline-block;
    padding: 6px 10px;
    border-radius: 999px;
    font-weight: 700;
    font-size: .85rem;
    color: #fff;
  }

  .stock.in-stock {
    background: linear-gradient(90deg, #20c997, #149d79);
  }

  .stock.out-stock {
    background: linear-gradient(90deg, #dc3545, #b02a37);
  }

  @media(max-width:576px) {
    .stock {
      font-size: .78rem;
      padding: 5px 8px;
    }
  }
</style>

<!-- Thêm script AJAX (đặt trước </body>) -->
<script>
  document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.product-form').forEach(form => {
      form.addEventListener('submit', e => e.preventDefault()); // bảo vệ

      const minusBtn = form.querySelector('.btn-minus');
      const plusBtn = form.querySelector('.btn-plus');
      const input = form.querySelector('.quantity-input');
      const addBtn = form.querySelector('.ajax-add-btn');

      if (minusBtn && plusBtn && input) {
        minusBtn.addEventListener('click', () => {
          let v = parseInt(input.value) || 1;
          if (v > parseInt(input.min || 1)) input.value = v - 1;
        });
        plusBtn.addEventListener('click', () => {
          let v = parseInt(input.value) || 1;
          let max = parseInt(input.max || 9999);
          if (v < max) input.value = v + 1;
        });
      }

      if (!addBtn) return;
      addBtn.addEventListener('click', function () {
        const fd = new FormData(form);
        addBtn.disabled = true;
        const original = addBtn.textContent;
        addBtn.textContent = 'Đang thêm...';

        fetch(form.getAttribute('action'), { method: 'POST', body: fd })
          .then(r => r.json())
          .then(data => {
            if (data.success) {
              const cartBadge = document.getElementById('cart-count-badge');
              if (cartBadge) {
                cartBadge.textContent = data.cartCount;
                cartBadge.style.display = data.cartCount > 0 ? 'inline-block' : 'none';
              }
              // hiển thị thông báo nhỏ bên dưới sản phẩm
              const info = document.createElement('div');
              info.className = 'text-center text-success fw-bold mt-2';
              info.textContent = '✅ Đã thêm vào giỏ hàng';
              setTimeout(() => {
                info.remove();
              }, 500);
              form.parentNode.appendChild(info);
            } else {
              alert(data.message || 'Thêm thất bại');
            }
          })
          .catch(err => {
            console.error(err);
            alert('Lỗi kết nối đến server');
          })
          .finally(() => {
            addBtn.disabled = false;
            addBtn.textContent = original;
          });
      });
    });
  });
</script>