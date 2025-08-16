<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require '../../vendor/autoload.php';

function sendCustomEmail($to, $name, $subject, $messageBody) {
    $mail = new PHPMailer(true);

    try {
        // SMTP Settings
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'enoweweh@gmail.com'; // your email
        $mail->Password = 'ooan ryim piqh lmie'; // app password
        $mail->SMTPSecure = 'tls';
        $mail->Port = 587;

        // Email Content
        $mail->setFrom('youremail@gmail.com', 'Stevo Digital Internship Management System');
        $mail->addAddress($to, $name);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        
        $message = "
    <html>
    <head>
        <title>{$subject}</title>
        <style>
            body {
                font-family: Arial, sans-serif;
                background-color: #f4f4f4;
                margin: 0;
                padding: 0;
            }
            .email-container {
                background-color: #ffffff;
                max-width: 600px;
                margin: 30px auto;
                padding: 20px;
                border-radius: 10px;
                box-shadow: 0 4px 8px rgba(0,0,0,0.1);
            }
            .email-header {
                background-color: #ff3d00;
                padding: 15px;
                border-radius: 10px 10px 0 0;
                text-align: center;
                color: white;
                font-size: 20px;
                font-weight: bold;
            }
            .email-body {
                padding: 20px;
                color: #333;
                line-height: 1.6;
                font-size: 16px;
            }
            .email-footer {
                padding: 15px;
                font-size: 14px;
                color: #666;
                text-align: center;
                border-top: 1px solid #ddd;
            }
        </style>
    </head>
    <body>
        <div class='email-container'>
            <div class='email-header'>{$subject}</div>
            <div class='email-body'>
                <p>Hello <strong>{$name}</strong>,</p>
                <p>{$messageBody}</p>
                <p>Best regards,<br>IMS Team</p>
            </div>
            <div class='email-footer'>
                &copy; " . date("Y") . " IMS. All rights reserved.
            </div>
        </div>
    </body>
    </html>
    ";

        $mail->Body = $message;
        $mail->send();
        return "Email sent successfully";
    } catch (Exception $e) {
        return "Error: {$mail->ErrorInfo}";
    }
}


?>
