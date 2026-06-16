<?php
include('smtp/PHPMailerAutoload.php');

function send_otp_email($receiverEmail, $otp) {
    $subject = "Email Verification - Blood_Link";
    $emailbody = "
    <!DOCTYPE html>
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; background-color: #f4f4f4; padding: 20px; }
            .container { background: white; padding: 30px; border-radius: 10px; max-width: 600px; margin: 0 auto; }
            .header { background: #ea0b0b; color: white; padding: 20px; text-align: center; border-radius: 10px 10px 0 0; }
            .otp-code { font-size: 32px; font-weight: bold; color: #2766b2; text-align: center; margin: 20px 0; padding: 15px; background: #f0f8ff; border-radius: 8px; letter-spacing: 5px; }
            .footer { margin-top: 20px; padding: 15px; background: #f8f9fa; border-radius: 8px; text-align: center; color: #666; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h2>Blood_Link Email Verification</h2>
            </div>
            <p>Hello,</p>
            <p>Thank you for registering with Blood_Link. Use the following OTP to verify your email address:</p>
            
            <div class='otp-code'>$otp</div>
            
            <p>This OTP will expire in <strong>5 minutes</strong>.</p>
            <p>If you didn't request this verification, please ignore this email.</p>
            
            <div class='footer'>
                <p>© 2024 Blood_Link. All rights reserved.</p>
            </div>
        </div>
    </body>
    </html>";

    return smtp_mailer($receiverEmail, $subject, $emailbody);
}

function smtp_mailer($to, $subject, $msg) {
    $mail = new PHPMailer(); 
    $mail->IsSMTP(); 
    $mail->SMTPAuth = true; 
    $mail->SMTPSecure = 'tls'; 
    $mail->Host = "smtp.gmail.com";
    $mail->Port = 587; 
    $mail->IsHTML(true);
    $mail->CharSet = 'UTF-8';
    $mail->Username = "mahbuburchowdhury7@gmail.com";
    $mail->Password = "hwol ezkh hwbg tsyb";
    $mail->SetFrom("mahbuburchowdhury7@gmail.com", "Blood_Link");
    $mail->Subject = $subject;
    $mail->Body = $msg;
    $mail->AddAddress($to);
    
    $mail->SMTPOptions = array(
        'ssl' => array(
            'verify_peer' => false,
            'verify_peer_name' => false,
            'allow_self_signed' => false
        )
    );
    
    if(!$mail->Send()) {
        error_log("Email sending failed: " . $mail->ErrorInfo);
        return false;
    } else {
        return true;
    }
}
?>