<?php
session_start();

if (!isset($_SESSION['pending_user_id'])) {
    header("Location: second.php");
    exit();
}

// Generate new OTP
$new_otp = rand(100000, 999999);

// Update session
$_SESSION['otp'] = $new_otp;
$_SESSION['otp_expire'] = time() + 300;

// Resend email
include "send_otp.php";

header("Location: otp_verify.php?resent=1");
exit();
?>