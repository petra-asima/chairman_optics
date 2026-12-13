<?php
// Model: SQL for the shop's extra features:
//   reviews (co_reviews), wishlist (co_wishlist), product views
//   (co_product_views), extra product photos (co_product_images),
//   "recommended for you", and the product insights for staff.
require_once __DIR__ . '/../core/db_class.php';

class ShopFeatureClass extends Database
{
    // The product columns every shop list needs (cards, wishlist, compare),
    // with the average star rating of approved reviews
    private const PRODUCT_COLUMNS =
        "p.product_id, p.product_title, p.product_price, p.product_image, p.product_colour,
         p.product_gender, p.product_stock, p.needs_lenses, p.product_cat, p.product_brand,
         c.cat_name, b.brand_name,
         (SELECT ROUND(AVG(r.rating), 1) FROM co_reviews r WHERE r.product_id = p.product_id AND r.review_status = 'Approved') AS avg_rating,
         (SELECT COUNT(*) FROM co_reviews r WHERE r.product_id = p.product_id AND r.review_status = 'Approved') AS review_count";

    private const PRODUCT_JOINS =
        ' FROM co_products p
          JOIN co_categories c ON c.cat_id = p.product_cat
          LEFT JOIN co_brands b ON b.brand_id = p.product_brand';

    // Only products customers may buy online
    private const SHOP_ONLY = ' p.is_active = 1 AND p.is_service = 0';

    // =================================================================
    // Reviews
    // =================================================================

