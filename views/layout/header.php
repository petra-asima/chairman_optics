<?php
// Shared top of every customer page: <head>, site header and menu.
// Set $pageTitle before including this file.
$pageTitle = $pageTitle ?? SITE_NAME;

// The Shop menu lists the categories that have products in the shop,
// so the links always match what staff have added.
require_once __DIR__ . '/../../controllers/ProductController.php';
$menuCategories = (new ProductController())->getShopCategories();

// Number on the cart icon. cart_owner() is only read here, never
// created, because the page has already started sending HTML.
require_once __DIR__ . '/../../controllers/CartController.php';
$cartCount = (new CartController())->countItems(cart_owner());

// "You are here": the menu item for the current page is marked, so visitors
// always know where they are (visibility of system status).
$herePage = basename($_SERVER['SCRIPT_NAME'] ?? '');
$navHere  = fn(array $pages): bool => in_array($herePage, $pages, true);
$hereAttr = fn(array $pages): string => $navHere($pages) ? ' is-current" aria-current="page' : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> | <?= e(SITE_NAME) ?></title>
    <?php
    // For search engines and for link previews on WhatsApp and Facebook.
    // A page can set $pageDescription and $pageImage before including this file.
    $metaDescription = $pageDescription ?? (SITE_FULL_NAME . ': ' . setting('tagline'));
    $metaImage       = site_link($pageImage ?? 'images/logo.png');
    $metaUrl         = site_link(ltrim(substr($_SERVER['REQUEST_URI'] ?? '', strlen(BASE_URL)), '/'));
    ?>
    <meta name="description" content="<?= e($metaDescription) ?>">
    <link rel="canonical" href="<?= e($metaUrl) ?>">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="<?= e(SITE_FULL_NAME) ?>">
    <meta property="og:title" content="<?= e($pageTitle) ?>">
    <meta property="og:description" content="<?= e($metaDescription) ?>">
    <meta property="og:image" content="<?= e($metaImage) ?>">
    <meta property="og:url" content="<?= e($metaUrl) ?>">
    <meta name="twitter:card" content="summary_large_image">
    <?php require __DIR__ . '/styles.php'; ?>
    <?php if (!empty($isClinicHome)): ?>
        <link rel="stylesheet" href="<?= url('css/home.css') ?>">
        <script defer src="<?= url('js/home.js') ?>"></script>
    <?php endif; ?>
    <?php require __DIR__ . '/display_head.php'; ?>
</head>
<body<?= !empty($isClinicHome) ? ' id="home-top" class="clinic-home"' : '' ?>>
<a href="#main-content" class="skip-link">Skip to main content</a>

<!-- Accessibility strip: display options are the first thing on every page.
     The link to the Accessibility page sits inside the Display options menu. -->
<div class="utility-bar">
    <div class="container utility-inner">
        <?php $displayStyle = 'strip'; require __DIR__ . '/display_options.php'; ?>
    </div>
</div>

