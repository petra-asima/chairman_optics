<?php
$pageTitle = $pageTitle ?? SITE_NAME;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> | <?= e(SITE_NAME) ?></title>
    <?php require __DIR__ . '/styles.php'; ?>
    <?php require __DIR__ . '/display_head.php'; ?>
</head>
<body>

<main class="auth-page" id="main-content">
    <a href="<?= url('index.php') ?>" class="back-link">
    <span class="material-symbols-outlined" aria-hidden="true">arrow_back</span>
    Back to home
</a>

    <?php
    require __DIR__ . '/flash_toast.php';
    ?>