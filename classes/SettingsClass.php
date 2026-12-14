<?php
require_once __DIR__ . '/../core/db_class.php';

class SettingsClass extends Database
{
    public function getAll(): array
    {
        $values = [];
        $result = $this->conn->query('SELECT setting_key, setting_value FROM co_settings');
        foreach ($result->fetch_all(MYSQLI_ASSOC) as $row) {
            $values[$row['setting_key']] = $row['setting_value'];
        }
        return $values;
    }

    public function getLastChange()
    {
        $result = $this->conn->query(
            'SELECT st.updated_at, s.staff_fname, s.staff_lname
             FROM co_settings st
             LEFT JOIN co_staff s ON s.staff_id = st.updated_by
             ORDER BY st.updated_at DESC
             LIMIT 1'
        );
        return $result->fetch_assoc() ?: false;
    }

    /**
     * Save several settings at once, in one transaction, so a tab is
     * never left half-saved.
     * "ON DUPLICATE KEY UPDATE" adds the row the first time and changes it after.
     */
    public function saveMany(array $values, int $staffId): bool
    {
        $this->conn->begin_transaction();
        try {
            $stmt = $this->conn->prepare(
                'INSERT INTO co_settings (setting_key, setting_value, updated_by)
                 VALUES (?, ?, ?)
                 ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_by = VALUES(updated_by)'
            );
            foreach ($values as $key => $value) {
                $stmt->bind_param('ssi', $key, $value, $staffId);
                $stmt->execute();
            }
            $stmt->close();
            $this->conn->commit();
            return true;
        } catch (mysqli_sql_exception $ex) {
            $this->conn->rollback();
            log_error('Saving settings failed: ' . $ex->getMessage());
            return false;
        }
    }
}
