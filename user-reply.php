<?php
session_start();

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database connection
$servername = "localhost";
$username = "root";
$password = "";
$database = "bloodlink";

$conn = new mysqli($servername, $username, $password, $database);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    // Redirect to login page
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'] ?? 'User';

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['request_id']) && isset($_POST['reply_text'])) {
        $request_id = $conn->real_escape_string($_POST['request_id']);
        $reply_text = $conn->real_escape_string($_POST['reply_text']);
        
        // First, let's check if the request exists
        $check_sql = "SELECT id FROM requests WHERE id = '$request_id'";
        $check_result = $conn->query($check_sql);
        
        if ($check_result && $check_result->num_rows > 0) {
            // Insert user's reply with 'user' as replied_by
            $sql = "INSERT INTO request_replies (request_id, reply_text, replied_by) 
                    VALUES ('$request_id', '$reply_text', 'user')";
            
            if ($conn->query($sql) === TRUE) {
                // Success - redirect back with success message
                $_SESSION['message'] = "Your reply has been sent to admin successfully!";
                $_SESSION['message_type'] = "success";
            } else {
                // Database error
                $_SESSION['message'] = "Error: Could not save your reply. Please try again.";
                $_SESSION['message_type'] = "error";
            }
        } else {
            // Request doesn't exist
            $_SESSION['message'] = "Error: Invalid request. Please try again.";
            $_SESSION['message_type'] = "error";
        }
    } else {
        // Missing fields
        $_SESSION['message'] = "Error: Please fill in all required fields.";
        $_SESSION['message_type'] = "error";
    }
    
    // Redirect back to Request-Blood.php
    header("Location: Request-Blood.php");
    exit();
} else {
    // If accessed directly without POST, redirect
    header("Location: Request-Blood.php");
    exit();
}

$conn->close();
?>