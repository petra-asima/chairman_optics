<?php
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
    ['group' => 'Communication', 'label' => 'Blog Posts', 'icon' => 'article', 'page' => 'views/admin/blog.php',
     'roles' => ['Optometrist'], 'ready' => true, 'subpages' => ['blog_form.php']],

    ['group' => 'Administration', 'label' => 'Business Settings', 'icon' => 'storefront', 'page' => 'views/admin/settings.php',
     'roles' => ['Admin'], 'ready' => true],
    ['group' => 'Administration', 'label' => 'Staff Accounts', 'icon' => 'badge', 'page' => 'views/admin/staff.php',
     'roles' => ['Admin'], 'ready' => true, 'subpages' => ['staff_form.php']],
    ['group' => 'Administration', 'label' => 'Audit Trail', 'icon' => 'history', 'page' => 'views/admin/audit_log.php',
     'roles' => ['Admin'], 'ready' => true],
];
