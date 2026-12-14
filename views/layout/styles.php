<?php
$stylesheets = [
    'base',
    'staff',
    'shop',
    'clinic',
    'account',
    'public',
    'accessibility',
    'features',
    'spacing',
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
