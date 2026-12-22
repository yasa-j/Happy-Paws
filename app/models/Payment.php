
<?php

class Payment
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /*
     * Get the appointment booking fee from payment_settings.
     * This allows the clinic to change the fee without editing PHP code.
     */
    public function getBookingFeeSettings()
    {
        $this->db->query(
            "SELECT setting_value, currency
             FROM payment_settings
             WHERE setting_name = :setting_name
             LIMIT 1"
        );

        $this->db->bind(':setting_name', 'appointment_booking_fee');

        return $this->db->single();
    }

    /*
     * Create a pending booking-fee payment record.
     *
     * The appointment must already exist with Pending status.
     * The PayHere order ID must be unique.
     */
    public function createBookingFeePayment($appointmentId, $amount, $orderId)
    {
        $this->db->query(
            "INSERT INTO payments (
                appointment_id,
                invoice_id,
                payment_type,
                amount,
                payment_method,
                status,
                payhere_order_id
            ) VALUES (
                :appointment_id,
                NULL,
                'Booking Fee',
                :amount,
                'PayHere',
                'Pending',
                :order_id
            )"
        );

        $this->db->bind(':appointment_id', $appointmentId);
        $this->db->bind(':amount', $amount);
        $this->db->bind(':order_id', $orderId);

        if ($this->db->execute()) {
            return $this->db->lastInsertId();
        }

        return false;
    }

    /*
     * Find a payment using its PayHere order ID.
     * This is used when PayHere sends the payment notification.
     */
    public function getPaymentByOrderId($orderId, $userId)
    {
        $this->db->query(
            "SELECT p.*
            FROM payments p
            INNER JOIN appointments a
                ON a.appointment_id = p.appointment_id
            WHERE p.payhere_order_id = :order_id
            AND a.user_id = :user_id
            LIMIT 1"
        );

        $this->db->bind(':order_id', $orderId);
        $this->db->bind(':user_id', $userId);

        return $this->db->single();
    }

    // Get booking fee payment using PayHere order ID.
    // This method is used by the server-to-server notification.
    public function getBookingFeePaymentForNotification($orderId)
    {
        $this->db->query(
            "SELECT
                p.payment_id,
                p.appointment_id,
                p.amount,
                p.payment_type,
                p.status,
                a.status AS appointment_status
            FROM payments p
            INNER JOIN appointments a
                ON a.appointment_id = p.appointment_id
            WHERE p.payhere_order_id = :order_id
            AND p.payment_type = 'Booking Fee'
            LIMIT 1"
        );

        $this->db->bind(':order_id', $orderId);

        return $this->db->single();
    }

    /*
     * Mark a booking-fee payment as successful.
     *
     * The payment and appointment updates are handled
     * in one database transaction.
     *
     * This method should only be called AFTER the PayHere
     * notification signature and payment details are verified.
     */
    public function markBookingFeePaid($orderId, $transactionId)
    {
        try {
            $this->db->beginTransaction();

            // Get the payment record.
            $this->db->query(
                "SELECT *
                 FROM payments
                 WHERE payhere_order_id = :order_id
                 AND payment_type = 'Booking Fee'
                 LIMIT 1
                 FOR UPDATE"
            );

            $this->db->bind(':order_id', $orderId);

            $payment = $this->db->single();

            if (!$payment) {
                $this->db->rollBack();
                return false;
            }

            // Handle duplicate successful notifications safely.
            if ($payment->status === 'Paid') {

                // Accept the notification only if it matches
                // the transaction that was already recorded.
                if ($payment->payhere_transaction_id === $transactionId) {
                    $this->db->commit();
                    return true;
                }

                $this->db->rollBack();

                error_log('PayHere transaction ID mismatch for order: ' . $orderId);

                return false;
            }

            // Do not process payments that are no longer pending.
            if ($payment->status !== 'Pending') {
                $this->db->rollBack();
                return false;
            }

            // Check whether the appointment is still pending.
            // Do not accept payment for an expired or cancelled appointment.
            $this->db->query(
                "SELECT
                    appointment_id,
                    user_id,
                    appointment_date,
                    appointment_time
                FROM appointments
                WHERE appointment_id = :appointment_id
                AND status = 'Pending'
                FOR UPDATE"
            );

            $this->db->bind(':appointment_id', $payment->appointment_id);

            $appointment = $this->db->single();

            if (!$appointment) {
                $this->db->rollBack();
                return false;
            }

            // Update the payment record.
            $this->db->query(
                "UPDATE payments
                 SET status = 'Paid',
                     payhere_transaction_id = :transaction_id,
                     paid_at = CURRENT_TIMESTAMP
                 WHERE payment_id = :payment_id
                 AND status = 'Pending'"
            );

            $this->db->bind(':transaction_id', $transactionId);
            $this->db->bind(':payment_id', $payment->payment_id);

            if (!$this->db->execute()) {
                $this->db->rollBack();
                return false;
            }

            // Confirm the appointment after successful payment.
            $this->db->query(
                "UPDATE appointments
                 SET status = 'Confirmed'
                 WHERE appointment_id = :appointment_id
                 AND status = 'Pending'"
            );

            $this->db->bind(':appointment_id', $payment->appointment_id);

            if (!$this->db->execute()) {
                $this->db->rollBack();
                return false;
            }

            /*
            * Create appointment confirmation notification.
            * This happens only after the payment succeeds.
            */

            // Load Notification model if it has not already been loaded.
            require_once APPROOT . '/models/Notification.php';

            $notificationModel = new Notification();

            $notificationTitle = 'Appointment Confirmed';

            // Check whether this notification already exists.
            $notificationExists = $notificationModel->notificationExists(
                $appointment->user_id,
                'appointment',
                'appointment',
                $appointment->appointment_id,
                $notificationTitle
            );

            if (!$notificationExists) {

                // Format appointment date and time.
                $formattedDate = date(
                    'F j, Y',
                    strtotime($appointment->appointment_date)
                );

                $formattedTime = date(
                    'g:i A',
                    strtotime($appointment->appointment_time)
                );

                // Create the notification.
                $notificationCreated = $notificationModel->createNotification([
                    'user_id' => $appointment->user_id,
                    'notification_type' => 'appointment',
                    'title' => $notificationTitle,
                    'message' => 'Your appointment has been confirmed for '
                        . $formattedDate . ' at ' . $formattedTime . '.',
                    'related_type' => 'appointment',
                    'related_id' => $appointment->appointment_id,
                    'action_label' => 'View Appointment',
                    'action_url' => URLROOT . '/petowner/upcomingAppointments',
                    'priority' => 'normal'
                ]);

                // Roll back if notification creation fails.
                if (!$notificationCreated) {
                    throw new Exception('Unable to create appointment notification.');
                }
            }

            // Commit payment, appointment and notification together.
            $this->db->commit();

            return true;
        } catch (Exception $e) {
            $this->db->rollBack();

            error_log('Booking fee payment error: ' . $e->getMessage());

            return false;
        }
    }

    /*
     * Mark a pending payment as failed.
     *
     * This does not delete the payment record.
     */
    
    public function markBookingFeeFailed($orderId)
    {
        try {
            $this->db->beginTransaction();

            // Find and lock the pending booking fee payment.
            $this->db->query(
                "SELECT payment_id, appointment_id
                FROM payments
                WHERE payhere_order_id = :order_id
                AND payment_type = 'Booking Fee'
                AND status = 'Pending'
                LIMIT 1
                FOR UPDATE"
            );

            $this->db->bind(':order_id', $orderId);

            $payment = $this->db->single();

            if (!$payment) {
                $this->db->rollBack();
                return false;
            }

            // Mark the payment as failed.
            $this->db->query(
                "UPDATE payments
                SET status = 'Failed'
                WHERE payment_id = :payment_id
                AND status = 'Pending'"
            );

            $this->db->bind(':payment_id', $payment->payment_id);

            if (!$this->db->execute()) {
                $this->db->rollBack();
                return false;
            }

            // Expire the unpaid appointment and release its slot.
            $this->db->query(
                "UPDATE appointments
                SET status = 'Expired'
                WHERE appointment_id = :appointment_id
                AND status = 'Pending'"
            );

            $this->db->bind(':appointment_id', $payment->appointment_id);

            if (!$this->db->execute()) {
                $this->db->rollBack();
                return false;
            }

            $this->db->commit();

            return true;

        } catch (Exception $e) {
            $this->db->rollBack();

            error_log('Booking fee failure error: ' . $e->getMessage());

            return false;
        }
    }

}