<header class="site-header">
    <div class="container">
        <div class="header-bar">
            <a href="<?= url('index.php') ?>" class="logo">
                <img src="<?= url('images/logo.png') ?>" alt="<?= e(SITE_FULL_NAME) ?> – home" class="logo-img">
            </a>

            <!-- Cart icon for phones and tablets, where the menu is folded away -->
            <a href="<?= url('views/cart.php') ?>" class="cart-link cart-link-mobile">
                <span class="material-symbols-outlined" aria-hidden="true">shopping_cart</span>
                <span class="visually-hidden">My cart</span>
                <?php if ($cartCount > 0): ?>
                    <span class="cart-badge"><?= $cartCount ?></span>
                    <span class="visually-hidden">items</span>
                <?php endif; ?>
            </a>

            <button type="button" class="menu-toggle" aria-label="Open menu" aria-expanded="false" aria-controls="main-nav">
                <span class="material-symbols-outlined" aria-hidden="true">menu</span>
            </button>

            <nav class="main-nav" id="main-nav" aria-label="Main menu">
                <ul class="nav-list">
                    <li><a href="<?= url('index.php') ?>" class="nav-link<?= $hereAttr(['index.php']) ?>">Home</a></li>

                    <li><a href="<?= url('views/services.php') ?>" class="nav-link<?= $hereAttr(['services.php']) ?>">Services</a></li>

                    <?php if (setting_pairs('team') !== []): ?>
                        <li class="dropdown">
                            <button type="button" class="nav-link dropdown-toggle<?= $navHere(['about.php']) ? ' is-current' : '' ?>" aria-expanded="false">
                                About Us <span class="material-symbols-outlined" aria-hidden="true">expand_more</span>
                            </button>
                            <ul class="dropdown-menu">
                                <li><a href="<?= url('views/about.php') ?>">Overview</a></li>
                                <li><a href="<?= url('views/about.php#team') ?>">Our Team</a></li>
                            </ul>
                        </li>
                    <?php else: ?>
                        <li><a href="<?= url('views/about.php') ?>" class="nav-link<?= $hereAttr(['about.php']) ?>">About Us</a></li>
                    <?php endif; ?>

                    <li class="dropdown">
                        <button type="button" class="nav-link dropdown-toggle<?= $navHere(['prescription_order.php', 'track_order.php']) ? ' is-current' : '' ?>" aria-expanded="false">
                            Pages <span class="material-symbols-outlined" aria-hidden="true">expand_more</span>
                        </button>
                        <ul class="dropdown-menu">
                            <li><a href="<?= url('views/prescription_order.php') ?>">Order with Prescription</a></li>
                            <li><a href="<?= url('views/track_order.php') ?>">Track Your Order</a></li>
                            <li><a href="<?= url('index.php#faq') ?>">FAQ</a></li>
                            <?php if (!empty(setting_pairs('testimonials'))): /* only when there are some */ ?>
                                <li><a href="<?= url('index.php#testimonials') ?>">Testimonials</a></li>
                            <?php endif; ?>
                        </ul>
                    </li>

                    <li class="dropdown">
                        <button type="button" class="nav-link dropdown-toggle<?= $navHere(['all_products.php', 'frame_gallery.php', 'single_product.php', 'cart.php', 'checkout.php']) ? ' is-current' : '' ?>" aria-expanded="false">
                            Shop <span class="material-symbols-outlined" aria-hidden="true">expand_more</span>
                        </button>
                        <ul class="dropdown-menu">
                            <li><a href="<?= url('views/all_products.php') ?>">All Products</a></li>
                            <?php foreach ($menuCategories as $menuCat): ?>
                                <li><a href="<?= url('views/all_products.php?cat=' . (int) $menuCat['cat_id']) ?>"><?= e($menuCat['cat_name']) ?></a></li>
                            <?php endforeach; ?>
                        </ul>
                    </li>

                    <li><a href="<?= url('views/blog.php') ?>" class="nav-link<?= $hereAttr(['blog.php']) ?>">Blog</a></li>
                    <li><a href="<?= url('views/contact.php') ?>" class="nav-link<?= $hereAttr(['contact.php']) ?>">Contact</a></li>
                </ul>

                <div class="header-actions">
                    <a href="<?= url('views/cart.php') ?>" class="nav-link cart-link">
                        <span class="material-symbols-outlined" aria-hidden="true">shopping_cart</span>
                        <span class="visually-hidden">My cart,</span>
                        <?php if ($cartCount > 0): ?>
                            <span class="cart-badge"><?= $cartCount ?></span>
                            <span class="visually-hidden">item<?= $cartCount === 1 ? '' : 's' ?></span>
                        <?php else: ?>
                            <span class="visually-hidden">empty</span>
                        <?php endif; ?>
                    </a>

                    <?php if (is_logged_in()): ?>
                        <div class="dropdown">
                            <button type="button" class="nav-link dropdown-toggle account-link" aria-expanded="false">
                                <span class="material-symbols-outlined" aria-hidden="true">account_circle</span>
                                <?= e($_SESSION['customer_name']) ?>
                                <span class="material-symbols-outlined" aria-hidden="true">expand_more</span>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-right">
                                <li><a href="<?= url('views/account/my_account.php') ?>">My Account</a></li>
                                <li><a href="<?= url('views/account/order_history.php') ?>">My Orders</a></li>
                                <li><a href="<?= url('views/account/my_appointments.php') ?>">My Appointments</a></li>
                                <li>
                                    <!-- A form, not a link, so another website cannot log people out -->
                                    <form action="<?= url('logout.php') ?>" method="POST" class="menu-form">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="menu-form-button">Log Out</button>
                                    </form>
                                </li>
                            </ul>
                        </div>
                    <?php elseif (is_staff_logged_in()): ?>
                        <a href="<?= url('views/admin/dashboard.php') ?>" class="nav-link account-link">
                            <span class="material-symbols-outlined" aria-hidden="true">dashboard</span>
                            Dashboard
                        </a>
                    <?php else: ?>
                        <a href="<?= url('views/login.php') ?>" class="nav-link account-link">
                            <span class="material-symbols-outlined" aria-hidden="true">person</span>
                            Log In
                        </a>
                    <?php endif; ?>
                    <a href="<?= url('views/book_appointment.php') ?>" class="btn btn-primary"<?= $navHere(['book_appointment.php']) ? ' aria-current="page"' : '' ?>>Book an Eye Exam</a>
                </div>
            </nav>
        </div>
    </div>
</header>

<main id="main-content" tabindex="-1">
<?php
// One-time success or error message from the last action
require __DIR__ . '/flash_toast.php';
?>
