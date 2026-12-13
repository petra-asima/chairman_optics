<?php
// The "Display options" button and panel (accessibility), on every page.
// Text size, high contrast and easier reading. js/ui.js applies the
// choices and remembers them on this device; nothing is sent to the server.
// Where it sits ($displayStyle):
//   'strip'    - a labelled button in the slim strip above the customer header
//   'icon'     - a round icon button in the staff top bar (the default)
//   'floating' - a round button in the corner (login pages, which have no header)
$displayStyle = $displayStyle ?? 'icon';
?>
<div class="display-options is-<?= e($displayStyle) ?>">
    <button type="button" class="display-toggle" aria-expanded="false" aria-controls="display-panel">
        <span class="material-symbols-outlined" aria-hidden="true">settings_accessibility</span>
        <span class="<?= $displayStyle === 'strip' ? 'display-toggle-label' : 'visually-hidden' ?>">Display options</span>
    </button>
    <div class="display-panel" id="display-panel" role="region" aria-labelledby="display-title" hidden>
        <h2 id="display-title">Display options</h2>
        <fieldset>
            <legend>Text size</legend>
            <div class="display-sizes">
                <label><input type="radio" name="display_size" value="0"> <span class="size-0">A</span><span class="visually-hidden"> Normal</span></label>
                <label><input type="radio" name="display_size" value="1"> <span class="size-1">A</span><span class="visually-hidden"> Large</span></label>
                <label><input type="radio" name="display_size" value="2"> <span class="size-2">A</span><span class="visually-hidden"> Larger</span></label>
            </div>
        </fieldset>
        <label class="check-label"><input type="checkbox" name="display_contrast"> High contrast</label>
        <label class="check-label"><input type="checkbox" name="display_reading"> Easier reading (more spacing)</label>
        <div class="display-actions">
            <button type="button" class="btn btn-outline-site btn-small-site js-display-reset">Reset</button>
            <button type="button" class="btn btn-primary btn-small-site js-display-close">Done</button>
        </div>
        <a href="<?= url('views/accessibility.php') ?>" class="display-more-link">
            <span class="material-symbols-outlined" aria-hidden="true">accessibility_new</span>
            <span>
                <strong>Accessibility</strong>
                <small>How we make this site easy for everyone to use</small>
            </span>
            <span class="material-symbols-outlined" aria-hidden="true">chevron_right</span>
        </a>
    </div>
</div>
