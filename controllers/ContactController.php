<?php
// Controller: the Contact page form, and the front desk's list of enquiries.
// Spam protection without a third-party CAPTCHA:
//  - a hidden "website" box that people never see but spam robots fill in
//  - one message per visitor every MIN_SECONDS_BETWEEN seconds
require_once __DIR__ . '/../classes/ContactClass.php';
require_once __DIR__ . '/../classes/AuditClass.php';

class ContactController
{
    public const SUBJECTS = ['Eye exam or appointment', 'Glasses or lenses', 'An order I placed', 'Prices', 'Something else'];
    private const MIN_SECONDS_BETWEEN = 60;

    private $contact;

    public function __construct()
    {
        $this->contact = new ContactClass();
    }

    /**
     * Check and save a message from the Contact page.
     * @param array $data  sender_name, sender_phone, sender_email, subject, message, website (the trap)
     * @param int|null $lastSentAt  when this visitor last sent one (from the session)
     * @return array ['success' => true, 'message'] or ['success' => false, 'errors']
     */
    public function sendMessage(array $data, ?int $customerId, ?int $lastSentAt): array
    {
        // A robot filled in the hidden box: pretend it worked, save nothing
        if ($data['website'] !== '') {
            return ['success' => true, 'saved' => false, 'message' => 'Thank you. We will get back to you soon.'];
        }
        if ($lastSentAt !== null && time() - $lastSentAt < self::MIN_SECONDS_BETWEEN) {
            return ['success' => false, 'errors' => ['form' => 'You have just sent a message. Please wait a minute before sending another.']];
        }

        $errors = [];
        if (mb_strlen($data['sender_name']) < 2 || mb_strlen($data['sender_name']) > 100) {
            $errors['sender_name'] = 'Please enter your name.';
        }
        if ($data['sender_phone'] === '' && $data['sender_email'] === '') {
            $errors['sender_phone'] = 'Please give a phone number or an email address so we can reply.';
        }
        if ($data['sender_phone'] !== '' && !preg_match('/^(\+233|0)[235][0-9]{8}$/', $data['sender_phone'])) {
            $errors['sender_phone'] = 'Enter a Ghana phone number, e.g. 0241234567.';
        }
        if ($data['sender_email'] !== '' && (!filter_var($data['sender_email'], FILTER_VALIDATE_EMAIL) || strlen($data['sender_email']) > 100)) {
            $errors['sender_email'] = 'Enter a valid email address.';
        }
        if (!in_array($data['subject'], self::SUBJECTS, true)) {
            $errors['subject'] = 'Choose what your message is about.';
        }
        if (mb_strlen($data['message']) < 10 || mb_strlen($data['message']) > 2000) {
            $errors['message'] = 'Please write a message of 10 to 2000 characters.';
        }
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        $saved = $this->contact->addMessage([
            'sender_name'  => $data['sender_name'],
            'sender_phone' => $data['sender_phone'] !== '' ? preg_replace('/^0/', '+233', $data['sender_phone']) : null,
            'sender_email' => $data['sender_email'] !== '' ? $data['sender_email'] : null,
            'subject'      => $data['subject'],
            'message'      => $data['message'],
            'customer_id'  => $customerId,
        ]);
        if ($saved === false) {
            return ['success' => false, 'errors' => ['form' => "We couldn't send your message. Please call us on " . SITE_PHONE . '.']];
        }
        return ['success' => true, 'saved' => true,
                'message' => 'Thank you, ' . $data['sender_name'] . '. Your message has been sent and we will get back to you soon.'];
    }

    // ---------- Staff ----------

    public function getEnquiries(bool $handled): array
    {
        return $this->contact->getMessages($handled);
    }

    public function countUnhandled(): int
    {
        return $this->contact->countUnhandled();
    }

    public function markHandled(int $messageId, int $staffId): array
    {
        if (!$this->contact->markHandled($messageId, $staffId)) {
            return ['success' => false, 'message' => 'That enquiry was already marked as answered.'];
        }
        (new AuditClass())->log($staffId, 'UPDATE', 'Marked website enquiry #' . $messageId . ' as answered',
                                'co_contact_messages', $messageId);
        return ['success' => true, 'message' => 'Enquiry #' . $messageId . ' marked as answered.'];
    }
}
