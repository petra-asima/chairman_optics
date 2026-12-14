<?php
// Controller: ordering prescription glasses online, and the optometrist's
// check of prescriptions that customers upload.
//
// How a customer orders a pair:
//   1. choose a frame that can take lenses (needs_lenses = 1)
//   2. choose a lens type and, if they like, a coating
//   3. use a prescription from their eye exam here, or upload a photo/PDF
// The pair goes into the cart as its own line. The price of the lenses is
// added to the frame price, and the order is paid for at the normal checkout.
//
// Safety rule: an uploaded prescription is only a picture until the
// optometrist has read it and typed in the values. The lab cannot start an
// order until every upload in it is checked (OrderController::allowedStatuses).
require_once __DIR__ . '/../classes/PrescriptionClass.php';
require_once __DIR__ . '/../classes/ProductClass.php';
require_once __DIR__ . '/../classes/CartClass.php';
require_once __DIR__ . '/CartController.php';
require_once __DIR__ . '/../classes/PatientClass.php';
require_once __DIR__ . '/../classes/AuditClass.php';
require_once __DIR__ . '/ExamController.php';

class PrescriptionController
{
    // Older prescriptions are not offered for new glasses. Set by the Admin
    // on Business Settings > Shop and orders (24 months by default).
    public static function validMonths(): int
    {
        return setting_int('rx_valid_months');
    }

    /** "2 years" or "18 months", for the website text. */
    public static function validPeriodText(): string
    {
        $months = self::validMonths();
        return $months % 12 === 0 ? ($months / 12) . ' year' . ($months === 12 ? '' : 's') : $months . ' months';
    }

    // Upload rules (the same as exam attachments)
    public const MAX_FILE_MB = 5;
    private const FILE_TYPES = [
        'application/pdf' => 'pdf',
        'image/jpeg'      => 'jpg',
        'image/png'       => 'png',
    ];
    private const UPLOAD_FOLDER = __DIR__ . '/../uploads/prescriptions/';

    private $prescription;
    private $product;

    public function __construct()
    {
        $this->prescription = new PrescriptionClass();
        $this->product      = new ProductClass();
    }

    /** The oldest date a prescription may have and still be used. */
    private function validSince(): string
    {
        return date('Y-m-d H:i:s', strtotime('-' . self::validMonths() . ' months'));
    }

    // =================================================================
    // CUSTOMER: the order form
    // =================================================================

    /**
     * A frame customers can order with lenses, or false.
     * It must be in the shop, in stock and able to take lenses, and if it
     * comes in colours, at least one colour must be in stock.
     * The frame's colours are added as 'colours'.
     * @return array|false
     */
    public function getLensFrame(int $productId)
    {
        $frame = $this->product->getShopProductById($productId);
        if (!$frame || (int) $frame['needs_lenses'] !== 1 || (int) $frame['product_stock'] < 1) {
            return false;
        }
        $frame['colours'] = (new ProductColourClass())->getColours($productId);
        if (!empty($frame['colours'])
            && empty(array_filter($frame['colours'], fn($c) => (int) $c['in_stock'] === 1))) {
            return false;
        }
        return $frame;
    }

    /** Frames that take lenses and are in stock, for "choose a frame". */
    public function getLensFrames(): array
    {
        $frames = $this->product->getShopProducts(
            ['q' => '', 'cat' => 0, 'brand' => 0, 'colour' => '', 'gender' => '', 'min' => null, 'max' => null],
            'newest', 200, 0
        );
        return array_values(array_filter($frames,
            fn($p) => (int) $p['needs_lenses'] === 1 && (int) $p['product_stock'] > 0));
    }

    /** The lens types and coatings customers can choose (switched-on ones only). */
    public function getLensChoices(): array
    {
        $active = array_filter($this->product->getAllLensOptions(), fn($l) => (int) $l['is_active'] === 1);
        // Cheapest first, so the everyday choice (usually single vision) is at the top
        usort($active, fn($a, $b) => (float) $a['lens_price'] <=> (float) $b['lens_price']);
        return [
            'lens_types' => array_values(array_filter($active, fn($l) => $l['option_group'] === 'Lens type')),
            'coatings'   => array_values(array_filter($active, fn($l) => $l['option_group'] === 'Coating')),
        ];
    }

