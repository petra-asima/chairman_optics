<?php
// The "Send tomorrow's reminders" button on the Messages page.
// Does the same as cron/send_reminders.php, for when the server cannot run cron.
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/NotificationController.php';

require_post('views/admin/notifications.php');

require_staff(['Receptionist']);

require_csrf('views/admin/notifications.php');

$totals = (new NotificationController())->sendReminders();

if ($totals['appointments'] === 0) {
    set_flash('success', 'No reminders were due: everyone booked for tomorrow has already been reminded.');
} else {
    set_flash($totals['Failed'] > 0 ? 'error' : 'success',
        'Reminders for ' . $totals['appointments'] . ' appointment(s): ' . $totals['Sent'] . ' sent, '
        . $totals['Queued'] . ' waiting to be sent by hand' . ($totals['Failed'] > 0 ? ', ' . $totals['Failed'] . ' failed' : '') . '.');
}
redirect('views/admin/notifications.php' . ($totals['Queued'] > 0 ? '?status=Queued' : ''));