    /** Approved reviews for a product, newest first. */
    public function getApprovedReviews(int $productId): array
    {
        $stmt = $this->conn->prepare(
            "SELECT reviewer_name, rating, comment, created_at FROM co_reviews
             WHERE product_id = ? AND review_status = 'Approved'
             ORDER BY created_at DESC, review_id DESC"
        );
        $stmt->bind_param('i', $productId);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    /**
     * Has this customer received this product? Only people who bought it
     * may review it, so reviews come from real customers.
     * "Received" = it is in one of their orders that was Delivered.
     */
    public function customerReceivedProduct(int $customerId, int $productId): bool
    {
        $stmt = $this->conn->prepare(
            "SELECT 1 FROM co_orderdetails d JOIN co_orders o ON o.order_id = d.order_id
             WHERE o.customer_id = ? AND d.product_id = ? AND o.order_status = 'Delivered' LIMIT 1"
        );
        $stmt->bind_param('ii', $customerId, $productId);
        $stmt->execute();
        $found = $stmt->get_result()->fetch_row() !== null;
        $stmt->close();
        return $found;
    }

    /** This customer's review of a product, if they wrote one. @return array|false */
    public function getCustomerReview(int $customerId, int $productId)
    {
        $stmt = $this->conn->prepare('SELECT * FROM co_reviews WHERE customer_id = ? AND product_id = ?');
        $stmt->bind_param('ii', $customerId, $productId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ?: false;
    }

    /** @return int|false the new review_id (it waits for staff approval) */
    public function addReview(int $productId, int $customerId, string $name, int $rating, string $comment)
    {
        try {
            $stmt = $this->conn->prepare(
                'INSERT INTO co_reviews (product_id, customer_id, reviewer_name, rating, comment) VALUES (?, ?, ?, ?, ?)'
            );
            $stmt->bind_param('iisis', $productId, $customerId, $name, $rating, $comment);
            $stmt->execute();
            $id = $stmt->insert_id;
            $stmt->close();
            return $id;
        } catch (mysqli_sql_exception $ex) {
            log_error('addReview failed: ' . $ex->getMessage());
            return false;
        }
    }

    /** Reviews for staff, by status (Pending first in the page), with the product name. */
    public function getReviewsForStaff(string $status, int $limit = 100): array
    {
        $stmt = $this->conn->prepare(
            'SELECT r.*, p.product_title FROM co_reviews r
             JOIN co_products p ON p.product_id = r.product_id
             WHERE r.review_status = ?
             ORDER BY r.created_at DESC LIMIT ?'
        );
        $stmt->bind_param('si', $status, $limit);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    public function countReviewsByStatus(): array
    {
        $counts = ['Pending' => 0, 'Approved' => 0, 'Hidden' => 0];
        foreach ($this->conn->query('SELECT review_status, COUNT(*) n FROM co_reviews GROUP BY review_status')->fetch_all(MYSQLI_ASSOC) as $row) {
            $counts[$row['review_status']] = (int) $row['n'];
        }
        return $counts;
    }

    /** Approve or hide a review. @return array|false the review before the change */
    public function setReviewStatus(int $reviewId, string $status, int $staffId)
    {
        $stmt = $this->conn->prepare('SELECT r.*, p.product_title FROM co_reviews r JOIN co_products p ON p.product_id = r.product_id WHERE r.review_id = ?');
        $stmt->bind_param('i', $reviewId);
        $stmt->execute();
        $review = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$review) {
            return false;
        }
        $stmt = $this->conn->prepare('UPDATE co_reviews SET review_status = ?, moderated_by = ? WHERE review_id = ?');
        $stmt->bind_param('sii', $status, $staffId, $reviewId);
        $stmt->execute();
        $stmt->close();
        return $review;
    }

    // =================================================================
    // Wishlist
    // =================================================================

    public function isWished(int $customerId, int $productId): bool
    {
        $stmt = $this->conn->prepare('SELECT 1 FROM co_wishlist WHERE customer_id = ? AND product_id = ?');
        $stmt->bind_param('ii', $customerId, $productId);
        $stmt->execute();
        $found = $stmt->get_result()->fetch_row() !== null;
        $stmt->close();
        return $found;
    }

    public function addWish(int $customerId, int $productId): bool
    {
        // INSERT IGNORE: adding something already saved is not an error
        $stmt = $this->conn->prepare('INSERT IGNORE INTO co_wishlist (customer_id, product_id) VALUES (?, ?)');
        $stmt->bind_param('ii', $customerId, $productId);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    public function removeWish(int $customerId, int $productId): bool
    {
        $stmt = $this->conn->prepare('DELETE FROM co_wishlist WHERE customer_id = ? AND product_id = ?');
        $stmt->bind_param('ii', $customerId, $productId);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    /** A customer's saved products that are still in the shop, newest first. */
    public function getWishlist(int $customerId): array
    {
        $stmt = $this->conn->prepare(
            'SELECT ' . self::PRODUCT_COLUMNS . ', w.added_at' . self::PRODUCT_JOINS . '
             JOIN co_wishlist w ON w.product_id = p.product_id
             WHERE w.customer_id = ? AND' . self::SHOP_ONLY . '
             ORDER BY w.added_at DESC'
        );
        $stmt->bind_param('i', $customerId);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    // =================================================================
    // Product views, recently viewed, compare
    // =================================================================

    public function recordView(int $productId, ?int $customerId): void
    {
        $stmt = $this->conn->prepare('INSERT INTO co_product_views (product_id, customer_id) VALUES (?, ?)');
        $stmt->bind_param('ii', $productId, $customerId);
        $stmt->execute();
        $stmt->close();
    }

    /** Shop products with these ids, in the same order as the ids. */
    public function getShopProductsByIds(array $ids): array
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        if (empty($ids)) {
            return [];
        }
        $marks = implode(',', array_fill(0, count($ids), '?'));
        $stmt  = $this->conn->prepare(
            'SELECT ' . self::PRODUCT_COLUMNS . self::PRODUCT_JOINS . ' WHERE p.product_id IN (' . $marks . ') AND' . self::SHOP_ONLY
        );
        $stmt->bind_param(str_repeat('i', count($ids)), ...$ids);
        $stmt->execute();
        $byId = array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC), null, 'product_id');
        $stmt->close();

        $ordered = [];
        foreach ($ids as $id) {
            if (isset($byId[$id])) {
                $ordered[] = $byId[$id];
            }
        }
        return $ordered;
    }

    // =================================================================
    // Recommended for you
    // =================================================================

    /**
     * What a customer seems interested in: the categories and brands of
     * products they bought (weight 3), saved (weight 2) and looked at in
     * the last 90 days (weight 1).
     * @return array ['cat' => [cat_id => weight], 'brand' => [brand_id => weight], 'exclude' => [product ids]]
     */
    public function getInterests(int $customerId): array
    {
        $stmt = $this->conn->prepare(
            "SELECT p.product_id, p.product_cat, p.product_brand, x.weight, x.kind
             FROM (
                 SELECT d.product_id, 3 AS weight, 'bought' AS kind FROM co_orderdetails d
                 JOIN co_orders o ON o.order_id = d.order_id
                 WHERE o.customer_id = ? AND o.order_status <> 'Cancelled'
                 UNION ALL
                 SELECT product_id, 2, 'saved' FROM co_wishlist WHERE customer_id = ?
                 UNION ALL
                 SELECT product_id, 1, 'viewed' FROM co_product_views
                 WHERE customer_id = ? AND viewed_at >= NOW() - INTERVAL 90 DAY
             ) x
             JOIN co_products p ON p.product_id = x.product_id
             WHERE p.is_service = 0"
        );
        $stmt->bind_param('iii', $customerId, $customerId, $customerId);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        $interests = ['cat' => [], 'brand' => [], 'exclude' => []];
        foreach ($rows as $r) {
            $interests['cat'][$r['product_cat']] = ($interests['cat'][$r['product_cat']] ?? 0) + $r['weight'];
            if ($r['product_brand'] !== null) {
                $interests['brand'][$r['product_brand']] = ($interests['brand'][$r['product_brand']] ?? 0) + $r['weight'];
            }
            // Do not recommend what they already bought or saved
            if ($r['kind'] !== 'viewed') {
                $interests['exclude'][] = (int) $r['product_id'];
            }
        }
        return $interests;
    }

    /** Shop products in stock from any of these categories or brands. */
    public function getCandidates(array $catIds, array $brandIds): array
    {
        $catIds   = array_map('intval', $catIds) ?: [0];
        $brandIds = array_map('intval', $brandIds) ?: [0];
        $sql = 'SELECT ' . self::PRODUCT_COLUMNS . self::PRODUCT_JOINS . '
                WHERE' . self::SHOP_ONLY . ' AND p.product_stock > 0
                  AND (p.product_cat IN (' . implode(',', array_fill(0, count($catIds), '?')) . ')
                       OR p.product_brand IN (' . implode(',', array_fill(0, count($brandIds), '?')) . '))';
        $params = array_merge($catIds, $brandIds);
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param(str_repeat('i', count($params)), ...$params);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    // =================================================================
    // Extra product photos
    // =================================================================

    public function getProductImages(int $productId): array
    {
        $stmt = $this->conn->prepare('SELECT image_id, image_path FROM co_product_images WHERE product_id = ? ORDER BY sort_order, image_id');
        $stmt->bind_param('i', $productId);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    public function addProductImage(int $productId, string $path, int $sortOrder): bool
    {
        $stmt = $this->conn->prepare('INSERT INTO co_product_images (product_id, image_path, sort_order) VALUES (?, ?, ?)');
        $stmt->bind_param('isi', $productId, $path, $sortOrder);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    /** Remove one extra photo of this product. @return string|false the file path, to delete the file */
    public function deleteProductImage(int $imageId, int $productId)
    {
        $stmt = $this->conn->prepare('SELECT image_path FROM co_product_images WHERE image_id = ? AND product_id = ?');
        $stmt->bind_param('ii', $imageId, $productId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$row) {
            return false;
        }
        $stmt = $this->conn->prepare('DELETE FROM co_product_images WHERE image_id = ?');
        $stmt->bind_param('i', $imageId);
        $stmt->execute();
        $stmt->close();
        return $row['image_path'];
    }

    // =================================================================
    // Product insights (staff)
    // =================================================================

    /**
     * For every product in the shop since a date: page views, units sold
     * (orders that were not cancelled), times saved to a wishlist, and the
     * average rating.
     */
    public function getInsights(string $since): array
    {
        $stmt = $this->conn->prepare(
            "SELECT p.product_id, p.product_title, p.product_stock, c.cat_name,
                    (SELECT COUNT(*) FROM co_product_views v WHERE v.product_id = p.product_id AND v.viewed_at >= ?) AS views,
                    (SELECT COALESCE(SUM(d.qty), 0) FROM co_orderdetails d JOIN co_orders o ON o.order_id = d.order_id
                     WHERE d.product_id = p.product_id AND o.order_status <> 'Cancelled' AND o.order_date >= ?) AS sold,
                    (SELECT COUNT(*) FROM co_wishlist w WHERE w.product_id = p.product_id) AS saved,
                    (SELECT ROUND(AVG(r.rating), 1) FROM co_reviews r WHERE r.product_id = p.product_id AND r.review_status = 'Approved') AS avg_rating
             FROM co_products p
             JOIN co_categories c ON c.cat_id = p.product_cat
             WHERE p.is_active = 1 AND p.is_service = 0"
        );
        $stmt->bind_param('ss', $since, $since);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }
}
