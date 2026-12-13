<?php
// Model: all SQL for prescriptions (co_prescriptions).
// Prescriptions come from two places:
//   'Exam'   - written by the optometrist at an eye exam. ExamClass saves
//              these in the same transaction as the exam, already checked
//              (is_verified = 1).
//   'Upload' - a photo or PDF a customer uploads when ordering glasses
//              online. These start unchecked (is_verified = 0). The
//              optometrist reads the file, types the values in and marks
//              it checked before the lab may cut lenses.
require_once __DIR__ . '/../core/db_class.php';

class PrescriptionClass extends Database
{
    // The columns a customer's prescription list needs
    private const LIST_COLUMNS =
        'rx.prescription_id, rx.source, rx.re_sphere, rx.re_cylinder, rx.re_axis, rx.re_add,
         rx.le_sphere, rx.le_cylinder, rx.le_axis, rx.le_add, rx.pd, rx.notes,
         rx.is_verified, rx.created_at';

    /**
     * A patient's prescriptions, newest first, for choosing lenses at the counter.
     * @return array
     */
    public function getPatientPrescriptions(int $patientId): array
    {
        $stmt = $this->conn->prepare(
            'SELECT prescription_id, source, re_sphere, re_cylinder, re_axis, re_add,
                    le_sphere, le_cylinder, le_axis, le_add, pd, created_at, is_verified
             FROM co_prescriptions
             WHERE patient_id = ?
             ORDER BY created_at DESC, prescription_id DESC'
        );
        $stmt->bind_param('i', $patientId);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    // =================================================================
    // CUSTOMER: choosing a prescription when ordering glasses online
    // =================================================================

    /**
     * A customer's prescriptions made on or after $since, newest first.
     * A prescription belongs to the customer when it was uploaded from
     * their account (rx.customer_id), or when it was written at an exam of
     * the patient folder linked to their account (pt.customer_id).
     * @param string $since  'Y-m-d H:i:s'; older prescriptions are too old to use
     */
    public function getCustomerPrescriptions(int $customerId, string $since): array
    {
        $stmt = $this->conn->prepare(
            'SELECT ' . self::LIST_COLUMNS . '
             FROM co_prescriptions rx
             LEFT JOIN co_patients pt ON pt.patient_id = rx.patient_id
             WHERE (rx.customer_id = ? OR pt.customer_id = ?) AND rx.created_at >= ?
             ORDER BY rx.created_at DESC, rx.prescription_id DESC'
        );
        $stmt->bind_param('iis', $customerId, $customerId, $since);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    /**
     * One prescription, only if it belongs to this customer and is recent
     * enough. The owner check is in the SQL, so a changed id in the form
     * can never pick someone else's prescription.
     * @return array|false
     */
    public function getCustomerPrescription(int $prescriptionId, int $customerId, string $since)
    {
        $stmt = $this->conn->prepare(
            'SELECT ' . self::LIST_COLUMNS . '
             FROM co_prescriptions rx
             LEFT JOIN co_patients pt ON pt.patient_id = rx.patient_id
             WHERE rx.prescription_id = ? AND (rx.customer_id = ? OR pt.customer_id = ?) AND rx.created_at >= ?'
        );
        $stmt->bind_param('iiis', $prescriptionId, $customerId, $customerId, $since);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ?: false;
    }

    /**
     * Save a prescription a customer uploaded. The values stay empty until
     * the optometrist checks the file.
     * @param int|null $patientId  the customer's patient folder, if they have one
     * @return int|false  the new prescription_id
     */
    public function addUpload(int $customerId, ?int $patientId, string $filePath, ?string $notes)
    {
        try {
            $stmt = $this->conn->prepare(
                "INSERT INTO co_prescriptions (source, patient_id, customer_id, file_path, notes, is_verified)
                 VALUES ('Upload', ?, ?, ?, ?, 0)"
            );
            $stmt->bind_param('iiss', $patientId, $customerId, $filePath, $notes);
            $stmt->execute();
            $newId = $stmt->insert_id;
            $stmt->close();
            return $newId;
        } catch (mysqli_sql_exception $ex) {
            log_error('addUpload failed: ' . $ex->getMessage());
            return false;
        }
    }

    /** Remove an upload row again (only used if adding it to the cart failed). */
    public function deleteUnusedUpload(int $prescriptionId): bool
    {
        $stmt = $this->conn->prepare(
            "DELETE FROM co_prescriptions WHERE prescription_id = ? AND source = 'Upload' AND is_verified = 0"
        );
        $stmt->bind_param('i', $prescriptionId);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    // =================================================================
    // STAFF: the optometrist checks uploaded prescriptions
    // =================================================================

    // Customer name and phone, and the open orders that use the prescription.
    // GROUP_CONCAT joins the invoice numbers into one text, e.g. "INV-2026-00012, INV-2026-00015".
    private const STAFF_COLUMNS =
        "rx.*, c.customer_fname, c.customer_lname, c.customer_contact, pt.folder_no,
         (SELECT GROUP_CONCAT(DISTINCT o.invoice_no ORDER BY o.order_id SEPARATOR ', ')
          FROM co_orderdetails d JOIN co_orders o ON o.order_id = d.order_id
          WHERE d.prescription_id = rx.prescription_id AND o.order_status <> 'Cancelled') AS invoices,
         (SELECT MIN(o.order_id)
          FROM co_orderdetails d JOIN co_orders o ON o.order_id = d.order_id
          WHERE d.prescription_id = rx.prescription_id AND o.order_status <> 'Cancelled') AS first_order_id";

    /**
     * Uploaded prescriptions in an order (not cancelled) that nobody has
     * checked yet, oldest first, because the lab is waiting on them.
     * Uploads that are only in a cart are left out until they are ordered.
     */
    public function getUploadsToCheck(): array
    {
        $result = $this->conn->query(
            'SELECT ' . self::STAFF_COLUMNS . '
             FROM co_prescriptions rx
             LEFT JOIN co_customer c  ON c.customer_id = rx.customer_id
             LEFT JOIN co_patients pt ON pt.patient_id = rx.patient_id
             WHERE rx.source = \'Upload\' AND rx.is_verified = 0
             HAVING invoices IS NOT NULL
             ORDER BY rx.created_at, rx.prescription_id'
        );
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    /** The most recently checked uploads, newest first, so staff can look back. */
    public function getRecentlyChecked(int $limit = 20): array
    {
        $stmt = $this->conn->prepare(
            'SELECT ' . self::STAFF_COLUMNS . '
             FROM co_prescriptions rx
             LEFT JOIN co_customer c  ON c.customer_id = rx.customer_id
             LEFT JOIN co_patients pt ON pt.patient_id = rx.patient_id
             WHERE rx.source = \'Upload\' AND rx.is_verified = 1
             ORDER BY rx.prescription_id DESC
             LIMIT ?'
        );
        $stmt->bind_param('i', $limit);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    /** How many uploads the optometrist still needs to check (for the dashboard). */
    public function countUploadsToCheck(): int
    {
        return count($this->getUploadsToCheck());
    }

    /** One uploaded prescription with the customer's details. @return array|false */
    public function getUploadForStaff(int $prescriptionId)
    {
        $stmt = $this->conn->prepare(
            'SELECT ' . self::STAFF_COLUMNS . '
             FROM co_prescriptions rx
             LEFT JOIN co_customer c  ON c.customer_id = rx.customer_id
             LEFT JOIN co_patients pt ON pt.patient_id = rx.patient_id
             WHERE rx.prescription_id = ? AND rx.source = \'Upload\''
        );
        $stmt->bind_param('i', $prescriptionId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ?: false;
    }

    /**
     * Save the values the optometrist read from an upload and mark it checked.
     * "AND is_verified = 0" means a prescription can only be checked once,
     * so two people checking at the same time cannot overwrite each other.
     * @param array $rx  re_sphere ... le_add, pd, notes (from ExamController::validateRefraction)
     * @return bool  true if it was saved
     */
    public function verifyUpload(int $prescriptionId, array $rx): bool
    {
        $stmt = $this->conn->prepare(
            "UPDATE co_prescriptions
             SET re_sphere = ?, re_cylinder = ?, re_axis = ?, re_add = ?,
                 le_sphere = ?, le_cylinder = ?, le_axis = ?, le_add = ?,
                 pd = ?, notes = ?, is_verified = 1
             WHERE prescription_id = ? AND source = 'Upload' AND is_verified = 0"
        );
        // Types: each eye is sphere, cylinder (dd), axis (i), add (d); then pd (d), notes (s), id (i)
        $stmt->bind_param('ddid' . 'ddid' . 'dsi',
            $rx['re_sphere'], $rx['re_cylinder'], $rx['re_axis'], $rx['re_add'],
            $rx['le_sphere'], $rx['le_cylinder'], $rx['le_axis'], $rx['le_add'],
            $rx['pd'], $rx['notes'], $prescriptionId);
        $stmt->execute();
        $saved = $stmt->affected_rows === 1;
        $stmt->close();
        return $saved;
    }
}
