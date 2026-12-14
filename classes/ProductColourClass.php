<?php
require_once __DIR__ . '/../core/db_class.php';

class ProductColourClass extends Database
{
    private const NAME_COLOURS = [
        'rose gold' => '#B76E79', 'gunmetal' => '#53565A', 'navy' => '#1F2F5C',
        'burgundy' => '#7B1E3A', 'wine' => '#7B1E3A', 'maroon' => '#7B1E3A',
        'tortoise' => '#8B5A2B', 'havana' => '#8B5A2B', 'multi' => '#9C6ADE',
        'black' => '#1B1B1B', 'white' => '#F5F5F5', 'clear' => '#E8EEF2',
        'transparent' => '#E8EEF2', 'crystal' => '#E8EEF2', 'red' => '#E53935',
        'blue' => '#2F6FE0', 'teal' => '#00897B', 'green' => '#2E7D32',
        'gold' => '#C9A227', 'silver' => '#BFC3C7', 'grey' => '#9E9E9E',
        'gray' => '#9E9E9E', 'brown' => '#7B4A2A', 'pink' => '#E84393',
        'purple' => '#7E57C2', 'yellow' => '#F4C430', 'orange' => '#F57C00',
        'beige' => '#D9C2A3', 'nude' => '#D9C2A3',
    ];

    public static function guessHex(string $name): string
    {
        $name = strtolower($name);
        foreach (self::NAME_COLOURS as $word => $hex) {
            if (strpos($name, $word) !== false) {
                return $hex;
            }
        }
        return '#9E9E9E';
    }

    public static function withFallback(array $colours, ?string $productColour): array
    {
        $productColour = trim((string) $productColour);
        if (!empty($colours) || mb_strlen($productColour) < 2) {
            return $colours;
        }
        return [[
            'colour_id'   => 0,
            'colour_name' => $productColour,
            'colour_hex'  => self::guessHex($productColour),
            'image_path'  => null,
            'in_stock'    => 1,
        ]];
    }

    public function getColours(int $productId): array
    {
        $stmt = $this->conn->prepare(
            'SELECT colour_id, product_id, colour_name, colour_hex, image_path, in_stock, sort_order
             FROM co_product_colours
             WHERE product_id = ?
             ORDER BY sort_order, colour_id'
        );
        $stmt->bind_param('i', $productId);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    /**
     * The colours of many products at once (one query for a whole grid).
     * @param int[] $productIds
     * @return array  product_id => list of colours
     */
    public function getColoursForProducts(array $productIds): array
    {
        $ids = array_values(array_unique(array_map('intval', $productIds)));
        if (empty($ids)) {
            return [];
        }

        $marks = implode(',', array_fill(0, count($ids), '?'));
        $stmt  = $this->conn->prepare(
            'SELECT colour_id, product_id, colour_name, colour_hex, image_path, in_stock
             FROM co_product_colours
             WHERE product_id IN (' . $marks . ')
             ORDER BY product_id, sort_order, colour_id'
        );
        $stmt->bind_param(str_repeat('i', count($ids)), ...$ids);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        $byProduct = [];
        foreach ($rows as $row) {
            $byProduct[(int) $row['product_id']][] = $row;
        }
        return $byProduct;
    }

    /** One colour. @return array|false */
    public function getColour(int $colourId)
    {
        $stmt = $this->conn->prepare(
            'SELECT colour_id, product_id, colour_name, colour_hex, image_path, in_stock, sort_order
             FROM co_product_colours WHERE colour_id = ?'
        );
        $stmt->bind_param('i', $colourId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ?: false;
    }

    public function nameExists(int $productId, string $name, int $ignoreId = 0): bool
    {
        $stmt = $this->conn->prepare(
            'SELECT 1 FROM co_product_colours WHERE product_id = ? AND colour_name = ? AND colour_id <> ?'
        );
        $stmt->bind_param('isi', $productId, $name, $ignoreId);
        $stmt->execute();
        $found = $stmt->get_result()->num_rows > 0;
        $stmt->close();
        return $found;
    }

    /** Add a colour at the end of the list. @return int|false  the new colour_id */
    public function addColour(int $productId, string $name, string $hex, ?string $imagePath, int $inStock)
    {
        try {
            $stmt = $this->conn->prepare(
                'INSERT INTO co_product_colours (product_id, colour_name, colour_hex, image_path, in_stock, sort_order)
                 SELECT ?, ?, ?, ?, ?, COALESCE(MAX(sort_order), 0) + 1
                 FROM co_product_colours WHERE product_id = ?'
            );
            $stmt->bind_param('isssii', $productId, $name, $hex, $imagePath, $inStock, $productId);
            $stmt->execute();
            $newId = $stmt->insert_id;
            $stmt->close();
            return $newId;
        } catch (mysqli_sql_exception $ex) {
            log_error('addColour failed: ' . $ex->getMessage());
            return false;
        }
    }

    public function updateColour(int $colourId, string $name, string $hex, ?string $imagePath, int $inStock): bool
    {
        try {
            $stmt = $this->conn->prepare(
                'UPDATE co_product_colours
                 SET colour_name = ?, colour_hex = ?, image_path = ?, in_stock = ?
                 WHERE colour_id = ?'
            );
            $stmt->bind_param('sssii', $name, $hex, $imagePath, $inStock, $colourId);
            $ok = $stmt->execute();
            $stmt->close();
            return $ok;
        } catch (mysqli_sql_exception $ex) {
            log_error('updateColour failed: ' . $ex->getMessage());
            return false;
        }
    }

    public function deleteColour(int $colourId): bool
    {
        $stmt = $this->conn->prepare('DELETE FROM co_product_colours WHERE colour_id = ?');
        $stmt->bind_param('i', $colourId);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }
}
