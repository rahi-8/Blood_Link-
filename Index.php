<!-- Index.php -->
<?php
// Database Connection
$conn = new mysqli("localhost", "root", "", "bloodlink");
if ($conn->connect_error) die("Connection Failed: " . $conn->connect_error);

// Form submission handling
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = $conn->real_escape_string($_POST['Name']);
    $email = $conn->real_escape_string($_POST['Email']);
    $location = $conn->real_escape_string($_POST['Location']);
    $message = $conn->real_escape_string($_POST['Message']);

    // visitor type add
    $sql = "INSERT INTO contact (Id, Name, Email, Location, Message, sender_type) 
            VALUES (NULL, '$name', '$email', '$location', '$message', 'visitor')";
    if ($conn->query($sql) === TRUE) {
        header("Location: Index.php?success=1");
        exit();
    }
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Main page of Blood-Link</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <link rel="stylesheet" type="text/css" href="first.css">
</head>
<body>

    <!--wrapper-->
    <div class="wrapper">
        <!--Navigation_bar-->
        <div class="navbar">
            <div class="left">
                <a href="#">Blood-Link</a>
            </div>
            <div class="right">
                <a href="#about">About Us</a>
                <a href="#contact">Contact</a>
                <a href="Second.php" class="login-btn">Login</a>
            </div>
        </div>
         
        <!--main/content-->
        <div class="main">
            
            <section class="design">
                <h1>“One drop of blood can save a patient's life.”</h1>
                <p>“Blood_Link is a free and real-time digital platform built to save lives across Sylhet. We connect patients and families in urgent need of blood with voluntary donors who are ready to help, ensuring that no one loses a life due to delay or scarcity.”</p>
            </section>

            <section class="design2">
                <h1>Why Blood Donation?</h1>
                <p>Because one pint of your blood can save up to three lives. Blood cannot be manufactured — it can only come from generous donors like you. A single donation is quick, safe, and one of the most powerful ways to make a difference in someone's life.</p>

                <h1>Benefits Of Donor:</h1>
                <ul>
                    <li>Free health check-up before every donation.</li>
                    <li>Improves heart health by balancing iron levels.</li>
                    <li>Stimulates new blood cell production.</li>
                    <li>Burns up to 500 calories per donation.</li>
                    <li>Boosts mental well-being through the joy of giving.</li>
                    <li>Be part of a life-saving community.</li>
                </ul>
            </section>

            <!-- About us -->
            <section id="about" class="about-section">
                <h1>About Us</h1>
              <h1>need blood</h1>

                <div class="java-des-container">
                    <div class="java-des">
                        <h2>What is Blood_Link?</h2>
                        <p>Blood_link is a digital blood management platform that connects blood donors and recipients. It helps manage blood availability and makes it easier to find donors during emergencies.</p>
                    </div>

                    <div class="java-des">
                        <h2>Why Blood_Link?</h2>
                        <p>Blood_Link offers a seamless, fully automated service that's free forever and ready to assist you anytime. With top-notch data security, we make sure your journey is quick, safe, and trustworthy.</p>
                    </div>

                    <div class="java-des">
                        <h2>How to use Blood_Link?</h2>
                        <p>Create or update your donor profile. When you need blood, simply search donors by location and blood group. The platform shares donor contact details so you can connect directly.</p>
                    </div>
                </div>

                <div class="mission">
                    <h2>Our Mission</h2>
                    <p>Our mission is to eliminate blood scarcity by building a smart, connected, and responsive blood donor ecosystem that saves lives every day.</p>

                    <h2>Our Commitment</h2>
                    <p>We are committed to maintaining a reliable, safe, and efficient platform that serves communities 24/7 — always ready to save lives with you.</p>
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
                    <input type="text" name="Name" placeholder="Write down your Full Name" required>

                    <label>Email</label>
                    <input type="email" name="Email" placeholder="Write down your Email">

                    <label>Location</label>
                    <input type="text" name="Location" placeholder="Write down your Location" required>

                    <label>Message</label>
                    <textarea rows="6" name="Message" placeholder="Write down your Opinion" required></textarea>

                    <button type="submit">Submit</button>
                </form>
            </section>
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
    </div>
</body>
</html>