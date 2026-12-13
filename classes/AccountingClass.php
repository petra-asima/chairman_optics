<?php
// Model: money in and out of the business.
// This part: payments received (co_payment).
// Expenses, debtors and profit-and-loss reports are added in later modules.
require_once __DIR__ . '/../core/db_class.php';

class AccountingClass extends Database
{
    /**
     * Record a payment against an order (for example the balance on a
     * pair of glasses). The order row is locked and the balance worked out
     * again inside the transaction, so two staff recording the last payment
     * at the same moment cannot take more than is owed.
     * @return int|string  the new pay_id, or 'too_much', 'reference' (already used), 'error'
     */
    public function addPayment(int $orderId, float $amount, string $method, ?string $reference, int $staffId)
    {
        $this->conn->begin_transaction();
        try {
            $stmt = $this->conn->prepare(
                "SELECT o.order_total, o.customer_id,
                        (SELECT COALESCE(SUM(p.amt), 0) FROM co_payment p
                          WHERE p.order_id = o.order_id AND p.pay_status = 'Success') AS paid
                 FROM co_orders o
                 WHERE o.order_id = ? AND o.order_status <> 'Cancelled'
                 FOR UPDATE"
            );
            $stmt->bind_param('i', $orderId);
            $stmt->execute();
            $order = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            // Compare in pesewas (whole numbers) so 0.1 + 0.2 style rounding never matters
            $balance = $order ? (int) round(($order['order_total'] - $order['paid']) * 100) : 0;
            if (!$order || (int) round($amount * 100) > $balance) {
                $this->conn->rollback();
                return 'too_much';
            }

            $stmt = $this->conn->prepare(
                "INSERT INTO co_payment
                    (order_id, customer_id, amt, currency, payment_method, pay_reference, pay_status, received_by)
                 VALUES (?, ?, ?, 'GHS', ?, ?, 'Success', ?)"
            );
            $stmt->bind_param('iidssi', $orderId, $order['customer_id'], $amount, $method, $reference, $staffId);
            $stmt->execute();
            $payId = $stmt->insert_id;
            $stmt->close();

            $this->conn->commit();
            return $payId;
        } catch (mysqli_sql_exception $ex) {
            $this->conn->rollback();
            if ($ex->getCode() === 1062) {
                return 'reference'; // the same Mobile Money / bank reference was used before
            }
            log_error('addPayment failed: ' . $ex->getMessage());
            return 'error';
        }
    }

