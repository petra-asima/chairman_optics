<?php
// Put the saved display choices on the page BEFORE it is drawn, so a person
// who chose large text never sees the small text flash first.
// (The full code that changes the choices is in js/ui.js.)
?>
<script nonce="<?= e(csp_nonce()) ?>">
(function () {
    try {
        var d = JSON.parse(localStorage.getItem('co_display') || '{}');
        var c = document.documentElement.classList;
        if (d.size === 1) { c.add('text-lg'); }
        if (d.size === 2) { c.add('text-xl'); }
        if (d.contrast) { c.add('high-contrast'); }
        if (d.reading) { c.add('easy-read'); }
    } catch (e) { /* storage blocked: use the normal display */ }
})();
</script>