    /** The customer's prescriptions that are recent enough to use. */
    public function getCustomerPrescriptions(int $customerId): array
    {
        return $this->prescription->getCustomerPrescriptions($customerId, $this->validSince());
    }

    /**
     * A short description of a prescription for the customer, e.g.
     * "Eye exam on 12 Nov 2026" or "Uploaded on 3 Dec 2026 (being checked)".
     */
    public static function describe(array $rx): string
    {
        $date = date('j M Y', strtotime($rx['created_at'] ?? $rx['rx_date']));
        if (($rx['source'] ?? $rx['rx_source']) === 'Exam') {
            return 'From your eye exam on ' . $date;
        }
        $checked = (int) ($rx['is_verified'] ?? $rx['rx_verified'] ?? 0) === 1;
        return 'Uploaded on ' . $date . ($checked ? ' (checked by our optometrist)' : ' (our optometrist will check it)');
    }

    /**
     * Check the form and put the pair of glasses in the customer's cart.
     * @param array $data  product_id, colour_id (0 if the frame has no colours), lens_type_id,
     *                     lens_coating_id, rx_choice ('saved' or 'upload'), saved_rx_id, rx_notes
     * @param array $file  $_FILES['prescription_file'] (or an empty array)
     * @return array ['success' => true, 'message' => ...] or ['success' => false, 'errors' => [...]]
     */
    public function addToCart(int $customerId, array $data, array $file): array
    {
        $frame = $this->getLensFrame((int) $data['product_id']);
        if (!$frame) {
            return ['success' => false, 'errors' => ['form' => 'Sorry, that frame cannot be ordered with lenses right now.']];
        }

        $errors  = [];

        // The frame's colour, if it comes in colours
        $colourChoice = (new CartController())->checkColour((int) $frame['product_id'], (int) $data['colour_id']);
        if ($colourChoice['error'] !== '') {
            $errors['colour_id'] = $colourChoice['error'];
        }
        $colour = $colourChoice['colour'];

        $choices = $this->getLensChoices();
        $types   = array_column($choices['lens_types'], null, 'lens_id');
        $coats   = array_column($choices['coatings'], null, 'lens_id');

        // Lens type is required; the coating is optional (0 = no coating)
        $lensTypeId = (int) $data['lens_type_id'];
        if (!isset($types[$lensTypeId])) {
            $errors['lens_type_id'] = 'Please choose a lens type.';
        }
        $coatingId = (int) $data['lens_coating_id'];
        if ($coatingId !== 0 && !isset($coats[$coatingId])) {
            $errors['lens_coating_id'] = 'Please choose a coating from the list, or No coating.';
        }

        // The prescription: one of theirs, or a new upload
        $rx = $this->checkPrescriptionChoice($customerId, $data, $file);
        $errors = array_merge($errors, $rx['errors']);

        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        // Save the upload only once everything else is fine
        $rxId  = $rx['rx_id'];
        $saved = null;
        if ($rx['upload'] !== null) {
            $saved = $this->saveUpload($customerId, $rx['upload'], $data['rx_notes']);
            if ($saved === false) {
                return ['success' => false, 'errors' => ['form' => "We couldn't save your prescription. Please try again."]];
            }
            $rxId = $saved['rx_id'];
        }

        $owner  = ['customer_id' => $customerId, 'guest_key' => null];
        $cartId = (new CartClass())->addLensItem($owner, (int) $frame['product_id'], $lensTypeId,
                                                 $coatingId !== 0 ? $coatingId : null, $rxId,
                                                 $colour !== null ? (int) $colour['colour_id'] : null);
        if ($cartId === false) {
            // Undo the upload, so no file is left without a cart line
            if ($saved !== null) {
                $this->discardUpload($saved);
            }
            return ['success' => false, 'errors' => ['form' => "We couldn't add the glasses to your cart. Please try again."]];
        }

        $lensPrice = (float) $types[$lensTypeId]['lens_price'] + ($coatingId !== 0 ? (float) $coats[$coatingId]['lens_price'] : 0.0);
        return ['success' => true,
                'message' => $frame['product_title'] . ($colour !== null ? ' in ' . $colour['colour_name'] : '')
                           . ' with ' . $types[$lensTypeId]['lens_name'] . ' lenses ('
                           . money((float) $frame['product_price'] + $lensPrice) . ') was added to your cart.'
                           . ($saved !== null ? ' Our optometrist will check your prescription before the lenses are made.' : '')];
    }

