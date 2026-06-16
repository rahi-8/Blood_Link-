<?php
session_start();

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database connection with auto-create tables
$servername = "localhost";
$username = "root";
$password = "";
$database = "bloodlink";

// First connect without database
$conn = new mysqli($servername, $username, $password);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Create database if not exists
$sql = "CREATE DATABASE IF NOT EXISTS $database";
$conn->query($sql);

// Now connect with database
$conn->select_db($database);

// Check if requests table exists, if not create it
$check_table = $conn->query("SHOW TABLES LIKE 'requests'");
if ($check_table->num_rows == 0) {
    // Create requests table
    $create_table = "CREATE TABLE requests (
        id INT PRIMARY KEY AUTO_INCREMENT,
        user_id INT,
        blood_group VARCHAR(5) NOT NULL,
        location VARCHAR(100) NOT NULL,
        hospital_name VARCHAR(100) NOT NULL,
        needed_date DATE NOT NULL,
        blood_bags VARCHAR(10) NOT NULL,
        reason TEXT NOT NULL,
        contact_number VARCHAR(20) NOT NULL,
        status VARCHAR(20) DEFAULT 'pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    
    if ($conn->query($create_table) === FALSE) {
        echo "Error creating table: " . $conn->error;
    }
}

// Check if request_replies table exists
$check_table = $conn->query("SHOW TABLES LIKE 'request_replies'");
if ($check_table->num_rows == 0) {
    $create_replies = "CREATE TABLE request_replies (
        id INT PRIMARY KEY AUTO_INCREMENT,
        request_id INT NOT NULL,
        reply_text TEXT NOT NULL,
        replied_by VARCHAR(20) DEFAULT 'admin',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    
    if ($conn->query($create_replies) === FALSE) {
        echo "Error creating replies table: " . $conn->error;
    }
}

// Check if user is logged in
$is_logged_in = isset($_SESSION['user_id']);
$user_id = $_SESSION['user_id'] ?? null;
$user_name = $_SESSION['user_name'] ?? '';
$user_phone = $_SESSION['user_phone'] ?? '';

$message = '';
$message_type = '';

// Handle form submission - BLOOD REQUEST
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Handle blood request form submission
    if (isset($_POST['blood_group']) && isset($_POST['location']) && isset($_POST['hospital_name'])) {
        if (!$is_logged_in) {
            $message = "Please login first to submit a blood request";
            $message_type = "error";
        } else {
            $blood_group = $conn->real_escape_string($_POST['blood_group']);
            $location = $conn->real_escape_string($_POST['location']);
            $hospital_name = $conn->real_escape_string($_POST['hospital_name']);
            $needed_date = $conn->real_escape_string($_POST['needed_date']);
            $blood_bags = $conn->real_escape_string($_POST['blood_bags']);
            $reason = $conn->real_escape_string($_POST['reason']);
            
            // Check if user has already submitted the same request today
            $today = date('Y-m-d');
            $check_sql = "SELECT id FROM requests WHERE user_id = ? AND blood_group = ? AND location = ? 
                          AND DATE(created_at) = ? AND status != 'completed'";
            $check_stmt = $conn->prepare($check_sql);
            $check_stmt->bind_param("isss", $user_id, $blood_group, $location, $today);
            $check_stmt->execute();
            $check_result = $check_stmt->get_result();
            
            if ($check_result->num_rows > 0) {
                $message = "You have already submitted a similar request today. Please wait for admin response.";
                $message_type = "error";
            } else {
                // Insert into database with user_id
                $sql = "INSERT INTO requests (blood_group, location, hospital_name, needed_date, blood_bags, reason, contact_number, user_id) 
                        VALUES ('$blood_group', '$location', '$hospital_name', '$needed_date', '$blood_bags', '$reason', '$user_phone', $user_id)";
                
                if ($conn->query($sql) === TRUE) {
                    $message = "Blood request submitted successfully! You can see your request and replies below.";
                    $message_type = "success";
                    // Prevent duplicate submission
                    echo '<script>setTimeout(function(){ window.location.href = "Request-Blood.php"; }, 1500);</script>';
                } else {
                    $message = "Error submitting request: " . $conn->error;
                    $message_type = "error";
                }
            }
            $check_stmt->close();
        }
    }
    
    // Handle USER REPLY to admin (FIXED VERSION)
    if (isset($_POST['user_reply_text']) && isset($_POST['user_request_id'])) {
        if (!$is_logged_in) {
            $message = "Please login first to reply";
            $message_type = "error";
        } else {
            $request_id = $_POST['user_request_id'];
            $reply_text = $conn->real_escape_string($_POST['user_reply_text']);
            
            // Check if request belongs to this user
            $check_sql = "SELECT id FROM requests WHERE id = ? AND user_id = ?";
            $check_stmt = $conn->prepare($check_sql);
            if ($check_stmt) {
                $check_stmt->bind_param("ii", $request_id, $user_id);
                $check_stmt->execute();
                $check_result = $check_stmt->get_result();
                
                if ($check_result->num_rows > 0) {
                    // Insert user's reply with 'user' as replied_by
                    $sql = "INSERT INTO request_replies (request_id, reply_text, replied_by) 
                            VALUES ('$request_id', '$reply_text', 'user')";
                    
                    if ($conn->query($sql) === TRUE) {
                        $message = "Your reply has been sent to admin successfully!";
                        $message_type = "success";
                        // Refresh to show the new reply
                        echo '<script>setTimeout(function(){ window.location.href = "Request-Blood.php"; }, 1000);</script>';
                    } else {
                        $message = "Error sending reply: " . $conn->error;
                        $message_type = "error";
                    }
                } else {
                    $message = "You are not authorized to reply to this request";
                    $message_type = "error";
                }
                $check_stmt->close();
            }
        }
    }
}

