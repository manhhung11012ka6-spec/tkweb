<?php
include "config.php";
include "header.php";
if (session_status() === PHP_SESSION_NONE)
    session_start();

$user = $_SESSION['username'] ?? null;
$user_id = $_SESSION['user_id'] ?? null;
$user_email = $_SESSION['email'] ?? null;

// Determine which column exists in `orders`
$orders_cols = [];
$col_res = mysqli_query($conn, "SHOW COLUMNS FROM `orders`");
if ($col_res) {
    while ($col = mysqli_fetch_assoc($col_res)) {
        $orders_cols[] = $col['Field'];
    }
}

$col_candidates = ['username', 'user_id', 'customer_email', 'email', 'customer_name', 'user'];
$orders_col = null;
foreach ($col_candidates as $c) {
    if (in_array($c, $orders_cols)) {
        $orders_col = $c;
        break;
    }
}

// Prepare to fetch orders using the best available column
$orders_stmt = null;
$param_types = '';
$param_values = [];

if ($orders_col === 'user_id') {
    if (!$user_id && $user) {
        // try to find user id from users table
        $u_stmt = mysqli_prepare($conn, "SELECT id, email FROM users WHERE username = ? OR email = ? LIMIT 1");
        if ($u_stmt) {
            mysqli_stmt_bind_param($u_stmt, "ss", $user, $user);
            mysqli_stmt_execute($u_stmt);
            mysqli_stmt_bind_result($u_stmt, $uid, $uemail);
            if (mysqli_stmt_fetch($u_stmt)) {
                $user_id = $uid;
                if (!$user_email && $uemail)
                    $user_email = $uemail;
            }
            mysqli_stmt_close($u_stmt);
        }
    }
    if ($user_id) {
        $orders_stmt = mysqli_prepare($conn, "SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC");
        $param_types = 'i';
        $param_values = [$user_id];
    }
} elseif ($orders_col === 'customer_email' || $orders_col === 'email') {
    if (!$user_email && $user) {
        $u_stmt = mysqli_prepare($conn, "SELECT email FROM users WHERE username = ? LIMIT 1");
        if ($u_stmt) {
            mysqli_stmt_bind_param($u_stmt, "s", $user);
            mysqli_stmt_execute($u_stmt);
            mysqli_stmt_bind_result($u_stmt, $uemail);
            if (mysqli_stmt_fetch($u_stmt))
                $user_email = $uemail;
            mysqli_stmt_close($u_stmt);
        }
    }
    if ($user_email) {
        $orders_stmt = mysqli_prepare($conn, "SELECT * FROM orders WHERE {$orders_col} = ? ORDER BY created_at DESC");
        $param_types = 's';
        $param_values = [$user_email];
    }
} elseif (in_array($orders_col, ['username', 'customer_name', 'user'])) {
    if ($user) {
        $orders_stmt = mysqli_prepare($conn, "SELECT * FROM orders WHERE {$orders_col} = ? ORDER BY created_at DESC");
        $param_types = 's';
        $param_values = [$user];
    }
}

// Fallback: try matching customer_name using exact or LIKE if available
if (!$orders_stmt && $user) {
    // Use customer_name if exists, otherwise try a broad select and filter by name
    if (in_array('customer_name', $orders_cols)) {
        $orders_stmt = mysqli_prepare($conn, "SELECT * FROM orders WHERE customer_name = ? OR customer_name LIKE ? ORDER BY created_at DESC");
        $param_types = 'ss';
        $param_values = [$user, "%{$user}%"];
    } else {
        // final fallback: try select all orders but we will filter client-side (expensive but safe)
        $orders_stmt = mysqli_prepare($conn, "SELECT * FROM orders ORDER BY created_at DESC");
        $param_types = '';
        $param_values = [];
    }
}

// Execute orders query
$orders = [];
if ($orders_stmt) {
    if ($param_types !== '') {
        // bind params (supports up to multiple params)
        $refs = [];
        foreach ($param_values as $i => $v)
            $refs[$i] = &$param_values[$i];
        array_unshift($refs, $param_types);
        // call_user_func_array requires mysqli_stmt_bind_param via reference
        call_user_func_array('mysqli_stmt_bind_param', array_merge([$orders_stmt], $refs));
    }
    mysqli_stmt_execute($orders_stmt);
    $res = mysqli_stmt_get_result($orders_stmt);
    if ($res)
        $orders = mysqli_fetch_all($res, MYSQLI_ASSOC);
    mysqli_stmt_close($orders_stmt);

    // If we used the final fallback (all orders), filter client-side by username if available
    if (!in_array($orders_col, $col_candidates) && $user) {
        $orders = array_filter($orders, function ($o) use ($user) {
            $name = $o['customer_name'] ?? '';
            return stripos($name, $user) !== false;
        });
        // reindex
        $orders = array_values($orders);
    }
} else {
    $orders = [];
}

