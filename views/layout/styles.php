<?php
// The fonts and stylesheets every page uses (included by the three headers).
// The order matters: when two rules are equal, the one loaded last wins.
$stylesheets = [
    'base',          // colours, buttons, forms, messages, header and footer
    'staff',         // staff area: layout, tables, forms, dashboard
    'shop',          // shop, cart and checkout
    'clinic',        // orders, patients, appointments, exams, sales, reports
    'account',       // customer account, order tracking, prescription glasses
    'public',        // home, services, about, blog, contact
    'accessibility', // usability, accessibility and message notices
    'features',      // reviews, wishlist, compare, product page, chatbot
    'spacing',       // sizes and spacing of the customer pages
];
?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Outfit:wght@500;600;700&display=swap">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0">
    <link rel="icon" type="image/png" href="<?= url('images/favicon.png') ?>">
<?php foreach ($stylesheets as $name): ?>
    <link rel="stylesheet" href="<?= url('css/' . $name . '.css') ?>">
<?php endforeach; ?>
