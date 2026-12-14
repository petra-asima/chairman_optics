<?php
// Model: all SQL for the co_cart table lives here.
// Column names are kept from the shoppn lab: p_id (product), c_id
// (customer) and ip_add. ip_add now holds a guest's random cart code
// instead of their IP address (see cart_owner() in core.php).
//
// Every method takes an $owner array from cart_owner():
//   ['customer_id' => 5,    'guest_key' => null]    a logged-in customer
//   ['customer_id' => null, 'guest_key' => 'a1b2…'] a guest
// The owner is always part of the WHERE, so nobody can change or
// remove a row in someone else's cart, even by changing a cart_id.
require_once __DIR__ . '/../core/db_class.php';

class CartClass extends Database
{
    /**
     * The WHERE condition that limits a query to one owner's cart.
     * @return array [sql, types, params]
     */
    private function ownerWhere(array $owner): array
    {
        if ($owner['customer_id'] !== null) {
            return ['ct.c_id = ?', 'i', [$owner['customer_id']]];
        }
        return ['ct.c_id IS NULL AND ct.ip_add = ?', 's', [$owner['guest_key']]];
    }

    /**
     * Every item in the cart, with the product's current details.
     * The price is read live from co_products, so it is always up to date.
     * @return array
     */
    public function getCart(array $owner): array
    {
        [$where, $types, $params] = $this->ownerWhere($owner);

        $stmt = $this->conn->prepare(
            'SELECT ct.cart_id, ct.qty, ct.added_at,
                    p.product_id, p.product_title, p.product_price, p.product_image,
                    p.product_colour, p.product_stock, p.is_active, p.is_service,
                    p.needs_lenses, b.brand_name,
                    ct.lens_type_id, ct.lens_coating_id, ct.prescription_id,
                    ct.colour_id, pc.colour_name, pc.colour_hex, pc.image_path AS colour_image, pc.in_stock AS colour_in_stock,
                    (SELECT COUNT(*) FROM co_product_colours x WHERE x.product_id = p.product_id) AS colour_count,
                    lt.lens_name AS lens_type,    lt.lens_price AS lens_type_price, lt.is_active AS lens_type_active,
                    lc.lens_name AS lens_coating, lc.lens_price AS coating_price,   lc.is_active AS coating_active,
                    rx.source AS rx_source, rx.created_at AS rx_date, rx.is_verified AS rx_verified
             FROM co_cart ct
             JOIN co_products p ON p.product_id = ct.p_id
             LEFT JOIN co_brands b ON b.brand_id = p.product_brand
             LEFT JOIN co_lens_options lt ON lt.lens_id = ct.lens_type_id
             LEFT JOIN co_lens_options lc ON lc.lens_id = ct.lens_coating_id
             LEFT JOIN co_prescriptions rx ON rx.prescription_id = ct.prescription_id
             LEFT JOIN co_product_colours pc ON pc.colour_id = ct.colour_id
             WHERE ' . $where . '
             ORDER BY ct.added_at, ct.cart_id'
        );
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    /** Total number of items (adds up the quantities), for the header badge. */
    public function countItems(array $owner): int
    {
        [$where, $types, $params] = $this->ownerWhere($owner);

        $stmt = $this->conn->prepare('SELECT COALESCE(SUM(ct.qty), 0) AS total FROM co_cart ct WHERE ' . $where);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $total = (int) $stmt->get_result()->fetch_assoc()['total'];
        $stmt->close();
        return $total;
    }

    /**
     * The cart row for one product in one colour, if it is already in the cart.
     * Only plain items (no lenses) are matched, so a frame bought with
     * lenses stays its own line, and each colour is its own line.
     * @param int|null $colourId  null for a product with no colours
     * @return array|false
     */
    public function findItem(array $owner, int $productId, ?int $colourId = null)
    {
        [$where, $types, $params] = $this->ownerWhere($owner);

        // <=> is "equal, where NULL equals NULL"
        $stmt = $this->conn->prepare(
            'SELECT ct.cart_id, ct.qty FROM co_cart ct
             WHERE ' . $where . ' AND ct.p_id = ? AND ct.colour_id <=> ? AND ct.lens_type_id IS NULL'
        );
        $types   .= 'ii';
        $params[] = $productId;
        $params[] = $colourId;
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ?: false;
    }

    /** One row of this owner's cart. @return array|false */
    public function getItem(array $owner, int $cartId)
    {
        [$where, $types, $params] = $this->ownerWhere($owner);

        $stmt = $this->conn->prepare(
            'SELECT ct.cart_id, ct.qty, ct.lens_type_id, p.product_id, p.product_title, p.product_stock
             FROM co_cart ct
             JOIN co_products p ON p.product_id = ct.p_id
             WHERE ' . $where . ' AND ct.cart_id = ?'
        );
        $types   .= 'i';
        $params[] = $cartId;
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ?: false;
    }

    /** Put a new line in the cart (colour_id null for a product with no colours). @return bool */
    public function addItem(array $owner, int $productId, int $qty, ?int $colourId = null): bool
    {
        try {
            $stmt = $this->conn->prepare('INSERT INTO co_cart (p_id, ip_add, c_id, qty, colour_id) VALUES (?, ?, ?, ?, ?)');
            $stmt->bind_param('isiii', $productId, $owner['guest_key'], $owner['customer_id'], $qty, $colourId);
            $ok = $stmt->execute();
            $stmt->close();
            return $ok;
        } catch (mysqli_sql_exception $ex) {
            log_error('addItem failed: ' . $ex->getMessage());
            return false;
        }
    }

    /**
     * Put a pair of prescription glasses in the cart: a frame (in the
     * chosen colour) with a lens type, an optional coating and the
     * prescription to make them with.
     * Each pair is its own line with a quantity of 1, because each pair is
     * made for one prescription.
     * Prices are not saved here; they are read live in getCart().
     * @return int|false  the new cart_id
     */
    public function addLensItem(array $owner, int $productId, int $lensTypeId, ?int $coatingId, int $prescriptionId,
                                ?int $colourId = null)
    {
        try {
            $stmt = $this->conn->prepare(
                'INSERT INTO co_cart (p_id, ip_add, c_id, qty, lens_type_id, lens_coating_id, prescription_id, colour_id)
                 VALUES (?, ?, ?, 1, ?, ?, ?, ?)'
            );
            $stmt->bind_param('isiiiii', $productId, $owner['guest_key'], $owner['customer_id'],
                              $lensTypeId, $coatingId, $prescriptionId, $colourId);
            $stmt->execute();
            $newId = $stmt->insert_id;
            $stmt->close();
            return $newId;
        } catch (mysqli_sql_exception $ex) {
            log_error('addLensItem failed: ' . $ex->getMessage());
            return false;
        }
    }

    /** Change the quantity of a line in this owner's cart. */
    public function updateQty(array $owner, int $cartId, int $qty): bool
    {
        [$where, $types, $params] = $this->ownerWhere($owner);

        // "ct" is the table's short name, so the shared WHERE works here too
        $stmt = $this->conn->prepare('UPDATE co_cart ct SET ct.qty = ? WHERE ' . $where . ' AND ct.cart_id = ?');

        // The values must be in the same order as the ? marks: qty, owner, cart_id
        $allTypes  = 'i' . $types . 'i';
        $allValues = array_merge([$qty], $params, [$cartId]);
        $stmt->bind_param($allTypes, ...$allValues);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    /** Remove a line from this owner's cart. */
    public function removeItem(array $owner, int $cartId): bool
    {
        [$where, $types, $params] = $this->ownerWhere($owner);

        $stmt = $this->conn->prepare('DELETE ct FROM co_cart ct WHERE ' . $where . ' AND ct.cart_id = ?');
        $types   .= 'i';
        $params[] = $cartId;
        $stmt->bind_param($types, ...$params);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    /** Empty the whole cart (used after a successful order in Module 4c). */
    public function clearCart(array $owner): bool
    {
        [$where, $types, $params] = $this->ownerWhere($owner);

        $stmt = $this->conn->prepare('DELETE ct FROM co_cart ct WHERE ' . $where);
        $stmt->bind_param($types, ...$params);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    /**
     * When a guest logs in, move their cart into their account.
     * If the account's cart already has the same product in the same
     * colour, the quantities are added together on one line instead of
     * making two lines.
     * Done as one transaction, so the cart is never left half-moved.
     * @return int  how many guest lines were moved or merged
     */
    public function mergeGuestCart(string $guestKey, int $customerId): int
    {
        $this->conn->begin_transaction();
        try {
            $stmt = $this->conn->prepare(
                'SELECT cart_id, p_id, qty, colour_id FROM co_cart
                 WHERE c_id IS NULL AND ip_add = ? AND lens_type_id IS NULL'
            );
            $stmt->bind_param('s', $guestKey);
            $stmt->execute();
            $guestRows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();

            foreach ($guestRows as $row) {
                $existing = $this->findItem(['customer_id' => $customerId, 'guest_key' => null], (int) $row['p_id'],
                                            $row['colour_id'] !== null ? (int) $row['colour_id'] : null);

                if ($existing) {
                    // Same product already in the account: add the quantities
                    $stmt = $this->conn->prepare('UPDATE co_cart SET qty = qty + ? WHERE cart_id = ?');
                    $stmt->bind_param('ii', $row['qty'], $existing['cart_id']);
                    $stmt->execute();
                    $stmt->close();

                    $stmt = $this->conn->prepare('DELETE FROM co_cart WHERE cart_id = ?');
                    $stmt->bind_param('i', $row['cart_id']);
                    $stmt->execute();
                    $stmt->close();
                } else {
                    // New to the account: hand the line over to the customer
                    $stmt = $this->conn->prepare('UPDATE co_cart SET c_id = ?, ip_add = NULL WHERE cart_id = ?');
                    $stmt->bind_param('ii', $customerId, $row['cart_id']);
                    $stmt->execute();
                    $stmt->close();
                }
            }

            $this->conn->commit();
            return count($guestRows);
        } catch (mysqli_sql_exception $ex) {
            $this->conn->rollback();
            log_error('mergeGuestCart failed: ' . $ex->getMessage());
            return 0;
        }
    }
}
