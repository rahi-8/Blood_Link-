<!-- contact.php -->
<?php
$conn = new mysqli("localhost", "root", "", "bloodlink");
if ($conn->connect_error) die("Connection Failed: " . $conn->connect_error);

// Update reply - just for user 
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['contact_id'])){
    $id = $conn->real_escape_string($_POST['contact_id']);
    $reply = $conn->real_escape_string($_POST['reply']);
    
    $conn->query("UPDATE contact SET reply='$reply' WHERE Id='$id' AND sender_type='user'");
    
    // Success message
    echo "<script>alert('Reply sent successfully to user!');</script>";
}

// Delete message
if(isset($_GET['delete_id'])) {
    $delete_id = $conn->real_escape_string($_GET['delete_id']);
    $conn->query("DELETE FROM contact WHERE Id = '$delete_id'");
    echo "<script>alert('Message deleted successfully!'); window.location.href='contact.php';</script>";
    exit();
}

// Get all messages (visitor & user )
$result = $conn->query("SELECT * FROM contact ORDER BY Id DESC");
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Contact Messages - Admin</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
<style>
:root {
    --primary-color: #d51818;
    --secondary-color: #007bff;
    --bg-color: #f8f9fa;
    --card-bg: #ffffff;
    --text-color: #333333;
    --border-color: #e9ecef;
    --shadow: 0 4px 15px rgba(0,0,0,0.1);
}

[data-theme="dark"] {
    --primary-color: #ff6b6b;
    --secondary-color: #4dabf7;
    --bg-color: #1a1a1a;
    --card-bg: #2d2d2d;
    --text-color: #ffffff;
    --border-color: #404040;
    --shadow: 0 4px 15px rgba(0,0,0,0.3);
}

* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
    transition: background-color 0.3s ease, color 0.3s ease, border-color 0.3s ease;
}

body {
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    background: var(--bg-color);
    color: var(--text-color);
    margin: 0;
    line-height: 1.6;
}

/* Navigation */
.navbar {
    background: var(--card-bg);
    padding: 0 20px;
    box-shadow: var(--shadow);
    position: sticky;
    top: 0;
    z-index: 1000;
    display: flex;
    justify-content: space-between;
    align-items: center;
    height: 70px;
}

.nav-brand {
    display: flex;
    align-items: center;
    gap: 10px;
}

.nav-brand h1 {
    color: var(--primary-color);
    font-size: 24px;
    font-weight: 700;
}

.nav-links {
    display: flex;
    gap: 30px;
    align-items: center;
}

.nav-link {
    text-decoration: none;
    color: var(--text-color);
    font-weight: 600;
    padding: 10px 15px;
    border-radius: 8px;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    gap: 8px;
}

.nav-link:hover, .nav-link.active {
    background: var(--primary-color);
    color: white;
    transform: translateY(-2px);
}

.theme-toggle {
    background: none;
    border: none;
    color: var(--text-color);
    font-size: 20px;
    cursor: pointer;
    padding: 10px;
    border-radius: 50%;
    transition: all 0.3s ease;
}

.theme-toggle:hover {
    background: var(--primary-color);
    color: white;
}

/* Main Content */
.container {
    max-width: 1400px;
    margin: 0 auto;
    padding: 30px 20px;
}

