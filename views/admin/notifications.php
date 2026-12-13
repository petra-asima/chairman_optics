<?php
// Messages: every SMS, WhatsApp message and email the system has sent or prepared.
//  - Emails are always automatic. Any that waited because email was not set
//    up yet are sent by themselves when this page opens (once it is set up).
//  - Waiting WhatsApp and SMS messages are sent by staff in one tap from the
//    shop's phone (no paid gateway), then marked as sent.
//  - "Failed" messages can be tried again.
//  - The button at the top sends tomorrow's appointment reminders.
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/NotificationController.php';
require_staff(['Receptionist']);

$controller = new NotificationController();
$sentNow    = $controller->sendWaitingEmails();   // emails held back before email was set up
$page       = $controller->getMessagesPage($_GET);
$setup      = $controller->getSetup();

$tabs = [
    ''       => ['All', array_sum($page['counts'])],
    'Queued' => ['Waiting to send', $page['counts']['Queued']],
    'Failed' => ['Failed', $page['counts']['Failed']],
    'Sent'   => ['Sent', $page['counts']['Sent']],
];
$badges = ['Sent' => 'badge-success', 'Queued' => 'badge-warning', 'Failed' => 'badge-danger'];
$listUrl = fn(array $q): string => url('views/admin/notifications.php') . (($q = http_build_query(array_filter($q))) ? '?' . $q : '');

$pageTitle = 'Messages';
require __DIR__ . '/../layout/admin_header.php';
?>

<!-- ---------- How messages are being sent right now ---------- -->
<section class="admin-panel notif-setup">
    <p>
        <span class="material-symbols-outlined" aria-hidden="true">sms</span>
        <strong>SMS:</strong>
        <?php if ($setup['sms'] === 'arkesel'): ?>
            sent automatically through Arkesel.
        <?php elseif ($setup['sms'] === 'africastalking'): ?>
            <!-- Test mode: make it impossible to mistake for real sending -->
            TEST MODE. Sent automatically through the Africa's Talking Sandbox.
            Messages appear on the online simulator at simulator.africastalking.com,
            <strong>not on customers' real phones</strong>.
        <?php else: ?>
            sent by hand. Each SMS waits below with a WhatsApp and an SMS button.
        <?php endif; ?>
    </p>
    <p>
        <span class="material-symbols-outlined" aria-hidden="true">chat</span>
        <strong>WhatsApp:</strong>
        booking confirmations and reminders for customers who chose WhatsApp wait below.
        Tap <strong>WhatsApp</strong> to send from the shop's phone, then <strong>Mark as Sent</strong>.
    </p>
    <p>
        <span class="material-symbols-outlined" aria-hidden="true">mail</span>
        <strong>Email:</strong>
        <?php if ($setup['email']): ?>
            sent automatically. Nobody needs to send emails by hand.
            <?php if ($sentNow > 0): ?>
                <strong><?= (int) $sentNow ?> waiting email<?= $sentNow === 1 ? ' was' : 's were' ?> just sent.</strong>
            <?php endif; ?>
        <?php else: ?>
            <span class="text-danger">not switched on yet.</span> Emails are saved below and will be sent
            <strong>automatically</strong> as soon as the Admin fills in core/mail_keys.php. Nobody needs to send them by hand.
        <?php endif; ?>
    </p>

    <form action="<?= url('actions/send_reminders_action.php') ?>" method="POST" class="notif-remind">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn-primary btn-small" <?= $page['due'] === 0 ? 'disabled' : '' ?>>
            <span class="material-symbols-outlined" aria-hidden="true">notifications_active</span>
            Send tomorrow's reminders (<?= $page['due'] ?> due)
        </button>
        <span class="field-hint">Run once a day. Anyone already reminded is skipped.</span>
    </form>
</section>

<nav class="admin-tabs" aria-label="Message status">
    <?php foreach ($tabs as $value => [$label, $count]): ?>
        <a href="<?= e($listUrl(['status' => $value])) ?>"
           class="<?= $page['status'] === $value ? 'active' : '' ?>"
           <?= $page['status'] === $value ? 'aria-current="page"' : '' ?>>
            <?= e($label) ?> <span class="tab-count"><?= (int) $count ?></span>
        </a>
    <?php endforeach; ?>
</nav>

