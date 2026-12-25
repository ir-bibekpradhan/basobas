<?php
// mail.php - sending an email. Two modes (MAIL_MODE in config.php):
//   'demo' : nothing is sent. The text is saved in private/mail.log so you can read it.
//   'smtp' : a real email is sent through an SMTP server. The SMTP client below is our own code.

function send_mail(string $to, string $subject, string $body): bool
{
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
        return false;
    }
    if (MAIL_MODE === 'smtp') {
        return smtp_send($to, $subject, $body);
    }
    // Demo mode: keep a copy on disk (the folder is blocked from the browser).
    @file_put_contents(__DIR__ . '/../private/mail.log',
        '[' . date('Y-m-d H:i:s') . "] To: $to | $subject\n$body\n\n", FILE_APPEND | LOCK_EX);
    return true;
}

// Talk to the SMTP server step by step. Returns true if the server accepted the message.
function smtp_send(string $to, string $subject, string $body): bool
{
    $remote = (SMTP_SECURE === 'ssl' ? 'ssl://' : '') . SMTP_HOST . ':' . SMTP_PORT;
    $fp = @stream_socket_client($remote, $errno, $errstr, 15);
    if (!$fp) {
        return false;
    }
    stream_set_timeout($fp, 15);

    // Read one full reply (a reply can have several lines like "250-..." and ends with "250 ...").
    $read = function () use ($fp): string {
        $reply = '';
        while (($line = fgets($fp, 515)) !== false) {
            $reply .= $line;
            if (strlen($line) < 4 || $line[3] === ' ') {
                break;
            }
        }
        return $reply;
    };
    $send = function (string $command) use ($fp, $read): string {
        fwrite($fp, $command . "\r\n");
        return $read();
    };
    $expect = function (string $reply, int $code): void {
        if ((int) substr($reply, 0, 3) !== $code) {
            throw new RuntimeException('SMTP error: ' . trim($reply));
        }
    };

    try {
        $expect($read(), 220);
        $send('EHLO basobas.local');
        if (SMTP_SECURE === 'tls') {
            $expect($send('STARTTLS'), 220);
            if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                throw new RuntimeException('TLS failed');
            }
            $send('EHLO basobas.local');
        }
        if (SMTP_USER !== '') {
            $expect($send('AUTH LOGIN'), 334);
            $expect($send(base64_encode(SMTP_USER)), 334);
            $expect($send(base64_encode(SMTP_PASS)), 235);
        }
        $expect($send('MAIL FROM:<' . MAIL_FROM . '>'), 250);
        $expect($send('RCPT TO:<' . $to . '>'), 250);
        $expect($send('DATA'), 354);

        // Headers. Line breaks are removed from the values so nobody can inject extra headers.
        $clean = fn(string $text): string => str_replace(["\r", "\n"], ' ', $text);
        $message = 'From: =?UTF-8?B?' . base64_encode($clean(MAIL_FROM_NAME)) . '?= <' . $clean(MAIL_FROM) . ">\r\n"
                 . 'To: <' . $clean($to) . ">\r\n"
                 . 'Subject: =?UTF-8?B?' . base64_encode($clean($subject)) . "?=\r\n"
                 . 'Date: ' . date('r') . "\r\n"
                 . "MIME-Version: 1.0\r\n"
                 . "Content-Type: text/plain; charset=UTF-8\r\n"
                 . "Content-Transfer-Encoding: base64\r\n\r\n"
                 . chunk_split(base64_encode($body));       // base64 body: no line can start with a dot
        fwrite($fp, $message . "\r\n.\r\n");
        $expect($read(), 250);
        $send('QUIT');
        fclose($fp);
        return true;
    } catch (Throwable $ex) {
        fclose($fp);
        return false;
    }
}
