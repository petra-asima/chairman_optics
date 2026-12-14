<?php
require_once __DIR__ . '/../classes/ShopFeatureClass.php';
require_once __DIR__ . '/../classes/AuditClass.php';

class ShopFeatureController
{
    public const COMPARE_MAX   = 3;
    public const RECENT_MAX    = 8;
    public const EXTRA_PHOTOS  = 6;
    public const INSIGHT_DAYS  = 30;

    private $shop;

    public function __construct()
    {
        $this->shop = new ShopFeatureClass();
    }

    // Product page

    public function getProductPageExtras(array $product, ?int $customerId): array
    {
        $productId = (int) $product['product_id'];
        $this->shop->recordView($productId, $customerId);
        $recentIds = $this->rememberRecent($productId);

        $reviews = $this->shop->getApprovedReviews($productId);
        $average = empty($reviews) ? null : round(array_sum(array_column($reviews, 'rating')) / count($reviews), 1);

        $reviewState = 'login';
        $myReview = false;
        if ($customerId !== null) {
            $myReview = $this->shop->getCustomerReview($customerId, $productId);
            if ($myReview) {
                $reviewState = 'done';
            } elseif ($this->shop->customerReceivedProduct($customerId, $productId)) {
                $reviewState = 'can';
            } else {
                $reviewState = 'not_bought';
            }
        }

        return [
            'reviews'      => $reviews,
            'average'      => $average,
            'review_state' => $reviewState,
            'my_review'    => $myReview,
            'wished'       => $customerId !== null && $this->shop->isWished($customerId, $productId),
            'images'       => $this->shop->getProductImages($productId),
            'in_compare'   => in_array($productId, $_SESSION['compare'] ?? [], true),
            'recent'       => $this->shop->getShopProductsByIds(array_diff($recentIds, [$productId])),
        ];
    }

    private function rememberRecent(int $productId): array
    {
        $list = array_values(array_diff($_SESSION['recently_viewed'] ?? [], [$productId]));
        array_unshift($list, $productId);
        $_SESSION['recently_viewed'] = array_slice($list, 0, self::RECENT_MAX);
        return $_SESSION['recently_viewed'];
    }

    public function getRecentlyViewed(int $limit = 4): array
    {
        return array_slice($this->shop->getShopProductsByIds($_SESSION['recently_viewed'] ?? []), 0, $limit);
    }

    // Reviews

