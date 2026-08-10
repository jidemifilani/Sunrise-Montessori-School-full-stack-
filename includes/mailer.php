<?php
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit('Direct access not permitted.');
}

// Strip CR/LF so untrusted input can never inject extra mail headers.
function mail_header_safe($s) {
    return trim(preg_replace('/[\r\n]+/', ' ', (string)$s));
}

function send_mail($toEmail, $toName, $subject, $body) {
    $toEmail = mail_header_safe($toEmail);
    $toName = mail_header_safe($toName);
    $subject = mail_header_safe($subject);

    $host = env('SMTP_HOST');
    if (!$host) {
        return @mail($toEmail, $subject, $body,
            'From: ' . mail_header_safe(SCHOOL_NAME) . ' <' . mail_header_safe(SCHOOL_EMAIL) . ">\r\n"
            . "Content-Type: text/plain; charset=utf-8");
    }
    return smtp_send($host, $toEmail, $toName, $subject, $body);
}

function smtp_send($host, $toEmail, $toName, $subject, $body) {
    $port = (int)env('SMTP_PORT', 587);
    $user = env('SMTP_USER', '');
    $pass = env('SMTP_PASS', '');
    $secure = strtolower(env('SMTP_SECURE', 'tls')); // tls | ssl | none
    $fromEmail = mail_header_safe(env('SMTP_FROM_EMAIL', SCHOOL_EMAIL));
    $fromName = mail_header_safe(env('SMTP_FROM_NAME', SCHOOL_NAME));
    $localHost = mail_header_safe($_SERVER['SERVER_NAME'] ?? 'localhost');

    $transport = $secure === 'ssl' ? 'ssl://' : '';
    $errno = 0; $errstr = '';
    $fp = @stream_socket_client($transport . $host . ':' . $port, $errno, $errstr, 15);
    if (!$fp) { error_log("SMTP connect failed: $errstr"); return false; }
    stream_set_timeout($fp, 15);

    $readReply = function () use ($fp) {
        $data = '';
        while (($line = fgets($fp, 515)) !== false) {
            $data .= $line;
            if (isset($line[3]) && $line[3] === ' ') break;
        }
        return $data;
    };
    $sendCmd = function ($cmd) use ($fp, $readReply) {
        fwrite($fp, $cmd . "\r\n");
        return $readReply();
    };

    $ok = true;
    $readReply(); // server greeting
    $ok = $ok && str_starts_with($sendCmd("EHLO $localHost"), '250');

    if ($secure === 'tls') {
        $ok = $ok && str_starts_with($sendCmd('STARTTLS'), '220');
        $ok = $ok && @stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
        $ok = $ok && str_starts_with($sendCmd("EHLO $localHost"), '250');
    }

    if ($ok && $user !== '') {
        $ok = str_starts_with($sendCmd('AUTH LOGIN'), '334');
        $ok = $ok && str_starts_with($sendCmd(base64_encode($user)), '334');
        $ok = $ok && str_starts_with($sendCmd(base64_encode($pass)), '235');
    }

    $ok = $ok && str_starts_with($sendCmd("MAIL FROM:<$fromEmail>"), '250');
    $ok = $ok && str_starts_with($sendCmd("RCPT TO:<$toEmail>"), '250');
    $ok = $ok && str_starts_with($sendCmd('DATA'), '354');

    if ($ok) {
        $headers = "From: $fromName <$fromEmail>\r\n"
            . "To: $toName <$toEmail>\r\n"
            . "Subject: $subject\r\n"
            . "MIME-Version: 1.0\r\n"
            . "Content-Type: text/plain; charset=utf-8\r\n";
        $escapedBody = preg_replace('/^\./m', '..', $body);
        $reply = $sendCmd($headers . "\r\n" . $escapedBody . "\r\n.");
        $ok = str_starts_with($reply, '250');
    }

    $sendCmd('QUIT');
    fclose($fp);
    if (!$ok) error_log("SMTP send failed for $toEmail");
    return $ok;
}