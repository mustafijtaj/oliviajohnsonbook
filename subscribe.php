<?php
// Newsletter signup for oliviajohnsonbook.com (Hostinger).
// Saves each signup to data/subscribers.csv (blocked from the web)
// and emails a notification to Olivia.

$notify_to = 'sunyataembodiment@gmail.com';
$from      = 'no-reply@oliviajohnsonbook.com';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /#contact');
    exit;
}

// Honeypot: real visitors leave this hidden field empty.
if (!empty($_POST['website'])) {
    header('Location: /thank-you.html');
    exit;
}

$email = trim($_POST['email'] ?? '');
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
    header('Location: /?signup=invalid#contact');
    exit;
}

$dir  = __DIR__ . '/data';
$file = $dir . '/subscribers.csv';
if (!is_dir($dir)) { mkdir($dir, 0750, true); }

$is_new = true;
if (is_readable($file)) {
    foreach (file($file, FILE_IGNORE_NEW_LINES) as $line) {
        $row = str_getcsv($line);
        if (isset($row[1]) && strcasecmp($row[1], $email) === 0) { $is_new = false; break; }
    }
}

if ($is_new) {
    $fh = fopen($file, 'a');
    if ($fh) {
        if (filesize($file) === 0) { fputcsv($fh, ['date_utc', 'email']); }
        fputcsv($fh, [gmdate('Y-m-d H:i:s'), $email]);
        fclose($fh);
    }
    $subject = 'New newsletter signup: ' . $email;
    $body    = "Someone joined the Sunlight & Storms newsletter on oliviajohnsonbook.com.\n\n"
             . "Email: $email\nDate (UTC): " . gmdate('Y-m-d H:i') . "\n";
    $headers = "From: Olivia Johnson Website <$from>\r\n"
             . "Reply-To: $email\r\n"
             . "Content-Type: text/plain; charset=UTF-8\r\n";
    @mail($notify_to, $subject, $body, $headers);
}

header('Location: /thank-you.html');
exit;
