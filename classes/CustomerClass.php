<?php
// Model: all SQL for the co_customer table lives here.
// All Chairman Optics tables start with co_ so they can share a
// database with other projects without name clashes.
require_once __DIR__ . '/../core/db_class.php';

class CustomerClass extends Database
{
    /**
     * Is this email already registered?
     * @return bool
     */
    public function emailExists(string $email): bool
    {
        $stmt = $this->conn->prepare('SELECT customer_id FROM co_customer WHERE customer_email = ?');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $stmt->store_result();
        $exists = $stmt->num_rows > 0;
        $stmt->close();
        return $exists;
    }

    /**
     * Insert a new customer. $hash must already be made with password_hash().
     * @return int|false  the new customer_id, or false if the insert failed
     */
    public function addCustomer(string $fname, string $lname, string $gender,
                                string $email, string $contact, string $hash)
    {
        try {
            $stmt = $this->conn->prepare(
                'INSERT INTO co_customer
                    (customer_fname, customer_lname, customer_gender,
                     customer_email, customer_contact, customer_pass)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $stmt->bind_param('ssssss', $fname, $lname, $gender, $email, $contact, $hash);
            $stmt->execute();
            $newId = $stmt->insert_id;
            $stmt->close();
            return $newId;
        } catch (mysqli_sql_exception $ex) {
            log_error('addCustomer failed: ' . $ex->getMessage());
            return false;
        }
    }

    /**
     * One customer row by email (includes the password hash, for login only).
     * @return array|false
     */
    public function getCustomerByEmail(string $email)
    {
        $stmt = $this->conn->prepare('SELECT * FROM co_customer WHERE customer_email = ?');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ?: false;
    }

    /**
     * Find the customer, then check the password with password_verify().
     * @return array|false  the customer row on success, false on failure
     */
    public function login(string $email, string $pass)
    {
        $row = $this->getCustomerByEmail($email);

        if ($row && password_verify($pass, $row['customer_pass'])) {
            return $row;
        }
        return false;
    }

    /**
     * One customer's details by id. The password hash is not selected.
     * @return array|false
     */
    public function getCustomerById(int $id)
    {
        $stmt = $this->conn->prepare(
            'SELECT customer_id, customer_fname, customer_lname, customer_gender,
                    customer_email, customer_contact, date_created
             FROM co_customer WHERE customer_id = ?'
        );
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ?: false;
    }

    /** Is this email used by a DIFFERENT customer? (for changing email) */
    public function emailUsedByOther(string $email, int $customerId): bool
    {
        $stmt = $this->conn->prepare('SELECT customer_id FROM co_customer WHERE customer_email = ? AND customer_id <> ?');
        $stmt->bind_param('si', $email, $customerId);
        $stmt->execute();
        $stmt->store_result();
        $used = $stmt->num_rows > 0;
        $stmt->close();
        return $used;
    }

    /** The password hash, only to check the current password. @return string|false */
    public function getPasswordHash(int $customerId)
    {
        $stmt = $this->conn->prepare('SELECT customer_pass FROM co_customer WHERE customer_id = ?');
        $stmt->bind_param('i', $customerId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ? $row['customer_pass'] : false;
    }

    /** Update a customer's own details (not the password). */
    public function updateCustomer(int $customerId, string $fname, string $lname, string $gender,
                                   string $email, string $contact): bool
    {
        try {
            $stmt = $this->conn->prepare(
                'UPDATE co_customer
                 SET customer_fname = ?, customer_lname = ?, customer_gender = ?, customer_email = ?, customer_contact = ?
                 WHERE customer_id = ?'
            );
            $stmt->bind_param('sssssi', $fname, $lname, $gender, $email, $contact, $customerId);
            $ok = $stmt->execute();
            $stmt->close();
            return $ok;
        } catch (mysqli_sql_exception $ex) {
            log_error('updateCustomer failed: ' . $ex->getMessage());
            return false;
        }
    }

    /** Save a new password. $hash must already be made with password_hash(). */
    public function changePassword(int $customerId, string $hash): bool
    {
        $stmt = $this->conn->prepare('UPDATE co_customer SET customer_pass = ? WHERE customer_id = ?');
        $stmt->bind_param('si', $hash, $customerId);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    /**
     * How many of this customer's orders are still being worked on
     * (not yet Delivered or Cancelled). An account with orders in
     * progress cannot be deleted.
     */
    public function countOpenOrders(int $customerId): int
    {
        $stmt = $this->conn->prepare(
            "SELECT COUNT(*) AS total FROM co_orders
             WHERE customer_id = ? AND order_status NOT IN ('Delivered', 'Cancelled')"
        );
        $stmt->bind_param('i', $customerId);
        $stmt->execute();
        $total = (int) $stmt->get_result()->fetch_assoc()['total'];
        $stmt->close();
        return $total;
    }

    /**
     * Delete a customer's account, in one transaction:
     *   1. upcoming appointments are cancelled (so the clinic does not wait for them)
     *   2. the customer row is deleted
     * The database then keeps their orders, payments and patient folder but
     * unlinks them (ON DELETE SET NULL), because the shop's accounts and
     * clinical records must stay complete. Their cart is removed (CASCADE).
     */
    public function deleteCustomer(int $customerId): bool
    {
        $this->conn->begin_transaction();
        try {
            $stmt = $this->conn->prepare(
                "UPDATE co_appointments SET appointment_status = 'Cancelled'
                 WHERE customer_id = ? AND appointment_status IN ('Booked', 'Confirmed')
                   AND appointment_date >= CURDATE()"
            );
            $stmt->bind_param('i', $customerId);
            $stmt->execute();
            $stmt->close();

            $stmt = $this->conn->prepare('DELETE FROM co_customer WHERE customer_id = ?');
            $stmt->bind_param('i', $customerId);
            $stmt->execute();
            $deleted = $stmt->affected_rows === 1;
            $stmt->close();

            $this->conn->commit();
            return $deleted;
        } catch (mysqli_sql_exception $ex) {
            $this->conn->rollback();
            log_error('deleteCustomer failed: ' . $ex->getMessage());
            return false;
        }
    }
}