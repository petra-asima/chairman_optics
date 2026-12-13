<?php
// Model: all SQL for co_notifications (every SMS and email), plus the
// contact details the messages need.
require_once __DIR__ . '/../core/db_class.php';

class NotificationClass extends Database
{
    /**
     * Save a message before it is sent, so there is a record even if
     * sending crashes half-way.
     * @param array $links  any of customer_id, patient_id, order_id, appointment_id
     * @return int|false  the new notification_id
     */
    public function add(string $channel, string $type, string $recipient, string $message, array $links)
    {
        try {
            $stmt = $this->conn->prepare(
                "INSERT INTO co_notifications
                    (channel, notif_type, recipient, message, customer_id, patient_id, order_id, appointment_id, notif_status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Queued')"
            );
            $customerId    = $links['customer_id'] ?? null;
            $patientId     = $links['patient_id'] ?? null;
            $orderId       = $links['order_id'] ?? null;
            $appointmentId = $links['appointment_id'] ?? null;
            $stmt->bind_param('ssssiiii', $channel, $type, $recipient, $message,
                              $customerId, $patientId, $orderId, $appointmentId);
            $stmt->execute();
            $newId = $stmt->insert_id;
            $stmt->close();
            return $newId;
        } catch (mysqli_sql_exception $ex) {
            log_error('Notification add failed: ' . $ex->getMessage());
            return false;
        }
    }

    /** Save what happened when the message was sent (or tried). */
    public function setResult(int $notificationId, string $status, string $response): bool
    {
        $stmt = $this->conn->prepare(
            "UPDATE co_notifications
             SET notif_status = ?, provider_response = ?, sent_at = IF(? = 'Sent', NOW(), sent_at)
             WHERE notification_id = ?"
        );
        $stmt->bind_param('sssi', $status, $response, $status, $notificationId);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    /** One message. @return array|false */
    public function getById(int $notificationId)
    {
        $stmt = $this->conn->prepare('SELECT * FROM co_notifications WHERE notification_id = ?');
        $stmt->bind_param('i', $notificationId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ?: false;
    }

    /**
     * Emails that are still waiting (saved while email was not set up yet),
     * oldest first, so they can be sent automatically once it is.
     */
    public function getWaitingEmails(int $limit): array
    {
        $stmt = $this->conn->prepare(
            "SELECT * FROM co_notifications
             WHERE channel = 'Email' AND notif_status = 'Queued'
             ORDER BY notification_id
             LIMIT ?"
        );
        $stmt->bind_param('i', $limit);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    // =================================================================
    // Who to send to
    // =================================================================

    /**
     * An appointment with the person's first name, phone and email.
     * A patient folder's details are used first; for an online booking
     * without a folder, the customer account's details are used.
     * @return array|false
     */
    public function getAppointmentContact(int $appointmentId)
    {
        $stmt = $this->conn->prepare(
            'SELECT a.appointment_id, a.appointment_date, a.appointment_time, a.appointment_status,
                    a.customer_id, a.patient_id, a.visit_type, a.meeting_link, a.notify_email, a.notify_whatsapp,
                    COALESCE(pt.patient_fname, c.customer_fname)   AS first_name,
                    COALESCE(pt.patient_contact, c.customer_contact) AS phone,
                    COALESCE(c.customer_email, pt.patient_email)   AS email
             FROM co_appointments a
             LEFT JOIN co_patients pt ON pt.patient_id = a.patient_id
             LEFT JOIN co_customer c  ON c.customer_id = a.customer_id
             WHERE a.appointment_id = ?'
        );
        $stmt->bind_param('i', $appointmentId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ?: false;
    }

    /**
     * An order with the buyer's first name, phone and email, and how much
     * is still owed (successful payments only).
     * @return array|false
     */
    public function getOrderContact(int $orderId)
    {
        $stmt = $this->conn->prepare(
            "SELECT o.order_id, o.invoice_no, o.order_status, o.order_total, o.delivery_method,
                    o.customer_id, o.patient_id,
                    COALESCE(c.customer_fname, pt.patient_fname, SUBSTRING_INDEX(o.guest_name, ' ', 1)) AS first_name,
                    COALESCE(c.customer_contact, pt.patient_contact, o.guest_phone) AS phone,
                    COALESCE(c.customer_email, pt.patient_email, o.guest_email)     AS email,
                    (SELECT COALESCE(SUM(p.amt), 0) FROM co_payment p
                     WHERE p.order_id = o.order_id AND p.pay_status = 'Success') AS amount_paid
             FROM co_orders o
             LEFT JOIN co_customer c  ON c.customer_id = o.customer_id
             LEFT JOIN co_patients pt ON pt.patient_id = o.patient_id
             WHERE o.order_id = ?"
        );
        $stmt->bind_param('i', $orderId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ?: false;
    }

    /**
     * Appointments on a day that still need a reminder: booked or
     * confirmed, and no reminder saved for them yet (a reminder waiting to
     * be sent by hand counts, so staff are not given the same one twice).
     * @return array appointment ids
     */
    public function getAppointmentsToRemind(string $date): array
    {
        $stmt = $this->conn->prepare(
            "SELECT a.appointment_id
             FROM co_appointments a
             WHERE a.appointment_date = ?
               AND a.appointment_status IN ('Booked', 'Confirmed')
               AND NOT EXISTS (
                   SELECT 1 FROM co_notifications n
                   WHERE n.appointment_id = a.appointment_id
                     AND n.notif_type = 'appointment_reminder'
                     AND n.notif_status IN ('Sent', 'Queued'))
             ORDER BY a.appointment_time"
        );
        $stmt->bind_param('s', $date);
        $stmt->execute();
        $ids = array_map('intval', array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC), 'appointment_id'));
        $stmt->close();
        return $ids;
    }

    // =================================================================
    // The Messages page (staff)
    // =================================================================

    /**
     * Messages, newest first, with the person's name.
     * @param string $status  '' for all, or Queued / Sent / Failed
     */
    public function getMessages(string $status, int $limit, int $offset): array
    {
        $sql = 'SELECT n.*,
                       COALESCE(CONCAT(pt.patient_fname, \' \', pt.patient_lname),
                                CONCAT(c.customer_fname, \' \', c.customer_lname)) AS person_name,
                       o.invoice_no
                FROM co_notifications n
                LEFT JOIN co_patients pt ON pt.patient_id = n.patient_id
                LEFT JOIN co_customer c  ON c.customer_id = n.customer_id
                LEFT JOIN co_orders o    ON o.order_id = n.order_id';
        $types  = '';
        $params = [];
        if ($status !== '') {
            $sql .= ' WHERE n.notif_status = ?';
            $types .= 's';
            $params[] = $status;
        }
        $sql .= ' ORDER BY n.notification_id DESC LIMIT ? OFFSET ?';
        $types .= 'ii';
        array_push($params, $limit, $offset);

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    /** How many messages have each status, e.g. ['Queued' => 3, 'Sent' => 20]. */
    public function countByStatus(): array
    {
        $counts = ['Queued' => 0, 'Sent' => 0, 'Failed' => 0];
        $result = $this->conn->query('SELECT notif_status, COUNT(*) AS n FROM co_notifications GROUP BY notif_status');
        foreach ($result->fetch_all(MYSQLI_ASSOC) as $row) {
            $counts[$row['notif_status']] = (int) $row['n'];
        }
        return $counts;
    }
}
