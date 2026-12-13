<?php
// Downloads the profit-and-loss table for one year as a CSV file,
// which opens in Excel. It only reads, so a GET request is fine here.
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/AccountingController.php';

require_staff(['Accountant']);

$controller = new AccountingController();
$view       = $controller->getProfitLossView($_GET);

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="profit-and-loss-' . $view['year'] . '.csv"');
header('Cache-Control: private, no-store');

$out = fopen('php://output', 'w');

// A "byte order mark" tells Excel the file is UTF-8
fwrite($out, "\xEF\xBB\xBF");

// One CSV line. The escape character is given as '' (plain CSV, the way
// Excel reads it); newer PHP versions warn when it is left out.
$csvRow = fn(array $cells) => fputcsv($out, $cells, ',', '"', '');

// Plain numbers (no currency sign), so Excel can add them up
$csvRow([SITE_FULL_NAME . ' - Profit and loss ' . $view['year'] . ' (cash basis, GHS)']);
$csvRow(['Month', 'Sales invoiced', 'Money received', 'Expenses', 'Profit (loss is negative)']);
foreach ($view['months'] as $row) {
    $csvRow([
        $row['name'],
        number_format($row['sales'], 2, '.', ''),
        number_format($row['received'], 2, '.', ''),
        number_format($row['expenses'], 2, '.', ''),
        number_format($row['profit'], 2, '.', ''),
    ]);
}
$t = $view['totals'];
$csvRow(['Total', number_format($t['sales'], 2, '.', ''), number_format($t['received'], 2, '.', ''),
               number_format($t['expenses'], 2, '.', ''), number_format($t['profit'], 2, '.', '')]);
fclose($out);
exit;
