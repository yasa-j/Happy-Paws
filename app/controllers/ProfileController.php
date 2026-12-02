
<?php

class ProfileController extends Controller
{
    private $userModel;

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // Generate CSRF token
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        // Check whether user is logged in
        if (!isset($_SESSION['user_id'])) {
            $this->redirect('auth/login');
            return;
        }

        $this->userModel = $this->model('User');
    }

    // Display profile
    public function index()
    {
        $userId = $_SESSION['user_id'];
        $profile = $this->userModel->getProfileById($userId);
        $backUrl = $_SESSION['profile_return_url'] ?? '';

        if (!$profile) {
            die('User profile not found.');
        }

        $this->view('profile/index', [
            'profile' => $profile
        ]);
    }

    // Display edit profile form
    public function edit()
    {
        $userId = $_SESSION['user_id'];
        $profile = $this->userModel->getProfileById($userId);

        if (!$profile) {
            die('User profile not found.');
        }

        $this->view('profile/edit', [
            'profile' => $profile
        ]);
    }

    // Process profile update
    public function update()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('profile/edit');
        }

        // CSRF verification
        if (
            !isset($_POST['csrf_token']) ||
            !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])
        ) {
            die('Invalid security token. Please try again.');
        }

        $userId = $_SESSION['user_id'];

        $data = [
            'first_name' => trim($_POST['first_name'] ?? ''),
            'last_name' => trim($_POST['last_name'] ?? ''),
            'email' => trim($_POST['email'] ?? ''),
            'phone_number' => trim($_POST['phone_number'] ?? ''),
            'address' => trim($_POST['address'] ?? '')
        ];

        $errors = [];

        // Validate first name
        if (empty($data['first_name'])) {
            $errors[] = 'First name is required.';
        } elseif (strlen($data['first_name']) > 50) {
            $errors[] = 'First name cannot exceed 50 characters.';
        }

        // Validate last name
        if (empty($data['last_name'])) {
            $errors[] = 'Last name is required.';
        } elseif (strlen($data['last_name']) > 50) {
            $errors[] = 'Last name cannot exceed 50 characters.';
        }

        // Validate email
        if (empty($data['email'])) {
            $errors[] = 'Email address is required.';
        } elseif (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        } elseif (strlen($data['email']) > 100) {
            $errors[] = 'Email address is too long.';
        } elseif ($this->userModel->emailExistsForOtherUser(
            $data['email'],
            $userId
        )) {
            $errors[] = 'This email address is already registered.';
        }

        // Validate phone number
        if (!empty($data['phone_number'])) {

            if (!preg_match('/^7[0-9]{8}$/', $data['phone_number'])) {

                $errors[] =
                    'Please enter a valid 9-digit mobile number starting with 7.';
            }
        }

        if (strlen($data['address']) > 2000) {
            $errors[] = 'Address is too long.';
        }

        // If validation fails
        if (!empty($errors)) {

            $profile = (object) array_merge(
                (array) $this->userModel->getProfileById($userId),
                $data
            );

            $this->view('profile/edit', [
                'profile' => $profile,
                'errors' => $errors
            ]);

            return;
        }

        // Update database
        if ($this->userModel->updateProfile($userId, $data)) {

            $_SESSION['success_message'] = 'Profile updated successfully.';

            $this->redirect('profile/index');

        } else {

            $_SESSION['error_message'] = 'Unable to update your profile.';

            $this->redirect('profile/edit');
        }
    }

    // Display change password page
    public function changePassword()
    {
        $this->view('profile/changePassword');
    }

    // Process password change
    public function updatePassword()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('profile/changePassword');
        }

        // CSRF verification
        if (
            !isset($_POST['csrf_token']) ||
            !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])
        ) {
            die('Invalid security token. Please try again.');
        }

        $userId = $_SESSION['user_id'];

        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        $errors = [];

        // Check current password
        if (empty($currentPassword)) {
            $errors[] = 'Please enter your current password.';
        } elseif (!$this->userModel->verifyCurrentPassword(
            $userId,
            $currentPassword
        )) {
            $errors[] = 'Your current password is incorrect.';
        }

        // Validate new password
        if (empty($newPassword)) {
            $errors[] = 'Please enter a new password.';
        } elseif (strlen($newPassword) < 8) {
            $errors[] = 'New password must contain at least 8 characters.';
        }

        // Confirm password
        if ($newPassword !== $confirmPassword) {
            $errors[] = 'New passwords do not match.';
        }

        // Display errors
        if (!empty($errors)) {
            $this->view('profile/changePassword', [
                'errors' => $errors
            ]);

            return;
        }

        // Hash new password
        $hashedPassword = password_hash(
            $newPassword,
            PASSWORD_DEFAULT
        );

        if ($this->userModel->updatePassword($userId, $hashedPassword)) {

            // Regenerate session ID after sensitive change
            session_regenerate_id(true);

            $_SESSION['success_message'] = 'Password changed successfully.';

            $this->redirect('profile/index');

        } else {

            $_SESSION['error_message'] = 'Unable to change your password.';

            $this->redirect('profile/changePassword');
        }
    }
}