// Get user's previous requests WITH PROPER REPLIES
$user_requests = [];
if ($is_logged_in) {
    $sql = "SELECT r.*, 
            (SELECT COUNT(*) FROM request_replies WHERE request_id = r.id) as reply_count
            FROM requests r 
            WHERE r.user_id = ? 
            ORDER BY r.created_at DESC";
    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while($row = $result->fetch_assoc()) {
            // Get ALL replies for this request (BOTH admin and user)
            $reply_sql = "SELECT * FROM request_replies WHERE request_id = ? ORDER BY created_at ASC";
            $reply_stmt = $conn->prepare($reply_sql);
            if ($reply_stmt) {
                $reply_stmt->bind_param("i", $row['id']);
                $reply_stmt->execute();
                $replies_result = $reply_stmt->get_result();
                $replies = [];
                while($reply_row = $replies_result->fetch_assoc()) {
                    $replies[] = $reply_row;
                }
                $reply_stmt->close();
            } else {
                $replies = [];
            }
            
            $row['replies'] = $replies;
            $user_requests[] = $row;
        }
        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Request for Blood</title>
<link rel="stylesheet" href="Index.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">

<style>
    /* toast */
    .toast {
        position: fixed;
        top: 60px;
        right: 20px;
        padding: 15px 25px;
        border-radius: 8px;
        color: #fff;
        font-weight: bold;
        box-shadow: 0 4px 8px rgba(0,0,0,0.2);
        opacity: 0;
        transform: translateY(-20px);
        transition: opacity 0.4s, transform 0.4s;
        z-index: 9999;
    }
    .toast.show { opacity: 1; transform: translateY(0); }
    .toast.success { background-color: #15df45; }
    .toast.error { background-color: #cb1628; }

    /* main work */
    .wrapper1 { margin-top: -50px; }
    .nav {
        position: fixed;
        top: 0;
        left: 150px;
        width: calc(100% - 150px);
        height: 50px;
        background: radial-gradient(red, rgb(75, 5, 5));
        display: flex;
        align-items: center;
        justify-content: center;
        color: #fff;
        font-size: 20px;
        font-weight: bold;
        z-index: 1000;
        text-transform: uppercase;
    }

    /* User info bar */
    .user-info-bar {
        position: fixed;
        top: 50px;
        left: 150px;
        width: calc(100% - 150px);
        height: 40px;
        background: linear-gradient(135deg, #2196f3 0%, #1976d2 100%);
        color: white;
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0 20px;
        z-index: 999;
        box-shadow: 0 2px 5px rgba(0,0,0,0.1);
    }
    
    .user-info-bar .welcome {
        font-size: 16px;
        font-weight: bold;
    }
    
    .user-info-bar .logout-btn {
        background: rgba(255,255,255,0.2);
        color: white;
        border: 1px solid rgba(255,255,255,0.3);
        padding: 5px 15px;
        border-radius: 4px;
        cursor: pointer;
        font-size: 14px;
        text-decoration: none;
        transition: background 0.3s;
    }
    
    .user-info-bar .logout-btn:hover {
        background: rgba(255,255,255,0.3);
    }

    .request-section {
        margin-top: <?php echo $is_logged_in ? '90px' : '100px'; ?>;
        text-align: center;
        padding: 60px 30px;
        background: #f8f9fa;
        min-height: 400px;
    }
    
    .request-section h1 {
        font-size: 40px;
        margin-bottom: 20px;
        color: #b10404;
    }
    
    .login-prompt {
        background: white;
        padding: 40px;
        border-radius: 15px;
        box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        max-width: 500px;
        margin: 0 auto;
    }
    
    .login-prompt h2 {
        color: #333;
        margin-bottom: 20px;
    }
    
    .login-prompt p {
        color: #666;
        margin-bottom: 30px;
        line-height: 1.6;
    }
    
    .login-btn {
        background: linear-gradient(135deg, #c50d0d 0%, #8b0000 100%);
        color: white;
        border: none;
        padding: 12px 30px;
        font-size: 16px;
        font-weight: bold;
        border-radius: 8px;
        cursor: pointer;
        transition: all 0.3s;
        text-decoration: none;
        display: inline-block;
    }
    
    .login-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(197, 13, 13, 0.3);
    }

    .request-form {
        background: #fff;
        padding: 40px;
        border-radius: 15px;
        box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        max-width: 800px;
        margin: 0 auto 40px;
    }
    
    .form-group {
        margin-bottom: 25px;
        text-align: left;
    }
    
    .form-group label {
        font-size: 18px;
        display: block;
        margin-bottom: 8px;
        font-weight: 600;
        color: #333;
    }
    
    .form-group label .required {
        color: #c50d0d;
    }
    
    .form-group input,
    .form-group select,
    .form-group textarea {
        width: 100%;
        padding: 12px 15px;
        border: 2px solid #ddd;
        border-radius: 8px;
        font-size: 16px;
        transition: border 0.3s;
        box-sizing: border-box;
    }
    
    .form-group input:focus,
    .form-group select:focus,
    .form-group textarea:focus {
        border-color: #c50d0d;
        outline: none;
    }
    
    .form-group textarea {
        min-height: 120px;
        resize: vertical;
    }
    
    .submit-btn {
        font-size: 18px;
        border: none;
        border-radius: 8px;
        background: linear-gradient(135deg, #c50d0d 0%, #8b0000 100%);
        color: #fff;
        padding: 15px 40px;
        cursor: pointer;
        transition: all 0.3s;
        display: block;
        margin: 20px auto 0;
        width: 200px;
        position: relative;
    }
    
    .submit-btn:hover:not(:disabled) {
        transform: translateY(-3px);
        box-shadow: 0 5px 15px rgba(197, 13, 13, 0.3);
    }
    
    .submit-btn:disabled {
        opacity: 0.6;
        cursor: not-allowed;
    }
    
    .info-box {
        background: #e8f4ff;
        border-left: 4px solid #007bff;
        padding: 20px;
        margin-top: 30px;
        border-radius: 0 8px 8px 0;
        text-align: left;
    }
    
    .info-box h4 {
        color: #007bff;
        margin-top: 0;
        margin-bottom: 15px;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .info-box ul {
        margin: 0;
        padding-left: 20px;
        color: #555;
    }
    
    .info-box li {
        margin-bottom: 8px;
        line-height: 1.5;
    }

    /* Blood Bags Selector */
    .blood-bags-selector {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        margin-top: 10px;
    }
    
    .bag-option {
        flex: 1;
        min-width: 100px;
        padding: 15px;
        border: 2px solid #ddd;
        border-radius: 8px;
        text-align: center;
        cursor: pointer;
        transition: all 0.3s;
        background: white;
    }
    
    .bag-option:hover {
        border-color: #c50d0d;
        background: #fff5f5;
    }
    
    .bag-option.selected {
        border-color: #c50d0d;
        background: #ffeaea;
        color: #c50d0d;
        font-weight: bold;
    }
    
    .bag-option i {
        display: block;
        font-size: 24px;
        margin-bottom: 5px;
        color: #c50d0d;
    }

    /* My Requests Section */
    .my-requests-section {
        margin-top: 60px;
        text-align: center;
    }
    
    .my-requests-section h2 {
        font-size: 32px;
        margin-bottom: 30px;
        color: #333;
        padding-bottom: 15px;
        border-bottom: 2px solid #c50d0d;
        display: inline-block;
    }
    
    .requests-container {
        display: grid;
        gap: 20px;
        max-width: 1000px;
        margin: 0 auto;
    }
    
    .request-card {
        background: white;
        border-radius: 15px;
        box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        overflow: hidden;
        text-align: left;
    }
    
    .request-header {
        background: linear-gradient(135deg, #f5f5f5 0%, #e0e0e0 100%);
        padding: 20px;
        border-bottom: 1px solid #eee;
    }
    
    .request-title {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 10px;
    }
    
    .request-title h3 {
        color: #333;
        font-size: 1.3rem;
        margin: 0;
    }
    
    .status-badge {
        padding: 6px 15px;
        border-radius: 20px;
        font-size: 14px;
        font-weight: bold;
        text-transform: uppercase;
    }
    
    .status-pending { background: #fff3cd; color: #856404; }
    .status-processing { background: #cce5ff; color: #004085; }
    .status-completed { background: #d4edda; color: #155724; }
    .status-failed { background: #f8d7da; color: #721c24; }
    
    .request-meta {
        display: flex;
        gap: 20px;
        color: #666;
        font-size: 14px;
        flex-wrap: wrap;
    }
    
    .request-details {
        padding: 20px;
        border-bottom: 1px solid #eee;
    }
    
    .detail-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 15px;
        margin-bottom: 15px;
    }
    
    .detail-item {
        display: flex;
        flex-direction: column;
        gap: 5px;
    }
    
    .detail-label {
        font-weight: bold;
        color: #666;
        font-size: 14px;
    }
    
    .detail-value {
        color: #333;
        font-size: 16px;
    }
    
    .reason-box {
        background: #f8f9fa;
        padding: 15px;
        border-radius: 8px;
        margin-top: 10px;
    }
    
    /* Replies section - FIXED VERSION */
    .replies-section {
        padding: 20px;
        background: #fafafa;
        border-top: 1px solid #eee;
    }
    
    .replies-title {
        color: #333;
        margin-bottom: 15px;
        padding-bottom: 10px;
        border-bottom: 2px solid #2196f3;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
    }
    
    .replies-list {
        display: grid;
        gap: 15px;
        margin-bottom: 20px;
        max-height: 300px;
        overflow-y: auto;
        padding: 10px;
    }
    
    .reply-item {
        padding: 15px;
        border-radius: 10px;
        border-left: 4px solid;
        box-shadow: 0 2px 5px rgba(0,0,0,0.05);
    }
    
    .reply-admin {
        background: #2196f3;
        color: white;
        padding: 4px 10px;
        border-radius: 4px;
        font-weight: bold;
        display: inline-block;
    }
    
    .reply-user {
        background: #4caf50;
        color: white;
        padding: 4px 10px;
        border-radius: 4px;
        font-weight: bold;
        display: inline-block;
    }
    
    .reply-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 10px;
        font-size: 14px;
    }
    
    .reply-time {
        color: #666;
        font-size: 12px;
    }
    
    .reply-text {
        color: #333;
        line-height: 1.5;
        white-space: pre-line;
        padding: 10px 0;
    }
    
    .no-replies {
        text-align: center;
        padding: 30px;
        color: #666;
        font-style: italic;
        background: #f8f9fa;
        border-radius: 8px;
        border: 1px dashed #ddd;
    }
    
    .no-requests {
        text-align: center;
        padding: 40px;
        color: #666;
        background: white;
        border-radius: 10px;
        box-shadow: 0 3px 10px rgba(0,0,0,0.1);
    }
    
    /* Reply form - UPDATED */
    .reply-form {
        background: #f8f9fa;
        padding: 20px;
        border-radius: 8px;
        margin-top: 20px;
        border: 1px solid #ddd;
    }
    
    .reply-form textarea {
        width: 100%;
        padding: 12px;
        border: 2px solid #ddd;
        border-radius: 6px;
        font-size: 16px;
        margin-bottom: 10px;
        resize: vertical;
        min-height: 80px;
        transition: border 0.3s;
    }
    
    .reply-form textarea:focus {
        border-color: #4caf50;
        outline: none;
    }
    
    .reply-form button {
        background: #28a745;
        color: white;
        border: none;
        padding: 10px 20px;
        border-radius: 6px;
        cursor: pointer;
        font-size: 16px;
        font-weight: bold;
        display: flex;
        align-items: center;
        gap: 8px;
        transition: background 0.3s;
    }
    
    .reply-form button:hover {
        background: #218838;
    }

    /* Blood Bag Badge */
    .blood-bag-badge {
        display: inline-block;
        background: #ffeaea;
        color: #c50d0d;
        padding: 4px 12px;
        border-radius: 20px;
        font-weight: bold;
        margin-left: 10px;
        font-size: 14px;
    }

    /* New: Conversation divider */
    .conversation-divider {
        text-align: center;
        margin: 20px 0;
        position: relative;
    }
    
    .conversation-divider::before {
        content: '';
        position: absolute;
        top: 50%;
        left: 0;
        right: 0;
        height: 1px;
        background: #ddd;
    }
    
    .conversation-divider span {
        background: white;
        padding: 0 15px;
        color: #666;
        font-size: 12px;
        text-transform: uppercase;
        position: relative;
    }

    @media (max-width: 992px) {
        .nav, .user-info-bar { left: 0; width: 100%; }
        .request-section { padding: 40px 20px; margin-top: <?php echo $is_logged_in ? '80px' : '90px'; ?>; }
    }
    
    @media (max-width: 600px) {
        .nav { font-size: 12px; }
        .user-info-bar { font-size: 14px; padding: 0 10px; }
        .request-title { flex-direction: column; align-items: flex-start; gap: 10px; }
        .detail-grid { grid-template-columns: 1fr; }
        .blood-bags-selector { flex-direction: column; }
        .bag-option { width: 100%; }
        .reply-header { flex-direction: column; align-items: flex-start; gap: 5px; }
    }
</style>
</head>
<body>

<input type="checkbox" id="menu-toggle" class="menu-toggle">
<label for="menu-toggle" class="menu">
    <i class="fa fa-bars"></i>
    <i class="fa fa-times"></i>
</label>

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

<div class="wrapper1">
    <!-- Main Navigation -->
    <div class="nav"><h1>Request for Blood</h1></div>
    

    <!-- Main Content -->
    <section class="request-section">
        <h1>Urgent Blood Request</h1>
        <p style="font-size: 18px; color: #666; margin-bottom: 40px; max-width: 700px; margin-left: auto; margin-right: auto;">
            Fill out the form below to request blood. Our team will contact you shortly to arrange everything.
        </p>
        
        <?php if ($message): ?>
            <script>
                window.addEventListener('load', function() {
                    showToast('<?php echo $message; ?>', '<?php echo $message_type; ?>');
                });
            </script>
        <?php endif; ?>
        
        <?php if (!$is_logged_in): ?>
            <!-- Login Prompt -->
            <div class="login-prompt">
                <h2><i class="fa fa-lock"></i> Login Required</h2>
                <p>You need to login to submit a blood request and track your requests.</p>
                <p>This ensures your requests are securely linked to your account and you can receive replies from admin.</p>
                <a href="login.php" class="login-btn">
                    <i class="fa fa-sign-in"></i> Login to Continue
                </a>
            </div>
        <?php else: ?>
            <!-- Request Form -->
            <div class="request-form">
                <form action="" method="POST" onsubmit="return validateForm()" id="bloodRequestForm">
                    <div class="form-group">
                        <label>Blood Group Required <span class="required">*</span></label>
                        <select name="blood_group" id="blood_group" required>
                            <option value="">Select Blood Group</option>
                            <option value="A+">A+</option>
                            <option value="A-">A-</option>
                            <option value="B+">B+</option>
                            <option value="B-">B-</option>
                            <option value="O+">O+</option>
                            <option value="O-">O-</option>
                            <option value="AB+">AB+</option>
                            <option value="AB-">AB-</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Location/City <span class="required">*</span></label>
                        <input type="text" name="location" id="location" required placeholder="Enter your city or area">
                    </div>
                    
                    <div class="form-group">
                        <label>Hospital Name <span class="required">*</span></label>
                        <input type="text" name="hospital_name" id="hospital_name" required placeholder="Enter hospital name where blood is needed">
                    </div>
                    
                    <div class="form-group">
                        <label>Blood Needed Date <span class="required">*</span></label>
                        <input type="date" name="needed_date" id="needed_date" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Blood Bags Needed <span class="required">*</span></label>
                        <div class="blood-bags-selector">
                            <div class="bag-option" data-value="1" onclick="selectBloodBag(1)">
                                <i class="fa fa-tint"></i>
                                1 Bag
                            </div>
                            <div class="bag-option" data-value="2" onclick="selectBloodBag(2)">
                                <i class="fa fa-tint"></i>
                                2 Bags
                            </div>
                            <div class="bag-option" data-value="3" onclick="selectBloodBag(3)">
                                <i class="fa fa-tint"></i>
                                3 Bags
                            </div>
                            <div class="bag-option" data-value="4" onclick="selectBloodBag(4)">
                                <i class="fa fa-tint"></i>
                                4 Bags
                            </div>
                            <div class="bag-option" data-value="5" onclick="selectBloodBag(5)">
                                <i class="fa fa-tint"></i>
                                5+ Bags
                            </div>
                        </div>
                        <input type="hidden" name="blood_bags" id="blood_bags" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Reason / Urgent Message <span class="required">*</span></label>
                        <textarea name="reason" id="reason" required placeholder="Please explain why you need blood, patient's condition, urgency, and any other important details..."></textarea>
                    </div>
                    
                    <button type="submit" class="submit-btn" id="submitBtn">
                        <i class="fa fa-paper-plane"></i> Submit Request
                    </button>
                </form>
                
                <div class="info-box">
                    <h4><i class="fa fa-info-circle"></i> Important Information</h4>
                    <ul>
                        <li>You can submit only one request per day for the same blood group and location</li>
                        <li>Your request will be reviewed by our admin team within 2 hours</li>
                        <li>We will contact you via phone for verification</li>
                        <li>All your requests and admin replies appear below</li>
                        <li>Emergency cases are prioritized</li>
                        <li>All information is kept confidential</li>
                    </ul>
                </div>
            </div>
            
            <!-- My Previous Requests -->
            <div class="my-requests-section">
                <h2><i class="fa fa-history"></i> My Blood Requests</h2>
                
                <?php if (empty($user_requests)): ?>
                    <div class="no-requests">
                        <i class="fa fa-search" style="font-size: 60px; color: #ccc; margin-bottom: 20px;"></i>
                        <h3 style="color: #666;">No requests yet</h3>
                        <p>You haven't submitted any blood requests yet.</p>
                        <p style="margin-top: 20px; color: #c50d0d; font-weight: bold;">
                            Submit your first request using the form above!
                        </p>
                    </div>
                <?php else: ?>
                    <div class="requests-container">
                        <?php foreach ($user_requests as $request): ?>
                            <div class="request-card">
                                <!-- Request Header -->
                                <div class="request-header">
                                    <div class="request-title">
                                        <h3>
                                            <i class="fa fa-tint" style="color: #c50d0d;"></i>
                                            Request #<?php echo $request['id']; ?> - <?php echo htmlspecialchars($request['blood_group']); ?>
                                            <?php if (!empty($request['blood_bags'])): ?>
                                                <span class="blood-bag-badge">
                                                    <i class="fa fa-tint"></i> <?php echo htmlspecialchars($request['blood_bags']); ?> Bag(s)
                                                </span>
                                            <?php endif; ?>
                                        </h3>
                                        <div class="status-badge status-<?php echo $request['status']; ?>">
                                            <?php 
                                            $status_labels = [
                                                'pending' => '⏳ Pending',
                                                'processing' => '🔄 Processing',
                                                'completed' => '✅ Completed',
                                                'failed' => '❌ Failed'
                                            ];
                                            echo $status_labels[$request['status']];
                                            ?>
                                        </div>
                                    </div>
                                    <div class="request-meta">
                                        <span><i class="fa fa-calendar"></i> Submitted: <?php echo date('F j, Y', strtotime($request['created_at'])); ?></span>
                                        <span><i class="fa fa-clock-o"></i> Time: <?php echo date('h:i A', strtotime($request['created_at'])); ?></span>
                                    </div>
                                </div>
                                
                                <!-- Request Details -->
                                <div class="request-details">
                                    <div class="detail-grid">
                                        <div class="detail-item">
                                            <span class="detail-label">Blood Group:</span>
                                            <span class="detail-value" style="color: #c50d0d; font-weight: bold;">
                                                <?php echo htmlspecialchars($request['blood_group']); ?>
                                            </span>
                                        </div>
                                        <div class="detail-item">
                                            <span class="detail-label">Location:</span>
                                            <span class="detail-value"><?php echo htmlspecialchars($request['location']); ?></span>
                                        </div>
                                        <div class="detail-item">
                                            <span class="detail-label">Hospital:</span>
                                            <span class="detail-value"><?php echo htmlspecialchars($request['hospital_name']); ?></span>
                                        </div>
                                        <div class="detail-item">
                                            <span class="detail-label">Needed Date:</span>
                                            <span class="detail-value"><?php echo date('F j, Y', strtotime($request['needed_date'])); ?></span>
                                        </div>
                                        <?php if (!empty($request['blood_bags'])): ?>
                                        <div class="detail-item">
                                            <span class="detail-label">Blood Bags:</span>
                                            <span class="detail-value" style="color: #c50d0d; font-weight: bold;">
                                                <?php echo htmlspecialchars($request['blood_bags']); ?> Bag(s)
                                            </span>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="reason-box">
                                        <div class="detail-label">Your Message:</div>
                                        <p style="margin-top: 8px; line-height: 1.6;"><?php echo nl2br(htmlspecialchars($request['reason'])); ?></p>
                                    </div>
                                </div>
                                
                                <!-- Conversation Section - FIXED VERSION -->
                                <div class="replies-section">
                                    <h3 class="replies-title">
                                        <i class="fa fa-comments"></i> 
                                        Conversation with Admin
                                        <span style="font-size: 14px; color: #666;">
                                            (<?php echo count($request['replies']); ?> messages)
                                        </span>
                                    </h3>
                                    
                                    <?php if (!empty($request['replies'])): ?>
                                        <div class="replies-list">
                                            <?php foreach ($request['replies'] as $reply): ?>
                                                <div class="reply-item" style="
                                                    <?php if($reply['replied_by'] === 'admin'): ?>
                                                        background: #e3f2fd; 
                                                        border-left-color: #2196f3;

                                                    <?php else: ?>
                                                        background: #e8f5e9; 
                                                        border-left-color: #4caf50;
                                                    <?php endif; ?>">
                                                    
                                                    <div class="reply-header">
                                                        <?php if($reply['replied_by'] === 'admin'): ?>
                                                            <span class="reply-admin">
                                                                <i class="fa fa-user-shield"></i> Admin
                                                            </span>
                                                        <?php else: ?>
                                                            <span class="reply-user">
                                                                <i class="fa fa-user"></i> You
                                                            </span>
                                                        <?php endif; ?>
                                                        <span class="reply-time">
                                                            <?php echo date('M j, Y g:i A', strtotime($reply['created_at'])); ?>
                                                        </span>
                                                    </div>
                                                    <div class="reply-text">
                                                        <?php echo nl2br(htmlspecialchars($reply['reply_text'])); ?>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php else: ?>
                                        <div class="no-replies">
                                            <i class="fa fa-comment-slash" style="font-size: 40px; color: #ccc;"></i>
                                            <p>No conversation yet. Admin will respond soon.</p>
                                            <p style="color: #666; font-size: 14px; margin-top: 10px;">
                                                <i class="fa fa-info-circle"></i> You can reply to admin below
                                            </p>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <!-- User can reply back -->
                                    <form action="" method="POST" class="reply-form">
                                        <input type="hidden" name="user_request_id" value="<?php echo $request['id']; ?>">
                                        <textarea name="user_reply_text" placeholder="Type your reply to admin here..." required></textarea>
                                        <button type="submit">
                                            <i class="fa fa-reply"></i> Send Reply to Admin
                                        </button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </section>

    <div id="toast" class="toast"></div>

    <script>
    let isSubmitting = false;
    
    function showToast(message, type) {
        const toast = document.getElementById('toast');
        toast.textContent = message;
        toast.className = 'toast show ' + type;
        setTimeout(() => toast.classList.remove('show'), 5000);
    }
    
    function selectBloodBag(bags) {
        // Remove selected class from all options
        document.querySelectorAll('.bag-option').forEach(option => {
            option.classList.remove('selected');
        });
        
        // Add selected class to clicked option
        event.target.closest('.bag-option').classList.add('selected');
        
        // Set value in hidden input
        document.getElementById('blood_bags').value = bags;
    }
    
    function validateForm() {
        if (isSubmitting) {
            showToast('Please wait, your request is being processed...', 'error');
            return false;
        }
        
        const neededDate = document.querySelector('input[name="needed_date"]');
        const today = new Date().toISOString().split('T')[0];
        
        if (neededDate.value < today) {
            showToast('Please select a future date for blood need', 'error');
            neededDate.focus();
            return false;
        }
        
        const bloodBags = document.getElementById('blood_bags').value;
        if (!bloodBags) {
            showToast('Please select number of blood bags needed', 'error');
            return false;
        }
        
        // Disable submit button to prevent duplicate submission
        const submitBtn = document.getElementById('submitBtn');
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Submitting...';
        isSubmitting = true;
        
        return true;
    }
    
    // Set minimum date to today
    document.addEventListener('DOMContentLoaded', function() {
        const today = new Date().toISOString().split('T')[0];
        const neededDateInput = document.querySelector('input[name="needed_date"]');
        if (neededDateInput) {
            neededDateInput.min = today;
            neededDateInput.value = today;
        }
        
        // Select default blood bag option
        selectBloodBag(1);
        
        // Prevent form resubmission on page refresh
        if (window.history.replaceState) {
            window.history.replaceState(null, null, window.location.href);
        }
    });
    
    // Prevent double form submission
    document.getElementById('bloodRequestForm').addEventListener('submit', function(e) {
        if (this.getAttribute('data-submitting') === 'true') {
            e.preventDefault();
            showToast('Request is already being submitted. Please wait...', 'error');
            return false;
        }
        this.setAttribute('data-submitting', 'true');
    });
    
    // Handle reply form submission
    document.querySelectorAll('.reply-form').forEach(form => {
        form.addEventListener('submit', function(e) {
            const textarea = this.querySelector('textarea');
            if (textarea.value.trim() === '') {
                e.preventDefault();
                showToast('Please write a reply message', 'error');
                textarea.focus();
                return false;
            }
            
            // Show loading
            const button = this.querySelector('button');
            const originalText = button.innerHTML;
            button.disabled = true;
            button.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Sending...';
            
            // Reset button after 3 seconds if submission fails
            setTimeout(() => {
                if (button.disabled) {
                    button.disabled = false;
                    button.innerHTML = originalText;
                    showToast('Submission taking longer than expected. Please try again.', 'error');
                }
            }, 3000);
        });
    });
    
    // Auto-scroll to latest reply
    document.querySelectorAll('.replies-list').forEach(list => {
        if (list.scrollHeight > list.clientHeight) {
            list.scrollTop = list.scrollHeight;
        }
    });
    </script>

</div>

<!--footer-->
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
</body>
</html>