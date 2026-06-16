<?php
session_start();
$conn = new mysqli("localhost", "root", "", "bloodlink");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

// Check login
if (!isset($_SESSION['user_id'])) {
    echo "<p style='color:red;'>You must login first.</p>";
    echo "<a href='Login.php'>Go to Login</a>";
    exit();
}

$user_id = $_SESSION['user_id'];

// Fetch only USER information
$stmt = $conn->prepare("
    SELECT fullname, email, username 
    FROM users 
    WHERE id = ?
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

$message = "";
$message_type = ""; // success or error

// ------ UPDATE USER ------
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $fullname = trim($_POST['fullname']);
    $email    = trim($_POST['email']);
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    // Basic validation
    if (empty($fullname) || empty($email) || empty($username)) {
        $message = "All fields are required!";
        $message_type = "error";
    } else {
        // If password changed
        if (!empty($password)) {
            // Password strength validation
            if (strlen($password) < 8) {
                $message = "Password must be at least 8 characters long!";
                $message_type = "error";
            } elseif (!preg_match('/[A-Z]/', $password)) {
                $message = "Password must contain at least one uppercase letter!";
                $message_type = "error";
            } elseif (!preg_match('/[a-z]/', $password)) {
                $message = "Password must contain at least one lowercase letter!";
                $message_type = "error";
            } elseif (!preg_match('/[0-9]/', $password)) {
                $message = "Password must contain at least one number!";
                $message_type = "error";
            } else {
                $hashed = password_hash($password, PASSWORD_DEFAULT);
                $update = $conn->prepare("
                    UPDATE users 
                    SET fullname = ?, email = ?, username = ?, password = ?
                    WHERE id = ?
                ");
                $update->bind_param("ssssi", $fullname, $email, $username, $hashed, $user_id);
                
                if ($update->execute()) {
                    $message = "✅ Profile updated successfully! Password has been changed.";
                    $message_type = "success";
                } else {
                    $message = "Error updating profile: " . $conn->error;
                    $message_type = "error";
                }
            }
        } else {
            // If password not changed
            $update = $conn->prepare("
                UPDATE users 
                SET fullname = ?, email = ?, username = ?
                WHERE id = ?
            ");
            $update->bind_param("sssi", $fullname, $email, $username, $user_id);
            
            if ($update->execute()) {
                $message = "✅ Profile updated successfully!";
                $message_type = "success";
            } else {
                $message = "Error updating profile: " . $conn->error;
                $message_type = "error";
            }
        }

        // Re-fetch updated data only if update was successful
        if ($message_type === "success") {
            $stmt->execute();
            $user = $stmt->get_result()->fetch_assoc();
        }
    }
}

//  Logout 
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: Index.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Blood_Link - Profile</title>
<link rel="stylesheet" href="Index.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">

<style>
/*  Global Reset */
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
}

body {
    background: linear-gradient(135deg, #f5f7fa 0%, #e4e8f0 100%);
    min-height: 100vh;
}

/* Navbar Styles */
.navbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0 30px;
    background: linear-gradient(135deg, #b71c1c 0%, #8b0000 100%);
    height: 70px;
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    width: 100%;
    z-index: 1000;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
}

.navbar-center {
    flex: 1;
    text-align: center;
}

.navbar-center h2 {
    color: white;
    margin: 0;
    font-size: 24px;
    font-weight: 700;
    text-shadow: 0 2px 4px rgba(0,0,0,0.2);
}

.navbar-right {
    display: flex;
    align-items: center;
    gap: 15px;
}

.be-donor-btn {
    background: white;
    color: #b71c1c;
    padding: 10px 20px;
    border-radius: 8px;
    text-decoration: none;
    font-weight: bold;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    gap: 8px;
    white-space: nowrap;
    box-shadow: 0 3px 8px rgba(0,0,0,0.2);
}

.be-donor-btn:hover {
    background: #ffebee;
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
}

/*  Profile Page Custom  */
.profile-container {
    display: flex;
    justify-content: center;
    padding: 30px 20px;
    margin-top: 90px;
    margin-bottom: 30px;
    width: 100%;
}

.profile-card {
    background: white;
    border-radius: 15px;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
    padding: 40px;
    width: 100%;
    max-width: 500px;
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    border-top: 6px solid #b71c1c;
    position: relative;
    overflow: hidden;
}

.profile-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 6px;
    background: linear-gradient(90deg, #b71c1c, #8b0000);
}

.profile-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 15px 35px rgba(0, 0, 0, 0.15);
}

.card-header {
    text-align: center;
    margin-bottom: 30px;
    padding-bottom: 20px;
    border-bottom: 2px solid #f0f0f0;
}

.card-header h2 {
    color: #b71c1c;
    font-size: 28px;
    margin: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 15px;
}

.card-header i {
    font-size: 28px;
}

.form-group { 
    margin-bottom: 25px; 
    width: 100%;
}

.form-group label {
    display: block;
    font-weight: 600;
    margin-bottom: 10px;
    color: #333;
    font-size: 16px;
    display: flex;
    align-items: center;
    gap: 8px;
}

.form-group label i {
    color: #b71c1c;
    font-size: 16px;
}

.form-group input {
    width: 100%;
    padding: 14px 18px;
    border: 2px solid #e0e0e0;
    border-radius: 8px;
    font-size: 16px;
    transition: all 0.3s;
    background: #fafafa;
}

.form-group input:focus {
    border-color: #b71c1c;
    background: white;
    outline: none;
    box-shadow: 0 0 0 3px rgba(183, 28, 28, 0.1);
}

.form-group input::placeholder {
    color: #999;
}

.password-requirements {
    background: #f8f9fa;
    padding: 15px;
    border-radius: 8px;
    margin-top: 10px;
    border-left: 4px solid #2196f3;
    font-size: 14px;
    color: #555;
}

.password-requirements h4 {
    color: #2196f3;
    margin-top: 0;
    margin-bottom: 10px;
    font-size: 15px;
    display: flex;
    align-items: center;
    gap: 8px;
}

.password-requirements ul {
    margin: 0;
    padding-left: 20px;
}

.password-requirements li {
    margin-bottom: 5px;
    line-height: 1.5;
}

.password-requirements .requirement-met {
    color: #4caf50;
    font-weight: 600;
}

.password-requirements .requirement-not-met {
    color: #f44336;
}

.btn-container {
    text-align: center;
    margin-top: 30px;
    width: 100%;
}

.btn-update {
    background: linear-gradient(135deg, #b71c1c 0%, #8b0000 100%);
    color: white;
    border: none;
    padding: 16px 45px;
    border-radius: 8px;
    cursor: pointer;
    font-size: 18px;
    font-weight: 700;
    transition: all 0.3s ease;
    box-shadow: 0 5px 15px rgba(183, 28, 28, 0.3);
    width: 100%;
    max-width: 300px;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 12px;
    position: relative;
    overflow: hidden;
}

.btn-update:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 20px rgba(183, 28, 28, 0.4);
}

.btn-update:active {
    transform: translateY(-1px);
}

/* Toast Notification */
.toast {
    position: fixed;
    top: 100px;
    right: 30px;
    padding: 20px 30px;
    border-radius: 12px;
    color: white;
    font-weight: 700;
    box-shadow: 0 10px 25px rgba(0,0,0,0.2);
    opacity: 0;
    transform: translateX(100px);
    transition: all 0.5s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    z-index: 9999;
    min-width: 300px;
    max-width: 400px;
    display: flex;
    align-items: center;
    gap: 15px;
    font-size: 16px;
}

.toast.show { 
    opacity: 1; 
    transform: translateX(0); 
}

.toast.success { 
    background: linear-gradient(135deg, #4caf50 0%, #2e7d32 100%); 
    border-left: 6px solid #2e7d32;
}

.toast.error { 
    background: linear-gradient(135deg, #f44336 0%, #c62828 100%); 
    border-left: 6px solid #c62828;
}

.toast i {
    font-size: 22px;
}

/* Message styles */
.message {
    text-align: center;
    padding: 15px 20px;
    margin: 20px auto;
    margin-top: 100px;
    border-radius: 8px;
    font-weight: bold;
    width: calc(100% - 40px);
    max-width: 500px;
    border-left: 4px solid;
}

.success-message {
    background-color: #e8f5e9;
    color: #2e7d32;
    border-left-color: #4caf50;
}

.error-message {
    background-color: #ffebee;
    color: #c62828;
    border-left-color: #f44336;
}

/* Sidebar */
.sidebar {
    background: linear-gradient(135deg, #1a1a1a 0%, #2d2d2d 100%);
}

/* Footer fix */
.footer {
    width: 100%;
    max-width: 100%;
    overflow-x: hidden;
    background: #2c3e50;
    color: white;
    padding: 40px 20px 20px;
    margin-top: 50px;
}

.footer-container {
    max-width: 1200px;
    margin: 0 auto;
    display: flex;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 30px;
}

.footer-about, .footer-contact {
    flex: 1;
    min-width: 300px;
}

.footer-contact h3, .footer-about h3 {
    color: #ecf0f1;
    margin-bottom: 15px;
    font-size: 20px;
}

.footer-social {
    display: flex;
    gap: 15px;
    margin-top: 15px;
}

.footer-social a {
    color: white;
    background: #34495e;
    width: 40px;
    height: 40px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.3s;
}

.footer-social a:hover {
    background: #b71c1c;
    transform: translateY(-3px);
}

.footer-bottom {
    text-align: center;
    margin-top: 30px;
    padding-top: 20px;
    border-top: 1px solid #34495e;
    color: #bdc3c7;
    font-size: 14px;
}

/* Responsive  */
@media (max-width: 992px) {
    .navbar {
        padding: 0 20px;
        height: 65px;
    }
    
    .navbar-center h2 {
        font-size: 22px;
    }
    
    .profile-container {
        margin-top: 85px;
        padding: 20px;
    }
    
    .profile-card {
        padding: 30px;
    }
}

@media (max-width: 768px) {
    .navbar {
        flex-direction: column;
        height: auto;
        padding: 15px;
        gap: 15px;
        text-align: center;
    }
    
    .navbar-center {
        order: 1;
        width: 100%;
    }
    
    .navbar-center h2 {
        font-size: 20px;
    }
    
    .navbar-right {
        order: 2;
        width: 100%;
        justify-content: center;
        flex-wrap: wrap;
    }
    
    .be-donor-btn {
        padding: 8px 16px;
        font-size: 14px;
    }
    
    .profile-container {
        margin-top: 130px;
        padding: 15px;
    }
    
    .profile-card {
        padding: 25px;
    }
    
    .card-header h2 {
        font-size: 24px;
    }
    
    .btn-update {
        padding: 14px 35px;
        font-size: 16px;
        max-width: 100%;
    }
    
    .footer-container {
        flex-direction: column;
        gap: 20px;
    }
    
    .toast {
        left: 20px;
        right: 20px;
        max-width: calc(100% - 40px);
    }
}

@media (max-width: 480px) {
    .profile-card {
        padding: 20px;
    }
    
    .card-header h2 {
        font-size: 22px;
        flex-direction: column;
        gap: 10px;
    }
    
    .form-group input {
        padding: 12px 15px;
        font-size: 15px;
    }
    
    .be-donor-btn {
        padding: 6px 12px;
        font-size: 13px;
    }
    
    .navbar {
        padding: 12px 15px;
    }
    
    .navbar-center h2 {
        font-size: 18px;
    }
    
    .password-requirements {
        padding: 12px;
        font-size: 13px;
    }
}

/* Ensure wrapper doesn't cause overflow */
.wrapper {
    width: 100%;
    max-width: 100%;
    overflow-x: hidden;
    position: relative;
}

/* Password strength indicator */
.password-strength {
    height: 6px;
    background: #eee;
    border-radius: 3px;
    margin-top: 8px;
    overflow: hidden;
    position: relative;
}

.strength-bar {
    height: 100%;
    width: 0%;
    background: #f44336;
    border-radius: 3px;
    transition: width 0.3s, background 0.3s;
}

.strength-text {
    font-size: 12px;
    color: #666;
    margin-top: 5px;
    text-align: right;
}
</style>
</head>

<body>

<!-- Sidebar Toggle -->
<input type="checkbox" id="menu-toggle" class="menu-toggle">
<label for="menu-toggle" class="menu">
    <i class="fa fa-bars"></i>
    <i class="fa fa-times"></i>
</label>

<!-- Sidebar -->
<div class="sidebar">
    <div id="logo"></div>
    <ul>
        <a href="First.php" class="bar"><i class="fa fa-home xxlarge"></i><p>HOME</p></a>
        <a href="Donor-list.php" class="bar"><i class="fa fa-th-list xxlarge"></i><p>Donor List</p></a>
        <a href="Search-Donor.php" class="bar"><i class="fa fa-users xxlarge"></i><p>Search Donor</p></a>
        <a href="Request-Blood.php" class="bar active"><i class="fa fa-tint xxlarge"></i><p>Request Blood</p></a>
        <a href="Profile.php" class="bar"><i class="fa fa-user xxlarge"></i><p>Profile</p></a>
    </ul>
</div>

<!-- Wrapper -->
<div class="wrapper">
    <!-- Navbar -->
    <div class="navbar">
        <div class="navbar-center">
            <h2><i class="fa fa-user-circle"></i> Update Your Profile</h2>
        </div>
        <div class="navbar-right">
            <a href="Donor_form.php" class="be-donor-btn" style="color: #27ae60;">
                <i class="fa fa-heart"></i> Be Donor
            </a>
            <a href="?logout=true" class="be-donor-btn" style="color: #e74c3c;" onclick="return confirm('Are you sure you want to logout?')">
                <i class="fa fa-sign-out"></i> Logout
            </a>
        </div>
    </div>

    <!-- Message Display -->
    <?php if ($message): ?>
        <div class="message <?php echo $message_type === 'success' ? 'success-message' : 'error-message'; ?>">
            <?php echo $message; ?>
        </div>
    <?php endif; ?>

    <!-- Profile Form -->
    <form method="POST" id="profileForm">
        <div class="profile-container">
            <div class="profile-card">
                <div class="card-header">
                    <h2><i class="fa fa-user-circle"></i> User Information</h2>
                </div>

                <div class="form-group">
                    <label><i class="fa fa-user"></i> Full Name:</label>
                    <input type="text" name="fullname" value="<?= htmlspecialchars($user['fullname']) ?>" required>
                </div>

                <div class="form-group">
                    <label><i class="fa fa-envelope"></i> Email:</label>
                    <input type="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required>
                </div>

                <div class="form-group">
                    <label><i class="fa fa-user"></i> Username:</label>
                    <input type="text" name="username" value="<?= htmlspecialchars($user['username']) ?>" required>
                </div>

                <div class="form-group">
                    <label><i class="fa fa-lock"></i> Change Password (optional):</label>
                    <input type="password" name="password" id="password" placeholder="Enter new password" 
                           onkeyup="checkPasswordStrength(this.value)">
                    <div class="password-strength">
                        <div class="strength-bar" id="strengthBar"></div>
                    </div>
                    <div class="strength-text" id="strengthText">Password strength</div>
                    
                    <div class="password-requirements">
                        <h4><i class="fa fa-info-circle"></i> Password Requirements:</h4>
                        <ul>
                            <li id="reqLength" class="requirement-not-met">At least 8 characters long</li>
                            <li id="reqUppercase" class="requirement-not-met">At least one uppercase letter</li>
                            <li id="reqLowercase" class="requirement-not-met">At least one lowercase letter</li>
                            <li id="reqNumber" class="requirement-not-met">At least one number</li>
                        </ul>
                        <p style="margin-top: 10px; font-size: 13px; color: #666;">
                            <i class="fa fa-lightbulb-o"></i> Leave blank to keep current password
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <div class="btn-container">
            <button type="submit" class="btn-update" id="submitBtn">
                <i class="fa fa-save"></i> Update Profile
            </button>
        </div>
    </form>

    <!-- Footer -->
    <footer class="footer">
        <div class="footer-container">
            <div class="footer-about">
                <h3>About Us</h3>
                <p>Our goal is to ensure no life is lost due to blood shortage by connecting donors and recipients instantly.</p>
            </div>
            <div class="footer-contact">
                <h3>Contact</h3>
                <p>Email: info@bloodlink.com</p>
                <p>Phone: +880 1581108546</p>
                <p>Phone: +880 1858593121</p>
                <div class="footer-social">
                    <a href="#"><i class="fa fa-facebook"></i></a>
                    <a href="#"><i class="fa fa-twitter"></i></a>
                    <a href="#"><i class="fa fa-instagram"></i></a>
                    <a href="#"><i class="fa fa-linkedin"></i></a>
                </div>
            </div>
        </div>
        <div class="footer-bottom">
            <p>© 2025 Blood_Link — All Rights Reserved.</p>
        </div>
    </footer>
</div>

<!-- Toast Notification -->
<div id="toast" class="toast"></div>

<script>
// Password strength checker
function checkPasswordStrength(password) {
    let strength = 0;
    let requirements = {
        length: false,
        uppercase: false,
        lowercase: false,
        number: false
    };
    
    // Check length
    if (password.length >= 8) {
        strength += 25;
        requirements.length = true;
        document.getElementById('reqLength').className = 'requirement-met';
    } else {
        document.getElementById('reqLength').className = 'requirement-not-met';
    }
    
    // Check uppercase
    if (/[A-Z]/.test(password)) {
        strength += 25;
        requirements.uppercase = true;
        document.getElementById('reqUppercase').className = 'requirement-met';
    } else {
        document.getElementById('reqUppercase').className = 'requirement-not-met';
    }
    
    // Check lowercase
    if (/[a-z]/.test(password)) {
        strength += 25;
        requirements.lowercase = true;
        document.getElementById('reqLowercase').className = 'requirement-met';
    } else {
        document.getElementById('reqLowercase').className = 'requirement-not-met';
    }
    
    // Check number
    if (/[0-9]/.test(password)) {
        strength += 25;
        requirements.number = true;
        document.getElementById('reqNumber').className = 'requirement-met';
    } else {
        document.getElementById('reqNumber').className = 'requirement-not-met';
    }
    
    // Update strength bar
    const strengthBar = document.getElementById('strengthBar');
    const strengthText = document.getElementById('strengthText');
    
    strengthBar.style.width = strength + '%';
    
    if (strength === 0) {
        strengthBar.style.background = '#f44336';
        strengthText.textContent = 'Very Weak';
        strengthText.style.color = '#f44336';
    } else if (strength <= 50) {
        strengthBar.style.background = '#ff9800';
        strengthText.textContent = 'Weak';
        strengthText.style.color = '#ff9800';
    } else if (strength <= 75) {
        strengthBar.style.background = '#ffc107';
        strengthText.textContent = 'Good';
        strengthText.style.color = '#ffc107';
    } else {
        strengthBar.style.background = '#4caf50';
        strengthText.textContent = 'Strong';
        strengthText.style.color = '#4caf50';
    }
}

// Form validation
document.getElementById('profileForm').addEventListener('submit', function(e) {
    const password = document.getElementById('password').value;
    
    // Only validate if password is being changed
    if (password.trim() !== '') {
        // Check all requirements
        const hasLength = password.length >= 8;
        const hasUppercase = /[A-Z]/.test(password);
        const hasLowercase = /[a-z]/.test(password);
        const hasNumber = /[0-9]/.test(password);
        
        if (!hasLength || !hasUppercase || !hasLowercase || !hasNumber) {
            e.preventDefault();
            showToast('Password does not meet all requirements!', 'error');
            return false;
        }
    }
    
    // Show loading
    const submitBtn = document.getElementById('submitBtn');
    const originalText = submitBtn.innerHTML;
    submitBtn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Updating...';
    submitBtn.disabled = true;
    
    // Re-enable button after 3 seconds if submission fails
    setTimeout(() => {
        if (submitBtn.disabled) {
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalText;
        }
    }, 3000);
    
    return true;
});

// Toast notification function
function showToast(message, type) {
    const toast = document.getElementById('toast');
    const icon = type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle';
    
    toast.innerHTML = `
        <i class="fa ${icon}"></i>
        <span>${message}</span>
    `;
    toast.className = `toast show ${type}`;
    
    setTimeout(() => {
        toast.classList.remove('show');
    }, 5000);
}

// Show message from PHP if exists
<?php if ($message && $message_type === 'error'): ?>
window.addEventListener('load', function() {
    showToast('<?php echo addslashes($message); ?>', 'error');
});
<?php endif; ?>

// Auto focus on first input field
document.addEventListener('DOMContentLoaded', function() {
    document.querySelector('input[name="fullname"]').focus();
});
</script>

</body>
</html>