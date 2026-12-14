<?php
// Controller: checkout and online payment with Paystack (test mode).
//
// The steps:
//  1. startCheckout()   - check the cart and the delivery details, work out
//                         the total ON THE SERVER, and ask Paystack for a
//                         payment page. The action saves a snapshot of the
//                         order in the session and sends the customer there.
//  2. completePayment() - when Paystack sends the customer back, ask
//                         Paystack directly whether they paid the right
//                         amount, then create the order.
// The browser is never trusted with the amount: it is worked out here,
// and checked again against what Paystack says was paid.
require_once __DIR__ . '/../core/paystack.php';
require_once __DIR__ . '/../classes/OrderClass.php';
require_once __DIR__ . '/../classes/CartClass.php';
require_once __DIR__ . '/CartController.php';

class OrderController
{
    // How an online order reaches the customer (must match the ENUM in co_orders)
    public const DELIVERY_METHODS = ['Pickup', 'Delivery'];

    // Paystack's payment channels, matched to the methods in co_payment
    private const PAYSTACK_CHANNELS = [
        'mobile_money'  => 'Mobile Money',
        'card'          => 'Card',
        'bank'          => 'Bank Transfer',
        'bank_transfer' => 'Bank Transfer',
    ];

    private $order;
    private $cart;
    private $cartController;

    public function __construct()
    {
        $this->order          = new OrderClass();
        $this->cart           = new CartClass();
        $this->cartController = new CartController();
    }

    /** Is delivery offered at checkout? (Business Settings > Shop and orders) */
    public static function deliveryOffered(): bool
    {
        return setting('delivery_enabled') === '1';
    }

    /** Can customers pay online right now? (Is a Paystack test key set up?) */
    public function paymentsReady(): bool
    {
        return paystack_ready();
    }

    /**
     * Check the checkout form.
     * @return array field name => error message (empty when all is fine)
     */
    public function validateCheckout(array $data): array
    {
        $errors = [];

        if (!in_array($data['delivery_method'], self::DELIVERY_METHODS, true)) {
            $errors['delivery_method'] = 'Please choose pickup or delivery.';
        } elseif ($data['delivery_method'] === 'Delivery' && !self::deliveryOffered()) {
            $errors['delivery_method'] = 'Sorry, we are not offering delivery at the moment. Please choose pickup.';
        }
        if ($data['delivery_method'] === 'Delivery'
            && (strlen($data['delivery_address']) < 5 || strlen($data['delivery_address']) > 255)) {
            $errors['delivery_address'] = 'Please enter the delivery address (area, street and a landmark).';
        }
        if (strlen($data['notes']) > 255) {
            $errors['notes'] = 'Notes can be up to 255 characters.';
        }
        return $errors;
    }

    /**
     * Check a guest's contact details (checkout without an account).
     * All three are required: the email gets the receipt and the invoice
     * (and Paystack needs it), and the phone is how a guest tracks the
     * order (with the invoice number) and how staff reach them.
     * The phone is saved the same way as for accounts: +233241234567.
     * @param array $g  guest_name, guest_email, guest_phone
     * @return array [cleaned details, errors (field => message)]
     */
    public function validateGuest(array $g): array
    {
        $errors = [];
        $name  = trim(preg_replace('/\s+/', ' ', (string) ($g['guest_name'] ?? '')));
        $email = strtolower(trim((string) ($g['guest_email'] ?? '')));
        $phone = str_replace([' ', '-'], '', trim((string) ($g['guest_phone'] ?? '')));

        if (mb_strlen($name) < 2 || mb_strlen($name) > 100 || !preg_match("/^[\p{L} .'-]+$/u", $name)) {
            $errors['guest_name'] = 'Please enter your full name.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
            $errors['guest_email'] = 'Please enter a valid email address. Your receipt and invoice are sent there.';
        }
        if (!preg_match('/^(\+233|0)[235][0-9]{8}$/', $phone)) {
            $errors['guest_phone'] = 'Enter a valid Ghana phone number, for example 024 123 4567.';
        } else {
            $phone = preg_replace('/^0/', '+233', $phone);
        }
        return [['guest_name' => $name, 'guest_email' => $email, 'guest_phone' => $phone], $errors];
    }

    /**
     * Can this cart be bought without an account? Only ready-made items:
     * prescription glasses need an account, because they hold a
     * prescription (a medical record) and are made to order.
     */
    public static function guestCanBuy(array $summary): bool
    {
        foreach ($summary['items'] as $item) {
            if ($item['has_lenses']) {
                return false;
            }
        }
        return true;
    }

