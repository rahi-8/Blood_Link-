<?php
session_start();

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Logout 
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: login.php");
    exit();
}

// Database connection
$servername = "localhost";
$username = "root";
$password = "";
$database = "bloodlink";

$conn = new mysqli($servername, $username, $password, $database);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Auto-create tables if not exists
$check_table = $conn->query("SHOW TABLES LIKE 'requests'");
if ($check_table->num_rows == 0) {
    // Create requests table with AUTO_INCREMENT starting from 1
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
    ) AUTO_INCREMENT = 1";
    $conn->query($create_table);
    
    // Create request_replies table with AUTO_INCREMENT starting from 1
    $create_replies = "CREATE TABLE request_replies (
        id INT PRIMARY KEY AUTO_INCREMENT,
        request_id INT NOT NULL,
        reply_text TEXT NOT NULL,
        replied_by VARCHAR(20) DEFAULT 'admin',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) AUTO_INCREMENT = 1";
    $conn->query($create_replies);
}

// Reset auto-increment if needed (for existing tables)
$conn->query("ALTER TABLE requests AUTO_INCREMENT = 1");
$conn->query("ALTER TABLE request_replies AUTO_INCREMENT = 1");

// Handle actions
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['update_status'])) {
        $request_id = $_POST['request_id'];
        $status = $_POST['status'];
        $sql = "UPDATE requests SET status = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("si", $status, $request_id);
        $stmt->execute();
        $stmt->close();
        
        // Success message
        $_SESSION['message'] = "Status updated successfully!";
        $_SESSION['message_type'] = "success";
    }
    
    if (isset($_POST['send_reply'])) {
        $request_id = $_POST['request_id'];
        $reply_text = $conn->real_escape_string($_POST['reply_text']);
        $sql = "INSERT INTO request_replies (request_id, reply_text, replied_by) VALUES (?, ?, 'admin')";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("is", $request_id, $reply_text);
        $stmt->execute();
        $stmt->close();
        
        // Update status to processing if it was pending
        $update_sql = "UPDATE requests SET status = 'processing' WHERE id = ? AND status = 'pending'";
        $update_stmt = $conn->prepare($update_sql);
        $update_stmt->bind_param("i", $request_id);
        $update_stmt->execute();
        $update_stmt->close();
        
        // Success message
        $_SESSION['message'] = "Reply sent successfully!";
        $_SESSION['message_type'] = "success";
    }
    
    // Handle delete request
    if (isset($_POST['delete_request'])) {
        $request_id = $_POST['request_id'];
        
        // First delete all replies associated with this request
        $delete_replies = $conn->prepare("DELETE FROM request_replies WHERE request_id = ?");
        $delete_replies->bind_param("i", $request_id);
        $delete_replies->execute();
        $delete_replies->close();
        
        // Then delete the request itself
        $delete_request = $conn->prepare("DELETE FROM requests WHERE id = ?");
        $delete_request->bind_param("i", $request_id);
        $delete_request->execute();
        $delete_request->close();
        
        // Success message
        $_SESSION['message'] = "Request deleted successfully!";
        $_SESSION['message_type'] = "success";
    }
    
    // Refresh page to show changes
    header("Location: Admin-requests.php");
    exit();
}

// Show message if exists
if (isset($_SESSION['message'])) {
    $message = $_SESSION['message'];
    $message_type = $_SESSION['message_type'];
    unset($_SESSION['message']);
    unset($_SESSION['message_type']);
}

// Get all blood requests with reply count in sequential order
$sql = "SELECT r.*, 
        (SELECT COUNT(*) FROM request_replies WHERE request_id = r.id) as reply_count
        FROM requests r 
        ORDER BY r.id ASC, r.created_at DESC";
$requests_result = $conn->query($sql);

