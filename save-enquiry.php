<?php
// Receives the admission form and appends a row to the CSV (opens in Excel).
require __DIR__ . '/config.php';
header('Content-Type: application/json; charset=utf-8');

function out($ok, $msg = '', $code = 200) {
    http_response_code($code);
    echo json_encode(['ok' => $ok, 'message' => $msg]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(false, 'Method not allowed', 405);

// Honeypot: bots fill the hidden "website" field
if (!empty($_POST['website'])) out(true);

function field($k, $max = 120) {
    $v = trim(strip_tags($_POST[$k] ?? ''));
    $v = preg_replace('/\s+/u', ' ', $v);
    $v = mb_substr($v, 0, $max);
    // Stop formula injection when opened in Excel
    if ($v !== '' && strpos('=+-@', $v[0]) !== false) $v = "'" . $v;
    return $v;
}

$year    = field('academic_year', 20);
$student = field('student_name');
$parent  = field('parent_name');
$grade   = field('grade', 40);
$message = field('message', 500);
$touch   = field('get_in_touch', 5);
$page    = field('page', 200);
$mobile  = preg_replace('/\D/', '', $_POST['mobile'] ?? '');
if (strlen($mobile) === 12 && substr($mobile, 0, 2) === '91') $mobile = substr($mobile, 2);

if ($student === '' || $parent === '' || $grade === '') out(false, 'Please fill all required fields.', 422);
if (!preg_match('/^[6-9]\d{9}$/', $mobile)) out(false, 'Please enter a valid 10-digit mobile number.', 422);

$dir = dirname(CSV_FILE);
if (!is_dir($dir) && !mkdir($dir, 0750, true)) out(false, 'Server storage error.', 500);

// Simple per-IP rate limit
$ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
$rlFile = $dir . '/.rate_' . md5($ip);
$hits = array_filter(
    is_file($rlFile) ? explode(',', (string)file_get_contents($rlFile)) : [],
    fn($t) => (int)$t > time() - 3600
);
if (count($hits) >= RATE_LIMIT_PER_HOUR) out(false, 'Too many submissions. Please call us instead.', 429);
$hits[] = time();
file_put_contents($rlFile, implode(',', $hits), LOCK_EX);

// Append row (file lock so simultaneous submissions don't clash)
$isNew = !is_file(CSV_FILE) || filesize(CSV_FILE) === 0;
$fh = fopen(CSV_FILE, 'a');
if (!$fh || !flock($fh, LOCK_EX)) out(false, 'Server storage error.', 500);
if ($isNew) {
    fwrite($fh, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel shows Kannada / special characters correctly
    fputcsv($fh, ['Date & Time', 'Academic Year', 'Student Name', 'Parent Name', 'Mobile', 'Grade', 'Message',
                  'Get in Touch', 'UTM Source', 'UTM Medium', 'UTM Campaign', 'UTM Term', 'UTM Content', 'GCLID',
                  'Page', 'IP', 'Status']);
}
fputcsv($fh, [date('d-m-Y H:i'), $year, $student, $parent, $mobile, $grade, $message, $touch,
              field('utm_source'), field('utm_medium'), field('utm_campaign'), field('utm_term'),
              field('utm_content'), field('gclid', 200), $page, $ip, 'New']);
fflush($fh);
flock($fh, LOCK_UN);
fclose($fh);

if (NOTIFY_EMAIL) {
    @mail(NOTIFY_EMAIL, "New admission enquiry: $student ($grade)",
        "Student: $student\nParent: $parent\nMobile: $mobile\nGrade: $grade\nYear: $year\nMessage: " . ($message ?: '-'));
}

out(true, 'Saved');
