<?php
$conn = new mysqli("localhost", "root", "", "bloodlink");
if ($conn->connect_error) die("Connection Failed: " . $conn->connect_error);

// Delete donor
if(isset($_GET['delete_id'])) {
    $delete_id = $conn->real_escape_string($_GET['delete_id']);
    $conn->query("DELETE FROM donors WHERE id = '$delete_id'");
    $success_message = "Donor deleted successfully!";
}

// Get all donors
$result = $conn->query("SELECT * FROM donors ORDER BY id DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manage Donors - Admin</title>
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

/* Blood Group Cards */
.blood-groups-section {
    margin-bottom: 30px;
}
.section-title {
    font-size: 24px;
    font-weight: 700;
    color: var(--text-color);
    margin-bottom: 20px;
    text-align: center;
}
.blood-groups-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}
.blood-group-card {
    background: var(--card-bg);
    padding: 25px 20px;
    border-radius: 12px;
    box-shadow: var(--shadow);
    text-align: center;
    transition: all 0.3s ease;
    border-top: 5px solid;
    position: relative;
    overflow: hidden;
}
.blood-group-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.15);
}
.blood-group-card.a-plus { border-color: #d51818; }
.blood-group-card.a-minus { border-color: #dc3545; }
.blood-group-card.b-plus { border-color: #fd7e14; }
.blood-group-card.b-minus { border-color: #e83e8c; }
.blood-group-card.ab-plus { border-color: #6f42c1; }
.blood-group-card.ab-minus { border-color: #20c997; }
.blood-group-card.o-plus { border-color: #198754; }
.blood-group-card.o-minus { border-color: #0dcaf0; }

.blood-group-header {
    font-size: 14px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 1px;
    margin-bottom: 10px;
    opacity: 0.8;
    color: var(--text-color);
}
.blood-group-type {
    font-size: 32px;
    font-weight: 700;
    margin-bottom: 5px;
    color: var(--text-color);
}
.blood-group-count {
    font-size: 36px;
    font-weight: 800;
    margin-bottom: 10px;
    color: var(--text-color);
}
.blood-group-percentage {
    font-size: 14px;
    color: var(--text-color);
    opacity: 0.7;
    font-weight: 500;
}

/* Table Container */
.table-container {
    background: var(--card-bg);
    border-radius: 12px;
    box-shadow: var(--shadow);
    overflow: hidden;
    margin-bottom: 30px;
}
table {
    width: 100%;
    border-collapse: collapse;
    min-width: 800px;
}
th, td {
    padding: 15px 20px;
    text-align: center;
    border-bottom: 1px solid var(--border-color);
}
th {
    background: var(--primary-color);
    color: white;
    font-size: 16px;
    font-weight: 600;
}
tr:nth-child(even) {
    background: color-mix(in srgb, var(--primary-color) 5%, transparent);
}
tr:hover {
    background: color-mix(in srgb, var(--primary-color) 10%, transparent);
}

/* Blood Group Badge */
.blood-group-badge {
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
    border: 1px solid;
    display: inline-block;
}
.blood-group-badge.a-plus { background: #ffebee; color: #d32f2f; border-color: #ffcdd2; }
.blood-group-badge.a-minus { background: #fce4ec; color: #c2185b; border-color: #f8bbd9; }
.blood-group-badge.b-plus { background: #fff3e0; color: #ef6c00; border-color: #ffcc80; }
.blood-group-badge.b-minus { background: #fce4ec; color: #ad1457; border-color: #f48fb1; }
.blood-group-badge.ab-plus { background: #f3e5f5; color: #7b1fa2; border-color: #e1bee7; }
.blood-group-badge.ab-minus { background: #e0f2f1; color: #00796b; border-color: #b2dfdb; }
.blood-group-badge.o-plus { background: #e8f5e8; color: #2e7d32; border-color: #c8e6c9; }
.blood-group-badge.o-minus { background: #e1f5fe; color: #0277bd; border-color: #b3e5fc; }

/* Action Buttons */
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
@media (max-width: 1200px) {
    .blood-groups-grid {
        grid-template-columns: repeat(4, 1fr);
    }
}

@media (max-width: 992px) {
    .blood-groups-grid {
        grid-template-columns: repeat(3, 1fr);
    }
}

@media (max-width: 768px) {
    body {
        padding: 15px;
    }
    .header {
        padding: 20px 15px;
        margin-bottom: 20px;
    }
    .blood-groups-grid {
        grid-template-columns: repeat(2, 1fr);
        gap: 15px;
    }
    .blood-group-card {
        padding: 20px 15px;
    }
    .blood-group-type {
        font-size: 28px;
    }
    .blood-group-count {
        font-size: 30px;
    }
    .table-container {
        margin: 0 -15px;
        width: calc(100% + 30px);
        border-radius: 0;
    }
    th, td {
        padding: 10px 8px;
        font-size: 14px;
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
}

@media (max-width: 576px) {
    body {
        padding: 10px;
    }
    .blood-groups-grid {
        grid-template-columns: 1fr;
    }
    .header {
        padding: 15px 10px;
    }
    .head-1 {
        font-size: 24px;
    }
    .blood-group-card {
        padding: 15px 10px;
    }
    .blood-group-type {
        font-size: 24px;
    }
    .blood-group-count {
        font-size: 26px;
    }
    th, td {
        padding: 8px 6px;
        font-size: 12px;
    }
}

/* Scrollbar */
.table-container {
    overflow-x: auto;
}
.table-container::-webkit-scrollbar {
    height: 8px;
}
.table-container::-webkit-scrollbar-track {
    background: var(--bg-color);
}
.table-container::-webkit-scrollbar-thumb {
    background: var(--primary-color);
    border-radius: 4px;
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
        <h1 class="head-1">Manage Donors</h1>
        <p>View and manage all blood donors</p>
    </div>

    <?php if(isset($success_message)): ?>
        <div class="alert alert-success" id="successAlert">
            <i class="fas fa-check-circle"></i> <?php echo $success_message; ?>
        </div>
    <?php endif; ?>

    <?php
    // Calculate statistics for all blood groups
    $total_donors = $result->num_rows;
    
    // Count blood groups
    $blood_groups = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
    $blood_stats = [];
    foreach($blood_groups as $group) {
        $count_result = $conn->query("SELECT COUNT(*) as count FROM donors WHERE blood_group = '$group'");
        $blood_stats[$group] = $count_result->fetch_assoc()['count'];
    }
    ?>

    <!-- Blood Group Cards Section -->
    <div class="blood-groups-section">
        <h2 class="section-title">Blood Group Statistics</h2>
        <div class="blood-groups-grid">
            <!-- A+ Card -->
            <div class="blood-group-card a-plus">
                <div class="blood-group-header">Blood Group</div>
                <div class="blood-group-type">A+</div>
                <div class="blood-group-count"><?php echo $blood_stats['A+']; ?></div>
                <div class="blood-group-percentage">
                    <?php echo $total_donors > 0 ? round(($blood_stats['A+'] / $total_donors) * 100, 1) : 0; ?>% of total
                </div>
            </div>

            <!-- A- Card -->
            <div class="blood-group-card a-minus">
                <div class="blood-group-header">Blood Group</div>
                <div class="blood-group-type">A-</div>
                <div class="blood-group-count"><?php echo $blood_stats['A-']; ?></div>
                <div class="blood-group-percentage">
                    <?php echo $total_donors > 0 ? round(($blood_stats['A-'] / $total_donors) * 100, 1) : 0; ?>% of total
                </div>
            </div>

            <!-- B+ Card -->
            <div class="blood-group-card b-plus">
                <div class="blood-group-header">Blood Group</div>
                <div class="blood-group-type">B+</div>
                <div class="blood-group-count"><?php echo $blood_stats['B+']; ?></div>
                <div class="blood-group-percentage">
                    <?php echo $total_donors > 0 ? round(($blood_stats['B+'] / $total_donors) * 100, 1) : 0; ?>% of total
                </div>
            </div>

            <!-- B- Card -->
            <div class="blood-group-card b-minus">
                <div class="blood-group-header">Blood Group</div>
                <div class="blood-group-type">B-</div>
                <div class="blood-group-count"><?php echo $blood_stats['B-']; ?></div>
                <div class="blood-group-percentage">
                    <?php echo $total_donors > 0 ? round(($blood_stats['B-'] / $total_donors) * 100, 1) : 0; ?>% of total
                </div>
            </div>

            <!-- AB+ Card -->
            <div class="blood-group-card ab-plus">
                <div class="blood-group-header">Blood Group</div>
                <div class="blood-group-type">AB+</div>
                <div class="blood-group-count"><?php echo $blood_stats['AB+']; ?></div>
                <div class="blood-group-percentage">
                    <?php echo $total_donors > 0 ? round(($blood_stats['AB+'] / $total_donors) * 100, 1) : 0; ?>% of total
                </div>
            </div>

            <!-- AB- Card -->
            <div class="blood-group-card ab-minus">
                <div class="blood-group-header">Blood Group</div>
                <div class="blood-group-type">AB-</div>
                <div class="blood-group-count"><?php echo $blood_stats['AB-']; ?></div>
                <div class="blood-group-percentage">
                    <?php echo $total_donors > 0 ? round(($blood_stats['AB-'] / $total_donors) * 100, 1) : 0; ?>% of total
                </div>
            </div>

            <!-- O+ Card -->
            <div class="blood-group-card o-plus">
                <div class="blood-group-header">Blood Group</div>
                <div class="blood-group-type">O+</div>
                <div class="blood-group-count"><?php echo $blood_stats['O+']; ?></div>
                <div class="blood-group-percentage">
                    <?php echo $total_donors > 0 ? round(($blood_stats['O+'] / $total_donors) * 100, 1) : 0; ?>% of total
                </div>
            </div>

            <!-- O- Card -->
            <div class="blood-group-card o-minus">
                <div class="blood-group-header">Blood Group</div>
                <div class="blood-group-type">O-</div>
                <div class="blood-group-count"><?php echo $blood_stats['O-']; ?></div>
                <div class="blood-group-percentage">
                    <?php echo $total_donors > 0 ? round(($blood_stats['O-'] / $total_donors) * 100, 1) : 0; ?>% of total
                </div>
            </div>
        </div>
    </div>

    <!-- Donors Table -->
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>SL No</th> <!-- Changed from ID to SL No -->
                    <th>Name</th>
                    <th>Blood Group</th>
                    <th>Phone</th>
                    <th>City</th>
                    <th>Last Donation</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if($result->num_rows > 0): 
                    $serial = 1; // Start serial number
                    while($row = $result->fetch_assoc()): 
                        $bg_class = strtolower(str_replace('+', '-plus', str_replace('-', '-minus', $row['blood_group'])));
                ?>
                    <tr>
                        <td><strong><?php echo $serial; ?></strong></td> <!-- Serial number instead of database ID -->
                        <td><?php echo htmlspecialchars($row['name']); ?></td>
                        <td>
                            <span class="blood-group-badge <?php echo $bg_class; ?>">
                                <?php echo htmlspecialchars($row['blood_group']); ?>
                            </span>
                        </td>
                        <td><?php echo htmlspecialchars($row['phone']); ?></td>
                        <td><?php echo htmlspecialchars($row['city']); ?></td>
                        <td><?php echo !empty($row['last_donation']) ? date('M d, Y', strtotime($row['last_donation'])) : 'Never'; ?></td>
                        <td>
                            <a href="?delete_id=<?php echo $row['id']; ?>" class="btn btn-danger" 
                               onclick="return confirm('Are you sure you want to delete donor #<?php echo $serial; ?> - <?php echo htmlspecialchars($row['name']); ?>?')">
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
                        <td colspan="7">
                            <div class="empty-state">
                                <i class="fas fa-users-slash"></i>
                                <h3>No Donors Found</h3>
                                <p>There are no donors in the database yet.</p>
                            </div>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
// Auto-hide success message
document.addEventListener('DOMContentLoaded', function() {
    const successAlert = document.getElementById('successAlert');
    if(successAlert) {
        setTimeout(() => {
            successAlert.style.opacity = '0';
            setTimeout(() => {
                successAlert.style.display = 'none';
            }, 300);
        }, 3000);
    }
});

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
</script>

</body>
</html>