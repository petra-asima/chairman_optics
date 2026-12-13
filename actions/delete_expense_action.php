<?php
// Handles the "Delete" button on views/admin/expenses.php.
// The deleted expense's details are kept in the audit trail.
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/AccountingController.php';

// This page only accepts the form
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('views/admin/expenses.php');
}

require_staff(['Accountant']);

if (!csrf_valid()) {
    set_flash('error', 'Your session expired. Please try again.');
    redirect('views/admin/expenses.php');
}

$controller = new AccountingController();
$result = $controller->deleteExpense((int) ($_POST['expense_id'] ?? 0), (int) $_SESSION['staff_id']);

set_flash($result['success'] ? 'success' : 'error', $result['message']);
redirect('views/admin/expenses.php?month=' . $result['month']);
