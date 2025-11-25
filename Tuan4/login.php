<?php
session_start();
include "config.php";

// Khởi tạo biến
$error = "";
$username = "";

// --- NEW: kiểm tra cột email của bảng users ---
$users_cols = [];
$uc = mysqli_query($conn, "SHOW COLUMNS FROM `users`");
if ($uc) {
    while ($r = mysqli_fetch_assoc($uc))
        $users_cols[] = $r['Field'];
}
$users_has_email = in_array('email', $users_cols);
// --- END NEW ---

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($username === '' || $password === '') {
        $error = "Vui lòng nhập tên và mật khẩu.";
    } elseif (!preg_match('/^[a-zA-Z0-9]+$/', $username)) {
        $error = "Tên đăng nhập chỉ chứa ký tự a-z, A-Z, 0-9.";
    } else {
        // build query depending on email column
        if ($users_has_email) {
            $stmt = mysqli_prepare($conn, "SELECT id, password, email FROM users WHERE username = ?");
        } else {
            $stmt = mysqli_prepare($conn, "SELECT id, password FROM users WHERE username = ?");
        }

        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "s", $username);
            mysqli_stmt_execute($stmt);
            if ($users_has_email) {
                mysqli_stmt_bind_result($stmt, $id, $hash, $email);
                if (mysqli_stmt_fetch($stmt)) {
                    if (password_verify($password, $hash)) {
                        $_SESSION['username'] = $username;
                        $_SESSION['user_id'] = $id;
                        if (!empty($email))
                            $_SESSION['email'] = $email;
                        mysqli_stmt_close($stmt);
                        header("Location: list.php");
                        exit;
                    } else {
                        $error = "Sai mật khẩu.";
                    }
                } else {
                    $error = "Tài khoản không tồn tại.";
                }
            } else {
                mysqli_stmt_bind_result($stmt, $id, $hash);
                if (mysqli_stmt_fetch($stmt)) {
                    if (password_verify($password, $hash)) {
                        $_SESSION['username'] = $username;
                        $_SESSION['user_id'] = $id;
                        mysqli_stmt_close($stmt);
                        header("Location: list.php");
                        exit;
                    } else {
                        $error = "Sai mật khẩu.";
                    }
                } else {
                    $error = "Tài khoản không tồn tại.";
                }
            }
            mysqli_stmt_close($stmt);
        } else {
            $error = "Lỗi hệ thống, vui lòng thử lại sau.";
        }
    }
}
?>
<!doctype html>
<html lang="vi">

<head>
    <meta charset="utf-8">
    <title>Đăng nhập</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">
    <div class="container">
        <div class="row justify-content-center" style="min-height:80vh; align-items:center;">
            <div class="col-md-6 col-lg-5">
                <div class="card shadow-sm">
                    <div class="card-body p-4">
                        <h4 class="card-title mb-3 text-center">Đăng nhập</h4>

                        <?php if ($error): ?>
                            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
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

                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary">Đăng nhập</button>
                            </div>
                        </form>

                        <hr>

                        <div class="text-center">
                            <small>Chưa có tài khoản? <a href="register.php">Đăng ký</a></small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>