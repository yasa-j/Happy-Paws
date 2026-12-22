
<link rel="stylesheet" href="<?php echo URLROOT; ?>/css/payment-result.css">

<div class="payment-result-page">

    <div class="payment-result-card">

        <?php if ($data['paymentStatus'] === 'success'): ?>

            <!-- Successful payment -->
            <div class="result-icon success-icon">
                ✓
            </div>

            <h2>Payment Successful!</h2>

            <p class="result-message">
                <?= htmlspecialchars($data['message']) ?>
            </p>

        <?php elseif ($data['paymentStatus'] === 'pending'): ?>

            <!-- Payment is still processing -->
            <div class="result-icon pending-icon">
                !
            </div>

            <h2>Payment Processing</h2>

            <p class="result-message">
                <?= htmlspecialchars($data['message']) ?>
            </p>

        <?php else: ?>

            <!-- Failed payment -->
            <div class="result-icon failed-icon">
                ×
            </div>

            <h2>Payment Failed</h2>

            <p class="result-message">
                <?= htmlspecialchars($data['message']) ?>
            </p>

        <?php endif; ?>


        <!-- Payment details -->
        <div class="payment-details">

            <div class="detail-row">

                <span>Payment Status</span>

                <strong>
                    <?= htmlspecialchars(ucfirst($data['paymentStatus'])) ?>
                </strong>

            </div>

            <div class="detail-row">

                <span>Order ID</span>

                <strong>
                    <?= htmlspecialchars($data['payment']->payhere_order_id) ?>
                </strong>

            </div>

        </div>


        <!-- Navigation -->
        <a href="<?= URLROOT ?>/petowner/upcomingAppointments"
           class="result-button">

            View My Appointments

        </a>


        <!-- HappyPaws branding -->
        <p class="brand-footer">
            HappyPaws · Making Pet Care Simple
        </p>

    </div>

</div>
