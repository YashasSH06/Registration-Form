<?php
declare(strict_types=1);

/**
 * Online Application & Registration Form — PHP Processor
 * Validates, sanitizes, and formats registration submissions for both
 * jQuery AJAX (JSON) and standard HTML POST responses.
 */

function isAjaxRequest(): bool
{
    $requestedWith = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '';
    return strtolower($requestedWith) === 'xmlhttprequest' || (($_POST['ajax'] ?? '') === '1');
}

function cleanText(?string $value): string
{
    return trim((string) ($value ?? ''));
}

function esc(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function sendJson(int $statusCode, array $payload): void
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=UTF-8');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    if (isAjaxRequest()) {
        sendJson(405, [
            'success' => false,
            'message' => 'Method not allowed. Please submit the form using POST.'
        ]);
    }
    header('Location: index.html');
    exit;
}

// Collect and trim POST inputs
$raw = [
    'full_name'       => cleanText($_POST['full_name'] ?? ''),
    'email'           => cleanText($_POST['email'] ?? ''),
    'phone'           => cleanText($_POST['phone'] ?? ''),
    'dob'             => cleanText($_POST['dob'] ?? ''),
    'gender'          => cleanText($_POST['gender'] ?? ''),
    'street_address'  => cleanText($_POST['street_address'] ?? ''),
    'city'            => cleanText($_POST['city'] ?? ''),
    'state'           => cleanText($_POST['state'] ?? ''),
    'postal_code'     => cleanText($_POST['postal_code'] ?? ''),
    'country'         => cleanText($_POST['country'] ?? ''),
    'program'         => cleanText($_POST['program'] ?? ''),
    'study_mode'      => cleanText($_POST['study_mode'] ?? ''),
    'qualification'   => cleanText($_POST['qualification'] ?? ''),
    'graduation_year' => cleanText($_POST['graduation_year'] ?? ''),
    'institution'     => cleanText($_POST['institution'] ?? ''),
    'statement'       => cleanText($_POST['statement'] ?? ''),
    'terms'           => cleanText($_POST['terms'] ?? ''),
];

$skillsInput = $_POST['skills'] ?? [];
$skills = [];
if (is_array($skillsInput)) {
    foreach ($skillsInput as $skill) {
        $cleaned = cleanText((string) $skill);
        if ($cleaned !== '' && mb_strlen($cleaned) <= 60) {
            $skills[] = $cleaned;
        }
    }
}
$skills = array_values(array_unique($skills));

// Server-side validation
$errors = [];

if (mb_strlen($raw['full_name']) < 2 || mb_strlen($raw['full_name']) > 100) {
    $errors['full_name'] = 'Full name must be between 2 and 100 characters.';
}

if ($raw['email'] === '' || !filter_var($raw['email'], FILTER_VALIDATE_EMAIL)) {
    $errors['email'] = 'Please enter a valid email address.';
}

$phoneDigits = preg_replace('/\D+/', '', $raw['phone']) ?? '';
if ($raw['phone'] === '' || !preg_match('/^[+\d\s().-]+$/', $raw['phone']) || strlen($phoneDigits) < 7 || strlen($phoneDigits) > 15) {
    $errors['phone'] = 'Enter a valid phone number (7 to 15 digits).';
}

$dobFormatted = '';
$age = null;
if ($raw['dob'] === '') {
    $errors['dob'] = 'Date of birth is required.';
} else {
    $dobDate = DateTimeImmutable::createFromFormat('!Y-m-d', $raw['dob']);
    $dobErrors = DateTimeImmutable::getLastErrors();
    $hasParseError = $dobDate === false || ($dobErrors !== false && ($dobErrors['warning_count'] > 0 || $dobErrors['error_count'] > 0));
    if ($hasParseError) {
        $errors['dob'] = 'Please enter a valid date of birth.';
    } else {
        $today = new DateTimeImmutable('today');
        $age = $dobDate->diff($today)->y;
        if ($dobDate > $today || $age < 15 || $age > 100) {
            $errors['dob'] = 'Applicant age must be between 15 and 100 years.';
        } else {
            $dobFormatted = $dobDate->format('F j, Y');
        }
    }
}

$allowedGenders = ['Male', 'Female', 'Non-binary', 'Prefer not to say'];
if (!in_array($raw['gender'], $allowedGenders, true)) {
    $errors['gender'] = 'Please select a valid gender option.';
}

if (mb_strlen($raw['street_address']) < 5 || mb_strlen($raw['street_address']) > 180) {
    $errors['street_address'] = 'Please enter your street address (at least 5 characters).';
}