    // =================================================================
    // The prescription part of an order
    // =================================================================

    /**
     * Check how the customer is giving us their prescription.
     * @param array $data  rx_choice ('saved' or 'upload'), saved_rx_id, rx_notes
     * @param array $file  $_FILES['prescription_file'] (or an empty array)
     * @return array ['errors' => [field => message], 'rx_id' => a saved prescription's id (0 if none),
     *                'upload' => the checked file to save, or null]
     */
    public function checkPrescriptionChoice(int $customerId, array $data, array $file): array
    {
        $errors = [];
        $rxId   = 0;
        $upload = null;

        if (strlen($data['rx_notes']) > 255) {
            $errors['rx_notes'] = 'Notes can be up to 255 characters.';
        }

        if ($data['rx_choice'] === 'saved') {
            $rx = $this->prescription->getCustomerPrescription((int) $data['saved_rx_id'], $customerId, $this->validSince());
            if (!$rx) {
                $errors['saved_rx_id'] = 'Please choose one of your prescriptions from the list.';
            } else {
                $rxId = (int) $rx['prescription_id'];
            }
        } elseif ($data['rx_choice'] === 'upload') {
            $uploadError = $this->checkUpload($file);
            if ($uploadError !== '') {
                $errors['prescription_file'] = $uploadError;
            } else {
                $upload = $file;
            }
        } else {
            $errors['rx_choice'] = 'Please choose how you will give us your prescription.';
        }

        return ['errors' => $errors, 'rx_id' => $rxId, 'upload' => $upload];
    }

    /**
     * Save a checked upload: the file under a random name, and a
     * prescription row for the optometrist to check.
     * @return array|false ['rx_id' => ..., 'saved_name' => ...]
     */
    public function saveUpload(int $customerId, array $file, string $notes)
    {
        $savedName = $this->storeUpload($file);
        if ($savedName === false) {
            return false;
        }
        $patient = (new PatientClass())->getPatientByCustomerId($customerId);
        $rxId    = $this->prescription->addUpload(
            $customerId,
            $patient ? (int) $patient['patient_id'] : null,
            $savedName,
            $notes !== '' ? 'Customer note: ' . $notes : null
        );
        if ($rxId === false) {
            $this->deleteFile($savedName);
            return false;
        }
        return ['rx_id' => (int) $rxId, 'saved_name' => $savedName];
    }

    /** Undo saveUpload() when the cart line could not be saved. */
    public function discardUpload(array $saved): void
    {
        $this->prescription->deleteUnusedUpload($saved['rx_id']);
        $this->deleteFile($saved['saved_name']);
    }

