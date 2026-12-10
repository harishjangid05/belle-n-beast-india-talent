<?php
// POST api/create-order
// Creates a Razorpay order for the ₹850 fee and a registration ID for the applicant.
// The registration ID is stored on the order (receipt + notes) so it can be verified later.
require __DIR__ . '/lib.php';

const CITIES = ['Mumbai','Delhi','Bengaluru','Hyderabad','Chennai','Kolkata','Pune','Ahmedabad','Jaipur','Chandigarh','Lucknow','Indore','Surat','Bhopal','Kochi','Panaji','Nagpur','Guwahati','Bhubaneswar','Coimbatore'];
const DATES = ['2027-02-11','2027-02-12','2027-02-13','2027-02-14','2027-02-15','2027-02-16','2027-02-17','2027-02-18'];
const TIMES = ['morning','afternoon','evening'];

$a = require_post_json();

// Re-check the essentials on the server; the browser checks are only for convenience.
$category = is_string($a['category'] ?? null) ? $a['category'] : '';
$digits = preg_replace('/\D/', '', clip($a['phone'] ?? '', 40));
$problems = [];
if (!isset(CATEGORY_NAMES[$category])) $problems[] = 'category';
if (strlen(clip($a['fullName'] ?? '')) < 2) $problems[] = 'fullName';
if (!preg_match('/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/', clip($a['email'] ?? ''))) $problems[] = 'email';
if (strlen($digits) < 10 || strlen($digits) > 15) $problems[] = 'phone';
if (!in_array($a['eventCity'] ?? null, CITIES, true)) $problems[] = 'eventCity';
if (!in_array($a['eventDate'] ?? null, DATES, true)) $problems[] = 'eventDate';
if (!in_array($a['timePreference'] ?? null, TIMES, true)) $problems[] = 'timePreference';
if ($problems) json_out(400, ['error' => 'Some details are missing or invalid.', 'fields' => $problems]);

try {
    $keyId = rzp_keys()['id'];
    $regId = registration_id($category);
    // Razorpay allows up to 15 notes of max 256 characters each.
    $order = razorpay('/orders', 'POST', [
        'amount' => FEE_PAISE,
        'currency' => CURRENCY,
        'receipt' => $regId,
        'notes' => [
            'registration_id' => $regId,
            'full_name' => clip($a['fullName'] ?? '', 120),
            'email' => clip($a['email'] ?? '', 120),
            'phone' => clip($a['phone'] ?? '', 20),
            'category' => CATEGORY_NAMES[$category],
            'dob' => preg_replace('/^(\d{4})-(\d{2})-(\d{2})$/', '$3/$2/$1', clip($a['dob'] ?? '', 10)), // DD/MM/YYYY
            'current_location' => clip(clip($a['currentCity'] ?? '') . ', ' . clip($a['state'] ?? ''), 160),
            'passport' => clip($a['passport'] ?? '', 20),
            'experience' => clip($a['experience'] ?? '', 20),
            'relocation' => clip($a['relocation'] ?? '', 20),
            'event_city' => $a['eventCity'],
            'event_date' => $a['eventDate'],
            'time_preference' => $a['timePreference'],
            'portfolio_url' => clip($a['portfolioUrl'] ?? '', 250),
        ],
    ]);
    json_out(200, [
        'keyId' => $keyId,
        'orderId' => $order['id'],
        'amount' => $order['amount'],
        'currency' => $order['currency'],
        'registrationId' => $regId,
    ]);
} catch (ApiError $e) {
    json_out($e->status, ['error' => $e->getMessage()]);
} catch (Throwable $e) {
    error_log('create-order: ' . $e->getMessage());
    json_out(500, ['error' => 'Something went wrong. Please try again.']);
}
