<?php
// Controller: the rules for the shopping cart.
//  - only products that are in the shop and in stock can be added
//  - a quantity can never be more than the stock, or more than maxQty()
//  - every change is checked against the owner (see cart_owner() in core.php)
require_once __DIR__ . '/../classes/CartClass.php';
require_once __DIR__ . '/../classes/ProductClass.php';
require_once __DIR__ . '/../classes/ProductColourClass.php';

class CartController
{
    // Most of one product a customer can buy online in one order. Bigger
    // orders are best handled in the shop. Set on Business Settings > Shop and orders.
    public static function maxQty(): int
    {
        return setting_int('max_qty_online');
    }

    private $cart;
    private $product;

    public function __construct()
    {
        $this->cart    = new CartClass();
        $this->product = new ProductClass();
    }

    /** A guest who has never added anything has no cart code yet, so no cart. */
    private function hasCart(array $owner): bool
    {
        return $owner['customer_id'] !== null || $owner['guest_key'] !== null;
    }

    /** The most of a product a customer may have in the cart right now. */
    private function maxForStock(int $stock): int
    {
        return max(0, min($stock, self::maxQty()));
    }

    /**
     * Check the colour a customer picked for a product.
     * A product with no colours needs none (colour is null). A product
     * with colours needs one of its own colours that is in stock.
     * @return array ['colour' => the colour row or null, 'error' => message or '']
     */
    public function checkColour(int $productId, int $colourId): array
    {
        $colours = (new ProductColourClass())->getColours($productId);
        if (empty($colours)) {
            return ['colour' => null, 'error' => ''];
        }
        foreach ($colours as $colour) {
            if ((int) $colour['colour_id'] === $colourId) {
                return (int) $colour['in_stock'] === 1
                    ? ['colour' => $colour, 'error' => '']
                    : ['colour' => null, 'error' => 'Sorry, ' . $colour['colour_name'] . ' is sold out. Please choose another colour.'];
            }
        }
        return ['colour' => null, 'error' => 'Please choose a colour.'];
    }

