<?php
session_start();

// Check if user is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: second.php");
    exit();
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
<title>Admin Dashboard - BloodLink</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
<link rel="stylesheet" href="admin.css">
<style>
    .logout-btn {
        background: red;
        color: whitesmoke;
        border: none;
        padding: 10px 20px;
        border-radius: 6px;
        cursor: pointer;
        font-weight: 600;
        display: flex;
        align-items: center;
        gap: 8px;
        transition: all 0.3s;
        text-decoration: none;
    }

    .logout-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(8, 176, 210, 0.88);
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
            <a href="Admin-requests.php" class="nav-link ">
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


            <!-- ✅ Logout Button -->
            <a href="?logout=true" class="logout-btn" onclick="return confirm('Are you sure you want to logout?')">
                <i class="fas fa-sign-out-alt"></i>
                <span>Logout</span>
            </a>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="container">
        <!-- Welcome Section -->
        <div class="welcome-section">
            <h1>Welcome to Admin Dashboard</h1>
            <p>Manage your BloodLink platform efficiently and effectively</p>
        </div>

        <!-- Statistics -->
        <!-- <div class="stats-grid">
            <div class="stat-card">
                <i class="fas fa-users stat-icon"></i>
                <h3><?php echo $users_count; ?></h3>
                <p>Total Users</p>
            </div>
            
            <div class="stat-card">
                <i class="fas fa-hand-holding-heart stat-icon"></i>
                <h3><?php echo $donors_count; ?></h3>
                <p>Blood Donors</p>
            </div>
            
            <div class="stat-card">
                <i class="fas fa-envelope stat-icon"></i>
                <h3><?php echo $messages_count; ?></h3>
                <p>Messages</p>
            </div>
            
            <div class="stat-card">
                <i class="fas fa-comment-dots stat-icon"></i>
                <h3><?php echo $pending_replies; ?></h3>
                <p>Pending Replies</p>
            </div>
        </div> -->

        <!-- Quick Actions -->
        <div class="quick-actions">
            <h2 class="section-title">Quick Actions</h2>
            <div class="actions-grid">
                <div class="action-card">
                    <i class="fas fa-users action-icon"></i>
                    <h3>Manage Users</h3>
                    <p>View, edit, and manage all registered users</p>
                    <a href="users.php" class="btn">Go to Users</a>
                </div>
                
                <div class="action-card">
                    <i class="fas fa-hand-holding-heart action-icon"></i>
                    <h3>Manage Donors</h3>
                    <p>View and manage blood donors and their information</p>
                    <a href="donors.php" class="btn">Go to Donors</a>
                </div>
                
                <div class="action-card">
                    <i class="fas fa-envelope action-icon"></i>
                    <h3>Contact Messages</h3>
                    <p>Respond to user inquiries and contact messages</p>
                    <a href="contact.php" class="btn">Go to Messages</a>
                </div>
            </div>
        </div>

        <!-- Recent Activity -->
        <div class="recent-activity">
            <h2 class="section-title">Recent Activity</h2>
            <div class="activity-list">
                <div class="activity-item">
                    <div class="activity-icon">
                        <i class="fas fa-user-plus"></i>
                    </div>
                    <div class="activity-content">
                        <p>New user registration</p>
                        <span class="activity-time">2 minutes ago</span>
                    </div>
                </div>
                
                <div class="activity-item">
                    <div class="activity-icon">
                        <i class="fas fa-hand-holding-heart"></i>
                    </div>
                    <div class="activity-content">
                        <p>New donor added to the system</p>
                        <span class="activity-time">1 hour ago</span>
                    </div>
                </div>
                
                <div class="activity-item">
                    <div class="activity-icon">
                        <i class="fas fa-envelope"></i>
                    </div>
                    <div class="activity-content">
                        <p>New contact message received</p>
                        <span class="activity-time">3 hours ago</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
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
    </script>
</body>
</html>