    /**
     * Step 1: check everything, then ask Paystack for a payment page.
     * @param array $customer  customer_id and customer_email for an account; for a guest,
     *                         customer_id null, customer_email, guest (name, email, phone) and guest_key
     * @return array success: ['success' => true, 'payment_url' => ..., 'checkout' => snapshot]
     *               failure: ['success' => false, 'errors' => [...]]
     */
    public function startCheckout(array $customer, array $data, string $callbackUrl): array
    {
        if (!paystack_ready()) {
            return ['success' => false, 'errors' => ['form' => 'Online payment is not available right now. Please try again later.']];
        }

        $errors = $this->validateCheckout($data);
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        // An account's cart, or a guest's cart (found by the guest's cart code)
        $isGuest = $customer['customer_id'] === null;
        $owner   = $isGuest
            ? ['customer_id' => null, 'guest_key' => $customer['guest_key'] ?? null]
            : ['customer_id' => (int) $customer['customer_id'], 'guest_key' => null];
        $summary = $owner['customer_id'] === null && $owner['guest_key'] === null
            ? ['items' => []]
            : $this->cartController->getCartSummary($owner);

        if (empty($summary['items'])) {
            return ['success' => false, 'errors' => ['form' => 'Your cart is empty.']];
        }
        if ($summary['has_problems']) {
            return ['success' => false, 'errors' => ['form' => 'Some items in your cart need attention. Please check your cart.']];
        }
        if ($isGuest && !self::guestCanBuy($summary)) {
            return ['success' => false, 'errors' => ['form' => 'Prescription glasses need an account. Please log in or create one to check out.']];
        }

        // A snapshot of exactly what is being bought, at today's prices
        $items = $this->snapshotItems($summary['items']);

        // Our own unique reference, e.g. CO20261125143005A1B2C3
        $reference = 'CO' . date('YmdHis') . strtoupper(bin2hex(random_bytes(3)));
        $total     = round($summary['subtotal'], 2);

        $reply = paystack_initialize($customer['customer_email'], $this->toPesewas($total), $reference, $callbackUrl);
        if (!$reply['ok'] || empty($reply['data']['authorization_url'])) {
            return ['success' => false, 'errors' => ['form' => "We couldn't start the payment. Please try again in a moment."]];
        }

        return [
            'success'     => true,
            'payment_url' => $reply['data']['authorization_url'],
            'checkout'    => [
                'reference'        => $reference,
                'customer_id'      => $isGuest ? null : (int) $customer['customer_id'],
                'guest'            => $isGuest ? $customer['guest'] : null,
                'guest_key'        => $isGuest ? $owner['guest_key'] : null,
                'order_total'      => $total,
                'items'            => $items,
                'delivery_method'  => $data['delivery_method'],
                'delivery_address' => $data['delivery_method'] === 'Delivery' ? $data['delivery_address'] : null,
                'notes'            => $data['notes'] !== '' ? $data['notes'] : null,
            ],
        ];
    }

    /**
     * Step 2: the customer is back from Paystack. Check the payment with
     * Paystack, then save the order.
     * @param array      $customer  customer_id and customer_email
     * @param array|null $checkout  the snapshot saved in step 1 (null if the session was lost)
     * @return array ['success' => true, 'order_id' => N, 'message' => ...]
     *               or ['success' => false, 'message' => ...]
     */
    public function completePayment(string $reference, array $customer, ?array $checkout): array
    {
        // Already saved? (e.g. the page was refreshed) Then just show that order.
        $existing = $this->order->findOrderIdByReference($reference);
        if ($existing !== null) {
            // Only for the person who paid: the reference in the address could be anybody's
            $order   = $this->order->getOrderForStaff($existing);
            $isOwner = $order && ($customer['customer_id'] !== null
                ? (int) $order['customer_id'] === (int) $customer['customer_id']
                : $order['customer_id'] === null
                  && strtolower((string) $order['buyer_email']) === strtolower($customer['customer_email'])
                  && ($checkout['reference'] ?? '') === $reference);
            if (!$isOwner) {
                log_error('Payment reference ' . $reference . ' was opened by someone it does not belong to.');
                return ['success' => false, 'message' => 'That payment does not match your account.'];
            }
            return ['success' => true, 'order_id' => $existing, 'message' => 'Your order has been placed.'];
        }

        $reply = paystack_verify($reference);
        if (!$reply['ok']) {
            return ['success' => false, 'message' => "We couldn't confirm your payment with Paystack. If money was taken, please contact us with reference " . $reference . '.'];
        }

        return $this->saveVerifiedOrder($reference, $reply['data'], $customer, $checkout);
    }

