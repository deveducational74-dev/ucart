<?php
// server/core/EmailService.php

// Manual PHPMailer includes
require_once __DIR__ . '/../vendor/PHPMailer/src/Exception.php';
require_once __DIR__ . '/../vendor/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/../vendor/PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\SMTP;

class EmailService {
    private $mailer;
    
    public function __construct() {
        $this->mailer = new PHPMailer(true);
    }
    
    public function sendVerificationCode($email, $username, $code) {
        $subject = 'Your UCART Verification Code';
        $body = $this->getVerificationTemplate($username, $code);
        
        return $this->sendEmail($email, $username, $subject, $body);
    }
    
    public function sendPasswordReset($email, $username, $resetLink) {
        $subject = 'Reset Your UCART Password';
        $body = $this->getPasswordResetTemplate($username, $resetLink);
        
        return $this->sendEmail($email, $username, $subject, $body);
    }
    
    public function sendMFACode($email, $username, $code) {
        $subject = 'Your UCART Security Code';
        $body = $this->getMFATemplate($username, $code);
        
        return $this->sendEmail($email, $username, $subject, $body);
    }
    /**
 * Send payment link to user
 */
public function sendPaymentLink($email, $username, $paymentLink, $amount, $description) {
    $subject = 'Payment Request - UCART';
    $body = $this->getPaymentLinkTemplate($username, $paymentLink, $amount, $description);
    
    return $this->sendEmail($email, $username, $subject, $body);
}

/**
 * Send payment receipt to user
 */
public function sendReceipt($email, $username, $amount, $description, $paymentId) {
    $subject = 'Payment Receipt - UCART';
    $body = $this->getReceiptTemplate($username, $amount, $description, $paymentId);
    
    return $this->sendEmail($email, $username, $subject, $body);
}

public function sendWelcomeEmail($email, $username, $verificationToken) {
    $subject = 'Welcome to U-CART - Verify Your Account';
    $verificationLink = "http://localhost:8000/public/pages/verify.php?token=" . urlencode($verificationToken);
    
    error_log("Welcome email - Raw token sent: " . $verificationToken);
    error_log("Verification link: " . $verificationLink);
    
    $body = $this->getWelcomeTemplate($username, $verificationLink);
    
    return $this->sendEmail($email, $username, $subject, $body);
}
    
    private function sendEmail($email, $name, $subject, $body) {
        try {
            // Server settings for Gmail
            $this->mailer->isSMTP();
            $this->mailer->Host = 'smtp.gmail.com';
            $this->mailer->SMTPAuth = true;
            $this->mailer->Username = 'secomcart.system@gmail.com'; 
            $this->mailer->Password = 'ufzv khli ejtj uqpt';
            $this->mailer->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $this->mailer->Port = 587;
            
            // Recipients
            $this->mailer->setFrom('noreply@ucart.com', 'U-CART');
            $this->mailer->addAddress($email, $name);
            $this->mailer->addReplyTo('noreply@ucart.com', 'U-CART');
            
            // Content
            $this->mailer->isHTML(true);
            $this->mailer->Subject = $subject;
            $this->mailer->Body = $body;
            $this->mailer->AltBody = strip_tags($body);
            
            $this->mailer->send();
            error_log("EMAIL SENT SUCCESSFULLY to: $email - Subject: $subject");
            return true;
            
        } catch (Exception $e) {
            error_log("EMAIL FAILED to: $email - Error: " . $this->mailer->ErrorInfo);
            
            $this->logEmailForDevelopment($email, $subject, $body);
            return false;
        }
    }
    
    private function logEmailForDevelopment($email, $subject, $body) {
        $logDir = __DIR__ . '/../logs/';
        
        // Create logs directory if it doesn't exist
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }
        
        $logMessage = "=== EMAIL WOULD BE SENT ===\n";
        $logMessage .= "Time: " . date('Y-m-d H:i:s') . "\n";
        $logMessage .= "To: $email\n";
        $logMessage .= "Subject: $subject\n";
        $logMessage .= "Body:\n$body\n";
        $logMessage .= "========================\n\n";
        
        $filename = $logDir . 'emails.log';
        file_put_contents($filename, $logMessage, FILE_APPEND | LOCK_EX);
        
