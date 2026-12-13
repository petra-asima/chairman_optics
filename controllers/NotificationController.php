<?php
// Controller: writes and sends the SMS, WhatsApp and email messages.
//
// When messages go out:
//   appointmentBooked() - an eye exam is booked (online, or by phone at the desk):
//                         by email and/or WhatsApp, as the customer chose
//   sendReminders()     - the day before each appointment (cron, or a button),
//                         the same way as the confirmation
//   orderPlaced()       - an online order is paid (email with a tracking link)
//   orderReady()        - glasses are Ready for collection or delivery
//
// Every message is saved in co_notifications FIRST, then sent, then marked
// Sent, Queued (waiting to be sent by hand) or Failed. Sending never stops
// the page that triggered it: if anything goes wrong it is only logged,
// so a customer's booking or payment always goes through.
require_once __DIR__ . '/../classes/NotificationClass.php';
require_once __DIR__ . '/../classes/AuditClass.php';
require_once __DIR__ . '/../core/mailer.php';
require_once __DIR__ . '/../core/sms_sender.php';
require_once __DIR__ . '/AppointmentController.php';

class NotificationController
{
    // Email subject for each kind of message (also used when trying again)
    private const SUBJECTS = [
        'appointment_booked'   => 'Your eye exam is booked',
        'appointment_reminder' => 'Reminder: your eye exam is tomorrow',
        'order_placed'         => 'We have your order',
        'order_ready'          => 'Your order is ready',
        'general'              => 'A message from us',
    ];

    // Short labels for the Messages page
    public const TYPE_LABELS = [
        'appointment_booked'   => 'Booking confirmed',
        'appointment_reminder' => 'Appointment reminder',
        'order_placed'         => 'Order received',
        'order_ready'          => 'Order ready',
        'general'              => 'Message',
    ];

    public const PER_PAGE = 30;

    private $notification;

    public function __construct()
    {
        $this->notification = new NotificationClass();
    }

    // =================================================================
    // The events
    // =================================================================

    /** An eye exam was booked: confirm it by SMS and email. */
    public function appointmentBooked(int $appointmentId): void
    {
        try {
            $a = $this->notification->getAppointmentContact($appointmentId);
            if (!$a) {
                return;
            }
            $when   = $this->appointmentWhen($a);
            $online = $a['visit_type'] === 'Online';
            $what   = $online ? 'online video consultation with ' : 'eye exam at ';
            $sms  = 'Hi ' . $a['first_name'] . ', your ' . $what . SITE_NAME . ' is booked for ' . $when . '.'
                  . ($online ? ' We will video call you on WhatsApp.' : '')
                  . ' To change it, call ' . SITE_PHONE . '.';
            $text = 'Hi ' . $a['first_name'] . ",\n\n"
                  . 'Your ' . $what . SITE_NAME . ' is booked for ' . $when . ".\n\n"
                  . ($online
                      ? 'We will video call you on WhatsApp at this time, or send you a link to join (it appears in My Appointments 15 minutes before the start). '
                        . 'Please have your current glasses and any prescription with you.'
                      : 'Where: ' . SITE_ADDRESS . "\n\n" . 'Please bring your current glasses and any prescription you have.')
                  . "\n\n" . 'To change or cancel, call us on ' . SITE_PHONE . ' or visit My Appointments:' . "\n"
                  . site_link('views/account/my_appointments.php');
            $this->sendChosen($a, 'appointment_booked', $sms, $text, ['appointment_id' => $appointmentId]);
        } catch (Throwable $ex) {
            log_error('appointmentBooked notification failed: ' . $ex->getMessage());
        }
    }

