<?php
function sendOtpEmail($toEmail, $userName, $otpCode) {
    $smtpUser = "your-email@gmail.com";     // ضع بريد Gmail الخاص بالإرسال هنا
    $smtpPass = "xxxx xxxx xxxx xxxx";      // ضع Google App Password المكون من 16 حرفاً هنا
    $smtpPass = str_replace(" ", "", $smtpPass);

    $smtpHost = "ssl://smtp.gmail.com";
    $smtpPort = 465;

    $socket = @fsockopen($smtpHost, $smtpPort, $errno, $errstr, 15);
    if (!$socket) return false;

    $read = function() use ($socket) {
        $data = "";
        while ($str = fgets($socket, 515)) {
            $data .= $str;
            if (substr($str, 3, 1) === " ") break;
        }
        return $data;
    };

    $send = function($cmd) use ($socket, $read) {
        fwrite($socket, $cmd . "\r\n");
        return $read();
    };

    $read();
    $send("EHLO localhost");
    $send("AUTH LOGIN");
    $send(base64_encode($smtpUser));
    $authRes = $send(base64_encode($smtpPass));

    if (strpos($authRes, "235") === false) {
        fclose($socket);
        return false;
    }

    $send("MAIL FROM:<$smtpUser>");
    $send("RCPT TO:<$toEmail>");
    $send("DATA");

    $subject = "Your Lost & Found Verification Code: $otpCode";
    $body = "Hello $userName,\r\n\r\n"
          . "Welcome to Campus Lost & Found!\r\n"
          . "Your account verification code is: $otpCode\r\n\r\n"
          . "This code will expire in 10 minutes.\r\n"
          . "If you did not request this, please ignore this email.";

    $headers  = "From: Lost & Found <$smtpUser>\r\n";
    $headers .= "To: <$toEmail>\r\n";
    $headers .= "Subject: $subject\r\n";
    $headers .= "Content-Type: text/plain; charset=UTF-8\r\n\r\n";

    $result = $send($headers . $body . "\r\n.");
    $send("QUIT");
    fclose($socket);

    return strpos($result, "250") !== false;
}