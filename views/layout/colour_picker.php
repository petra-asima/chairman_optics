<?php
// The colour picker: one round swatch per colour, inside a form.
// Used on the product page and on the prescription lenses page.
// Set before including this file:
//   $pickerColours  - the product's colours (ProductColourClass::getColours)
//   $pickerChosenId - the colour_id to start on (an in-stock colour)
//   $pickerImage    - CSS selector of the photo to change to the colour's photo ('' for none)
//   $pickerTitle    - the product's name, for the photo's alt text
// Sends colour_id with the form. Sold-out colours are shown crossed out
// and cannot be picked. js/ui.js changes the photo and the colour name.
$pickerChosen = null;
foreach ($pickerColours as $c) {
    if ((int) $c['colour_id'] === (int) $pickerChosenId) {
        $pickerChosen = $c;
    }
}
?>
<fieldset class="colour-picker js-colour-picker"
          data-image-target="<?= e($pickerImage ?? '') ?>" data-title="<?= e($pickerTitle ?? '') ?>">
    <legend>
        Colour: <strong class="js-colour-name"><?= $pickerChosen ? e($pickerChosen['colour_name']) : 'please choose' ?></strong>
    </legend>
    <div class="colour-options">
        <?php foreach ($pickerColours as $c): ?>
            <?php $soldOut = (int) $c['in_stock'] !== 1; ?>
            <label class="colour-option <?= $soldOut ? 'is-sold-out' : '' ?>"
                   title="<?= e($c['colour_name']) ?><?= $soldOut ? ' (sold out)' : '' ?>">
                <input type="radio" name="colour_id" value="<?= (int) $c['colour_id'] ?>" class="colour-radio"
                       data-name="<?= e($c['colour_name']) ?>"
                       data-image="<?= $c['image_path'] ? e(url($c['image_path'])) : '' ?>"
                       <?= $pickerChosen && (int) $c['colour_id'] === (int) $pickerChosen['colour_id'] ? 'checked' : '' ?>
                       <?= $soldOut ? 'disabled' : '' ?> required>
                <span class="colour-dot colour-dot-large" style="--swatch: <?= e($c['colour_hex']) ?>" aria-hidden="true"></span>
                <span class="visually-hidden"><?= e($c['colour_name']) ?><?= $soldOut ? ' (sold out)' : '' ?></span>
            </label>
        <?php endforeach; ?>
    </div>
</fieldset>