// Get stats
$pending_count = $conn->query("SELECT COUNT(*) as count FROM requests WHERE status = 'pending'")->fetch_assoc()['count'];
$processing_count = $conn->query("SELECT COUNT(*) as count FROM requests WHERE status = 'processing'")->fetch_assoc()['count'];
$completed_count = $conn->query("SELECT COUNT(*) as count FROM requests WHERE status = 'completed'")->fetch_assoc()['count'];
$total_requests = $conn->query("SELECT COUNT(*) as count FROM requests")->fetch_assoc()['count'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Panel - Manage Blood Requests</title>
<link rel="stylesheet" href="admin.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
<style>
    :root {
        --primary-color: #e74c3c;
        --secondary-color: #3498db;
        --dark-color: #2c3e50;
        --light-color: #ecf0f1;
        --success-color: #2ecc71;
        --warning-color: #f39c12;
        --danger-color: #e74c3c;
        --sidebar-width: 250px;
        --header-height: 70px;
    }

    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }

    body {
        background-color: #f5f7fa;
        color: #333;
    }

    /* Navigation */
    .navbar {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        background: linear-gradient(135deg, var(--dark-color) 0%, #1a252f 100%);
        padding: 15px 30px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        box-shadow: 0 4px 20px rgba(0,0,0,0.15);
        z-index: 1000;
        height: var(--header-height);
    }

    .nav-brand {
        display: flex;
        align-items: center;
        gap: 15px;
    }

    .nav-brand h1 {
        color: white;
        font-size: 24px;
        font-weight: 800;
        letter-spacing: 0.5px;
        margin: 0;
        background: linear-gradient(135deg, #fff 0%, #ecf0f1 100%);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
    }

    .nav-links {
        display: flex;
        align-items: center;
        gap: 20px;
    }

    .nav-link {
        color: rgba(255,255,255,0.8);
        text-decoration: none;
        padding: 10px 20px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        gap: 10px;
        transition: all 0.3s;
        font-weight: 600;
        font-size: 15px;
    }

    .nav-link:hover {
        color: white;
        background: rgba(255,255,255,0.1);
        transform: translateY(-2px);
    }

    .nav-link.active {
        background: linear-gradient(135deg, var(--primary-color) 0%, #c0392b 100%);
        color: white;
        box-shadow: 0 4px 15px rgba(231, 76, 60, 0.3);
    }

    .nav-link i {
        font-size: 18px;
    }

    .theme-toggle {
        background: rgba(255,255,255,0.1);
        border: none;
        color: white;
        width: 45px;
        height: 45px;
        border-radius: 50%;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 18px;
        transition: all 0.3s;
    }

    .theme-toggle:hover {
        background: rgba(255,255,255,0.2);
        transform: rotate(15deg);
    }

    /* Main Content */
    .main-container {
        margin-top: calc(var(--header-height) + 30px);
        padding: 0 30px 50px;
        max-width: 1400px;
        margin-left: auto;
        margin-right: auto;
    }

    /* Page Header */
    .page-header {
        background:#b31515;
        color: white;
        padding: 25px 30px;
        border-radius: 15px;
        margin-bottom: 30px;
        box-shadow: 0 8px 25px rgba(225, 48, 16, 0.65);
    }

    .page-header h1 {
        font-size: 32px;
        display: flex;
        align-items: center;
        gap: 15px;
        margin-bottom: 10px;
    }

    .page-header p {
        color: rgba(255,255,255,0.9);
        font-size: 16px;
        max-width: 800px;
        line-height: 1.6;
    }

    /* Stats Cards */
    .stats-container {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
        gap: 25px;
        margin-bottom: 40px;
    }

    .stat-card {
        background: white;
        padding: 25px;
        border-radius: 15px;
        box-shadow: 0 8px 25px rgba(0,0,0,0.08);
        text-align: center;
        transition: all 0.3s;
        border-top: 5px solid;
        position: relative;
        overflow: hidden;
    }

    .stat-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 12px 30px rgba(0,0,0,0.15);
    }

    .stat-card.pending { border-color: var(--warning-color); }
    .stat-card.processing { border-color: var(--secondary-color); }
    .stat-card.completed { border-color: var(--success-color); }
    .stat-card.total { border-color: #9b59b6; }

    .stat-icon {
        font-size: 42px;
        margin-bottom: 15px;
        display: block;
    }

    .stat-card.pending .stat-icon { color: var(--warning-color); }
    .stat-card.processing .stat-icon { color: var(--secondary-color); }
    .stat-card.completed .stat-icon { color: var(--success-color); }
    .stat-card.total .stat-icon { color: #9b59b6; }

    .stat-count {
        font-size: 36px;
        font-weight: 900;
        color: var(--dark-color);
        margin: 10px 0;
        line-height: 1;
    }

    .stat-label {
        color: #7f8c8d;
        font-size: 14px;
        text-transform: uppercase;
        letter-spacing: 1px;
        font-weight: 700;
    }

    /* Table Section */
    .table-section {
        background: white;
        border-radius: 15px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        overflow: hidden;
        margin-top: 20px;
    }

    .section-header {
        background: linear-gradient(135deg, var(--dark-color) 0%, #34495e 100%);
        color: white;
        padding: 25px 30px;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .section-header h2 {
        font-size: 24px;
        display: flex;
        align-items: center;
        gap: 12px;
        margin: 0;
        font-weight: 700;
    }

    .search-box {
        display: flex;
        align-items: center;
        background: rgba(255,255,255,0.18);
        padding: 10px 20px;
        border-radius: 35px;
        gap: 12px;
        transition: all 0.3s;
        border: 1px solid rgba(255,255,255,0.2);
    }

    .search-box:focus-within {
        background: rgba(255,255,255,0.25);
        box-shadow: 0 0 0 3px rgba(255,255,255,0.1);
    }

    .search-box input {
        background: transparent;
        border: none;
        color: white;
        font-size: 16px;
        width: 250px;
        outline: none;
        font-weight: 500;
    }

    .search-box input::placeholder {
        color: rgba(255,255,255,0.75);
    }

    .search-box button {
        background: transparent;
        border: none;
        color: white;
        cursor: pointer;
        font-size: 18px;
        opacity: 0.9;
        transition: opacity 0.3s;
    }

    .search-box button:hover {
        opacity: 1;
    }

    /* Table Styles */
    .requests-table {
        width: 100%;
        border-collapse: collapse;
    }

    .requests-table thead {
        background: linear-gradient(135deg, #f8fafc 0%, #eef2f7 100%);
    }

    .requests-table th {
        padding: 20px 25px;
        text-align: left;
        font-weight: 800;
        color: var(--dark-color);
        border-bottom: 3px solid #e1e8f0;
        font-size: 14px;
        text-transform: uppercase;
        letter-spacing: 1px;
    }

    .requests-table td {
        padding: 20px 25px;
        border-bottom: 1px solid #eef2f7;
        vertical-align: top;
        color: #4a5568;
        font-size: 15px;
    }

    .requests-table tr {
        transition: all 0.3s;
    }

    .requests-table tbody tr:hover {
        background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
    }

    /* Status Badges */
    .status-badge {
        padding: 8px 16px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 800;
        text-transform: uppercase;
        display: inline-block;
        letter-spacing: 0.5px;
    }

    .status-pending { 
        background: linear-gradient(135deg, #fff3cd 0%, #ffeaa7 100%); 
        color: #856404; 
        border: 1px solid #ffd351;
    }

    .status-processing { 
        background: linear-gradient(135deg, #cce5ff 0%, #a8d5ff 100%); 
        color: #004085; 
        border: 1px solid #8bc5ff;
    }

    .status-completed { 
        background: linear-gradient(135deg, #d4edda 0%, #b8e6c1 100%); 
        color: #155724; 
        border: 1px solid #93d9a3;
    }

    /* Action Buttons */
    .action-buttons {
        display: flex;
        flex-direction: column;
        gap: 10px;
        width: 100%;
    }

    .action-btn {
        padding: 12px 18px;
        border: none;
        border-radius: 8px;
        cursor: pointer;
        font-size: 13px;
        font-weight: 700;
        display: flex;
        align-items: center;
        gap: 10px;
        transition: all 0.3s;
        text-decoration: none;
        width: 100%;
        justify-content: flex-start;
    }

    .btn-view { 
        background: linear-gradient(135deg, var(--secondary-color) 0%, #2980b9 100%); 
        color: white; 
    }

    .btn-reply { 
        background: linear-gradient(135deg, var(--success-color) 0%, #27ae60 100%); 
        color: white; 
    }

    .btn-status { 
        background: linear-gradient(135deg, var(--warning-color) 0%, #d68910 100%); 
        color: white; 
    }

    .btn-delete { 
        background: linear-gradient(135deg, var(--danger-color) 0%, #c0392b 100%); 
        color: white; 
    }

    .action-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(0,0,0,0.2);
    }

    .action-btn i {
        font-size: 16px;
        min-width: 20px;
        text-align: center;
    }

    /* Modal Styles */
    .modal {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0,0,0,0.7);
        backdrop-filter: blur(8px);
        z-index: 1000;
        align-items: center;
        justify-content: center;
        padding: 20px;
    }

    .modal-content {
        background: white;
        border-radius: 15px;
        width: 100%;
        max-width: 500px;
        max-height: 90vh;
        overflow-y: auto;
        box-shadow: 0 25px 50px rgba(0,0,0,0.25);
        position: relative;
    }

    .modal-header {
        background: linear-gradient(135deg, var(--secondary-color) 0%, #2980b9 100%);
        color: white;
        padding: 25px;
        border-radius: 15px 15px 0 0;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .modal-header h3 {
        font-size: 20px;
        margin: 0;
        display: flex;
        align-items: center;
        gap: 12px;
        font-weight: 700;
    }

    .close-modal {
        background: rgba(255,255,255,0.2);
        border: none;
        color: white;
        font-size: 24px;
        cursor: pointer;
        width: 36px;
        height: 36px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: all 0.3s;
    }

    .close-modal:hover {
        background: rgba(255,255,255,0.3);
        transform: rotate(90deg);
    }

    .modal-body {
        padding: 30px;
    }

    .modal-form {
        display: flex;
        flex-direction: column;
        gap: 20px;
    }

    .modal-form textarea,
    .modal-form select {
        width: 100%;
        padding: 15px;
        border: 2px solid #eef2f7;
        border-radius: 10px;
        font-size: 15px;
        transition: all 0.3s;
        font-weight: 500;
    }

    .modal-form textarea:focus,
    .modal-form select:focus {
        outline: none;
        border-color: var(--secondary-color);
        box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
    }

    .modal-form textarea {
        min-height: 150px;
        resize: vertical;
        line-height: 1.6;
    }

    .modal-form select {
        background: white;
        padding-right: 40px;
        appearance: none;
    }

    .modal-form button {
        background: linear-gradient(135deg, var(--secondary-color) 0%, #2980b9 100%);
        color: white;
        border: none;
        padding: 16px;
        border-radius: 10px;
        cursor: pointer;
        font-size: 16px;
        font-weight: 700;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 12px;
        transition: all 0.3s;
        margin-top: 10px;
    }

    .modal-form button:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(52, 152, 219, 0.3);
    }

    /* Toast Notification */
    .toast {
        position: fixed;
        top: 100px;
        right: 30px;
        padding: 18px 25px;
        border-radius: 10px;
        color: white;
        font-weight: 700;
        box-shadow: 0 10px 25px rgba(0,0,0,0.2);
        opacity: 0;
        transform: translateX(100px);
        transition: all 0.5s;
        z-index: 9999;
        min-width: 300px;
        max-width: 400px;
        display: flex;
        align-items: center;
        gap: 15px;
        font-size: 15px;
    }

    .toast.show { 
        opacity: 1; 
        transform: translateX(0); 
    }

    .toast.success { 
        background: linear-gradient(135deg, var(--success-color) 0%, #27ae60 100%); 
        border-left: 5px solid #27ae60;
    }

    .toast.error { 
        background: linear-gradient(135deg, var(--danger-color) 0%, #c0392b 100%); 
        border-left: 5px solid #c0392b;
    }

    .toast i {
        font-size: 20px;
    }

    /* No Data */
    .no-data {
        text-align: center;
        padding: 60px 40px;
        color: #7f8c8d;
        background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
    }

    .no-data i {
        font-size: 70px;
        color: #e0e6ed;
        margin-bottom: 20px;
        opacity: 0.5;
        display: block;
    }

    .no-data h3 {
        font-size: 22px;
        color: #a0aec0;
        margin-bottom: 15px;
        font-weight: 700;
    }

    .no-data p {
        font-size: 16px;
        color: #94a3b8;
        max-width: 500px;
        margin: 0 auto;
        line-height: 1.6;
    }

    /* Blood Group Highlight */
    .blood-group {
        background: linear-gradient(135deg, #ffeaea 0%, #ffd6d6 100%);
        color: var(--danger-color);
        padding: 6px 14px;
        border-radius: 20px;
        font-weight: 800;
        font-size: 14px;
        display: inline-block;
        border: 1px solid #ffcccc;
    }

    /* Blood Bags Badge */
    .blood-bags {
        background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%);
        color: var(--secondary-color);
        padding: 5px 12px;
        border-radius: 20px;
        font-weight: 700;
        font-size: 13px;
        display: inline-block;
        border: 1px solid #90caf9;
    }

    /* Request Details */
    .request-details {
        background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
        border-radius: 10px;
        padding: 20px;
        margin-top: 15px;
        border-left: 4px solid var(--secondary-color);
    }

    .detail-row {
        display: flex;
        margin-bottom: 10px;
        font-size: 14px;
        align-items: flex-start;
    }

    .detail-label {
        font-weight: 700;
        color: #4a5568;
        min-width: 120px;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .detail-label i {
        color: var(--secondary-color);
        font-size: 14px;
    }

    .detail-value {
        color: #2d3748;
        flex: 1;
        font-weight: 500;
        line-height: 1.6;
    }

    /* Conversation Preview */
    .conversation-preview {
        max-height: 80px;
        overflow-y: auto;
        font-size: 13px;
        color: #718096;
        line-height: 1.5;
        background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
        padding: 12px;
        border-radius: 8px;
        border: 1px solid #e2e8f0;
        margin-top: 12px;
        font-style: italic;
    }

    .conversation-preview strong {
        color: #4a5568;
        font-style: normal;
        font-weight: 700;
        display: block;
        margin-bottom: 6px;
        font-size: 12px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    /* Sequential Number Badge */
    .seq-number {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 8px 16px;
        border-radius: 8px;
        font-weight: 900;
        font-size: 14px;
        display: inline-block;
        min-width: 50px;
        text-align: center;
        box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
    }

    /* Responsive */
    @media (max-width: 1200px) {
        .main-container {
            padding: 0 20px 40px;
        }
    }

    @media (max-width: 992px) {
        .navbar {
            padding: 0 20px;
        }
        
        .nav-links {
            gap: 15px;
        }
        
        .nav-link {
            padding: 8px 12px;
            font-size: 14px;
        }
        
        .nav-link span {
            display: none;
        }
        
        .nav-link i {
            font-size: 20px;
        }
    }

    @media (max-width: 768px) {
        .section-header {
            flex-direction: column;
            gap: 20px;
            text-align: center;
            padding: 20px;
        }
        
        .search-box input {
            width: 100%;
        }
        
        .requests-table {
            display: block;
            overflow-x: auto;
        }
        
        .requests-table th,
        .requests-table td {
            padding: 16px 20px;
            min-width: 140px;
        }
        
        .modal-content {
            margin: 15px;
            max-width: 95%;
        }
        
        .action-btn {
            padding: 10px 15px;
            font-size: 12px;
        }
        
        .stats-container {
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }
    }

    @media (max-width: 480px) {
        .navbar {
            padding: 0 15px;
        }
        
        .nav-brand h1 {
            font-size: 20px;
        }
        
        .page-header h1 {
            font-size: 26px;
            flex-direction: column;
            gap: 10px;
            text-align: center;
        }
        
        .stats-container {
            grid-template-columns: 1fr;
            padding: 0 10px;
        }
        
        .stat-count {
            font-size: 32px;
        }
        
        .modal-body {
            padding: 20px 15px;
        }
        
        .detail-row {
            flex-direction: column;
            gap: 5px;
        }
        
        .detail-label {
            min-width: auto;
        }
    }
</style>
</head>
<body>

<!-- Navigation -->
<nav class="navbar">
    <div class="nav-brand">
        <i class="fas fa-tint" style="color: var(--primary-color); font-size: 24px;"></i>
        <h1>BloodLink Admin</h1>
    </div>
    
    <div class="nav-links">
        <a href="admin.php" class="nav-link">
            <i class="fas fa-home"></i>
            Dashboard
        </a>
        <a href="Admin-requests.php" class="nav-link active">
            <i class="fas fa-inbox"></i>
            Manage Blood Request
        </a>
        <a href="users.php" class="nav-link">
            <i class="fas fa-users"></i>
            Manage Users
        </a>
        <a href="donors.php" class="nav-link">
            <i class="fas fa-hand-holding-heart"></i>
            Manage Donors
        </a>
        <a href="contact.php" class="nav-link">
            <i class="fas fa-envelope"></i>
            Contact Messages
        </a>
        <button class="theme-toggle" id="themeToggle">
            <i class="fas fa-moon"></i>
        </button>
    </div>
</nav>

<!-- Main Content -->
<div class="main-container">
    <!-- Page Header -->
    <div class="page-header">
        <h1>
            <i class="fas fa-tint"></i>
            Manage Blood Donation Requests
        </h1>
        <p>View, reply to, and manage all blood donation requests from users. Update status and communicate with users.</p>
    </div>

    <!-- Statistics -->
    <div class="stats-container">
        <div class="stat-card pending">
            <i class="fas fa-clock stat-icon"></i>
            <div class="stat-count"><?php echo $pending_count; ?></div>
            <div class="stat-label">Pending Requests</div>
        </div>
        
        <div class="stat-card processing">
            <i class="fas fa-cogs stat-icon"></i>
            <div class="stat-count"><?php echo $processing_count; ?></div>
            <div class="stat-label">Processing</div>
        </div>
        
        <div class="stat-card completed">
            <i class="fas fa-check-circle stat-icon"></i>
            <div class="stat-count"><?php echo $completed_count; ?></div>
            <div class="stat-label">Completed</div>
        </div>
        
        <div class="stat-card total">
            <i class="fas fa-tint stat-icon"></i>
            <div class="stat-count"><?php echo $total_requests; ?></div>
            <div class="stat-label">Total Requests</div>
        </div>
    </div>

    <!-- Table Section -->
    <div class="table-section">
        <div class="section-header">
            <h2><i class="fas fa-list-alt"></i> All Blood Donation Requests (Sequential Order)</h2>
            <div class="search-box">
                <input type="text" id="searchInput" placeholder="Search by blood group, location, hospital...">
                <button onclick="searchTable()">
                    <i class="fas fa-search"></i>
                </button>
            </div>
        </div>
        
        <?php if ($requests_result->num_rows > 0): ?>
            <div style="overflow-x: auto;">
                <table class="requests-table" id="requestsTable">
                    <thead>
                        <tr>
                            <th>Serial No.</th>
                            <th>Blood Group</th>
                            <th>Location</th>
                            <th>Hospital</th>
                            <th>Date Needed</th>
                            <th>Bags</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $serial_number = 1;
                        while($request = $requests_result->fetch_assoc()): 
                        ?>
                        <?php
                        // Get last reply for preview
                        $reply_sql = "SELECT reply_text, created_at FROM request_replies WHERE request_id = ? ORDER BY id ASC, created_at ASC LIMIT 1";
                        $reply_stmt = $conn->prepare($reply_sql);
                        $reply_stmt->bind_param("i", $request['id']);
                        $reply_stmt->execute();
                        $reply_result = $reply_stmt->get_result();
                        $last_reply = $reply_result->fetch_assoc();
                        $reply_stmt->close();
                        
                        // Get all replies for conversation view - ordered by ID (sequential)
                        $all_replies_sql = "SELECT * FROM request_replies WHERE request_id = ? ORDER BY id ASC, created_at ASC";
                        $all_replies_stmt = $conn->prepare($all_replies_sql);
                        $all_replies_stmt->bind_param("i", $request['id']);
                        $all_replies_stmt->execute();
                        $all_replies_result = $all_replies_stmt->get_result();
                        $all_replies = [];
                        $reply_serial = 1;
                        while($reply = $all_replies_result->fetch_assoc()) {
                            $reply['serial'] = $reply_serial++;
                            $all_replies[] = $reply;
                        }
                        $all_replies_stmt->close();
                        ?>
                        <tr>
                            <td>
                                <span class="seq-number"><?php echo $serial_number++; ?></span>
                                <br>
                                <!-- <small style="color: #718096; font-size: 11px; margin-top: 3px; display: block;">
                                    ID: <?php echo $request['id']; ?>
                                </small> -->
                            </td>
                            <td>
                                <span class="blood-group">
                                    <?php echo htmlspecialchars($request['blood_group']); ?>
                                </span>
                            </td>
                            <td><?php echo htmlspecialchars($request['location']); ?></td>
                            <td><?php echo htmlspecialchars($request['hospital_name']); ?></td>
                            <td>
                                <strong><?php echo date('M j, Y', strtotime($request['needed_date'])); ?></strong><br>
                                <small style="color: #718096; font-size: 12px;">
                                    <?php echo date('D', strtotime($request['needed_date'])); ?>
                                </small>
                            </td>
                            <td>
                                <span class="blood-bags">
                                    <?php echo htmlspecialchars($request['blood_bags']); ?> bag(s)
                                </span>
                            </td>
                            <td>
                                <span class="status-badge status-<?php echo $request['status']; ?>">
                                    <?php echo ucfirst($request['status']); ?>
                                </span>
                            </td>
                            <td style="min-width: 250px;">
                                <!-- Action Buttons -->
                                <div class="action-buttons">
                                    <button class="action-btn btn-view" onclick="viewRequestDetails(<?php echo $request['id']; ?>)">
                                        <i class="fas fa-eye"></i> View Details
                                    </button>
                                    <button class="action-btn btn-reply" onclick="openReplyModal(<?php echo $request['id']; ?>)">
                                        <i class="fas fa-reply"></i> Send Reply
                                    </button>
                                    <button class="action-btn btn-status" onclick="openStatusModal(<?php echo $request['id']; ?>, '<?php echo $request['status']; ?>')">
                                        <i class="fas fa-edit"></i> Update Status
                                    </button>
                                    <button class="action-btn btn-delete" onclick="openDeleteModal(<?php echo $request['id']; ?>)">
                                        <i class="fas fa-trash"></i> Delete Request
                                    </button>
                                </div>
                                
                                <!-- Request Details (Hidden by default) -->
                                <div id="details-<?php echo $request['id']; ?>" class="request-details" style="display: none;">
                                    <div class="detail-row">
                                        <span class="detail-label"><i class="fas fa-hashtag"></i> Request ID:</span>
                                        <span class="detail-value">#<?php echo $request['id']; ?></span>
                                    </div>
                                    <div class="detail-row">
                                        <span class="detail-label"><i class="fas fa-comment"></i> Reason:</span>
                                        <span class="detail-value"><?php echo nl2br(htmlspecialchars($request['reason'])); ?></span>
                                    </div>
                                    <div class="detail-row">
                                        <span class="detail-label"><i class="fas fa-phone"></i> Contact:</span>
                                        <span class="detail-value"><?php echo htmlspecialchars($request['contact_number']); ?></span>
                                    </div>
                                    <div class="detail-row">
                                        <span class="detail-label"><i class="fas fa-calendar"></i> Submitted:</span>
                                        <span class="detail-value"><?php echo date('F j, Y h:i A', strtotime($request['created_at'])); ?></span>
                                    </div>
                                    <div class="detail-row">
                                        <span class="detail-label"><i class="fas fa-history"></i> Total Replies:</span>
                                        <span class="detail-value">
                                            <?php echo $request['reply_count']; ?> message(s)
                                        </span>
                                    </div>
                                    
                                    <!-- Conversation History -->
                                    <?php if (!empty($all_replies)): ?>
                                    <div style="margin-top: 20px; border-top: 2px solid var(--secondary-color); padding-top: 15px;">
                                        <h4 style="color: var(--secondary-color); margin-bottom: 15px; display: flex; align-items: center; gap: 10px; font-size: 16px;">
                                            <i class="fas fa-comments"></i> Conversation History (Sequential Order)
                                        </h4>
                                        <div style="max-height: 180px; overflow-y: auto; padding: 10px; background: #f8fafc; border-radius: 8px;">
                                            <?php foreach ($all_replies as $reply): ?>
                                                <div style="margin-bottom: 10px; padding: 10px; background: white; border-radius: 8px; border-left: 4px solid <?php echo $reply['replied_by'] === 'admin' ? 'var(--secondary-color)' : 'var(--success-color)'; ?>;">
                                                    <div style="display: flex; justify-content: space-between; margin-bottom: 8px; align-items: center;">
                                                        <div>
                                                            <span style="background: <?php echo $reply['replied_by'] === 'admin' ? 'var(--secondary-color)' : 'var(--success-color)'; ?>; color: white; padding: 2px 8px; border-radius: 10px; font-size: 11px; font-weight: bold; margin-right: 8px;">
                                                                Message #<?php echo $reply['serial']; ?>
                                                            </span>
                                                            <span style="font-weight: bold; color: <?php echo $reply['replied_by'] === 'admin' ? 'var(--secondary-color)' : 'var(--success-color)'; ?>; font-size: 13px;">
                                                                <?php echo $reply['replied_by'] === 'admin' ? '<i class="fas fa-user-shield"></i> Admin' : '<i class="fas fa-user"></i> User'; ?>
                                                            </span>
                                                        </div>
                                                        <span style="font-size: 11px; color: #718096;">
                                                            <?php echo date('M j, g:i A', strtotime($reply['created_at'])); ?>
                                                        </span>
                                                    </div>
                                                    <div style="color: #2d3748; line-height: 1.5; font-size: 14px;">
                                                        <?php echo nl2br(htmlspecialchars($reply['reply_text'])); ?>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                </div>
                                
                                <?php if ($last_reply): ?>
                                <div class="conversation-preview">
                                    <strong>Last Reply (<?php echo date('M j, g:i A', strtotime($last_reply['created_at'])); ?>):</strong> 
                                    <?php echo substr(htmlspecialchars($last_reply['reply_text']), 0, 80); ?>
                                    <?php echo strlen($last_reply['reply_text']) > 80 ? '...' : ''; ?>
                                </div>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="no-data">
                <i class="fas fa-inbox"></i>
                <h3>No Blood Requests Found</h3>
                <p>Users haven't submitted any blood donation requests yet.</p>
                <p style="margin-top: 15px; color: #94a3b8;">
                    <i class="fas fa-info-circle"></i> 
                    When users submit requests through the Request Blood page, they will appear here automatically.
                </p>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Reply Modal -->
<div id="replyModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-reply"></i> Send Reply to User</h3>
            <button class="close-modal" onclick="closeModal('replyModal')">&times;</button>
        </div>
        <div class="modal-body">
            <form class="modal-form" method="POST" id="replyForm">
                <input type="hidden" name="request_id" id="replyRequestId">
                
                <div style="background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%); padding: 15px; border-radius: 10px; margin-bottom: 20px; border-left: 4px solid var(--secondary-color);">
                    <p style="color: var(--secondary-color); margin: 0; font-size: 14px; font-weight: 600; display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-info-circle"></i>
                        Your reply will be visible to the user on their request page. Be clear and helpful!
                    </p>
                </div>
                
                <label style="color: var(--dark-color); font-size: 14px; font-weight: 600; margin-bottom: 8px; display: block;">
                    Reply Message:
                </label>
                
                <textarea name="reply_text" placeholder="Write your reply message here...
                    
Example suggestions:
• We have found a donor for you. Please contact Mr. Rahman at 017XXXXXXXX
• The donor will be available tomorrow at 10 AM at the hospital
• Please bring the required documents and patient details
• We are still searching for a suitable donor, will update you soon
• The donor has been arranged, please confirm your availability" required></textarea>
                
                <div style="display: flex; gap: 12px; margin-top: 10px;">
                    <button type="submit" name="send_reply" style="flex: 1;">
                        <i class="fas fa-paper-plane"></i> Send Reply
                    </button>
                    <button type="button" onclick="closeModal('replyModal')" style="background: linear-gradient(135deg, #95a5a6 0%, #7f8c8d 100%); flex: 0.5;">
                        <i class="fas fa-times"></i> Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Status Update Modal -->
<div id="statusModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-edit"></i> Update Request Status</h3>
            <button class="close-modal" onclick="closeModal('statusModal')">&times;</button>
        </div>
        <div class="modal-body">
            <form class="modal-form" method="POST" id="statusForm">
                <input type="hidden" name="request_id" id="statusRequestId">
                
                <div style="background: linear-gradient(135deg, #fff3cd 0%, #ffeaa7 100%); padding: 15px; border-radius: 10px; margin-bottom: 20px; border-left: 4px solid var(--warning-color);">
                    <p style="color: #856404; margin: 0; font-size: 14px; font-weight: 600; display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-exclamation-circle"></i>
                        Updating status helps track request progress and informs the user.
                    </p>
                </div>
                
                <label style="color: var(--dark-color); font-size: 14px; font-weight: 600; margin-bottom: 8px; display: block;">
                    Select New Status:
                </label>
                
                <select name="status" id="statusSelect" required>
                    <option value="pending">⏳ Pending - Request received, waiting for action</option>
                    <option value="processing">🔄 Processing - Donor search in progress</option>
                    <option value="completed">✅ Completed - Blood arranged successfully</option>
                </select>
                
                <div style="display: flex; gap: 12px; margin-top: 10px;">
                    <button type="submit" name="update_status" style="flex: 1;">
                        <i class="fas fa-save"></i> Update Status
                    </button>
                    <button type="button" onclick="closeModal('statusModal')" style="background: linear-gradient(135deg, #95a5a6 0%, #7f8c8d 100%); flex: 0.5;">
                        <i class="fas fa-times"></i> Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div id="deleteModal" class="modal">
    <div class="modal-content">
        <div class="modal-header" style="background: linear-gradient(135deg, var(--danger-color) 0%, #c0392b 100%);">
            <h3><i class="fas fa-exclamation-triangle"></i> Confirm Deletion</h3>
            <button class="close-modal" onclick="closeModal('deleteModal')">&times;</button>
        </div>
        <div class="modal-body">
            <form class="modal-form" method="POST" id="deleteForm">
                <input type="hidden" name="request_id" id="deleteRequestId">
                
                <div style="text-align: center; margin-bottom: 25px;">
                    <i class="fas fa-trash" style="font-size: 50px; color: var(--danger-color); margin-bottom: 15px;"></i>
                    <h3 style="color: var(--danger-color); margin-bottom: 10px; font-size: 18px;">Are you sure?</h3>
                    <p style="color: #7f8c8d; line-height: 1.6; font-size: 14px;">
                        This will permanently delete the request and all associated replies.<br>
                        <strong style="color: var(--danger-color);">This action cannot be undone!</strong>
                    </p>
                </div>
                
                <div style="display: flex; gap: 12px; margin-top: 15px;">
                    <button type="button" onclick="closeModal('deleteModal')" style="background: linear-gradient(135deg, #95a5a6 0%, #7f8c8d 100%); flex: 1;">
                        <i class="fas fa-times"></i> Cancel
                    </button>
                    <button type="submit" name="delete_request" style="background: linear-gradient(135deg, var(--danger-color) 0%, #c0392b 100%); flex: 1;">
                        <i class="fas fa-trash"></i> Delete Permanently
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Toast Notification -->
<div id="toast" class="toast"></div>

<script>
// View Request Details
function viewRequestDetails(requestId) {
    const detailsDiv = document.getElementById('details-' + requestId);
    const isVisible = detailsDiv.style.display === 'block';
    
    // Close all other open details
    document.querySelectorAll('.request-details').forEach(div => {
        if (div.id !== 'details-' + requestId) {
            div.style.display = 'none';
        }
    });
    
    // Toggle current details
    detailsDiv.style.display = isVisible ? 'none' : 'block';
    
    // Scroll to details if opening
    if (!isVisible) {
        detailsDiv.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
}

// Modal Functions
function openReplyModal(requestId) {
    document.getElementById('replyRequestId').value = requestId;
    document.getElementById('replyModal').style.display = 'flex';
    document.getElementById('replyForm').querySelector('textarea').focus();
    document.body.style.overflow = 'hidden';
}

function openStatusModal(requestId, currentStatus) {
    document.getElementById('statusRequestId').value = requestId;
    document.getElementById('statusSelect').value = currentStatus;
    document.getElementById('statusModal').style.display = 'flex';
    document.body.style.overflow = 'hidden';
}

function openDeleteModal(requestId) {
    document.getElementById('deleteRequestId').value = requestId;
    document.getElementById('deleteModal').style.display = 'flex';
    document.body.style.overflow = 'hidden';
}

function closeModal(modalId) {
    document.getElementById(modalId).style.display = 'none';
    document.body.style.overflow = 'auto';
}

// Show toast notification
function showToast(message, type) {
    const toast = document.getElementById('toast');
    const icon = type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle';
    
    toast.innerHTML = `
        <i class="fas ${icon}"></i>
        <span>${message}</span>
    `;
    toast.className = `toast show ${type}`;
    
    setTimeout(() => {
        toast.classList.remove('show');
    }, 5000);
}

// Search Function
function searchTable() {
    const input = document.getElementById('searchInput');
    const filter = input.value.toLowerCase();
    const table = document.getElementById('requestsTable');
    const tr = table.getElementsByTagName('tr');
    let visibleCount = 0;
    
    for (let i = 1; i < tr.length; i++) {
        const td = tr[i].getElementsByTagName('td');
        let found = false;
        
        for (let j = 0; j < td.length; j++) {
            if (td[j]) {
                if (td[j].textContent.toLowerCase().indexOf(filter) > -1) {
                    found = true;
                    break;
                }
            }
        }
        
        tr[i].style.display = found ? '' : 'none';
        if (found) visibleCount++;
    }
    
    // Update serial numbers
    renumberTableRows();
    
    if (filter.length > 0) {
        showToast(`Found ${visibleCount} request(s) for "${filter}"`, 'success');
    }
}

// Renumber table rows sequentially
function renumberTableRows() {
    const table = document.getElementById('requestsTable');
    const rows = table.querySelectorAll('tbody tr');
    let sequentialNumber = 1;
    
    rows.forEach((row, index) => {
        if (row.style.display !== 'none') {
            const seqSpan = row.querySelector('.seq-number');
            if (seqSpan) {
                seqSpan.textContent = sequentialNumber++;
            }
        }
    });
}

// Theme Toggle Functionality
const themeToggle = document.getElementById('themeToggle');
const themeIcon = themeToggle.querySelector('i');

// Check for saved theme or prefer color scheme
const savedTheme = localStorage.getItem('theme') || 'light';
document.documentElement.setAttribute('data-theme', savedTheme);
updateThemeIcon(savedTheme);

themeToggle.addEventListener('click', () => {
    const currentTheme = document.documentElement.getAttribute('data-theme');
    const newTheme = currentTheme === 'light' ? 'dark' : 'light';
    
    document.documentElement.setAttribute('data-theme', newTheme);
    localStorage.setItem('theme', newTheme);
    updateThemeIcon(newTheme);
});

function updateThemeIcon(theme) {
    if (theme === 'dark') {
        themeIcon.className = 'fas fa-sun';
        document.body.style.backgroundColor = '#1a1a1a';
        document.body.style.color = '#ffffff';
    } else {
        themeIcon.className = 'fas fa-moon';
        document.body.style.backgroundColor = '#f5f7fa';
        document.body.style.color = '#333';
    }
}

// Handle Enter key in search
document.getElementById('searchInput').addEventListener('keypress', function(e) {
    if (e.key === 'Enter') {
        searchTable();
    }
});

// Handle search input clear
document.getElementById('searchInput').addEventListener('input', function(e) {
    if (this.value === '') {
        searchTable();
    }
});

// Initialize
document.addEventListener('DOMContentLoaded', function() {
    // Auto-refresh page every 60 seconds to see new requests
    setTimeout(function() {
        location.reload();
    }, 60000);
    
    // Show message from PHP if exists
    <?php if (isset($message)): ?>
    showToast('<?php echo $message; ?>', '<?php echo $message_type; ?>');
    <?php endif; ?>
});

// Handle Escape key to close modals
document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
        const modals = document.querySelectorAll('.modal');
        modals.forEach(modal => {
            if (modal.style.display === 'flex') {
                closeModal(modal.id);
            }
        });
    }
});
</script>

</body>
</html>
<?php
$conn->close();
?>