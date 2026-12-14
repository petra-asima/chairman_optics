<?php
// Model: writes to the co_audit_log table (the audit trail).
// Rows are only ever added, never edited or deleted.
require_once __DIR__ . '/../core/db_class.php';

class AuditClass extends Database
{
    // Warning signs: shown together in the audit trail and on the Admin's dashboard
    public const SECURITY_ACTIONS = ['LOGIN_FAILED', 'LOGIN_BLOCKED', 'LOGIN_LOCKED', 'ACCESS_DENIED'];
    private const SECURITY_LIST = "('LOGIN_FAILED', 'LOGIN_BLOCKED', 'LOGIN_LOCKED', 'ACCESS_DENIED')";

    /**
     * Record one action.
     * @param int|null $staffId   who did it (NULL if unknown, for example a failed login)
     * @param string   $action    short code such as LOGIN, LOGOUT, CREATE, UPDATE, DELETE
     * @param string   $details   a short description in plain words
     */
    public function log(?int $staffId, string $action, string $details = '',
                        ?string $tableName = null, ?int $recordId = null): void
    {
        $ip = client_ip();

        try {
            $stmt = $this->conn->prepare(
                'INSERT INTO co_audit_log (staff_id, action, table_name, record_id, details, ip_address)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $stmt->bind_param('ississ', $staffId, $action, $tableName, $recordId, $details, $ip);
            $stmt->execute();
            $stmt->close();
        } catch (mysqli_sql_exception $ex) {
            // A failed audit write should never stop the page, but it is logged
            log_error('Audit log failed: ' . $ex->getMessage());
        }
    }

    // =================================================================
    // Reading the audit trail (Admin only). There are no update or
    // delete methods on purpose: the trail can only grow.
    // =================================================================

    /**
     * Build the WHERE part from the filters.
     * @param array $f  from, to (dates), staff_id (0 = everyone, -1 = no staff member),
     *                  action ('' = all, 'SECURITY' = failed and blocked logins), q (search)
     */
    private function filterWhere(array $f, string &$types, array &$params): string
    {
        $sql = ' WHERE a.created_at >= ? AND a.created_at < DATE_ADD(?, INTERVAL 1 DAY)';
        $types .= 'ss';
        array_push($params, $f['from'], $f['to']);

        if ($f['staff_id'] > 0) {
            $sql .= ' AND a.staff_id = ?';
            $types .= 'i';
            $params[] = $f['staff_id'];
        } elseif ($f['staff_id'] === -1) {
            $sql .= ' AND a.staff_id IS NULL';
        }

        if ($f['action'] === 'SECURITY') {
            $sql .= ' AND a.action IN ' . self::SECURITY_LIST;
        } elseif ($f['action'] !== '') {
            $sql .= ' AND a.action = ?';
            $types .= 's';
            $params[] = $f['action'];
        }

        if ($f['q'] !== '') {
            $like = '%' . addcslashes($f['q'], '%_\\') . '%';
            $sql .= ' AND (a.details LIKE ? OR a.ip_address LIKE ?)';
            $types .= 'ss';
            array_push($params, $like, $like);
        }
        return $sql;
    }

    /** One page of entries, newest first, with the staff member's name and role. */
    public function getEntries(array $filters, int $limit, int $offset): array
    {
        $types  = '';
        $params = [];
        $where  = $this->filterWhere($filters, $types, $params);

        $stmt = $this->conn->prepare(
            'SELECT a.log_id, a.staff_id, a.action, a.table_name, a.record_id, a.details,
                    a.ip_address, a.created_at, s.staff_fname, s.staff_lname, r.role_name
             FROM co_audit_log a
             LEFT JOIN co_staff s ON s.staff_id = a.staff_id
             LEFT JOIN co_roles r ON r.role_id = s.role_id'
            . $where .
            ' ORDER BY a.created_at DESC, a.log_id DESC
              LIMIT ? OFFSET ?'
        );
        $types .= 'ii';
        array_push($params, $limit, $offset);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    /** How many entries match the filters (for the page numbers). */
    public function countEntries(array $filters): int
    {
        $types  = '';
        $params = [];
        $where  = $this->filterWhere($filters, $types, $params);

        $stmt = $this->conn->prepare('SELECT COUNT(*) AS total FROM co_audit_log a' . $where);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $total = (int) $stmt->get_result()->fetch_assoc()['total'];
        $stmt->close();
        return $total;
    }

    /** Failed and blocked logins between two dates (a warning sign worth showing). */
    public function countSecurityEvents(string $from, string $to): int
    {
        $stmt = $this->conn->prepare(
            'SELECT COUNT(*) AS total FROM co_audit_log
             WHERE action IN ' . self::SECURITY_LIST . '
               AND created_at >= ? AND created_at < DATE_ADD(?, INTERVAL 1 DAY)'
        );
        $stmt->bind_param('ss', $from, $to);
        $stmt->execute();
        $total = (int) $stmt->get_result()->fetch_assoc()['total'];
        $stmt->close();
        return $total;
    }

    /** Every action type that has been recorded, for the filter list. */
    public function getActionTypes(): array
    {
        $result = $this->conn->query('SELECT DISTINCT action FROM co_audit_log ORDER BY action');
        return array_column($result->fetch_all(MYSQLI_ASSOC), 'action');
    }
}