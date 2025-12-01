<?php
// captcha.php 
session_start();

// Clear any existing output
while (ob_get_level()) ob_end_clean();

// Set headers - NO OUTPUT BEFORE THIS
header('Content-Type: image/png');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

// Create image
$width = 120;
$height = 40;
$image = imagecreate($width, $height);

// Allocate colors - FIRST COLOR IS BACKGROUND
$background = imagecolorallocate($image, 255, 255, 255); 
$text_color = imagecolorallocate($image, 0, 0, 0);      

// Generate CAPTCHA text
$chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
$captcha_text = substr(str_shuffle($chars), 0, 6);

error_log("+++++ CAPTCHA +++++");
error_log($captcha_text);
// Store in session
$_SESSION['captcha'] = $captcha_text;

// Add background noise (dots)
for ($i = 0; $i < 100; $i++) {
    $noise_color = imagecolorallocate($image, rand(150, 220), rand(150, 220), rand(150, 220));
    imagesetpixel($image, rand(0, $width), rand(0, $height), $noise_color);
}

// Add lines
for ($i = 0; $i < 5; $i++) {
    $line_color = imagecolorallocate($image, rand(150, 200), rand(150, 200), rand(150, 200));
    imageline($image, 
        rand(0, $width), rand(0, $height), 
        rand(0, $width), rand(0, $height), 
        $line_color
    );
}

// Add text (ON TOP of noise and lines)
imagestring($image, 5, 10, 12, $captcha_text, $text_color);

// Output and clean up
imagepng($image);
imagedestroy($image);
exit;
?>