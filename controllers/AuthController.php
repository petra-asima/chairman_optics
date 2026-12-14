<?php
require_once __DIR__ . '/StaffController.php';
require_once __DIR__ . '/CustomerController.php';
require_once __DIR__ . '/../classes/AuditClass.php';

class AuthController
{
    // Wrong passwords allowed in LOCK_SECONDS before the login is paused:
    // for one email from one place, for one email from anywhere, and for one
    // place (higher, because many people in Ghana share one IP address)
    private const MAX_EMAIL_AND_IP = 5;
    private const MAX_EMAIL        = 20;
    private const MAX_IP           = 50;
    private const LOCK_SECONDS     = 900;

    private const LOCKED = 'Too many wrong passwords. Please wait 15 minutes and try again.';

    private const DUMMY_HASH = '$2y$10$tNj0rQ.3mKnWdDAmnn5ym.kNdhfbmUFwrAj4Fm5qfJtxhQPurOG/a';

    /**
     * Check an email and password.
     * @return array ['success' => true, 'type' => 'staff' or 'customer', 'user' => row]
     *               or ['success' => false, 'message' => text]
     */
    public function login(string $email, string $pass): array
    {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $pass === '') {
            return ['success' => false, 'message' => 'Enter a valid email address and your password.'];
        }

        $here = $email . '|' . client_ip();
        if (too_many_tries('login', $here, self::MAX_EMAIL_AND_IP, self::LOCK_SECONDS)
            || too_many_tries('login-email', $email, self::MAX_EMAIL, self::LOCK_SECONDS)
            || too_many_tries('login-ip', client_ip(), self::MAX_IP, self::LOCK_SECONDS)) {
            return ['success' => false, 'message' => self::LOCKED];
        }

        $staff = (new StaffController())->login($email, $pass);
        if ($staff['success']) {
            clear_tries('login', $here);
            return ['success' => true, 'type' => 'staff', 'user' => $staff['staff']];
        }
        if ($staff['blocked']) {
            return ['success' => false, 'message' => $staff['message']];
        }

        $customers = new CustomerController();
        $customer  = $customers->login($email, $pass);
        if (!isset($customer['error'])) {
            clear_tries('login', $here);
            return ['success' => true, 'type' => 'customer', 'user' => $customer];
        }

        $isCustomer = $customers->emailExists($email);
        if ($staff['staff_id'] === null && !$isCustomer) {
            password_verify($pass, self::DUMMY_HASH);
        }
        if ($staff['staff_id'] !== null || !$isCustomer) {
            (new AuditClass())->log($staff['staff_id'], 'LOGIN_FAILED', 'Failed login for ' . $email);
        }

        add_try('login', $here);
        add_try('login-email', $email);
        add_try('login-ip', client_ip());
        if (too_many_tries('login', $here, self::MAX_EMAIL_AND_IP, self::LOCK_SECONDS)) {
            (new AuditClass())->log($staff['staff_id'], 'LOGIN_LOCKED', 'Login paused for 15 minutes after '
                . self::MAX_EMAIL_AND_IP . ' wrong passwords for ' . $email);
            return ['success' => false, 'message' => self::LOCKED];
        }

        return ['success' => false, 'message' => 'Incorrect email or password.'];
    }
}
