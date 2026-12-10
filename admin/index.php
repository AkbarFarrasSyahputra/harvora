<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$isLoggedIn = isset($_SESSION["user_id"]);
$userRole   = strtolower(trim($_SESSION["user_role"] ?? $_SESSION["role"] ?? ""));

if ($isLoggedIn && $userRole === "admin") {
    header("Location: admin-verify.php");
} else {
    header("Location: admin-login.php");
}
exit;
