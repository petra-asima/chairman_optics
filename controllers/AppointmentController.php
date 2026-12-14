<?php
require_once __DIR__ . '/../classes/AppointmentClass.php';
require_once __DIR__ . '/../classes/PatientClass.php';
require_once __DIR__ . '/../classes/StaffClass.php';
require_once __DIR__ . '/../classes/AuditClass.php';

class AppointmentController
{
    public static function openTime(): string        { return setting('open_time'); }
    public static function closeTime(): string       { return setting('close_time'); }
    public static function slotMinutes(): int        { return setting_int('slot_minutes'); }
    public static function closedDays(): array       { return setting_days('closed_days'); }
    public static function perSlot(): int            { return setting_int('per_slot'); }
    public static function bookAheadDays(): int      { return setting_int('book_ahead_days'); }
    public static function minNoticeMinutes(): int   { return setting_int('min_notice_minutes'); }
    public static function maxUpcomingOnline(): int  { return setting_int('max_upcoming_online'); }

    public const SUPPORT_OPTIONS = [
        'Step-free (wheelchair) access',
        'Large print',
        'Help reading or filling in forms',
        'Sign language interpreter',
        'Extra time during the visit',
        'A family member or carer will come with me',
        'Please text or WhatsApp me, no phone calls',
    ];

    /**
     * Turn the ticked boxes and the "Other" box into one line of text,
     * e.g. "Large print; Extra time during the visit; Other: hard of hearing".
     * @param array $post  support_needs[] (ticked options) and support_other
     * @return array [text or null when nothing was chosen, error message or '']
     */
    public static function supportFromForm(array $post): array
    {
        $ticked = array_values(array_intersect(self::SUPPORT_OPTIONS, (array) ($post['support_needs'] ?? [])));
        $other  = trim((string) ($post['support_other'] ?? ''));
        if (mb_strlen($other) > 120) {
            return [null, 'Please keep "Other" under 120 characters.'];
        }
        if ($other !== '') {
            $ticked[] = 'Other: ' . $other;
        }
        $text = implode('; ', $ticked);
        return [$text !== '' ? $text : null, ''];
    }

    public static function supportToForm(?string $text): array
    {
        $ticked = [];
        $other  = '';
        foreach (array_filter(array_map('trim', explode(';', (string) $text))) as $part) {
            if (strpos($part, 'Other: ') === 0) {
                $other = substr($part, 7);
            } elseif (in_array($part, self::SUPPORT_OPTIONS, true)) {
                $ticked[] = $part;
            }
        }
        return [$ticked, $other];
    }

    public static function combinedSupport(?string $folderNeeds, ?string $bookingNeeds): array
    {
        $all = array_merge(explode(';', (string) $folderNeeds), explode(';', (string) $bookingNeeds));
        return array_values(array_unique(array_filter(array_map('trim', $all))));
    }

    // In person or online (video)
    public const VISIT_TYPES = ['In person', 'Online'];

    public static function onlineOffered(): bool
    {
        return setting('online_consult_enabled') === '1';
    }

    /**
     * Check the chosen visit type.
     * @return array [visit type, error message or '']
     */
    private static function checkVisitType(string $type): array
    {
        if (!in_array($type, self::VISIT_TYPES, true)) {
            return ['In person', 'Please choose an in-person visit or an online consultation.'];
        }
        if ($type === 'Online' && !self::onlineOffered()) {
            return ['In person', 'Online consultations are not available at the moment. Please choose an in-person visit.'];
        }
        return [$type, ''];
    }

    public static function canJoinNow(array $a): bool
    {
        if (($a['visit_type'] ?? '') !== 'Online' || empty($a['meeting_link'])
            || !in_array($a['appointment_status'], ['Booked', 'Confirmed'], true)) {
            return false;
        }
        $start = strtotime($a['appointment_date'] . ' ' . $a['appointment_time']);
        return time() >= $start - 15 * 60 && time() <= $start + (self::slotMinutes() + 30) * 60;
    }

    public static function whatsappCallLink(?string $phone): string
    {
        $digits = preg_replace('/\D/', '', (string) $phone);
        if ($digits === '') {
            return '';
        }
        if ($digits[0] === '0') {
            $digits = '233' . substr($digits, 1);
        }
        return 'https://wa.me/' . $digits;
    }

