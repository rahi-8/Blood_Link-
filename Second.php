<?php
session_start();

$show_register = $_SESSION['show_register'] ?? false;
unset($_SESSION['show_register']);

// login part
$login_errors = $_SESSION['login_errors'] ?? [];
$old_email = $_SESSION['old_email'] ?? "";

// reg part
$reg_errors = $_SESSION['reg_errors'] ?? [];
$old_reg = $_SESSION['old_reg'] ?? [];

unset($_SESSION['login_errors'], $_SESSION['old_email'], $_SESSION['reg_errors'], $_SESSION['old_reg']);
function e($s){ return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blood_Link - Login & Register</title>
    <!-- Bootstrap Icons CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body {
            font-family: 'Arial', sans-serif;
            background: linear-gradient(to right, #9fe6f5,#3f7172);
            display: flex;
            justify-content:center ;
            align-items: center;
            height: 100vh;
            margin: 0;
        }

        .form-container {
            background-color: #5a5151ff;
            padding: 40px 30px;
            border-radius: 15px;
            box-shadow: 0 10px 25px rgba(33, 33, 56, 0.1);
            width: 400px;
            text-align: center;
        }

        .form-container h2 {
            margin-bottom: 10px;
            font-size: 2.2rem;
            font-weight: bold;
        }

        .blood-text {
            color: #ea0b0b;
        }

        .link-text {
            color: #2766b2; 
        }

        .form-subtitle {
            font-size: 1rem;
            color: #ffffff;
            margin-bottom: 15px;
            font-style: italic;
        }

        label {
            display: block;
            text-align: left;
            margin: 8px 0 5px 0;
            font-weight: bold;
            color: #ffffff;
        }

        .input-group {
            position: relative;
            margin-bottom: 15px;
        }

        input {
            display: block;
            width: 100%;
            padding: 12px 40px 12px 12px;
            border: 1px solid #36a3e1;
            border-radius: 8px;
            font-size: 1rem;
            box-sizing: border-box;
        }

        .password-toggle {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            cursor: pointer;
            color: #666;
            font-size: 1.2rem;
            padding: 0;
            width: 24px;
            height: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .password-toggle:hover {
            color: #333;
        }

        button[type="submit"] {
            width: 80%;
            padding: 12px;
            margin-top: 10px;
            background-color: #5c8495;
            color: #ffffff;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            cursor: pointer;
            transition: 0.3s;
        }

        button[type="submit"]:hover {
            background-color: #d96e70;
        }

        .toggle-text {
            margin-top: 15px;
            font-size: 0.9rem;
            color: #ffffff;
        }

        .toggle-text a {
            color: #ffeb3b;
            cursor: pointer;
            text-decoration: none;
            font-weight: bold;
        }

        .toggle-text a:hover {
            text-decoration: underline;
        }

        .field-error, .general-error {
            color: #ff0505;
            font-size: 0.9rem;
            margin-top: -10px;
            margin-bottom: 10px;
            text-align: left;
            background: rgba(255,5,5,0.1);
            padding: 8px;
            border-radius: 5px;
            border: 1px solid #ff0505;
        }

        /* Password Validation Styles */
        #message {
            display: none;
            background: rgba(241, 241, 241, 0.9);
            color: #000;
            position: relative;
            padding: 15px;
            margin-top: 10px;
            border-radius: 8px;
            font-size: 0.8rem;
        }

        #message p {
            padding: 5px 25px;
            font-size: 0.8rem;
            margin: 5px 0;
        }

        .valid {
            color: green;
        }

        .valid:before {
            position: relative;
            left: -25px;
            content: "✔";
        }

        .invalid {
            color: red;
        }

        .invalid:before {
            position: relative;
            left: -25px;
            content: "✖";
        }

        .password-requirements {
            text-align: left;
            margin-top: 5px;
        }
    </style>
</head>
<body>
    <div class="form-container">
        <!-- Login Form -->
        <div id="loginForm" style="display: block;">
            <h2><span class="blood-text">Blood</span><span class="link-text">Link</span></h2>
            <p class="form-subtitle">Connect, Donate & Save Lives</p>

            <?php if (!empty($login_errors['general'])): ?>
                <div class="general-error"><?= e($login_errors['general']) ?></div>
            <?php endif; ?>

            <form action="login.php" method="POST"> 
                <label for="email">Email:</label>
                <input type="email" id="email" name="email" placeholder="Enter your email" 
                       value="<?= e($old_email) ?>" required>
                <?php if (!empty($login_errors['email'])): ?>
                    <div class="field-error"><?= e($login_errors['email']) ?></div>
                <?php endif; ?>

                <label for="loginPassword">Password:</label>
                <div class="input-group">
                    <input type="password" id="loginPassword" name="password" placeholder="Enter your password" required>
                    <button type="button" class="password-toggle" onclick="togglePassword('loginPassword', 'loginEyeIcon')">
                        <i id="loginEyeIcon" class="bi bi-eye-fill"></i>
                    </button>
                </div>
                <?php if (!empty($login_errors['password'])): ?>
                    <div class="field-error"><?= e($login_errors['password']) ?></div>
                <?php endif; ?>

                <button type="submit">Login</button>
            </form>
            <p class="toggle-text">Don't have an account? <a onclick="showRegister()">Register here</a></p>
        </div>

        <!-- Register Form -->
        <div id="registerForm" style="display: none;">
            <h2><span class="blood-text">Create</span> <span class="link-text">Account</span></h2>
            <p class="form-subtitle">Join us & Save Lives</p>

            <?php if (!empty($reg_errors['general'])): ?>
                <div class="general-error"><?= e($reg_errors['general']) ?></div>
            <?php endif; ?>

            <form action="registration.php" method="POST" onsubmit="return validatePassword()">
                <label for="fullname">Full Name:</label>
                <input type="text" id="fullname" name="fullname" placeholder="Enter your full name" 
                       value="<?= e($old_reg['fullname'] ?? '') ?>" required>
                <?php if (!empty($reg_errors['fullname'])): ?>
                    <div class="field-error"><?= e($reg_errors['fullname']) ?></div>
                <?php endif; ?>

                <label for="regemail">Email:</label>
                <input type="email" id="regemail" name="regemail" placeholder="Enter your email" 
                       value="<?= e($old_reg['email'] ?? '') ?>" required>
                <?php if (!empty($reg_errors['regemail'])): ?>
                    <div class="field-error"><?= e($reg_errors['regemail']) ?></div>
                <?php endif; ?>

                <label for="regusername">Username:</label>
                <input type="text" id="regusername" name="regusername" placeholder="Choose a username" 
                       value="<?= e($old_reg['username'] ?? '') ?>" required>
                <?php if (!empty($reg_errors['regusername'])): ?>
                    <div class="field-error"><?= e($reg_errors['regusername']) ?></div>
                <?php endif; ?>

                <label for="regPassword">Password:</label>
                <div class="input-group">
                    <input type="password" id="regPassword" name="regpassword" placeholder="Enter your password" 
                           pattern="(?=.*\d)(?=.*[a-z])(?=.*[A-Z]).{8,}" 
                           title="Must contain at least one number, one uppercase and lowercase letter, and at least 8 characters" 
                           required
                           onfocus="showPasswordMessage()"
                           onblur="hidePasswordMessage()"
                           onkeyup="validatePasswordStrength()">
                    <button type="button" class="password-toggle" onclick="togglePassword('regPassword', 'regEyeIcon')">
                        <i id="regEyeIcon" class="bi bi-eye-fill"></i>
                    </button>
                </div>

                <!-- Password Validation Message -->
                <div id="message">
                    <h4 style="margin: 0 0 10px 0;">Password must contain:</h4>
                    <p id="letter" class="invalid">A <b>lowercase</b> letter</p>
                    <p id="capital" class="invalid">A <b>capital (uppercase)</b> letter</p>
                    <p id="number" class="invalid">A <b>number</b></p>
                    <p id="length" class="invalid">Minimum <b>8 characters</b></p>
                </div>

                <?php if (!empty($reg_errors['regpassword'])): ?>
                    <div class="field-error"><?= e($reg_errors['regpassword']) ?></div>
                <?php endif; ?>

                <label for="confirmPassword">Confirm Password:</label>
                <div class="input-group">
                    <input type="password" id="confirmPassword" name="confirmpass" placeholder="Confirm your password" required>
                    <button type="button" class="password-toggle" onclick="togglePassword('confirmPassword', 'confirmEyeIcon')">
                        <i id="confirmEyeIcon" class="bi bi-eye-fill"></i>
                    </button>
                </div>
                <?php if (!empty($reg_errors['confirmpass'])): ?>
                    <div class="field-error"><?= e($reg_errors['confirmpass']) ?></div>
                <?php endif; ?>

                <button type="submit">Register</button>
            </form>
            <p class="toggle-text">Already have an account? <a onclick="showLogin()">Login here</a></p>
        </div>
    </div>

    <script>
        // Form toggle functions
        function showRegister() {
            document.getElementById("loginForm").style.display = "none";
            document.getElementById("registerForm").style.display = "block";
            // Reset password validation when switching to register
            resetPasswordValidation();
        }
        
        function showLogin() {
            document.getElementById("registerForm").style.display = "none";
            document.getElementById("loginForm").style.display = "block";
            // Hide password message when switching to login
            hidePasswordMessage();
        }

        // Password toggle function
        function togglePassword(inputId, eyeIconId) {
            const passwordInput = document.getElementById(inputId);
            const eyeIcon = document.getElementById(eyeIconId);
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                eyeIcon.className = 'bi bi-eye-slash-fill';
            } else {
                passwordInput.type = 'password';
                eyeIcon.className = 'bi bi-eye-fill';
            }
        }

        // Password validation functions
        function showPasswordMessage() {
            document.getElementById("message").style.display = "block";
        }

        function hidePasswordMessage() {
            // Don't hide immediately, wait a bit to allow clicking on validation message
            setTimeout(() => {
                document.getElementById("message").style.display = "none";
            }, 300);
        }

        function resetPasswordValidation() {
            const elements = ['letter', 'capital', 'number', 'length'];
            elements.forEach(id => {
                const element = document.getElementById(id);
                element.classList.remove("valid");
                element.classList.add("invalid");
            });
        }

        function validatePasswordStrength() {
            const password = document.getElementById('regPassword');
            const letter = document.getElementById('letter');
            const capital = document.getElementById('capital');
            const number = document.getElementById('number');
            const length = document.getElementById('length');

            // Validate lowercase letters
            const lowerCaseLetters = /[a-z]/g;
            if(password.value.match(lowerCaseLetters)) {  
                letter.classList.remove("invalid");
                letter.classList.add("valid");
            } else {
                letter.classList.remove("valid");
                letter.classList.add("invalid");
            }
            
            // Validate capital letters
            const upperCaseLetters = /[A-Z]/g;
            if(password.value.match(upperCaseLetters)) {  
                capital.classList.remove("invalid");
                capital.classList.add("valid");
            } else {
                capital.classList.remove("valid");
                capital.classList.add("invalid");
            }

            // Validate numbers
            const numbers = /[0-9]/g;
            if(password.value.match(numbers)) {  
                number.classList.remove("invalid");
                number.classList.add("valid");
            } else {
                number.classList.remove("valid");
                number.classList.add("invalid");
            }
            
            // Validate length
            if(password.value.length >= 8) {
                length.classList.remove("invalid");
                length.classList.add("valid");
            } else {
                length.classList.remove("valid");
                length.classList.add("invalid");
            }
        }

        function validatePassword() {
            const password = document.getElementById('regPassword');
            const confirmPassword = document.getElementById('confirmPassword');
            
            // Check if password meets all requirements
            const hasLower = /[a-z]/.test(password.value);
            const hasUpper = /[A-Z]/.test(password.value);
            const hasNumber = /[0-9]/.test(password.value);
            const hasLength = password.value.length >= 8;
            
            if (!(hasLower && hasUpper && hasNumber && hasLength)) {
                alert('Please make sure your password meets all the requirements.');
                password.focus();
                return false;
            }
            
            if (password.value !== confirmPassword.value) {
                alert('Passwords do not match!');
                confirmPassword.focus();
                return false;
            }
            
            return true;
        }

        // Show register form if there are registration errors or show_register is true
        <?php if ($show_register || !empty($reg_errors)): ?>
            showRegister();
        <?php endif; ?>
    </script>
</body>
</html>