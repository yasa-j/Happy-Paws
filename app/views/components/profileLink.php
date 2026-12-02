<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Remember the page the user is currently viewing
$_SESSION['profile_return_url'] = $_SERVER['REQUEST_URI'] ?? '';
?>

<a href="<?php echo URLROOT; ?>/profile/index"
   class="common-profile-link">

    <div class="common-profile-info">

        <span class="common-profile-name">
            <?php echo htmlspecialchars($profileName); ?>
        </span>

        <span class="common-profile-role">
            <?php echo htmlspecialchars($profileRole); ?>
        </span>

    </div>

</a>