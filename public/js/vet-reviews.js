
document.addEventListener('DOMContentLoaded', function () {

    console.log("Happy Paws Reviews & Ratings loaded.");

    /*
    |--------------------------------------------------------------------------
    | PET OWNER - TOGGLE EDIT REVIEW FORM
    |--------------------------------------------------------------------------
    */

    window.toggleEditReview = function (reviewId) {

        const editPanel = document.getElementById(
            'edit-review-' + reviewId
        );

        if (!editPanel) {
            return;
        }

        const isHidden = getComputedStyle(editPanel).display === 'none';

        editPanel.style.display = isHidden ? 'block' : 'none';
    };


    /*
    |--------------------------------------------------------------------------
    | PET OWNER - CONFIRM REVIEW DELETION
    |--------------------------------------------------------------------------
    */

    const deleteForms = document.querySelectorAll(
        '.vet-review-item-actions form'
    );

    deleteForms.forEach(function (form) {

        form.addEventListener('submit', function (event) {

            const confirmed = confirm(
                'Are you sure you want to delete this review?'
            );

            if (!confirmed) {
                event.preventDefault();
            }

        });

    });


    /*
    |--------------------------------------------------------------------------
    | PET OWNER - REVIEW FORM VALIDATION
    |--------------------------------------------------------------------------
    */

    const reviewForms = document.querySelectorAll(
        '.vet-review-form, .vet-review-edit-panel form'
    );

    reviewForms.forEach(function (form) {

        form.addEventListener('submit', function (event) {

            const rating = form.querySelector(
                'input[name="rating"]:checked'
            );

            const reviewText = form.querySelector(
                'textarea[name="review_text"]'
            );

            if (!rating) {
                event.preventDefault();

                alert('Please select a star rating.');
                return;
            }

            if (!reviewText || reviewText.value.trim() === '') {
                event.preventDefault();

                alert('Please write your review before submitting.');
                return;
            }

            if (reviewText.value.trim().length > 5000) {
                event.preventDefault();

                alert('Your review cannot exceed 5000 characters.');
            }

        });

    });


    /*
    |--------------------------------------------------------------------------
    | PET OWNER - STAR RATING INTERACTION
    |--------------------------------------------------------------------------
    */

    const starInputs = document.querySelectorAll(
        '.vet-review-star-input input'
    );

    starInputs.forEach(function (input) {

        input.addEventListener('change', function () {

            const starContainer = input.closest(
                '.vet-review-star-input'
            );

            if (!starContainer) {
                return;
            }

            starContainer.classList.add('rating-selected');

        });

    });


    /*
    |--------------------------------------------------------------------------
    | VETERINARIAN - ELEMENTS
    |--------------------------------------------------------------------------
    */

    const filterButtons =
        document.querySelectorAll('.review-filter');

    const reviewItems =
        document.querySelectorAll('.review-item');

    const searchInput =
        document.getElementById('review-search');

    const sortSelect =
        document.getElementById('review-sort');

    const noReviewsMessage =
        document.getElementById('no-reviews-message');


    /*
    |--------------------------------------------------------------------------
    | VETERINARIAN - FILTER REVIEWS
    |--------------------------------------------------------------------------
    */

    filterButtons.forEach(function (button) {

        button.addEventListener('click', function () {

            filterButtons.forEach(function (item) {
                item.classList.remove('active');
            });

            this.classList.add('active');

            const filter = this.dataset.filter;

            applyFilters(filter);

        });

    });


    /*
    |--------------------------------------------------------------------------
    | VETERINARIAN - SEARCH REVIEWS
    |--------------------------------------------------------------------------
    */

    if (searchInput) {

        searchInput.addEventListener('input', function () {

            const activeFilter = document.querySelector(
                '.review-filter.active'
            );

            const filter = activeFilter
                ? activeFilter.dataset.filter
                : 'all';

            applyFilters(filter);

        });

    }


    /*
    |--------------------------------------------------------------------------
    | VETERINARIAN - FILTER FUNCTION
    |--------------------------------------------------------------------------
    */

    function applyFilters(filter) {

        const searchText = searchInput
            ? searchInput.value.toLowerCase().trim()
            : '';

        let visibleCount = 0;

        reviewItems.forEach(function (review) {

            const rating = review.dataset.rating;

            const hasComment =
                review.dataset.comment === 'true';

            const reviewText =
                review.textContent.toLowerCase();

            let matchesFilter = true;

            // Rating filters

            if (
                filter === '5' ||
                filter === '4' ||
                filter === '3'
            ) {

                matchesFilter = rating === filter;

            }

            // Comments filter

            if (filter === 'comments') {

                matchesFilter = hasComment;

            }

            // Search

            const matchesSearch =
                searchText === '' ||
                reviewText.includes(searchText);

            if (matchesFilter && matchesSearch) {

                review.style.display = 'grid';

                visibleCount++;

            } else {

                review.style.display = 'none';

            }

        });

        if (noReviewsMessage) {

            noReviewsMessage.hidden = visibleCount !== 0;

        }

    }


    /*
    |--------------------------------------------------------------------------
    | VETERINARIAN - SORT REVIEWS
    |--------------------------------------------------------------------------
    */

    if (sortSelect) {

        sortSelect.addEventListener('change', function () {

            const reviewsContainer = document.querySelector(
                '.recent-feedback-card'
            );

            if (!reviewsContainer) {
                return;
            }

            const reviews = Array.from(
                reviewsContainer.querySelectorAll('.review-item')
            );

            const sortType = this.value;

            reviews.sort(function (a, b) {

                if (sortType === 'newest') {

                    return new Date(b.dataset.date) -
                        new Date(a.dataset.date);

                }

                if (sortType === 'oldest') {

                    return new Date(a.dataset.date) -
                        new Date(b.dataset.date);

                }

                if (sortType === 'highest') {

                    return Number(b.dataset.rating) -
                        Number(a.dataset.rating);

                }

                if (sortType === 'lowest') {

                    return Number(a.dataset.rating) -
                        Number(b.dataset.rating);

                }

                return 0;

            });

            const noResults = document.getElementById(
                'no-reviews-message'
            );

            reviews.forEach(function (review) {

                if (
                    noResults &&
                    noResults.parentNode === reviewsContainer
                ) {

                    reviewsContainer.insertBefore(
                        review,
                        noResults
                    );

                } else {

                    reviewsContainer.appendChild(review);

                }

            });

        });

    }


    /*
    |--------------------------------------------------------------------------
    | VETERINARIAN - REPLY BUTTON
    |--------------------------------------------------------------------------
    */

    const replyButtons = document.querySelectorAll(
        '.reply-button'
    );

    replyButtons.forEach(function (button) {

        button.addEventListener('click', function () {

            const review = this.closest('.review-item');

            if (!review) {
                return;
            }

            const replyArea = review.querySelector('.reply-area');

            if (!replyArea) {
                return;
            }

            // Close other reply areas

            document.querySelectorAll('.reply-area')
                .forEach(function (area) {

                    if (area !== replyArea) {
                        area.hidden = true;
                    }

                });

            // Toggle current reply area

            replyArea.hidden = !replyArea.hidden;

            if (!replyArea.hidden) {

                const input = replyArea.querySelector('.reply-input');

                if (input) {
                    input.focus();
                }

            }

        });

    });


    /*
    |--------------------------------------------------------------------------
    | VETERINARIAN - CANCEL REPLY
    |--------------------------------------------------------------------------
    */

    const cancelButtons = document.querySelectorAll(
        '.cancel-reply-button'
    );

    cancelButtons.forEach(function (button) {

        button.addEventListener('click', function () {

            const replyArea = this.closest('.reply-area');

            if (!replyArea) {
                return;
            }

            const input = replyArea.querySelector('.reply-input');

            if (input) {
                input.value = '';
            }

            replyArea.hidden = true;

        });

    });


    /*
    |--------------------------------------------------------------------------
    | VETERINARIAN - SEND REPLY
    |--------------------------------------------------------------------------
    */

    const sendReplyButtons = document.querySelectorAll(
        '.send-reply-button'
    );

    sendReplyButtons.forEach(function (button) {

        button.addEventListener('click', function () {

            const replyArea = this.closest('.reply-area');

            if (!replyArea) {
                return;
            }

            const input = replyArea.querySelector('.reply-input');

            if (!input) {
                return;
            }

            const reply = input.value.trim();

            if (reply === '') {

                alert('Please enter a reply before sending.');

                input.focus();

                return;
            }

            /*
             * Database integration is not included in the
             * original veterinarian-side implementation.
             * This displays the reply in the UI only.
             */

            const existingReply = document.createElement('div');

            existingReply.className = 'submitted-reply';

            existingReply.innerHTML =
                '<strong>Your reply:</strong> ' +
                escapeHtml(reply);

            replyArea.parentNode.insertBefore(
                existingReply,
                replyArea
            );

            input.value = '';

            replyArea.hidden = true;

            button.textContent = 'Reply Sent';

            setTimeout(function () {

                button.textContent = 'Send Reply';

            }, 1500);

        });

    });


    /*
    |--------------------------------------------------------------------------
    | VETERINARIAN - VIEW APPOINTMENT
    |--------------------------------------------------------------------------
    */

    const appointmentButtons = document.querySelectorAll(
        '.appointment-button'
    );

    appointmentButtons.forEach(function (button) {

        button.addEventListener('click', function () {

            window.location.href =
                'index.php?url=vet/schedule';

        });

    });


    /*
    |--------------------------------------------------------------------------
    | VETERINARIAN - NOTIFICATION BUTTON
    |--------------------------------------------------------------------------
    */

    const notificationButton = document.getElementById(
        'notification-button'
    );

    if (notificationButton) {

        notificationButton.addEventListener('click', function () {

            window.location.href =
                'index.php?url=vet/notifications';

        });

    }


    /*
    |--------------------------------------------------------------------------
    | VETERINARIAN - SETTINGS BUTTON
    |--------------------------------------------------------------------------
    */

    const settingsButton = document.getElementById(
        'settings-button'
    );

    if (settingsButton) {

        settingsButton.addEventListener('click', function () {

            window.location.href =
                'index.php?url=vet/profile';

        });

    }


    /*
    |--------------------------------------------------------------------------
    | HTML ESCAPE
    |--------------------------------------------------------------------------
    */

    function escapeHtml(text) {

        const div = document.createElement('div');

        div.textContent = text;

        return div.innerHTML;

    }


    /*
    |--------------------------------------------------------------------------
    | INITIAL FILTER
    |--------------------------------------------------------------------------
    */

    applyFilters('all');

});
