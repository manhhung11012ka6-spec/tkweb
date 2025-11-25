<?php
include "config.php";
include "header.php";
if (session_status() == PHP_SESSION_NONE)
    session_start();

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    echo "<div class='container my-5'>Sản phẩm không hợp lệ.</div>";
    exit;
}

// Lấy product
$sql = "SELECT * FROM product WHERE id = $id";
$res = mysqli_query($conn, $sql);
$product = mysqli_fetch_assoc($res);
if (!$product) {
    echo "<div class='container my-5'>Không tìm thấy sản phẩm.</div>";
    exit;
}

// Lấy thống kê bình luận
$statRes = mysqli_query($conn, "SELECT COUNT(*) AS cnt, AVG(rating) AS avg_rating FROM comments WHERE product_id = $id");
$stat = mysqli_fetch_assoc($statRes);
$commentCount = (int) ($stat['cnt'] ?? 0);
$avgRating = $stat['avg_rating'] !== null ? round((float) $stat['avg_rating'], 1) : 0.0;

// Lấy danh sách bình luận
$commentsRes = mysqli_query($conn, "SELECT user_name, content, rating, created_at FROM comments WHERE product_id = $id ORDER BY created_at DESC");
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <title>Chi tiết sản phẩm</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: #eef2f7;
        }

        .detail-container {
            max-width: 900px;
            margin: 50px auto;
            background: #fff;
            border-radius: 15px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
            padding: 30px;
        }

        .detail-img {
            max-height: 350px;
            object-fit: contain;
        }

        h2 {
            color: #333;
        }

        .price {
            font-size: 22px;
            font-weight: bold;
            color: #e63946;
        }

        .btn-back {
            background: #6c757d;
            color: #fff;
        }

        .btn-back:hover {
            background: #5a6268;
        }

        .quantity-input {
            text-align: center;
            min-width: 50px;
        }

        .toast {
            animation: slideIn 0.3s ease-out;
        }

        @keyframes slideIn {
            from {
                transform: translateX(100%);
            }

            to {
                transform: translateX(0);
            }
        }
    </style>
</head>