    /**
     * Send the reminders for one day (tomorrow by default).
     * Safe to run more than once: appointments already reminded are skipped.
     * @return array ['appointments' => N, 'Sent' => N, 'Queued' => N, 'Failed' => N]
     */
    public function sendReminders(?string $date = null): array
    {
        $date   = $date ?? date('Y-m-d', strtotime('+1 day'));
        $totals = ['appointments' => 0, 'Sent' => 0, 'Queued' => 0, 'Failed' => 0];

        foreach ($this->notification->getAppointmentsToRemind($date) as $appointmentId) {
            try {
                $a = $this->notification->getAppointmentContact($appointmentId);
                if (!$a) {
                    continue;
                }
                $when   = $this->appointmentWhen($a);
                $online = $a['visit_type'] === 'Online';
                $what   = $online ? 'online video consultation with ' : 'eye exam at ';
                $sms  = 'Hi ' . $a['first_name'] . ', a reminder of your ' . $what . SITE_NAME . ' tomorrow, '
                      . $when . '.' . ($online ? ' We will video call you on WhatsApp.' : '') . ' To change it, call ' . SITE_PHONE . '.';
                $text = 'Hi ' . $a['first_name'] . ",\n\n"
                      . 'This is a reminder of your ' . $what . SITE_NAME . ' tomorrow, ' . $when . ".\n\n"
                      . ($online ? 'We will video call you on WhatsApp, or you can join from My Appointments.' : 'Where: ' . SITE_ADDRESS) . "\n\n"
                      . 'If you cannot make it, please call us on ' . SITE_PHONE . ' so we can give the time to someone else.';

                $totals['appointments']++;
                foreach ($this->sendChosen($a, 'appointment_reminder', $sms, $text, ['appointment_id' => $appointmentId]) as $status) {
                    $totals[$status]++;
                }
            } catch (Throwable $ex) {
                log_error('Reminder for appointment ' . $appointmentId . ' failed: ' . $ex->getMessage());
            }
        }
        return $totals;
    }

    /** An online order was paid: email a receipt note with a tracking link. */
    public function orderPlaced(int $orderId): void
    {
        try {
            $o = $this->notification->getOrderContact($orderId);
            if (!$o || !$o['email']) {
                return;
            }
            // An account holder follows the order in My Orders; a guest uses
            // Track an Order with the invoice number and phone number
            $track = $o['customer_id'] !== null
                ? 'Follow its progress here:' . "\n" . site_link('views/track_order.php?order=' . $orderId)
                : 'To follow its progress, use Track an Order with your order number ' . $o['invoice_no']
                  . ' and your phone number:' . "\n" . site_link('views/track_order.php');
            $text = 'Hi ' . $o['first_name'] . ",\n\n"
                  . 'Thank you for your order ' . $o['invoice_no'] . ' (' . $this->cedis($o['order_total']) . ', paid). '
                  . 'We will let you know as soon as it is ready.' . "\n\n"
                  . 'Your invoice is attached to this email.' . "\n\n"
                  . $track;
            $this->deliver('Email', 'order_placed', $o['email'], $o['first_name'], $text, $this->orderLinks($o),
                           $this->invoiceAttachment($orderId));
        } catch (Throwable $ex) {
            log_error('orderPlaced notification failed: ' . $ex->getMessage());
        }
    }

    /** An order is Ready: tell the customer by SMS and email. */
    public function orderReady(int $orderId): void
    {
        try {
            $o = $this->notification->getOrderContact($orderId);
            if (!$o) {
                return;
            }
            $balance = round((float) $o['order_total'] - (float) $o['amount_paid'], 2);
            $where   = $o['delivery_method'] === 'Delivery'
                ? 'is ready and will be delivered to you soon'
                : 'is ready for collection at ' . SITE_ADDRESS;
            $owed    = $balance > 0 ? ' Balance to pay: ' . $this->cedis($balance) . '.' : '';

            $sms  = 'Hi ' . $o['first_name'] . ', your order ' . $o['invoice_no'] . ' from ' . SITE_NAME . ' ' . $where . '.' . $owed;
            $text = 'Hi ' . $o['first_name'] . ",\n\n"
                  . 'Good news: your order ' . $o['invoice_no'] . ' ' . $where . '.' . $owed . "\n\n"
                  . 'Opening hours: ' . AppointmentController::openingHours()[0] . '. Questions? Call us on ' . SITE_PHONE . '.';
            $this->sendBoth($o, 'order_ready', $sms, $text, $this->orderLinks($o));
        } catch (Throwable $ex) {
            log_error('orderReady notification failed: ' . $ex->getMessage());
        }
    }

