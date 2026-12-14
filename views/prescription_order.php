<?php
// Order prescription glasses online.
//   prescription_order.php       → how it works, and the frames that can take lenses
//   prescription_order.php?id=N  → the form for frame N: lens type, coating, prescription
// The pair then goes into the cart and is paid for at the normal checkout.
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/PrescriptionController.php';
require_once __DIR__ . '/../controllers/CartController.php';

$controller = new PrescriptionController();
$frame      = false;

if (isset($_GET['id'])) {
    $frame = $controller->getLensFrame((int) $_GET['id']);
    if (!$frame) {
        set_flash('error', 'Sorry, that frame cannot be ordered with lenses right now. Please choose another.');
        redirect('views/prescription_order.php');
    }

    // Prescriptions are medical records, so the form needs an account.
    // After logging in, the customer comes straight back here.
    if (!is_logged_in()) {
        $_SESSION['after_login'] = 'views/prescription_order.php?id=' . (int) $frame['product_id']
                                 . (isset($_GET['colour']) ? '&colour=' . (int) $_GET['colour'] : '');
        set_flash('error', 'Please log in or create an account to order prescription glasses. We keep your prescription safely in your account.');
        redirect('views/login.php');
    }
}

$pageTitle = $frame ? 'Lenses for ' . $frame['product_title'] : 'Order with Prescription';
require __DIR__ . '/layout/header.php';
?>

<section class="shop-banner">
    <div class="container">
        <h1><?= $frame ? 'Choose your lenses' : 'Order Glasses with Your Prescription' ?></h1>
        <?php if ($frame): ?><p><?= e($frame['product_title']) ?></p><?php endif; ?>
    </div>
</section>

<?php if (!$frame): ?>
    <?php $frames = $controller->getLensFrames(); ?>
    <div class="container rx-page">
        <!-- ---------- How it works ---------- -->
        <ol class="rx-steps">
            <li>
                <span class="material-symbols-outlined" aria-hidden="true">eyeglasses</span>
                <strong>1. Pick a frame</strong>
            </li>
            <li>
                <span class="material-symbols-outlined" aria-hidden="true">tune</span>
                <strong>2. Choose your lenses</strong>
            </li>
            <li>
                <span class="material-symbols-outlined" aria-hidden="true">upload_file</span>
                <strong>3. Add your prescription</strong>
            </li>
            <li>
                <span class="material-symbols-outlined" aria-hidden="true">verified</span>
                <strong>4. We check and make them</strong>
            </li>
        </ol>

        <p class="rx-no-prescription">
            No prescription, or is it more than <?= e(PrescriptionController::validPeriodText()) ?> old?
            <a href="<?= url('views/book_appointment.php') ?>">Book an eye exam</a> first.
        </p>

        <?php if (empty($frames)): ?>
            <div class="shop-empty">
                <span class="material-symbols-outlined" aria-hidden="true">eyeglasses</span>
                <h2>No frames available right now</h2>
                <p>Please visit us at <?= e(SITE_ADDRESS) ?> or call <?= e(SITE_PHONE) ?>.</p>
            </div>
        <?php else: ?>
            <h2 class="rx-heading">Frames that take prescription lenses</h2>
            <ul class="product-grid">
                <?php foreach ($frames as $item): ?>
                    <li class="product-card">
                        <a href="<?= url('views/prescription_order.php?id=' . (int) $item['product_id']) ?>" class="product-card-link">
                            <div class="product-card-image">
                                <?php if ($item['product_image']): ?>
                                    <img src="<?= url($item['product_image']) ?>" alt="" loading="lazy">
                                <?php else: ?>
                                    <span class="material-symbols-outlined product-no-image" aria-hidden="true">eyeglasses</span>
                                <?php endif; ?>
                            </div>
                            <div class="product-card-body">
                                <p class="product-card-brand"><?= e($item['brand_name'] ?? $item['cat_name']) ?></p>
                                <h3 class="product-card-title"><?= e($item['product_title']) ?></h3>
                                <p class="product-card-price">Frame <?= money($item['product_price']) ?></p>
                                <p class="product-card-note">
                                    <span class="material-symbols-outlined" aria-hidden="true">arrow_forward</span>
                                    Choose lenses
                                </p>
                            </div>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>