<body class="bg-light">
    <div class="container my-5">
        <div class="row g-4">
            <div class="col-md-6 text-center">
                <img src="images/<?php echo htmlspecialchars($product['image']); ?>" class="img-fluid rounded"
                    style="max-height:400px; object-fit:contain;">
            </div>
            <div class="col-md-6">
                <h2><?php echo htmlspecialchars($product['name']); ?></h2>
                <p class="text-danger fw-bold fs-4"><?php echo number_format($product['price']); ?> VND</p>
                <p><?php echo nl2br(htmlspecialchars($product['description'] ?? '')); ?></p>
                <p><strong>Số lượng:</strong> <?php echo (int) $product['quantity']; ?></p>

                <!-- Thông tin đánh giá -->
                <div id="product-rating" class="mb-3">
                    <strong>Đánh giá:</strong>
                    <span id="avg-rating"><?php echo $avgRating > 0 ? $avgRating : 'Chưa có'; ?></span>
                    <small class="text-muted">(<?php echo $commentCount; ?> bình luận)</small>
                </div>

                <!-- Form thêm vào giỏ hàng (giữ nguyên) -->
                <?php
                // Form thêm vào giỏ hàng với số lượng
                $qty = (int) ($product['quantity'] ?? 0);
                if ($qty > 0) {
                    echo '<div class="add-to-cart mt-4">';
                    echo '  <p><strong>Số lượng còn lại:</strong> ' . $qty . '</p>';
                    echo '  <form action="cart_action.php" method="post" class="mt-3" id="add-to-cart-form">';
                    echo '      <input type="hidden" name="action" value="add">';
                    echo '      <input type="hidden" name="id" value="' . $product['id'] . '">';
                    echo '      <input type="hidden" name="return_url" value="' . htmlspecialchars($_SERVER['REQUEST_URI']) . '">';
                    echo '      <div class="d-flex align-items-center gap-3">';
                    echo '          <div class="input-group" style="width: 130px;">';
                    echo '              <button class="btn btn-outline-secondary btn-minus" type="button">-</button>';
                    echo '              <input type="text" name="quantity" value="1" min="1" max="' . $qty . '" 
                                    class="form-control text-center quantity-input">';
                    echo '              <button class="btn btn-outline-secondary btn-plus" type="button">+</button>';
                    echo '          </div>';
                    echo '          <button type="submit" class="btn btn-primary">Thêm vào giỏ hàng</button>';
                    echo '      </div>';
                    echo '  </form>';
                    echo '</div>';
                } else {
                    echo '<p class="text-danger fw-bold mt-3">Hết hàng</p>';
                }

                echo '      <a href="list.php" class="btn btn-back mt-4">Quay lại</a>';
                ?>
            </div>
        </div>

        <!-- Bình luận -->
        <div class="card mt-5" id="comments">
            <div class="card-body">
                <h5 class="card-title">Bình luận & Đánh giá</h5>

                <!-- Form gửi bình luận (AJAX) -->
                <form id="comment-form" class="mb-4" action="add_comment.php" method="post">
                    <input type="hidden" name="product_id" value="<?php echo $id; ?>">
                    <div id="comment-alert"></div>

                    <div class="mb-2">
                        <label class="form-label small">Tên của bạn</label>
                        <input type="text" name="user_name" class="form-control" required>
                    </div>

                    <div class="mb-2">
                        <label class="form-label small">Đánh giá</label>
                        <select name="rating" class="form-select w-auto">
                            <option value="5">5 ⭐</option>
                            <option value="4">4 ⭐</option>
                            <option value="3">3 ⭐</option>
                            <option value="2">2 ⭐</option>
                            <option value="1">1 ⭐</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small">Nội dung</label>
                        <textarea name="content" rows="3" class="form-control" required></textarea>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">Gửi bình luận</button>
                        <a href="#comments" class="btn btn-outline-secondary">Xem tất cả</a>
                    </div>
                </form>

                <!-- Danh sách bình luận -->
                <div id="comments-list">
                    <?php if ($commentCount === 0): ?>
                        <p class="text-muted">Chưa có bình luận nào.</p>
                    <?php else: ?>
                        <?php while ($c = mysqli_fetch_assoc($commentsRes)): ?>
                            <div class="mb-3 border-bottom pb-2">
                                <div class="d-flex justify-content-between">
                                    <strong><?php echo htmlspecialchars($c['user_name']); ?></strong>
                                    <small class="text-muted"><?php echo htmlspecialchars($c['created_at']); ?></small>
                                </div>
                                <div>
                                    <small
                                        class="text-warning"><?php echo str_repeat('★', (int) $c['rating']); ?><?php echo str_repeat('☆', 5 - (int) $c['rating']); ?></small>
                                </div>
                                <p class="mb-0"><?php echo nl2br(htmlspecialchars($c['content'])); ?></p>
                            </div>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // --- AJAX add-to-cart (giữ nguyên nếu đã có) ---
            (function () {
                const ajaxForm = document.getElementById("add-to-cart-form");
                if (!ajaxForm) return;
                ajaxForm.addEventListener("submit", function (e) {
                    e.preventDefault();
                    const formData = new FormData(ajaxForm);
                    const submitBtn = ajaxForm.querySelector("button[type=submit]");
                    const originalText = submitBtn ? submitBtn.textContent : '';
                    if (submitBtn) { submitBtn.disabled = true; submitBtn.textContent = "Đang thêm..."; }

                    fetch("cart_action.php", { method: "POST", body: formData })
                        .then(r => r.json())
                        .then(data => {
                            if (data.success) {
                                const cartBadge = document.getElementById("cart-count-badge");
                                if (cartBadge) {
                                    cartBadge.textContent = data.cartCount;
                                    cartBadge.style.display = data.cartCount > 0 ? "inline-block" : "none";
                                }
                                const toast = document.createElement("div");
                                toast.className = "position-fixed bottom-0 end-0 p-3";
                                toast.style.zIndex = "1050";
                                toast.innerHTML = `
              <div class="toast show bg-success text-white">
                <div class="toast-body">✅ Đã thêm vào giỏ hàng! <a href="cart.php" class="btn btn-sm btn-light ms-2">Xem giỏ</a></div>
              </div>`;
                                document.body.appendChild(toast);
                                setTimeout(() => toast.remove(), 3000);
                                ajaxForm.reset();
                            } else {
                                alert(data.message || "Có lỗi xảy ra");
                            }
                        })
                        .catch(() => alert("Lỗi kết nối"))
                        .finally(() => { if (submitBtn) { submitBtn.disabled = false; submitBtn.textContent = originalText; } });
                });
            })();

            // --- AJAX gửi bình luận (không tải lại trang) ---
            (function () {
                const commentForm = document.getElementById('comment-form');
                if (!commentForm) return;

                const alertBox = document.getElementById('comment-alert');
                const commentsList = document.getElementById('comments-list');
                const avgRatingEl = document.getElementById('avg-rating');

                function escapeHtml(s) {
                    return String(s)
                        .replace(/&/g, '&amp;')
                        .replace(/</g, '&lt;')
                        .replace(/>/g, '&gt;')
                        .replace(/"/g, '&quot;')
                        .replace(/'/g, '&#039;');
                }

                commentForm.addEventListener('submit', function (e) {
                    e.preventDefault();
                    alertBox.innerHTML = '';
                    const btn = commentForm.querySelector('button[type="submit"]');
                    const original = btn ? btn.textContent : 'Gửi';
                    if (btn) { btn.disabled = true; btn.textContent = 'Đang gửi...'; }

                    const fd = new FormData(commentForm);

                    fetch(commentForm.getAttribute('action'), {
                        method: 'POST',
                        headers: { 'X-Requested-With': 'XMLHttpRequest' },
                        body: fd
                    })
                        .then(r => r.json())
                        .then(data => {
                            if (data.success) {
                                const c = data.comment;
                                const el = document.createElement('div');
                                el.className = 'mb-3 border-bottom pb-2';
                                el.innerHTML = `
            <div class="d-flex justify-content-between">
              <strong>${escapeHtml(c.user_name)}</strong>
              <small class="text-muted">${escapeHtml(c.created_at)}</small>
            </div>
            <div><small class="text-warning">${'★'.repeat(c.rating)}${'☆'.repeat(5 - c.rating)}</small></div>
            <p class="mb-0">${escapeHtml(c.content).replace(/\n/g, '<br>')}</p>
          `;
                                commentsList.insertBefore(el, commentsList.firstChild);

                                alertBox.innerHTML = '<div class="alert alert-success">Gửi bình luận thành công.</div>';
                                commentForm.reset();

                                // Cập nhật thống kê (avg rating & count) bằng request nhỏ
                                fetch('comments_stats.php?product_id=' + encodeURIComponent(fd.get('product_id')))
                                    .then(r => r.json())
                                    .then(s => {
                                        if (s) {
                                            avgRatingEl.textContent = s.avg_rating ? s.avg_rating : 'Chưa có';
                                        }
                                    }).catch(() => { /* ignore */ });

                            } else {
                                alertBox.innerHTML = '<div class="alert alert-danger">' + escapeHtml(data.message || 'Lỗi') + '</div>';
                            }
                        })
                        .catch(err => {
                            console.error(err);
                            alertBox.innerHTML = '<div class="alert alert-danger">Lỗi kết nối.</div>';
                        })
                        .finally(() => {
                            if (btn) { btn.disabled = false; btn.textContent = original; }
                        });
                });
            })();
        });
    </script>
</body>

</html>