
<?php
// Escape output to prevent HTML injection
function profileEscape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Generate CSRF token if not already available
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Get full name
$fullName = $profile->first_name . ' ' . $profile->last_name;

// Format role
$role = ucwords(str_replace('_', ' ', $profile->role));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Profile | Happy Paws</title>

    <link rel="stylesheet"
          href="<?php echo URLROOT; ?>/css/profile.css">
</head>

<body>

<div class="profile-container">

    <div class="profile-heading">
        <h1>My Profile</h1>
        <p>Manage your personal information and account settings.</p>
    </div>

    <!-- Flash messages -->
    <?php if (!empty($_SESSION['success_message'])): ?>

        <div class="success-message">
            <?php
            echo profileEscape($_SESSION['success_message']);
            unset($_SESSION['success_message']);
            ?>
        </div>

    <?php endif; ?>

    <?php if (!empty($_SESSION['error_message'])): ?>

        <div class="error-message">
            <?php
            echo profileEscape($_SESSION['error_message']);
            unset($_SESSION['error_message']);
            ?>
        </div>

    <?php endif; ?>

    <!-- Profile Header -->
    <div class="profile-card">

        <div class="profile-avatar">
            <span>
                <?php
                echo strtoupper(substr($profile->first_name, 0, 1));
                ?>
            </span>
        </div>

        <div class="profile-user-info">

            <h2><?php echo profileEscape($fullName); ?></h2>

            <p><?php echo profileEscape($role); ?></p>

            <span class="account-status">
                <?php echo profileEscape($profile->status); ?>
            </span>

        </div>

        <a href="<?php echo URLROOT; ?>/profile/edit"
           class="profile-button">

            Edit Profile

        </a>

    </div>


    <!-- Personal Information -->
    <div class="profile-section">

        <div class="section-heading">
            <h3>Personal Information</h3>
        </div>

        <div class="profile-details">

            <div class="detail-item">
                <label>First Name</label>
                <p><?php echo profileEscape($profile->first_name); ?></p>
            </div>

            <div class="detail-item">
                <label>Last Name</label>
                <p><?php echo profileEscape($profile->last_name); ?></p>
            </div>

            <div class="detail-item">
                <label>Email Address</label>
                <p><?php echo profileEscape($profile->email); ?></p>
            </div>

            <div class="detail-item">
                <label>Phone Number</label>
                <p>
                    <?php echo profileEscape(
                        $profile->phone_number ?: 'Not provided'
                    ); ?>
                </p>
            </div>

            <div class="detail-item full-width">
                <label>Address</label>
                <p>
                    <?php echo profileEscape(
                        $profile->address ?: 'Not provided'
                    ); ?>
                </p>
            </div>

        </div>

    </div>


    <!-- Account Information -->
    <div class="profile-section">

        <div class="section-heading">
            <h3>Account Information</h3>
        </div>

        <div class="profile-details">

            <div class="detail-item">
                <label>User ID</label>
                <p>#<?php echo profileEscape($profile->user_id); ?></p>
            </div>

            <div class="detail-item">
                <label>Account Role</label>
                <p><?php echo profileEscape($role); ?></p>
            </div>

            <div class="detail-item">
                <label>Account Created</label>
                <p>
                    <?php
                    echo date(
                        'd M Y',
                        strtotime($profile->created_at)
                    );
                    ?>
                </p>
            </div>

            <div class="detail-item">
                <label>Last Profile Update</label>
                <p>
                    <?php
                    echo date(
                        'd M Y',
                        strtotime($profile->updated_at)
                    );
                    ?>
                </p>
            </div>

        </div>

    </div>


    <!-- Security -->
    <div class="profile-section">

        <div class="section-heading">
            <h3>Account Security</h3>
        </div>

        <div class="security-item">

            <div>
                <h4>Change Password</h4>
                <p>Update your password to keep your account secure.</p>
            </div>

            <a href="<?php echo URLROOT; ?>/profile/changePassword"
               class="secondary-button">

                Change Password

            </a>

        </div>

    </div>

</div>

</body>
</html>
