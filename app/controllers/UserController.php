<?php

class UserController extends Controller
{

    public function profile()
    {
        if (!isset($_SESSION['user_id'])) {
            $this->redirect('auth/login');
        }

        $userModel = $this->model('User');
        $customerModel = $this->model('Customer');
        $orderModel = $this->model('Order');

        $userId = $_SESSION['user_id'];
        $user = $userModel->findById($userId);
        $customer = $customerModel->findByUserId($userId) ?: $customerModel->findByUsername($user['username'] ?? '');

        if ($customer) {
            $_SESSION['customer_id'] = $customer['id'];
            // Lấy địa chỉ từ customer nếu bảng users chưa có
            if (empty($user['address']) && !empty($customer['address'])) {
                $user['address'] = $customer['address'];
            }
            $orders = $orderModel->getByCustomerId($customer['id']);
        } else {
            $orders = $orderModel->getByUserId($userId);
        }

        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $data = [
                'full_name' => trim($_POST['full_name'] ?? ''),
                'email' => trim($_POST['email'] ?? ''),
                'phone' => trim($_POST['phone'] ?? ''),
                'address' => trim($_POST['address'] ?? ''),
            ];

            if (empty($data['full_name'])) {
                $error = "Vui lòng nhập họ và tên.";
            } elseif (!empty($data['email']) && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
                $error = "Email không hợp lệ.";
            } else {
                $userUpdated = $userModel->updateProfile($userId, $data);
                $customerUpdated = true;
                if ($customer) {
                    $customerUpdated = $customerModel->update($customer['id'], $data);
                }

                if ($userUpdated && $customerUpdated) {
                    $success = "Cập nhật thông tin thành công!";
                    $user = $userModel->findById($userId);
                    if (empty($user['address'])) {
                        $user['address'] = $data['address'];
                    }
                    $_SESSION['full_name'] = $user['full_name'];
                } else {
                    $error = "Cập nhật thất bại (email hoặc số điện thoại có thể đã được sử dụng).";
                }
            }

            $this->view('user/profile', [
                'user' => $user,
                'orders' => $orders,
                'success' => $success ?? null,
                'error' => $error ?? null,
                'title' => 'Trang cá nhân - Đớ Store'
            ]);
            return;
        }

        $this->view('user/profile', [
            'user' => $user,
            'orders' => $orders,
            'title' => 'Trang cá nhân - Đớ Store'
        ]);
    }

    public function changePassword()
    {
        if (!isset($_SESSION['user_id'])) {
            $_SESSION['redirect_after_login'] = '/shop_giay/user/changePassword';
            $this->redirect('auth/login');
        }

        $success = null;
        $error = null;

        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $currentPassword = $_POST['current_password'] ?? '';
            $newPassword = $_POST['new_password'] ?? '';
            $confirmPassword = $_POST['confirm_password'] ?? '';

            $userModel = $this->model('User');
            $user = $userModel->findById($_SESSION['user_id']);

            if (!$user || !password_verify($currentPassword, $user['password'])) {
                $error = 'Mật khẩu hiện tại không chính xác.';
            } elseif (strlen($newPassword) < 6) {
                $error = 'Mật khẩu mới phải có ít nhất 6 ký tự.';
            } elseif ($newPassword !== $confirmPassword) {
                $error = 'Xác nhận mật khẩu mới không khớp.';
            } else {
                $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
                if ($userModel->updatePassword($_SESSION['user_id'], $hashedPassword)) {
                    $customerModel = $this->model('Customer');
                    $customer = $customerModel->findByUserId($_SESSION['user_id']);
                    if ($customer) {
                        $customerModel->update($customer['id'], ['password' => $hashedPassword]);
                    }
                    $success = 'Đổi mật khẩu thành công!';
                } else {
                    $error = 'Không thể đổi mật khẩu. Vui lòng thử lại.';
                }
            }
        }

        $this->view('user/change_password', [
            'success' => $success,
            'error' => $error,
            'title' => 'Đổi mật khẩu - Đớ Store'
        ]);
    }
}