<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/ProductController.php';

require_post('views/admin/product.php');

require_staff(['Receptionist']);

if (empty($_POST) && ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    set_flash('error', 'The image is too large to upload. Please use one under 2 MB.');
    redirect('views/admin/product.php');
}

require_csrf('views/admin/product.php');

$productId = (int) ($_POST['product_id'] ?? 0);
$formPage  = 'views/admin/product_form.php?id=' . $productId;

$data = [
    'product_cat'      => $_POST['product_cat'] ?? '',
    'product_brand'    => $_POST['product_brand'] ?? '',
    'product_title'    => trim($_POST['product_title'] ?? ''),
    'product_price'    => trim($_POST['product_price'] ?? ''),
    'product_desc'     => trim($_POST['product_desc'] ?? ''),
    'product_keywords' => trim($_POST['product_keywords'] ?? ''),
    'product_colour'   => trim($_POST['product_colour'] ?? ''),
    'product_gender'   => $_POST['product_gender'] ?? '',
    'library_image'    => is_string($_POST['library_image'] ?? null) ? $_POST['library_image'] : '',
    'reorder_level'    => trim($_POST['reorder_level'] ?? ''),
    'is_service'       => isset($_POST['is_service']) ? '1' : '0',
    'needs_lenses'     => isset($_POST['needs_lenses']) ? '1' : '0',
    'is_active'        => isset($_POST['is_active']) ? '1' : '0',
];

$controller = new ProductController();
$result = $controller->updateProduct($productId, $data, $_FILES['product_image'] ?? [],
                                     (int) $_SESSION['staff_id']);

if (!$result['success']) {
    $_SESSION['form_errors'] = $result['errors'];
    set_old($data);
    redirect($formPage);
}

if ($result['success']) {
    require_once __DIR__ . '/../controllers/ShopFeatureController.php';
    require_once __DIR__ . '/../controllers/ExamController.php';
    $photoError = (new ShopFeatureController())->updateExtraPhotos(
        $productId,
        ExamController::listUploads($_FILES['extra_images'] ?? []),
        array_map('intval', (array) ($_POST['remove_images'] ?? [])),
        $controller
    );
    if ($photoError !== '') {
        set_flash('error', 'The product was saved, but: ' . $photoError);
        redirect('views/admin/product_form.php?id=' . $productId);
    }
}

clear_old();
set_flash('success', $result['message']);
redirect('views/admin/product.php');