if ($raw['city'] === '' || mb_strlen($raw['city']) > 80) {
    $errors['city'] = 'City is required.';
}

if ($raw['state'] === '' || mb_strlen($raw['state']) > 80) {
    $errors['state'] = 'State / Province is required.';
}

if (!preg_match('/^[A-Za-z0-9\s-]{3,12}$/', $raw['postal_code'])) {
    $errors['postal_code'] = 'Enter a valid postal / ZIP code.';
}

if ($raw['country'] === '') {
    $errors['country'] = 'Please select your country.';
}

if ($raw['program'] === '') {
    $errors['program'] = 'Please choose a program or track.';
}

$allowedModes = ['Full-Time', 'Part-Time', 'Weekend Cohort'];
if (!in_array($raw['study_mode'], $allowedModes, true)) {
    $errors['study_mode'] = 'Please select a valid study mode.';
}

if ($raw['qualification'] === '') {
    $errors['qualification'] = 'Please select your highest qualification.';
}

$gradYear = filter_var($raw['graduation_year'], FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1970, 'max_range' => 2032],
]);
if ($gradYear === false) {
    $errors['graduation_year'] = 'Enter a valid year between 1970 and 2032.';
}

if (mb_strlen($raw['institution']) < 2 || mb_strlen($raw['institution']) > 140) {
    $errors['institution'] = 'Please enter your university, school, or organization.';
}

if (mb_strlen($raw['statement']) < 20 || mb_strlen($raw['statement']) > 600) {
    $errors['statement'] = 'Statement of purpose must be between 20 and 600 characters.';
}

if ($raw['terms'] !== '1') {
    $errors['terms'] = 'You must confirm the declaration before submitting.';
}

if (!empty($errors)) {
    if (isAjaxRequest()) {
        sendJson(422, [
            'success' => false,
            'message' => 'Please review the highlighted validation errors.',
            'errors'  => $errors,
        ]);
    }

    // Standard HTML error fallback
    http_response_code(422);
    header('Content-Type: text/html; charset=UTF-8');
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">';
    echo '<title>Validation Errors — Application Form</title><link rel="stylesheet" href="css/styles.css"></head><body>';
    echo '<div class="page-shell"><div class="card-container">';
    echo '<div class="alert-banner"><strong>Submission failed:</strong> Please correct the following errors and try again.</div><ul>';
    foreach ($errors as $field => $msg) {
        echo '<li><strong>' . esc(ucwords(str_replace('_', ' ', $field))) . ':</strong> ' . esc($msg) . '</li>';
    }
    echo '</ul><div class="confirmation-actions"><a href="index.html" class="btn btn-primary">Return to Form</a></div>';
    echo '</div></div></body></html>';
    exit;
}

// Build verified submission payload
$referenceId = sprintf('REG-%s-%06d', date('Y'), random_int(100000, 999999));
$submittedAt = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('M j, Y · H:i \U\T\C');

$payloadData = [
    'full_name'       => $raw['full_name'],
    'email'           => $raw['email'],
    'phone'           => $raw['phone'],
    'dob'             => $raw['dob'],
    'dob_formatted'   => $dobFormatted,
    'age'             => $age,
    'gender'          => $raw['gender'],
    'street_address'  => $raw['street_address'],
    'city'            => $raw['city'],
    'state'           => $raw['state'],
    'postal_code'     => $raw['postal_code'],
    'country'         => $raw['country'],
    'program'         => $raw['program'],
    'study_mode'      => $raw['study_mode'],
    'qualification'   => $raw['qualification'],
    'graduation_year' => (string) $gradYear,
    'institution'     => $raw['institution'],
    'skills'          => $skills,
    'statement'       => $raw['statement'],
];

if (isAjaxRequest()) {
    sendJson(200, [
        'success'     => true,
        'referenceId' => $referenceId,
        'submittedAt' => $submittedAt,
        'data'        => $payloadData,
    ]);
}

