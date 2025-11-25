<?php
include "config.php";
include "header.php";

// params
$keyword = mysqli_real_escape_string($conn, trim($_GET['keyword'] ?? ''));
$category = (int) ($_GET['category'] ?? 0);
$sort = $_GET['sort'] ?? 'new'; // new | price_asc | price_desc
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 8;

// build where
$where = "1=1";
if ($keyword !== '') {
  $where .= " AND name LIKE '%$keyword%'";
}
if ($category > 0) {
  $where .= " AND idCategory = $category";
}

// count total
$resCount = mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM product WHERE $where");
$rowCount = mysqli_fetch_assoc($resCount);
$total = (int) ($rowCount['cnt'] ?? 0);

// BƯỚC 4: TÍNH TOÁN TOTAL_PAGE VÀ START
$limit = $perPage; // số bản ghi trên 1 trang
$total_page = ($total > 0) ? (int) ceil($total / $limit) : 1;

// giới hạn current_page trong khoảng 1 .. total_page
$current_page = $page;
if ($current_page > $total_page) {
  $current_page = $total_page;
} else if ($current_page < 1) {
  $current_page = 1;
}

// tìm start
$start = ($current_page - 1) * $limit;

// BƯỚC 5: TRUY VẤN LẤY DANH SÁCH SẢN PHẨM
// order vẫn xác định bên dưới, dùng LIMIT $start, $limit

// order
$order = "id DESC";
if ($sort === 'price_asc')
  $order = "price ASC";
if ($sort === 'price_desc')
  $order = "price DESC";

// fetch items (dùng start và limit)
$sql = "SELECT * FROM product WHERE $where ORDER BY $order LIMIT $start, $limit";
$result = mysqli_query($conn, $sql);

// cập nhật biến hiển thị phân trang
$pages = max(1, $total_page);
$page = $current_page;
$offset = $start;

// categories (static fallback)
$categories = [
  0 => 'Tất cả',
  1 => 'Điện thoại',
  2 => 'Laptop',
  3 => 'Máy tính bảng'
];
?>

<div class="container my-5">
  <div class="row g-4">
    <!-- filter / search -->
    <aside class="col-lg-3">
      <div class="p-3 rounded bg-white shadow-sm">
        <h5 class="mb-3">Bộ lọc</h5>

        <form id="filterForm" method="get" action="catalog.php">
          <div class="mb-3">
            <label class="form-label small">Tìm kiếm</label>
            <input type="search" name="keyword" class="form-control" value="<?php echo htmlspecialchars($keyword); ?>"
              placeholder="Nhập tên sản phẩm...">
          </div>

          <div class="mb-3">
            <label class="form-label small">Danh mục</label>
            <select name="category" class="form-select">
              <?php foreach ($categories as $id => $label): ?>
                <option value="<?php echo $id; ?>" <?php if ($category === $id)
                     echo 'selected'; ?>>
                  <?php echo htmlspecialchars($label); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="mb-3">
            <label class="form-label small">Sắp xếp</label>
            <select name="sort" class="form-select">
              <option value="new" <?php if ($sort === 'new')
                echo 'selected'; ?>>Mới nhất</option>
              <option value="price_asc" <?php if ($sort === 'price_asc')
                echo 'selected'; ?>>Giá thấp → cao</option>
              <option value="price_desc" <?php if ($sort === 'price_desc')
                echo 'selected'; ?>>Giá cao → thấp</option>
            </select>
          </div>

          <div class="d-grid gap-2">
            <button type="submit" class="btn btn-primary">Áp dụng</button>
            <a href="catalog.php" class="btn btn-outline-secondary">Đặt lại</a>
          </div>
        </form>
      </div>
    </aside>

    <!-- product list -->
    <main class="col-lg-9">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="mb-0">Kết quả (<?php echo $total; ?>)</h4>
        <a href="add.php" class="btn btn-success btn-sm">➕ Thêm sản phẩm</a>
      </div>

      <div class="row g-4">
        <?php if ($result && mysqli_num_rows($result) > 0): ?>
          <?php while ($row = mysqli_fetch_assoc($result)):
            $qty = (int) ($row['quantity'] ?? 0);
            ?>
            <!-- Thêm id duy nhất cho mỗi sản phẩm -->
            <div class="col-md-3 mb-4 product-card" id="product-<?php echo $row['id']; ?>">
              <div class="card h-100 shadow-sm">
                <a href="detail.php?id=<?php echo $row['id']; ?>">
                  <div class="ratio ratio-16x9" style="background:#fff;">
                    <img src="images/<?php echo htmlspecialchars($row['image']); ?>"
                      alt="<?php echo htmlspecialchars($row['name']); ?>"
                      style="object-fit:contain; max-height:220px; width:100%; padding:18px;">
                  </div>
                </a>

                <div class="card-body text-center">
                  <h6 class="card-title text-truncate"><?php echo htmlspecialchars($row['name']); ?></h6>
                  <p class="text-danger fw-bold mb-1"><?php echo number_format($row['price']); ?> VND</p>

                  <?php $qty = (int) ($row['quantity'] ?? 0); ?>
                  <?php if ($qty > 0): ?>
                    <span class="badge bg-success mb-2"><?php echo $qty; ?> còn</span>
                  <?php else: ?>
                    <span class="badge bg-danger mb-2">Hết hàng</span>
                  <?php endif; ?>

                  <p class="small text-muted mb-2">
                    <?php echo htmlspecialchars(mb_substr(trim($row['description'] ?? ''), 0, 90)); ?>     <?php if (mb_strlen($row['description'] ?? '') > 90)
                                  echo '...'; ?>
                  </p>

                  <div class="d-flex justify-content-center gap-2 mb-2">
                    <a href="detail.php?id=<?php echo $row['id']; ?>" class="btn btn-outline-primary btn-sm">Xem</a>
                    <!-- Quản lý (Sửa/Xóa/Thêm) chuyển sang trang Admin -->
                  </div>

                  <!-- Thêm vào giỏ hàng với +/- -->
                  <?php if ($qty > 0): ?>
                    <!-- đổi phần form trong mỗi sản phẩm: thay type="submit" -> type="button" và thêm class ajax-add-btn -->
                    <form method="post" action="cart_action.php" class="product-form" onsubmit="return false;">
                      <input type="hidden" name="action" value="add">
                      <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                      <input type="hidden" name="return_url"
                        value="<?php echo htmlspecialchars(strtok($_SERVER['REQUEST_URI'], '#') . '#product-' . $row['id']); ?>">
                      <div class="input-group input-group-sm justify-content-center">
                        <button class="btn btn-outline-secondary btn-minus" type="button">-</button>
                        <input type="number" name="quantity" class="form-control text-center quantity-input" value="1" min="1"
                          max="<?php echo $qty; ?>" style="max-width: 50px;">
                        <button class="btn btn-outline-secondary btn-plus" type="button">+</button>
                        <!-- CHỈNH: dùng type="button" và class ajax-add-btn -->
                        <button type="button" class="btn btn-primary ajax-add-btn">Thêm</button>
                      </div>
                    </form>
                  <?php endif; ?>

                </div>
              </div>
            </div>
          <?php endwhile; ?>
        <?php else: ?>
          <div class="col-12">
            <div class="p-4 text-center bg-white rounded shadow-sm">Không có sản phẩm.</div>
          </div>
        <?php endif; ?>
      </div>

      <!-- pagination -->
      <?php if ($pages > 1): ?>
        <nav class="mt-4">
          <ul class="pagination justify-content-center">
            <?php for ($p = 1; $p <= $pages; $p++):
              $qs = http_build_query(array_merge($_GET, ['page' => $p]));
              ?>
              <li class="page-item <?php if ($p == $page)
                echo 'active'; ?>">
                <a class="page-link" href="catalog.php?<?php echo $qs; ?>"><?php echo $p; ?></a>
              </li>
            <?php endfor; ?>
          </ul>
        </nav>
      <?php endif; ?>
    </main>
  </div>
