
<?php
// Prepare customer details safely.
$firstName = htmlspecialchars($data['user']->first_name ?? '');
$lastName = htmlspecialchars($data['user']->last_name ?? '');
$email = htmlspecialchars($data['user']->email ?? '');
$phone = htmlspecialchars($data['user']->phone_number ?? '');
$address = htmlspecialchars($data['address']);
$city = htmlspecialchars($data['city']);
$country = htmlspecialchars($data['country']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Appointment Payment | Happy Paws</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f7f9;
            margin: 0;
            padding: 40px 20px;
        }

        .payment-container {
            max-width: 550px;
            margin: 40px auto;
            background: white;
            padding: 35px;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
        }

        h2 {
            color: #263b35;
            margin-bottom: 10px;
        }

        .subtitle {
            color: #777;
            margin-bottom: 25px;
        }

        .payment-details {
            background: #f5f8f7;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 25px;
        }

        .detail-row {
            display: flex;
            justify-content: space-between;
            margin: 12px 0;
            color: #555;
        }

        .total-row {
            border-top: 1px solid #ddd;
            padding-top: 15px;
            font-weight: bold;
            font-size: 20px;
            color: #263b35;
        }

        .customer-details {
            margin-bottom: 25px;
            line-height: 1.8;
            color: #555;
        }

        .pay-button {
            width: 100%;
            padding: 15px;
            border: none;
            border-radius: 7px;
            background: #198754;
            color: white;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
        }

        .pay-button:hover {
            background: #146c43;
        }

        .cancel-link {
            display: block;
            text-align: center;
            margin-top: 18px;
            color: #777;
            text-decoration: none;
        }

        .security-note {
            text-align: center;
            color: #888;
            font-size: 12px;
            margin-top: 20px;
        }
    </style>
</head>

<body>

<div class="payment-container">

    <h2>Complete Your Booking</h2>

    <p class="subtitle">
        Pay the appointment booking fee to confirm your appointment.
    </p>

    <div class="payment-details">

        <div class="detail-row">
            <span>Order ID</span>
            <strong>
                <?= htmlspecialchars($data['orderId']) ?>
            </strong>
        </div>

        <div class="detail-row">
            <span>Payment Type</span>
            <strong>Appointment Booking Fee</strong>
        </div>

        <div class="detail-row total-row">
            <span>Total Amount</span>
            <span>
                <?= htmlspecialchars($data['currency']) ?>
                <?= htmlspecialchars($data['amount']) ?>
            </span>
        </div>

    </div>

    <h3>Customer Details</h3>

    <div class="customer-details">
        <strong>Name:</strong>
        <?= $firstName . ' ' . $lastName ?><br>

        <strong>Email:</strong>
        <?= $email ?><br>

        <strong>Phone:</strong>
        <?= $phone ?><br>

        <strong>Address:</strong>
        <?= $address ?>, <?= $city ?>, <?= $country ?>
    </div>

    <!-- PayHere Checkout Form -->
    <form action="<?= htmlspecialchars($data['checkoutUrl']) ?>"
          method="POST">

        <input type="hidden" name="merchant_id"
               value="<?= htmlspecialchars($data['merchantId']) ?>">

        <input type="hidden" name="return_url"
               value="<?= htmlspecialchars(URLROOT . '/payment/paymentReturn') ?>">

        <input type="hidden" name="cancel_url"
               value="<?= htmlspecialchars(URLROOT . '/petowner/upcomingAppointments') ?>">

        <input type="hidden" name="notify_url"
               value="https://equipment-reversion-bullion.ngrok-free.dev/Happy-Paws/payment/paymentNotify">

        <input type="hidden" name="order_id"
               value="<?= htmlspecialchars($data['orderId']) ?>">

        <input type="hidden" name="items"
               value="Happy Paws Appointment Booking">

        <input type="hidden" name="currency"
               value="<?= htmlspecialchars($data['currency']) ?>">

        <input type="hidden" name="amount"
               value="<?= htmlspecialchars($data['amount']) ?>">

        <input type="hidden" name="first_name"
               value="<?= $firstName ?>">

        <input type="hidden" name="last_name"
               value="<?= $lastName ?>">

        <input type="hidden" name="email"
               value="<?= $email ?>">

        <input type="hidden" name="phone"
               value="<?= $phone ?>">

        <input type="hidden" name="address"
               value="<?= $address ?>">

        <input type="hidden" name="city"
               value="<?= $city ?>">

        <input type="hidden" name="country"
               value="<?= $country ?>">

        <input type="hidden" name="hash"
               value="<?= htmlspecialchars($data['hash']) ?>">

        <button type="submit" class="pay-button">
            Pay Securely with PayHere
        </button>

    </form>

    <a href="<?= URLROOT ?>/petowner/upcomingAppointments"
       class="cancel-link">
        Cancel and return to appointments
    </a>

    <p class="security-note">
        Secure payment powered by PayHere Sandbox.
    </p>

</div>

</body>
</html>
