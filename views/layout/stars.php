<?php
$starValue = (float) ($starValue ?? 0);
$starCount = (int) ($starCount ?? 0);
$filled    = (int) round($starValue);
?>
<span class="stars" role="img" aria-label="Rated <?= e($starValue) ?> out of 5 from <?= $starCount ?> review<?= $starCount === 1 ? '' : 's' ?>">
    <span class="stars-icons" aria-hidden="true"><?= str_repeat('★', $filled) ?><span class="stars-empty"><?= str_repeat('★', 5 - $filled) ?></span></span>
    <span class="stars-text" aria-hidden="true"><?= e(number_format($starValue, 1)) ?> (<?= $starCount ?>)</span>
</span>
