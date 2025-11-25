<?php
include "config.php";
session_start();

// Khởi tạo biến tránh warnings
$error = "";
$success = "";
$username = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $confirm = trim($_POST['confirm'] ?? '');

    if ($username === '' || $password === '' || $confirm === '') {
        $error = "Vui lòng điền đầy đủ thông tin.";
    } elseif (!preg_match('/^[a-zA-Z0-9]+$/', $username)) {
        $error = "Tên đăng nhập chỉ chứa ký tự a-z, A-Z, 0-9.";
    } elseif ($password !== $confirm) {
        $error = "Mật khẩu và xác nhận mật khẩu không khớp.";
    } elseif (strlen($password) < 3) {
        $error = "Mật khẩu ít nhất 3 ký tự.";
    } else {
        // kiểm tra tồn tại username
        $stmt = mysqli_prepare($conn, "SELECT id FROM users WHERE username = ?");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "s", $username);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_store_result($stmt);
            if (mysqli_stmt_num_rows($stmt) > 0) {
                $error = "Tên đăng nhập đã tồn tại.";
                mysqli_stmt_close($stmt);
            } else {
                mysqli_stmt_close($stmt);
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $ins = mysqli_prepare($conn, "INSERT INTO users (username, password) VALUES (?, ?)");
                if ($ins) {
                    mysqli_stmt_bind_param($ins, "ss", $username, $hash);
                    if (mysqli_stmt_execute($ins)) {
                        $success = "Đăng ký thành công. Bạn đã đăng nhập.";
                        $_SESSION['username'] = $username;
                        // Lưu user_id nếu có
                        $_SESSION['user_id'] = mysqli_insert_id($conn);
                        mysqli_stmt_close($ins);
                        header("Refresh:1; url=list.php");
                        exit;
                    } else {
                        $error = "Lỗi khi tạo tài khoản.";
                        mysqli_stmt_close($ins);
                    }
                } else {
                    $error = "Lỗi hệ thống, vui lòng thử lại.";
                }
            }
        } else {
            $error = "Lỗi hệ thống, vui lòng thử lại.";
        }
    }
}
?>
<!doctype html>
<html lang="vi">

<head>
    <meta charset="utf-8">
    <title>Đăng ký</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">
    <div class="container">
        <div class="row justify-content-center" style="min-height:80vh; align-items:center;">
            <div class="col-md-6 col-lg-5">
                <div class="card shadow-sm">
                    <div class="card-body p-4">
                        <h4 class="card-title mb-3 text-center">Tạo tài khoản</h4>

                        <?php if ($error): ?>
                            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                        <?php endif; ?>
                        <?php if ($success): ?>
                            <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
                        <?php endif; ?>

                        <form method="post" action="">
                            <div class="mb-3">
                                <label class="form-label">Tên đăng nhập</label>
                                <input type="text" name="username" class="form-control"
                                    value="<?= htmlspecialchars($username) ?>" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Mật khẩu</label>
                                <input type="password" name="password" class="form-control" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Xác nhận mật khẩu</label>
                                <input type="password" name="confirm" class="form-control" required>
                            </div>

                            <div class="d-grid">
                                <button type="submit" class="btn btn-success">Đăng ký</button>
                            </div>
                        </form>

                        <hr>

                        <div class="text-center">
                            <small>Đã có tài khoản? <a href="login.php">Đăng nhập</a></small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>