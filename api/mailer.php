<?php
// Registration confirmation email, sent by verify-payment.php after a payment is verified.
// Settings (SMTP login, sender, admin copy) live in razorpay-config.php — see the sample file.
// Uses Hostinger SMTP when 'smtp_user'/'smtp_pass' are set, otherwise PHP mail().

if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === 'mailer.php') { http_response_code(404); exit; }

const SITE_URL = 'https://bellenbeast.com';
const TIME_LABELS = ['morning' => 'Morning (exact time TBD)', 'afternoon' => 'Afternoon (exact time TBD)', 'evening' => 'Evening (exact time TBD)'];

function mail_settings() {
    $c = app_config();
    // Hostinger SMTP only accepts mail sent "From" the mailbox you log in with.
    $from = filter_var(trim($c['mail_from'] ?? ''), FILTER_VALIDATE_EMAIL)
        ?: (filter_var(trim($c['smtp_user'] ?? ''), FILTER_VALIDATE_EMAIL) ?: 'hello@bellenbeast.com');
    return [
        'host' => trim($c['smtp_host'] ?? 'smtp.hostinger.com'),
        'port' => (int) ($c['smtp_port'] ?? 465),
        'user' => trim($c['smtp_user'] ?? ''),
        'pass' => ($c['smtp_pass'] ?? '') === 'PUT_MAILBOX_PASSWORD_HERE' ? '' : (string) ($c['smtp_pass'] ?? ''),
        'from' => $from,
        'from_name' => no_crlf($c['mail_from_name'] ?? 'Belle N Beast India Talent Hunt'),
        'reply_to' => filter_var(trim($c['mail_reply_to'] ?? ''), FILTER_VALIDATE_EMAIL) ?: 'info@aurexglobalservices.com',
        'admin' => filter_var(trim($c['admin_email'] ?? ''), FILTER_VALIDATE_EMAIL) ?: '',
    ];
}

function no_crlf($s) { return trim(str_replace(["\r", "\n"], ' ', (string) $s)); }
function h($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }

// Sends the confirmation once per payment ID (a marker file stops duplicates on retries).
// Returns true when the email was handed to the mail server. Never throws.
function send_registration_email(array $d) {
    try {
        $to = filter_var(trim($d['email'] ?? ''), FILTER_VALIDATE_EMAIL);
        if (!$to) return false;

        $marker = rtrim(sys_get_temp_dir(), '/') . '/bnb-mail-' . preg_replace('/\W/', '', $d['paymentId']);
        if (@file_exists($marker)) return true;

        $s = mail_settings();
        [$subject, $html, $text] = registration_email_body($d);
        $ok = send_mail($s, $to, $subject, $html, $text, $s['admin']);
        if ($ok) @file_put_contents($marker, (string) time());
        else error_log('mailer: confirmation email to ' . $to . ' failed for ' . $d['registrationId']);
        return $ok;
    } catch (Throwable $e) {
        error_log('mailer: ' . $e->getMessage());
        return false;
    }
}

