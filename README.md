# Belle N Beast — India Talent Hunt 2027 (Hostinger version)

Plain HTML/CSS/JS website. The ₹850 Razorpay payment runs on PHP files in `api/`.

## Upload to Hostinger
1. hPanel → Websites → Manage → **File Manager** → open `public_html` (delete `default.php` if present).
2. Upload everything in this folder **except** `README.md`, `razorpay-config.sample.php` and `.gitignore`:
   `index.html`, `styles.css`, `script.js`, `privacy.html`, `terms.html`, `refund-policy.html`, `images/`, `assets/`, `api/` (keep `api/.htaccess`).
3. Copy `razorpay-config.sample.php` → `razorpay-config.php`, add your Razorpay Key ID and Key Secret, and upload it to your
   **home folder, one level above `public_html`** (never inside `public_html`).
4. hPanel → Advanced → PHP Configuration: PHP 8.x (curl is enabled by default).
5. hPanel → Security → SSL: install the free SSL and turn on Force HTTPS.
6. Test with `rzp_test_` keys (UPI `success@razorpay`), then switch to `rzp_live_` keys and add your domain in the Razorpay Dashboard.

## Troubleshooting
- "Payment is not configured yet." → `razorpay-config.php` is missing or in the wrong folder.
- "The payment service is unavailable…" → check hPanel → Advanced → Error logs.

Payment mode is set on `<html>` in `index.html`: `data-pay-mode="live"` (real Razorpay) or `"demo"` (dummy checkout, no money charged).

## Confirmation email
After a payment is verified, `api/verify-payment.php` emails the applicant their full booking details
(registration ID, profession, city, date, time preference, payment ID, amount) via `api/mailer.php`,
with a copy to `admin_email`.
1. hPanel → Emails → create the mailbox `hello@bellenbeast.com`.
2. Put its password in `razorpay-config.php` (`smtp_pass`) and upload that file to the server.
3. If no email arrives, check hPanel → Advanced → Error logs for lines starting with `mailer:`.