    /**
     * Check Paystack's answer and save the order.
     * Kept separate from completePayment() so it can be tested with a
     * sample Paystack answer, without making a real payment.
     * @param array $paystack  the 'data' part of Paystack's verify reply
     */
    public function saveVerifiedOrder(string $reference, array $paystack, array $customer, ?array $checkout): array
    {
        // null for a guest (no account)
        $customerId = $customer['customer_id'] !== null ? (int) $customer['customer_id'] : null;

        if (($paystack['status'] ?? '') !== 'success') {
            return ['success' => false, 'message' => 'The payment was not completed, so no order was placed. You have not been charged.'];
        }

        // The payment must be in cedis, for this reference, from this customer
        $paidEmail = strtolower($paystack['customer']['email'] ?? '');
        if (($paystack['currency'] ?? '') !== 'GHS'
            || ($paystack['reference'] ?? '') !== $reference
            || $paidEmail !== strtolower($customer['customer_email'])) {
            log_error('Payment ' . $reference . ' does not match customer ' . $customerId);
            return ['success' => false, 'message' => 'This payment does not match your account. Please contact us with reference ' . $reference . '.'];
        }

        // Use the snapshot from step 1. If the session was lost, rebuild
        // the order from the cart, which is still saved in the database
        // (only possible for an account: a guest's details were in the session).
        if ($checkout === null || $checkout['reference'] !== $reference || $checkout['customer_id'] !== $customerId) {
            $checkout = $customerId !== null ? $this->rebuildCheckout($customerId) : null;
            if ($checkout === null) {
                log_error('Payment ' . $reference . ' succeeded but the order could not be rebuilt.');
                return ['success' => false, 'message' => 'Your payment was received, but we could not find your order details. Please contact us with reference ' . $reference . '.'];
            }
        }

        // The amount paid must be exactly the order total
        $paidPesewas = (int) ($paystack['amount'] ?? 0);
        if ($paidPesewas !== $this->toPesewas($checkout['order_total'])) {
            log_error('Payment ' . $reference . ' amount ' . $paidPesewas . ' does not match order total ' . $checkout['order_total']);
            return ['success' => false, 'message' => 'Your payment was received, but the amount did not match your order. Please contact us with reference ' . $reference . '.'];
        }

        $method = self::PAYSTACK_CHANNELS[$paystack['channel'] ?? ''] ?? 'Card';

        $saved = $this->order->createOnlineOrder(
            [
                'customer_id'      => $customerId,
                'guest'            => $checkout['guest'] ?? null,
                'order_total'      => $checkout['order_total'],
                'delivery_method'  => $checkout['delivery_method'],
                'delivery_address' => $checkout['delivery_address'],
                'notes'            => $checkout['notes'],
            ],
            $checkout['items'],
            ['reference' => $reference, 'amount' => $paidPesewas / 100, 'method' => $method]
        );

        if ($saved === false) {
            return ['success' => false, 'message' => 'Your payment was received, but saving the order failed. Please contact us with reference ' . $reference . '.'];
        }

        // The order is saved, so the cart can be emptied
        $this->cart->clearCart($customerId !== null
            ? ['customer_id' => $customerId, 'guest_key' => null]
            : ['customer_id' => null, 'guest_key' => $checkout['guest_key']]);

        // Email the customer a note with a tracking link
        require_once __DIR__ . '/NotificationController.php';
        (new NotificationController())->orderPlaced((int) $saved['order_id']);

        if (!empty($saved['shortages'])) {
            log_error('Order ' . $saved['invoice_no'] . ' paid with stock short: ' . implode(', ', $saved['shortages']));
        }

        return ['success' => true, 'order_id' => $saved['order_id'],
                'message' => 'Thank you! Your payment was successful and your order ' . $saved['invoice_no'] . ' has been placed.'];
    }

    /** One of this customer's orders, with its items. @return array|false */
    public function getCustomerOrder(int $orderId, int $customerId)
    {
        return $this->order->getCustomerOrder($orderId, $customerId);
    }

    /**
     * A guest's order, if it was paid in this session (its id is in
     * $_SESSION['guest_orders']). @return array|false
     */
    public function getGuestOrder(int $orderId, array $guestOrderIds)
    {
        if (!in_array($orderId, array_map('intval', $guestOrderIds), true)) {
            return false;
        }
        return $this->order->getCustomerOrder($orderId, null);
    }

    // =================================================================
    // STAFF: in-store sales (at the counter)
    // =================================================================

    // Lines on the sale form, and the most of one product per line
    public const SALE_LINES   = 5;
    public const SALE_MAX_QTY = 20;

