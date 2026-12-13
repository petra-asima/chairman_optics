<?php
// The "Send tomorrow's reminders" button on the Messages page.
// Does the same as cron/send_reminders.php, for when the server cannot run cron.
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/NotificationController.php';

// This page only accepts the form
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('views/admin/notifications.php');
}

require_staff(['Receptionist']);

if (!csrf_valid()) {
    set_flash('error', 'Your session expired. Please try again.');
    redirect('views/admin/notifications.php');
}

$totals = (new NotificationController())->sendReminders();

if ($totals['appointments'] === 0) {
    set_flash('success', 'No reminders were due: everyone booked for tomorrow has already been reminded.');
} else {
    set_flash($totals['Failed'] > 0 ? 'error' : 'success',
        'Reminders for ' . $totals['appointments'] . ' appointment(s): ' . $totals['Sent'] . ' sent, '
        . $totals['Queued'] . ' waiting to be sent by hand' . ($totals['Failed'] > 0 ? ', ' . $totals['Failed'] . ' failed' : '') . '.');
}
redirect('views/admin/notifications.php' . ($totals['Queued'] > 0 ? '?status=Queued' : ''));