    /**
     * Successful payments between two dates (inclusive), newest first,
     * optionally for one payment method.
     */
    public function getPayments(string $fromDate, string $toDate, string $method): array
    {
        $sql = "SELECT p.pay_id, p.amt, p.payment_method, p.pay_reference, p.payment_date,
                       o.order_id, o.invoice_no, o.order_source,
                       COALESCE(CONCAT(c.customer_fname, ' ', c.customer_lname),
                                CONCAT(pt.patient_fname, ' ', pt.patient_lname),
                                CONCAT(o.guest_name, ' (guest)'), 'Walk-in') AS buyer_name,
                       CONCAT(s.staff_fname, ' ', s.staff_lname) AS received_by_name
                FROM co_payment p
                JOIN co_orders o         ON o.order_id = p.order_id
                LEFT JOIN co_customer c  ON c.customer_id = o.customer_id
                LEFT JOIN co_patients pt ON pt.patient_id = o.patient_id
                LEFT JOIN co_staff s     ON s.staff_id = p.received_by
                WHERE p.pay_status = 'Success'
                  AND p.payment_date >= ? AND p.payment_date < DATE_ADD(?, INTERVAL 1 DAY)";
        $types  = 'ss';
        $params = [$fromDate, $toDate];

        if ($method !== '') {
            $sql .= ' AND p.payment_method = ?';
            $types .= 's';
            $params[] = $method;
        }
        $sql .= ' ORDER BY p.payment_date DESC, p.pay_id DESC';

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    /**
     * Debtors: every order that is not cancelled and still has money owed.
     * Worked out each time with a query (the school server does not allow
     * CREATE VIEW), so the list is always up to date.
     * HAVING is used instead of WHERE because the balance only exists
     * after the payments have been added up by GROUP BY.
     * @param string $q     search: invoice number, name or phone ('' = everyone)
     * @param string $sort  'oldest' or 'largest'
     */
    public function getDebtors(string $q, array $phoneForms, string $sort): array
    {
        $sql = "SELECT o.order_id, o.invoice_no, o.order_date, o.order_status, o.order_source, o.order_total,
                       COALESCE(CONCAT(c.customer_fname, ' ', c.customer_lname),
                                CONCAT(pt.patient_fname, ' ', pt.patient_lname),
                                CONCAT(o.guest_name, ' (guest)'), 'Walk-in') AS buyer_name,
                       COALESCE(pt.patient_contact, c.customer_contact, o.guest_phone) AS buyer_contact,
                       pt.folder_no,
                       COALESCE(SUM(CASE WHEN p.pay_status = 'Success' THEN p.amt END), 0) AS amount_paid,
                       o.order_total - COALESCE(SUM(CASE WHEN p.pay_status = 'Success' THEN p.amt END), 0) AS balance,
                       MAX(CASE WHEN p.pay_status = 'Success' THEN p.payment_date END) AS last_payment,
                       DATEDIFF(CURDATE(), DATE(o.order_date)) AS age_days
                FROM co_orders o
                LEFT JOIN co_payment p   ON p.order_id = o.order_id
                LEFT JOIN co_customer c  ON c.customer_id = o.customer_id
                LEFT JOIN co_patients pt ON pt.patient_id = o.patient_id
                WHERE o.order_status <> 'Cancelled'";
        $types  = '';
        $params = [];

        if ($q !== '') {
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $sql .= " AND (o.invoice_no LIKE ?
                          OR CONCAT(c.customer_fname, ' ', c.customer_lname) LIKE ?
                          OR CONCAT(pt.patient_fname, ' ', pt.patient_lname) LIKE ?
                          OR pt.folder_no LIKE ?
                          OR c.customer_contact LIKE ? OR pt.patient_contact LIKE ?";
            $types .= 'ssssss';
            array_push($params, $like, $like, $like, $like, $like, $like);
            foreach ($phoneForms as $phone) {
                $sql .= ' OR c.customer_contact LIKE ? OR pt.patient_contact LIKE ?';
                $types .= 'ss';
                $phoneLike = '%' . addcslashes($phone, '%_\\') . '%';
                array_push($params, $phoneLike, $phoneLike);
            }
            $sql .= ')';
        }

        $sql .= ' GROUP BY o.order_id, o.invoice_no, o.order_date, o.order_status, o.order_source, o.order_total,
                           buyer_name, buyer_contact, pt.folder_no
                  HAVING balance > 0';
        // The sort comes from a fixed choice, never from the address bar
        $sql .= $sort === 'largest'
            ? ' ORDER BY balance DESC, o.order_date'
            : ' ORDER BY o.order_date, o.order_id';

        $stmt = $this->conn->prepare($sql);
        if ($types !== '') {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    // =================================================================
    // REPORTS: month-by-month totals for one year
    // Each returns [month number (1-12) => total]; months with nothing are left out.
    // Date ranges (>= 1 Jan and < 1 Jan next year) are used instead of
    // YEAR(column) = ?, so MySQL can use the date indexes.
    // =================================================================

    /** Run a "SELECT MONTH(...) AS m, SUM(...) AS total ... GROUP BY m" for one year. */
    private function monthlyTotals(string $sql, int $year): array
    {
        $from = $year . '-01-01';
        $to   = ($year + 1) . '-01-01';

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param('ss', $from, $to);
        $stmt->execute();
        $totals = [];
        foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $row) {
            $totals[(int) $row['m']] = (float) $row['total'];
        }
        $stmt->close();
        return $totals;
    }

    /** Money received (successful payments) in each month of a year. */
    public function monthlyReceived(int $year): array
    {
        return $this->monthlyTotals(
            "SELECT MONTH(payment_date) AS m, SUM(amt) AS total
             FROM co_payment
             WHERE pay_status = 'Success' AND payment_date >= ? AND payment_date < ?
             GROUP BY m", $year);
    }

    /** Value of orders placed (not cancelled) in each month of a year. */
    public function monthlySales(int $year): array
    {
        return $this->monthlyTotals(
            "SELECT MONTH(order_date) AS m, SUM(order_total) AS total
             FROM co_orders
             WHERE order_status <> 'Cancelled' AND order_date >= ? AND order_date < ?
             GROUP BY m", $year);
    }

    /** Expenses in each month of a year. */
    public function monthlyExpenses(int $year): array
    {
        return $this->monthlyTotals(
            'SELECT MONTH(expense_date) AS m, SUM(amount) AS total
             FROM co_expenses
             WHERE expense_date >= ? AND expense_date < ?
             GROUP BY m', $year);
    }

    /** The earliest year with any payment, order or expense (for the year list). */
    public function firstYear(): int
    {
        $row = $this->conn->query(
            'SELECT LEAST(
                    COALESCE((SELECT MIN(YEAR(payment_date)) FROM co_payment), 9999),
                    COALESCE((SELECT MIN(YEAR(order_date)) FROM co_orders), 9999),
                    COALESCE((SELECT MIN(YEAR(expense_date)) FROM co_expenses), 9999)) AS first_year'
        )->fetch_assoc();
        $year = (int) $row['first_year'];
        return $year === 9999 ? (int) date('Y') : $year;
    }

    // =================================================================
    // EXPENSES (co_expenses)
    // =================================================================

    /** @return int|false  the new expense_id, or false if it could not be saved */
    public function addExpense(string $category, string $description, float $amount, string $date,
                               ?string $receiptFile, int $staffId)
    {
        try {
            $stmt = $this->conn->prepare(
                'INSERT INTO co_expenses (expense_category, description, amount, expense_date, receipt_file, recorded_by)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $stmt->bind_param('ssdssi', $category, $description, $amount, $date, $receiptFile, $staffId);
            $stmt->execute();
            $newId = $stmt->insert_id;
            $stmt->close();
            return $newId;
        } catch (mysqli_sql_exception $ex) {
            log_error('addExpense failed: ' . $ex->getMessage());
            return false;
        }
    }

    /** Expenses between two dates (inclusive), newest first, optionally one category. */
    public function getExpenses(string $fromDate, string $toDate, string $category): array
    {
        $sql = "SELECT e.expense_id, e.expense_category, e.description, e.amount, e.expense_date,
                       e.receipt_file, e.created_at, CONCAT(s.staff_fname, ' ', s.staff_lname) AS recorded_by_name
                FROM co_expenses e
                LEFT JOIN co_staff s ON s.staff_id = e.recorded_by
                WHERE e.expense_date BETWEEN ? AND ?";
        $types  = 'ss';
        $params = [$fromDate, $toDate];
        if ($category !== '') {
            $sql .= ' AND e.expense_category = ?';
            $types .= 's';
            $params[] = $category;
        }
        $sql .= ' ORDER BY e.expense_date DESC, e.expense_id DESC';

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    /**
     * Expenses between two dates added up per category, largest first.
     * @return array category => total
     */
    public function expenseTotalsByCategory(string $fromDate, string $toDate): array
    {
        $stmt = $this->conn->prepare(
            'SELECT expense_category, SUM(amount) AS total
             FROM co_expenses
             WHERE expense_date BETWEEN ? AND ?
             GROUP BY expense_category
             ORDER BY total DESC'
        );
        $stmt->bind_param('ss', $fromDate, $toDate);
        $stmt->execute();
        $totals = [];
        foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $row) {
            $totals[$row['expense_category']] = (float) $row['total'];
        }
        $stmt->close();
        return $totals;
    }

    /** One expense. @return array|false */
    public function getExpense(int $expenseId)
    {
        $stmt = $this->conn->prepare('SELECT * FROM co_expenses WHERE expense_id = ?');
        $stmt->bind_param('i', $expenseId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ?: false;
    }

    public function deleteExpense(int $expenseId): bool
    {
        $stmt = $this->conn->prepare('DELETE FROM co_expenses WHERE expense_id = ?');
        $stmt->bind_param('i', $expenseId);
        $stmt->execute();
        $deleted = $stmt->affected_rows === 1;
        $stmt->close();
        return $deleted;
    }

    /**
     * Money received between two dates, added up per payment method.
     * @return array method => total
     */
    public function totalsByMethod(string $fromDate, string $toDate): array
    {
        $stmt = $this->conn->prepare(
            "SELECT payment_method, SUM(amt) AS total
             FROM co_payment
             WHERE pay_status = 'Success'
               AND payment_date >= ? AND payment_date < DATE_ADD(?, INTERVAL 1 DAY)
             GROUP BY payment_method"
        );
        $stmt->bind_param('ss', $fromDate, $toDate);
        $stmt->execute();
        $totals = [];
        foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $row) {
            $totals[$row['payment_method']] = (float) $row['total'];
        }
        $stmt->close();
        return $totals;
    }
}