    // =================================================================
    // The Messages page (staff)
    // =================================================================

    /** Is each channel set up? For the notice at the top of the page. */
    public function getSetup(): array
    {
        return ['email' => mail_ready(), 'sms' => sms_provider()];
    }

    /** One page of messages. */
    public function getMessagesPage(array $get): array
    {
        $status = (string) ($get['status'] ?? '');
        if (!in_array($status, ['', 'Queued', 'Sent', 'Failed'], true)) {
            $status = '';
        }
        $counts = $this->notification->countByStatus();
        $total  = $status === '' ? array_sum($counts) : $counts[$status];
        $pages  = max(1, (int) ceil($total / self::PER_PAGE));
        $page   = min(max(1, (int) ($get['page'] ?? 1)), $pages);

        return [
            'status'   => $status,
            'counts'   => $counts,
            'page'     => $page,
            'pages'    => $pages,
            'messages' => $this->notification->getMessages($status, self::PER_PAGE, ($page - 1) * self::PER_PAGE),
            'due'      => count($this->notification->getAppointmentsToRemind(date('Y-m-d', strtotime('+1 day')))),
        ];
    }

    /**
     * Try a Failed message again (or a waiting email, once email is set up).
     * @return array ['success' => bool, 'message' => text]
     */
    public function retry(int $notificationId, int $staffId): array
    {
        $n = $this->notification->getById($notificationId);
        if (!$n) {
            return ['success' => false, 'message' => 'That message was not found.'];
        }
        $canRetry = $n['notif_status'] === 'Failed'
                 || ($n['notif_status'] === 'Queued' && $n['channel'] === 'Email' && mail_ready())
                 || ($n['notif_status'] === 'Queued' && $n['channel'] === 'SMS' && sms_provider() !== 'none');
        if (!$canRetry) {
            return ['success' => false, 'message' => 'This message cannot be sent again from here.'];
        }

        $result = $this->send($n['channel'], $n['notif_type'], $n['recipient'], '', $n['message']);
        $this->notification->setResult($notificationId, $result['status'], $result['response']);
        (new AuditClass())->log($staffId, 'UPDATE', 'Tried message #' . $notificationId . ' again: ' . $result['status'],
                                'co_notifications', $notificationId);

        $words = ['Sent' => 'was sent.', 'Queued' => 'is waiting to be sent by hand.', 'Failed' => 'failed again: '];
        return ['success' => $result['status'] !== 'Failed',
                'message' => 'Message #' . $notificationId . ' ' . $words[$result['status']]
                           . ($result['status'] === 'Failed' ? $result['response'] : '')];
    }

    /**
     * Send the emails that are still waiting (saved while email was not set
     * up). Emails are always automatic: nobody sends them by hand. This runs
     * when the Messages page opens and with the daily reminders, so a backlog
     * goes out by itself as soon as email is switched on. An order email gets
     * its invoice attached, as it would have the first time.
     * @return int how many were sent
     */
    public function sendWaitingEmails(int $limit = 20): int
    {
        if (!mail_ready()) {
            return 0;
        }
        $sent = 0;
        try {
            foreach ($this->notification->getWaitingEmails($limit) as $n) {
                $attachments = $n['notif_type'] === 'order_placed' && $n['order_id'] !== null
                    ? $this->invoiceAttachment((int) $n['order_id']) : [];
                $result = $this->send('Email', $n['notif_type'], $n['recipient'], '', $n['message'], $attachments);
                $this->notification->setResult((int) $n['notification_id'], $result['status'], $result['response']);
                if ($result['status'] === 'Sent') {
                    $sent++;
                } else {
                    break;   // the mail server is refusing: stop and try again next time
                }
            }
        } catch (Throwable $ex) {
            log_error('Sending waiting emails failed: ' . $ex->getMessage());
        }
        return $sent;
    }

