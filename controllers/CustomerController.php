<?php
// Controller: validates customer data, then calls the CustomerClass model.
require_once __DIR__ . '/../classes/CustomerClass.php';
require_once __DIR__ . '/../classes/StaffClass.php';

class CustomerController
{
    private $customer;

    public function __construct()
    {
        $this->customer = new CustomerClass();
    }

    /**
     * Check the personal details: names, gender, email and phone.
     * Used by registration and by Edit Account, so the rules are the same.
     * @return array  field name => error message
     */
    private function checkDetails(array $data): array
    {
        $errors = [];
        $namePattern = "/^[A-Za-z][A-Za-z' -]{1,49}$/";

        if (!preg_match($namePattern, $data['fname'])) {
            $errors['fname'] = 'Enter your first name using letters only.';
        }
        if (!preg_match($namePattern, $data['lname'])) {
            $errors['lname'] = 'Enter your surname using letters only.';
        }
        if (!in_array($data['gender'], GENDERS, true)) {
            $errors['gender'] = 'Please select a gender.';
        }
        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL) || strlen($data['email']) > 100) {
            $errors['email'] = 'Enter a valid email address.';
        }
        if (!preg_match('/^(\+233|0)[235][0-9]{8}$/', $data['contact'])) {
            $errors['contact'] = 'Enter a valid Ghana phone number, for example 024 123 4567.';
        }
        return $errors;
    }

    /**
     * Check the current password before an important change. Only a few
     * wrong tries are allowed, in case someone finds an open account.
     * @return string  the error to show, or '' when the password is right
     */
    private function currentPasswordError(int $customerId, string $password, string $message): string
    {
        if (too_many_tries('confirm-pass', (string) $customerId, 5, 900)) {
            return 'Too many wrong passwords. Please wait 15 minutes and try again.';
        }
        if (!password_verify($password, (string) $this->customer->getPasswordHash($customerId))) {
            add_try('confirm-pass', (string) $customerId);
            return $message;
        }
        return '';
    }

    /**
     * Check every registration field.
     * @return array  field name => error message (empty when all is fine)
     */
    public function validateRegistration(array $data): array
    {
        $errors = $this->checkDetails($data);

        $problem = password_problem($data['password'], $data['email']);
        if ($problem !== '') {
            $errors['password'] = $problem;
        }
        if ($data['password'] !== $data['confirm']) {
            $errors['confirm'] = 'The passwords do not match.';
        }

        return $errors;
    }

    // =================================================================
    // My account: edit details, change password, delete account
    // =================================================================

    /**
     * Update the customer's own details.
     * Changing the email (the login name) needs the current password.
     * @param array $data  fname, lname, gender, email, contact, current_pass
     * @return array success + the new name and email for the session, or errors
     */
    public function updateAccount(int $customerId, array $data): array
    {
        $current = $this->customer->getCustomerById($customerId);
        if (!$current) {
            return ['success' => false, 'errors' => ['form' => 'Your account was not found.']];
        }

        $errors = $this->checkDetails($data);

        $emailChanged = $data['email'] !== strtolower($current['customer_email']);
        if ($emailChanged && empty($errors['email'])) {
            $passError = $this->currentPasswordError($customerId, $data['current_pass'], 'To change your email, enter your current password.');
            if ($passError !== '') {
                $errors['current_pass'] = $passError;
            } elseif ($this->customer->emailUsedByOther($data['email'], $customerId) || (new StaffClass())->emailExists($data['email'])) {
                $errors['email'] = 'Another account already uses this email.';
            }
        }
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        $contact = preg_replace('/^0/', '+233', $data['contact']);
        if (!$this->customer->updateCustomer($customerId, $data['fname'], $data['lname'], $data['gender'],
                                             $data['email'], $contact)) {
            return ['success' => false, 'errors' => ['form' => "We couldn't save your changes. Please try again."]];
        }

        return ['success' => true, 'fname' => $data['fname'], 'email' => $data['email'],
                'message' => 'Your details have been saved.'];
    }

    /**
     * Change the password: the current one must be right, and the new one strong.
     */
    public function changePassword(int $customerId, string $currentPass, string $newPass, string $confirm): array
    {
        $errors = [];
        $passError = $this->currentPasswordError($customerId, $currentPass, 'Your current password is not correct.');
        if ($passError !== '') {
            $errors['current_pass'] = $passError;
        }
        $problem = password_problem($newPass, (string) ($this->customer->getCustomerById($customerId)['customer_email'] ?? ''));
        if ($problem !== '') {
            $errors['new_pass'] = $problem;
        } elseif ($newPass === $currentPass) {
            $errors['new_pass'] = 'Choose a password different from your current one.';
        }
        if ($newPass !== $confirm) {
            $errors['confirm_pass'] = 'The new passwords do not match.';
        }
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        if (!$this->customer->changePassword($customerId, password_hash($newPass, PASSWORD_DEFAULT))) {
            return ['success' => false, 'errors' => ['form' => "We couldn't change your password. Please try again."]];
        }
        require_once __DIR__ . '/../classes/AuditClass.php';
        (new AuditClass())->log(null, 'PASSWORD_CHANGED', 'Customer #' . $customerId . ' changed their password',
                                'co_customer', $customerId);
        return ['success' => true, 'message' => 'Your password has been changed. Other devices have been logged out.'];
    }

    /**
     * Delete the customer's account after checking their password and that
     * they typed DELETE. Not allowed while an order is still in progress.
     */
    public function deleteAccount(int $customerId, string $password, string $typed): array
    {
        $errors = [];
        $passError = $this->currentPasswordError($customerId, $password, 'Your password is not correct.');
        if ($passError !== '') {
            $errors['password'] = $passError;
        }
        if ($typed !== 'DELETE') {
            $errors['confirm_text'] = 'Type DELETE in capital letters to confirm.';
        }
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        $open = $this->customer->countOpenOrders($customerId);
        if ($open > 0) {
            return ['success' => false,
                    'errors'  => ['form' => 'You have ' . $open . ' order(s) still in progress. Your account can be deleted once they are delivered or cancelled.']];
        }

        if (!$this->customer->deleteCustomer($customerId)) {
            return ['success' => false, 'errors' => ['form' => "We couldn't delete your account. Please try again."]];
        }

        // Recorded without a staff member: the customer did this themselves
        require_once __DIR__ . '/../classes/AuditClass.php';
        (new AuditClass())->log(null, 'ACCOUNT_DELETED', 'Customer #' . $customerId . ' deleted their own online account',
                                'co_customer', $customerId);

        return ['success' => true, 'message' => 'Your account has been deleted. Thank you for shopping with us.'];
    }

    /** How many orders are still in progress (shown on the delete page). */
    public function countOpenOrders(int $customerId): int
    {
        return $this->customer->countOpenOrders($customerId);
    }

    /**
     * Register a new customer.
     * @return array ['success' => true, 'customer_id' => N] or ['success' => false, 'errors' => [...]]
     */
    public function register(array $data): array
    {
        $errors = $this->validateRegistration($data);
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        // Everybody logs in on one page, so a staff email cannot be a customer too
        if ($this->emailExists($data['email']) || (new StaffClass())->emailExists($data['email'])) {
            return ['success' => false,
                    'errors'  => ['email' => 'An account with this email already exists. Please log in.']];
        }

        // Save every phone number the same way: 0241234567 becomes +233241234567
        $contact = preg_replace('/^0/', '+233', $data['contact']);
        $hash    = password_hash($data['password'], PASSWORD_DEFAULT);

        $newId = $this->customer->addCustomer(
            $data['fname'], $data['lname'], $data['gender'],
            $data['email'], $contact, $hash
        );

        if ($newId === false) {
            return ['success' => false,
                    'errors'  => ['form' => "We couldn't create your account. Please try again."]];
        }

        return ['success' => true, 'customer_id' => $newId];
    }

    /**
     * Log a customer in.
     * @return array the customer row on success, or ['error' => '...'] on failure
     */
    public function login(string $email, string $pass): array
    {
        $customer = $this->customer->login($email, $pass);

        if ($customer === false) {
            return ['error' => 'Incorrect email or password.'];
        }
        return $customer;
    }

    /** Is this email already a customer account? */
    public function emailExists(string $email): bool
    {
        return $this->customer->emailExists($email);
    }

    /** One customer's details, or false. */
    public function getCustomerById(int $id)
    {
        return $this->customer->getCustomerById($id);
    }
}