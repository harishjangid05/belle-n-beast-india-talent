<?php
// Copy this file to razorpay-config.php and upload it to your Hostinger home folder,
// ONE LEVEL ABOVE public_html (never inside public_html). Then fill in your keys.
// Use test keys (rzp_test_...) first; switch to live keys (rzp_live_...) when ready.
// Never commit the real razorpay-config.php to git.
return [
    'key_id' => 'rzp_xxxx_XXXXXXXXXXXXXX',
    'key_secret' => 'YOUR_KEY_SECRET',
    // ---- Confirmation email (sent after a successful payment) ----
    // Create this mailbox in hPanel → Emails, then put its password here.
    'smtp_host' => 'smtp.hostinger.com',
    'smtp_port' => 465,
    'smtp_user' => 'hello@bellenbeast.com',
    'smtp_pass' => 'PUT_MAILBOX_PASSWORD_HERE',
    'mail_from_name' => 'Belle N Beast India Talent Hunt',
    'mail_reply_to' => 'info@aurexglobalservices.com',   // replies from applicants go here
    'admin_email' => 'info@aurexglobalservices.com',     // gets a copy of every confirmation
];