function registration_email_body(array $d) {
    $date = !empty($d['eventDate']) ? date('l, d/m/Y', strtotime($d['eventDate'] . ' 12:00:00')) : 'TBD';
    $time = TIME_LABELS[$d['timePreference'] ?? ''] ?? 'TBD';
    $paidAt = 'Just now';
    if (!empty($d['paidAt'])) {
        $dt = new DateTime('@' . (int) $d['paidAt']);
        $dt->setTimezone(new DateTimeZone('Asia/Kolkata'));
        $paidAt = $dt->format('d/m/Y, h:i A') . ' IST';
    }
    $amount = '₹' . number_format(((int) $d['amount']) / 100, 0, '.', ',');

    $rows = [
        'Registration ID' => $d['registrationId'],
        'Name' => $d['fullName'],
        'Email' => $d['email'],
        'Mobile' => $d['phone'],
        'Profession' => $d['category'],
        'Audition city' => $d['eventCity'],
        'Audition date' => $date,
        'Time preference' => $time,
        'Venue' => 'To be announced (shared about 7 days before the event)',
        'Amount paid' => $amount,
        'Payment status' => 'Paid · Registration confirmed',
        'Payment ID' => $d['paymentId'],
        'Order ID' => $d['orderId'],
        'Paid on' => $paidAt,
    ];

    $subject = 'Registration confirmed – ' . $d['registrationId'] . ' | Belle N Beast India Talent Hunt 2027';

    // ---- HTML version ----
    $tr = '';
    foreach ($rows as $k => $v) {
        if ($v === null || $v === '') continue;
        $strong = $k === 'Registration ID' ? 'font-size:16px;color:#805423;' : '';
        $tr .= '<tr><td style="padding:10px 14px;border-bottom:1px solid #eee6d8;color:#77796e;font-size:13px;width:40%;vertical-align:top">' . h($k)
            . '</td><td style="padding:10px 14px;border-bottom:1px solid #eee6d8;color:#1f231d;font-size:13px;font-weight:600;' . $strong . '">' . h($v) . '</td></tr>';
    }
    $firstPlain = no_crlf(strtok((string) $d['fullName'], ' ') ?: 'there');
    $first = h($firstPlain);
    $html = '<!doctype html><html><body style="margin:0;padding:0;background:#f4f0e8;font-family:Arial,Helvetica,sans-serif">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f0e8;padding:24px 12px"><tr><td align="center">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border:1px solid #e3dccd">'
        . '<tr><td style="background:#11130f;padding:22px 26px;color:#f5f0e5;font-family:Georgia,serif;font-size:22px;letter-spacing:2px">BELLE <span style="color:#c6a36b;font-style:italic">N</span> BEAST'
        . '<div style="font-family:Arial,sans-serif;font-size:11px;letter-spacing:2px;color:#c6a36b;margin-top:6px">INDIA TALENT HUNT 2027</div></td></tr>'
        . '<tr><td style="padding:28px 26px 8px">'
        . '<div style="display:inline-block;background:#e3eedf;color:#2f6b3a;font-size:11px;font-weight:700;letter-spacing:1px;padding:6px 10px">PAYMENT SUCCESSFUL · SLOT BOOKED</div>'
        . '<h1 style="font-family:Georgia,serif;font-weight:normal;font-size:26px;color:#1f231d;margin:16px 0 10px">You\'re registered, ' . $first . '!</h1>'
        . '<p style="font-size:14px;line-height:1.7;color:#4f554d;margin:0 0 18px">Thank you for registering for the Belle N Beast India Talent Hunt 2027. Your payment has been received and your audition slot is booked. Please keep this email — you will need your <b>Registration ID</b> at check-in.</p>'
        . '</td></tr>'
        . '<tr><td style="padding:0 26px"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border:1px solid #eee6d8;background:#fffcf5">' . $tr . '</table></td></tr>'
        . '<tr><td style="padding:22px 26px 6px"><h2 style="font-family:Georgia,serif;font-weight:normal;font-size:19px;color:#1f231d;margin:0 0 8px">What happens next</h2>'
        . '<ul style="font-size:13px;line-height:1.8;color:#4f554d;padding-left:18px;margin:0">'
        . '<li>Your venue address and exact appointment time will be shared by email and WhatsApp about 7 days before the event.</li>'
        . '<li>Bring this Registration ID and a valid photo ID on the audition day.</li>'
        . '<li>Event dates: 11–18 February 2027, across 20 cities in India.</li></ul></td></tr>'
        . '<tr><td style="padding:18px 26px 4px"><p style="font-size:12px;line-height:1.7;color:#686b61;margin:0;background:#f4f0e8;padding:12px 14px">The ₹850 fee covers your audition slot and venue services. Aurex Global Services manages Belle N Beast India Talent Hunt events across India and collects this fee through Razorpay. Booking a slot does not guarantee selection or employment in Dubai.</p></td></tr>'
        . '<tr><td style="padding:16px 26px 24px;font-size:12px;line-height:1.8;color:#686b61">'
        . 'Questions? Contact us at <a href="mailto:info@aurexglobalservices.com" style="color:#805423">info@aurexglobalservices.com</a> or <a href="tel:+918851401476" style="color:#805423">+91 8851401476</a>, quoting your Registration ID.<br>'
        . '<a href="' . SITE_URL . '/terms.html" style="color:#805423">Terms &amp; Conditions</a> · <a href="' . SITE_URL . '/refund-policy.html" style="color:#805423">Refund &amp; Cancellation Policy</a> · <a href="' . SITE_URL . '/privacy.html" style="color:#805423">Privacy Policy</a></td></tr>'
        . '<tr><td style="background:#11130f;padding:16px 26px;font-size:11px;line-height:1.7;color:#a8aca3">Belle N Beast · Aurex Global Overseas and Travel Services<br>Office No. 302, Sai Building, Laxmi Nagar, Delhi – 110092, India</td></tr>'
        . '</table></td></tr></table></body></html>';

    // ---- Plain-text version ----
    $text = "Hi {$firstPlain},\n\nYour payment was successful and your audition slot is booked for the Belle N Beast India Talent Hunt 2027.\n\n";
    foreach ($rows as $k => $v) if ($v !== null && $v !== '') $text .= str_pad($k . ':', 18) . $v . "\n";
    $text .= "\nWHAT HAPPENS NEXT\n- Venue address and exact time will be shared by email and WhatsApp about 7 days before the event.\n"
        . "- Bring this Registration ID and a valid photo ID on the audition day.\n- Event dates: 11-18 February 2027, across 20 cities in India.\n\n"
        . "The ₹850 fee covers your audition slot and venue services. Aurex Global Services manages Belle N Beast India Talent Hunt events across India and collects this fee through Razorpay. Booking a slot does not guarantee selection or employment in Dubai.\n\n"
        . "Questions? info@aurexglobalservices.com · +91 8851401476 (quote your Registration ID)\n"
        . SITE_URL . "/terms.html · " . SITE_URL . "/refund-policy.html · " . SITE_URL . "/privacy.html\n\n"
        . "Belle N Beast · Aurex Global Overseas and Travel Services\nOffice No. 302, Sai Building, Laxmi Nagar, Delhi - 110092, India\n";

    return [$subject, $html, $text];
}

