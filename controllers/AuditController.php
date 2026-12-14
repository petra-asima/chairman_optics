<?php
// Controller: the Admin's view of the audit trail (who did what, and when).
// The trail is written by AuditClass::log() all over the system; this
// controller only reads it. Nothing here can change or delete an entry.
require_once __DIR__ . '/../classes/AuditClass.php';
require_once __DIR__ . '/../classes/StaffClass.php';

class AuditController
{
    public const PER_PAGE     = 50;
    public const DEFAULT_DAYS = 7;   // the page opens on the last week

    // Where an entry about a record can be opened: table => page (with ?id=)
    private const RECORD_PAGES = [
        'co_orders'   => 'views/admin/order_detail.php',
        'co_patients' => 'views/admin/patient_detail.php',
        'co_eye_exams'=> 'views/admin/exam_detail.php',
        'co_products' => 'views/admin/product_form.php',
        'co_staff'    => 'views/admin/staff_form.php',
    ];

    private $audit;
    private $staff;

    public function __construct()
    {
        $this->audit = new AuditClass();
        $this->staff = new StaffClass();
    }

    /** Is this a real date written as YYYY-MM-DD? */
    private function isValidDate(string $date): bool
    {
        $d = DateTime::createFromFormat('!Y-m-d', $date);
        return $d !== false && $d->format('Y-m-d') === $date;
    }

    /**
     * Read and clean the filters from the address bar.
     * Anything that is not a real choice is ignored.
     */
    public function cleanFilters(array $get): array
    {
        $to   = (string) ($get['to'] ?? '');
        $from = (string) ($get['from'] ?? '');
        $to   = $this->isValidDate($to) ? $to : date('Y-m-d');
        $from = $this->isValidDate($from) ? $from : date('Y-m-d', strtotime($to . ' -' . (self::DEFAULT_DAYS - 1) . ' days'));
        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }

        $action = (string) ($get['action'] ?? '');
        if ($action !== 'SECURITY' && !in_array($action, $this->audit->getActionTypes(), true)) {
            $action = '';
        }

        return [
            'from'     => $from,
            'to'       => $to,
            'staff_id' => max(-1, (int) ($get['staff'] ?? 0)), // -1 = entries with no staff member
            'action'   => $action,
            'q'        => mb_substr(trim((string) ($get['q'] ?? '')), 0, 100),
            'page'     => max(1, (int) ($get['page'] ?? 1)),
        ];
    }

    /** One page of entries and everything the page needs around it. */
    public function getPage(array $filters): array
    {
        $total = $this->audit->countEntries($filters);
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page  = min($filters['page'], $pages);

        return [
            'entries'  => $this->audit->getEntries($filters, self::PER_PAGE, ($page - 1) * self::PER_PAGE),
            'total'    => $total,
            'page'     => $page,
            'pages'    => $pages,
            'security' => $this->audit->countSecurityEvents($filters['from'], $filters['to']),
            'actions'  => $this->audit->getActionTypes(),
            'staff'    => $this->staff->getAllStaff(),
        ];
    }

    /** The page that shows the record an entry is about, or '' if there is none. */
    public static function recordLink(?string $table, $recordId): string
    {
        if ($table === null || $recordId === null || !isset(self::RECORD_PAGES[$table])) {
            return '';
        }
        return self::RECORD_PAGES[$table] . '?id=' . (int) $recordId;
    }

    /**
     * The badge colour for an action. Security problems and deletions
     * stand out; the action name is always written in the badge as well.
     */
    public static function actionBadge(string $action): string
    {
        if (in_array($action, array_merge(AuditClass::SECURITY_ACTIONS, ['DELETE', 'DISABLE']), true)) {
            return 'badge-danger';
        }
        if (in_array($action, ['PASSWORD_RESET', 'PASSWORD_CHANGED', 'ENABLE'], true)) {
            return 'badge-warning';
        }
        if (in_array($action, ['CREATE', 'PAYMENT'], true)) {
            return 'badge-success';
        }
        if (in_array($action, ['LOGIN', 'LOGOUT'], true)) {
            return 'badge-muted';
        }
        return 'badge-info'; // UPDATE, STOCK, ORDER_STATUS and anything new
    }
}