    /** Check the uploaded file. @return string  an error message, or '' */
    private function checkUpload(array $file): string
    {
        $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($error === UPLOAD_ERR_NO_FILE) {
            return 'Please choose a photo or PDF of your prescription.';
        }
        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE
            || ($error === UPLOAD_ERR_OK && $file['size'] > self::MAX_FILE_MB * 1024 * 1024)) {
            return 'The file is larger than ' . self::MAX_FILE_MB . ' MB. Please take a smaller photo.';
        }
        if ($error !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
            return 'The file did not upload. Please try again.';
        }
        // The real type is read from the file, not from its name
        $type = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        if (!isset(self::FILE_TYPES[$type])) {
            return 'The file must be a JPG or PNG photo, or a PDF.';
        }
        return '';
    }

    /**
     * Move a checked upload into uploads/prescriptions/ under a random name,
     * so the name can never be guessed or run as code.
     * @return string|false  the saved file name
     */
    private function storeUpload(array $file)
    {
        $type      = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $savedName = 'rx_' . bin2hex(random_bytes(8)) . '.' . self::FILE_TYPES[$type];
        if (!move_uploaded_file($file['tmp_name'], self::UPLOAD_FOLDER . $savedName)) {
            log_error('Could not save a prescription upload. Check permissions on uploads/prescriptions/.');
            return false;
        }
        return $savedName;
    }

    private function deleteFile(string $savedName): void
    {
        $path = self::UPLOAD_FOLDER . basename($savedName);
        if (is_file($path)) {
            unlink($path);
        }
    }

    // =================================================================
    // STAFF: checking uploaded prescriptions (Optometrist and Admin)
    // =================================================================

    /** Uploads waiting to be checked, and the ones checked recently. */
    public function getCheckPage(): array
    {
        return [
            'waiting' => $this->prescription->getUploadsToCheck(),
            'checked' => $this->prescription->getRecentlyChecked(),
        ];
    }

    public function countUploadsToCheck(): int
    {
        return $this->prescription->countUploadsToCheck();
    }

    /** @return array|false */
    public function getUpload(int $prescriptionId)
    {
        return $this->prescription->getUploadForStaff($prescriptionId);
    }

    /**
     * The file of an uploaded prescription, for download_prescription_action.php.
     * @return array|false  full_path and a download name
     */
    public function getUploadFile(int $prescriptionId)
    {
        $rx = $this->prescription->getUploadForStaff($prescriptionId);
        if (!$rx || !$rx['file_path']) {
            return false;
        }
        // basename() keeps the path inside the uploads folder
        $fullPath = self::UPLOAD_FOLDER . basename($rx['file_path']);
        if (!is_file($fullPath)) {
            return false;
        }
        $extension = pathinfo($fullPath, PATHINFO_EXTENSION);
        return ['full_path' => $fullPath, 'file_name' => 'prescription_' . $prescriptionId . '.' . $extension];
    }

    /**
     * The optometrist has read an upload: save its values and mark it checked.
     * The values go through the same checks as an eye exam's refraction.
     * @return array ['success' => true, 'message' => ...] or ['success' => false, 'errors' => [...]]
     */
    public function verifyUpload(int $prescriptionId, array $data, int $staffId): array
    {
        $rx = $this->prescription->getUploadForStaff($prescriptionId);
        if (!$rx) {
            return ['success' => false, 'errors' => ['form' => 'That prescription was not found.']];
        }
        if ((int) $rx['is_verified'] === 1) {
            return ['success' => false, 'errors' => ['form' => 'This prescription has already been checked.']];
        }

        [$errors, $values] = (new ExamController())->validateRefraction($data);
        if ($values === null && empty($errors)) {
            $errors['re_sphere'] = 'Enter the values from the prescription (use 0 for a Plano sphere).';
        }
        if ($data['confirm_read'] !== '1') {
            $errors['confirm_read'] = 'Tick the box to confirm you have read the values from the file.';
        }
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        if (!$this->prescription->verifyUpload($prescriptionId, $values)) {
            return ['success' => false, 'errors' => ['form' => 'This prescription was checked by someone else just now. Please reload the page.']];
        }

        (new AuditClass())->log($staffId, 'UPDATE',
            'Checked uploaded prescription #' . $prescriptionId
            . ($rx['invoices'] ? ' for ' . $rx['invoices'] : ''),
            'co_prescriptions', $prescriptionId);

        return ['success' => true,
                'message' => 'Prescription #' . $prescriptionId . ' is checked.'
                           . ($rx['invoices'] ? ' The lab can now start ' . $rx['invoices'] . '.' : '')];
    }
}
