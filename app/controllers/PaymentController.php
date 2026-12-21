
<?php

class PaymentController extends Controller
{
    private $paymentModel;
    private $userModel;

    public function __construct()
    {
        // Load the Payment model.
        // Do not require a logged-in session here because
        // PayHere must access the notification method.
        $this->paymentModel = $this->model('Payment');

        // Load the User model for checkout customer details.
        $this->userModel = $this->model('User');
    }


    // ==========================================
    // PAYMENT CHECKOUT
    // ==========================================

    public function paymentCheckout()
    {
        // Make sure the user is logged in.
        if (!isset($_SESSION['user_id'])) {
            header('Location: ' . URLROOT);
            exit;
        }

        // Get the pending order ID from the session.
        $orderId = $_SESSION['pending_payment_order'] ?? '';

        if (empty($orderId)) {
            header('Location: ' . URLROOT . '/petowner/bookAppointment');
            exit;
        }

        // Find the payment record belonging to this user.
        $payment = $this->paymentModel->getPaymentByOrderId(
            $orderId,
            $_SESSION['user_id']
        );

        // Check whether the payment is still pending.
        if (!$payment || $payment->status !== 'Pending') {
            unset($_SESSION['pending_payment_order']);

            header('Location: ' . URLROOT . '/petowner/upcomingAppointments');
            exit;
        }

        // Get the logged-in user's details.
        $user = $this->userModel->getUserById($_SESSION['user_id']);

        if (!$user) {
            die('Unable to load customer details.');
        }

        // Get booking fee settings.
        $settings = $this->paymentModel->getBookingFeeSettings();

        if (!$settings) {
            die('Payment settings could not be loaded.');
        }

        // Prepare payment amount and currency.
        $amount = number_format((float) $payment->amount, 2, '.', '');
        $currency = $settings->currency;

        // Load PayHere configuration.
        if (
            !defined('PAYHERE_MERCHANT_ID') ||
            !defined('PAYHERE_MERCHANT_SECRET') ||
            !defined('PAYHERE_CHECKOUT_URL')
        ) {
            die('PayHere configuration is missing.');
        }

        // Generate the PayHere payment hash.
        $merchantSecretHash = strtoupper(
            md5(PAYHERE_MERCHANT_SECRET)
        );

        $hash = strtoupper(
            md5(
                PAYHERE_MERCHANT_ID .
                $orderId .
                $amount .
                $currency .
                $merchantSecretHash
            )
        );

        // Prepare checkout data.
        $data = [
            'merchantId' => PAYHERE_MERCHANT_ID,
            'checkoutUrl' => PAYHERE_CHECKOUT_URL,
            'orderId' => $orderId,
            'amount' => $amount,
            'currency' => $currency,
            'hash' => $hash,
            'user' => $user,
            'address' => !empty($user->address) ? $user->address : 'Colombo',
            'city' => 'Colombo',
            'country' => 'Sri Lanka'
        ];

        // Load the checkout page.
        $this->view('payments/checkout', $data);
    }


    // ==========================================
    // PAYHERE PAYMENT NOTIFICATION
    // ==========================================

    public function paymentNotify()
    {
        // PayHere sends payment notifications using POST.
        // This method does not require a logged-in session.
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Method not allowed');
        }

        // Get notification data from PayHere.
        $merchantId = $_POST['merchant_id'] ?? '';
        $orderId = $_POST['order_id'] ?? '';
        $paymentId = $_POST['payment_id'] ?? '';
        $payhereAmount = $_POST['payhere_amount'] ?? '';
        $payhereCurrency = $_POST['payhere_currency'] ?? '';
        $statusCode = $_POST['status_code'] ?? '';
        $receivedHash = strtoupper($_POST['md5sig'] ?? '');

        // Check that all required values are available.
        if (
            empty($merchantId) ||
            empty($orderId) ||
            empty($paymentId) ||
            $payhereAmount === '' ||
            empty($payhereCurrency) ||
            $statusCode === '' ||
            empty($receivedHash)
        ) {
            http_response_code(400);
            exit('Missing notification data');
        }

        // Verify the Merchant ID.
        if ($merchantId !== PAYHERE_MERCHANT_ID) {
            http_response_code(400);
            exit('Invalid merchant');
        }

