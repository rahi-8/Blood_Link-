<?php
session_start();
$conn = new mysqli("localhost", "root", "", "bloodlink");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

if (!isset($_SESSION['user_id'])) {
    echo "<p style='color:red;'>You must login first.</p>";
    echo "<a href='Login.php'>Go to Login</a>";
    exit();
}

$user_id = $_SESSION['user_id'];

$stmt = $conn->prepare("
    SELECT u.fullname, u.email, u.username, u.password,
           d.name, d.blood_group, d.phone, d.city, d.last_donation
    FROM users u
    LEFT JOIN donors d ON u.id = d.user_id
    WHERE u.id = ?
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

$message = "";
$phone_error = "";

// Update
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = $_POST['name'];
    $blood_group = $_POST['blood_group'];
    $phone = $_POST['phone'];
    $city = $_POST['city'];
    $last_donation = $_POST['last_donation'];

    // Phone number validation - check if phone already exists for another donor
    $check_phone = $conn->prepare("SELECT id FROM donors WHERE phone = ? AND user_id != ?");
    $check_phone->bind_param("si", $phone, $user_id);
    $check_phone->execute();
    $phone_result = $check_phone->get_result();

    if ($phone_result->num_rows > 0) {
        $phone_error = "This phone number is already registered by another donor!";
    } else {
        // Check donor
        $check = $conn->prepare("SELECT id FROM donors WHERE user_id = ?");
        $check->bind_param("i", $user_id);
        $check->execute();
        $result = $check->get_result();

        if ($result->num_rows > 0) {
            $update_donor = $conn->prepare("
                UPDATE donors 
                SET name=?, blood_group=?, phone=?, city=?, last_donation=? 
                WHERE user_id=?");
            $update_donor->bind_param("sssssi", $name, $blood_group, $phone, $city, $last_donation, $user_id);
            $update_donor->execute();
        } else {
            $insert_donor = $conn->prepare("
                INSERT INTO donors (user_id, name, blood_group, phone, city, last_donation) 
                VALUES (?, ?, ?, ?, ?, ?)");
            $insert_donor->bind_param("isssss", $user_id, $name, $blood_group, $phone, $city, $last_donation);
            $insert_donor->execute();
        }

        $message = "✅ Donor information updated successfully!";

        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Blood_Link - Donor Profile</title>
<link rel="stylesheet" href="Index.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
<style>
/* ===== Profile Page Custom ===== */
.profile-container {
    display: flex;
    justify-content: center;
    padding: 10px;
    margin-bottom: 20px;
}

.profile-card {
    background: white;
    border-radius: 12px;
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
    padding: 30px;
    width: 100%;
    max-width: 500px;
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    border-top: 4px solid #b71c1c;
}

.profile-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 12px 30px rgba(0, 0, 0, 0.15);
}

.card-header {
    text-align: center;
    margin-bottom: 25px;
    padding-bottom: 15px;
    border-bottom: 2px solid #f0f0f0;
}

.card-header h2 {
    color: #a20d0d;
    font-size: 26px;
    margin: 0;
}

.card-header i {
    font-size: 24px;
    margin-right: 10px;
    color: #b71c1c;
}

.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    font-weight: bold;
    margin-bottom: 8px;
    color: #333;
    font-size: 16px;
}

.form-group input, .form-group select {
    width: 100%;
    padding: 12px 15px;
    border: 1px solid #ddd;
    border-radius: 6px;
    font-size: 16px;
    transition: all 0.3s;
    box-sizing: border-box;
}

.form-group input:focus, .form-group select:focus {
    border-color: #b71c1c;
    outline: none;
    box-shadow: 0 0 0 2px rgba(183, 28, 28, 0.2);
}

.phone-error {
    color: #d32f2f;
    font-size: 14px;
    margin-top: 5px;
    display: block;
}

.btn-container {
    text-align: center;
    margin-top: 25px;
    width: 100%;
}

.btn-update {
    background: #b71c1c;
    color: white;
    border: none;
    padding: 14px 40px;
    border-radius: 6px;
    cursor: pointer;
    font-size: 18px;
    font-weight: bold;
    transition: all 0.3s ease;
    box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
    width: 100%;
    max-width: 300px;
}

.btn-update:hover {
    background: #a20d0d;
    transform: translateY(-2px);
    box-shadow: 0 6px 8px rgba(162, 13, 13, 0.3);
}

.message {
    text-align: center;
    padding: 15px;
    margin: 20px;
    border-radius: 6px;
    font-weight: bold;
}

.success {
    background-color: #e8f5e9;
    color: #2e7d32;
    border-left: 4px solid #4caf50;
}

.error {
    background-color: #ffebee;
    color: #c62828;
    border-left: 4px solid #f44336;
}

/* ===== Responsive ===== */
@media (max-width: 768px) {
    .profile-container {
        padding: 15px;
    }
    
    .profile-card {
        padding: 10px;
        max-width: 100%;
    }
    
    .card-header h2 {
        font-size: 22px;
    }
}

@media (max-width: 480px) {
    .profile-card {
        padding: 15px;
    }
    
    .card-header h2 {
        font-size: 20px;
    }
    
    .btn-update {
        padding: 12px 30px;
        font-size: 16px;
    }
    .text1{
        font-size: 15px;
    }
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
        <a href="First.php" class="bar">
            <i class="fa fa-home xxlarge"></i><p>HOME</p>
        </a>
        <a href="Donor-list.php" class="bar">
            <i class="fa fa-th-list xxlarge"></i><p>Donor List</p>
        </a>
        <a href="Search-Donor.php" class="bar">
            <i class="fa fa-users xxlarge"></i><p>Search Donor</p>
        </a>
        <a href="Profile.php" class="bar">
            <i class="fa fa-user xxlarge"></i><p>Profile</p>
        </a>
    </ul>
</div>

<!-- Wrapper -->
<div class="wrapper">
    <div class="navbar">
        <h2 style="color:white;" class="text1">Be a Donor and Save Lives</h2>
    </div>

    <?php if ($message): ?>
        <div class="message success"><?= $message ?></div>
    <?php endif; ?>

    <?php if ($phone_error): ?>
        <div class="message error"><?= $phone_error ?></div>
    <?php endif; ?>

    <form method="POST">
        <div class="profile-container">
            <!-- Donor Information Card -->
            <div class="profile-card">
                <div class="card-header">
                    <h2><i class="fa fa-heartbeat"></i> Donor Information</h2>
                </div>
                
                <div class="form-group">
                    <label for="name">Donor Name:</label>
                    <input type="text" id="name" name="name" value="<?= htmlspecialchars($user['name'] ?? '') ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="blood_group">Blood Group:</label>
                    <select id="blood_group" name="blood_group" required>
                        <option value="">Select Blood Group</option>
                        <?php
                        $blood_groups = ["A+", "A-", "B+", "B-", "O+", "O-", "AB+", "AB-"];
                        foreach ($blood_groups as $bg) {
                            $selected = ($user['blood_group'] == $bg) ? "selected" : "";
                            echo "<option value='$bg' $selected>$bg</option>";
                        }
                        ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="phone">Phone:</label>
                    <input type="tel" id="phone" name="phone" value="<?= htmlspecialchars($user['phone'] ?? '') ?>" pattern="01[0-9]{9}" placeholder="01XXXXXXXXX" required>
                    <?php if ($phone_error): ?>
                        <span class="phone-error"><?= $phone_error ?></span>
                    <?php endif; ?>
                </div>
                
                <div class="form-group">
                    <label for="city">City:</label>
                    <input type="text" id="city" name="city" value="<?= htmlspecialchars($user['city'] ?? '') ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="last_donation">Last Donation Date:</label>
                    <input type="date" id="last_donation" name="last_donation" value="<?= htmlspecialchars($user['last_donation'] ?? '') ?>" required>
                </div>
            </div>
        </div>
        
        <div class="btn-container">
            <button type="submit" class="btn-update">Update Donor Information</button>
        </div>
    </form>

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

<script>
// Set max date for last donation to today
document.addEventListener('DOMContentLoaded', function() {
    const today = new Date().toISOString().split('T')[0];
    document.getElementById("last_donation").setAttribute("max", today);
    
    // Phone validation
    const phoneInput = document.getElementById('phone');
    
    phoneInput.addEventListener('blur', function() {
        validatePhoneNumber(this.value);
    });
    
    function validatePhoneNumber(phone) {
        const phonePattern = /^01[0-9]{9}$/;
        
        if (!phonePattern.test(phone)) {
            showPhoneError('Please enter a valid phone number (01XXXXXXXXX)');
            return false;
        } else {
            clearPhoneError();
            return true;
        }
    }
    
    function showPhoneError(message) {
        let errorElement = document.querySelector('.phone-error');
        if (!errorElement) {
            errorElement = document.createElement('span');
            errorElement.className = 'phone-error';
            phoneInput.parentNode.appendChild(errorElement);
        }
        errorElement.textContent = message;
        phoneInput.style.borderColor = '#d32f2f';
    }
    
    function clearPhoneError() {
        const errorElement = document.querySelector('.phone-error');
        if (errorElement && !errorElement.textContent.includes('already registered')) {
            errorElement.remove();
            phoneInput.style.borderColor = '#ddd';
        }
    }
});
</script>
</body>
</html>