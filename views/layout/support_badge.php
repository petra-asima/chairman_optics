<?php
if (!empty($supportList)): ?>
    <div class="support-note" role="note">
        <span class="material-symbols-outlined" aria-hidden="true">accessible</span>
        <div>
            <strong>Support needed:</strong>
            <?= e(implode(' · ', $supportList)) ?>
        </div>
    </div>
<?php endif;
