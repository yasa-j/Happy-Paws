
<?php
function editEscape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$errors = $errors ?? [];
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Profile | Happy Paws</title>

    <link rel="stylesheet"
          href="<?php echo URLROOT; ?>/css/profile.css">
</head>

<body>

<div class="profile-container">
    <div class="profile-heading">
        <h1>Edit Profile</h1>
        <p>Update your personal information.</p>
    </div>


    <?php if (!empty($errors)): ?>
        <div class="error-message">
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?php echo editEscape($error); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>


    <div class="profile-section">

        <form action="<?php echo URLROOT; ?>/profile/update"
              method="POST">

            <input type="hidden"
                   name="csrf_token"
                   value="<?php echo editEscape($_SESSION['csrf_token']); ?>">

            <div class="form-grid">
                <div class="form-group">
                    <label for="first_name">First Name</label>
                    <input
                        type="text"
                        id="first_name"
                        name="first_name"
                        maxlength="50"
                        value="<?php echo editEscape($profile->first_name); ?>"
                        required>
                </div>


                <div class="form-group">
                    <label for="last_name">Last Name</label>
                    <input
                        type="text"
                        id="last_name"
                        name="last_name"
                        maxlength="50"
                        value="<?php echo editEscape($profile->last_name); ?>"
                        required>
                </div>


                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        maxlength="100"
                        value="<?php echo editEscape($profile->email); ?>"
                        required>
                </div>


                <div class="form-group">
                    <label for="phone_number">Phone Number</label>
                    <div class="phone-input">
                        <input
                            type="text"
                            id="phone_number"
                            name="phone_number"
                            maxlength="9"
                            minlength="9"
                            pattern="7[0-9]{8}"
                            inputmode="numeric"
                            placeholder="771234567"
                            value="<?php echo editEscape($profile->phone_number); ?>">
                    </div>
                </div>


                <div class="form-group full-width">
                    <label for="address">Address</label>
                    <textarea
                        id="address"
                        name="address"
                        rows="4"
                        maxlength="2000">   
                    <?php echo editEscape($profile->address); ?></textarea>
                </div>
            </div>


            <div class="form-actions">
                <a href="<?php echo URLROOT; ?>/profile/index"
                   class="cancel-button">
                    Cancel
                </a>

                <button type="submit" class="profile-button">
                    Save Changes
                </button>

            </div>
        </form>
    </div>
</div>

</body>
</html>
