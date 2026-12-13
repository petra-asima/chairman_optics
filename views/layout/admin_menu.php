<?php
// The back-office menu, and which roles can see each item.
// Admin sees everything, so Admin is not listed. An empty roles list
// means every staff role can see it.
// 'ready' => false shows the item greyed out until that page is built.
// 'subpages' (optional) are other pages in the same section, so the
// menu item stays highlighted on them too.
// 'group' puts related items under one heading in the sidebar, so staff
// scan a few short groups instead of one long list (Hick's law, proximity).
// [Confirm the role access with the owner.]
return [
    ['group' => 'Overview', 'label' => 'Dashboard', 'icon' => 'dashboard', 'page' => 'views/admin/dashboard.php', 'roles' => [], 'ready' => true],

    ['group' => 'Clinic', 'label' => 'Patients', 'icon' => 'folder_shared', 'page' => 'views/admin/patients.php',
     'roles' => ['Receptionist', 'Optometrist'], 'ready' => true, 'subpages' => ['patient_form.php', 'patient_detail.php']],
    ['group' => 'Clinic', 'label' => 'Appointments', 'icon' => 'calendar_month', 'page' => 'views/admin/appointments.php',
     'roles' => ['Receptionist', 'Optometrist'], 'ready' => true, 'subpages' => ['appointment_form.php']],
    ['group' => 'Clinic', 'label' => 'Eye Exams', 'icon' => 'visibility', 'page' => 'views/admin/exams.php',
     'roles' => ['Optometrist'], 'ready' => true, 'subpages' => ['exam_form.php', 'exam_detail.php']],
    ['group' => 'Clinic', 'label' => 'Prescriptions to Check', 'icon' => 'fact_check', 'page' => 'views/admin/prescriptions.php',
     'roles' => ['Optometrist'], 'ready' => true, 'subpages' => ['prescription_check.php']],

    ['group' => 'Shop and lab', 'label' => 'Orders and Lab', 'icon' => 'precision_manufacturing', 'page' => 'views/admin/orders.php',
     'roles' => ['Receptionist', 'Lab Technician'], 'ready' => true, 'subpages' => ['order_detail.php']],
    ['group' => 'Shop and lab', 'label' => 'Products and Stock', 'icon' => 'inventory_2', 'page' => 'views/admin/product.php',
     'roles' => ['Receptionist'], 'ready' => true, 'subpages' => ['product_form.php', 'brand.php', 'category.php', 'stock.php', 'lens_options.php', 'product_insights.php']],
    ['group' => 'Shop and lab', 'label' => 'Frame Designer', 'icon' => 'design_services', 'page' => 'views/admin/frame_options.php',
     'roles' => ['Receptionist'], 'ready' => true],
    ['group' => 'Shop and lab', 'label' => 'Reviews', 'icon' => 'reviews', 'page' => 'views/admin/reviews.php',
     'roles' => ['Receptionist'], 'ready' => true],

    ['group' => 'Money', 'label' => 'Payments and Invoices', 'icon' => 'receipt_long', 'page' => 'views/admin/payments.php',
     'roles' => ['Receptionist', 'Accountant'], 'ready' => true, 'subpages' => ['sale_form.php', 'record_payment.php']],
    ['group' => 'Money', 'label' => 'Expenses', 'icon' => 'payments', 'page' => 'views/admin/expenses.php',
     'roles' => ['Accountant'], 'ready' => true],
    ['group' => 'Money', 'label' => 'Debtors', 'icon' => 'account_balance_wallet', 'page' => 'views/admin/debtors.php',
     'roles' => ['Receptionist', 'Accountant'], 'ready' => true],
    ['group' => 'Money', 'label' => 'Reports (P&L)', 'icon' => 'monitoring', 'page' => 'views/admin/reports.php',
     'roles' => ['Accountant'], 'ready' => true],

    ['group' => 'Communication', 'label' => 'Messages', 'icon' => 'forum', 'page' => 'views/admin/notifications.php',
     'roles' => ['Receptionist'], 'ready' => true],
    ['group' => 'Communication', 'label' => 'Website Enquiries', 'icon' => 'contact_mail', 'page' => 'views/admin/enquiries.php',
     'roles' => ['Receptionist'], 'ready' => true],
    ['group' => 'Communication', 'label' => 'Chatbot Answers', 'icon' => 'smart_toy', 'page' => 'views/admin/chatbot.php',
     'roles' => ['Receptionist', 'Optometrist'], 'ready' => true, 'subpages' => ['chatbot_form.php']],
    ['group' => 'Communication', 'label' => 'Blog Posts', 'icon' => 'article', 'page' => 'views/admin/blog.php',
     'roles' => ['Optometrist'], 'ready' => true, 'subpages' => ['blog_form.php']],

    ['group' => 'Administration', 'label' => 'Business Settings', 'icon' => 'storefront', 'page' => 'views/admin/settings.php',
     'roles' => ['Admin'], 'ready' => true],
    ['group' => 'Administration', 'label' => 'Staff Accounts', 'icon' => 'badge', 'page' => 'views/admin/staff.php',
     'roles' => ['Admin'], 'ready' => true, 'subpages' => ['staff_form.php']],
    ['group' => 'Administration', 'label' => 'Audit Trail', 'icon' => 'history', 'page' => 'views/admin/audit_log.php',
     'roles' => ['Admin'], 'ready' => true],
];