    // How customers pay in the shop (must match the ENUM in co_payment)
    public const PAYMENT_METHODS = ['Cash', 'Mobile Money', 'Card', 'Bank Transfer'];

    /**
     * Everything the sale form needs: products, lens options, and the
     * patient and their prescriptions if a folder number was given.
     */
    public function getSaleFormData(string $folderNo): array
    {
        require_once __DIR__ . '/../classes/ProductClass.php';
        require_once __DIR__ . '/../classes/PatientClass.php';
        require_once __DIR__ . '/../classes/PrescriptionClass.php';

        $products = (new ProductClass())->getSaleProducts();
        $lenses   = array_filter((new ProductClass())->getAllLensOptions(), fn($l) => (int) $l['is_active'] === 1);

        $patient = false;
        $prescriptions = [];
        if ($folderNo !== '') {
            $patient = (new PatientClass())->getPatientByFolder(strtoupper($folderNo));
            if ($patient) {
                $prescriptions = (new PrescriptionClass())->getPatientPrescriptions((int) $patient['patient_id']);
            }
        }

        return [
            'products'      => $products,
            'lens_types'    => array_values(array_filter($lenses, fn($l) => $l['option_group'] === 'Lens type')),
            'coatings'      => array_values(array_filter($lenses, fn($l) => $l['option_group'] === 'Coating')),
            'patient'       => $patient,
            'prescriptions' => $prescriptions,
        ];
    }

    /**
     * Make a sale at the counter.
     * @param array $data  folder_no, lines (product_id, qty, lens_type_id, lens_coating_id,
     *                     prescription_id), amount_paid, method, reference, notes
     * @return array ['success' => true, 'order_id' => N, 'message' => ...] or ['success' => false, 'errors' => [...]]
     */
    public function createInStoreSale(array $data, int $staffId): array
    {
        $form   = $this->getSaleFormData($data['folder_no']);
        $errors = [];

        if ($data['folder_no'] !== '' && !$form['patient']) {
            $errors['folder_no'] = 'No patient has that folder number. Leave it empty for a walk-in sale.';
        }

        // Look-up tables by id, so each line can be checked against the real records
        $records = [
            'products'      => array_column($form['products'], null, 'product_id'),
            'lens_types'    => array_column($form['lens_types'], null, 'lens_id'),
            'coatings'      => array_column($form['coatings'], null, 'lens_id'),
            'prescriptions' => array_column($form['prescriptions'], null, 'prescription_id'),
        ];

        $items     = [];
        $total     = 0.0;
        $hasLenses = false;

        foreach ($data['lines'] as $n => $line) {
            if ((int) $line['product_id'] === 0) {
                continue; // an empty line
            }
            [$item, $error] = $this->checkSaleLine($line, $records);
            if ($error !== '') {
                $errors['line' . $n] = 'Line ' . ($n + 1) . ': ' . $error;
                continue;
            }
            $items[]   = $item;
            $total    += ($item['unit_price'] + $item['lens_price']) * $item['qty'];
            $hasLenses = $hasLenses || $item['lens_type_id'] !== null;
        }

        if (empty($items) && empty($errors)) {
            $errors['form'] = 'Add at least one product to the sale.';
        }

        $total = round($total, 2);
        [$paid, $paymentErrors] = $this->checkSalePayment($data, $total);
        $errors += $paymentErrors;

        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        $patient = $form['patient'];
        $saved = $this->order->createInStoreOrder(
            [
                'patient_id'   => $patient ? (int) $patient['patient_id'] : null,
                'customer_id'  => $patient && $patient['customer_id'] !== null ? (int) $patient['customer_id'] : null,
                'order_total'  => $total,
                // Glasses go to the lab; everything else is handed over now
                'order_status' => $hasLenses ? 'Pending' : 'Delivered',
                'notes'        => $data['notes'] !== '' ? $data['notes'] : null,
                'created_by'   => $staffId,
            ],
            $items,
            $paid > 0 ? [
                'amount'    => $paid,
                'method'    => $data['method'],
                // A reference only makes sense for non-cash payments
                'reference' => $data['method'] !== 'Cash' && $data['reference'] !== '' ? $data['reference'] : null,
            ] : null
        );

        if (isset($saved['error'])) {
            $messages = [
                'stock'     => 'Someone has just sold the last of ' . ($saved['product'] ?? 'an item') . '. Please check the stock.',
                'reference' => 'That payment reference has already been recorded. Check it is not a duplicate payment.',
                'database'  => "We couldn't save the sale. Please try again.",
            ];
            return ['success' => false, 'errors' => ['form' => $messages[$saved['error']]]];
        }

        require_once __DIR__ . '/../classes/AuditClass.php';
        (new AuditClass())->log($staffId, 'CREATE',
            'In-store sale ' . $saved['invoice_no'] . ' for ' . money($total) . ', paid ' . money($paid),
            'co_orders', $saved['order_id']);

        $balance = $total - $paid;
        return ['success' => true, 'order_id' => $saved['order_id'],
                'message' => 'Sale ' . $saved['invoice_no'] . ' saved: ' . money($total) . ' total'
                           . ($balance > 0 ? ', ' . money($balance) . ' still owed.' : ', fully paid.')
                           . ($hasLenses ? ' The glasses are now in the lab queue.' : '')];
    }

