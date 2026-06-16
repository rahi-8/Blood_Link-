<!-- First.php -->
<?php
session_start();
if(!isset($_SESSION['user_id'])){
    header("Location: Login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Database Connection
$conn = new mysqli("localhost", "root", "", "bloodlink");
if ($conn->connect_error) die("Connection Failed: " . $conn->connect_error);

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = $conn->real_escape_string($_POST['Name']);
    $email = $conn->real_escape_string($_POST['Email']);
    $location = $conn->real_escape_string($_POST['Location']);
    $message = $conn->real_escape_string($_POST['Message']);

    // logged-in user type
    $sql = "INSERT INTO contact (Id, Name, Email, Location, Message, sender_type, user_id) 
            VALUES (NULL, '$name', '$email', '$location', '$message', 'user', '$user_id')";
    $conn->query($sql);

    header("Location: First.php?success=1");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Blood_Link - Home</title>
<link rel="stylesheet" href="Index.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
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
        <a href="#about">About Us</a>
        <a href="#contact">Contact</a>
    </div>

    <!-- Hero Section -->
    <section class="design">
        <h1>"One drop of blood can save a patient's life."</h1>
        <p>Blood_Link is a free and real-time digital platform built to save lives across Sylhet. We connect patients and families in urgent need of blood with voluntary donors who are ready to help.</p>
    </section>

    <!-- Info Section -->
    <section class="design2">
        <h1>Why Blood Donation?</h1>
        <p>Because one pint of your blood can save up to three lives. Blood cannot be manufactured — it can only come from generous donors like you.</p>
        <h1>Benefits of Donor:</h1>
        <ul>
            <li>Free health check-up before every donation.</li>
            <li>Improves heart health by balancing iron levels.</li>
            <li>Stimulates new blood cell production.</li>
            <li>Burns up to 500 calories per donation.</li>
            <li>Boosts mental well-being through the joy of giving.</li>
            <li>Be part of a life-saving community.</li>
        </ul>
    </section>

    <!-- About Section -->
    <section id="about" class="about-section">
        <h1>About Us</h1>
        <div class="java-des-container">
            <div class="java-des">
                <h2>What is Blood_Link?</h2>
                <p>Blood_Link is a digital blood management platform connecting donors and recipients. It helps manage blood availability and makes finding donors easier in emergencies.</p>
            </div>
            <div class="java-des">
                <h2>Why Blood_Link?</h2>
                <p>It's a free, automated, and secure platform ready to assist you anytime, ensuring a fast and reliable connection between donors and patients.</p>
            </div>
            <div class="java-des">
                <h2>How to Use?</h2>
                <p>Create or update your donor profile. Search donors by location and blood group. Connect directly through provided contact details.</p>
            </div>
        </div>

        <div class="mission">
            <h2>Our Mission</h2>
            <p>Eliminate blood scarcity by building a smart, connected, and responsive blood donor ecosystem.</p>
            <h2>Our Commitment</h2>
            <p>We ensure a reliable, safe, and efficient platform serving communities 24/7.</p>
        </div>
    </section>

    <!-- Contact Section -->
    <?php if(isset($_GET['success'])): ?>
        <p style="color:green; text-align:center;">Your message has been sent successfully!</p>
    <?php endif; ?>

    <section id="contact" class="contact-section">
        <h1>Contact</h1>
        <form action="" method="POST">
            <label>Name</label>
            <input type="text" name="Name" placeholder="Your Full Name" required>

            <label>Email</label>
            <input type="email" name="Email" placeholder="Your Email">

            <label>Location</label>
            <input type="text" name="Location" placeholder="Your Location" required>

            <label>Message</label>
            <textarea rows="6" name="Message" placeholder="Your Message" required></textarea>

            <button type="submit">Submit</button>
        </form>
    </section>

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