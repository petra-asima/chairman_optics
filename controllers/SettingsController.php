<?php
require_once __DIR__ . '/../classes/SettingsClass.php';
require_once __DIR__ . '/../classes/AuditClass.php';

class SettingsController
{
    private const PHOTO_FOLDER    = __DIR__ . '/../images/site/';
    private const PHOTO_MAX_BYTES = 3 * 1024 * 1024;
    private const PHOTO_TYPES     = ['image/jpeg' => 'jpg', 'image/png' => 'png'];

    public const DAY_NAMES = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday',
                              5 => 'Friday', 6 => 'Saturday', 0 => 'Sunday'];

    private $settings;

    public function __construct()
    {
        $this->settings = new SettingsClass();
    }

    public function getTabFields(string $tab): array
    {
        return array_filter(settings_fields(), fn($f) => $f['tab'] === $tab);
    }

    public function getValues(): array
    {
        $values = [];
        foreach (array_keys(settings_fields()) as $key) {
            $values[$key] = setting($key);
        }
        return $values;
    }

    /** When the settings were last saved, and by whom. @return array|false */
    public function getLastChange()
    {
        try {
            return $this->settings->getLastChange();
        } catch (mysqli_sql_exception $ex) {
            return false;
        }
    }

    /**
     * Check and save one tab.
     * @param array $post   the form ($_POST)
     * @param array $files  $_FILES (for the shop photo)
     * @return array ['success' => true, 'message'] or ['success' => false, 'errors']
     */
    public function saveTab(string $tab, array $post, array $files, int $staffId): array
    {
        if (!isset(settings_tabs()[$tab])) {
            return ['success' => false, 'errors' => ['form' => 'Unknown settings tab.']];
        }

        $fields = $this->getTabFields($tab);
        $errors = [];
        $clean  = [];

        foreach ($fields as $key => $field) {
            if ($field['type'] === 'image') {
                continue;
            }
            [$value, $error] = $this->checkField($field, $post[$key] ?? null);
            if ($error !== '') {
                $errors[$key] = $error;
            }
            $clean[$key] = $value;
        }

        if ($tab === 'hours' && !isset($errors['open_time']) && !isset($errors['close_time']) && !isset($errors['slot_minutes'])) {
            $open  = strtotime('2000-01-01 ' . $clean['open_time']);
            $close = strtotime('2000-01-01 ' . $clean['close_time']);
            if ($close - $open < (int) $clean['slot_minutes'] * 60) {
                $errors['close_time'] = 'Closing time must be after the opening time, with room for at least one appointment.';
            }
        }

        $newPhoto = null;
        if (isset($fields['about_photo'])) {
            $upload = $files['about_photo'] ?? [];
            if (($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $photoError = $this->checkPhoto($upload);
                if ($photoError !== '') {
                    $errors['about_photo'] = $photoError;
                } else {
                    $newPhoto = $upload;
                }
            }
        }

        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors, 'values' => $clean];
        }

        $oldPhoto = setting('about_photo');
        if ($newPhoto !== null) {
            $saved = $this->storePhoto($newPhoto);
            if ($saved === false) {
                return ['success' => false, 'errors' => ['about_photo' => "We couldn't save the photo. Please try again."], 'values' => $clean];
            }
            $clean['about_photo'] = $saved;
        } elseif (isset($fields['about_photo']) && ($post['remove_about_photo'] ?? '') === '1') {
            $clean['about_photo'] = '';
        }

        $changed = [];
        foreach ($clean as $key => $value) {
            if ($value !== setting($key)) {
                $changed[$key] = $value;
            }
        }
        if (empty($changed)) {
            return ['success' => true, 'message' => 'Nothing was changed.'];
        }

        if (!$this->settings->saveMany($changed, $staffId)) {
            if (isset($changed['about_photo']) && $changed['about_photo'] !== '') {
                $this->deletePhoto($changed['about_photo']);
            }
            return ['success' => false, 'errors' => ['form' => "We couldn't save the settings. Please try again."], 'values' => $clean];
        }

        if (isset($changed['about_photo']) && $oldPhoto !== '') {
            $this->deletePhoto($oldPhoto);
        }

        (new AuditClass())->log($staffId, 'UPDATE', $this->describeChanges($changed), 'co_settings', null);

        setting('business_name', true);
        return ['success' => true,
                'message' => settings_tabs()[$tab] . ' saved (' . count($changed) . ' change' . (count($changed) === 1 ? '' : 's') . '). The website shows the new details straight away.'];
    }

    // Checking one field

    /**
     * Check one value against its field's rules.
     * @return array [the cleaned value as text, an error message or '']
     */
    private function checkField(array $field, $raw): array
    {
        $label = $field['label'];

        if ($field['type'] === 'days') {
            $days = is_array($raw) ? array_values(array_unique(array_map('intval', $raw))) : [];
            $days = array_values(array_filter($days, fn($d) => $d >= 0 && $d <= 6));
            sort($days);
            if (count($days) === 7) {
                return [implode(',', $days), 'The clinic must be open on at least one day.'];
            }
            return [implode(',', $days), ''];
        }
        if ($field['type'] === 'checkbox') {
            return [$raw === '1' ? '1' : '0', ''];
        }

        $value = is_string($raw) ? trim(str_replace("\r\n", "\n", $raw)) : '';
        $required = !empty($field['required']);

        if ($value === '') {
            return ['', $required ? 'Please fill in ' . lcfirst($label) . '.' : ''];
        }

        switch ($field['type']) {
            case 'text':
            case 'textarea':
                if (mb_strlen($value) > $field['max']) {
                    return [$value, $label . ' can be up to ' . $field['max'] . ' characters.'];
                }
                if ($field['type'] === 'text' && strpos($value, "\n") !== false) {
                    return [$value, $label . ' must be on one line.'];
                }
                return [$value, ''];

            case 'phone':
                $digits = preg_replace('/[\s-]/', '', $value);
                if (!preg_match('/^(\+?233|0)([235][0-9]{8})$/', $digits, $m)) {
                    return [$value, 'Enter a Ghana phone number, e.g. 024 123 4567.'];
                }
                $local = '0' . $m[2];
                return [substr($local, 0, 3) . ' ' . substr($local, 3, 3) . ' ' . substr($local, 6), ''];

            case 'email':
                if (!filter_var($value, FILTER_VALIDATE_EMAIL) || strlen($value) > 100) {
                    return [$value, 'Enter a valid email address.'];
                }
                return [$value, ''];

            case 'url':
                // Only https links, so a link can never be javascript: or similar
                if (strlen($value) > 255 || !filter_var($value, FILTER_VALIDATE_URL) || stripos($value, 'https://') !== 0) {
                    return [$value, 'Enter the full address, starting with https://'];
                }
                return [$value, ''];

            case 'youtube':
                if (!self::youtubeId($value)) {
                    return [$value, 'Paste a YouTube video link, e.g. https://www.youtube.com/watch?v=XXXXXXXXXXX'];
                }
                return [$value, ''];

            case 'time':
                if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $value)) {
                    return [$value, 'Enter a time such as 08:00.'];
                }
                return [$value, ''];

            case 'int':
                $number = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => $field['min'], 'max_range' => $field['max']]]);
                if ($number === false) {
                    return [$value, 'Enter a whole number from ' . $field['min'] . ' to ' . $field['max'] . '.'];
                }
                return [(string) $number, ''];

            case 'select':
                if (!isset($field['options'][$value])) {
                    return [$value, 'Choose one of the options.'];
                }
                return [$value, ''];

            case 'lines':
                $lines = array_values(array_filter(array_map('trim', explode("\n", $value)), fn($l) => $l !== ''));
                if (count($lines) < $field['min']) {
                    return [$value, 'Enter at least ' . $field['min'] . ' lines.'];
                }
                if (count($lines) > $field['max']) {
                    return [$value, 'You can enter up to ' . $field['max'] . ' lines.'];
                }
                foreach ($lines as $i => $line) {
                    if (mb_strlen($line) > $field['item_max']) {
                        return [$value, 'Line ' . ($i + 1) . ' is too long (up to ' . $field['item_max'] . ' characters).'];
                    }
                    if (!empty($field['pairs'])) {
                        $parts = array_map('trim', explode('|', $line, 2));
                        if (count($parts) < 2 || $parts[0] === '' || $parts[1] === '') {
                            return [$value, 'Line ' . ($i + 1) . ' needs both parts, separated by | (see the example).'];
                        }
                    }
                }
                return [implode("\n", $lines), ''];
        }
        return [$value, ''];
    }

    public static function youtubeId(string $url): string
    {
        if (preg_match('~^https://(?:www\.)?(?:youtube\.com/watch\?v=|youtu\.be/|youtube\.com/shorts/)([A-Za-z0-9_-]{11})~', $url, $m)) {
            return $m[1];
        }
        return '';
    }

    // The shop photo

    private function checkPhoto(array $file): string
    {
        if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE
            || ($file['error'] === UPLOAD_ERR_OK && $file['size'] > self::PHOTO_MAX_BYTES)) {
            return 'The photo is larger than 3 MB.';
        }
        if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
            return 'The photo did not upload. Please try again.';
        }
        $type = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        if (!isset(self::PHOTO_TYPES[$type])) {
            return 'The photo must be a JPG or PNG.';
        }
        return '';
    }

    /** @return string|false the saved path, e.g. images/site/about_ab12cd34.jpg */
    private function storePhoto(array $file)
    {
        $type = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $name = 'about_' . bin2hex(random_bytes(6)) . '.' . self::PHOTO_TYPES[$type];
        require_once __DIR__ . '/../core/upload_storage.php';
        if (!store_uploaded_file($file['tmp_name'], self::PHOTO_FOLDER, $name)) {
            log_error('Could not save the About photo. Check permissions on images/site/.');
            return false;
        }
        return 'images/site/' . $name;
    }

    private function deletePhoto(string $path): void
    {
        if (!preg_match('~^images/site/about_[a-f0-9]{12}\.(jpg|png)$~D', $path)) {
            return;
        }
        $full = self::PHOTO_FOLDER . basename($path);
        if (is_file($full)) {
            unlink($full);
        }
    }

    private function describeChanges(array $changed): string
    {
        $fields = settings_fields();
        $parts  = [];
        foreach ($changed as $key => $value) {
            $old = setting($key);
            $short = !in_array($fields[$key]['type'], ['textarea', 'lines', 'image'], true) && mb_strlen($old . $value) < 80;
            $parts[] = $fields[$key]['label'] . ($short ? ' (' . ($old === '' ? 'empty' : $old) . ' to ' . ($value === '' ? 'empty' : $value) . ')' : '');
        }
        return mb_substr('Changed business settings: ' . implode(', ', $parts), 0, 1000);
    }
}