.header {
    background: linear-gradient(135deg, var(--primary-color), #b31515);
    color: white;
    padding: 30px;
    text-align: center;
    border-radius: 15px;
    margin-bottom: 30px;
    box-shadow: var(--shadow);
}
.head-1 {
    font-size: clamp(28px, 4vw, 48px);
    margin: 0 0 10px 0;
    font-weight: 700;
}
.header p {
    font-size: clamp(16px, 2vw, 20px);
    margin: 0;
    opacity: 0.9;
}

/* Success Message */
.alert {
    padding: 15px 20px;
    margin: 20px 0;
    border-radius: 8px;
    font-weight: 500;
    text-align: center;
    animation: slideDown 0.3s ease;
    background: var(--card-bg);
    border: 1px solid var(--border-color);
    color: var(--text-color);
}
.alert-success {
    background: #d1e7dd;
    color: #0f5132;
    border: 1px solid #badbcc;
}
@keyframes slideDown {
    from { transform: translateY(-20px); opacity: 0; }
    to { transform: translateY(0); opacity: 1; }
}

/* Statistics */
.stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}
.stat-card {
    background: var(--card-bg);
    padding: 25px 20px;
    border-radius: 12px;
    box-shadow: var(--shadow);
    text-align: center;
    transition: all 0.3s ease;
    border-left: 5px solid var(--primary-color);
}
.stat-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.15);
}
.stat-card h3 {
    margin: 0;
    color: var(--primary-color);
    font-size: clamp(24px, 3vw, 32px);
    font-weight: 700;
}
.stat-card p {
    margin: 8px 0 0 0;
    color: var(--text-color);
    font-size: 14px;
    font-weight: 500;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

/* Table Container */
.table-container {
    background: var(--card-bg);
    border-radius: 12px;
    box-shadow: var(--shadow);
    overflow-x: auto;
    margin-bottom: 30px;
}
table {
    width: 100%;
    border-collapse: collapse;
    min-width: 1200px;
}
th, td {
    padding: 15px 20px;
    text-align: left;
    border-bottom: 1px solid var(--border-color);
}
th {
    background: var(--primary-color);
    color: white;
    font-size: 16px;
    font-weight: 600;
    text-align: center;
}
tr:nth-child(even) {
    background: color-mix(in srgb, var(--primary-color) 5%, transparent);
}
tr:hover {
    background: color-mix(in srgb, var(--primary-color) 10%, transparent);
}

/* Sender Type Badge */
.sender-type {
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
    display: inline-block;
    text-transform: uppercase;
}
.visitor { 
    background: #e3f2fd; 
    color: #1976d2; 
}
.user { 
    background: #e8f5e8; 
    color: #2e7d32; 
}

/* Reply Form */
.reply-form {
    display: flex;
    gap: 10px;
    align-items: center;
    flex-wrap: wrap;
}
input[type=text]{ 
    flex: 1;
    min-width: 200px;
    padding: 10px 15px;
    border: 2px solid var(--border-color);
    border-radius: 8px;
    font-size: 14px;
    background: var(--bg-color);
    color: var(--text-color);
    transition: border-color 0.3s ease;
}
input[type=text]:focus {
    outline: none;
    border-color: var(--primary-color);
    box-shadow: 0 0 0 3px color-mix(in srgb, var(--primary-color) 20%, transparent);
}
.btn {
    padding: 8px 16px;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    font-size: 12px;
    font-weight: 600;
    text-decoration: none;
    transition: all 0.3s ease;
    display: inline-block;
    text-align: center;
}
.btn-primary {
    background: var(--primary-color);
    color: white;
}
.btn-primary:hover {
    background: #b31515;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(213, 24, 24, 0.3);
}
.btn-danger {
    background: #dc3545;
    color: white;
}
.btn-danger:hover {
    background: #c82333;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(220, 53, 69, 0.3);
}
.action-buttons {
    display: flex;
    gap: 8px;
    align-items: center;
}

/* Status Messages */
.replied {
    color: #2e7d32;
    font-weight: 600;
    background: #e8f5e8;
    padding: 6px 12px;
    border-radius: 6px;
    font-size: 13px;
}
.no-reply {
    color: #d32f2f;
    font-style: italic;
    background: #ffebee;
    padding: 6px 12px;
    border-radius: 6px;
    font-size: 13px;
}
.no-action {
    color: var(--text-color);
    font-style: italic;
    opacity: 0.7;
    padding: 6px 12px;
    border-radius: 6px;
    font-size: 13px;
    background: var(--bg-color);
}

/* Empty State */
.empty-state {
    text-align: center;
    padding: 40px 20px;
    color: var(--text-color);
}
.empty-state i {
    font-size: 48px;
    margin-bottom: 15px;
    color: var(--border-color);
}

/* Responsive Design */
@media (max-width: 768px) {
    body {
        padding: 15px;
    }
    
    .navbar {
        flex-direction: column;
        height: auto;
        padding: 15px;
    }
    
    .nav-links {
        flex-direction: column;
        gap: 10px;
        width: 100%;
        margin-top: 15px;
    }
    
    .nav-link {
        width: 100%;
        justify-content: center;
    }
    
    .stats {
        grid-template-columns: repeat(2, 1fr);
        gap: 15px;
    }
    
    .header {
        padding: 20px 15px;
        margin-bottom: 20px;
    }
    
    .table-container {
        margin: 0 -15px;
        width: calc(100% + 30px);
        border-radius: 0;
    }
    
    th, td {
        padding: 12px 15px;
        font-size: 14px;
    }
    
    .reply-form {
        flex-direction: column;
        gap: 8px;
        align-items: stretch;
    }
    
    input[type="text"] {
        min-width: auto;
        width: 100%;
    }
    
    .btn {
        width: 100%;
        margin-bottom: 5px;
    }
    
    .action-buttons {
        flex-direction: column;
        align-items: stretch;
    }
}

@media (max-width: 576px) {
    body {
        padding: 10px;
    }
    
    .stats {
        grid-template-columns: 1fr;
    }
    
    .header {
        padding: 15px 10px;
        border-radius: 10px;
    }
    
    .head-1 {
        font-size: 24px;
    }
    
    .header p {
        font-size: 14px;
    }
    
    th, td {
        padding: 10px 12px;
        font-size: 12px;
    }
    
    .sender-type {
        font-size: 10px;
        padding: 4px 8px;
    }
    
    .stat-card h3 {
        font-size: 20px;
    }
    
    .stat-card p {
        font-size: 12px;
    }
}

/* Scrollbar  */
.table-container::-webkit-scrollbar {
    height: 8px;
}
.table-container::-webkit-scrollbar-track {
    background: var(--bg-color);
    border-radius: 4px;
}
.table-container::-webkit-scrollbar-thumb {
    background: var(--primary-color);
    border-radius: 4px;
}
.table-container::-webkit-scrollbar-thumb:hover {
    background: #b31515;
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
            <a href="admin.php" class="nav-link active">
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

<div class="container">
    <div class="header">
        <h1 class="head-1">Contact Messages</h1>
        <p>Manage all contact messages and send replies</p>
    </div>

    <?php
    // Calculate statistics - just user ar pending replies count 
    $total_messages = 0;
    $visitor_messages = 0;
    $user_messages = 0;
    $pending_user_replies = 0;

    $temp_result = $conn->query("SELECT * FROM contact");
    while($row = $temp_result->fetch_assoc()) {
        $total_messages++;
        
        // Safe way to check sender_type
        $sender_type = isset($row['sender_type']) ? $row['sender_type'] : 'visitor';
        
        if($sender_type == 'visitor') {
            $visitor_messages++;
        } else {
            $user_messages++;
            // just user ar pending replies counting
            if(empty($row['reply'])) {
                $pending_user_replies++;
            }
        }
    }
    ?>

    <!-- Statistics -->
    <div class="stats">
        <div class="stat-card">
            <h3><?php echo $total_messages; ?></h3>
            <p>Total Messages</p>
        </div>
        <div class="stat-card">
            <h3><?php echo $visitor_messages; ?></h3>
            <p>Visitor Messages</p>
        </div>
        <div class="stat-card">
            <h3><?php echo $user_messages; ?></h3>
            <p>User Messages</p>
        </div>
        <div class="stat-card">
            <h3><?php echo $pending_user_replies; ?></h3>
            <p>Pending User Replies</p>
        </div>
    </div>

    <!-- Messages Table -->
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>SL No</th>
                    <th>Sender Type</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Location</th>
                    <th>Message</th>
                    <th>Reply</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if($result->num_rows > 0): 
                    $serial = 1; // Start serial number
                ?>
                    <?php while($row = $result->fetch_assoc()): 
                        $sender_type = isset($row['sender_type']) ? $row['sender_type'] : 'visitor';
                        $reply_value = isset($row['reply']) ? $row['reply'] : '';
                    ?>
                    <tr>
                        <td style="text-align: center;"><strong><?php echo $serial; ?></strong></td>
                        <td>
                            <span class="sender-type <?= $sender_type ?>">
                                <?= strtoupper($sender_type) ?>
                            </span>
                        </td>
                        <td><?= htmlspecialchars($row['Name']) ?></td>
                        <td><?= htmlspecialchars($row['Email']) ?></td>
                        <td><?= htmlspecialchars($row['Location']) ?></td>
                        <td style="max-width: 300px; word-wrap: break-word;"><?= htmlspecialchars($row['Message']) ?></td>
                        <td>
                            <?php if($sender_type == 'user'): ?>
                                <!-- just User ar reply form -->
                                <form method="POST" action="" class="reply-form">
                                    <input type="hidden" name="contact_id" value="<?= $row['Id'] ?>">
                                    <input type="text" name="reply" 
                                           value="<?= htmlspecialchars($reply_value) ?>" 
                                           placeholder="Write reply..." 
                                           required>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-reply"></i> Send
                                    </button>
                                </form>
                            <?php else: ?>
                                <!-- Visitor ar jonno -->
                                <span class="no-action">No Reply</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <!-- Delete Button -->
                            <a href="?delete_id=<?= $row['Id'] ?>" class="btn btn-danger" 
                               onclick="return confirm('Are you sure you want to delete message #<?php echo $serial; ?> from <?= htmlspecialchars($row['Name']) ?>?')">
                                <i class="fas fa-trash"></i> Delete
                            </a>
                        </td>
                    </tr>
                    <?php 
                    $serial++; // Increment serial number
                    endwhile; 
                    ?>
                <?php else: ?>
                    <tr>
                        <td colspan="8">
                            <div class="empty-state">
                                <i class="fas fa-envelope-open"></i>
                                <h3>No Messages Found</h3>
                                <p>There are no contact messages yet.</p>
                            </div>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
// Theme Toggle Functionality
const themeToggle = document.getElementById('themeToggle');
const themeIcon = themeToggle.querySelector('i');

// Load saved theme or default to light
const savedTheme = localStorage.getItem('theme') || 'light';
document.documentElement.setAttribute('data-theme', savedTheme);
updateThemeIcon(savedTheme);

// Toggle theme on click
themeToggle.addEventListener('click', () => {
    const currentTheme = document.documentElement.getAttribute('data-theme');
    const newTheme = currentTheme === 'light' ? 'dark' : 'light';
    
    document.documentElement.setAttribute('data-theme', newTheme);
    localStorage.setItem('theme', newTheme);
    updateThemeIcon(newTheme);
});

// Update theme icon
function updateThemeIcon(theme) {
    if (theme === 'dark') {
        themeIcon.className = 'fas fa-sun';
    } else {
        themeIcon.className = 'fas fa-moon';
    }
}

// Active link highlighting
const currentPage = window.location.pathname.split('/').pop();
const navLinks = document.querySelectorAll('.nav-link');

navLinks.forEach(link => {
    if (link.getAttribute('href') === currentPage) {
        link.classList.add('active');
    } else {
        link.classList.remove('active');
    }
});

// Form validation and feedback
document.addEventListener('DOMContentLoaded', function() {
    const forms = document.querySelectorAll('.reply-form');
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            const replyInput = this.querySelector('input[name="reply"]');
            if(replyInput.value.trim() === '') {
                e.preventDefault();
                replyInput.focus();
                replyInput.style.borderColor = '#dc3545';
                return false;
            }
        });
    });
});
</script>

</body>
</html>