<div class="admin-panel">
    <?php if (empty($page['messages'])): ?>
        <p class="admin-empty">No messages here.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="admin-table notif-table">
                <thead>
                    <tr>
                        <th scope="col">When</th>
                        <th scope="col">To</th>
                        <th scope="col">Message</th>
                        <th scope="col">Status</th>
                        <th scope="col"><span class="visually-hidden">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($page['messages'] as $n): ?>
                        <tr>
                            <td>
                                <?= e(date('d M, g:i a', strtotime($n['created_at']))) ?>
                                <br><small class="muted"><?= e(NotificationController::TYPE_LABELS[$n['notif_type']] ?? $n['notif_type']) ?></small>
                            </td>
                            <td>
                                <?= $n['person_name'] ? e($n['person_name']) : '<span class="muted">-</span>' ?>
                                <br><small class="muted">
                                    <span class="material-symbols-outlined notif-channel" aria-hidden="true"><?= ['SMS' => 'sms', 'WhatsApp' => 'chat'][$n['channel']] ?? 'mail' ?></span>
                                    <?= e($n['channel']) ?>: <?= e($n['recipient']) ?>
                                </small>
                                <?php if ($n['invoice_no']): ?><br><small class="muted"><?= e($n['invoice_no']) ?></small><?php endif; ?>
                            </td>
                            <td class="notif-message">
                                <?php if (mb_strlen($n['message']) <= 150): ?>
                                    <?= nl2br(e($n['message'])) ?>
                                <?php else: ?>
                                    <!-- Long emails: the start, with the rest one click away -->
                                    <details>
                                        <summary><?= e(mb_substr(preg_replace('/\s+/', ' ', $n['message']), 0, 150)) ?>… <span class="notif-more">Show all</span></summary>
                                        <p><?= nl2br(e($n['message'])) ?></p>
                                    </details>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge <?= $badges[$n['notif_status']] ?>"><?= $n['notif_status'] === 'Queued' ? 'Waiting' : e($n['notif_status']) ?></span>
                                <?php if ($n['notif_status'] !== 'Queued' && $n['provider_response']): ?>
                                    <br><small class="muted"><?= e(mb_strimwidth($n['provider_response'], 0, 80, '…')) ?></small>
                                <?php endif; ?>
                            </td>
                            <td class="notif-actions">
                                <?php if ($n['notif_status'] === 'Queued' && $n['channel'] === 'Email'): ?>
                                    <!-- Emails are automatic: no buttons for staff -->
                                    <small class="muted">Sends automatically<?= $setup['email'] ? '' : ' once email is switched on' ?></small>
                                <?php elseif ($n['notif_status'] === 'Queued'): ?>
                                    <?php if ($n['channel'] === 'WhatsApp'): ?>
                                        <!-- Opens WhatsApp with the number and the message filled in -->
                                        <a href="<?= e(NotificationController::whatsappLink($n)) ?>" target="_blank" rel="noopener" class="btn btn-primary btn-small">
                                            <span class="material-symbols-outlined" aria-hidden="true">chat</span> WhatsApp
                                        </a>
                                    <?php elseif ($n['channel'] === 'SMS'): ?>
                                        <a href="<?= e(NotificationController::whatsappLink($n)) ?>" target="_blank" rel="noopener" class="btn btn-outline btn-small">
                                            <span class="material-symbols-outlined" aria-hidden="true">chat</span> WhatsApp
                                        </a>
                                        <a href="<?= e(NotificationController::smsLink($n)) ?>" class="btn btn-outline btn-small">
                                            <span class="material-symbols-outlined" aria-hidden="true">sms</span> SMS
                                        </a>
                                    <?php endif; ?>
                                    <form action="<?= url('actions/mark_notification_sent_action.php') ?>" method="POST">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="notification_id" value="<?= (int) $n['notification_id'] ?>">
                                        <button type="submit" class="btn btn-primary btn-small">Mark as Sent</button>
                                    </form>
                                <?php endif; ?>
                                <?php if ($n['notif_status'] === 'Failed'
                                          || ($n['notif_status'] === 'Queued' && $n['channel'] === 'Email' && $setup['email'])
                                          || ($n['notif_status'] === 'Queued' && $n['channel'] === 'SMS' && $setup['sms'] !== 'none')): ?>
                                    <form action="<?= url('actions/resend_notification_action.php') ?>" method="POST">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="notification_id" value="<?= (int) $n['notification_id'] ?>">
                                        <input type="hidden" name="status" value="<?= e($page['status']) ?>">
                                        <button type="submit" class="btn btn-outline btn-small">Try Again</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($page['pages'] > 1): ?>
            <nav class="pagination" aria-label="Pages">
                <?php for ($i = 1; $i <= $page['pages']; $i++): ?>
                    <?php if ($i === $page['page']): ?>
                        <span class="current" aria-current="page"><?= $i ?></span>
                    <?php else: ?>
                        <a href="<?= e($listUrl(['status' => $page['status'], 'page' => $i > 1 ? $i : null])) ?>"><?= $i ?></a>
                    <?php endif; ?>
                <?php endfor; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../layout/admin_footer.php'; ?>