    public const DESK_VIAS = ['Walk-in', 'Phone'];

    private const NEXT_STATUSES = [
        'Booked'    => ['Confirmed', 'Completed', 'Cancelled', 'No-show'],
        'Confirmed' => ['Completed', 'Cancelled', 'No-show'],
    ];

    private $appointment;
    private $patient;
    private $staff;
    private $audit;

    public function __construct()
    {
        $this->appointment = new AppointmentClass();
        $this->patient     = new PatientClass();
        $this->staff       = new StaffClass();
        $this->audit       = new AuditClass();
    }

    // Dates and time slots

    public static function isValidDate(string $date): bool
    {
        $d = DateTime::createFromFormat('!Y-m-d', $date);
        return $d !== false && $d->format('Y-m-d') === $date;
    }

    public static function isOpenDay(string $date): bool
    {
        return !in_array((int) date('w', strtotime($date)), self::closedDays(), true);
    }

    public static function allSlots(): array
    {
        $slots = [];
        $time  = strtotime('2000-01-01 ' . self::openTime());
        $close = strtotime('2000-01-01 ' . self::closeTime());
        while ($time + self::slotMinutes() * 60 <= $close) {
            $slots[] = date('H:i', $time);
            $time += self::slotMinutes() * 60;
        }
        return $slots;
    }

    /**
     * The slots that can still be booked on a date.
     * @param bool $online  true = customer booking, so the minimum notice applies
     */
    public function getFreeSlots(string $date, bool $online): array
    {
        if (!self::isValidDate($date) || !self::isOpenDay($date) || $date < date('Y-m-d')) {
            return [];
        }

        $taken    = $this->appointment->getTakenTimes($date);
        $earliest = time() + ($online ? self::minNoticeMinutes() * 60 : 0);
        $free     = [];

        foreach (self::allSlots() as $slot) {
            $full = ($taken[$slot] ?? 0) >= self::perSlot();
            $startsAt = strtotime($date . ' ' . $slot) + ($online ? 0 : self::slotMinutes() * 60);
            if (!$full && $startsAt >= $earliest) {
                $free[] = $slot;
            }
        }
        return $free;
    }

    /**
     * The opening hours in words, worked out from the settings above so the
     * website always matches the booking calendar,
     * e.g. "Monday to Saturday, 8:00 am to 5:00 pm" and "Closed on Sunday".
     * @return array [open text, closed text]
     */
    public static function openingHours(): array
    {
        $names  = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
        $week   = [1, 2, 3, 4, 5, 6, 0];
        $closed = array_values(array_intersect($week, self::closedDays()));
        $open   = array_values(array_diff($week, $closed));
        $times  = date('g:i a', strtotime(self::openTime())) . ' to ' . date('g:i a', strtotime(self::closeTime()));

        // Open days in a row (e.g. Monday to Saturday) are written as a range;
        // otherwise every day is listed (e.g. Monday, Tuesday and Thursday)
        $positions = array_map(fn($d) => array_search($d, $week, true), $open);
        $inARow    = count($open) > 2 && end($positions) - $positions[0] === count($open) - 1;
        $openText  = empty($closed) ? 'Every day' : ($inARow
            ? $names[$open[0]] . ' to ' . $names[end($open)]
            : self::listWords(array_map(fn($d) => $names[$d], $open)));

        $closedText = empty($closed)
            ? 'Open every day'
            : 'Closed on ' . self::listWords(array_map(fn($d) => $names[$d], $closed));
        return [$openText . ', ' . $times, $closedText];
    }

    private static function listWords(array $words): string
    {
        if (count($words) <= 1) {
            return implode('', $words);
        }
        $last = array_pop($words);
        return implode(', ', $words) . ' and ' . $last;
    }

    /**
     * The next time a customer could book online, looking up to two weeks
     * ahead. Shown on the home page.
     * @return array|null ['date' => 'Y-m-d', 'time' => 'H:i'] or null if all full
     */
    public function nextFreeSlot(): ?array
    {
        for ($day = 0; $day < 14; $day++) {
            $date = date('Y-m-d', strtotime('+' . $day . ' day'));
            $free = $this->getFreeSlots($date, true);
            if (!empty($free)) {
                return ['date' => $date, 'time' => $free[0]];
            }
        }
        return null;
    }

