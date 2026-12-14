<?php
// One form for adding a product and for editing one.
//   product_form.php        → add a new product
//   product_form.php?id=12  → edit product 12
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/ProductController.php';
require_staff(['Receptionist']);

$controller = new ProductController();

// Edit mode: load the product, or go back if it does not exist
$productId = (int) ($_GET['id'] ?? 0);
$product   = false;
if ($productId > 0) {
    $product = $controller->getProductById($productId);
    if (!$product) {
        set_flash('error', 'That product was not found.');
        redirect('views/admin/product.php');
    }
}
$isEdit = $product !== false;

$categories = $controller->getCategories();
$brands     = $controller->getBrands();
$errors     = get_form_errors();

// Which values to show in the boxes:
//  1. what was just typed, if the form came back with errors
//  2. otherwise the saved product (edit mode)
//  3. otherwise sensible starting values (add mode)
if (isset($_SESSION['old'])) {
    $values = $_SESSION['old'];
} elseif ($isEdit) {
    $values = $product;
} else {
    $values = ['is_active' => '1', 'reorder_level' => '5', 'opening_stock' => '0'];
}

// Small helpers for this page only
$val     = fn(string $key): string => e($values[$key] ?? '');
$checked = fn(string $key): string => (string) ($values[$key] ?? '0') === '1' ? 'checked' : '';

$isService = (string) ($values['is_service'] ?? '0') === '1';

$pageTitle = $isEdit ? 'Edit Product' : 'Add Product';
require __DIR__ . '/../layout/admin_header.php';
require __DIR__ . '/../layout/product_tabs.php';
?>

<p><a href="<?= url('views/admin/product.php') ?>" class="admin-link-small">&larr; Back to all products</a></p>

<nav class="admin-section-links" aria-label="Product form sections">
    <a href="#product-details">Product details</a>
    <a href="#product-stock" class="js-stock-fields" <?= $isService ? 'hidden' : '' ?>>Stock</a>
    <a href="#product-photos">Photos</a>
    <?php if ($isEdit && (int) $product['is_service'] === 0): ?>
        <a href="#frame-details">Frame details</a>
        <a href="#colours">Colours</a>
    <?php endif; ?>
</nav>

<?php if (isset($errors['form'])): ?>
    <div class="alert alert-error" role="alert"><?= e($errors['form']) ?></div>
<?php endif; ?>

