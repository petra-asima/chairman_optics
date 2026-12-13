<?php
// Handles the "Record an expense" form on views/admin/expenses.php.
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/AccountingController.php';

// This page only accepts the form
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('views/admin/expenses.php');
}

// Only the Accountant (and the Admin) records expenses
require_staff(['Accountant']);

// A receipt bigger than the server allows empties the whole form
if (empty($_POST) && ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    set_flash('error', 'The receipt is too large. Please use a file under 5 MB.');
    redirect('views/admin/expenses.php');
}

if (!csrf_valid()) {
    set_flash('error', 'Your session expired. Please try again.');
    redirect('views/admin/expenses.php');
}

$data = [
    'expense_date'     => $_POST['expense_date'] ?? '',
    'expense_category' => $_POST['expense_category'] ?? '',
    'description'      => trim($_POST['description'] ?? ''),
    'amount'           => trim($_POST['amount'] ?? ''),
];

$controller = new AccountingController();
$result = $controller->addExpense($data, $_FILES['receipt'] ?? [], (int) $_SESSION['staff_id']);

if (!$result['success']) {
    $_SESSION['form_errors'] = $result['errors'];
    set_old($data);
    redirect('views/admin/expenses.php');
}

clear_old();
set_flash('success', $result['message']);
// Show the month the expense belongs to
redirect('views/admin/expenses.php?month=' . $result['month']);
