<?php
// Shows the support a patient needs at their visit, so staff can prepare.
// Set $supportList (a list of needs, e.g. from AppointmentController::combinedSupport()) first.
// An icon and a heading say what it is; colour is never the only clue.
if (!empty($supportList)): ?>
    <div class="support-note" role="note">
        <span class="material-symbols-outlined" aria-hidden="true">accessible</span>
        <div>
            <strong>Support needed:</strong>
            <?= e(implode(' · ', $supportList)) ?>
        </div>
    </div>
<?php endif;