        error_log("Email content logged to: $filename");
    }
    
    
    private function getVerificationTemplate($username, $code) {
        return "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='utf-8'>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; text-align: center; border-radius: 10px 10px 0 0; }
                .content { background: #f9f9f9; padding: 30px; border-radius: 0 0 10px 10px; }
                .code { font-size: 32px; font-weight: bold; text-align: center; color: #667eea; margin: 20px 0; padding: 15px; background: white; border-radius: 8px; border: 2px dashed #667eea; }
                .footer { text-align: center; margin-top: 20px; color: #666; font-size: 12px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>UCART</h1>
                    <h2>Email Verification</h2>
                </div>
                <div class='content'>
                    <h3>Hello $username!</h3>
                    <p>Thank you for registering with UCART. Please use the following verification code to complete your registration:</p>
                    
                    <div class='code'>$code</div>
                    
                    <p>This code will expire in 10 minutes.</p>
                    <p>If you didn't request this verification, please ignore this email.</p>
                    
                    <p>Best regards,<br><strong>The UCART Team</strong></p>
                </div>
                <div class='footer'>
                    <p>&copy; 2025 UCART. All rights reserved.</p>
                </div>
            </div>
        </body>
        </html>
        ";
    }
    
    private function getPasswordResetTemplate($username, $resetLink) {
        return "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='utf-8'>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; text-align: center; border-radius: 10px 10px 0 0; }
                .content { background: #f9f9f9; padding: 30px; border-radius: 0 0 10px 10px; }
                .button { display: inline-block; background: #667eea; color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px; font-weight: bold; margin: 20px 0; }
                .footer { text-align: center; margin-top: 20px; color: #666; font-size: 12px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>UCART</h1>
                    <h2>Password Reset</h2>
                </div>
                <div class='content'>
                    <h3>Hello $username!</h3>
                    <p>We received a request to reset your UCART password. Click the button below to create a new password:</p>
                    
                    <div style='text-align: center;'>
                        <a href='$resetLink' class='button'>Reset Your Password</a>
                    </div>
                    
                    <p>If the button doesn't work, copy and paste this link into your browser:</p>
                    <p style='word-break: break-all; background: white; padding: 10px; border-radius: 5px; border: 1px solid #ddd;'>$resetLink</p>
                    
                    <p>This link will expire in 1 hour.</p>
                    <p>If you didn't request a password reset, please ignore this email.</p>
                    
                    <p>Best regards,<br><strong>The UCART Team</strong></p>
                </div>
                <div class='footer'>
                    <p>&copy; 2025 UCART. All rights reserved.</p>
                </div>
            </div>
        </body>
        </html>
        ";
    }
    
    private function getMFATemplate($username, $code) {
        return "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='utf-8'>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; text-align: center; border-radius: 10px 10px 0 0; }
                .content { background: #f9f9f9; padding: 30px; border-radius: 0 0 10px 10px; }
                .code { font-size: 32px; font-weight: bold; text-align: center; color: #667eea; margin: 20px 0; padding: 15px; background: white; border-radius: 8px; border: 2px dashed #667eea; }
                .footer { text-align: center; margin-top: 20px; color: #666; font-size: 12px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>UCART</h1>
                    <h2>Security Verification</h2>
                </div>
                <div class='content'>
                    <h3>Hello $username!</h3>
                    <p>For your security, we've sent you a verification code to complete your login:</p>
                    
                    <div class='code'>$code</div>
                    
                    <p>This code will expire in 10 minutes.</p>
                    <p>If you didn't attempt to log in, please secure your account immediately.</p>
                    
                    <p>Best regards,<br><strong>The U-CART Security Team</strong></p>
                </div>
                <div class='footer'>
                    <p>&copy; 2025 UCART. All rights reserved.</p>
                </div>
            </div>
        </body>
        </html>
        ";
    }
    
    private function getWelcomeTemplate($username, $verificationLink) {
        return "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='utf-8'>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; text-align: center; border-radius: 10px 10px 0 0; }
                .content { background: #f9f9f9; padding: 30px; border-radius: 0 0 10px 10px; }
                .button { display: inline-block; background: #667eea; color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px; font-weight: bold; margin: 20px 0; }
                .footer { text-align: center; margin-top: 20px; color: #666; font-size: 12px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>UCART</h1>
                    <h2>Welcome to UCART!</h2>
                </div>
                <div class='content'>
                    <h3>Welcome aboard, $username!</h3>
                    <p>Thank you for joining UCART - your one-stop destination for all your shopping needs!</p>
                    
                    <p>To get started, please verify your email address by clicking the button below:</p>
                    
                    <div style='text-align: center;'>
                        <a href='$verificationLink' class='button'>Verify My Email</a>
                    </div>
                    
                    <p>If the button doesn't work, copy and paste this link into your browser:</p>
                    <p style='word-break: break-all; background: white; padding: 10px; border-radius: 5px; border: 1px solid #ddd;'>$verificationLink</p>
                    
                    <p>Once verified, you can start exploring our wide range of products from multiple platforms.</p>
                    
                    <p>Happy shopping!<br><strong>The UCART Team</strong></p>
                </div>
                <div class='footer'>
                    <p>&copy; 2025 UCART. All rights reserved.</p>
                </div>
            </div>
        </body>
        </html>
        ";
    }

/**
 * Template for payment link email
 */
private function getPaymentLinkTemplate($username, $paymentLink, $amount, $description) {
    return "
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset='utf-8'>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; text-align: center; border-radius: 10px 10px 0 0; }
            .content { background: #f9f9f9; padding: 30px; border-radius: 0 0 10px 10px; }
            .button { display: inline-block; background: #48bb78; color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px; font-weight: bold; margin: 20px 0; }
            .payment-details { background: white; padding: 20px; border-radius: 8px; margin: 20px 0; border-left: 4px solid #48bb78; }
            .footer { text-align: center; margin-top: 20px; color: #666; font-size: 12px; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>UCART</h1>
                <h2>Payment Request</h2>
            </div>
            <div class='content'>
                <h3>Hello $username!</h3>
                <p>You have a pending payment request from UCART.</p>
                
                <div class='payment-details'>
                    <p><strong>Amount:</strong> ₱$amount</p>
                    <p><strong>Description:</strong> $description</p>
                    <p><strong>Due Date:</strong> " . date('F j, Y') . "</p>
                </div>
                
                <p>Click the button below to complete your payment securely:</p>
                
                <div style='text-align: center;'>
                    <a href='$paymentLink' class='button'>Pay Now</a>
                </div>
                
                <p>If the button doesn't work, copy and paste this link into your browser:</p>
                <p style='word-break: break-all; background: white; padding: 10px; border-radius: 5px; border: 1px solid #ddd; font-size: 12px;'>$paymentLink</p>
                
                <p><strong>Note:</strong> This payment link will expire in 24 hours.</p>
                <p>If you have any questions, please contact our support team.</p>
                
                <p>Best regards,<br><strong>The UCART Team</strong></p>
            </div>
            <div class='footer'>
                <p>&copy; 2025 UCART. All rights reserved.</p>
            </div>
        </div>
    </body>
    </html>
    ";
}

/**
 * Template for payment receipt email
 */
private function getReceiptTemplate($username, $amount, $description, $paymentId) {
    return "
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset='utf-8'>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: linear-gradient(135deg, #48bb78 0%, #38a169 100%); color: white; padding: 20px; text-align: center; border-radius: 10px 10px 0 0; }
            .content { background: #f9f9f9; padding: 30px; border-radius: 0 0 10px 10px; }
            .receipt { background: white; padding: 25px; border-radius: 8px; margin: 20px 0; border: 2px solid #48bb78; }
            .receipt-item { display: flex; justify-content: space-between; margin: 10px 0; padding: 8px 0; border-bottom: 1px solid #eee; }
            .footer { text-align: center; margin-top: 20px; color: #666; font-size: 12px; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>UCART</h1>
                <h2>Payment Confirmed</h2>
            </div>
            <div class='content'>
                <h3>Hello $username!</h3>
                <p>Your payment has been successfully processed. Thank you for your payment!</p>
                
                <div class='receipt'>
                    <h4 style='text-align: center; color: #48bb78; margin-bottom: 20px;'>PAYMENT RECEIPT</h4>
                    
                    <div class='receipt-item'>
                        <span><strong>Transaction ID:</strong></span>
                        <span>$paymentId</span>
                    </div>
                    <div class='receipt-item'>
                        <span><strong>Amount Paid:</strong></span>
                        <span>₱$amount</span>
                    </div>
                    <div class='receipt-item'>
                        <span><strong>Description:</strong></span>
                        <span>$description</span>
                    </div>
                    <div class='receipt-item'>
                        <span><strong>Payment Date:</strong></span>
                        <span>" . date('F j, Y g:i A') . "</span>
                    </div>
                    <div class='receipt-item'>
                        <span><strong>Status:</strong></span>
                        <span style='color: #48bb78; font-weight: bold;'>Completed</span>
                    </div>
                </div>
                
                <p>This receipt confirms that your payment has been processed successfully.</p>
                <p>You can save this email for your records.</p>
                
                <p>Thank you for choosing UCART!<br><strong>The UCART Team</strong></p>
            </div>
            <div class='footer'>
                <p>&copy; 2025 UCART. All rights reserved.</p>
                <p>This is an automated receipt. Please do not reply to this email.</p>
            </div>
        </div>
    </body>
    </html>
    ";
}


}
?>