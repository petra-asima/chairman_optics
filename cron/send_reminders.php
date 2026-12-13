<?php
// Sends appointment reminders for tomorrow. Meant to run once a day from cron:
//
//   0 18 * * * /usr/bin/php /home/petra.asima/public_html/e_com_final_project/cron/send_reminders.php
//
// (6 pm every day. [Confirm the PHP path and folder with the server admin;
// if student accounts cannot use cron, use the "Send tomorrow's reminders"
// button on the Messages page instead. It does exactly the same thing.])
//
// It only runs from the command line, never from a browser.
// Running it twice is safe: anyone already reminded is skipped.

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/NotificationController.php';

// An optional date for testing: php send_reminders.php 2026-12-01
$date = $argv[1] ?? null;
if ($date !== null && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    fwrite(STDERR, "Use a date like 2026-12-01\n");
    exit(1);
}

$notifications = new NotificationController();
$totals = $notifications->sendReminders($date);
// Any emails saved while email was not set up go out now too
$totals['emails_caught_up'] = $notifications->sendWaitingEmails(50);
$line = date('Y-m-d H:i') . ' reminders for ' . ($date ?? 'tomorrow') . ': '
      . $totals['appointments'] . ' appointment(s), ' . $totals['Sent'] . ' sent, '
      . $totals['Queued'] . ' waiting, ' . $totals['Failed'] . ' failed; '
      . $totals['emails_caught_up'] . " earlier email(s) sent\n";
echo $line;
log_error('cron: ' . trim($line));
