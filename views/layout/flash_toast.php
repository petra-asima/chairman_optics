<?php
// The one-time message from the last action (e.g. "Welcome back, Efe."),
// shown as a small notice in the top corner instead of a wide banner.
// js/ui.js closes it by itself: success after 5 seconds, errors after
// 10 seconds (they matter more, so they stay longer). The timer pauses while
// the mouse or keyboard is on it, and the X closes it at once.
// role="status" / "alert" makes screen readers read it out straight away.
$flash = get_flash();
if ($flash): ?>
    <div class="toast-region">
        <div class="toast toast-<?= e($flash['type']) ?>"
             role="<?= $flash['type'] === 'error' ? 'alert' : 'status' ?>"
             data-autohide="<?= $flash['type'] === 'error' ? 4500 : 2500 ?>">
            <span class="material-symbols-outlined toast-icon" aria-hidden="true"><?= $flash['type'] === 'error' ? 'error' : 'check_circle' ?></span>
            <p class="toast-text"><?= e($flash['message']) ?></p>
            <button type="button" class="toast-close" aria-label="Close message">
                <span class="material-symbols-outlined" aria-hidden="true">close</span>
            </button>
            <span class="toast-timer" aria-hidden="true"></span>
        </div>
    </div>
<?php endif; ?>
