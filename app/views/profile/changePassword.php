
<?php
function passwordEscape($value) {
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

    <title>Change Password | Happy Paws</title>

    <link rel="stylesheet"
          href="<?php echo URLROOT; ?>/css/profile.css">

</head>

<body>

<div class="profile-container">

    <div class="profile-heading">

        <h1>Change Password</h1>

        <p>Update your account password.</p>

    </div>


    <?php if (!empty($errors)): ?>

        <div class="error-message">

            <ul>
                <?php foreach ($errors as $error): ?>

                    <li><?php echo passwordEscape($error); ?></li>

                <?php endforeach; ?>
            </ul>

        </div>

    <?php endif; ?>


    <div class="profile-section">

        <form action="<?php echo URLROOT; ?>/profile/updatePassword"
              method="POST">

            <input type="hidden"
                   name="csrf_token"
                   value="<?php echo passwordEscape($_SESSION['csrf_token']); ?>">


            <div class="form-group">

                <label for="current_password">
                    Current Password
                </label>

                <input
                    type="password"
                    id="current_password"
                    name="current_password"
                    autocomplete="current-password"
                    required
                >

            </div>


            <div class="form-group">

                <label for="new_password">
                    New Password
                </label>

                <input
                    type="password"
                    id="new_password"
                    name="new_password"
                    minlength="8"
                    autocomplete="new-password"
                    required
                >

            </div>


            <div class="form-group">

                <label for="confirm_password">
                    Confirm New Password
                </label>

                <input
                    type="password"
                    id="confirm_password"
                    name="confirm_password"
                    minlength="8"
                    autocomplete="new-password"
                    required
                >

            </div>


            <div class="form-actions">

                <a href="<?php echo URLROOT; ?>/profile/index"
                   class="cancel-button">

                    Cancel

                </a>

                <button type="submit" class="profile-button">

                    Update Password

                </button>

            </div>

        </form>

    </div>

</div>

</body>
</html>
