<?php
// Model: all SQL for co_contact_messages (the Contact page form).
require_once __DIR__ . '/../core/db_class.php';

class ContactClass extends Database
{
    /** @param array $m sender_name, sender_phone, sender_email, subject, message, customer_id @return int|false */
    public function addMessage(array $m)
    {
        try {
            $stmt = $this->conn->prepare(
                'INSERT INTO co_contact_messages (sender_name, sender_phone, sender_email, subject, message, customer_id)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $stmt->bind_param('sssssi', $m['sender_name'], $m['sender_phone'], $m['sender_email'],
                              $m['subject'], $m['message'], $m['customer_id']);
            $stmt->execute();
            $newId = $stmt->insert_id;
            $stmt->close();
            return $newId;
        } catch (mysqli_sql_exception $ex) {
            log_error('addMessage failed: ' . $ex->getMessage());
            return false;
        }
    }

    /** Messages, newest first. @param bool $handled false = still to answer */
    public function getMessages(bool $handled, int $limit = 100): array
    {
        $stmt = $this->conn->prepare(
            'SELECT m.*, s.staff_fname, s.staff_lname
             FROM co_contact_messages m
             LEFT JOIN co_staff s ON s.staff_id = m.handled_by
             WHERE m.is_handled = ?
             ORDER BY m.message_id DESC
             LIMIT ?'
        );
        $flag = $handled ? 1 : 0;
        $stmt->bind_param('ii', $flag, $limit);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    public function countUnhandled(): int
    {
        return (int) $this->conn->query('SELECT COUNT(*) FROM co_contact_messages WHERE is_handled = 0')->fetch_row()[0];
    }

    /** Mark a message answered. Only changes it once. @return bool true if it changed */
    public function markHandled(int $messageId, int $staffId): bool
    {
        $stmt = $this->conn->prepare(
            'UPDATE co_contact_messages SET is_handled = 1, handled_by = ?, handled_at = NOW()
             WHERE message_id = ? AND is_handled = 0'
        );
        $stmt->bind_param('ii', $staffId, $messageId);
        $stmt->execute();
        $changed = $stmt->affected_rows === 1;
        $stmt->close();
        return $changed;
    }
}
