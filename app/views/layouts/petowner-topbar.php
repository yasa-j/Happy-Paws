
<?php

$userName = $_SESSION['user_name'] ?? 'User';

$nameParts = explode(' ', trim($userName));

$initials = '';

foreach ($nameParts as $part) {
    if (!empty($part)) {
        $initials .= strtoupper(substr($part, 0, 1));
    }
}

$initials = substr($initials, 0, 2);

$unreadNotificationCount = $unreadNotificationCount ?? 0;
//echo '<!-- UNREAD COUNT: ' . (int)$unreadNotificationCount . ' -->'; 

?>

<!-- Pet Owner Topbar -->

<header class="dashboard-topbar">

    <!-- Search -->
    <div class="dashboard-search">

        <img src="<?php echo URLROOT; ?>/Assets/magnifying-glass.png"
             alt="Search"
             class="search-icon">

        <input type="text"
               placeholder="Search pets, records...">

    </div>

    <!-- Top Right Icons -->
    <div class="topbar-actions">

        <!-- Notifications -->
        <a href="<?php echo URLROOT; ?>/petowner/notifications"
           class="topbar-icon notification-link"
           aria-label="Notifications">

            <img src="<?php echo URLROOT; ?>/Assets/notification.png"
                 alt="Notifications">

            <?php if ($unreadNotificationCount > 0): ?>
                <span class="notification-dot"
                      aria-hidden="true"></span>
            <?php endif; ?>

        </a>

        <!-- Cart -->
        <a href="<?php echo URLROOT; ?>/petowner/cart"
           class="topbar-icon">

            <img src="<?php echo URLROOT; ?>/Assets/shopping-cart.png"
                 alt="Shopping Cart">

        </a>

        <!-- User -->
        <a href="<?php echo URLROOT; ?>/petowner/profile"
           class="topbar-user">

            <div class="user-avatar">
                <?php echo htmlspecialchars($initials); ?>
            </div>

        </a>

    </div>

</header>