<?php else: ?>
    <?php
    $choices       = $controller->getLensChoices();
    $prescriptions = $controller->getCustomerPrescriptions((int) $_SESSION['customer_id']);
    $errors        = get_form_errors();
    $old           = $_SESSION['old'] ?? [];

    // What was chosen before (after an error), or sensible starting choices
    $chosenType    = (string) ($old['lens_type_id'] ?? '');
    $chosenCoating = (string) ($old['lens_coating_id'] ?? '0');
    $chosenRx      = (string) ($old['saved_rx_id'] ?? '');
    $rxChoice      = $old['rx_choice'] ?? (empty($prescriptions) ? 'upload' : 'saved');

    // The frame colour: picked before (after an error), or in the link from
    // the product page (?colour=N), or the first colour in stock
    $inStockColours = array_values(array_filter($frame['colours'], fn($c) => (int) $c['in_stock'] === 1));
    $chosenColour   = $inStockColours[0] ?? null;
    $wantedColour   = (int) ($old['colour_id'] ?? $_GET['colour'] ?? 0);
    foreach ($inStockColours as $c) {
        if ((int) $c['colour_id'] === $wantedColour) {
            $chosenColour = $c;
        }
    }
    $framePhoto = ($chosenColour['image_path'] ?? null) ?: $frame['product_image'];
    ?>
    <div class="container cart-page">
        <p><a href="<?= url('views/prescription_order.php') ?>" class="cart-continue rx-back">&larr; Choose a different frame</a></p>

        <?php if (isset($errors['form'])): ?>
            <div class="alert alert-error" role="alert"><?= e($errors['form']) ?></div>
        <?php endif; ?>

        <form action="<?= url('actions/add_prescription_order_action.php') ?>" method="POST"
              enctype="multipart/form-data" class="cart-layout" id="rx-form" novalidate
              data-frame-price="<?= e($frame['product_price']) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="product_id" value="<?= (int) $frame['product_id'] ?>">

            <div>
                <!-- ---------- 1. Lens type ---------- -->
                <fieldset class="checkout-box">
                    <legend>1. Lens type</legend>
                    <?php if (empty($choices['lens_types'])): ?>
                        <p>Lenses cannot be ordered online right now. Please call us on <?= e(SITE_PHONE) ?>.</p>
                    <?php endif; ?>
                    <?php foreach ($choices['lens_types'] as $lens): ?>
                        <label class="choice-card">
                            <input type="radio" name="lens_type_id" value="<?= (int) $lens['lens_id'] ?>"
                                   data-price="<?= e($lens['lens_price']) ?>" data-name="<?= e($lens['lens_name']) ?>"
                                   <?= $chosenType === (string) $lens['lens_id'] ? 'checked' : '' ?> required>
                            <span>
                                <strong><?= e($lens['lens_name']) ?>
                                    <span class="rx-price"><?= (float) $lens['lens_price'] > 0 ? '+' . money($lens['lens_price']) : 'Included' ?></span>
                                </strong>
                                <?php if ($lens['lens_desc']): ?><small><?= e($lens['lens_desc']) ?></small><?php endif; ?>
                            </span>
                        </label>
                    <?php endforeach; ?>
                    <?= field_error($errors, 'lens_type_id') ?>
                    <p class="field-hint">Not sure which one? Call us on <?= e(SITE_PHONE) ?>.</p>
                </fieldset>

                <!-- ---------- 2. Coating ---------- -->
                <?php if (!empty($choices['coatings'])): ?>
                    <fieldset class="checkout-box">
                        <legend>2. Coating (optional)</legend>
                        <label class="choice-card">
                            <input type="radio" name="lens_coating_id" value="0" data-price="0" data-name=""
                                   <?= $chosenCoating === '0' ? 'checked' : '' ?>>
                            <span><strong>No coating</strong></span>
                        </label>
                        <?php foreach ($choices['coatings'] as $coat): ?>
                            <label class="choice-card">
                                <input type="radio" name="lens_coating_id" value="<?= (int) $coat['lens_id'] ?>"
                                       data-price="<?= e($coat['lens_price']) ?>" data-name="<?= e($coat['lens_name']) ?>"
                                       <?= $chosenCoating === (string) $coat['lens_id'] ? 'checked' : '' ?>>
                                <span>
                                    <strong><?= e($coat['lens_name']) ?>
                                        <span class="rx-price"><?= (float) $coat['lens_price'] > 0 ? '+' . money($coat['lens_price']) : 'Included' ?></span>
                                    </strong>
                                    <?php if ($coat['lens_desc']): ?><small><?= e($coat['lens_desc']) ?></small><?php endif; ?>
                                </span>
                            </label>
                        <?php endforeach; ?>
                        <?= field_error($errors, 'lens_coating_id') ?>
                    </fieldset>
                <?php endif; ?>

                <!-- ---------- 3. Prescription ---------- -->
                <fieldset class="checkout-box">
                    <legend><?= empty($choices['coatings']) ? '2' : '3' ?>. Your prescription</legend>

                    <?php if (!empty($prescriptions)): ?>
                        <label class="choice-card">
                            <input type="radio" name="rx_choice" value="saved" class="js-rx-choice" <?= $rxChoice === 'saved' ? 'checked' : '' ?>>
                            <span>
                                <strong>Use a prescription you already have with us</strong>
                            </span>
                        </label>
                        <div class="form-group rx-option js-rx-saved">
                            <label for="saved_rx_id">Prescription</label>
                            <select id="saved_rx_id" name="saved_rx_id">
                                <?php foreach ($prescriptions as $rx): ?>
                                    <option value="<?= (int) $rx['prescription_id'] ?>" <?= $chosenRx === (string) $rx['prescription_id'] ? 'selected' : '' ?>>
                                        <?= e(PrescriptionController::describe($rx)) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?= field_error($errors, 'saved_rx_id') ?>
                        </div>
                    <?php endif; ?>

                    <label class="choice-card">
                        <input type="radio" name="rx_choice" value="upload" class="js-rx-choice" <?= $rxChoice === 'upload' ? 'checked' : '' ?>>
                        <span>
                            <strong>Upload my prescription</strong>
                            <small>A clear photo or PDF of a prescription from the last <?= e(PrescriptionController::validPeriodText()) ?>.</small>
                        </span>
                    </label>
                    <div class="rx-option js-rx-upload">
                        <div class="form-group">
                            <label for="prescription_file">Photo or PDF (JPG, PNG or PDF, up to <?= PrescriptionController::MAX_FILE_MB ?> MB)</label>
                            <input type="file" id="prescription_file" name="prescription_file"
                                   accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf">
                            <?= field_error($errors, 'prescription_file') ?>
                            <p class="field-hint">Show every number, the date and the clinic's name.</p>
                        </div>
                        <div class="form-group">
                            <label for="rx_notes">Anything we should know? (optional)</label>
                            <input type="text" id="rx_notes" name="rx_notes" maxlength="255" value="<?= e($old['rx_notes'] ?? '') ?>"
                                   placeholder="For example, where and when you had the eye test">
                            <?= field_error($errors, 'rx_notes') ?>
                        </div>
                    </div>
                    <?= field_error($errors, 'rx_choice') ?>

                    <p class="field-hint">
                        No recent prescription? <a href="<?= url('views/book_appointment.php') ?>">Book an eye exam</a>.
                    </p>
                </fieldset>
            </div>

            <!-- ---------- Summary ---------- -->
            <aside class="cart-summary" aria-labelledby="summary-heading">
                <div class="rx-frame">
                    <?php if ($framePhoto): ?>
                        <img src="<?= url($framePhoto) ?>" alt="" class="js-rx-frame-photo"
                             data-default-src="<?= $frame['product_image'] ? e(url($frame['product_image'])) : '' ?>">
                    <?php else: ?>
                        <span class="material-symbols-outlined product-no-image" aria-hidden="true">eyeglasses</span>
                    <?php endif; ?>
                </div>
                <h2 id="summary-heading"><?= e($frame['product_title']) ?></h2>
                <?php if (!empty($frame['colours'])): ?>
                    <?php
                    $pickerColours  = $frame['colours'];
                    $pickerChosenId = (int) $chosenColour['colour_id'];
                    $pickerImage    = '.js-rx-frame-photo';
                    $pickerTitle    = '';
                    require __DIR__ . '/layout/colour_picker.php';
                    ?>
                    <?= field_error($errors, 'colour_id') ?>
                <?php elseif ($frame['product_colour']): ?>
                    <p class="cart-item-meta"><?= e($frame['product_colour']) ?></p>
                <?php endif; ?>

                <dl class="cart-totals">
                    <dt>Frame</dt>
                    <dd><?= money($frame['product_price']) ?></dd>
                    <dt>Lenses <span class="js-lens-name muted"></span></dt>
                    <dd class="js-lens-price">Choose above</dd>
                    <dt class="cart-total-label">Price for the pair</dt>
                    <dd class="cart-total-value js-total" aria-live="polite"><?= money($frame['product_price']) ?></dd>
                </dl>

                <button type="submit" class="btn btn-primary btn-block" <?= empty($choices['lens_types']) ? 'disabled' : '' ?>>
                    <span class="material-symbols-outlined" aria-hidden="true">add_shopping_cart</span>
                    Add to Cart
                </button>
                <p class="field-hint checkout-secure">
                    You pay at checkout.<?= setting('glasses_turnaround') !== '' ? ' Glasses are usually ready in ' . e(setting('glasses_turnaround')) . '.' : '' ?>
                </p>
            </aside>
        </form>
    </div>
    <script src="<?= url('js/prescription.js') ?>"></script>
<?php endif; ?>

<?php
clear_old();
require __DIR__ . '/layout/footer.php';
?>