    // Customer: book online, see and cancel their own

    /**
     * A customer books online.
     * @return array ['success' => bool, 'message' => text]
     */
    /**
     * How to send the confirmation and reminder: email, WhatsApp or both.
     * A customer must choose at least one; staff may choose none (for
     * example, a patient standing at the desk).
     * @return array [notify_email 0|1, notify_whatsapp 0|1, error message or '']
     */
    public static function notifyFromForm(array $data, bool $needOne): array
    {
        $email    = !empty($data['notify_email']) ? 1 : 0;
        $whatsapp = !empty($data['notify_whatsapp']) ? 1 : 0;
        if ($needOne && $email === 0 && $whatsapp === 0) {
            return [$email, $whatsapp, 'Please choose how to send your confirmation: email, WhatsApp or both.'];
        }
        return [$email, $whatsapp, ''];
    }

    public function bookOnline(int $customerId, array $data): array
    {
        $date = $data['appointment_date'];
        $time = $data['appointment_time'];

        if (!self::isValidDate($date)) {
            return ['success' => false, 'message' => 'Please choose a date.'];
        }
        if ($date < date('Y-m-d') || $date > date('Y-m-d', strtotime('+' . self::bookAheadDays() . ' days'))) {
            return ['success' => false, 'message' => 'Please choose a date within the next ' . self::bookAheadDays() . ' days.'];
        }
        if (!self::isOpenDay($date)) {
            return ['success' => false, 'message' => 'The clinic is closed on that day. Please choose another date.'];
        }
        if (!in_array($time, $this->getFreeSlots($date, true), true)) {
            return ['success' => false, 'message' => 'That time is no longer available. Please choose another.'];
        }
        if (strlen($data['reason']) > 255) {
            return ['success' => false, 'message' => 'Please keep the reason under 255 characters.'];
        }
        [$support, $supportError] = self::supportFromForm($data);
        if ($supportError !== '') {
            return ['success' => false, 'message' => $supportError];
        }
        [$visitType, $visitError] = self::checkVisitType($data['visit_type'] ?? 'In person');
        if ($visitError !== '') {
            return ['success' => false, 'message' => $visitError];
        }
        [$notifyEmail, $notifyWhatsapp, $notifyError] = self::notifyFromForm($data, true);
        if ($notifyError !== '') {
            return ['success' => false, 'message' => $notifyError];
        }
        if ($this->appointment->countUpcomingForCustomer($customerId) >= self::maxUpcomingOnline()) {
            return ['success' => false,
                    'message' => 'You already have an upcoming appointment. Please cancel it first if you need a different time.'];
        }

        $folder = $this->patient->getPatientByCustomerId($customerId);

        $result = $this->appointment->bookAppointment([
            'customer_id'        => $customerId,
            'patient_id'         => $folder ? (int) $folder['patient_id'] : null,
            'optometrist_id'     => null,
            'appointment_date'   => $date,
            'appointment_time'   => $time . ':00',
            'reason'             => $data['reason'] !== '' ? $data['reason'] : null,
            'access_needs'       => $support,
            'visit_type'         => $visitType,
            'notify_email'       => $notifyEmail,
            'notify_whatsapp'    => $notifyWhatsapp,
            'booked_via'         => 'Online',
            'appointment_status' => 'Booked',
        ], self::perSlot());

        if ($result === 'full') {
            return ['success' => false, 'message' => 'Sorry, someone has just booked that time. Please choose another.'];
        }
        if ($result === false) {
            return ['success' => false, 'message' => "We couldn't save your booking. Please try again."];
        }

        require_once __DIR__ . '/NotificationController.php';
        (new NotificationController())->appointmentBooked((int) $result);

        $ways = array_filter([$notifyEmail ? 'by email' : '', $notifyWhatsapp ? 'on WhatsApp' : '']);
        return ['success' => true,
                'message' => ($visitType === 'Online' ? 'Your online consultation is booked for ' : 'Your eye exam is booked for ')
                           . date('l j F Y', strtotime($date)) . ' at ' . date('g:i a', strtotime($time)) . '.'
                           . ($visitType === 'Online' ? ' We will video call you on WhatsApp, or send you a link to join.' : '')
                           . ' Your confirmation is on its way ' . implode(' and ', $ways) . '.'];
    }

