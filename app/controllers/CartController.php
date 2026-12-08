<?php

class CartController extends Controller
{
    private function getCartId()
    {
        $cartModel = $this->model('Cart');
        $userId = $_SESSION['user_id'] ?? null;
        $sessionId = session_id();
        return $cartModel->getOrCreateCart($userId, $sessionId);
    }

    public function index()
    {
        $cartModel = $this->model('Cart');
        $cartId = $this->getCartId();

        $items = $cartModel->getItems($cartId);
        $total = $cartModel->getTotal($cartId);

        $this->view('cart/index', [
            'items' => $items,
            'total' => $total,
            'title' => 'Giỏ hàng của bạn - Đớ Store'
        ]);
    }

    public function add() 
    {
        $isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
                  strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';

        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $productId = (int) ($_POST['product_id'] ?? 0);
            $quantity = (int) ($_POST['quantity'] ?? 1);
            $variantId = (int) ($_POST['variant_id'] ?? 0);

            error_log("CartController::add - product_id: $productId, quantity: $quantity, variant_id: $variantId");

            if ($productId <= 0 || $variantId <= 0 || $quantity <= 0) {
                $msg = 'Thiếu hoặc sai thông tin sản phẩm';
                if ($isAjax) {
                    header('Content-Type: application/json');
                    echo json_encode(['success' => false, 'message' => $msg]);
                    exit();
                }
                $_SESSION['error'] = $msg;
                $this->redirect('cart/index');
                return;
            }

            $variantModel = $this->model('ProductVariant');
            $variant = $variantModel->findById($variantId);
            if (!$variant || (int) $variant['product_id'] !== $productId) {
                $msg = 'Phân loại sản phẩm không hợp lệ';
                if ($isAjax) {
                    header('Content-Type: application/json');
                    echo json_encode(['success' => false, 'message' => $msg]);
                    exit();
                }
                $_SESSION['error'] = $msg;
                $this->redirect('cart/index');
                return;
            }

            if ((int) $variant['stock_quantity'] < $quantity) {
                $msg = 'Sản phẩm chỉ còn ' . (int) $variant['stock_quantity'] . ' trong kho';
                if ($isAjax) {
                    header('Content-Type: application/json');
                    echo json_encode(['success' => false, 'message' => $msg]);
                    exit();
                }
                $_SESSION['error'] = $msg;
                $this->redirect('cart/index');
                return;
            }

            $cartModel = $this->model('Cart');
            $cartId = $this->getCartId();
            $result = $cartModel->addItem($cartId, $productId, $quantity, $variantId);

            if ($isAjax) {
                header('Content-Type: application/json');
                echo json_encode([
                    'success' => (bool) $result,
                    'message' => $result ? 'Đã thêm sản phẩm vào giỏ hàng' : 'Không thể thêm sản phẩm vào giỏ hàng',
                    'cart_count' => $cartModel->getItemCount($cartId)
                ]);
                exit();
            }

            if ($result) {
                $_SESSION['success'] = 'Đã thêm sản phẩm vào giỏ hàng';
            } else {
                $_SESSION['error'] = 'Không thể thêm sản phẩm vào giỏ hàng';
            }
        }
        $this->redirect('cart/index');
    }

    public function update()
    {
        $isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
                  strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';

        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            if ($isAjax) {
                $input = json_decode(file_get_contents('php://input'), true) ?: [];
                $itemId = (int) ($input['item_id'] ?? $_POST['item_id'] ?? 0);
                $productId = (int) ($input['product_id'] ?? $_POST['product_id'] ?? 0);
                $quantity = (int) ($input['quantity'] ?? $_POST['quantity'] ?? 0);
            } else {
                $itemId = (int) ($_POST['item_id'] ?? 0);
                $productId = (int) ($_POST['product_id'] ?? 0);
                $quantity = (int) ($_POST['quantity'] ?? 0);
            }

            if (($itemId > 0 || $productId > 0) && $quantity > 0) {
                $cartModel = $this->model('Cart');
                $cartId = $this->getCartId();

                // Kiểm tra tồn kho nếu có item_id
                if ($itemId > 0) {
                    $cartItem = $cartModel->getItemById($cartId, $itemId);
                    if (!$cartItem) {
                        if ($isAjax) {
                            header('Content-Type: application/json');
                            echo json_encode(['success' => false, 'message' => 'Sản phẩm không tồn tại trong giỏ hàng']);
                            exit();
                        }
                        $_SESSION['error'] = 'Sản phẩm không tồn tại trong giỏ hàng';
                        $this->redirect('cart/index');
                        return;
                    }
                    if ($quantity > (int) $cartItem['stock_quantity']) {
                        $msg = 'Số lượng vượt quá tồn kho (chỉ còn ' . (int) $cartItem['stock_quantity'] . ' sản phẩm)';
                        if ($isAjax) {
                            header('Content-Type: application/json');
                            echo json_encode(['success' => false, 'message' => $msg]);
                            exit();
                        }
                        $_SESSION['error'] = $msg;
                        $this->redirect('cart/index');
                        return;
                    }
                    $result = $cartModel->updateItemById($cartId, $itemId, $quantity);
                } else {
                    $result = $cartModel->updateItem($cartId, $productId, $quantity);
                }

                if ($isAjax) {
                    header('Content-Type: application/json');
                    if ($result) {
                        $items = $cartModel->getItems($cartId);
                        $total = $cartModel->getTotal($cartId);
                        $itemTotal = 0;
                        foreach ($items as $item) {
                            if (($itemId > 0 && (int) $item['id'] === $itemId) || ($itemId === 0 && (int) $item['product_id'] === $productId)) {
                                $itemTotal = $item['price'] * $item['quantity'];
                                break;
                            }
                        }

                        echo json_encode([
                            'success' => true,
                            'message' => 'Đã cập nhật số lượng',
                            'data' => [
                                'cart_total' => $total,
                                'item_total' => $itemTotal,
                                'item_count' => count($items),
                                'cart_badge_count' => $cartModel->getItemCount($cartId),
                                'subtotal' => $total,
                                'total' => $total
                            ]
                        ]);
                    } else {
                        echo json_encode([
                            'success' => false,
                            'message' => 'Cập nhật thất bại'
                        ]);
                    }
                    exit();
                } else {
                    if ($result) {
                        $_SESSION['success'] = 'Đã cập nhật số lượng';
                    } else {
                        $_SESSION['error'] = 'Cập nhật thất bại';
                    }
                }
            } elseif ($isAjax) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Dữ liệu cập nhật không hợp lệ']);
                exit();
            }
        }

        if (!$isAjax) {
            $this->redirect('cart/index');
        }
    }

    public function remove($itemId = null)
    {
        $isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
                  strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';

        $itemId = (int) $itemId;
        if ($itemId > 0) {
            $cartModel = $this->model('Cart');
            $cartId = $this->getCartId();
            // Ưu tiên xóa theo cart_items.id, fallback product_id nếu không khớp
            $existing = $cartModel->getItemById($cartId, $itemId);
            $result = $existing
                ? $cartModel->removeItemById($cartId, $itemId)
                : $cartModel->removeItem($cartId, $itemId);

            if ($isAjax) {
                header('Content-Type: application/json');
                if ($result) {
                    $items = $cartModel->getItems($cartId);
                    $total = $cartModel->getTotal($cartId);

                    echo json_encode([
                        'success' => true,
                        'message' => 'Đã xóa sản phẩm khỏi giỏ hàng',
                        'data' => [
                            'cart_total' => $total,
                            'item_count' => count($items),
                            'cart_badge_count' => $cartModel->getItemCount($cartId),
                            'subtotal' => $total,
                            'total' => $total
                        ]
                    ]);
                } else {
                    echo json_encode([
                        'success' => false,
                        'message' => 'Xóa sản phẩm thất bại'
                    ]);
                }
                exit();
            } else {
                if ($result) {
                    $_SESSION['success'] = 'Đã xóa sản phẩm khỏi giỏ hàng';
                } else {
                    $_SESSION['error'] = 'Xóa sản phẩm thất bại';
                }
            }
        } elseif ($isAjax) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Thiếu mã sản phẩm cần xóa']);
            exit();
        }

        if (!$isAjax) {
            $this->redirect('cart/index');
        }
    }
}