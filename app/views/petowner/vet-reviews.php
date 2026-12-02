
<?php

$pageTitle = $data['pageTitle'] ?? 'Vet Reviews';

$communityReviews = $data['communityReviews'] ?? [];
$pendingReviews = $data['pendingReviews'] ?? [];
$myReviews = $data['myReviews'] ?? [];

function vetReviewEscape($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$reviewMessage = $_SESSION['review_message'] ?? '';
unset($_SESSION['review_message']);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?php echo vetReviewEscape($pageTitle); ?> | Happy Paws</title>

    <link rel="stylesheet" href="<?php echo URLROOT; ?>/css/petowner.css">
    <link rel="stylesheet" href="<?php echo URLROOT; ?>/css/topbar.css">
    <link rel="stylesheet" href="<?php echo URLROOT; ?>/css/petowner-vet-reviews.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap"
          rel="stylesheet">

</head>

<body>

<?php

$activePage = 'vetReviews';

require_once APPROOT . '/views/layouts/petowner-sidebar.php';

?>

<main class="petowner-main vet-reviews-main">

    <?php
    require_once APPROOT . '/views/layouts/petowner-topbar.php';
    ?>

    <section class="vet-reviews-content">

        <!-- Breadcrumb -->
        <div class="vet-reviews-breadcrumb">
            <span>PET OWNER PORTAL</span>
            <span>›</span>
            <span class="breadcrumb-current">VET REVIEWS</span>
        </div>


        <!-- Page Heading -->
        <div class="vet-reviews-heading">

            <div>
                <h1>Vet Reviews</h1>

                <p>
                    Read experiences from other pet owners and
                    share your own experience with Happy Paws.
                </p>
            </div>

        </div>


        <!-- Feedback Message -->
        <?php if (!empty($reviewMessage)): ?>

            <div class="vet-reviews-message">
                <?php echo vetReviewEscape($reviewMessage); ?>
            </div>

        <?php endif; ?>


        <!-- ==================================================
             SECTION 1: COMMUNITY REVIEWS
        =================================================== -->

        <div class="vet-reviews-section-header">

            <div>
                <h2>Community Reviews</h2>

                <p>
                    See what other pet owners are saying about
                    their experiences with our veterinarians.
                </p>
            </div>

            <span class="vet-reviews-count">
                <?php echo count($communityReviews); ?>
                Reviews
            </span>

        </div>


        <?php if (!empty($communityReviews)): ?>

            <div class="vet-reviews-list">

                <?php foreach ($communityReviews as $review): ?>

                    <article class="vet-review-item">

                        <div class="vet-review-item-header">

                            <div class="vet-review-item-pet">

                                <div class="vet-review-small-pet-icon">
                                    🐾
                                </div>

                                <div>

                                    <h3>
                                        <?php echo vetReviewEscape(
                                            $review->owner_display_name
                                        ); ?>
                                    </h3>

                                    <p>
                                        Pet:
                                        <?php echo vetReviewEscape(
                                            $review->pet_name
                                        ); ?>
                                    </p>

                                </div>

                            </div>

                            <span class="vet-review-date">
                                <?php echo date(
                                    'd M Y',
                                    strtotime($review->created_at)
                                ); ?>
                            </span>

                        </div>


                        <div class="vet-review-item-details">

                            <span>
                                Veterinarian:
                                <strong>
                                    <?php echo vetReviewEscape(
                                        $review->vet_name ?: 'Veterinarian'
                                    ); ?>
                                </strong>
                            </span>

                            <span>
                                Service:
                                <strong>
                                    <?php echo vetReviewEscape(
                                        $review->service_name ?: 'Veterinary Appointment'
                                    ); ?>
                                </strong>
                            </span>

                        </div>


                        <div class="vet-review-displayed-stars">

                            <?php for ($i = 1; $i <= 5; $i++): ?>

                                <span class="<?php echo $i <= (int) $review->rating
                                    ? 'star-filled'
                                    : 'star-empty'; ?>">
                                    ★
                                </span>

                            <?php endfor; ?>

                            <strong>
                                <?php echo (int) $review->rating; ?>/5
                            </strong>

                        </div>


                        <p class="vet-review-item-text">
                            <?php echo nl2br(
                                vetReviewEscape($review->review_text)
                            ); ?>
                        </p>


                        <!-- Official Clinic Response -->
                        <?php if (!empty($review->response_text)): ?>

                            <div class="vet-review-clinic-response">

                                <div class="vet-review-response-heading">

                                    <span class="vet-review-response-icon">
                                        HP
                                    </span>

                                    <div>
                                        <h4>Happy Paws Clinic</h4>
                                        <span>Official Clinic Response</span>
                                    </div>

                                </div>

                                <p>
                                    <?php echo nl2br(
                                        vetReviewEscape($review->response_text)
                                    ); ?>
                                </p>

                                <span class="vet-review-response-date">
                                    Responded on
                                    <?php echo date(
                                        'd M Y',
                                        strtotime($review->responded_at)
                                    ); ?>
                                </span>

                            </div>

                        <?php else: ?>

                            <div class="vet-review-no-response">
                                <p>
                                    <strong>Happy Paws Clinic:</strong>
                                    No official response yet.
                                </p>
                            </div>

                        <?php endif; ?>

                    </article>

                <?php endforeach; ?>

            </div>

        <?php else: ?>

            <div class="vet-reviews-empty-state">

                <div class="vet-reviews-empty-icon">★</div>

                <h3>No Community Reviews Yet</h3>

                <p>
                    Be one of the first pet owners to share
                    your experience with Happy Paws.
                </p>

            </div>

        <?php endif; ?>


        <!-- ==================================================
             SECTION 2: APPOINTMENTS TO REVIEW
        =================================================== -->

        <div class="vet-reviews-section-header vet-reviews-section-spacing">

            <div>
                <h2>Appointments to Review</h2>

                <p>
                    Share your experience about your completed
                    appointments.
                </p>
            </div>

            <span class="vet-reviews-count">
                <?php echo count($pendingReviews); ?>
                Pending
            </span>

        </div>


        <?php if (!empty($pendingReviews)): ?>

            <div class="vet-reviews-pending-grid">

                <?php foreach ($pendingReviews as $appointment): ?>

                    <div class="vet-review-pending-card">

                        <div class="vet-review-card-top">

                            <div class="vet-review-pet-icon">🐾</div>

                            <span class="vet-review-completed-badge">
                                ✓ Completed
                            </span>

                        </div>


                        <div class="vet-review-appointment-details">

                            <h3>
                                <?php echo vetReviewEscape(
                                    $appointment->pet_name
                                ); ?>
                            </h3>

                            <p class="vet-review-service">
                                <?php echo vetReviewEscape(
                                    $appointment->service_name
                                        ?: 'Veterinary Appointment'
                                ); ?>
                            </p>

                            <div class="vet-review-detail-row">
                                <span>Veterinarian</span>
                                <strong>
                                    <?php echo vetReviewEscape(
                                        $appointment->vet_name
                                            ?: 'Veterinarian'
                                    ); ?>
                                </strong>
                            </div>

                            <div class="vet-review-detail-row">
                                <span>Appointment Date</span>
                                <strong>
                                    <?php echo date(
                                        'd M Y',
                                        strtotime($appointment->appointment_date)
                                    ); ?>
                                </strong>
                            </div>

                            <div class="vet-review-detail-row">
                                <span>Appointment Time</span>
                                <strong>
                                    <?php echo date(
                                        'h:i A',
                                        strtotime($appointment->appointment_time)
                                    ); ?>
                                </strong>
                            </div>

                        </div>


                        <!-- Submit Review Form -->
                        <form
                            action="<?php echo URLROOT; ?>/petowner/submitVetReview"
                            method="POST"
                            class="vet-review-form"
                        >

                            <input
                                type="hidden"
                                name="appointment_id"
                                value="<?php echo (int) $appointment->appointment_id; ?>"
                            >

                            <div class="vet-review-form-divider"></div>

                            <h4>How was your experience?</h4>

                            <p class="vet-review-form-description">
                                Your feedback helps us improve our service.
                            </p>


                            <label class="vet-review-input-label">
                                Your Rating
                            </label>

                            <div class="vet-review-star-input">

                                <?php for ($i = 5; $i >= 1; $i--): ?>

                                    <input
                                        type="radio"
                                        id="rating-<?php echo (int) $appointment->appointment_id; ?>-<?php echo $i; ?>"
                                        name="rating"
                                        value="<?php echo $i; ?>"
                                        required
                                    >

                                    <label
                                        for="rating-<?php echo (int) $appointment->appointment_id; ?>-<?php echo $i; ?>"
                                        title="<?php echo $i; ?> stars"
                                    >
                                        ★
                                    </label>

                                <?php endfor; ?>

                            </div>


                            <label
                                class="vet-review-input-label"
                                for="review-text-<?php echo (int) $appointment->appointment_id; ?>"
                            >
                                Write Your Review
                            </label>

                            <textarea
                                id="review-text-<?php echo (int) $appointment->appointment_id; ?>"
                                name="review_text"
                                rows="4"
                                maxlength="5000"
                                placeholder="Tell us about your experience..."
                                required
                            ></textarea>


                            <button
                                type="submit"
                                class="vet-review-submit-button"
                            >
                                Submit Review →
                            </button>

                        </form>

                    </div>

                <?php endforeach; ?>

            </div>

        <?php else: ?>

            <div class="vet-reviews-empty-state">

                <div class="vet-reviews-empty-icon">✓</div>

                <h3>You're All Caught Up!</h3>

                <p>
                    You don't have any completed appointments
                    waiting for a review.
                </p>

            </div>

        <?php endif; ?>


        <!-- ==================================================
             SECTION 3: MY REVIEWS
        =================================================== -->

        <div class="vet-reviews-section-header vet-reviews-section-spacing">

            <div>
                <h2>My Reviews</h2>

                <p>
                    Manage the reviews you've shared with
                    Happy Paws.
                </p>
            </div>

            <span class="vet-reviews-count">
                <?php echo count($myReviews); ?>
                Reviews
            </span>

        </div>


        <?php if (!empty($myReviews)): ?>

            <div class="vet-reviews-list">

                <?php foreach ($myReviews as $review): ?>

                    <article class="vet-review-item">

                        <div class="vet-review-item-header">

                            <div class="vet-review-item-pet">

                                <div class="vet-review-small-pet-icon">
                                    🐾
                                </div>

                                <div>

                                    <h3>
                                        <?php echo vetReviewEscape(
                                            $review->pet_name
                                        ); ?>
                                    </h3>

                                    <p>
                                        <?php echo vetReviewEscape(
                                            $review->service_name
                                                ?: 'Veterinary Appointment'
                                        ); ?>
                                    </p>

                                </div>

                            </div>


                            <div class="vet-review-item-actions">

                                <button
                                    type="button"
                                    class="vet-review-edit-button"
                                    onclick="toggleEditReview(<?php echo (int) $review->review_id; ?>)"
                                >
                                    ✎ Edit
                                </button>

                                <form
                                    action="<?php echo URLROOT; ?>/petowner/deleteVetReview"
                                    method="POST"
                                    onsubmit="return confirm('Are you sure you want to delete this review?');"
                                >

                                    <input
                                        type="hidden"
                                        name="review_id"
                                        value="<?php echo (int) $review->review_id; ?>"
                                    >

                                    <button
                                        type="submit"
                                        class="vet-review-delete-button"
                                    >
                                        Delete
                                    </button>

                                </form>

                            </div>

                        </div>


                        <div class="vet-review-item-details">

                            <span>
                                Veterinarian:
                                <strong>
                                    <?php echo vetReviewEscape(
                                        $review->vet_name ?: 'Veterinarian'
                                    ); ?>
                                </strong>
                            </span>

                            <span>
                                Reviewed:
                                <strong>
                                    <?php echo date(
                                        'd M Y',
                                        strtotime($review->created_at)
                                    ); ?>
                                </strong>
                            </span>

                        </div>


                        <div class="vet-review-displayed-stars">

                            <?php for ($i = 1; $i <= 5; $i++): ?>

                                <span class="<?php echo $i <= (int) $review->rating
                                    ? 'star-filled'
                                    : 'star-empty'; ?>">
                                    ★
                                </span>

                            <?php endfor; ?>

                            <strong>
                                <?php echo (int) $review->rating; ?>/5
                            </strong>

                        </div>


                        <p class="vet-review-item-text">
                            <?php echo nl2br(
                                vetReviewEscape($review->review_text)
                            ); ?>
                        </p>


                        <!-- Edit Review Form -->
                        <div
                            class="vet-review-edit-panel"
                            id="edit-review-<?php echo (int) $review->review_id; ?>"
                            style="display: none;"
                        >

                            <form
                                action="<?php echo URLROOT; ?>/petowner/updateVetReview"
                                method="POST"
                            >

                                <input
                                    type="hidden"
                                    name="review_id"
                                    value="<?php echo (int) $review->review_id; ?>"
                                >

                                <h4>Edit Your Review</h4>

                                <label class="vet-review-input-label">
                                    Update Your Rating
                                </label>

                                <div class="vet-review-star-input">

                                    <?php for ($i = 5; $i >= 1; $i--): ?>

                                        <input
                                            type="radio"
                                            id="edit-rating-<?php echo (int) $review->review_id; ?>-<?php echo $i; ?>"
                                            name="rating"
                                            value="<?php echo $i; ?>"
                                            <?php echo (int) $review->rating === $i
                                                ? 'checked'
                                                : ''; ?>
                                            required
                                        >

                                        <label
                                            for="edit-rating-<?php echo (int) $review->review_id; ?>-<?php echo $i; ?>"
                                        >
                                            ★
                                        </label>

                                    <?php endfor; ?>

                                </div>


                                <label
                                    class="vet-review-input-label"
                                    for="edit-text-<?php echo (int) $review->review_id; ?>"
                                >
                                    Update Your Review
                                </label>

                                <textarea
                                    id="edit-text-<?php echo (int) $review->review_id; ?>"
                                    name="review_text"
                                    rows="4"
                                    maxlength="5000"
                                    required
                                ><?php echo vetReviewEscape(
                                    $review->review_text
                                ); ?></textarea>


                                <div class="vet-review-edit-actions">

                                    <button
                                        type="submit"
                                        class="vet-review-submit-button"
                                    >
                                        Save Changes
                                    </button>

                                    <button
                                        type="button"
                                        class="vet-review-cancel-button"
                                        onclick="toggleEditReview(<?php echo (int) $review->review_id; ?>)"
                                    >
                                        Cancel
                                    </button>

                                </div>

                            </form>

                        </div>


                        <!-- Clinic Response -->
                        <?php if (!empty($review->response_text)): ?>

                            <div class="vet-review-clinic-response">

                                <div class="vet-review-response-heading">

                                    <span class="vet-review-response-icon">
                                        HP
                                    </span>

                                    <div>
                                        <h4>Happy Paws Clinic</h4>
                                        <span>Official Clinic Response</span>
                                    </div>

                                </div>

                                <p>
                                    <?php echo nl2br(
                                        vetReviewEscape($review->response_text)
                                    ); ?>
                                </p>

                                <span class="vet-review-response-date">
                                    Responded on
                                    <?php echo date(
                                        'd M Y',
                                        strtotime($review->responded_at)
                                    ); ?>
                                </span>

                            </div>

                        <?php else: ?>

                            <div class="vet-review-no-response">
                                <p>
                                    Thank you for your feedback.
                                    The clinic has not responded yet.
                                </p>
                            </div>

                        <?php endif; ?>

                    </article>

                <?php endforeach; ?>

            </div>

        <?php else: ?>

            <div class="vet-reviews-empty-state">

                <div class="vet-reviews-empty-icon">★</div>

                <h3>No Reviews Submitted Yet</h3>

                <p>
                    Reviews you submit will appear here.
                    Complete an appointment to share your first review.
                </p>

            </div>

        <?php endif; ?>

    </section>

</main>



<script src="<?php echo URLROOT; ?>/js/petowner.js"></script>

<script src="<?php echo URLROOT; ?>/js/vet-reviews.js"></script>

</body>
</html>
