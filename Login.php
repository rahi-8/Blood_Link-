<?php
session_start();

// Database connection
$conn = new mysqli("localhost", "root", "", "bloodlink");
if ($conn->connect_error) {
    $_SESSION['login_errors'] = ['general' => 'Database connection failed. Please try later.'];
    header("Location: second.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email = trim($_POST['email'] ?? "");
    $password = trim($_POST['password'] ?? "");

    $_SESSION['old_email'] = $email;
    $_SESSION['login_errors'] = []; 

    // validation
    if ($email === "") $_SESSION['login_errors']['email'] = "Please enter your email.";
    if ($password === "") $_SESSION['login_errors']['password'] = "Please enter your password.";

    if (empty($_SESSION['login_errors'])) {

        // Admin Login
        $fixed_admin_email = "admin@bloodlink.com";
        $fixed_admin_password = "admin123";

        if ($email === $fixed_admin_email) {

            if ($password === $fixed_admin_password) {

                $_SESSION['user_id'] = 1;
                $_SESSION['username'] = 'admin';
                $_SESSION['fullname'] = 'Administrator';
                $_SESSION['role'] = 'admin';

                unset($_SESSION['login_errors'], $_SESSION['old_email']);
                header("Location: admin.php");
                exit();

            } else {
                $_SESSION['login_errors']['password'] = "❌ Wrong admin password!";
            }

        } else {

            // Regular user login - Check if user is verified
            $stmt = $conn->prepare("SELECT id, username, fullname, password, is_verified FROM users WHERE email = ?");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $res = $stmt->get_result();

            if ($res && $res->num_rows > 0) {

                $row = $res->fetch_assoc();

                // Check if user is verified
                if ($row['is_verified'] != 1) {
                    $_SESSION['login_errors']['general'] = "❌ Your account is not verified. Please complete OTP verification first.";
                    header("Location: second.php");
                    exit();
                }

                if (password_verify($password, $row['password'])) {

                    // ✅ Direct login for verified users (No OTP required)
                    $_SESSION['user_id'] = $row['id'];
                    $_SESSION['username'] = $row['username'];
                    $_SESSION['fullname'] = $row['fullname'];
                    $_SESSION['email'] = $email;
                    $_SESSION['is_verified'] = true;

                    unset($_SESSION['login_errors'], $_SESSION['old_email']);
                    
                    header("Location: First.php");
                    exit();

                } else {
                    $_SESSION['login_errors']['password'] = "❌ Wrong password!";
                }

            } else {
                $_SESSION['login_errors']['email'] = "❌ No account found with this email.";
            }
        }
    }

    header("Location: second.php");
    exit();
}

header("Location: second.php");
exit();
?>