        // Generate the expected PayHere notification signature.
        $merchantSecretHash = strtoupper(
            md5(PAYHERE_MERCHANT_SECRET)
        );

        $localHash = strtoupper(
            md5(
                $merchantId .
                $orderId .
                $payhereAmount .
                $payhereCurrency .
                $statusCode .
                $merchantSecretHash
            )
        );

        // Verify the notification signature.
        if (!hash_equals($localHash, $receivedHash)) {
            http_response_code(400);
            exit('Invalid payment signature');
        }

        // Find the corresponding booking fee payment.
        $payment = $this->paymentModel
            ->getBookingFeePaymentForNotification($orderId);

        if (!$payment) {
            http_response_code(404);
            exit('Payment record not found');
        }

        // Get the expected payment settings.
        $settings = $this->paymentModel->getBookingFeeSettings();

        if (!$settings) {
            http_response_code(400);
            exit('Payment settings not found');
        }

        // Verify the amount and currency against our database.
        $expectedAmount = number_format(
            (float) $payment->amount,
            2,
            '.',
            ''
        );

        $receivedAmount = number_format(
            (float) $payhereAmount,
            2,
            '.',
            ''
        );

        if (
            $receivedAmount !== $expectedAmount ||
            $payhereCurrency !== $settings->currency
        ) {
            http_response_code(400);
            exit('Payment amount or currency mismatch');
        }

        // Process only successful payments.
        if ($statusCode === '2') {

            // Update payment and confirm appointment.
            $result = $this->paymentModel->markBookingFeePaid(
                $orderId,
                $paymentId
            );

            if (!$result) {
                http_response_code(400);
                exit('Unable to process payment');
            }

            // PayHere expects an acknowledgement.
            http_response_code(200);
            echo 'OK';
            exit;
        }

        
        // Handle cancelled or failed payments.
        if ($statusCode === '-1' || $statusCode === '-2') {

            $result = $this->paymentModel->markBookingFeeFailed($orderId);

            if (!$result) {
                http_response_code(400);
                exit('Unable to process failed payment');
            }
        }

        // Handle pending payments.
        elseif ($statusCode === '0') {

            // Keep payment and appointment in their current states.
            error_log('PayHere payment is pending. Order: ' . $orderId);
        }

        // Handle chargebacks separately.
        elseif ($statusCode === '-3') {

            // Do not mark an already-paid payment as Failed.
            // Chargebacks require separate reconciliation.
            error_log('PayHere chargeback received. Order: ' . $orderId);
        }

        // Log any unexpected status.
        else {
            error_log(
                'Unknown PayHere status: ' . $statusCode .
                ' Order: ' . $orderId
            );
        }

        // Acknowledge the notification.
        http_response_code(200);
        echo 'Notification received';
        exit;
    }


    // ==========================================
    // PAYMENT RETURN
    // ==========================================

    public function paymentReturn()
    {
        // Make sure the user is logged in.
        if (!isset($_SESSION['user_id'])) {
            header('Location: ' . URLROOT);
            exit;
        }

        // Get the PayHere order ID.
        $orderId = $_GET['order_id'] ?? '';

        if (empty($orderId)) {
            header('Location: ' . URLROOT . '/petowner/upcomingAppointments');
            exit;
        }

        // Find the payment belonging to the logged-in user.
        $payment = $this->paymentModel->getPaymentByOrderId(
            $orderId,
            $_SESSION['user_id']
        );

        if (!$payment) {
            header('Location: ' . URLROOT . '/petowner/upcomingAppointments');
            exit;
        }

        // Check the actual payment status stored in the database.
        if ($payment->status === 'Paid') {
            $data['paymentStatus'] = 'success';
            $data['message'] = 'Your appointment booking fee has been paid successfully.';
        } elseif ($payment->status === 'Pending') {
            $data['paymentStatus'] = 'pending';
            $data['message'] = 'Your payment is being verified. Please check your upcoming appointments shortly.';
        } else {
            $data['paymentStatus'] = 'failed';
            $data['message'] = 'Your payment was not completed. Please try again.';
        }

        $data['payment'] = $payment;

        // Load the payment result page.
        $this->view('payments/payment-result', $data);
    }
}