    public function getCustomerAppointments(int $customerId): array
    {
        return $this->appointment->getCustomerAppointments($customerId);
    }

    public static function customerCanCancel(array $a): bool
    {
        return in_array($a['appointment_status'], ['Booked', 'Confirmed'], true)
            && strtotime($a['appointment_date'] . ' ' . $a['appointment_time']) > time();
    }

    public function cancelByCustomer(int $appointmentId, int $customerId): array
    {
        $a = $this->appointment->getById($appointmentId);
        if (!$a || (int) $a['customer_id'] !== $customerId || !self::customerCanCancel($a)) {
            return ['success' => false, 'message' => 'That appointment cannot be cancelled.'];
        }
        if (!$this->appointment->cancelByCustomer($appointmentId, $customerId)) {
            return ['success' => false, 'message' => 'That appointment cannot be cancelled.'];
        }
        return ['success' => true, 'message' => 'Your appointment has been cancelled.'];
    }

    // Staff: day view, front-desk booking and updates

    public function getOptometrists(): array
    {
        return $this->staff->getActiveStaffByRole('Optometrist');
    }

    public function getDayView(string $date): array
    {
        $from = date('Y-m-d', strtotime($date . ' -3 days'));
        $to   = date('Y-m-d', strtotime($date . ' +3 days'));
        return [
            'appointments' => $this->appointment->getDay($date),
            'week'         => $this->appointment->countByDay($from, $to),
            'from'         => $from,
        ];
    }

    public static function nextStatuses(string $current): array
    {
        return self::NEXT_STATUSES[$current] ?? [];
    }

    private function isOptometrist(int $staffId): bool
    {
        return in_array($staffId, array_map('intval', array_column($this->getOptometrists(), 'staff_id')), true);
    }

    /**
     * The front desk books a walk-in or phone patient by folder number.
     * Desk bookings start as Confirmed: the patient has spoken to us.
     * @return array success + appointment date, or errors
     */
    public function bookAtDesk(array $data, int $staffId): array
    {
        $errors = [];

        $patient = $this->patient->getPatientByFolder(strtoupper($data['folder_no']));
        if (!$patient) {
            $errors['folder_no'] = 'No patient has that folder number. Open a folder for them first.';
        }

        $date = $data['appointment_date'];
        if (!self::isValidDate($date) || $date < date('Y-m-d')) {
            $errors['appointment_date'] = 'Choose today or a later date.';
        } elseif (!self::isOpenDay($date)) {
            $errors['appointment_date'] = 'The clinic is closed on that day.';
        } elseif (!in_array($data['appointment_time'], $this->getFreeSlots($date, false), true)) {
            $errors['appointment_time'] = 'That time is full or has passed. Choose another.';
        }

        if (!in_array($data['booked_via'], self::DESK_VIAS, true)) {
            $errors['booked_via'] = 'Choose walk-in or phone.';
        }
        $optometristId = (int) $data['optometrist_id'];
        if ($optometristId > 0 && !$this->isOptometrist($optometristId)) {
            $errors['optometrist_id'] = 'Choose an optometrist from the list.';
        }
        if (strlen($data['reason']) > 255) {
            $errors['reason'] = 'Please keep the reason under 255 characters.';
        }
        [$support, $supportError] = self::supportFromForm($data);
        if ($supportError !== '') {
            $errors['support_other'] = $supportError;
        }
        [$visitType, $visitError] = self::checkVisitType($data['visit_type'] ?? 'In person');
        if ($visitError !== '') {
            $errors['visit_type'] = $visitError;
        } elseif ($visitType === 'Online' && $data['booked_via'] === 'Walk-in') {
            $errors['visit_type'] = 'A walk-in is at the clinic, so it is an in-person visit.';
        }
        [$notifyEmail, $notifyWhatsapp] = self::notifyFromForm($data, false);

        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        $result = $this->appointment->bookAppointment([
            'customer_id'        => $patient['customer_id'] !== null ? (int) $patient['customer_id'] : null,
            'patient_id'         => (int) $patient['patient_id'],
            'optometrist_id'     => $optometristId > 0 ? $optometristId : null,
            'appointment_date'   => $date,
            'appointment_time'   => $data['appointment_time'] . ':00',
            'reason'             => $data['reason'] !== '' ? $data['reason'] : null,
            'access_needs'       => $support,
            'visit_type'         => $visitType,
            'notify_email'       => $notifyEmail,
            'notify_whatsapp'    => $notifyWhatsapp,
            'booked_via'         => $data['booked_via'],
            'appointment_status' => 'Confirmed',
        ], self::perSlot());

        if ($result === 'full') {
            return ['success' => false, 'errors' => ['appointment_time' => 'Someone has just booked that time. Choose another.']];
        }
        if ($result === false) {
            return ['success' => false, 'errors' => ['form' => "We couldn't save the booking. Please try again."]];
        }

        $this->audit->log($staffId, 'CREATE',
            'Booked ' . $patient['folder_no'] . ' for ' . $date . ' ' . $data['appointment_time'] . ' (' . $data['booked_via'] . ')',
            'co_appointments', (int) $result);

        if (!($data['booked_via'] === 'Walk-in' && $date === date('Y-m-d'))) {
            require_once __DIR__ . '/NotificationController.php';
            (new NotificationController())->appointmentBooked((int) $result);
        }

        return ['success' => true, 'date' => $date,
                'message' => 'Booked ' . $patient['patient_fname'] . ' ' . $patient['patient_lname'] . ' ('
                           . $patient['folder_no'] . ') for ' . date('D j M', strtotime($date)) . ' at '
                           . date('g:i a', strtotime($data['appointment_time'])) . '.'];
    }

