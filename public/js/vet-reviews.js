
document.addEventListener('DOMContentLoaded', function () {

    /*
    |--------------------------------------------------------------------------
    | Toggle Edit Review Form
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
    | Confirm Review Deletion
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
    | Review Form Validation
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
    | Star Rating Interaction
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

});
