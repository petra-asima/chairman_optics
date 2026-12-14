<?php
// Daily appointment reminders. Run from the command line.

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/NotificationController.php';

$date = $argv[1] ?? null;
if ($date !== null && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    fwrite(STDERR, "Use a date like 2026-12-01\n");
    exit(1);
}

$notifications = new NotificationController();
$totals = $notifications->sendReminders($date);
$totals['emails_caught_up'] = $notifications->sendWaitingEmails(50);
$line = date('Y-m-d H:i') . ' reminders for ' . ($date ?? 'tomorrow') . ': '
      . $totals['appointments'] . ' appointment(s), ' . $totals['Sent'] . ' sent, '
      . $totals['Queued'] . ' waiting, ' . $totals['Failed'] . ' failed; '
      . $totals['emails_caught_up'] . " earlier email(s) sent\n";
echo $line;
log_error('cron: ' . trim($line));
