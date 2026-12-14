<?php
require_once __DIR__ . '/../classes/DashboardClass.php';
require_once __DIR__ . '/../classes/ProductClass.php';

class DashboardController
{
    public const BEST_SELLER_DAYS = 30;

    private $dashboard;
    private $product;

    public function __construct()
    {
        $this->dashboard = new DashboardClass();
        $this->product   = new ProductClass();
    }

    /**
     * Every figure this role may see. A figure the role may not see is null.
     * @return array
     */
    public function getDashboard(): array
    {
        $today    = date('Y-m-d');
        $from     = $today . ' 00:00:00';
        $to       = date('Y-m-d', strtotime('+1 day')) . ' 00:00:00';
        $bestFrom = date('Y-m-d', strtotime('-' . self::BEST_SELLER_DAYS . ' days')) . ' 00:00:00';

        $figures = [
            'sales'        => null,
            'patients'     => null,
            'glasses'      => null,
            'low_stock'    => null,
            'best_sellers' => null,
            'rx_to_check'  => null,
            'messages'     => null,
        ];

        if (staff_can(['Receptionist', 'Accountant'])) {
            $sales = $this->dashboard->getSalesBetween($from, $to);
            $sales['received'] = $this->dashboard->getPaymentsBetween($from, $to);
            $figures['sales'] = $sales;

            $figures['best_sellers'] = $this->dashboard->getBestSellers($bestFrom, 5);
        }

        if (staff_can(['Receptionist', 'Optometrist'])) {
            $patients = $this->dashboard->getAppointmentsOn($today);
            $patients['new_patients'] = $this->dashboard->countNewPatientsBetween($from, $to);
            $figures['patients'] = $patients;
        }

        if (staff_can(['Optometrist'])) {
            require_once __DIR__ . '/../classes/PrescriptionClass.php';
            $figures['rx_to_check'] = (new PrescriptionClass())->countUploadsToCheck();
        }

        if (staff_can(['Receptionist', 'Lab Technician'])) {
            $figures['glasses'] = $this->dashboard->getGlassesInProgress();
        }

        if (staff_can(['Receptionist'])) {
            require_once __DIR__ . '/../classes/NotificationClass.php';
            $counts = (new NotificationClass())->countByStatus();
            $figures['messages'] = ['waiting' => $counts['Queued'], 'failed' => $counts['Failed']];
        }

        if (staff_can(['Receptionist'])) {
            $figures['low_stock'] = $this->product->getLowStock();
        }

        return $figures;
    }
}