    /** Staff sent a waiting WhatsApp or SMS message themselves, from the shop's phone. */
    public function markSentByHand(int $notificationId, int $staffId, string $staffName): array
    {
        $n = $this->notification->getById($notificationId);
        if (!$n || $n['notif_status'] === 'Sent') {
            return ['success' => false, 'message' => 'That message is not waiting to be sent.'];
        }
        // Emails are only ever sent by the system, never marked as sent by hand
        if ($n['channel'] === 'Email') {
            return ['success' => false, 'message' => 'Emails are sent automatically. This one goes out by itself once email is set up.'];
        }
        $this->notification->setResult($notificationId, 'Sent', 'Sent by hand by ' . $staffName);
        (new AuditClass())->log($staffId, 'UPDATE', 'Marked message #' . $notificationId . ' as sent by hand',
                                'co_notifications', $notificationId);
        return ['success' => true, 'message' => 'Message #' . $notificationId . ' marked as sent.'];
    }

    /** A WhatsApp "click to chat" link with the message typed in (free). */
    public static function whatsappLink(array $n): string
    {
        return 'https://wa.me/' . sms_number($n['recipient']) . '?text=' . rawurlencode($n['message']);
    }

    /** An sms: link that opens the phone's messages app with the text typed in. */
    public static function smsLink(array $n): string
    {
        return 'sms:+' . sms_number($n['recipient']) . '?body=' . rawurlencode($n['message']);
    }

    /** A mailto: link for an email (not used on the Messages page: emails are automatic). */
    public static function mailtoLink(array $n): string
    {
        $subject = self::SUBJECTS[$n['notif_type']] ?? self::SUBJECTS['general'];
        return 'mailto:' . rawurlencode($n['recipient']) . '?subject=' . rawurlencode($subject) . '&body=' . rawurlencode($n['message']);
    }

    // =================================================================
    // Helpers
    // =================================================================

    /**
     * Send the SMS to the phone and the email to the email address, when
     * the person has them.
     * @param array $person  first_name, phone, email, customer_id, patient_id
     * @return array the status of each message sent
     */
    private function sendBoth(array $person, string $type, string $sms, string $emailText, array $links): array
    {
        $links += ['customer_id' => $person['customer_id'], 'patient_id' => $person['patient_id']];
        $statuses = [];
        if (!empty($person['phone'])) {
            $statuses[] = $this->deliver('SMS', $type, $person['phone'], $person['first_name'], $sms, $links);
        }
        if (!empty($person['email'])) {
            $statuses[] = $this->deliver('Email', $type, $person['email'], $person['first_name'], $emailText, $links);
        }
        return $statuses;
    }

    /**
     * For appointments: send by the ways the customer chose when booking
     * (notify_email, notify_whatsapp), if we have that contact detail.
     * @return array the status of each message
     */
    private function sendChosen(array $person, string $type, string $shortText, string $emailText, array $links): array
    {
        $links += ['customer_id' => $person['customer_id'], 'patient_id' => $person['patient_id']];
        $statuses = [];
        if ((int) ($person['notify_whatsapp'] ?? 1) === 1 && !empty($person['phone'])) {
            $statuses[] = $this->deliver('WhatsApp', $type, $person['phone'], $person['first_name'], $shortText, $links);
        }
        if ((int) ($person['notify_email'] ?? 1) === 1 && !empty($person['email'])) {
            $statuses[] = $this->deliver('Email', $type, $person['email'], $person['first_name'], $emailText, $links);
        }
        return $statuses;
    }

    /**
     * Save, send and record one message.
     * @param array $attachments  files for an email (see send_email); only the text is saved
     * @return string Sent, Queued or Failed
     */
    private function deliver(string $channel, string $type, string $to, string $name, string $message, array $links,
                             array $attachments = []): string
    {
        $id = $this->notification->add($channel, $type, $to, $message, $links);
        if ($id === false) {
            return 'Failed';
        }
        $result = $this->send($channel, $type, $to, $name, $message, $attachments);
        $this->notification->setResult($id, $result['status'], $result['response']);
        return $result['status'];
    }

