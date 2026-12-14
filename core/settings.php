<?php
// Business settings: everything the owner may want to change without
// editing code (contact details, opening hours, booking rules, shop rules,
// website text). Values are kept in the co_settings table and edited by the
// Admin on views/admin/settings.php.
//
// settings_fields() below is the ONE list of every setting: its tab, label,
// type, default and limits. The settings page, the checks in
// SettingsController and the setting() helpers all read this list, so a new
// setting only needs adding here.
//
// The defaults are the values the site used before this page existed, so
// nothing changes until the owner saves something.

/**
 * Every setting, grouped by tab.
 * Types: text, textarea, phone, email, url, time, int, select, days, lines, checkbox, image
 * 'pairs' => true on a lines field means every line is "Left | Right".
 */
function settings_fields(): array
{
    return [
        // ---------- Business details ----------
        'business_name'      => ['tab' => 'business', 'type' => 'text', 'label' => 'Short business name', 'max' => 40, 'required' => true,
                                 'default' => 'Chairman Optics', 'hint' => 'Used in page titles, SMS and emails.'],
        'business_full_name' => ['tab' => 'business', 'type' => 'text', 'label' => 'Full business name', 'max' => 100, 'required' => true,
                                 'default' => 'Chairman Optics and Lens Centre', 'hint' => 'Used on invoices, receipts and the footer.'],
        'tagline'            => ['tab' => 'business', 'type' => 'text', 'label' => 'One-line description', 'max' => 200, 'required' => true,
                                 'default' => 'Eye examinations, prescription glasses, frames and lenses for families in Kumasi.',
                                 'hint' => 'Shown in the website footer.'],
        'address'            => ['tab' => 'business', 'type' => 'text', 'label' => 'Address', 'max' => 150, 'required' => true,
                                 'default' => 'Meduma-Abass Junction, off Maa Se Road, Kumasi'],
        'phone'              => ['tab' => 'business', 'type' => 'phone', 'label' => 'Phone number', 'required' => true,
                                 'default' => '[Phone number]', 'hint' => 'Shown on the website, invoices and in every SMS and email.'],
        'email'              => ['tab' => 'business', 'type' => 'email', 'label' => 'Email address', 'required' => true,
                                 'default' => '[Email address]', 'hint' => 'Customers who reply to our emails write to this address.'],
        'whatsapp'           => ['tab' => 'business', 'type' => 'phone', 'label' => 'WhatsApp number (optional)', 'default' => '',
                                 'hint' => 'Adds a "Chat on WhatsApp" link to the Contact page and footer.'],
        'facebook_url'       => ['tab' => 'business', 'type' => 'url', 'label' => 'Facebook page (optional)', 'default' => '',
                                 'hint' => 'The full address, starting with https://'],
        'instagram_url'      => ['tab' => 'business', 'type' => 'url', 'label' => 'Instagram page (optional)', 'default' => '',
                                 'hint' => 'The full address, starting with https://'],
        'x_url'              => ['tab' => 'business', 'type' => 'url', 'label' => 'X profile (optional)', 'default' => '',
                                 'hint' => 'The full profile address, starting with https://'],
        'youtube_url'        => ['tab' => 'business', 'type' => 'url', 'label' => 'YouTube channel (optional)', 'default' => '',
                                 'hint' => 'The full channel address, starting with https://'],
        'map_link'           => ['tab' => 'business', 'type' => 'url', 'label' => 'Google Maps link (optional)', 'default' => '',
                                 'hint' => 'Open the shop in Google Maps, press Share and paste the link. Without one, the website searches Google Maps for the address.'],

        // ---------- Opening hours and booking ----------
        'open_time'          => ['tab' => 'hours', 'type' => 'time', 'label' => 'Opening time', 'required' => true, 'default' => '08:00'],
        'close_time'         => ['tab' => 'hours', 'type' => 'time', 'label' => 'Closing time', 'required' => true, 'default' => '17:00'],
        'closed_days'        => ['tab' => 'hours', 'type' => 'days', 'label' => 'Closed on', 'default' => '0',
                                 'hint' => 'Tick the days the clinic is closed. No appointments can be booked on these days.'],
        'slot_minutes'       => ['tab' => 'hours', 'type' => 'select', 'label' => 'Length of one appointment', 'default' => '30',
                                 'options' => ['15' => '15 minutes', '20' => '20 minutes', '30' => '30 minutes', '45' => '45 minutes', '60' => '1 hour']],
        'per_slot'           => ['tab' => 'hours', 'type' => 'int', 'label' => 'Patients at the same time', 'min' => 1, 'max' => 10, 'default' => '1',
                                 'hint' => 'How many people can be booked for the same time (e.g. 2 if two optometrists work together).'],
        'book_ahead_days'    => ['tab' => 'hours', 'type' => 'int', 'label' => 'Book up to (days ahead)', 'min' => 7, 'max' => 365, 'default' => '60'],
        'min_notice_minutes' => ['tab' => 'hours', 'type' => 'int', 'label' => 'Online bookings need at least (minutes notice)', 'min' => 0, 'max' => 2880, 'default' => '60'],
        'max_upcoming_online'=> ['tab' => 'hours', 'type' => 'int', 'label' => 'Upcoming online bookings per customer', 'min' => 1, 'max' => 10, 'default' => '1',
                                 'hint' => 'Stops one person holding many times. The front desk can always book more.'],

        'online_consult_enabled' => ['tab' => 'hours', 'type' => 'checkbox', 'label' => 'Offer online (video) consultations', 'default' => '1',
                                 'hint' => 'Customers can choose "Online" when booking. Staff video call them on WhatsApp, or paste a meeting link into the appointment.'],
        'online_consult_note' => ['tab' => 'hours', 'type' => 'textarea', 'label' => 'What an online consultation is for', 'max' => 300, 'required' => true,
                                 'default' => 'For advice, follow-up questions, help with your prescription, or help choosing frames and lenses. A full eye test needs a visit to the clinic.',
                                 'hint' => 'Shown on the booking page. Agree this with the optometrist: an eye test cannot be done over video.'],

        // ---------- Shop and orders ----------
        'max_qty_online'     => ['tab' => 'shop', 'type' => 'int', 'label' => 'Most of one product per online order', 'min' => 1, 'max' => 100, 'default' => '10'],
        'delivery_enabled'   => ['tab' => 'shop', 'type' => 'checkbox', 'label' => 'Offer delivery at checkout', 'default' => '1',
                                 'hint' => 'Untick to offer pickup at the shop only.'],
        'delivery_info'      => ['tab' => 'shop', 'type' => 'textarea', 'label' => 'Delivery details (optional)', 'max' => 300, 'default' => '',
                                 'hint' => 'Areas you deliver to and any charge. Shown at checkout and in the FAQ. Online payments do not add a delivery charge, so collect any charge on delivery.'],
        'glasses_turnaround' => ['tab' => 'shop', 'type' => 'text', 'label' => 'Glasses are usually ready in (optional)', 'max' => 60, 'default' => '',
                                 'hint' => 'For example "3 to 5 working days". Shown on the lens order form and in the FAQ.'],
        'rx_valid_months'    => ['tab' => 'shop', 'type' => 'int', 'label' => 'Accept prescriptions up to (months old)', 'min' => 6, 'max' => 60, 'default' => '24',
                                 'hint' => 'Older prescriptions cannot be used to order glasses online. Agree this with the optometrist.'],
        'expense_categories' => ['tab' => 'shop', 'type' => 'lines', 'label' => 'Expense categories', 'min' => 2, 'max' => 30, 'item_max' => 50,
                                 'default' => "Rent\nSalaries and wages\nElectricity and water\nStock purchases (frames, lenses)\nLab materials\nEquipment and repairs\nTransport\nMarketing\nBank and MoMo charges\nOther",
                                 'hint' => 'One per line. Used on the Expenses page. Removing one does not change expenses already recorded.'],

        // ---------- Website content ----------
        'about_story'        => ['tab' => 'content', 'type' => 'textarea', 'label' => 'Our story (About page)', 'max' => 3000, 'default' => '', 'rows' => 7,
                                 'hint' => 'Leave an empty line between paragraphs. Hidden until you write it.'],
        'about_photo'        => ['tab' => 'content', 'type' => 'image', 'label' => 'Photo of the shop (About page)', 'default' => '',
                                 'hint' => 'JPG or PNG, up to 3 MB.'],
        'team'               => ['tab' => 'content', 'type' => 'lines', 'pairs' => true, 'label' => 'Team (About page)', 'min' => 0, 'max' => 8, 'item_max' => 100, 'default' => '',
                                 'hint' => 'One person per line as Name | Role, e.g. "Ama Owusu | Optometrist". Only with their permission. Hidden when empty.'],
        'testimonials'       => ['tab' => 'content', 'type' => 'lines', 'pairs' => true, 'label' => 'Patient comments (Home and Services)', 'min' => 0, 'max' => 6, 'item_max' => 400, 'default' => '',
                                 'hint' => 'One per line as Comment | Name, e.g. "Very friendly staff. | Kofi, Adum". Only real comments, used with the patient\'s permission. Hidden when empty.'],
        'physical_access'    => ['tab' => 'content', 'type' => 'textarea', 'label' => 'Getting into the shop (Accessibility page)', 'max' => 800, 'default' => '', 'rows' => 4,
                                 'hint' => 'Describe the entrance (steps or a ramp), parking, seating and toilets, honestly. Shown on the Accessibility page. Leave empty if you have not checked yet.'],
        'services_video'     => ['tab' => 'content', 'type' => 'youtube', 'label' => 'Video on the Services page (optional)', 'default' => '',
                                 'hint' => 'A YouTube link, e.g. a short tour of the clinic or how an eye exam works. Shown on the Services page.'],
        'children_note'      => ['tab' => 'content', 'type' => 'textarea', 'label' => "Children's eye care: extra details (optional)", 'max' => 500, 'default' => '',
                                 'hint' => 'For example the ages you see. Shown on the Services page.'],
        'repairs_note'       => ['tab' => 'content', 'type' => 'textarea', 'label' => 'Frame repairs: prices and time (optional)', 'max' => 500, 'default' => '',
                                 'hint' => 'Shown on the Services page.'],
    ];
}

