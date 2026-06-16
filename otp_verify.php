<?php
session_start();

// Check if user came from registration
if (!isset($_SESSION['pending_user_id']) || !isset($_SESSION['otp'])) {
    header("Location: second.php");
    exit();
}

// Check if OTP expired
if (time() > $_SESSION['otp_expire']) {
    $_SESSION['reg_errors']['general'] = "❌ OTP has expired. Please register again.";
    unset($_SESSION['pending_user_id'], $_SESSION['otp'], $_SESSION['otp_expire']);
    header("Location: second.php");
    exit();
}

$errors = [];
$success_msg = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify OTP
    if (isset($_POST['otp'])) {
        $entered_otp = trim($_POST['otp'] ?? '');
        
        if (empty($entered_otp)) {
            $errors['otp'] = "OTP is required";
        } elseif (!is_numeric($entered_otp) || strlen($entered_otp) !== 6) {
            $errors['otp'] = "Invalid OTP format. Must be 6 digits.";
        } else {
            if ($entered_otp == $_SESSION['otp']) {
                // OTP verified - update user as verified
                $conn = new mysqli("localhost", "root", "", "bloodlink");
                if (!$conn->connect_error) {
                    $stmt = $conn->prepare("UPDATE users SET is_verified = 1 WHERE id = ?");
                    $stmt->bind_param("i", $_SESSION['pending_user_id']);
                    
                    if ($stmt->execute()) {
                        // Set session for logged in user
                        $_SESSION['user_id'] = $_SESSION['pending_user_id'];
                        $_SESSION['username'] = $_SESSION['pending_username'];
                        $_SESSION['email'] = $_SESSION['pending_email'];
                        $_SESSION['fullname'] = $_SESSION['pending_fullname'];
                        $_SESSION['is_verified'] = true;
                        
                        // Clear pending data
                        unset(
                            $_SESSION['pending_user_id'], 
                            $_SESSION['pending_username'],
                            $_SESSION['pending_email'], 
                            $_SESSION['pending_fullname'],
                            $_SESSION['otp'], 
                            $_SESSION['otp_expire']
                        );
                        
                        $stmt->close();
                        $conn->close();
                        
                        header("Location: First.php");
                        exit();
                    }
                    $stmt->close();
                }
                $conn->close();
                
                $errors['otp'] = "Verification failed. Please try again.";
            } else {
                $errors['otp'] = "Invalid OTP. Please try again.";
            }
        }
    }
    
    // Resend OTP
    if (isset($_POST['resend_otp'])) {
        $new_otp = rand(100000, 999999);
        $_SESSION['otp'] = $new_otp;
        $_SESSION['otp_expire'] = time() + 300;
        
        include "send_otp.php";
        $email_sent = send_otp_email($_SESSION['pending_email'], $new_otp);
        
        if ($email_sent) {
            $success_msg = "✅ New OTP has been sent to your email!";
        } else {
            $errors['otp'] = "❌ Failed to send OTP. Please try again.";
        }
    }

    // Back to registration
    if (isset($_POST['back_to_register'])) {
        // Clear session data and redirect to registration
        unset(
            $_SESSION['pending_user_id'], 
            $_SESSION['pending_username'],
            $_SESSION['pending_email'], 
            $_SESSION['pending_fullname'],
            $_SESSION['otp'], 
            $_SESSION['otp_expire']
        );
        header("Location: second.php");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify OTP - Blood_Link</title>
    <style>
        body {
            font-family: 'Arial', sans-serif;
            background: linear-gradient(to right, #9fe6f5, #3f7172);
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
        }
        .otp-container {
            background-color: #5a5151ff;
            padding: 40px 30px;
            border-radius: 15px;
            box-shadow: 0 10px 25px rgba(33, 33, 56, 0.1);
            width: 400px;
            text-align: center;
            color: white;
        }
        .email-info {
            background: rgba(255, 255, 255, 0.1);
            padding: 15px;
            border-radius: 8px;
            margin: 15px 0;
            border-left: 4px solid #36a3e1;
        }
        input:focus {
            outline: none;
            border-color: #ff0505 !important;
            box-shadow: 0 0 10px rgba(255, 5, 5, 0.3);
        }
        .btn-primary {
            width: 100%; 
            padding: 15px; 
            margin: 10px 0; 
            background: linear-gradient(45deg, #ea0b0b, #2766b2); 
            color: #ffffff; 
            border: none; 
            border-radius: 10px; 
            font-size: 1.1rem; 
            cursor: pointer; 
            font-weight: bold; 
            transition: all 0.3s;
        }
        .btn-secondary {
            width: 100%; 
            padding: 12px; 
            margin: 10px 0; 
            background-color: transparent; 
            border: 2px solid #5c8495; 
            color: #ffffff; 
            border-radius: 8px; 
            font-size: 1rem; 
            cursor: pointer; 
            transition: all 0.3s;
        }
        .btn-back {
            width: 100%; 
            padding: 12px; 
            margin: 10px 0; 
            background-color: transparent; 
            border: 2px solid #ff9500; 
            color: #ff9500; 
            border-radius: 8px; 
            font-size: 1rem; 
            cursor: pointer; 
            transition: all 0.3s;
        }
        button:hover {
            opacity: 0.9;
            transform: translateY(-2px);
        }
        .button-group {
            display: flex;
            gap: 10px;
            margin-top: 10px;
        }
        .button-group form {
            flex: 1;
        }
    </style>
</head>
<body>
    <div class="otp-container">
        <h2><span style="color: #ea0b0b;">Verify</span> <span style="color: #2766b2;">OTP</span></h2>
        
        <?php if (!empty($success_msg)): ?>
            <div style="color: #05ff05; background: rgba(5,255,5,0.1); padding: 12px; border-radius: 8px; margin: 15px 0; border: 1px solid #05ff05;">
                <?= $success_msg ?>
            </div>
        <?php endif; ?>

        <div class="email-info">
            <strong>📧 Verification Code Sent To:</strong><br>
            <?= htmlspecialchars($_SESSION['pending_email']) ?>
        </div>

        <div style="margin: 20px 0; font-size: 0.9rem; color: #ddd; line-height: 1.5;">
            We've sent a 6-digit verification code to your email address.<br>
            Please check your inbox and enter the code below to verify your account.
        </div>

        <form method="POST">
            <input type="text" name="otp" placeholder="Enter 6-digit OTP" maxlength="6" required 
                   pattern="[0-9]{6}" title="Enter 6-digit OTP" 
                   style="width: 100%; padding: 15px; margin: 15px 0; border: 2px solid #36a3e1; border-radius: 10px; font-size: 1.3rem; text-align: center; letter-spacing: 8px; box-sizing: border-box; background: rgba(255,255,255,0.1); color: white;">
            
            <?php if (!empty($errors['otp'])): ?>
                <div style="color: #ff0505; background: rgba(255,5,5,0.1); padding: 12px; border-radius: 8px; margin: 15px 0; border: 1px solid #ff0505;">
                    ❌ <?= $errors['otp'] ?>
                </div>
            <?php endif; ?>

            <button type="submit" class="btn-primary">
                ✅ Verify OTP
            </button>
        </form>

        <div class="button-group">
            <form method="POST">
                <button type="submit" name="resend_otp" class="btn-secondary">
                    🔄 Resend OTP
                </button>
            </form>

            <form method="POST">
                <button type="submit" name="back_to_register" class="btn-back" onclick="return confirm('Are you sure you want to go back? Your registration progress will be lost.')">
                    ← Back to Registration
                </button>
            </form>
        </div>

        <div style="margin-top: 20px; font-size: 0.8rem; color: #aaa;">
            ⏰ OTP expires in: <strong id="countdown" style="color: #ffeb3b;">5:00</strong>
        </div>
    </div>

    <script>
        let timeLeft = 300;
        const countdownElement = document.getElementById('countdown');
        
        function updateCountdown() {
            const minutes = Math.floor(timeLeft / 60);
            const seconds = timeLeft % 60;
            countdownElement.textContent = `${minutes}:${seconds.toString().padStart(2, '0')}`;
            
            if (timeLeft > 0) {
                timeLeft--;
                setTimeout(updateCountdown, 1000);
            } else {
                countdownElement.textContent = "Expired!";
                countdownElement.style.color = "#ff0505";
                
                // Show expired message
                setTimeout(() => {
                    alert('OTP has expired. Please resend OTP.');
                }, 1000);
            }
        }
        updateCountdown();
        
        // Auto-focus on OTP input
        document.querySelector('input[name="otp"]').focus();

        // Prevent form resubmission on page refresh
        if (window.history.replaceState) {
            window.history.replaceState(null, null, window.location.href);
        }
    </script>
</body>
</html>