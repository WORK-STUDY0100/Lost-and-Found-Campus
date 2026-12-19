<?php
// =====================================================================
//  mailer.php - sends the 6-digit verification code through Gmail SMTP
//  Returns true when the code was delivered (or shown, in DEMO mode).
// =====================================================================
function sendOtpEmail($toEmail, $userName, $otpCode) {
    // DEMO mode (no SMTP account configured): keep the code in the session,
    // header.php shows it in a yellow box. Nothing is emailed.
    if (DEMO_SHOW_OTP) {
        $_SESSION["demo_otp"] = ["email" => $toEmail, "code" => $otpCode];
        return true;
    }

    // Remove line breaks from the name: a name containing "\r\n.\r\n" could
    // otherwise end the email early and inject extra SMTP commands.
    $userName = trim(preg_replace('/[\x00-\x1F\x7F]+/', ' ', (string)$userName));
    $toEmail  = preg_replace('/[\x00-\x1F\x7F<>\s]+/', '', (string)$toEmail);

    $smtpUser = SMTP_USER;
    $smtpPass = SMTP_PASS;

    $socket = @fsockopen("ssl://smtp.gmail.com", 465, $errno, $errstr, 15);
    if (!$socket) return false;
    stream_set_timeout($socket, 15);

    // read one full SMTP reply (multi-line replies have "-" after the code)
    $read = function () use ($socket) {
        $data = "";
        while ($str = fgets($socket, 515)) {
            $data .= $str;
            if (substr($str, 3, 1) === " ") break;
        }
        return $data;
    };
    $send = function ($cmd) use ($socket, $read) {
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
          . "Your verification code is: $otpCode\r\n\r\n"
          . "This code will expire in 10 minutes and works for 5 attempts only.\r\n"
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