// NEW: lấy id cần highlight (nếu có)
$highlight_id = (int) ($_GET['highlight'] ?? 0);
?>
<div class="container my-5">
    <div class="row">
        <!-- Sidebar tài khoản -->
        <aside class="col-lg-3 mb-4">
            <div class="card">
                <div class="card-body text-center">
                    <div class="mb-3">
                        <div
                            style="width:72px;height:72px;border-radius:50%;background:#f1f3f5;display:inline-flex;align-items:center;justify-content:center;font-weight:700;color:#6c757d;">
                            <?= strtoupper(substr($user ?? 'T', 0, 1)) ?>
                        </div>
                    </div>
                    <h6 class="mb-0"><?= htmlspecialchars($user ?? 'Khách') ?></h6>
                    <p class="text-muted small">Khách hàng</p>
                </div>
                <ul class="list-group list-group-flush">
                    <a href="#" class="list-group-item list-group-item-action">Thông Báo</a>
                    <a href="profile.php" class="list-group-item list-group-item-action">Tài Khoản Của Tôi</a>
                    <a href="order_history.php" class="list-group-item list-group-item-action active">Đơn Mua</a>
                    <a href="#" class="list-group-item list-group-item-action">Kho Voucher</a>

                </ul>
            </div>
        </aside>

        <!-- Nội dung chính: Đơn mua -->
        <main class="col-lg-9">
            <div class="card mb-3">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <ul class="nav nav-tabs w-100" role="tablist">
                        <li class="nav-item"><a class="nav-link active" href="#">Tất cả</a></li>
                        <li class="nav-item"><a class="nav-link" href="#">Chờ xác nhận</a></li>
                        <li class="nav-item"><a class="nav-link" href="#">Vận chuyển</a></li>
                        <li class="nav-item"><a class="nav-link" href="#">Chờ giao hàng</a></li>
                        <li class="nav-item"><a class="nav-link" href="#">Hoàn thành</a></li>
                        <li class="nav-item"><a class="nav-link" href="#">Đã hủy</a></li>
                        <li class="nav-item"><a class="nav-link" href="#">Trả hàng/Hoàn tiền</a></li>
                    </ul>
                    <div class="ms-3" style="min-width:260px;">
                        <form class="d-flex" method="get" action="order_history.php">
                            <input class="form-control form-control-sm me-2" type="search" name="q"
                                placeholder="Tìm theo shop, Tên sản phẩm..." value="">
                            <button class="btn btn-sm btn-outline-secondary" type="submit">Tìm</button>
                        </form>
                    </div>
                </div>
            </div>

            <?php if (empty($orders)): ?>
                <div class="alert alert-info">Bạn chưa có đơn hàng nào hoặc không thể tải đơn hàng.</div>
            <?php else: ?>
                <?php foreach ($orders as $order):
                    $order_id = (int) $order['id'];
                    $created = $order['created_at'];
                    // lấy tổng (đã có $total_raw ở logic trước, recalc safe)
                    $total_raw = null;
                    $total_candidates = ['total_amount', 'total', 'amount'];
                    foreach ($total_candidates as $tc) {
                        if (isset($order[$tc])) {
                            $total_raw = (float) $order[$tc];
                            break;
                        }
                    }
                    if ($total_raw === null) {
                        // xác định tên cột giá có thật trong order_details
                        $od_cols = [];
                        $od_res = mysqli_query($conn, "SHOW COLUMNS FROM `order_details`");
                        if ($od_res) {
                            while ($oc = mysqli_fetch_assoc($od_res))
                                $od_cols[] = $oc['Field'];
                        }
                        $price_candidates = ['price_at_purchase', 'price', 'unit_price', 'price_at_order', 'price_per_unit'];
                        $price_col = null;
                        foreach ($price_candidates as $pc) {
                            if (in_array($pc, $od_cols)) {
                                $price_col = $pc;
                                break;
                            }
                        }
                        if ($price_col) {
                            $col = '`' . str_replace('`', '', $price_col) . '`';
                            $sres = mysqli_query($conn, "SELECT SUM($col * quantity) AS s FROM order_details WHERE order_id = $order_id");
                        } else {
                            // fallback an toàn: nếu không có cột giá, tính tổng = 0
                            $sres = mysqli_query($conn, "SELECT SUM(quantity) AS s FROM order_details WHERE order_id = $order_id");
                        }
                        $srow = mysqli_fetch_assoc($sres);
                        $total_raw = (float) ($srow['s'] ?? 0);
                    }
                    // determine highlight class
                    $highlight_class = ($highlight_id > 0 && $highlight_id === $order_id) ? 'border-3 border-primary' : '';
                    ?>
                    <div class="card mb-4 <?= $highlight_class ?>" id="order-<?= $order_id ?>">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <div>
                                <strong>Đơn #<?= $order_id ?></strong>
                                <div class="small text-muted">Ngày: <?= htmlspecialchars($created) ?></div>
                            </div>
                            <div class="text-end">
                                <span class="badge bg-success">Hoàn thành</span>
                            </div>
                        </div>

                        <div class="card-body">
                            <?php
                            // lấy chi tiết đơn
                            $dres = mysqli_query($conn, "SELECT od.*, p.name, p.image FROM order_details od LEFT JOIN product p ON p.id = od.product_id WHERE od.order_id = $order_id");
                            if ($dres && mysqli_num_rows($dres) > 0):
                                while ($d = mysqli_fetch_assoc($dres)):
                                    // giá an toàn
                                    $row_price = (float) ($d['price_at_purchase'] ?? $d['price'] ?? 0);
                                    $row_qty = (int) ($d['quantity'] ?? 0);
                                    $row_sub = $row_price * $row_qty;
                                    ?>
                                    <div class="d-flex align-items-center py-2 border-bottom">
                                        <div style="width:84px;">
                                            <img src="images/<?= htmlspecialchars($d['image'] ?? '') ?>"
                                                style="height:64px;object-fit:contain;">
                                        </div>
                                        <div class="flex-grow-1 ms-3">
                                            <div class="fw-semibold"><?= htmlspecialchars($d['name'] ?? 'Sản phẩm') ?></div>
                                            <div class="text-muted small">Số lượng: <?= $row_qty ?> &nbsp; • &nbsp; Giá:
                                                <?= number_format($row_price) ?> VND
                                            </div>
                                        </div>
                                        <div class="text-end" style="min-width:140px;">
                                            <div class="fw-bold"><?= number_format($row_sub) ?> VND</div>
                                        </div>
                                    </div>
                                <?php endwhile;
                            else: ?>
                                <div class="text-muted">Không có chi tiết cho đơn này.</div>
                            <?php endif; ?>
                        </div>

                        <div class="card-footer d-flex justify-content-between align-items-center">
                            <div>
                                <!-- Form Mua Lại: gửi order_id tới cart_action.php để thêm toàn bộ sản phẩm của đơn vào giỏ -->
                                <form method="post" action="cart_action.php" style="display:inline;">
                                    <input type="hidden" name="action" value="reorder">
                                    <input type="hidden" name="order_id" value="<?= $order_id ?>">
                                    <button type="submit" class="btn btn-outline-secondary btn-sm">Mua Lại</button>
                                </form>
                                <a href="#" class="btn btn-light btn-sm ms-2">Liên Hệ Người Bán</a>
                            </div>
                            <div class="text-end">
                                <div class="small text-muted">Thành tiền</div>
                                <div class="fw-bold text-danger"><?= number_format($total_raw) ?> VND</div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </main>
    </div>
</div>

<!-- NEW: scroll to highlighted order and temporary effect -->
<script>
    document.addEventListener('DOMContentLoaded', function () {
        var highlightId = <?= json_encode($highlight_id) ?>;
        if (highlightId && highlightId > 0) {
            var el = document.getElementById('order-' + highlightId);
            if (el) {
                // scroll into view
                el.scrollIntoView({ behavior: 'smooth', block: 'center' });
                // add temporary glow
                el.classList.add('shadow-lg');
                setTimeout(function () {
                    el.classList.remove('shadow-lg');
                }, 3000);
            }
        }
    });
</script>

<!-- Thêm CSS nhỏ để giống layout mẫu -->
<style>
    @media (min-width: 992px) {
        .card-header .badge {
            font-size: 0.85rem;
            padding: .45em .6em;
        }
    }

    .card .card-body img {
        border-radius: 6px;
        background: #fff;
    }

    .list-group-item.active {
        background: linear-gradient(90deg, #ff7043, #ff6b6b);
        border-color: rgba(0, 0, 0, 0.05);
        color: #fff;
    }
</style>