<form action="<?= url($isEdit ? 'actions/update_product_action.php' : 'actions/add_product_action.php') ?>"
      method="POST" enctype="multipart/form-data" id="product-form" class="admin-form" novalidate>
    <?= csrf_field() ?>
    <?php if ($isEdit): ?>
        <input type="hidden" name="product_id" value="<?= (int) $product['product_id'] ?>">
    <?php endif; ?>

    <p class="field-hint">Fields marked <span class="required">*</span> are required.</p>

    <!-- ---------- Product details ---------- -->
    <fieldset class="admin-panel" id="product-details">
        <legend>Product details</legend>

        <div class="form-group">
            <label for="product_title">Product name <span class="required">*</span></label>
            <input type="text" id="product_title" name="product_title" value="<?= $val('product_title') ?>"
                   maxlength="200" placeholder="[e.g. brand, model and colour]" required>
            <?= field_error($errors, 'product_title') ?>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="product_cat">Category <span class="required">*</span></label>
                <select id="product_cat" name="product_cat" required>
                    <option value="">-- Select category --</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= (int) $cat['cat_id'] ?>"
                            <?= (int) ($values['product_cat'] ?? 0) === (int) $cat['cat_id'] ? 'selected' : '' ?>>
                            <?= e($cat['cat_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?= field_error($errors, 'product_cat') ?>
            </div>

            <div class="form-group">
                <label for="product_brand">Brand</label>
                <select id="product_brand" name="product_brand">
                    <option value="0">-- No brand --</option>
                    <?php foreach ($brands as $brand): ?>
                        <option value="<?= (int) $brand['brand_id'] ?>"
                            <?= (int) ($values['product_brand'] ?? 0) === (int) $brand['brand_id'] ? 'selected' : '' ?>>
                            <?= e($brand['brand_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <p class="field-hint">Brand missing? <a href="<?= url('views/admin/brand.php') ?>">Add it on the Brands tab</a> first.</p>
                <?= field_error($errors, 'product_brand') ?>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="product_price">Price (GH₵) <span class="required">*</span></label>
                <input type="text" id="product_price" name="product_price" value="<?= $val('product_price') ?>"
                       inputmode="decimal" placeholder="0.00" required>
                <?= field_error($errors, 'product_price') ?>
            </div>

            <div class="form-group">
                <label for="product_colour">Colour</label>
                <input type="text" id="product_colour" name="product_colour" value="<?= $val('product_colour') ?>"
                       maxlength="50" placeholder="e.g. Black">
                <p class="field-hint">Used by the colour filter in the shop. If it comes in several colours, add them under Colours below.</p>
                <?= field_error($errors, 'product_colour') ?>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="product_gender">Made for</label>
                <select id="product_gender" name="product_gender">
                    <option value="">-- Not set --</option>
                    <?php foreach (ProductController::PRODUCT_GENDERS as $gender): ?>
                        <option value="<?= e($gender) ?>" <?= ($values['product_gender'] ?? '') === $gender ? 'selected' : '' ?>>
                            <?= e($gender) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?= field_error($errors, 'product_gender') ?>
            </div>

            <div class="form-group">
                <label for="product_keywords">Search keywords</label>
                <input type="text" id="product_keywords" name="product_keywords" value="<?= $val('product_keywords') ?>"
                       maxlength="255" placeholder="e.g. round, metal, light">
                <p class="field-hint">Separate words with commas. Customers can find the product with these.</p>
                <?= field_error($errors, 'product_keywords') ?>
            </div>
        </div>

        <div class="form-group">
            <label for="product_desc">Description</label>
            <textarea id="product_desc" name="product_desc" rows="4" maxlength="2000"><?= $val('product_desc') ?></textarea>
            <?= field_error($errors, 'product_desc') ?>
        </div>

        <div class="check-list">
            <label class="check-label">
                <input type="checkbox" name="is_active" value="1" <?= $checked('is_active') ?>>
                Show in the shop
            </label>
            <label class="check-label">
                <input type="checkbox" name="is_service" id="is_service" value="1" <?= $checked('is_service') ?>>
                This is a service (for example an eye exam fee), so it has no stock
            </label>
            <label class="check-label js-stock-fields" <?= $isService ? 'hidden' : '' ?>>
                <input type="checkbox" name="needs_lenses" value="1" <?= $checked('needs_lenses') ?>>
                This frame can take prescription lenses
            </label>
        </div>
    </fieldset>

    <!-- ---------- Stock (hidden for services) ---------- -->
    <fieldset class="admin-panel js-stock-fields" id="product-stock" <?= $isService ? 'hidden' : '' ?>>
        <legend>Stock</legend>

        <div class="form-row">
            <?php if ($isEdit): ?>
                <div class="form-group">
                    <span class="label-text">Current stock</span>
                    <p class="stock-now"><?= (int) $product['product_stock'] ?></p>
                    <p class="field-hint">
                        To change stock, use the <a href="<?= url('views/admin/stock.php?product_id=' . (int) $product['product_id']) ?>">Stock tab</a>,
                        so every change is recorded with a reason.
                    </p>
                </div>
            <?php else: ?>
                <div class="form-group">
                    <label for="opening_stock">Opening stock</label>
                    <input type="number" id="opening_stock" name="opening_stock" value="<?= $val('opening_stock') ?>"
                           min="0" step="1">
                    <p class="field-hint">How many you have now. Saved in the stock history as a restock.</p>
                    <?= field_error($errors, 'opening_stock') ?>
                </div>
            <?php endif; ?>

            <div class="form-group">
                <label for="reorder_level">Reorder level</label>
                <input type="number" id="reorder_level" name="reorder_level" value="<?= $val('reorder_level') ?>"
                       min="0" step="1">
                <p class="field-hint">A low-stock alert shows when stock falls to this number or below.</p>
                <?= field_error($errors, 'reorder_level') ?>
            </div>
        </div>
    </fieldset>

    <!-- ---------- Image ---------- -->
    <fieldset class="admin-panel" id="product-photos">
        <legend>Product image</legend>

        <div class="image-field">
            <?php $currentImage = $isEdit ? $product['product_image'] : null; ?>
            <img id="image-preview" class="image-preview"
                 src="<?= $currentImage ? url($currentImage) : '' ?>"
                 alt="Product image preview" <?= $currentImage ? '' : 'hidden' ?>>

            <div class="form-group">
                <label for="product_image"><?= $currentImage ? 'Replace image' : 'Choose image' ?></label>
                <input type="file" id="product_image" name="product_image" accept="image/jpeg,image/png,image/webp">
                <p class="field-hint">JPG, PNG or WEBP, up to 2 MB. A square photo on a white background looks best.</p>
                <?= field_error($errors, 'product_image') ?>
            </div>
        </div>

        <?php $framePhotos = ProductController::framePhotoNames(); ?>
        <?php if ($framePhotos): ?>
            <details class="frame-photo-library" <?= !empty($values['library_image']) ? 'open' : '' ?>>
                <summary>Choose from uploaded frame photos</summary>
                <div class="image-field">
                    <div class="form-group">
                        <label for="library_image">Frame photo</label>
                        <select id="library_image" name="library_image">
                            <option value="">No library photo selected</option>
                            <?php foreach ($framePhotos as $photo): ?>
                                <option value="<?= e($photo) ?>" data-preview="<?= url('images/products/lens/' . $photo) ?>"
                                    <?= ($values['library_image'] ?? '') === $photo ? 'selected' : '' ?>>Frame <?= e(substr($photo, 6, 2)) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <p class="field-hint">Select the photo that matches this product to use it as the main shop image.</p>
                    </div>
                    <img id="library-image-preview" class="image-preview" alt="Selected frame photo" hidden>
                </div>
            </details>
        <?php endif; ?>

        <!-- Extra photos: shown as a gallery on the product page -->
        <?php
        require_once __DIR__ . '/../../controllers/ShopFeatureController.php';
        $extraImages = $isEdit ? (new ShopFeatureController())->getProductImages((int) $product['product_id']) : [];
        ?>
        <div class="form-group extra-photos">
            <label for="extra_images">More photos (optional)</label>
            <?php if (!empty($extraImages)): ?>
                <ul class="extra-photo-list">
                    <?php foreach ($extraImages as $img): ?>
                        <li>
                            <img src="<?= url($img['image_path']) ?>" alt="Extra photo">
                            <label class="check-label">
                                <input type="checkbox" name="remove_images[]" value="<?= (int) $img['image_id'] ?>"> Remove
                            </label>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
            <input type="file" id="extra_images" name="extra_images[]" accept="image/jpeg,image/png,image/webp" multiple>
            <p class="field-hint">Other angles, e.g. the side and the inside of the frame. Up to <?= ShopFeatureController::EXTRA_PHOTOS ?> photos, 2 MB each.</p>
        </div>
    </fieldset>

    <div class="admin-form-buttons">
        <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Save Changes' : 'Add Product' ?></button>
        <a href="<?= url('views/admin/product.php') ?>" class="btn btn-outline">Cancel</a>
    </div>
</form>

<!-- ---------- Frame details: the "Specifications & Size" tab on the product page ---------- -->
<?php if ($isEdit && (int) $product['is_service'] === 0): ?>
<section class="admin-panel" id="frame-details" aria-labelledby="frame-details-heading">
    <h2 id="frame-details-heading">Frame details</h2>
    <p class="field-hint">
        Shown in the "Specifications &amp; Size" tab on the product page. Everything is optional: leave a box
        empty if you do not know it. The measurements are printed inside the frame's arm, e.g. 52&#9633;18-140
        means a 52 mm lens, an 18 mm bridge and a 140 mm arm (temple).
    </p>
    <form action="<?= url('actions/save_product_specs_action.php') ?>" method="POST" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="product_id" value="<?= (int) $product['product_id'] ?>">

        <div class="form-row spec-admin-row">
            <?php
            $specLists = [
                'frame_size'     => ['Frame size', ProductController::FRAME_SIZES],
                'frame_shape'    => ['Frame shape', ProductController::FRAME_SHAPES],
                'frame_material' => ['Material', ProductController::FRAME_MATERIALS],
            ];
            ?>
            <?php foreach ($specLists as $key => [$label, $options]): ?>
                <div class="form-group">
                    <label for="<?= $key ?>"><?= $label ?></label>
                    <select id="<?= $key ?>" name="<?= $key ?>">
                        <option value="">Not set</option>
                        <?php foreach ($options as $option): ?>
                            <option value="<?= e($option) ?>" <?= ($product[$key] ?? '') === $option ? 'selected' : '' ?>><?= e($option) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="form-row spec-admin-row">
            <?php foreach (ProductController::FRAME_MEASUREMENTS as $key => $rule): ?>
                <div class="form-group">
                    <label for="<?= $key ?>"><?= e($rule['label']) ?> (mm)</label>
                    <input type="number" id="<?= $key ?>" name="<?= $key ?>" inputmode="numeric"
                           min="<?= $rule['min'] ?>" max="<?= $rule['max'] ?>" step="1"
                           value="<?= ($product[$key] ?? null) !== null ? (int) $product[$key] : '' ?>">
                    <p class="field-hint">Usually <?= e($rule['range']) ?></p>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="form-row spec-admin-row">
            <?php foreach (['spring_hinges' => 'Spring hinges', 'polarized' => 'Polarized lenses'] as $key => $label): ?>
                <?php $current = ($product[$key] ?? null) === null ? '' : (string) (int) $product[$key]; ?>
                <div class="form-group">
                    <label for="<?= $key ?>"><?= $label ?></label>
                    <select id="<?= $key ?>" name="<?= $key ?>">
                        <option value="" <?= $current === '' ? 'selected' : '' ?>>Not set</option>
                        <option value="1" <?= $current === '1' ? 'selected' : '' ?>>Yes</option>
                        <option value="0" <?= $current === '0' ? 'selected' : '' ?>>No</option>
                    </select>
                </div>
            <?php endforeach; ?>
        </div>

        <button type="submit" class="btn btn-primary btn-small">Save Frame Details</button>
    </form>
</section>
<?php endif; ?>

<!-- ---------- Colours: the colours customers can pick on the product page ---------- -->
<section class="admin-panel" id="colours" aria-labelledby="colours-heading">
    <h2 id="colours-heading">Colours</h2>
    <?php if (!$isEdit): ?>
        <p class="muted">Add the product first. Then you can add the colours it comes in here.</p>
    <?php else: ?>
        <?php $colours = $controller->getColours((int) $product['product_id']); ?>
        <p class="field-hint">
            Customers pick one of these colours on the product page. Untick "In stock" to show a colour as sold out.
            A photo in that colour is optional: without one, the main product photo is shown.
            Stock is still counted for the product as a whole.
        </p>

        <?php if (!empty($colours)): ?>
            <div class="table-wrap">
                <table class="admin-table colour-admin-table">
                    <thead>
                        <tr>
                            <th scope="col">Swatch</th>
                            <th scope="col">Colour name</th>
                            <th scope="col">Photo</th>
                            <th scope="col">In stock</th>
                            <th scope="col"><span class="visually-hidden">Save or delete</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($colours as $colour): ?>
                            <?php $formId = 'colour-' . (int) $colour['colour_id']; ?>
                            <tr>
                                <!-- Each row is its own form. The inputs use form="..." to join
                                     the form in the last cell, because a <form> cannot wrap a table row. -->
                                <td>
                                    <label for="<?= $formId ?>-hex" class="visually-hidden">Swatch colour for <?= e($colour['colour_name']) ?></label>
                                    <input type="color" id="<?= $formId ?>-hex" name="colour_hex" form="<?= $formId ?>"
                                           value="<?= e(strtolower($colour['colour_hex'])) ?>" class="colour-input">
                                </td>
                                <td>
                                    <label for="<?= $formId ?>-name" class="visually-hidden">Colour name</label>
                                    <input type="text" id="<?= $formId ?>-name" name="colour_name" form="<?= $formId ?>"
                                           value="<?= e($colour['colour_name']) ?>" maxlength="50" required>
                                </td>
                                <td>
                                    <div class="colour-admin-photo">
                                        <?php if ($colour['image_path']): ?>
                                            <img src="<?= url($colour['image_path']) ?>" alt="Photo of the <?= e($colour['colour_name']) ?> colour">
                                        <?php endif; ?>
                                        <div>
                                            <label for="<?= $formId ?>-image" class="visually-hidden"><?= $colour['image_path'] ? 'Replace photo' : 'Add photo' ?></label>
                                            <input type="file" id="<?= $formId ?>-image" name="colour_image" form="<?= $formId ?>"
                                                   accept="image/jpeg,image/png,image/webp">
                                            <?php if ($colour['image_path']): ?>
                                                <label class="check-label">
                                                    <input type="checkbox" name="remove_image" value="1" form="<?= $formId ?>"> Remove photo
                                                </label>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <label class="check-label">
                                        <input type="checkbox" name="in_stock" value="1" form="<?= $formId ?>"
                                               <?= (int) $colour['in_stock'] === 1 ? 'checked' : '' ?>>
                                        <span class="visually-hidden"><?= e($colour['colour_name']) ?> in stock</span>
                                    </label>
                                </td>
                                <td class="colour-admin-buttons">
                                    <form action="<?= url('actions/save_product_colour_action.php') ?>" method="POST"
                                          enctype="multipart/form-data" id="<?= $formId ?>">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="product_id" value="<?= (int) $product['product_id'] ?>">
                                        <input type="hidden" name="colour_id" value="<?= (int) $colour['colour_id'] ?>">
                                        <button type="submit" class="btn btn-outline btn-small">Save</button>
                                    </form>
                                    <form action="<?= url('actions/delete_product_colour_action.php') ?>" method="POST"
                                          data-confirm="Delete the colour <?= e($colour['colour_name']) ?>? Past orders keep the name.">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="product_id" value="<?= (int) $product['product_id'] ?>">
                                        <input type="hidden" name="colour_id" value="<?= (int) $colour['colour_id'] ?>">
                                        <button type="submit" class="btn btn-danger btn-small">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <h3 class="colour-admin-subhead">Add a colour</h3>
        <form action="<?= url('actions/save_product_colour_action.php') ?>" method="POST"
              enctype="multipart/form-data" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="product_id" value="<?= (int) $product['product_id'] ?>">
            <input type="hidden" name="colour_id" value="0">
            <div class="form-row">
                <div class="form-group">
                    <label for="new_colour_name">Colour name <span class="required">*</span></label>
                    <input type="text" id="new_colour_name" name="colour_name" maxlength="50" placeholder="e.g. Tortoise brown" required
                           value="<?= empty($colours) ? e((string) $product['product_colour']) : '' ?>">
                </div>
                <div class="form-group">
                    <label for="new_colour_hex">Swatch colour <span class="required">*</span></label>
                    <input type="color" id="new_colour_hex" name="colour_hex" class="colour-input"
                           value="<?= e(strtolower(empty($colours) && $product['product_colour'] ? ProductColourClass::guessHex($product['product_colour']) : '#1b1b1b')) ?>">
                    <p class="field-hint">The dot customers see. Pick the closest colour.</p>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="new_colour_image">Photo in this colour (optional)</label>
                    <input type="file" id="new_colour_image" name="colour_image" accept="image/jpeg,image/png,image/webp">
                    <p class="field-hint">JPG, PNG or WEBP, up to 2 MB.</p>
                </div>
                <div class="form-group">
                    <span class="label-text">Stock</span>
                    <label class="check-label">
                        <input type="checkbox" name="in_stock" value="1" checked> In stock
                    </label>
                </div>
            </div>
            <button type="submit" class="btn btn-primary btn-small">
                <span class="material-symbols-outlined" aria-hidden="true">add</span> Add Colour
            </button>
        </form>
    <?php endif; ?>
</section>

<?php
clear_old();
require __DIR__ . '/../layout/admin_footer.php';
?>
