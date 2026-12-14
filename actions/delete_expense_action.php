<?php
// Handles the "Delete" button on views/admin/expenses.php.
// The deleted expense's details are kept in the audit trail.
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/AccountingController.php';

require_post('views/admin/expenses.php');

require_staff(['Accountant']);

require_csrf('views/admin/expenses.php');

$controller = new AccountingController();
$result = $controller->deleteExpense((int) ($_POST['expense_id'] ?? 0), (int) $_SESSION['staff_id']);

set_flash($result['success'] ? 'success' : 'error', $result['message']);
redirect('views/admin/expenses.php?month=' . $result['month']);