function build_message($s, $to, $subject, $html, $text, $bcc, $forSmtp) {
    $boundary = 'bnb_' . bin2hex(random_bytes(8));
    $encSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
    $fromName = '=?UTF-8?B?' . base64_encode($s['from_name']) . '?=';
    $domain = substr(strrchr($s['from'], '@'), 1);
    $headers = [
        'From: ' . $fromName . ' <' . $s['from'] . '>',
        'Reply-To: ' . $s['reply_to'],
        'MIME-Version: 1.0',
        'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
        'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . $domain . '>',
        'Date: ' . date('r'),
    ];
    if ($forSmtp) { array_unshift($headers, 'To: <' . $to . '>', 'Subject: ' . $encSubject); }
    elseif ($bcc) { $headers[] = 'Bcc: ' . $bcc; }
    $body = "--$boundary\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
        . chunk_split(base64_encode($text))
        . "--$boundary\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
        . chunk_split(base64_encode($html))
        . "--$boundary--\r\n";
    return [$headers, $body, $encSubject];
}

function send_mail($s, $to, $subject, $html, $text, $bcc = '') {
    if ($s['user'] !== '' && $s['pass'] !== '') {
        [$headers, $body] = build_message($s, $to, $subject, $html, $text, $bcc, true);
        $rcpts = array_values(array_filter([$to, $bcc]));
        return smtp_send($s, $rcpts, implode("\r\n", $headers) . "\r\n\r\n" . $body);
    }
    [$headers, $body, $encSubject] = build_message($s, $to, $subject, $html, $text, $bcc, false);
    return @mail($to, $encSubject, $body, implode("\r\n", $headers), '-f' . $s['from']);
}

// Minimal SMTP client: implicit TLS on 465 (Hostinger default) or STARTTLS on 587.
function smtp_send($s, array $rcpts, $message) {
    $secure = $s['port'] === 465 ? 'ssl://' : 'tcp://';
    $fp = @stream_socket_client($secure . $s['host'] . ':' . $s['port'], $errno, $errstr, 15);
    if (!$fp) { error_log("mailer: SMTP connect failed: $errstr ($errno)"); return false; }
    stream_set_timeout($fp, 15);
    $read = function () use ($fp) {
        $out = '';
        while (($line = fgets($fp, 515)) !== false) { $out .= $line; if (isset($line[3]) && $line[3] === ' ') break; }
        return $out;
    };
    $cmd = function ($c, $expect) use ($fp, $read) {
        if ($c !== null) fwrite($fp, $c . "\r\n");
        $r = $read();
        if ((int) substr($r, 0, 3) !== $expect) throw new RuntimeException('SMTP ' . ($c === null ? 'greeting' : strtok($c, ' ')) . ': ' . trim($r));
        return $r;
    };
    try {
        $cmd(null, 220);
        $ehlo = 'EHLO bellenbeast.com';
        $cmd($ehlo, 250);
        if ($s['port'] !== 465) {
            $cmd('STARTTLS', 220);
            if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) throw new RuntimeException('STARTTLS failed');
            $cmd($ehlo, 250);
        }
        $cmd('AUTH LOGIN', 334);
        $cmd(base64_encode($s['user']), 334);
        $cmd(base64_encode($s['pass']), 235);
        $cmd('MAIL FROM:<' . $s['from'] . '>', 250);
        foreach ($rcpts as $r) $cmd('RCPT TO:<' . $r . '>', 250);
        $cmd('DATA', 354);
        // Dot-stuffing per RFC 5321.
        $cmd(preg_replace('/^\./m', '..', $message) . "\r\n.", 250);
        fwrite($fp, "QUIT\r\n");
        fclose($fp);
        return true;
    } catch (Throwable $e) {
        error_log('mailer: ' . $e->getMessage());
        @fclose($fp);
        return false;
    }
}
