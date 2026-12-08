<?php
// app/models/Cart.php

class Cart extends Model
{
    protected $table = 'carts';
    protected $itemsTable = 'cart_items';

    public function getOrCreateCart($userId, $sessionId)
    {
        // Tìm cart theo user_id hoặc session_id
        if ($userId) {
            $stmt = $this->db->prepare("SELECT id FROM {$this->table} WHERE user_id = ?");
            $stmt->execute([$userId]);
        } else {
            $stmt = $this->db->prepare("SELECT id FROM {$this->table} WHERE session_id = ? AND user_id IS NULL");
            $stmt->execute([$sessionId]);
        }

        $cart = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($cart) {
            return $cart['id'];
        }

        // Tạo cart mới
        $stmt = $this->db->prepare("INSERT INTO {$this->table} (user_id, session_id) VALUES (?, ?)");
        $stmt->execute([$userId, $sessionId]);
        return $this->db->lastInsertId();
    }

    public function addItem($cartId, $productId, $quantity, $variantId)
    {
        // Kiểm tra sản phẩm đã có trong giỏ chưa
        $stmt = $this->db->prepare("SELECT id, quantity FROM {$this->itemsTable} 
                                    WHERE cart_id = ? AND product_id = ? AND variant_id = ?");
        $stmt->execute([$cartId, $productId, $variantId]);
        $existing = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($existing) {
            // Cập nhật số lượng
            $newQuantity = $existing['quantity'] + $quantity;
            $stmt = $this->db->prepare("UPDATE {$this->itemsTable} SET quantity = ? WHERE id = ?");
            return $stmt->execute([$newQuantity, $existing['id']]);
        } else {
            // Thêm mới
            $stmt = $this->db->prepare("INSERT INTO {$this->itemsTable} (cart_id, product_id, variant_id, quantity) 
                                        VALUES (?, ?, ?, ?)");
            return $stmt->execute([$cartId, $productId, $variantId, $quantity]);
        }
    }

    public function getItems($cartId)
    {
        $sql = "SELECT ci.*, p.name, p.slug, pv.size, pv.color, pv.sale_price as price,
                       pv.stock_quantity, pi.image_url as primary_image
                FROM {$this->itemsTable} ci
                JOIN products p ON ci.product_id = p.id
                JOIN product_variants pv ON ci.variant_id = pv.id
                LEFT JOIN product_images pi ON p.id = pi.product_id AND pi.is_primary = 1
                WHERE ci.cart_id = ?";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$cartId]);
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Đảm bảo đường dẫn tuyệt đối cho ảnh
        foreach ($items as &$item) {
            if ($item['primary_image']) {
                if (!preg_match('#^https?://#i', $item['primary_image']) && strpos($item['primary_image'], '/shop_giay/') !== 0) {
                    $imgUrl = ltrim($item['primary_image'], '/');
                    if (strpos($imgUrl, 'shop_giay_admin') !== false) {
                        $item['primary_image'] = '/' . $imgUrl;
                    } else {
                        $item['primary_image'] = '/shop_giay_admin/' . $imgUrl;
                    }
                }
            } else {
                $item['primary_image'] = '/shop_giay/public/images/no-image.png';
            }
        }

        return $items;
    }

    public function getTotal($cartId)
    {
        $sql = "SELECT SUM(ci.quantity * pv.sale_price) as total
                FROM {$this->itemsTable} ci
                JOIN product_variants pv ON ci.variant_id = pv.id
                WHERE ci.cart_id = ?";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$cartId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['total'] ?? 0;
    }

    public function getItemById($cartId, $itemId)
    {
        $stmt = $this->db->prepare("SELECT ci.*, pv.sale_price as price, pv.stock_quantity
                                    FROM {$this->itemsTable} ci
                                    JOIN product_variants pv ON ci.variant_id = pv.id
                                    WHERE ci.cart_id = ? AND ci.id = ?");
        $stmt->execute([$cartId, $itemId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getItemCount($cartId)
    {
        $stmt = $this->db->prepare("SELECT COALESCE(SUM(quantity), 0) FROM {$this->itemsTable} WHERE cart_id = ?");
        $stmt->execute([$cartId]);
        return (int) $stmt->fetchColumn();
    }

    public function updateItemById($cartId, $itemId, $quantity)
    {
        $stmt = $this->db->prepare("UPDATE {$this->itemsTable} SET quantity = ? 
                                    WHERE cart_id = ? AND id = ?");
        return $stmt->execute([$quantity, $cartId, $itemId]);
    }

    public function updateItem($cartId, $productId, $quantity)
    {
        $stmt = $this->db->prepare("UPDATE {$this->itemsTable} SET quantity = ? 
                                    WHERE cart_id = ? AND product_id = ?");
        return $stmt->execute([$quantity, $cartId, $productId]);
    }

    public function removeItemById($cartId, $itemId)
    {
        $stmt = $this->db->prepare("DELETE FROM {$this->itemsTable} WHERE cart_id = ? AND id = ?");
        return $stmt->execute([$cartId, $itemId]);
    }

    public function removeItem($cartId, $productId)
    {
        $stmt = $this->db->prepare("DELETE FROM {$this->itemsTable} WHERE cart_id = ? AND product_id = ?");
        return $stmt->execute([$cartId, $productId]);
    }

    public function mergeGuestCart($sessionId, $userId)
    {
        if (empty($sessionId) || empty($userId)) {
            return;
        }
        $stmt = $this->db->prepare("SELECT id FROM {$this->table} WHERE session_id = ? AND user_id IS NULL");
        $stmt->execute([$sessionId]);
        $guestCart = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$guestCart) {
            return;
        }

        $userCartId = $this->getOrCreateCart($userId, $sessionId);
        $itemsStmt = $this->db->prepare("SELECT product_id, variant_id, quantity FROM {$this->itemsTable} WHERE cart_id = ?");
        $itemsStmt->execute([$guestCart['id']]);
        $guestItems = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($guestItems as $item) {
            $this->addItem($userCartId, $item['product_id'], $item['quantity'], $item['variant_id']);
        }

        $delCart = $this->db->prepare("DELETE FROM {$this->table} WHERE id = ?");
        $delCart->execute([$guestCart['id']]);
    }

    public function clearCart($cartId)
    {
        $stmt = $this->db->prepare("DELETE FROM {$this->itemsTable} WHERE cart_id = ?");
        return $stmt->execute([$cartId]);
    }
}