    /**
     * Check one line of the sale form. Prices always come from the database.
     * @param array $records  products, lens_types, coatings, prescriptions (each listed by id)
     * @return array [item for createInStoreOrder(), ''] or [null, what is wrong]
     */
    private function checkSaleLine(array $line, array $records): array
    {
        $product = $records['products'][(int) $line['product_id']] ?? null;
        if ($product === null) {
            return [null, 'choose a product from the list.'];
        }

        $qty = filter_var($line['qty'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => self::SALE_MAX_QTY]]);
        if ($qty === false) {
            return [null, 'quantity must be 1 to ' . self::SALE_MAX_QTY . '.'];
        }
        if ((int) $product['is_service'] === 0 && $qty > (int) $product['product_stock']) {
            return [null, 'only ' . (int) $product['product_stock'] . ' of ' . $product['product_title'] . ' in stock.'];
        }

        $item = [
            'product_id'      => (int) $product['product_id'],
            'product_title'   => $product['product_title'],
            'qty'             => $qty,
            'unit_price'      => (float) $product['product_price'],
            'is_service'      => (int) $product['is_service'],
            'lens_type_id'    => null,
            'lens_coating_id' => null,
            'lens_price'      => 0.0,
            'prescription_id' => null,
        ];

        $lensTypeId = (int) $line['lens_type_id'];
        $coatingId  = (int) $line['lens_coating_id'];
        $rxId       = (int) $line['prescription_id'];
        if ($lensTypeId <= 0 && $coatingId <= 0 && $rxId <= 0) {
            return [$item, '']; // no lenses chosen
        }

        // Lenses: only for frames that can take them, only with a prescription
        if ((int) $product['needs_lenses'] !== 1) {
            return [null, $product['product_title'] . ' cannot take prescription lenses.'];
        }
        if (!isset($records['lens_types'][$lensTypeId])) {
            return [null, 'choose a lens type.'];
        }
        if ($coatingId > 0 && !isset($records['coatings'][$coatingId])) {
            return [null, 'choose a coating from the list.'];
        }
        if (!isset($records['prescriptions'][$rxId])) {
            return [null, 'choose one of this patient\'s prescriptions (enter their folder number first).'];
        }

