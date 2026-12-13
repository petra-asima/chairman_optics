<?php
// Website Enquiries: messages sent with the Contact page form.
// The front desk replies by phone or email, then marks them answered.
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/ContactController.php';
require_staff(['Receptionist']);

$controller = new ContactController();
$showDone   = ($_GET['show'] ?? '') === 'answered';
$enquiries  = $controller->getEnquiries($showDone);
$openCount  = $controller->countUnhandled();

$pageTitle = 'Website Enquiries';
require __DIR__ . '/../layout/admin_header.php';
?>

<nav class="admin-tabs" aria-label="Enquiry status">
    <a href="<?= url('views/admin/enquiries.php') ?>" class="<?= $showDone ? '' : 'active' ?>" <?= $showDone ? '' : 'aria-current="page"' ?>>
        To answer <span class="tab-count"><?= $openCount ?></span>
    </a>
    <a href="<?= url('views/admin/enquiries.php?show=answered') ?>" class="<?= $showDone ? 'active' : '' ?>" <?= $showDone ? 'aria-current="page"' : '' ?>>
        Answered
    </a>
</nav>

<?php if (empty($enquiries)): ?>
    <div class="admin-panel"><p class="admin-empty"><?= $showDone ? 'No answered enquiries yet.' : 'No enquiries waiting. Well done!' ?></p></div>
<?php else: ?>
    <ul class="enquiry-list">
        <?php foreach ($enquiries as $m): ?>
            <li class="admin-panel enquiry">
                <div class="enquiry-head">
                    <h2><?= e($m['subject']) ?></h2>
                    <span class="muted"><?= e(date('d M Y, g:i a', strtotime($m['created_at']))) ?></span>
                </div>
                <p class="enquiry-from">
                    <strong><?= e($m['sender_name']) ?></strong>
                    <?php if ($m['customer_id']): ?><span class="badge badge-info">Has an account</span><?php endif; ?>
                    <?php if ($m['sender_phone']): ?>
                        &middot; <a href="tel:<?= e($m['sender_phone']) ?>"><?= e($m['sender_phone']) ?></a>
                    <?php endif; ?>
                    <?php if ($m['sender_email']): ?>
                        &middot; <a href="mailto:<?= e($m['sender_email']) ?>?subject=<?= rawurlencode('Re: ' . $m['subject']) ?>"><?= e($m['sender_email']) ?></a>
                    <?php endif; ?>
                </p>
                <p class="enquiry-text"><?= nl2br(e($m['message'])) ?></p>
                <?php if ($showDone): ?>
                    <p class="muted"><small>Answered <?= e(date('d M Y', strtotime($m['handled_at']))) ?><?= $m['staff_fname'] ? ' by ' . e($m['staff_fname'] . ' ' . $m['staff_lname']) : '' ?></small></p>
                <?php else: ?>
                    <form action="<?= url('actions/mark_enquiry_action.php') ?>" method="POST">
                        <?= csrf_field() ?>
                        <input type="hidden" name="message_id" value="<?= (int) $m['message_id'] ?>">
                        <button type="submit" class="btn btn-primary btn-small">Mark as Answered</button>
                    </form>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<?php require __DIR__ . '/../layout/admin_footer.php'; ?>
