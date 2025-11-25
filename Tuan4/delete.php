<?php
// NEW: chỉ admin mới được truy cập
if (session_status() == PHP_SESSION_NONE)
    session_start();
if (!isset($_SESSION['username']) || $_SESSION['username'] !== 'admin') {
    header('Location: list.php');
    exit;
}

include "config.php";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['id'] ?? 0);
    if ($id > 0) {
        $res = mysqli_query($conn, "SELECT image FROM product WHERE id = $id");
        $row = mysqli_fetch_assoc($res);
        if ($row) {
            $img = $row['image'];
            mysqli_query($conn, "DELETE FROM product WHERE id = $id");
            $imgPath = __DIR__ . '/images/' . $img; // thêm '/'
            if (!empty($img) && file_exists($imgPath)) {
                @unlink($imgPath);
            }
        }
    }
}
header("Location: list.php");
exit;