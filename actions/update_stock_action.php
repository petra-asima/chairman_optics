<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/ProductController.php';

require_post('views/admin/stock.php');

require_staff(['Receptionist']);

require_csrf('views/admin/stock.php');

$data = [
    'product_id' => $_POST['product_id'] ?? '',
    'reason'     => $_POST['reason'] ?? '',
    'qty'        => trim($_POST['qty'] ?? ''),
    'direction'  => ($_POST['direction'] ?? 'in') === 'out' ? 'out' : 'in',
    'note'       => trim($_POST['note'] ?? ''),
];

$controller = new ProductController();
$result = $controller->adjustStock($data, (int) $_SESSION['staff_id']);

if (!$result['success']) {
    set_old($data);
} else {
    clear_old();
}

set_flash($result['success'] ? 'success' : 'error', $result['message']);
redirect('views/admin/stock.php');
