<?php
// "Mark as Answered" on the Website Enquiries page.
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/ContactController.php';

require_post('views/admin/enquiries.php');

require_staff(['Receptionist']);

require_csrf('views/admin/enquiries.php');

$result = (new ContactController())->markHandled((int) ($_POST['message_id'] ?? 0), (int) $_SESSION['staff_id']);
set_flash($result['success'] ? 'success' : 'error', $result['message']);
redirect('views/admin/enquiries.php');
