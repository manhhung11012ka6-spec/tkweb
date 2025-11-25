<?php 
include "config.php";
include "header.php";

$cart = $_SESSION['cart'] ?? [];
$totalAmount = 0;
?>

<div class="container my-5">
    <?php
    // Hiển thị thông báo từ session
    if (isset($_SESSION['message'])) {
        $message = $_SESSION['message'];
        echo "<div class='alert alert-{$message['type']} alert-dismissible fade show' role='alert'>";
        echo htmlspecialchars($message['text']);
        echo '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>';
        echo "</div>";
        unset($_SESSION['message']); // Xóa thông báo sau khi hiển thị
    }
    ?>
    <h2 class="fw-bold mb-4">🛒 Giỏ hàng của bạn</h2>

    <?php if (empty($cart)): ?>
        <div class="alert alert-info">Giỏ hàng của bạn đang trống. <a href="list.php">Bắt đầu mua sắm</a>!</div>
    <?php else: ?>
        
        <table class="table table-bordered align-middle">
            <thead class="table-light">
                <tr>
                    <th>Sản phẩm</th>
                    <th>Tên</th>
                    <th>Giá</th>
                    <th style="width: 120px;">Số lượng</th>
                    <th>Thành tiền</th>
                    <th>Xóa</th>
                </tr>
            </thead>
            <form action="cart_action.php" method="post">
                <input type="hidden" name="action" value="update">
                <tbody>
                    <?php
                    // Sửa nhỏ: Đảm bảo mảng product_ids không rỗng để tránh lỗi SQL
                    $product_ids = !empty($cart) ? array_keys($cart) : [0];
                    $sql = "SELECT * FROM product WHERE id IN (" . implode(',', $product_ids) . ")";
                    $result = mysqli_query($conn, $sql);
                    while ($row = mysqli_fetch_assoc($result)):
                        $quantity = $cart[$row['id']];
                        $subtotal = $row['price'] * $quantity;
                        $totalAmount += $subtotal;
                    ?>
                    <tr class="cart-item">
                        <td><img src="images/<?php echo $row['image']; ?>" width="80"></td>
                        <td><?php echo htmlspecialchars($row['name']); ?></td>
                        <td class="price" data-price="<?php echo $row['price']; ?>"><?php echo number_format($row['price']); ?> VND</td>
                        <td>
                            <div class="input-group" style="width: 120px;">
                                <button class="btn btn-outline-secondary btn-minus" type="button">-</button>
                                <input type="text" name="quantities[<?php echo $row['id']; ?>]" class="form-control text-center quantity-input" value="<?php echo $quantity; ?>" min="1" max="<?php echo $row['quantity']; ?>">
                                <button class="btn btn-outline-secondary btn-plus" type="button">+</button>
                            </div>
                        </td>
                        <td class="subtotal"><?php echo number_format($subtotal); ?> VND</td>
                        <td>
                            <a href="#" 
                               onclick="event.preventDefault(); document.getElementById('remove-form-<?php echo $row['id']; ?>').submit();" 
                               class="btn btn-danger btn-sm">X</a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="4" class="text-end fw-bold">Tổng cộng:</td>
                        <td colspan="2" class="fw-bold fs-5 text-danger" id="total-amount"><?php echo number_format($totalAmount); ?> VND</td>
                    </tr>
                </tfoot>
            </table>
            <div class="d-flex justify-content-end gap-2">
                <a href="cart_action.php?action=clear" class="btn btn-danger" onclick="return confirm('Bạn có chắc muốn xóa toàn bộ giỏ hàng?');">Xóa toàn bộ giỏ hàng</a>
                <button type="submit" class="btn btn-primary">Cập nhật giỏ hàng</button>
            </div>
        </form>

        <!-- Các form xóa ẩn sẽ được đặt ở đây, bên ngoài form cập nhật -->
        <?php
        mysqli_data_seek($result, 0); // Reset con trỏ của result set
        while ($row = mysqli_fetch_assoc($result)):
        ?>
            <form id="remove-form-<?php echo $row['id']; ?>" action="cart_action.php" method="post" style="display:none;">
                <input type="hidden" name="action" value="remove">
                <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
            </form>
        <?php endwhile; ?>


        <!-- Checkout Form -->
        <div class="card mt-5">
            <div class="card-header">
                <h4 class="mb-0">Thông tin thanh toán</h4>
            </div>
            <div class="card-body">
                <form action="place_order.php" method="post">
                    <div class="mb-3">
                        <label class="form-label">Họ và tên</label>
                        <input type="text" name="customer_name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Số điện thoại</label>
                        <input type="tel" name="customer_phone" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Địa chỉ</label>
                        <textarea name="customer_address" class="form-control" rows="3" required></textarea>
                    </div>
                    <button type="submit" class="btn btn-success w-100">Đặt hàng</button>
                </form>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Hàm để định dạng số sang kiểu tiền tệ Việt Nam
    function formatCurrency(number) {
        return number.toLocaleString('vi-VN') + ' VND';
    }

    // Hàm cập nhật tổng tiền
    function updateTotals() {
        let total = 0;
        document.querySelectorAll('.cart-item').forEach(item => {
            const price = parseFloat(item.querySelector('.price').dataset.price);
            const quantityInput = item.querySelector('.quantity-input');
            const quantity = parseInt(quantityInput.value);
            
            const subtotal = price * quantity;
            if (!isNaN(subtotal)) {
                total += subtotal;
                item.querySelector('.subtotal').textContent = formatCurrency(subtotal);
            }
        });
        
        document.getElementById('total-amount').textContent = formatCurrency(total);
    }

    // Thêm sự kiện cho các nút cộng/trừ và ô nhập liệu
    document.querySelectorAll('.cart-item').forEach(item => {
        const minusBtn = item.querySelector('.btn-minus');
        const plusBtn = item.querySelector('.btn-plus');
        const input = item.querySelector('.quantity-input');

        if (!minusBtn || !plusBtn || !input) return;

        minusBtn.addEventListener('click', function() {
            let currentValue = parseInt(input.value);
            if (currentValue > 1) {
                input.value = currentValue - 1;
                updateTotals(); // Cập nhật tổng tiền
            }
        });

        plusBtn.addEventListener('click', function() {
            let currentValue = parseInt(input.value);
            let maxValue = parseInt(input.max);
            if (currentValue < maxValue) {
                input.value = currentValue + 1;
                updateTotals(); // Cập nhật tổng tiền
            }
        });

        // Xử lý khi người dùng tự nhập số
        input.addEventListener('input', function() {
            let value = parseInt(input.value);
            let min = parseInt(input.min);
            let max = parseInt(input.max);
            if (isNaN(value) || value < min) {
                input.value = min;
            } else if (value > max) {
                input.value = max;
            }
            updateTotals(); // Cập nhật tổng tiền
        });
    });
});
</script>