/** The tabs of the settings page, in order. */
function settings_tabs(): array
{
    return [
        'business' => 'Business details',
        'hours'    => 'Hours and booking',
        'shop'     => 'Shop and orders',
        'content'  => 'Website content',
    ];
}

/**
 * One setting's value as text. Loaded from the database once per page,
 * then remembered. Falls back to the default if the owner has not saved
 * it yet, or if the co_settings table does not exist yet (before
 * database/update_settings.sql has been run).
 */
function setting(string $key, bool $reload = false): string
{
    static $saved = null;
    if ($saved === null || $reload) {
        $saved = [];
        try {
            require_once __DIR__ . '/../classes/SettingsClass.php';
            $saved = (new SettingsClass())->getAll();
        } catch (Throwable $ex) {
            log_error('Settings could not be loaded, using defaults: ' . $ex->getMessage());
        }
    }
    if (array_key_exists($key, $saved)) {
        return $saved[$key];
    }
    return settings_fields()[$key]['default'] ?? '';
}

/** A whole-number setting, e.g. setting_int('per_slot'). */
function setting_int(string $key): int
{
    return (int) setting($key);
}

/** A one-per-line setting as a list, without empty lines. */
function setting_lines(string $key): array
{
    $lines = array_map('trim', preg_split('/\R/', setting($key)));
    return array_values(array_filter($lines, fn($line) => $line !== ''));
}

/**
 * A "Left | Right" list setting as pairs, e.g. the team (Name | Role) or
 * testimonials (Comment | Name). A line without "|" has an empty right side.
 * @return array each: [left, right]
 */
function setting_pairs(string $key): array
{
    $pairs = [];
    foreach (setting_lines($key) as $line) {
        $parts   = array_map('trim', explode('|', $line, 2));
        $pairs[] = [$parts[0], $parts[1] ?? ''];
    }
    return $pairs;
}

/** The closed days as numbers (0 = Sunday ... 6 = Saturday). */
function setting_days(string $key): array
{
    $value = setting($key);
    if ($value === '') {
        return [];
    }
    return array_map('intval', explode(',', $value));
}

/** The Google Maps link: the owner's own link, or a search for the address. */
function map_link(): string
{
    $link = setting('map_link');
    return $link !== '' ? $link : 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode(SITE_ADDRESS);
}

/** A wa.me link for the WhatsApp number, or '' when none is set. */
function whatsapp_link(): string
{
    $digits = preg_replace('/\D/', '', setting('whatsapp'));
    if ($digits === '') {
        return '';
    }
    if ($digits[0] === '0') {
        $digits = '233' . substr($digits, 1);
    }
    return 'https://wa.me/' . $digits;
}
