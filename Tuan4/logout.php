<?php

session_start();
$_SESSION = [];
session_destroy();
// Xoá cookie nếu đã set
setcookie("username", "", time() - 3600, "/");
header("Location: login.php");
exit;
?>