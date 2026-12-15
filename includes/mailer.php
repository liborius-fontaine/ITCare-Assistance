<?php
function smtp_read_response($socket): string {
    $response = '';
    while (($line = fgets($socket, 515)) !== false) {
        $response .= $line;
        if (strlen($line) >= 4 && $line[3] === ' ') {
            break;
        }
    }
    return $response;
}

function smtp_expect($socket, array $expected_codes): bool {
    $response = smtp_read_response($socket);
    $code = (int)substr($response, 0, 3);
    if (!in_array($code, $expected_codes, true)) {
        error_log('ITCare SMTP response error: ' . trim($response));
        return false;
    }
    return true;
}

function smtp_send_command($socket, string $command, array $expected_codes): bool {
    if (fwrite($socket, $command . "\r\n") === false) {
        error_log('ITCare SMTP write failed.');
        return false;
    }
    return smtp_expect($socket, $expected_codes);
}

function send_smtp_email(string $to, string $recipient_name, string $subject, string $body): bool {
    $config = require __DIR__ . '/../config/mail.php';
    if (!is_array($config) || empty($config['enabled'])) {
        return false;
    }

    $host = (string)($config['host'] ?? '');
    $port = (int)($config['port'] ?? 0);
    $encryption = (string)($config['encryption'] ?? 'ssl');
    $username = (string)($config['username'] ?? '');
    $password = (string)($config['password'] ?? '');
    $from_email = (string)($config['from_email'] ?? '');
    $from_name = (string)($config['from_name'] ?? APP_NAME);

    if ($host === ''
        || $port <= 0
        || !in_array($encryption, ['ssl', 'tls'], true)
        || !filter_var($to, FILTER_VALIDATE_EMAIL)
        || !filter_var($from_email, FILTER_VALIDATE_EMAIL)) {
        error_log('ITCare SMTP configuration or recipient is invalid.');
        return false;
    }

    $transport = $encryption === 'ssl' ? 'ssl://' : 'tcp://';
    $context = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true]]);
    $socket = @stream_socket_client($transport . $host . ':' . $port, $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $context);
    if (!$socket) {
        error_log('ITCare SMTP connection failed: ' . $errstr . ' (' . $errno . ')');
        return false;
    }
    stream_set_timeout($socket, 15);

    $ok = smtp_expect($socket, [220]);
    $helo = gethostname() ?: 'localhost';
    $ok = $ok && smtp_send_command($socket, 'EHLO ' . preg_replace('/[^a-zA-Z0-9.-]/', '', $helo), [250]);

    if ($ok && $encryption === 'tls') {
        $ok = smtp_send_command($socket, 'STARTTLS', [220]);
        if ($ok) {
            $crypto = stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
            $ok = ($crypto === true) && smtp_send_command($socket, 'EHLO ' . preg_replace('/[^a-zA-Z0-9.-]/', '', $helo), [250]);
        }
    }

    if ($ok && $username !== '') {
        $ok = smtp_send_command($socket, 'AUTH LOGIN', [334]);
        $ok = $ok && smtp_send_command($socket, base64_encode($username), [334]);
        $ok = $ok && smtp_send_command($socket, base64_encode($password), [235]);
    }

    $ok = $ok && smtp_send_command($socket, 'MAIL FROM:<' . $from_email . '>', [250]);
    $ok = $ok && smtp_send_command($socket, 'RCPT TO:<' . $to . '>', [250, 251]);
    $ok = $ok && smtp_send_command($socket, 'DATA', [354]);

    if ($ok) {
        $safe_name = trim(str_replace(["\r", "\n"], '', $recipient_name));
        $safe_subject = trim(str_replace(["\r", "\n"], '', $subject));
        $headers = [];
        $headers[] = 'From: =?UTF-8?B?' . base64_encode($from_name) . '?= <' . $from_email . '>';
        $headers[] = 'To: =?UTF-8?B?' . base64_encode($safe_name) . '?= <' . $to . '>';
        $headers[] = 'Subject: =?UTF-8?B?' . base64_encode($safe_subject) . '?=';
        $headers[] = 'MIME-Version: 1.0';
        $headers[] = 'Content-Type: text/plain; charset=UTF-8';
        $headers[] = 'Content-Transfer-Encoding: base64';
        $message = implode("\r\n", $headers) . "\r\n\r\n" . chunk_split(base64_encode($body));
        $message = preg_replace('/(^|\r\n)\./', '$1..', $message);
        $ok = fwrite($socket, $message . "\r\n.\r\n") !== false && smtp_expect($socket, [250]);
    }

    if (is_resource($socket)) {
        @fwrite($socket, "QUIT\r\n");
        fclose($socket);
    }
    return $ok;
}

function notify_ticket_owner($conn, int $ticket_id, string $subject, string $body): void {
    $stmt = mysqli_prepare($conn, 'SELECT u.email, u.fullname FROM tickets t JOIN users u ON u.id = t.user_id WHERE t.id = ? LIMIT 1');
    if (!$stmt) {
        error_log('ITCare notification query prepare failed: ' . mysqli_error($conn));
        return;
    }
    mysqli_stmt_bind_param($stmt, 'i', $ticket_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $owner = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
    if ($owner) {
        send_smtp_email($owner['email'], $owner['fullname'], $subject, $body);
    }
}
