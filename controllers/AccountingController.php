<?php
// Controller: payments received (this module), and later expenses,
// debtors and profit-and-loss reports.
require_once __DIR__ . '/../classes/AccountingClass.php';
require_once __DIR__ . '/../classes/OrderClass.php';
require_once __DIR__ . '/../classes/AuditClass.php';
require_once __DIR__ . '/OrderController.php';

class AccountingController
{
    private $accounting;
    private $order;
    private $audit;

    public function __construct()
    {
        $this->accounting = new AccountingClass();
        $this->order      = new OrderClass();
        $this->audit      = new AuditClass();
    }

    /** Is this a real date written as YYYY-MM-DD? */
    private function isValidDate(string $date): bool
    {
        $d = DateTime::createFromFormat('!Y-m-d', $date);
        return $d !== false && $d->format('Y-m-d') === $date;
    }

    /**
     * The payments page: payments in a date range, with totals per method.
     * The range defaults to today.
     */
    public function getPaymentsView(array $get): array
    {
        $from   = (string) ($get['from'] ?? '');
        $to     = (string) ($get['to'] ?? '');
        $from   = $this->isValidDate($from) ? $from : date('Y-m-d');
        $to     = $this->isValidDate($to) ? $to : $from;
        if ($to < $from) {
            [$from, $to] = [$to, $from];
        }
        $method = (string) ($get['method'] ?? '');
        if (!in_array($method, OrderController::PAYMENT_METHODS, true)) {
            $method = '';
        }

        $totals = $this->accounting->totalsByMethod($from, $to);
        return [
            'from'     => $from,
            'to'       => $to,
            'method'   => $method,
            'payments' => $this->accounting->getPayments($from, $to, $method),
            'totals'   => $totals,
            'grand'    => array_sum($totals),
        ];
    }

    // Age groups for debts, in days: label => [from, to]
    public const AGE_GROUPS = [
        '0-30 days'    => [0, 30],
        '31-60 days'   => [31, 60],
        '61-90 days'   => [61, 90],
        'Over 90 days' => [91, PHP_INT_MAX],
    ];

    /** The age group a debt of this many days belongs to. */
    public static function ageGroup(int $days): string
    {
        foreach (self::AGE_GROUPS as $label => [$from, $to]) {
            if ($days >= $from && $days <= $to) {
                return $label;
            }
        }
        return '0-30 days';
    }

    /**
     * The Debtors page: who owes money, with totals by age group.
     * @return array q, sort, debtors, total, count, groups (label => amount)
     */
    public function getDebtorsView(array $get): array
    {
        $q    = mb_substr(trim((string) ($get['q'] ?? '')), 0, 100);
        $sort = ($get['sort'] ?? '') === 'largest' ? 'largest' : 'oldest';

        // Phone numbers are saved as +233..., but staff usually type 024...
        $digits     = str_replace(' ', '', $q);
        $phoneForms = preg_match('/^0[0-9]{2,}$/', $digits) ? ['+233' . substr($digits, 1)] : [];

        $debtors = $this->accounting->getDebtors($q, $phoneForms, $sort);

        $groups = array_fill_keys(array_keys(self::AGE_GROUPS), 0.0);
        $total  = 0.0;
        foreach ($debtors as $d) {
            $groups[self::ageGroup((int) $d['age_days'])] += (float) $d['balance'];
            $total += (float) $d['balance'];
        }

        return ['q' => $q, 'sort' => $sort, 'debtors' => $debtors,
                'total' => $total, 'count' => count($debtors), 'groups' => $groups];
    }

    // =================================================================
    // Reports: profit and loss (cash basis)
    // =================================================================

    /**
     * The profit-and-loss page for one year (this year by default).
     * Profit = money received - expenses, month by month.
     * @return array year, years, months (12 rows), totals, categories, still_owed, chart_max
     */
    public function getProfitLossView(array $get): array
    {
        $thisYear  = (int) date('Y');
        $firstYear = min($this->accounting->firstYear(), $thisYear);
        $year      = (int) ($get['year'] ?? $thisYear);
        if ($year < $firstYear || $year > $thisYear) {
            $year = $thisYear;
        }

        $received = $this->accounting->monthlyReceived($year);
        $sales    = $this->accounting->monthlySales($year);
        $expenses = $this->accounting->monthlyExpenses($year);

        $months   = [];
        $totals   = ['sales' => 0.0, 'received' => 0.0, 'expenses' => 0.0, 'profit' => 0.0];
        $chartMax = 0.0;

        for ($m = 1; $m <= 12; $m++) {
            $row = [
                'month'     => $m,
                'name'      => date('F', mktime(0, 0, 0, $m, 1)),
                'short'     => date('M', mktime(0, 0, 0, $m, 1)),
                'sales'     => $sales[$m] ?? 0.0,
                'received'  => $received[$m] ?? 0.0,
                'expenses'  => $expenses[$m] ?? 0.0,
                // A month that has not started yet is shown, but greyed out
                'is_future' => $year === $thisYear && $m > (int) date('n'),
            ];
            $row['profit'] = round($row['received'] - $row['expenses'], 2);

            foreach (['sales', 'received', 'expenses', 'profit'] as $key) {
                $totals[$key] += $row[$key];
            }
            $chartMax = max($chartMax, abs($row['profit']));
            $months[] = $row;
        }

        // Money still owed today (the Debtors total)
        $stillOwed = array_sum(array_column($this->accounting->getDebtors('', [], 'oldest'), 'balance'));

        return [
            'year'       => $year,
            'years'      => range($thisYear, $firstYear), // newest first
            'months'     => $months,
            'totals'     => $totals,
            'categories' => $this->accounting->expenseTotalsByCategory($year . '-01-01', $year . '-12-31'),
            'still_owed' => (float) $stillOwed,
            'chart_max'  => $chartMax,
        ];
    }

