<?php
// POST api/verify-payment
// Confirms a Razorpay payment: checks the HMAC signature, then asks Razorpay for the
// order and payment to make sure the right amount was paid for this order.
// Only then is the registration ID returned as confirmed.
require __DIR__ . '/lib.php';
require __DIR__ . '/mailer.php';

$b = require_post_json();
$orderId = clip($b['razorpay_order_id'] ?? '', 64);
$paymentId = clip($b['razorpay_payment_id'] ?? '', 64);
$signature = clip($b['razorpay_signature'] ?? '', 256);
if (!preg_match('/^order_\w+$/', $orderId) || !preg_match('/^pay_\w+$/', $paymentId) || $signature === '') {
    json_out(400, ['verified' => false, 'error' => 'Missing payment details.']);
}

try {
    if (!valid_signature($orderId, $paymentId, $signature)) {
        json_out(400, ['verified' => false, 'error' => 'Payment signature could not be verified.']);
    }
    $order = razorpay('/orders/' . $orderId);
    $payment = razorpay('/payments/' . $paymentId);
    $ok = ($payment['order_id'] ?? '') === $orderId
        && (int) ($payment['amount'] ?? 0) === FEE_PAISE
        && (int) ($order['amount'] ?? 0) === FEE_PAISE
        && in_array($payment['status'] ?? '', ['captured', 'authorized'], true);
    if (!$ok) json_out(400, ['verified' => false, 'error' => 'Payment was not completed for this registration.']);

    // If the Razorpay account is not set to auto-capture, an "authorized" payment is
    // refunded automatically after a few days. Capture it now so the money is kept.
    if ($payment['status'] === 'authorized') {
        try {
            $payment = razorpay('/payments/' . $paymentId . '/capture', 'POST', ['amount' => FEE_PAISE, 'currency' => CURRENCY]);
        } catch (ApiError $e) {
            // Usually means Razorpay already auto-captured it; re-read the real status.
            $payment = razorpay('/payments/' . $paymentId);
        }
    }

    $n = is_array($order['notes'] ?? null) ? $order['notes'] : [];
    $result = [
        'verified' => true,
        'registrationId' => $n['registration_id'] ?? $order['receipt'],
        'paymentId' => $paymentId,
        'orderId' => $orderId,
        'amount' => (int) $payment['amount'],
        'status' => $payment['status'],
        'paidAt' => $payment['created_at'] ?? null,
        'fullName' => $n['full_name'] ?? null,
        'category' => $n['category'] ?? null,
        'eventCity' => $n['event_city'] ?? null,
        'eventDate' => $n['event_date'] ?? null,
        'timePreference' => $n['time_preference'] ?? null,
    ];
    // Confirmation email with the full booking details (sent once per payment).
    $email = $n['email'] ?? ($payment['email'] ?? '');
    $result['emailSent'] = send_registration_email($result + [
        'email' => $email,
        'phone' => $n['phone'] ?? ($payment['contact'] ?? ''),
    ]);
    $result['email'] = $email;
    json_out(200, $result);
} catch (ApiError $e) {
    json_out($e->status, ['verified' => false, 'error' => $e->getMessage()]);
} catch (Throwable $e) {
    error_log('verify-payment: ' . $e->getMessage());
    json_out(500, ['verified' => false, 'error' => 'Something went wrong. Please try again.']);
}