    /**
     * Save a review. It is shown only after staff approve it.
     * @return array ['success' => bool, 'message' => text]
     */
    public function addReview(int $customerId, string $firstName, string $lastName, int $productId, string $rating, string $comment): array
    {
        if ($this->shop->getCustomerReview($customerId, $productId)) {
            return ['success' => false, 'message' => 'You have already reviewed this product. Thank you!'];
        }
        if (!$this->shop->customerReceivedProduct($customerId, $productId)) {
            return ['success' => false, 'message' => 'Only customers who have received this product can review it.'];
        }
        $stars = filter_var($rating, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 5]]);
        if ($stars === false) {
            return ['success' => false, 'message' => 'Please choose 1 to 5 stars.'];
        }
        $comment = trim($comment);
        if (mb_strlen($comment) < 10 || mb_strlen($comment) > 1000) {
            return ['success' => false, 'message' => 'Please write a review of 10 to 1000 characters.'];
        }
        // Only the first name and an initial are shown, for privacy
        $name = mb_substr($firstName, 0, 40) . ($lastName !== '' ? ' ' . mb_strtoupper(mb_substr($lastName, 0, 1)) . '.' : '');
        if ($this->shop->addReview($productId, $customerId, $name, $stars, $comment) === false) {
            return ['success' => false, 'message' => "We couldn't save your review. Please try again."];
        }
        return ['success' => true, 'message' => 'Thank you! Your review will appear once our team has checked it.'];
    }

    public function getReviewPage(string $status): array
    {
        $status = in_array($status, ['Pending', 'Approved', 'Hidden'], true) ? $status : 'Pending';
        return ['status' => $status, 'counts' => $this->shop->countReviewsByStatus(), 'reviews' => $this->shop->getReviewsForStaff($status)];
    }

    public function moderateReview(int $reviewId, string $newStatus, int $staffId): array
    {
        if (!in_array($newStatus, ['Approved', 'Hidden'], true)) {
            return ['success' => false, 'message' => 'Choose Approve or Hide.'];
        }
        $review = $this->shop->setReviewStatus($reviewId, $newStatus, $staffId);
        if (!$review) {
            return ['success' => false, 'message' => 'That review was not found.'];
        }
        (new AuditClass())->log($staffId, 'UPDATE', $newStatus . ' review #' . $reviewId . ' of ' . $review['product_title'], 'co_reviews', $reviewId);
        return ['success' => true, 'message' => 'Review ' . ($newStatus === 'Approved' ? 'approved: it now shows on the product page.' : 'hidden from the shop.')];
    }

    // Wishlist

    public function toggleWish(int $customerId, int $productId, string $productTitle): array
    {
        if ($this->shop->isWished($customerId, $productId)) {
            $this->shop->removeWish($customerId, $productId);
            return ['success' => true, 'message' => $productTitle . ' was removed from your saved items.'];
        }
        $this->shop->addWish($customerId, $productId);
        return ['success' => true, 'message' => $productTitle . ' was saved. Find it in My Account > Saved Items.'];
    }

    public function getWishlist(int $customerId): array
    {
        return $this->shop->getWishlist($customerId);
    }

    public function getWishedProductIds(int $customerId): array
    {
        return $this->shop->getWishedProductIds($customerId);
    }

    // Compare (kept in the session, up to COMPARE_MAX products)

    public function toggleCompare(int $productId, string $productTitle): array
    {
        $list = $_SESSION['compare'] ?? [];
        if (in_array($productId, $list, true)) {
            $_SESSION['compare'] = array_values(array_diff($list, [$productId]));
            return ['success' => true, 'message' => $productTitle . ' was removed from the comparison.'];
        }
        if (count($list) >= self::COMPARE_MAX) {
            return ['success' => false, 'message' => 'You can compare up to ' . self::COMPARE_MAX . ' products. Remove one first.'];
        }
        $list[] = $productId;
        $_SESSION['compare'] = $list;
        return ['success' => true, 'message' => $productTitle . ' was added to the comparison (' . count($list) . ' of ' . self::COMPARE_MAX . ').'];
    }

    public function getCompareProducts(): array
    {
        $products = $this->shop->getShopProductsByIds($_SESSION['compare'] ?? []);
        $_SESSION['compare'] = array_map(fn($p) => (int) $p['product_id'], $products);
        return $products;
    }

    public static function compareCount(): int
    {
        return count($_SESSION['compare'] ?? []);
    }

    // Recommended for you

    public function getRecommendations(int $customerId, int $limit = 4): array
    {
        $interests = $this->shop->getInterests($customerId);
        if (empty($interests['cat']) && empty($interests['brand'])) {
            return [];
        }
        $scored = [];
        foreach ($this->shop->getCandidates(array_keys($interests['cat']), array_keys($interests['brand'])) as $p) {
            if (in_array((int) $p['product_id'], $interests['exclude'], true)) {
                continue;
            }
            $p['score'] = ($interests['cat'][$p['product_cat'] ?? ''] ?? 0)
                        + ($interests['brand'][$p['product_brand'] ?? ''] ?? 0);
            $scored[] = $p;
        }
        usort($scored, fn($a, $b) => $b['score'] <=> $a['score'] ?: $b['product_id'] <=> $a['product_id']);
        return array_slice($scored, 0, $limit);
    }

    // Extra product photos (staff, on the product form)

    public function getProductImages(int $productId): array
    {
        return $this->shop->getProductImages($productId);
    }

    /**
     * Save new extra photos and remove the ticked ones.
     * @param array $uploads  a list of files (ExamController::listUploads format)
     * @param array $removeIds image_ids to delete
     * @return string an error message, or '' when all went well
     */
    public function updateExtraPhotos(int $productId, array $uploads, array $removeIds, ProductController $products): string
    {
        if (!$uploads && !$removeIds) {
            return '';
        }
        if (count($uploads) > self::EXTRA_PHOTOS) {
            return 'A product can have up to ' . self::EXTRA_PHOTOS . ' extra photos.';
        }

        $paths = [];
        foreach ($uploads as $file) {
            $saved = $products->saveImage($file);
            if (isset($saved['error'])) {
                foreach ($paths as $path) {
                    $products->deleteImage($path);
                }
                return 'Extra photo "' . $file['name'] . '": ' . $saved['error'];
            }
            if ($saved['path'] !== null) {
                $paths[] = $saved['path'];
            }
        }

        $result = $this->shop->updateProductImages($productId, $paths, $removeIds, self::EXTRA_PHOTOS);
        foreach ($result['removed'] ?? $paths as $path) {
            $products->deleteImage($path);
        }
        if (isset($result['error'])) {
            return $result['error'];
        }
        return '';
    }

    // Product insights (staff)

    public function getInsights(): array
    {
        $since = date('Y-m-d H:i:s', strtotime('-' . self::INSIGHT_DAYS . ' days'));
        $rows  = $this->shop->getInsights($since);
        foreach ($rows as &$r) {
            $r['views'] = (int) $r['views'];
            $r['sold']  = (int) $r['sold'];
            $r['saved'] = (int) $r['saved'];
            $r['conversion'] = $r['views'] > 0 ? round($r['sold'] / $r['views'] * 100, 1) : null;
        }
        unset($r);

        $byViews = $rows;
        usort($byViews, fn($a, $b) => $b['views'] <=> $a['views']);
        $bySaves = $rows;
        usort($bySaves, fn($a, $b) => $b['saved'] <=> $a['saved']);

        return [
            'days'        => self::INSIGHT_DAYS,
            'rows'        => $byViews,
            'most_viewed' => array_slice(array_filter($byViews, fn($r) => $r['views'] > 0), 0, 8),
            'not_selling' => array_slice(array_values(array_filter($byViews, fn($r) => $r['views'] >= 5 && $r['sold'] === 0)), 0, 8),
            'most_saved'  => array_slice(array_filter($bySaves, fn($r) => $r['saved'] > 0), 0, 8),
            'total_views' => array_sum(array_column($rows, 'views')),
            'total_sold'  => array_sum(array_column($rows, 'sold')),
        ];
    }
}
