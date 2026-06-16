<?php
// Database connection
$servername = "localhost";
$username = "root";
$password = "";
$database = "bloodlink";

$conn = new mysqli($servername, $username, $password, $database);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Get search filters
$blood_group = $_GET['blood_group'] ?? '';
$name = $_GET['name'] ?? '';
$city = $_GET['city'] ?? '';
$age = $_GET['age'] ?? '';
$number = $_GET['number'] ?? '';

// SQL Query - SHOW ONLY DONORS WHO LAST DONATED 4+ MONTHS AGO
$sql = "SELECT * FROM donors WHERE 1=1";
if ($blood_group != '') $sql .= " AND blood_group='" . $conn->real_escape_string($blood_group) . "'";
if ($name != '') $sql .= " AND name LIKE '%" . $conn->real_escape_string($name) . "%'";
if ($city != '') $sql .= " AND city LIKE '%" . $conn->real_escape_string($city) . "%'";
if ($age != '') $sql .= " AND age='" . $conn->real_escape_string($age) . "'";
if ($number != '') $sql .= " AND phone LIKE '%" . $conn->real_escape_string($number) . "'";

$result = $conn->query($sql);

// Filter donors who last donated 4+ months ago
$filtered_donors = [];
$eligible_count = 0;
$total_count = 0;

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $total_count++;
        $last_donation_date = $row["last_donation"];
        
        // If no last donation record, consider them eligible
        if (empty($last_donation_date) || $last_donation_date == '0000-00-00') {
            $row['eligible'] = true;
            $row['days_since_last_donation'] = 'No donation record';
            $filtered_donors[] = $row;
            $eligible_count++;
            continue;
        }
        
        // Calculate days since last donation
        $last_donation = new DateTime($last_donation_date);
        $today = new DateTime();
        $interval = $today->diff($last_donation);
        $months_since_donation = ($interval->y * 12) + $interval->m;
        $total_days = $interval->days;
        
        // Check if 4+ months (approximately 120 days) have passed
        if ($total_days >= 120) { // 4 months = ~120 days
            $row['eligible'] = true;
            $row['months_since_donation'] = $months_since_donation;
            $row['days_since_last_donation'] = $total_days;
            $filtered_donors[] = $row;
            $eligible_count++;
        } else {
            $row['eligible'] = false;
            $row['months_since_donation'] = $months_since_donation;
            $row['days_since_last_donation'] = $total_days;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Search Donor</title>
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
    .toast.info { background-color: #2196f3; }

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

    .search-section {
        margin-top: 100px;
        text-align: center;
        padding: 60px 30px;
        background: #e8f1ff;
        min-height: 400px;
    }
    .search-section h1 {
        font-size: 40px;
        margin-bottom: 20px;
        color: #b10404;
    }
    .search-section p {
        font-size: 18px;
        color: #666;
        margin-bottom: 40px;
        max-width: 700px;
        margin-left: auto;
        margin-right: auto;
    }
    .search-box {
        background: #fff;
        padding: 30px;
        border-radius: 15px;
        box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        max-width: 700px;
        margin: 0 auto;
    }
    .search-box label {
        font-size: 18px;
        display: block;
        margin-bottom: 8px;
        text-align: left;
        font-weight: 600;
        color: #333;
    }
    .search-box select, .search-box input {
        width: 100%;
        padding: 14px 15px;
        margin-bottom: 25px;
        border: 2px solid #ddd;
        border-radius: 8px;
        font-size: 16px;
        transition: border 0.3s;
        box-sizing: border-box;
    }
    .search-box select:focus, .search-box input:focus {
        border-color: #c50d0d;
        outline: none;
    }
    .search-box button {
        font-size: 18px;
        border: none;
        border-radius: 8px;
        background: linear-gradient(135deg, #c50d0d 0%, #8b0000 100%);
        color: #fff;
        padding: 15px 40px;
        cursor: pointer;
        transition: all 0.3s;
        font-weight: bold;
        display: block;
        margin: 10px auto 0;
        width: 200px;
        position: relative;
    }
    .search-box button:hover {
        transform: translateY(-3px);
        box-shadow: 0 5px 15px rgba(197, 13, 13, 0.3);
    }

    .search-container {
        text-align: center;
        margin: 50px auto;
        width: 90%;
        max-width: 1200px;
        padding: 0 20px;
    }
    
    .stats-info {
        background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%);
        border-radius: 12px;
        padding: 20px;
        margin-bottom: 30px;
        border-left: 5px solid #2196f3;
        text-align: left;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 15px;
    }
    
    .stat-item {
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 16px;
        font-weight: 600;
    }
    
    .stat-item i {
        font-size: 20px;
        color: #2196f3;
    }
    
    .stat-count {
        background: #fff;
        padding: 5px 15px;
        border-radius: 20px;
        font-weight: bold;
        color: #2196f3;
        box-shadow: 0 3px 8px rgba(33, 150, 243, 0.2);
    }
    
    .eligibility-note {
        background: linear-gradient(135deg, #fff3cd 0%, #ffeaa7 100%);
        border-radius: 12px;
        padding: 20px;
        margin-bottom: 30px;
        border-left: 5px solid #ffc107;
        text-align: left;
    }
    
    .eligibility-note h4 {
        color: #856404;
        margin-top: 0;
        margin-bottom: 10px;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .eligibility-note p {
        color: #856404;
        margin: 0;
        line-height: 1.6;
        font-size: 15px;
    }
    
    .results-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
        gap: 30px;
        margin-top: 20px;
    }
    
    .result-card {
        background: #ffffff;
        border-radius: 15px;
        padding: 25px;
        box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        text-align: left;
        transition: transform 0.3s ease, box-shadow 0.3s ease;
        border-top: 6px solid #c50d0d;
        position: relative;
        overflow: hidden;
    }
    
    .result-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 6px;
        background: linear-gradient(90deg, #c50d0d, #3f0000);
    }
    
    .result-card:hover {
        transform: translateY(-8px);
        box-shadow: 0 15px 35px rgba(0,0,0,0.15);
    }
    
    .donor-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 20px;
    }
    
    .blood-group {
        font-size: 28px;
        font-weight: 900;
        color: #c50d0d;
        background: #ffeaea;
        padding: 10px 20px;
        border-radius: 8px;
        display: inline-block;
        box-shadow: 0 4px 10px rgba(197, 13, 13, 0.2);
        border: 2px solid #ffcccc;
    }
    
    .eligibility-badge {
        background: #4caf50;
        color: white;
        padding: 6px 15px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: bold;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        box-shadow: 0 3px 8px rgba(76, 175, 80, 0.3);
    }
    
    .donor-details {
        display: grid;
        gap: 15px;
    }
    
    .detail-row {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 8px 0;
        border-bottom: 1px solid #f0f0f0;
    }
    
    .detail-row:last-child {
        border-bottom: none;
    }
    
    .detail-row i {
        color: #c50d0d;
        font-size: 18px;
        width: 24px;
        text-align: center;
    }
    
    .detail-label {
        font-weight: 600;
        color: #666;
        min-width: 120px;
    }
    
    .detail-value {
        color: #333;
        font-weight: 500;
    }
    
    .last-donation-box {
        background: #f8f9fa;
        padding: 15px;
        border-radius: 8px;
        margin-top: 15px;
        border-left: 4px solid #2196f3;
    }
    
    .last-donation-box .detail-label {
        color: #2196f3;
    }
    
    .last-donation-box .detail-value {
        color: #2196f3;
        font-weight: bold;
    }
    
    .no-results {
        text-align: center;
        padding: 60px 40px;
        background: white;
        border-radius: 15px;
        box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        margin-top: 30px;
    }
    
    .no-results i {
        font-size: 80px;
        color: #e0e6ed;
        margin-bottom: 20px;
        opacity: 0.5;
        display: block;
    }
    
    .no-results h3 {
        color: #666;
        margin-bottom: 15px;
        font-weight: 700;
    }
    
    .no-results p {
        color: #94a3b8;
        max-width: 500px;
        margin: 0 auto;
        line-height: 1.6;
    }

    @media (max-width: 992px) {
        .nav { left: 0; width: 100%; }
        .search-section { padding: 40px 20px; margin-top: 80px; }
        .results-grid { grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); }
        .stats-info { flex-direction: column; align-items: flex-start; }
    }
    
    @media (max-width: 768px) {
        .search-section h1 { font-size: 32px; }
        .search-box { padding: 25px 20px; }
        .results-grid { grid-template-columns: 1fr; }
        .detail-row { flex-direction: column; align-items: flex-start; gap: 5px; }
        .detail-label { min-width: auto; }
    }
    
    @media (max-width: 600px) {
        .nav { font-size: 12px; }
        .search-section h1 { font-size: 28px; }
        .donor-header { flex-direction: column; align-items: flex-start; gap: 15px; }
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
    <div class="nav"><h1>Search Eligible Donors</h1></div>

    <section class="search-section">
        <h1>Find Eligible Blood Donors</h1>
        <p>Search for donors who are eligible to donate blood (minimum 4 months since last donation)</p>

        <div class="search-box">
            <form action="" method="GET">
                <label for="blood_group">Blood Group</label>
                <select id="blood_group" name="blood_group">
                    <option value="">-- Select Blood Group --</option>
                    <option value="A+" <?php echo ($blood_group == 'A+') ? 'selected' : ''; ?>>A+</option>
                    <option value="A-" <?php echo ($blood_group == 'A-') ? 'selected' : ''; ?>>A-</option>
                    <option value="B+" <?php echo ($blood_group == 'B+') ? 'selected' : ''; ?>>B+</option>
                    <option value="B-" <?php echo ($blood_group == 'B-') ? 'selected' : ''; ?>>B-</option>
                    <option value="O+" <?php echo ($blood_group == 'O+') ? 'selected' : ''; ?>>O+</option>
                    <option value="O-" <?php echo ($blood_group == 'O-') ? 'selected' : ''; ?>>O-</option>
                    <option value="AB+" <?php echo ($blood_group == 'AB+') ? 'selected' : ''; ?>>AB+</option>
                    <option value="AB-" <?php echo ($blood_group == 'AB-') ? 'selected' : ''; ?>>AB-</option>
                </select>

                <label for="city">City</label>
                <input type="text" id="city" name="city" placeholder="Enter city name" value="<?php echo htmlspecialchars($city); ?>">

                <button type="submit"><i class="fa fa-search"></i> Search Eligible Donors</button>
            </form>
        </div>
    </section>

    <section class="search-container">
        <?php if (!empty($blood_group) || !empty($city)): ?>
            <!-- Statistics Info -->
            <div class="stats-info">
                <div class="stat-item">
                    <i class="fa fa-users"></i>
                    <span>Total Donors Found:</span>
                    <span class="stat-count"><?php echo $total_count; ?></span>
                </div>
                <div class="stat-item">
                    <i class="fa fa-check-circle"></i>
                    <span>Eligible Donors (4+ months):</span>
                    <span class="stat-count"><?php echo $eligible_count; ?></span>
                </div>
                <div class="stat-item">
                    <i class="fa fa-percentage"></i>
                    <span>Eligibility Rate:</span>
                    <span class="stat-count">
                        <?php 
                        if ($total_count > 0) {
                            echo round(($eligible_count / $total_count) * 100, 1) . '%';
                        } else {
                            echo '0%';
                        }
                        ?>
                    </span>
                </div>
            </div>
            
            <!-- Eligibility Note -->
            <div class="eligibility-note">
                <h4><i class="fa fa-info-circle"></i> Eligibility Criteria</h4>
                <p>Only showing donors who are eligible to donate blood according to medical guidelines (minimum 4 months/120 days since last donation). Donors without any donation record are also shown as they are eligible to donate.</p>
            </div>
            
            <!-- Results -->
            <?php if ($eligible_count > 0): ?>
                <h2 style="color: #333; margin-bottom: 25px; text-align: left;">
                    <i class="fa fa-list"></i> Eligible Donors List (<?php echo $eligible_count; ?> donors)
                </h2>
                
                <div class="results-grid">
                    <?php foreach ($filtered_donors as $donor): ?>
                        <div class="result-card">
                            <div class="donor-header">
                                <div class="blood-group"><?php echo htmlspecialchars($donor['blood_group']); ?></div>
                                <div class="eligibility-badge">
                                    <i class="fa fa-check"></i> Eligible
                                </div>
                            </div>
                            
                            <div class="donor-details">
                                <div class="detail-row">
                                    <i class="fa fa-user"></i>
                                    <span class="detail-label">Name:</span>
                                    <span class="detail-value"><?php echo htmlspecialchars($donor['name']); ?></span>
                                </div>
                                
                                <div class="detail-row">
                                    <i class="fa fa-map-marker"></i>
                                    <span class="detail-label">City:</span>
                                    <span class="detail-value"><?php echo htmlspecialchars($donor['city']); ?></span>
                                </div>
                                
                                                               
                                <?php if (!empty($donor['age'])): ?>
                                <div class="detail-row">
                                    <i class="fa fa-calendar"></i>
                                    <span class="detail-label">Age:</span>
                                    <span class="detail-value"><?php echo htmlspecialchars($donor['age']); ?> years</span>
                                </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="last-donation-box">
                                <div class="detail-row">
                                    <i class="fa fa-tint"></i>
                                    <span class="detail-label">Last Donation:</span>
                                    <span class="detail-value">
                                        <?php 
                                        if (empty($donor['last_donation']) || $donor['last_donation'] == '0000-00-00') {
                                            echo 'No donation record';
                                        } else {
                                            $months = $donor['months_since_donation'] ?? 0;
                                            $days = $donor['days_since_last_donation'] ?? 0;
                                            echo date('F j, Y', strtotime($donor['last_donation'])) . 
                                                 ' (' . $months . ' months ago)';
                                        }
                                        ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <script>
                window.addEventListener('load', function() {
                    showToast('Found <?php echo $eligible_count; ?> eligible donor(s)!', 'success');
                });
                </script>
                
            <?php else: ?>
                <div class="no-results">
                    <i class="fa fa-search"></i>
                    <h3>No Eligible Donors Found</h3>
                    <p>No donors found matching your criteria who are eligible to donate (4+ months since last donation).</p>
                    <p style="margin-top: 15px; color: #666;">
                        <i class="fa fa-lightbulb-o"></i> Try searching with different blood group or city.
                    </p>
                </div>
                
                <script>
                window.addEventListener('load', function() {
                    showToast('No eligible donors found. Try different search criteria.', 'info');
                });
                </script>
                
            <?php endif; ?>
            
        <?php elseif ($_SERVER['REQUEST_METHOD'] == 'GET' && empty($_GET)): ?>
            <!-- Initial State - No search performed yet -->
            <div class="no-results" style="margin-top: 0;">
                <i class="fa fa-search"></i>
                <h3>Search for Eligible Donors</h3>
                <p>Use the search form above to find eligible blood donors.</p>
                <p style="margin-top: 15px; color: #666; font-weight: bold;">
                    <i class="fa fa-heart"></i> Only donors who are eligible to donate (4+ months since last donation) will be shown.
                </p>
            </div>
            
        <?php else: ?>
            <!-- Search performed but no filters selected -->
            <div class="no-results">
                <i class="fa fa-filter"></i>
                <h3>Please Select Search Criteria</h3>
                <p>Please select a blood group or enter a city to search for eligible donors.</p>
            </div>
        <?php endif; ?>
    </section>

    <div id="toast" class="toast"></div>

    <script>
    function showToast(message, type) {
        const toast = document.getElementById('toast');
        toast.textContent = message;
        toast.className = 'toast show ' + type;
        setTimeout(() => toast.classList.remove('show'), 5000);
    }
    
    // Auto-fill blood group from URL parameter
    document.addEventListener('DOMContentLoaded', function() {
        const urlParams = new URLSearchParams(window.location.search);
        const bloodGroup = urlParams.get('blood_group');
        if (bloodGroup) {
            document.getElementById('blood_group').value = bloodGroup;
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