<?php
/**
 * Email delivery helper.
 * Uses SMTP when SMTP_HOST is configured (TLS or SSL), otherwise tries PHP mail().
 * If neither is available the app still works; notifications remain in the database.
 */
declare(strict_types=1);

function send_email(string $to, string $subject, string $htmlBody): bool
{
    $host = env('SMTP_HOST', '');
    if ($host === '') {
        if (function_exists('mail') && env('MAIL_ENABLED', '0') === '1') {
            $headers = "MIME-Version: 1.0\r\nContent-type: text/html; charset=UTF-8\r\n";
            $headers .= 'From: ' . env('MAIL_FROM_NAME', 'FixFlow') . ' <' . env('MAIL_FROM', 'no-reply@fixflow.local') . ">\r\n";
            return @mail($to, $subject, $htmlBody, $headers);
        }
        return false;
    }

    $port = (int) env('SMTP_PORT', '587');
    $user = env('SMTP_USER', '');
    $pass = env('SMTP_PASS', '');
    $encryption = strtolower(env('SMTP_ENCRYPTION', 'tls'));
    $from = env('MAIL_FROM', $user ?: 'no-reply@fixflow.local');
    $fromName = env('MAIL_FROM_NAME', 'FixFlow');
    $timeout = 10;

    try {
        $remote = ($encryption === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port;
        $socket = @stream_socket_client($remote, $errno, $errstr, $timeout, STREAM_CLIENT_CONNECT);
        if (!$socket) {
            throw new RuntimeException("SMTP connection failed: {$errstr} ({$errno})");
        }
        stream_set_timeout($socket, $timeout);

        $read = static function () use ($socket): string {
            $data = '';
            while (($line = fgets($socket, 515)) !== false) {
                $data .= $line;
                if (strlen($line) < 4 || $line[3] !== '-') {
                    break;
                }
            }
            return $data;
        };
        $expect = static function (string $response, array $codes, string $step): void {
            $code = (int) substr(trim($response), 0, 3);
            if (!in_array($code, $codes, true)) {
                throw new RuntimeException("SMTP {$step} failed: " . trim($response));
            }
        };
        $cmd = static function (string $command) use ($socket, $read): string {
            fwrite($socket, $command . "\r\n");
            return $read();
        };

        $expect($read(), [220], 'greeting');
        $hostname = $_SERVER['SERVER_NAME'] ?? 'localhost';
        $expect($cmd('EHLO ' . $hostname), [250], 'EHLO');

        if ($encryption === 'tls') {
            $expect($cmd('STARTTLS'), [220], 'STARTTLS');
            if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                throw new RuntimeException('Could not enable SMTP TLS encryption.');
            }
            $expect($cmd('EHLO ' . $hostname), [250], 'EHLO after TLS');
        }

        if ($user !== '') {
            $expect($cmd('AUTH LOGIN'), [334], 'AUTH');
            $expect($cmd(base64_encode($user)), [334], 'username');
            $expect($cmd(base64_encode($pass)), [235], 'password');
        }

        $expect($cmd('MAIL FROM:<' . $from . '>'), [250], 'MAIL FROM');
        $expect($cmd('RCPT TO:<' . $to . '>'), [250, 251], 'RCPT TO');
        $expect($cmd('DATA'), [354], 'DATA');

        $headers = [
            'From: ' . mb_encode_mimeheader($fromName) . ' <' . $from . '>',
            'To: <' . $to . '>',
            'Subject: ' . mb_encode_mimeheader($subject),
            'MIME-Version: 1.0',
            'Content-Type: text/html; charset=UTF-8',
            'Content-Transfer-Encoding: base64',
            'Date: ' . date('r'),
            'Message-ID: <' . bin2hex(random_bytes(12)) . '@fixflow.local>',
        ];
        $body = chunk_split(base64_encode($htmlBody));
        $data = implode("\r\n", $headers) . "\r\n\r\n" . $body;
        $data = preg_replace('/^\./m', '..', $data);
        fwrite($socket, $data . "\r\n.\r\n");
        $expect($read(), [250], 'message body');
        $cmd('QUIT');
        fclose($socket);
        return true;
    } catch (Throwable $e) {
        error_log('FixFlow email delivery failed: ' . $e->getMessage());
        return false;
    }
}

function email_template(string $title, string $body, ?string $link = null): string
{
    $safeTitle = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
    $safeBody = nl2br(htmlspecialchars($body, ENT_QUOTES, 'UTF-8'));
    $button = $link ? '<p style="margin:24px 0"><a href="' . htmlspecialchars($link, ENT_QUOTES, 'UTF-8') . '" style="background:#123D32;color:#fff;text-decoration:none;padding:12px 22px;border-radius:8px;display:inline-block">Open FixFlow</a></p>' : '';
    return '<!doctype html><html><body style="margin:0;background:#F5F0E7;font-family:Arial,sans-serif;color:#25352F"><div style="max-width:600px;margin:0 auto;padding:32px 16px"><div style="background:#fff;border:1px solid #e7e1d6;border-radius:16px;padding:34px"><div style="font-size:22px;font-weight:700;color:#123D32;margin-bottom:22px">FixFlow</div><h1 style="font-size:21px;margin:0 0 14px;color:#172A3A">' . $safeTitle . '</h1><div style="line-height:1.65;color:#42524c">' . $safeBody . '</div>' . $button . '</div><p style="font-size:12px;color:#748078;text-align:center;margin-top:18px">FixFlow · Property Maintenance, Simplified.</p></div></body></html>';
}
