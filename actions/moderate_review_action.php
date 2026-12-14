<?php
// "Approve" or "Hide" on the Reviews page (staff).
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/ShopFeatureController.php';

require_post('views/admin/reviews.php');
require_staff(['Receptionist']);
require_csrf('views/admin/reviews.php');

$result = (new ShopFeatureController())->moderateReview(
    (int) ($_POST['review_id'] ?? 0), (string) ($_POST['new_status'] ?? ''), (int) $_SESSION['staff_id']
);
set_flash($result['success'] ? 'success' : 'error', $result['message']);
redirect('views/admin/reviews.php?status=' . rawurlencode((string) ($_POST['from'] ?? 'Pending')));