</div>

<!-- JavaScript cho nút +/- và AJAX thêm vào giỏ hàng -->
<script>
  document.addEventListener('DOMContentLoaded', function () {
    // Lặp qua mỗi form sản phẩm để gán sự kiện
    document.querySelectorAll('.product-form').forEach(form => {
      // disable native submit as backup
      form.addEventListener('submit', e => e.preventDefault());

      const minusBtn = form.querySelector('.btn-minus');
      const plusBtn = form.querySelector('.btn-plus');
      const input = form.querySelector('.quantity-input');
      const addBtn = form.querySelector('.ajax-add-btn');

      if (minusBtn && plusBtn && input) {
        minusBtn.addEventListener('click', () => {
          let v = parseInt(input.value) || 1;
          if (v > 1) input.value = v - 1;
        });
        plusBtn.addEventListener('click', () => {
          let v = parseInt(input.value) || 1;
          let max = parseInt(input.max) || 9999;
          if (v < max) input.value = v + 1;
        });
      }

      if (!addBtn) return;
      addBtn.addEventListener('click', function () {
        const fd = new FormData(form);
        addBtn.disabled = true;
        const original = addBtn.textContent;
        addBtn.textContent = 'Đang thêm...';

        fetch('cart_action.php', { method: 'POST', body: fd })
          .then(r => r.json())
          .then data => {
            if (data.success) {
              const cartBadge = document.getElementById('cart-count-badge');
              if (cartBadge) {
                cartBadge.textContent = data.cartCount;
                cartBadge.style.display = data.cartCount > 0 ? 'inline-block' : 'none';
              }
              form.style.display = 'none';
              const msg = document.createElement('div');
              msg.className = 'text-center text-success fw-bold';
              msg.innerHTML = `✅ Đã thêm! <a href="cart.php" class="link-primary">Xem giỏ</a>`;
              form.parentNode.appendChild(msg);
            } else {
              alert(data.message || 'Thêm thất bại');
              addBtn.disabled = false;
            }
          })
        .catch(err => {
          console.error(err);
          alert('Lỗi mạng hoặc server.');
          addBtn.disabled = false;
        })
        .finally(() => {
          addBtn.textContent = original;
        });
    });
  });
  });
</script>

<style>
  /* nhẹ - reuse existing styles */
  .product-card {
    transition: transform .18s, box-shadow .18s;
  }

  .product-card:hover {
    transform: translateY(-6px);
    box-shadow: 0 14px 30px rgba(0, 0, 0, 0.08);
  }

  aside .btn {
    width: 100%;
  }

  @media (max-width: 991px) {
    aside {
      order: 2;
    }

    main {
      order: 1;
    }
  }
</style>