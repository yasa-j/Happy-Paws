
<?php

class VetReview
{
    private $db;

    public function __construct()
    {
        $this->db = new Database();
    }


    /*
    |--------------------------------------------------------------------------
    | Get All Community Reviews
    |--------------------------------------------------------------------------
    |
    | Retrieves reviews submitted by all pet owners.
    | Owner names are displayed as First name + Last initial.
    |
    */

    public function getAllReviews()
    {
        $this->db->query(
            "SELECT
                vr.review_id,
                vr.appointment_id,
                vr.rating,
                vr.review_text,
                vr.created_at,
                vr.updated_at,

                a.appointment_date,
                a.appointment_time,

                p.name AS pet_name,

                CONCAT(vet.first_name, ' ', vet.last_name)
                    AS vet_name,

                CONCAT(owner.first_name, ' ',
                    LEFT(owner.last_name, 1), '.')
                    AS owner_display_name,

                s.name AS service_name,

                vrr.response_text,
                vrr.responded_at

            FROM vet_reviews vr

            INNER JOIN appointments a
                ON vr.appointment_id = a.appointment_id

            INNER JOIN users owner
                ON a.user_id = owner.user_id

            INNER JOIN pets p
                ON a.pet_id = p.pet_id

            LEFT JOIN users vet
                ON a.vet_id = vet.user_id

            LEFT JOIN services s
                ON a.service_id = s.service_id

            LEFT JOIN vet_review_responses vrr
                ON vr.review_id = vrr.review_id

            ORDER BY vr.created_at DESC"
        );

        return $this->db->resultSet();
    }


    /*
    |--------------------------------------------------------------------------
    | Get Reviews Written By A Specific Pet Owner
    |--------------------------------------------------------------------------
    */

    public function getOwnerReviews($userId)
    {
        $this->db->query(
            "SELECT
                vr.review_id,
                vr.appointment_id,
                vr.rating,
                vr.review_text,
                vr.created_at,
                vr.updated_at,

                a.appointment_date,
                a.appointment_time,

                p.name AS pet_name,

                CONCAT(vet.first_name, ' ', vet.last_name)
                    AS vet_name,

                s.name AS service_name,

                vrr.response_text,
                vrr.responded_at

            FROM vet_reviews vr

            INNER JOIN appointments a
                ON vr.appointment_id = a.appointment_id

            INNER JOIN pets p
                ON a.pet_id = p.pet_id

            LEFT JOIN users vet
                ON a.vet_id = vet.user_id

            LEFT JOIN services s
                ON a.service_id = s.service_id

            LEFT JOIN vet_review_responses vrr
                ON vr.review_id = vrr.review_id

            WHERE a.user_id = :user_id

            ORDER BY vr.created_at DESC"
        );

        $this->db->bind(':user_id', $userId);

        return $this->db->resultSet();
    }


    /*
    |--------------------------------------------------------------------------
    | Get Completed Appointments Without Reviews
    |--------------------------------------------------------------------------
    */

    public function getCompletedAppointmentsWithoutReviews($userId)
    {
        $this->db->query(
            "SELECT
                a.appointment_id,
                a.pet_id,
                a.vet_id,
                a.service_id,
                a.appointment_date,
                a.appointment_time,
                a.status,

                p.name AS pet_name,

                CONCAT(vet.first_name, ' ', vet.last_name)
                    AS vet_name,

                s.name AS service_name,
                s.description AS service_description,
                s.duration_minutes

            FROM appointments a

            INNER JOIN pets p
                ON a.pet_id = p.pet_id

            LEFT JOIN users vet
                ON a.vet_id = vet.user_id

            LEFT JOIN services s
                ON a.service_id = s.service_id

            LEFT JOIN vet_reviews vr
                ON a.appointment_id = vr.appointment_id

            WHERE a.user_id = :user_id

            AND a.status = 'Completed'

            AND vr.review_id IS NULL

            ORDER BY
                a.appointment_date DESC,
                a.appointment_time DESC"
        );

        $this->db->bind(':user_id', $userId);

        return $this->db->resultSet();
    }


    /*
    |--------------------------------------------------------------------------
    | Get One Review Belonging To A Specific Owner
    |--------------------------------------------------------------------------
    */

    public function getReviewById($reviewId, $userId)
    {
        $this->db->query(
            "SELECT
                vr.*,
                a.user_id

            FROM vet_reviews vr

            INNER JOIN appointments a
                ON vr.appointment_id = a.appointment_id

            WHERE vr.review_id = :review_id

            AND a.user_id = :user_id

            LIMIT 1"
        );

        $this->db->bind(':review_id', $reviewId);
        $this->db->bind(':user_id', $userId);

        return $this->db->single();
    }


    /*
    |--------------------------------------------------------------------------
    | Create A New Review
    |--------------------------------------------------------------------------
    */

    public function createReview(
        $appointmentId,
        $userId,
        $rating,
        $reviewText
    ) {
        $this->db->query(
            "INSERT INTO vet_reviews
            (
                appointment_id,
                rating,
                review_text
            )

            SELECT
                a.appointment_id,
                :rating,
                :review_text

            FROM appointments a

            WHERE a.appointment_id = :appointment_id

            AND a.user_id = :user_id

            AND a.status = 'Completed'

            AND NOT EXISTS (
                SELECT 1
                FROM vet_reviews existing_review
                WHERE existing_review.appointment_id =
                    a.appointment_id
            )"
        );

        $this->db->bind(':rating', $rating);
        $this->db->bind(':review_text', $reviewText);
        $this->db->bind(':appointment_id', $appointmentId);
        $this->db->bind(':user_id', $userId);

        if ($this->db->execute()) {
            return $this->db->rowCount() > 0;
        }

        return false;
    }


    /*
    |--------------------------------------------------------------------------
    | Update An Existing Review
    |--------------------------------------------------------------------------
    */

    public function updateReview(
        $reviewId,
        $userId,
        $rating,
        $reviewText
    ) {
        $this->db->query(
            "UPDATE vet_reviews vr

            INNER JOIN appointments a
                ON vr.appointment_id = a.appointment_id

            SET
                vr.rating = :rating,
                vr.review_text = :review_text

            WHERE vr.review_id = :review_id

            AND a.user_id = :user_id"
        );

        $this->db->bind(':rating', $rating);
        $this->db->bind(':review_text', $reviewText);
        $this->db->bind(':review_id', $reviewId);
        $this->db->bind(':user_id', $userId);

        return $this->db->execute();
    }


    /*
    |--------------------------------------------------------------------------
    | Delete An Existing Review
    |--------------------------------------------------------------------------
    */

    public function deleteReview($reviewId, $userId)
    {
        $this->db->query(
            "DELETE vr

            FROM vet_reviews vr

            INNER JOIN appointments a
                ON vr.appointment_id = a.appointment_id

            WHERE vr.review_id = :review_id

            AND a.user_id = :user_id"
        );

        $this->db->bind(':review_id', $reviewId);
        $this->db->bind(':user_id', $userId);

        return $this->db->execute();
    }
}
