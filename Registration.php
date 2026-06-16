<?php
session_start();

$conn = new mysqli("localhost", "root", "", "bloodlink");
if ($conn->connect_error) {
    $_SESSION['reg_errors']['general'] = "❌ Database connection failed.";
    $_SESSION['show_register'] = true;
    header("Location: second.php");
    exit();
}

// Collect POST data
$fullname = trim($_POST['fullname'] ?? '');
$email    = trim($_POST['regemail'] ?? '');
$username = trim($_POST['regusername'] ?? '');
$password = trim($_POST['regpassword'] ?? '');
$confpass = trim($_POST['confirmpass'] ?? '');

// Store old values
$_SESSION['old_reg'] = [
    'fullname' => $fullname,
    'email'    => $email,
    'username' => $username
];

// Required fields validation
$required = [
    'fullname'    => 'Full Name',
    'regemail'    => 'Email',
    'regusername' => 'Username',
    'regpassword' => 'Password',
    'confirmpass' => 'Confirm Password'
];

foreach ($required as $field => $label) {
    if (empty(trim($_POST[$field] ?? ''))) {
        $_SESSION['reg_errors'][$field] = "❌ {$label} is required!";
        $_SESSION['show_register'] = true;
        header("Location: second.php");
        exit();
    }
}

// Email validation
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['reg_errors']['regemail'] = "❌ Invalid email format!";
    $_SESSION['show_register'] = true;
    header("Location: second.php");
    exit();
}

// Password validation
if (strlen($password) < 6) {
    $_SESSION['reg_errors']['regpassword'] = "❌ Password must be at least 6 characters!";
    $_SESSION['show_register'] = true;
    header("Location: second.php");
    exit();
}

if ($password !== $confpass) {
    $_SESSION['reg_errors']['confirmpass'] = "❌ Passwords do not match!";
    $_SESSION['show_register'] = true;
    header("Location: second.php");
    exit();
}

// Check duplicate email
$chk = $conn->prepare("SELECT id FROM users WHERE email = ?");
$chk->bind_param("s", $email);
$chk->execute();
$res = $chk->get_result();
if ($res->num_rows > 0) {
    $_SESSION['reg_errors']['regemail'] = "❌ This email is already registered!";
    $_SESSION['show_register'] = true;
    header("Location: second.php");
    exit();
}
$chk->close();

// Check duplicate username
$chk2 = $conn->prepare("SELECT id FROM users WHERE username = ?");
$chk2->bind_param("s", $username);
$chk2->execute();
$res2 = $chk2->get_result();
if ($res2->num_rows > 0) {
    $_SESSION['reg_errors']['regusername'] = "❌ This username is already taken!";
    $_SESSION['show_register'] = true;
    header("Location: second.php");
    exit();
}
$chk2->close();

// Insert into database
$hashed = password_hash($password, PASSWORD_DEFAULT);

$ins = $conn->prepare("INSERT INTO users (fullname, email, username, password) VALUES (?, ?, ?, ?)");
$ins->bind_param("ssss", $fullname, $email, $username, $hashed);

if (!$ins->execute()) {
    $_SESSION['reg_errors']['general'] = "❌ Database error: " . $ins->error;
    $_SESSION['show_register'] = true;
    header("Location: second.php");
    exit();
}

$last_id = $conn->insert_id;
$ins->close();

// Generate OTP
$otp = rand(100000, 999999);

// Store in session
$_SESSION['pending_user_id']  = $last_id;
$_SESSION['pending_username'] = $username;
$_SESSION['pending_fullname'] = $fullname;
$_SESSION['pending_email']    = $email;
$_SESSION['otp']              = $otp;
$_SESSION['otp_expire']       = time() + 300; // 5 minutes

// Send OTP to user's email
include "send_otp.php";
$email_sent = send_otp_email($email, $otp);

if (!$email_sent) {
    // If email fails, delete the user and show error
    $del_stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
    $del_stmt->bind_param("i", $last_id);
    $del_stmt->execute();
    $del_stmt->close();
    
    $_SESSION['reg_errors']['general'] = "❌ Failed to send OTP email. Please try again.";
    $_SESSION['show_register'] = true;
    header("Location: second.php");
    exit();
}

// Clear form data
unset($_SESSION['old_reg'], $_SESSION['reg_errors'], $_SESSION['show_register']);

// Redirect to OTP verification
header("Location: otp_verify.php");
exit();

$conn->close();
?>