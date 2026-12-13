<?php
// sitemap.php: a list of every public page, product and blog article, in the
// format search engines read (sitemaps.org). Submit its address in Google
// Search Console so new products and articles are found quickly.
require_once __DIR__ . '/core/core.php';
require_once __DIR__ . '/controllers/ProductController.php';
require_once __DIR__ . '/controllers/BlogController.php';

header('Content-Type: application/xml; charset=utf-8');

$pages = ['index.php', 'views/services.php', 'views/about.php', 'views/all_products.php', 'views/prescription_order.php',
          'views/book_appointment.php', 'views/blog.php', 'views/contact.php', 'views/track_order.php', 'views/accessibility.php'];

$products = (new ProductController())->getNewestProducts(1000);
$posts    = (new BlogController())->getPublishedPosts();

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($pages as $page) {
    echo '  <url><loc>' . e(site_link($page)) . "</loc></url>\n";
}
foreach ($products as $p) {
    echo '  <url><loc>' . e(site_link('views/single_product.php?id=' . (int) $p['product_id'])) . "</loc></url>\n";
}
foreach ($posts as $post) {
    echo '  <url><loc>' . e(site_link('views/blog.php?id=' . (int) $post['post_id'])) . '</loc><lastmod>'
       . e(date('Y-m-d', strtotime($post['published_at']))) . "</lastmod></url>\n";
}
echo "</urlset>\n";