    /**
     * Save the front desk's changes to one appointment.
     * @param array $data  appointment_status, optometrist_id, folder_no, notes
     */
    public function updateByStaff(int $appointmentId, array $data, int $staffId): array
    {
        $a = $this->appointment->getById($appointmentId);
        if (!$a) {
            return ['success' => false, 'message' => 'That appointment was not found.', 'date' => date('Y-m-d')];
        }
        $fail = fn(string $message): array => ['success' => false, 'message' => $message, 'date' => $a['appointment_date']];

        $status = $data['appointment_status'];
        if ($status !== $a['appointment_status'] && !in_array($status, self::nextStatuses($a['appointment_status']), true)) {
            return $fail('An appointment that is ' . $a['appointment_status'] . ' cannot be changed to ' . $status . '.');
        }

        $patientId = $a['patient_id'] !== null ? (int) $a['patient_id'] : null;
        $folderNo  = strtoupper(trim($data['folder_no']));
        if ($folderNo !== '' && $folderNo !== $a['folder_no']) {
            $patient = $this->patient->getPatientByFolder($folderNo);
            if (!$patient) {
                return $fail('No patient has folder number ' . $folderNo . '.');
            }
            $patientId = (int) $patient['patient_id'];
        }

        if ($status === 'Completed' && $patientId === null) {
            return $fail('Link a patient folder before marking the appointment Completed.');
        }

        $optometristId = (int) $data['optometrist_id'];
        if ($optometristId > 0 && !$this->isOptometrist($optometristId)) {
            return $fail('Choose an optometrist from the list.');
        }
        if (strlen($data['notes']) > 255) {
            return $fail('Notes can be up to 255 characters.');
        }

        // An optional video link for online consultations (only https links)
        $link = trim($data['meeting_link'] ?? '');
        if ($link !== '' && (strlen($link) > 255 || !filter_var($link, FILTER_VALIDATE_URL) || stripos($link, 'https://') !== 0)) {
            return $fail('The video link must be a full https:// address, e.g. a Google Meet link.');
        }
        if ($a['visit_type'] !== 'Online') {
            $link = '';
        }

        $ok = $this->appointment->updateAppointment($appointmentId, $status,
                                                    $optometristId > 0 ? $optometristId : null,
                                                    $patientId, $data['notes'] !== '' ? $data['notes'] : null,
                                                    $link !== '' ? $link : null);
        if (!$ok) {
            return $fail("We couldn't save the changes. Please try again.");
        }

        $this->audit->log($staffId, 'UPDATE',
            'Appointment ' . $a['appointment_date'] . ' ' . substr($a['appointment_time'], 0, 5) . ' for '
            . $a['person_name'] . ': ' . $a['appointment_status'] . ' to ' . $status,
            'co_appointments', $appointmentId);

        return ['success' => true, 'message' => 'Appointment for ' . $a['person_name'] . ' saved.', 'date' => $a['appointment_date']];
    }
}