// Progressive enhancement fallback: render complete styled HTML page on non-AJAX POST
$fullAddress = implode(', ', [
    $payloadData['street_address'],
    $payloadData['city'],
    $payloadData['state'],
    $payloadData['postal_code'],
    $payloadData['country'],
]);
header('Content-Type: text/html; charset=UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Application Confirmation — <?= esc($referenceId) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="css/styles.css" />
</head>
<body>
  <div class="page-shell">
    <header class="site-header">
      <div class="brand-badge">
        <span class="brand-dot" aria-hidden="true"></span>
        <span>Online Admissions &amp; Registration Portal</span>
      </div>
      <h1>Application &amp; Registration Summary</h1>
    </header>

    <main class="card-container">
      <section class="confirmation-view">
        <div class="confirmation-banner">
          <div class="status-icon" aria-hidden="true">&#10003;</div>
          <div class="banner-copy">
            <span class="status-pill">Application Submitted Successfully</span>
            <h2>Official Registration Summary</h2>
            <p>Your application has been received and processed. You may print or save this confirmation slip below.</p>
          </div>
        </div>

        <div class="meta-strip">
          <div class="meta-item">
            <span class="meta-label">Reference ID</span>
            <strong class="meta-value mono"><?= esc($referenceId) ?></strong>
          </div>
          <div class="meta-item">
            <span class="meta-label">Submitted On</span>
            <strong class="meta-value"><?= esc($submittedAt) ?></strong>
          </div>
          <div class="meta-item">
            <span class="meta-label">Status</span>
            <strong class="meta-value status-verified">Verified &amp; Recorded</strong>
          </div>
        </div>

        <div class="summary-sections">
          <article class="summary-card">
            <div class="summary-card-header">01. Applicant Identity</div>
            <div class="summary-grid">
              <div class="summary-field">
                <span class="summary-key">Full Name</span>
                <div class="summary-val"><?= esc($payloadData['full_name']) ?></div>
              </div>
              <div class="summary-field">
                <span class="summary-key">Gender</span>
                <div class="summary-val"><?= esc($payloadData['gender']) ?></div>
              </div>
              <div class="summary-field">
                <span class="summary-key">Email Address</span>
                <div class="summary-val"><?= esc($payloadData['email']) ?></div>
              </div>
              <div class="summary-field">
                <span class="summary-key">Phone Number</span>
                <div class="summary-val"><?= esc($payloadData['phone']) ?></div>
              </div>
              <div class="summary-field full">
                <span class="summary-key">Date of Birth</span>
                <div class="summary-val"><?= esc($payloadData['dob_formatted']) ?> (Age <?= esc((string) $payloadData['age']) ?>)</div>
              </div>
            </div>
          </article>

          <article class="summary-card">
            <div class="summary-card-header">02. Address &amp; Location</div>
            <div class="summary-grid">
              <div class="summary-field full">
                <span class="summary-key">Full Mailing Address</span>
                <div class="summary-val"><?= esc($fullAddress) ?></div>
              </div>
            </div>
          </article>

          <article class="summary-card">
            <div class="summary-card-header">03. Program &amp; Academic Background</div>
            <div class="summary-grid">
              <div class="summary-field">
                <span class="summary-key">Selected Program</span>
                <div class="summary-val"><?= esc($payloadData['program']) ?></div>
              </div>
              <div class="summary-field">
                <span class="summary-key">Preferred Study Mode</span>
                <div class="summary-val"><?= esc($payloadData['study_mode']) ?></div>
              </div>
              <div class="summary-field">
                <span class="summary-key">Highest Qualification</span>
                <div class="summary-val"><?= esc($payloadData['qualification']) ?></div>
              </div>
              <div class="summary-field">
                <span class="summary-key">Year of Completion</span>
                <div class="summary-val"><?= esc($payloadData['graduation_year']) ?></div>
              </div>
              <div class="summary-field full">
                <span class="summary-key">Institution / Organization</span>
                <div class="summary-val"><?= esc($payloadData['institution']) ?></div>
              </div>
              <div class="summary-field full">
                <span class="summary-key">Technical Skills &amp; Interests</span>
                <div class="summary-val">
                  <?php if (!empty($skills)): ?>
                    <div class="skill-tags">
                      <?php foreach ($skills as $skill): ?>
                        <span class="skill-tag"><?= esc($skill) ?></span>
                      <?php endforeach; ?>
                    </div>
                  <?php else: ?>
                    <span class="optional-tag">None specified</span>
                  <?php endif; ?>
                </div>
              </div>
            </div>
          </article>

          <article class="summary-card">
            <div class="summary-card-header">04. Statement of Purpose</div>
            <div class="summary-grid">
              <div class="summary-field full">
                <div class="statement-box"><?= esc($payloadData['statement']) ?></div>
              </div>
            </div>
          </article>
        </div>

        <div class="confirmation-actions no-print">
          <button type="button" onclick="window.print()" class="btn btn-primary">Print Application Slip</button>
          <a href="index.html" class="btn btn-secondary">New Application</a>
        </div>
      </section>
    </main>
  </div>
</body>
</html>
