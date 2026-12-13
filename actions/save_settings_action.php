<?php
// Handles one tab of the Business Settings page (views/admin/settings.php).
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/SettingsController.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('views/admin/settings.php');
}

// Only the Admin changes business settings
require_staff(['Admin']);

$tab      = (string) ($_POST['tab'] ?? 'business');
$formPage = 'views/admin/settings.php?tab=' . (isset(settings_tabs()[$tab]) ? $tab : 'business');

// A photo bigger than the server allows empties the whole form
if (empty($_POST) && ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    set_flash('error', 'That photo is too large. Please choose one under 3 MB.');
    redirect('views/admin/settings.php?tab=content');
}

if (!csrf_valid()) {
    set_flash('error', 'Your session expired. Please try again.');
    redirect($formPage);
}

$result = (new SettingsController())->saveTab($tab, $_POST, $_FILES, (int) $_SESSION['staff_id']);

if (!$result['success']) {
    // Keep what was typed, so nothing has to be entered again
    $_SESSION['form_errors'] = $result['errors'];
    set_old($result['values'] ?? []);
    redirect($formPage);
}

clear_old();
set_flash('success', $result['message']);
redirect($formPage);
