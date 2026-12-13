<?php
// A "Listen" button that reads part of the page aloud with the voice built
// into the visitor's phone or computer (the browser's speech feature, free).
// Set $listenTarget (a CSS selector, e.g. '#article-text') first.
// It stays hidden in browsers that cannot speak (js/ui.js shows it).
?>
<button type="button" class="btn btn-outline-site btn-small-site listen-button js-listen" data-listen="<?= e($listenTarget) ?>" hidden>
    <span class="material-symbols-outlined" aria-hidden="true">volume_up</span>
    <span class="listen-label">Listen</span>
</button>