    // =================================================================
    // Expenses
    // =================================================================

    // Spending categories, set by the Admin on Business Settings > Shop and
    // orders. Expenses keep the category name they were saved with, so
    // renaming or removing a category never changes old records.
    public static function expenseCategories(): array
    {
        return setting_lines('expense_categories');
    }

    private const RECEIPT_FOLDER    = __DIR__ . '/../uploads/expense_receipts/';
    private const RECEIPT_MAX_BYTES = 5 * 1024 * 1024;
    private const RECEIPT_TYPES     = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png'];

    /**
     * The Expenses page for one month (this month by default).
     * @return array month, category, expenses, totals (per category), total, from, to
     */
    public function getExpensesView(array $get): array
    {
        $month = (string) ($get['month'] ?? '');
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
            $month = date('Y-m');
        }
        $from = $month . '-01';
        $to   = date('Y-m-t', strtotime($from)); // "t" = last day of that month

        $category = (string) ($get['category'] ?? '');
        if (!in_array($category, self::expenseCategories(), true)) {
            $category = '';
        }

        $totals = $this->accounting->expenseTotalsByCategory($from, $to);
        return [
            'month'    => $month,
            'from'     => $from,
            'to'       => $to,
            'category' => $category,
            'expenses' => $this->accounting->getExpenses($from, $to, $category),
            'totals'   => $totals,
            'total'    => array_sum($totals),
        ];
    }

    /**
     * Record an expense, with an optional receipt scan.
     * @param array $file  the $_FILES entry for the receipt
     */
    public function addExpense(array $data, array $file, int $staffId): array
    {
        $errors = [];

        $date = DateTime::createFromFormat('!Y-m-d', $data['expense_date']);
        if (!$date || $date->format('Y-m-d') !== $data['expense_date']) {
            $errors['expense_date'] = 'Choose the date the money was spent.';
        } elseif ($data['expense_date'] > date('Y-m-d')) {
            $errors['expense_date'] = 'The date cannot be in the future.';
        } elseif ($data['expense_date'] < date('Y-m-d', strtotime('-1 year'))) {
            $errors['expense_date'] = 'Expenses older than one year cannot be added here.';
        }
        if (!in_array($data['expense_category'], self::expenseCategories(), true)) {
            $errors['expense_category'] = 'Choose a category.';
        }
        if (strlen($data['description']) < 3 || strlen($data['description']) > 255) {
            $errors['description'] = 'Describe the expense in 3 to 255 characters (e.g. "ECG bill for March").';
        }
        if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/', $data['amount']) || (float) $data['amount'] <= 0) {
            $errors['amount'] = 'Enter the amount in cedis, for example 350 or 350.50.';
        }

        // The receipt is optional, but if one is chosen it must be a real PDF/JPG/PNG
        $hasFile = ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
        $fileExt = null;
        if ($hasFile) {
            if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
                $errors['receipt'] = 'The receipt did not upload. Please try again.';
            } elseif ($file['size'] > self::RECEIPT_MAX_BYTES) {
                $errors['receipt'] = 'The receipt must be smaller than 5 MB.';
            } else {
                $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
                $fileExt = self::RECEIPT_TYPES[$mime] ?? null;
                if ($fileExt === null) {
                    $errors['receipt'] = 'The receipt must be a PDF, JPG or PNG.';
                }
            }
        }

        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        // Save the receipt under a random name inside uploads/ (blocked from direct access)
        $savedName = null;
        if ($hasFile) {
            $savedName = 'expense_' . bin2hex(random_bytes(8)) . '.' . $fileExt;
            if (!move_uploaded_file($file['tmp_name'], self::RECEIPT_FOLDER . $savedName)) {
                log_error('Could not save expense receipt. Check permissions on uploads/expense_receipts/.');
                return ['success' => false, 'errors' => ['receipt' => "We couldn't save the receipt. Please tell the Admin."]];
            }
        }

        $amount = round((float) $data['amount'], 2);
        $newId  = $this->accounting->addExpense($data['expense_category'], $data['description'], $amount,
                                                $data['expense_date'], $savedName, $staffId);
        if ($newId === false) {
            if ($savedName !== null) {
                unlink(self::RECEIPT_FOLDER . $savedName); // no file without a record
            }
            return ['success' => false, 'errors' => ['form' => "We couldn't save the expense. Please try again."]];
        }

        $this->audit->log($staffId, 'CREATE',
            'Expense ' . money($amount) . ' (' . $data['expense_category'] . '): ' . $data['description'],
            'co_expenses', (int) $newId);

        return ['success' => true, 'month' => substr($data['expense_date'], 0, 7),
                'message' => money($amount) . ' for "' . $data['description'] . '" recorded.'];
    }

    /**
     * Delete a wrong expense. Its details are kept in the audit trail.
     */
    public function deleteExpense(int $expenseId, int $staffId): array
    {
        $expense = $this->accounting->getExpense($expenseId);
        if (!$expense || !$this->accounting->deleteExpense($expenseId)) {
            return ['success' => false, 'message' => 'That expense was not found.', 'month' => date('Y-m')];
        }

        if ($expense['receipt_file']) {
            $path = self::RECEIPT_FOLDER . basename($expense['receipt_file']);
            if (is_file($path)) {
                unlink($path);
            }
        }

        // The full details go in the audit trail, so a deletion can always be traced
        $this->audit->log($staffId, 'DELETE',
            'Deleted expense of ' . money($expense['amount']) . ' dated ' . $expense['expense_date']
            . ' (' . $expense['expense_category'] . '): ' . $expense['description'],
            'co_expenses', $expenseId);

        return ['success' => true, 'month' => substr($expense['expense_date'], 0, 7),
                'message' => 'Expense "' . $expense['description'] . '" deleted.'];
    }

    /** The receipt file of an expense, for downloading. @return array|false */
    public function getReceiptFile(int $expenseId)
    {
        $expense = $this->accounting->getExpense($expenseId);
        if (!$expense || !$expense['receipt_file']) {
            return false;
        }
        $path = self::RECEIPT_FOLDER . basename($expense['receipt_file']);
        if (!is_file($path)) {
            return false;
        }
        return ['full_path' => $path,
                'download_name' => 'receipt-' . $expense['expense_date'] . '-' . $expenseId . '.' . pathinfo($path, PATHINFO_EXTENSION)];
    }

    /** The order a payment is being recorded for. @return array|false */
    public function getOrder(int $orderId)
    {
        return $this->order->getOrderForStaff($orderId);
    }

    /**
     * Record a payment on an existing order (a deposit, the balance, or a debt).
     * @param array $data  amount, method, reference
     */
    public function recordPayment(int $orderId, array $data, int $staffId): array
    {
        $order = $this->order->getOrderForStaff($orderId);
        if (!$order || $order['order_status'] === 'Cancelled') {
            return ['success' => false, 'errors' => ['form' => 'Payments cannot be recorded for that order.']];
        }

        $balance = round((float) $order['order_total'] - (float) $order['amount_paid'], 2);
        $errors  = [];

        if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/', $data['amount']) || (float) $data['amount'] <= 0) {
            $errors['amount'] = 'Enter the amount received, for example 150 or 150.50.';
        } elseif (round((float) $data['amount'], 2) > $balance) {
            $errors['amount'] = 'That is more than the ' . money($balance) . ' still owed.';
        }
        if (!in_array($data['method'], OrderController::PAYMENT_METHODS, true)) {
            $errors['method'] = 'Choose how the customer paid.';
        }
        if (strlen($data['reference']) > 100) {
            $errors['reference'] = 'The reference can be up to 100 characters.';
        }
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        $amount    = round((float) $data['amount'], 2);
        $reference = $data['method'] !== 'Cash' && $data['reference'] !== '' ? $data['reference'] : null;
        $result    = $this->accounting->addPayment($orderId, $amount, $data['method'], $reference, $staffId);

        if ($result === 'too_much') {
            return ['success' => false, 'errors' => ['amount' => 'The balance has just changed. Please check the amount again.']];
        }
        if ($result === 'reference') {
            return ['success' => false, 'errors' => ['reference' => 'That reference has already been recorded. Check it is not a duplicate payment.']];
        }
        if ($result === 'error') {
            return ['success' => false, 'errors' => ['form' => "We couldn't save the payment. Please try again."]];
        }

        $this->audit->log($staffId, 'PAYMENT',
            money($amount) . ' ' . $data['method'] . ' for ' . $order['invoice_no'], 'co_payment', (int) $result);

        $left = $balance - $amount;
        return ['success' => true,
                'message' => money($amount) . ' received for ' . $order['invoice_no'] . '. '
                           . ($left > 0 ? money($left) . ' is still owed.' : 'The order is now fully paid.')];
    }
}
