<?php
// Waitlist / newsletter signup for oliviajohnsonbook.com (Hostinger).
// Saves each signup to data/subscribers.csv (blocked from the web; opens in Excel)
// and emails a notification to Olivia.

$notify_to = 'sunyataembodiment@gmail.com';
$from      = 'no-reply@oliviajohnsonbook.com';
$header    = ['date_utc', 'first_name', 'email', 'signed_up_from'];

$source = (($_POST['source'] ?? '') === 'waitlist') ? 'waitlist' : 'homepage';
$back   = ($source === 'waitlist') ? '/waitlist/' : '/';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /waitlist/');
    exit;
}

// Honeypot: real visitors leave this hidden field empty.
if (!empty($_POST['website'])) {
    header('Location: /thank-you.html');
    exit;
}

$email = trim($_POST['email'] ?? '');
$name  = trim(preg_replace('/\s+/u', ' ', $_POST['first_name'] ?? ''));
$name  = mb_substr($name, 0, 80);
// Stop spreadsheet formula injection when the CSV is opened in Excel.
if ($name !== '' && strpbrk($name[0], '=+-@') !== false) { $name = "'" . $name; }

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
    header('Location: ' . $back . '?signup=invalid#join');
    exit;
}

$dir  = __DIR__ . '/data';
$file = $dir . '/subscribers.csv';
if (!is_dir($dir)) { mkdir($dir, 0750, true); }

$fh = fopen($file, 'c+');
if (!$fh) { header('Location: /thank-you.html'); exit; }
flock($fh, LOCK_EX);

// Read existing rows (skip the BOM and header).
$rows = [];
rewind($fh);
$first = true;
while (($line = fgets($fh)) !== false) {
    $line = rtrim($line, "\r\n");
    if ($first) { $line = preg_replace('/^\xEF\xBB\xBF/', '', $line); }
    if ($line === '') { $first = false; continue; }
    $row = str_getcsv($line);
    if ($first) { $first = false; if (($row[0] ?? '') === 'date_utc') { continue; } }
    // Old two-column rows (date, email) get an empty name and unknown source.
    if (count($row) === 2) { $row = [$row[0], '', $row[1], '']; }
    $rows[] = $row;
}

$is_new = true;
foreach ($rows as $r) {
    if (strcasecmp($r[2] ?? '', $email) === 0) { $is_new = false; break; }
}

if ($is_new) {
    $rows[] = [gmdate('Y-m-d H:i:s'), $name, $email, $source];
    // Rewrite the whole file: UTF-8 BOM so Excel shows names correctly, then header and rows.
    ftruncate($fh, 0);
    rewind($fh);
    fwrite($fh, "\xEF\xBB\xBF");
    fputcsv($fh, $header);
    foreach ($rows as $r) { fputcsv($fh, $r); }
    fflush($fh);
}
flock($fh, LOCK_UN);
fclose($fh);

if ($is_new) {
    $who     = ($name !== '') ? "$name <$email>" : $email;
    $subject = 'New waitlist signup: ' . $email;
    $body    = "Someone joined the Sunlight & Storms waitlist on oliviajohnsonbook.com.\n\n"
             . "First name: " . ($name !== '' ? $name : '(not given)') . "\n"
             . "Email: $email\n"
             . "Signed up from: $source page\n"
             . "Date (UTC): " . gmdate('Y-m-d H:i') . "\n\n"
             . "The full list is in Hostinger: File Manager > public_html > data > subscribers.csv\n";
    $headers = "From: Olivia Johnson Website <$from>\r\n"
             . "Reply-To: $email\r\n"
             . "Content-Type: text/plain; charset=UTF-8\r\n";
    @mail($notify_to, $subject, $body, $headers);
}

header('Location: /thank-you.html');
exit;
