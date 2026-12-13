<?php
// A customer's own appointments, with a Cancel button for upcoming ones.
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/AppointmentController.php';
require_login();

$controller   = new AppointmentController();
$appointments = $controller->getCustomerAppointments((int) $_SESSION['customer_id']);

$pageTitle = 'My Appointments';
require __DIR__ . '/../layout/header.php';
?>

<section class="shop-banner">
    <div class="container">
        <h1>My Appointments</h1>
        <p>Your eye exam bookings with <?= e(SITE_NAME) ?>.</p>
    </div>
</section>

<div class="container account-layout">
    <?php require __DIR__ . '/../layout/account_nav.php'; ?>

    <div class="account-main">
    <p><a href="<?= url('views/book_appointment.php') ?>" class="btn btn-primary">Book an Eye Exam</a></p>

    <?php if (empty($appointments)): ?>
        <div class="shop-empty">
            <span class="material-symbols-outlined" aria-hidden="true">calendar_month</span>
            <h2>No appointments yet</h2>
            <p>Book an eye exam online in less than a minute.</p>
        </div>
    <?php else: ?>
        <ul class="my-appointments">
            <?php foreach ($appointments as $a): ?>
                <li class="booking-box my-appointment">
                    <div class="my-appointment-date">
                        <span class="day"><?= e(date('j', strtotime($a['appointment_date']))) ?></span>
                        <span class="month"><?= e(date('M Y', strtotime($a['appointment_date']))) ?></span>
                    </div>
                    <div class="my-appointment-info">
                        <p class="my-appointment-when">
                            <?= e(date('l', strtotime($a['appointment_date']))) ?> at
                            <strong><?= e(date('g:i a', strtotime($a['appointment_time']))) ?></strong>
                            <span class="badge <?= appointment_status_badge($a['appointment_status']) ?>"><?= e($a['appointment_status']) ?></span>
                        </p>
                        <?php if ($a['visit_type'] === 'Online'): ?>
                            <p class="my-appointment-reason">
                                <span class="material-symbols-outlined" aria-hidden="true">videocam</span>
                                Online video consultation.
                                <?php if (AppointmentController::canJoinNow($a)): ?>
                                    <a href="<?= e($a['meeting_link']) ?>" target="_blank" rel="noopener" class="btn btn-primary btn-small-site">Join video call</a>
                                <?php elseif ($a['meeting_link'] && in_array($a['appointment_status'], ['Booked', 'Confirmed'], true)): ?>
                                    The "Join video call" button appears here 15 minutes before the start.
                                <?php elseif (in_array($a['appointment_status'], ['Booked', 'Confirmed'], true)): ?>
                                    We will video call you on WhatsApp at this time. Please keep your phone close.
                                <?php endif; ?>
                            </p>
                        <?php endif; ?>
                        <?php if ($a['reason']): ?>
                            <p class="my-appointment-reason"><?= e($a['reason']) ?></p>
                        <?php endif; ?>
                        <?php if ($a['access_needs']): ?>
                            <p class="my-appointment-reason">
                                <span class="material-symbols-outlined" aria-hidden="true">accessible</span>
                                You asked for: <?= e(str_replace('; ', ' · ', $a['access_needs'])) ?>
                            </p>
                        <?php endif; ?>
                    </div>
                    <?php if (AppointmentController::customerCanCancel($a)): ?>
                        <form action="<?= url('actions/cancel_appointment_action.php') ?>" method="POST"
                              data-confirm="Cancel your <?= $a['visit_type'] === 'Online' ? 'online consultation' : 'eye exam' ?> on <?= e(date('l j F', strtotime($a['appointment_date']))) ?> at <?= e(date('g:i a', strtotime($a['appointment_time']))) ?>? The time will be given to someone else."
                              data-confirm-yes="Cancel Appointment" data-danger="1">
                            <?= csrf_field() ?>
                            <input type="hidden" name="appointment_id" value="<?= (int) $a['appointment_id'] ?>">
                            <button type="submit" class="cart-remove">
                                <span class="material-symbols-outlined" aria-hidden="true">event_busy</span> Cancel
                            </button>
                        </form>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