    /** Hand one message to the SMS sender or the mailer (WhatsApp waits for staff). */
    private function send(string $channel, string $type, string $to, string $name, string $message, array $attachments = []): array
    {
        if ($channel === 'SMS') {
            return send_sms($to, $message);
        }
        if ($channel === 'WhatsApp') {
            // Sending WhatsApp automatically needs Meta's WhatsApp Business
            // Platform (a verified business account and approved message
            // templates). Until then it waits on the Messages page, where
            // staff send it from the shop's WhatsApp with one tap.
            return sms_number($to) === ''
                ? ['status' => 'Failed', 'response' => 'Not a Ghana mobile number: ' . $to]
                : ['status' => 'Queued', 'response' => 'Waiting to be sent on WhatsApp from the Messages page.'];
        }
        $subject = (self::SUBJECTS[$type] ?? self::SUBJECTS['general']) . ' | ' . SITE_NAME;
        return send_email($to, $name, $subject, $this->emailHtml($message), $message, $attachments);
    }

    /**
     * The order's invoice as a PDF attachment, made with the same view as
     * the "Download Invoice" button. If it cannot be made, the email is
     * still sent without it (the text says where to find the order).
     * @return array a list with one attachment, or an empty list
     */
    private function invoiceAttachment(int $orderId): array
    {
        if (!mail_ready()) {
            return [];   // the email waits on the Messages page; no need to make the PDF
        }
        try {
            require_once __DIR__ . '/AccountingController.php';
            $order = (new AccountingController())->getOrder($orderId);
            if (!$order) {
                return [];
            }
            $document    = 'invoice';
            $payment     = null;
            $pdfAsString = true;
            require __DIR__ . '/../views/invoice.php';   // sets $pdfString and $pdfFileName
            return [['name' => $pdfFileName, 'data' => $pdfString, 'type' => 'application/pdf']];
        } catch (Throwable $ex) {
            log_error('Invoice PDF for order ' . $orderId . ' could not be attached: ' . $ex->getMessage());
            return [];
        }
    }

    /**
     * Turn the plain-text message into a simple HTML email: each block of
     * text becomes a paragraph and web addresses become links. Everything
     * is escaped first, so a name typed into a form cannot add HTML.
     */
    private function emailHtml(string $text): string
    {
        $paragraphs = '';
        foreach (preg_split("/\n{2,}/", trim($text)) as $block) {
            $safe = nl2br(htmlspecialchars($block, ENT_QUOTES, 'UTF-8'));
            $safe = preg_replace('#(https?://[^\s<]+)#', '<a href="$1" style="color:#0B5A97">$1</a>', $safe);
            $paragraphs .= '<p style="margin:0 0 16px">' . $safe . '</p>';
        }
        return '<div style="font-family:Arial,sans-serif;font-size:15px;line-height:1.5;color:#33415C;max-width:560px">'
             . '<p style="margin:0 0 20px;font-size:20px;font-weight:bold;color:#0C2B63">' . htmlspecialchars(SITE_NAME) . '</p>'
             . $paragraphs
             . '<p style="margin:24px 0 0;font-size:13px;color:#5B6B86">' . htmlspecialchars(SITE_NAME . ', ' . SITE_ADDRESS) . '</p>'
             . '</div>';
    }

    /** "Tue 1 Dec at 10:30 am" */
    private function appointmentWhen(array $a): string
    {
        return date('D j M', strtotime($a['appointment_date'])) . ' at ' . date('g:i a', strtotime($a['appointment_time']));
    }

    /**
     * Money for SMS and email. "GHS" is used instead of the cedi sign,
     * because the sign makes an SMS a Unicode SMS, which holds only 70
     * letters instead of 160 and so costs more.
     */
    private function cedis($amount): string
    {
        return 'GHS ' . number_format((float) $amount, 2);
    }

    private function orderLinks(array $o): array
    {
        return ['order_id' => (int) $o['order_id'], 'customer_id' => $o['customer_id'], 'patient_id' => $o['patient_id']];
    }
}
