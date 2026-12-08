<?php
// app/controllers/ProductController.php

class ProductController extends Controller
{
    // 1. Khai báo thuộc tính để dùng chung trong toàn bộ Class
    private $productModel;
    private $collectionModel;

    public function __construct()
    {
        // 2. Khởi tạo Model ngay khi Controller được gọi
        $this->productModel = $this->model('Product');
        $this->collectionModel = $this->model('Collection');
    }

    public function index()
    {
        // Lấy các tham số từ URL
        $query = $_GET['q'] ?? null;
        $collectionSlug = $_GET['collection'] ?? null;
        $categoryId = $_GET['category'] ?? null;
        $gender = $_GET['gender'] ?? null;
        $minPrice = (isset($_GET['min_price']) && $_GET['min_price'] !== '') ? $_GET['min_price'] : null;
        $maxPrice = (isset($_GET['max_price']) && $_GET['max_price'] !== '') ? $_GET['max_price'] : null;
        $size = $_GET['size'] ?? null;

        $title = 'Tất cả sản phẩm';

        // Xử lý tìm kiếm hoặc lọc (Dùng $this->productModel)
        if ($query) {
            $products = $this->productModel->search($query);
            $title = 'Tìm kiếm: ' . $query;
        } else if ($collectionSlug || $categoryId || $gender || $minPrice !== null || $maxPrice !== null || $size) {
            $products = $this->productModel->filter($categoryId, $gender, $collectionSlug, $minPrice, $maxPrice, $size);

            if ($collectionSlug) {
                $col = $this->collectionModel->getBySlug($collectionSlug);
                $title = $col ? $col['name'] : 'Bộ sưu tập';
            } elseif ($gender) {
                $genderLabels = [
                    'Men' => 'Giày Nam',
                    'Women' => 'Giày Nữ',
                    'Unisex' => 'Giày Unisex',
                    'Kids' => 'Giày Trẻ Em'
                ];
                $title = $genderLabels[$gender] ?? 'Danh mục sản phẩm';
            } else {
                $title = 'Danh mục sản phẩm';
            }
        } else {
            $products = $this->productModel->getAll();
        }

        // Lấy dữ liệu cho sidebar
        $collections = $this->collectionModel->getAll();
        $sizes = $this->productModel->getAllSizes();
        $sizeCounts = $this->productModel->countProductsBySize();
        $priceRange = $this->productModel->getPriceRange();

        // Thống kê số lượng
        $genderCounts = [
            'Men' => $this->productModel->countByGender('Men'),
            'Women' => $this->productModel->countByGender('Women'),
            'Unisex' => $this->productModel->countByGender('Unisex')
        ];

        $collectionCounts = [];
        foreach ($collections as $col) {
            $collectionCounts[$col['slug']] = $this->productModel->countByCollection($col['slug']);
        }

        $this->view('product/index', [
            'products' => $products,
            'collections' => $collections,
            'sizes' => $sizes,
            'sizeCounts' => $sizeCounts,
            'priceRange' => $priceRange,
            'title' => $title . ' - Đớ Store',
            'currentCollection' => $collectionSlug,
            'currentGender' => $gender,
            'currentSize' => $size,
            'currentMinPrice' => $minPrice,
            'currentMaxPrice' => $maxPrice,
            'genderCounts' => $genderCounts,
            'collectionCounts' => $collectionCounts,
            'productModel' => $this->productModel
        ]);
    }

    public function addReview()
    {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $redirectBack = !empty($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : '/shop_giay/product/index';

            if (!isset($_SESSION['customer_id'])) {
                $_SESSION['error'] = 'Bạn phải đăng nhập để đánh giá.';
                $this->redirect('auth/login');
                return;
            }

            $productId = (int) ($_POST['product_id'] ?? 0);
            $customerId = (int) $_SESSION['customer_id'];
            $rating = (int) ($_POST['rating'] ?? 0);
            $comment = trim($_POST['comment'] ?? '');

            if ($productId <= 0 || $rating < 1 || $rating > 5 || $comment === '') {
                $_SESSION['error'] = 'Vui lòng chọn số sao hợp lệ (1-5) và nhập nội dung đánh giá.';
                header('Location: ' . $redirectBack);
                exit();
            }

            // Kiểm tra xem khách hàng đã mua sản phẩm chưa
            if (!$this->productModel->hasCustomerPurchasedProduct($customerId, $productId)) {
                $_SESSION['error'] = 'Chỉ khách hàng đã mua sản phẩm mới có thể đánh giá.';
                header('Location: ' . $redirectBack);
                exit();
            }

            // Kiểm tra đã đánh giá chưa
            if ($this->productModel->hasCustomerReviewedProduct($customerId, $productId)) {
                $_SESSION['error'] = 'Bạn đã đánh giá sản phẩm này rồi.';
                header('Location: ' . $redirectBack);
                exit();
            }

            $data = [
                'product_id' => $productId,
                'customer_id' => $customerId,
                'rating' => $rating,
                'comment' => $comment
            ];

            if ($this->productModel->addReview($data)) {
                $_SESSION['success'] = 'Cảm ơn bạn đã gửi đánh giá!';
            } else {
                $_SESSION['error'] = 'Lỗi không thể gửi đánh giá! Vui lòng thử lại.';
            }

            header('Location: ' . $redirectBack);
            exit();
        }

        $this->redirect('product/index');
    }

    public function detail($slug = '')
    {
        if (empty($slug)) {
            $this->redirect('product/index');
            return;
        }
        // Tìm sản phẩm bằng Slug
        $product = $this->productModel->findBySlug($slug);

        if (!$product) {
            // Chuyển hướng về trang danh sách nếu không tìm thấy sản phẩm
            header('Location: /shop_giay/product/index');
            exit();
        }

        // Lấy đánh giá thật từ Database
        $reviews = $this->productModel->getReviewsByProductId($product['id']);
        $ratingData = $this->productModel->calculateAverageRating($product['id']);

        // Kiểm tra quyền đánh giá
        $canReview = false;
        $hasReviewed = false;
        if (isset($_SESSION['customer_id'])) {
            $customerId = $_SESSION['customer_id'];
            $canReview = $this->productModel->hasCustomerPurchasedProduct($customerId, $product['id']);
            $hasReviewed = $this->productModel->hasCustomerReviewedProduct($customerId, $product['id']);
        }

        $this->view('product/detail', [
            'product' => $product,
            'reviews' => $reviews,
            'ratingData' => $ratingData,
            'canReview' => $canReview,
            'hasReviewed' => $hasReviewed,
            'title' => $product['name'] . ' - Đớ Store'
        ]);
    }
}