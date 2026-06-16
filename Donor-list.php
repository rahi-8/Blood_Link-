<?php
session_start();
if(!isset($_SESSION['user_id'])){
    header("Location: /Blood1/Login.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "bloodlink");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$result = $conn->query("SELECT * FROM donors");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Blood_Link - Donor List</title>
<link rel="stylesheet" href="Index.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
<style>
.table-container {
    margin-top: 0px;
    padding: 20px 40px;
    overflow-x: auto; 
}
table {
    width: 100%;
    border-collapse: collapse;
    background: #fff;
    box-shadow: 0 3px 10px rgba(193, 16, 16, 0.64);
    border-radius: 10px;
    overflow: hidden;
}
th, td {
    padding: 12px 15px;
    text-align: center;
    border-bottom: 1px solid #ddd;
}
th {
    background: #940303ff;
    color: white;
    font-size: 18px;
}
tr:nth-child(even) {
    background: #b7260d28;
}
tr:hover {
    background: #7dd4d9a5;
}

/* ---------- Responsive ---------- */
@media (max-width: 768px) {
    .table-container {
        padding: 10px;
    }
    th, td {
        padding: 8px;
        font-size: 14px;
    }
    table {
        font-size: 14px;
    }
}
</style>
</head>
<body>

<!-- Sidebar Toggle for Mobile -->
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
    <div class="navbar">
        <h2 style="color: #fff;">Blood Donor List</h2>
    </div>

    <div class="table-container">
        <table>
            <tr>
                <th>SL No</th> <!-- Changed from "ID" -->
                <th>Name</th>
                <th>Blood Group</th>
                <th>City</th>
                <th>Last Donation</th>
            </tr>
            <?php
            if ($result->num_rows > 0) {
                $serial = 1; // Start serial number from 1
                while($row = $result->fetch_assoc()) {
                    echo "<tr>
                        <td>{$serial}</td> <!-- Show serial number -->
                        <td>{$row['name']}</td>
                        <td>{$row['blood_group']}</td>
                        <td>{$row['city']}</td>
                        <td>{$row['last_donation']}</td>
                    </tr>";
                    $serial++; // Increment serial number
                }
            } else {
                echo "<tr><td colspan='6'>No donors found</td></tr>";
            }
            $conn->close();
            ?>
        </table>
    </div>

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

</body>
</html>