    /**
     * Add a product to the cart (or add to the quantity already there).
     * @param int $colourId  the colour picked (0 for a product with no colours)
     * @return array ['success' => bool, 'message' => text]
     */
    public function addToCart(array $owner, int $productId, string $qtyText, int $colourId = 0): array
    {
        // getShopProductById only returns products customers may buy
        $product = $this->product->getShopProductById($productId);
        if (!$product) {
            return ['success' => false, 'message' => 'Sorry, that product is no longer available.'];
        }

        $stock = (int) $product['product_stock'];
        if ($stock < 1) {
            return ['success' => false, 'message' => 'Sorry, ' . $product['product_title'] . ' is out of stock.'];
        }

        $choice = $this->checkColour($productId, $colourId);
        if ($choice['error'] !== '') {
            return ['success' => false, 'message' => $choice['error']];
        }
        $colour   = $choice['colour'];
        $chosenId = $colour !== null ? (int) $colour['colour_id'] : null;
        $title    = $product['product_title'] . ($colour !== null ? ' in ' . $colour['colour_name'] : '');

        $qty = filter_var($qtyText, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => self::maxQty()]]);
        if ($qty === false) {
            return ['success' => false, 'message' => 'Please choose a quantity from 1 to ' . self::maxQty() . '.'];
        }

        $max      = $this->maxForStock($stock);
        $existing = $this->cart->findItem($owner, $productId, $chosenId);

        if ($existing) {
            $wanted = (int) $existing['qty'] + $qty;
            $newQty = min($wanted, $max);

            if ((int) $existing['qty'] >= $max) {
                return ['success' => false,
                        'message' => 'You already have the most we can sell of ' . $title . ' (' . $max . ').'];
            }
            if (!$this->cart->updateQty($owner, (int) $existing['cart_id'], $newQty)) {
                return ['success' => false, 'message' => "We couldn't update your cart. Please try again."];
            }
        } else {
            $newQty = min($qty, $max);
            $wanted = $qty;
            if (!$this->cart->addItem($owner, $productId, $newQty, $chosenId)) {
                return ['success' => false, 'message' => "We couldn't add that to your cart. Please try again."];
            }
        }

        // Tell the customer if they got fewer than they asked for
        if ($newQty < $wanted) {
            return ['success' => true,
                    'message' => 'Only ' . $max . ' of ' . $title . ' can be bought, so your cart now has ' . $newQty . '.'];
        }
        return ['success' => true, 'message' => $title . ' was added to your cart.'];
    }

    /**
     * Change a line's quantity. A quantity of 0 removes the line.
     */
    public function updateQty(array $owner, int $cartId, string $qtyText): array
    {
        $item = $this->hasCart($owner) ? $this->cart->getItem($owner, $cartId) : false;
        if (!$item) {
            return ['success' => false, 'message' => 'That item is no longer in your cart.'];
        }

        $qty = filter_var($qtyText, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 999]]);
        if ($qty === false) {
            return ['success' => false, 'message' => 'Please enter a whole number for the quantity.'];
        }
        if ($qty === 0) {
            return $this->removeItem($owner, $cartId);
        }
        // A pair of prescription glasses is made for one prescription, so it stays at 1
        if ($item['lens_type_id'] !== null && $qty !== 1) {
            return ['success' => false, 'message' => 'Prescription glasses are one pair per line. To order another pair, add it from the product page.'];
        }

        $max = $this->maxForStock((int) $item['product_stock']);
        if ($max === 0) {
            return ['success' => false, 'message' => $item['product_title'] . ' is out of stock. Please remove it from your cart.'];
        }

        $newQty = min($qty, $max);
        if (!$this->cart->updateQty($owner, $cartId, $newQty)) {
            return ['success' => false, 'message' => "We couldn't update your cart. Please try again."];
        }

        if ($newQty < $qty) {
            return ['success' => true, 'message' => 'Only ' . $max . ' of ' . $item['product_title'] . ' can be bought, so the quantity is now ' . $newQty . '.'];
        }
        return ['success' => true, 'message' => 'Your cart has been updated.'];
    }

    public function removeItem(array $owner, int $cartId): array
    {
        $item = $this->hasCart($owner) ? $this->cart->getItem($owner, $cartId) : false;
        if (!$item) {
            return ['success' => false, 'message' => 'That item is no longer in your cart.'];
        }
        if (!$this->cart->removeItem($owner, $cartId)) {
            return ['success' => false, 'message' => "We couldn't remove that item. Please try again."];
        }
        return ['success' => true, 'message' => $item['product_title'] . ' was removed from your cart.'];
    }

    /**
     * Everything the cart page needs. Each line gets:
     *   available  - false if the product was hidden or sold out after it was added
     *   max_qty    - the most the customer can choose
     *   has_lenses - true for a pair of prescription glasses
     *   colour_name, colour_hex, colour_image - the colour picked (null if the product has no colours)
     *   lens_price - lens type + coating, per pair, at today's prices
     *   line_total - (price + lens price) x quantity (0 when not available)
     *   problem    - a message to show on the line, or ''
     * Lines that are not available are left out of the subtotal.
     * @return array items, subtotal, item_count, has_problems
     */
    public function getCartSummary(array $owner): array
    {
        $items = $this->hasCart($owner) ? $this->cart->getCart($owner) : [];

        // The same frame can be on two lines (on its own, and with lenses),
        // so the stock check adds up every line for each product
        $wantedByProduct = [];
        foreach ($items as $item) {
            $id = (int) $item['product_id'];
            $wantedByProduct[$id] = ($wantedByProduct[$id] ?? 0) + (int) $item['qty'];
        }

        $subtotal    = 0.0;
        $itemCount   = 0;
        $hasProblems = false;

        foreach ($items as &$item) {
            $stock = (int) $item['product_stock'];
            $qty   = (int) $item['qty'];

            $item['available']  = (int) $item['is_active'] === 1 && (int) $item['is_service'] === 0 && $stock > 0;
            $item['max_qty']    = $this->maxForStock($stock);
            $item['has_lenses'] = $item['lens_type_id'] !== null;
            $item['lens_price'] = 0.0;
            $item['line_total'] = 0.0;
            $item['problem']    = '';

            if (!$item['available']) {
                $item['problem'] = (int) $item['is_active'] !== 1
                    ? 'This product is no longer sold online. Please remove it.'
                    : 'Out of stock. Please remove it.';
                $hasProblems = true;
                continue;
            }

            // A product sold in colours needs a colour that is still offered
            $item['problem'] = $this->colourProblem($item);
            if ($item['problem'] !== '') {
                $hasProblems = true;
                continue;
            }

            if ($item['has_lenses']) {
                $item['lens_price'] = (float) $item['lens_type_price'] + (float) ($item['coating_price'] ?? 0);
                $item['problem']    = $this->lensProblem($item);
                if ($item['problem'] !== '') {
                    $hasProblems = true;
                    continue;
                }
            }

            if ($qty > $item['max_qty']) {
                $item['problem'] = 'Only ' . $item['max_qty'] . ' available. Please lower the quantity.';
                $hasProblems = true;
            } elseif ($wantedByProduct[(int) $item['product_id']] > $stock) {
                $item['problem'] = 'Your cart has ' . $wantedByProduct[(int) $item['product_id']] . ' of this frame on different lines, but only '
                                 . $stock . ' ' . ($stock === 1 ? 'is' : 'are') . ' in stock. Please remove one.';
                $hasProblems = true;
            }

            $item['line_total'] = ((float) $item['product_price'] + $item['lens_price']) * $qty;
            $subtotal  += $item['line_total'];
            $itemCount += $qty;
        }
        unset($item); // always unset the reference after a foreach by reference

        return [
            'items'        => $items,
            'subtotal'     => $subtotal,
            'item_count'   => $itemCount,
            'has_problems' => $hasProblems,
        ];
    }

    /**
     * Is the colour on a cart line still one we sell? Staff may have
     * deleted it, marked it sold out, or added colours after it was added.
     * @return string  a message for the cart line, or '' when all is fine
     */
    private function colourProblem(array $item): string
    {
        if ((int) $item['colour_count'] === 0) {
            return '';   // the product has no colours to choose from
        }
        if ($item['colour_id'] === null || $item['colour_name'] === null) {
            return 'Please remove this and add it again with the colour you want.';
        }
        if ((int) $item['colour_in_stock'] !== 1) {
            return $item['colour_name'] . ' is sold out. Please remove it or choose another colour.';
        }
        return '';
    }

    /**
     * Is a pair of prescription glasses still something we can make?
     * The lens options or the frame may have changed since it was added.
     * @return string  a message for the cart line, or '' when all is fine
     */
    private function lensProblem(array $item): string
    {
        if ((int) $item['needs_lenses'] !== 1) {
            return 'This frame can no longer take prescription lenses. Please remove it.';
        }
        // Staff switch lens options off rather than delete them (the Lens
        // Options page has no delete), so "no longer offered" means is_active = 0
        if ($item['lens_type'] === null || (int) $item['lens_type_active'] !== 1) {
            return 'The lens type you chose is no longer offered. Please remove this pair and choose again.';
        }
        if ($item['lens_coating_id'] !== null && ($item['lens_coating'] === null || (int) $item['coating_active'] !== 1)) {
            return 'The coating you chose is no longer offered. Please remove this pair and choose again.';
        }
        if ($item['prescription_id'] === null || $item['rx_source'] === null) {
            return 'The prescription for this pair is missing. Please remove it and add it again.';
        }
        return '';
    }

    /** Number of items for the header badge (0 for a guest with no cart). */
    public function countItems(array $owner): int
    {
        return $this->hasCart($owner) ? $this->cart->countItems($owner) : 0;
    }

    /** Move a guest's cart into the customer's account after they log in. */
    public function mergeGuestCart(string $guestKey, int $customerId): int
    {
        return $this->cart->mergeGuestCart($guestKey, $customerId);
    }
}