        $item['lens_type_id']    = $lensTypeId;
        $item['prescription_id'] = $rxId;
        $item['lens_price']      = (float) $records['lens_types'][$lensTypeId]['lens_price'];
        if ($coatingId > 0) {
            $item['lens_coating_id'] = $coatingId;
            $item['lens_price']     += (float) $records['coatings'][$coatingId]['lens_price'];
        }
        return [$item, ''];
    }

    /**
     * Check what is paid now: all, part or nothing, but never more than the total.
     * @return array [amount paid, errors]
     */
    private function checkSalePayment(array $data, float $total): array
    {
        $errors = [];
        $paid   = 0.0;

        if ($data['amount_paid'] !== '') {
            // Digits, with up to two decimals
            if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/', $data['amount_paid'])) {
                $errors['amount_paid'] = 'Enter the amount paid, for example 150 or 150.50.';
            } else {
                $paid = round((float) $data['amount_paid'], 2);
                if ($paid > $total) {
                    $errors['amount_paid'] = 'The amount paid cannot be more than the total (' . money($total) . ').';
                }
            }
        }
        if ($paid > 0 && !in_array($data['method'], self::PAYMENT_METHODS, true)) {
            $errors['method'] = 'Choose how the customer paid.';
        }
        if (strlen($data['reference']) > 100 || strlen($data['notes']) > 255) {
            $errors['reference'] = 'The reference can be up to 100 characters and notes up to 255.';
        }
        return [$paid, $errors];
    }

    // =================================================================
    // CUSTOMER: order history and tracking
    // =================================================================

    public function getCustomerOrders(int $customerId): array
    {
        return $this->order->getCustomerOrders($customerId);
    }

    /**
     * Find an order for the "Track your order" form (invoice + phone).
     * @return array ['order_id' => N] or ['error' => message]
     */
    public function findForTracking(string $invoiceNo, string $phone): array
    {
        // Used by the Track Order page and the chat: stops people guessing
        if (too_many_tries('track', client_ip(), 20, 600)) {
            return ['error' => 'Too many tries. Please wait 10 minutes, or call us.'];
        }

        $invoiceNo = strtoupper(trim($invoiceNo));
        $phone     = str_replace([' ', '-'], '', trim($phone));

        if (!preg_match('/^INV-\d{4}-\d{5}$/', $invoiceNo) || !preg_match('/^(\+233|0)[235][0-9]{8}$/', $phone)) {
            return ['error' => 'Enter the invoice number (e.g. INV-2026-00012) and the phone number used for the order.'];
        }

        // Phones are saved as +233..., but people type 024... : try both spellings
        $local  = preg_replace('/^\+233/', '0', $phone);
        $phones = [preg_replace('/^0/', '+233', $local), $local];

        $orderId = $this->order->findOrderForTracking($invoiceNo, $phones);
        if ($orderId === null) {
            add_try('track', client_ip());
            // The same message whether the invoice or the phone is wrong,
            // so nobody can find out which invoice numbers exist
            return ['error' => 'We could not find an order with that invoice number and phone number.'];
        }
        return ['order_id' => $orderId];
    }

    /**
     * An order a customer may track: their own (logged in), or one they
     * found with the invoice + phone form in this session.
     * @return array|false
     */
    public function getTrackedOrder(int $orderId, ?int $customerId, array $foundIds)
    {
        $order = $this->order->getOrderForStaff($orderId);
        if (!$order) {
            return false;
        }
        $isOwner = $customerId !== null && (int) $order['customer_id'] === $customerId;
        $wasFound = in_array($orderId, array_map('intval', $foundIds), true);
        return ($isOwner || $wasFound) ? $order : false;
    }

    /**
     * The progress tracker: one entry per step of this order's journey
     * (statusFlow), saying whether it is done and when. A step that was
     * skipped counts as done but has no date.
     * @return array each: name (shown to the customer), done (bool), current (bool), date (or null)
     */
    public static function trackingSteps(array $order): array
    {
        // The first time each status was reached
        $reachedAt = [];
        foreach ($order['history'] as $h) {
            $reachedAt[$h['status']] = $reachedAt[$h['status']] ?? $h['changed_at'];
        }

        $flow = self::statusFlow($order);
        $currentIndex = array_search($order['order_status'], $flow, true);
        $steps = [];
        foreach ($flow as $i => $status) {
            $steps[] = [
                'name'    => self::stepName($status, $order),
                'done'    => $currentIndex !== false && $i <= $currentIndex,
                'current' => $currentIndex === $i,
                'date'    => $reachedAt[$status] ?? null,
            ];
        }
        return $steps;
    }

    // =================================================================
    // STAFF: Orders and Lab
    // =================================================================

    // The journey of an order with prescription lenses: the lab cuts the
    // lenses and fits them into the frame. Steps may be skipped, but never
    // gone back on.
    public const STATUS_FLOW = ['Pending', 'Cutting', 'Fitting', 'Ready', 'Delivered'];

    // The journey of an order with no lenses to make: ready-made items
    // from stock (sunglasses, a frame on its own, lens cleaner ...).
    // The front desk takes the item from stock, checks it and packs it,
    // so there is no Cutting or Fitting.
    public const READY_MADE_FLOW = ['Pending', 'Ready', 'Delivered'];

    /**
     * True if the lab has work to do: at least one item has prescription
     * lenses (a lens type was chosen).
     * @param array $order  with 'items' (from getOrderForStaff or getTrackedOrder)
     */
    public static function needsLab(array $order): bool
    {
        foreach ($order['items'] ?? [] as $item) {
            if (!empty($item['lens_type'])) {
                return true;
            }
        }
        return false;
    }

    /** The price of one of an order line: frame or product + lenses. */
    public static function eachPrice(array $item): float
    {
        return (float) $item['unit_price'] + (float) $item['lens_price'];
    }

    /** The steps this order goes through. */
    public static function statusFlow(array $order): array
    {
        $flow = self::needsLab($order) ? self::STATUS_FLOW : self::READY_MADE_FLOW;
        // An older order that was already moved to a lab step keeps the full journey
        return in_array($order['order_status'], $flow, true) || $order['order_status'] === 'Cancelled'
            ? $flow : self::STATUS_FLOW;
    }

    /** A step's name for the customer, e.g. "Cutting lenses" or "Collected". */
    public static function stepName(string $status, array $order): string
    {
        $names = [
            'Pending'   => 'Order received',
            'Cutting'   => 'Cutting lenses',
            'Fitting'   => 'Fitting lenses',
            'Ready'     => $order['delivery_method'] === 'Delivery' ? 'Ready to send' : 'Ready to collect',
            'Delivered' => $order['delivery_method'] === 'Delivery' ? 'Delivered' : 'Collected',
        ];
        return $names[$status] ?? $status;
    }

    // Every status, for the tabs and badges (must match the ENUM in co_orders)
    public const ORDER_STATUSES = ['Pending', 'Cutting', 'Fitting', 'Ready', 'Delivered', 'Cancelled'];

    // The only statuses a Lab Technician may set. Handing over (Delivered)
    // and cancelling are done at the front desk. [Confirm with the owner.]
    public const LAB_STATUSES = ['Cutting', 'Fitting', 'Ready'];

    public const ORDER_SOURCES = ['Online', 'In-store'];

    // Orders on each page of the staff list
    public const STAFF_PER_PAGE = 25;

    /**
     * Read and clean the order list filters from the address bar.
     * A Lab Technician starts on the "In the lab" tab.
     */
    public function cleanStaffFilters(array $get, string $role): array
    {
        $default = $role === 'Lab Technician' ? 'lab' : '';
        $status  = (string) ($get['status'] ?? $default);
        if ($status !== '' && $status !== 'lab' && !in_array($status, self::ORDER_STATUSES, true)) {
            $status = '';
        }

        $source = (string) ($get['source'] ?? '');
        if (!in_array($source, self::ORDER_SOURCES, true)) {
            $source = '';
        }

        return [
            'status' => $status,
            'source' => $source,
            'q'      => mb_substr(trim((string) ($get['q'] ?? '')), 0, 100),
            'page'   => max(1, (int) ($get['page'] ?? 1)),
        ];
    }

    /** One page of orders and the page numbers. */
    public function getStaffOrderPage(array $filters): array
    {
        $total = $this->order->countOrders($filters);
        $pages = max(1, (int) ceil($total / self::STAFF_PER_PAGE));
        $page  = min($filters['page'], $pages);

        $orders = $this->order->getOrders($filters, self::STAFF_PER_PAGE, ($page - 1) * self::STAFF_PER_PAGE);
        return ['orders' => $orders, 'total' => $total, 'page' => $page, 'pages' => $pages];
    }

    public function countByStatus(): array
    {
        return $this->order->countByStatus();
    }

    /** Orders with lenses still being made (the "In the lab" tab). */
    public function countInLab(): int
    {
        return $this->order->countOrders(['status' => 'lab', 'source' => '', 'q' => '', 'page' => 1]);
    }

    /** @return array|false */
    public function getOrderForStaff(int $orderId)
    {
        return $this->order->getOrderForStaff($orderId);
    }

    /**
     * The statuses this role may move this order to next.
     * The same list is used to show the buttons AND to check the action,
     * so a role can never do something its buttons do not offer.
     */
    public function allowedStatuses(array $order, string $role): array
    {
        $current = $order['order_status'];

        // A delivered or cancelled order is finished
        if ($current === 'Delivered' || $current === 'Cancelled') {
            return [];
        }

        // Every step after the current one in this order's journey (steps may be skipped)
        $flow     = self::statusFlow($order);
        $position = array_search($current, $flow, true);
        $next     = array_slice($flow, $position + 1);

        // Lenses must never be cut to a prescription nobody has checked.
        // Until the optometrist checks every uploaded prescription in the
        // order, it cannot move forward (it can still be cancelled).
        if (self::uncheckedPrescriptions($order) > 0) {
            $next = [];
        }

        // The lab only works on orders with lenses; ready-made items are
        // prepared and handed over by the front desk
        if ($role === 'Lab Technician') {
            return self::needsLab($order) ? array_values(array_intersect($next, self::LAB_STATUSES)) : [];
        }

        // Receptionist and Admin may also cancel
        $next[] = 'Cancelled';
        return $next;
    }

    /**
     * How many pairs in this order are waiting for an uploaded
     * prescription to be checked by the optometrist.
     * @param array $order  from getOrderForStaff() (items include rx_source and rx_verified)
     */
    public static function uncheckedPrescriptions(array $order): int
    {
        $count = 0;
        foreach ($order['items'] as $item) {
            if ($item['rx_source'] === 'Upload' && (int) $item['rx_verified'] !== 1) {
                $count++;
            }
        }
        return $count;
    }

    /**
     * Move an order to a new status.
     * @return array ['success' => bool, 'message' => text]
     */
    public function changeStatus(int $orderId, string $newStatus, string $note, int $staffId, string $role): array
    {
        $order = $this->order->getOrderForStaff($orderId);
        if (!$order) {
            return ['success' => false, 'message' => 'That order was not found.'];
        }

        if (!in_array($newStatus, $this->allowedStatuses($order, $role), true)) {
            return ['success' => false,
                    'message' => 'Order ' . $order['invoice_no'] . ' cannot be moved from ' . $order['order_status'] . ' to ' . $newStatus . '.'];
        }
        if (strlen($note) > 255) {
            return ['success' => false, 'message' => 'The note can be up to 255 characters.'];
        }

        // A cancelled order's items go back into stock
        $restock = $newStatus === 'Cancelled';
        $returned = $this->order->changeStatus($orderId, $newStatus, $staffId, $note !== '' ? $note : null, $restock);
        if ($returned === false) {
            return ['success' => false, 'message' => "We couldn't change the status. Please try again."];
        }

        require_once __DIR__ . '/../classes/AuditClass.php';
        (new AuditClass())->log($staffId, 'ORDER_STATUS',
            $order['invoice_no'] . ': ' . $order['order_status'] . ' to ' . $newStatus . ($note !== '' ? ' (' . $note . ')' : ''),
            'co_orders', $orderId);

        // Extra reminders for the member of staff
        $message = $order['invoice_no'] . ' is now ' . $newStatus . '.';
        $balance = (float) $order['order_total'] - (float) $order['amount_paid'];

        if ($newStatus === 'Delivered' && $balance > 0) {
            $message .= ' Note: ' . money($balance) . ' is still owed on this order.';
        }
        if ($newStatus === 'Cancelled') {
            $message .= $returned > 0
                ? ' ' . $returned . ' item(s) are back in stock.'
                : ' No stock had been taken for this order, so stock is unchanged.';
            if ((float) $order['amount_paid'] > 0) {
                $message .= ' The customer paid ' . money($order['amount_paid'])
                          . '. Refund it by hand (Paystack dashboard or cash).';
            }
        }

        // Tell the customer their order is ready (SMS and email)
        if ($newStatus === 'Ready') {
            require_once __DIR__ . '/NotificationController.php';
            (new NotificationController())->orderReady($orderId);
            $message .= ' A message to the customer has been sent or is waiting on the Messages page.';
        }

        return ['success' => true, 'message' => $message];
    }

    // =================================================================
    // Helpers used only inside this controller
    // =================================================================

    /**
     * The cart lines as order items, with today's prices fixed in.
     * A pair of prescription glasses keeps its lens type, coating, lens
     * price and prescription, so the lab knows what to make.
     */
    private function snapshotItems(array $cartItems): array
    {
        $items = [];
        foreach ($cartItems as $item) {
            $items[] = [
                'product_id'      => (int) $item['product_id'],
                'product_title'   => $item['product_title'],
                'qty'             => (int) $item['qty'],
                'unit_price'      => (float) $item['product_price'],
                'lens_type_id'    => $item['has_lenses'] ? (int) $item['lens_type_id'] : null,
                'lens_coating_id' => $item['has_lenses'] && $item['lens_coating_id'] !== null
                                     ? (int) $item['lens_coating_id'] : null,
                'lens_price'      => (float) $item['lens_price'],
                'prescription_id' => $item['prescription_id'] !== null && $item['has_lenses']
                                     ? (int) $item['prescription_id'] : null,
                'colour_name'     => $item['colour_name'] ?? null,
            ];
        }
        return $items;
    }

    /** Cedis to pesewas, as a whole number (GH₵ 250.50 → 25050). */
    private function toPesewas(float $amount): int
    {
        return (int) round($amount * 100);
    }

    /**
     * Rebuild the order from the customer's saved cart, for when the
     * session was lost between paying and coming back. Delivery defaults
     * to Pickup, and a note asks staff to confirm with the customer.
     */
    private function rebuildCheckout(int $customerId): ?array
    {
        $summary = $this->cartController->getCartSummary(['customer_id' => $customerId, 'guest_key' => null]);
        if (empty($summary['items']) || $summary['has_problems']) {
            return null;
        }

        $items = $this->snapshotItems($summary['items']);

        return [
            'reference'        => '',
            'customer_id'      => $customerId,
            'order_total'      => round($summary['subtotal'], 2),
            'items'            => $items,
            'delivery_method'  => 'Pickup',
            'delivery_address' => null,
            'notes'            => '[Delivery choice was lost after payment. Please confirm pickup or delivery with the customer.]',
        ];
    }
}
