<?php

class Appointment
{
    private $db;

    public function __construct()
    {
        // Create the database connection
        // Kept exactly as in the member's code
        $this->db = Database::getInstance();
    }


    /*
    |--------------------------------------------------------------------------
    | CREATE NEW APPOINTMENT
    |--------------------------------------------------------------------------
    | Creates a new appointment for a pet owner.
    */

    public function createAppointment($data)
    {
        $this->db->query(
            "INSERT INTO appointments
            (
                user_id,
                pet_id,
                vet_id,
                service_id,
                appointment_date,
                appointment_time,
                status,
                reason
            )
            VALUES
            (
                :user_id,
                :pet_id,
                :vet_id,
                :service_id,
                :appointment_date,
                :appointment_time,
                :status,
                :reason
            )"
        );

        // Bind appointment information
        $this->db->bind(':user_id', $data['user_id']);
        $this->db->bind(':pet_id', $data['pet_id']);
        $this->db->bind(':vet_id', $data['vet_id']);
        $this->db->bind(':service_id', $data['service_id']);
        $this->db->bind(':appointment_date', $data['appointment_date']);
        $this->db->bind(':appointment_time', $data['appointment_time']);

        // New appointments remain pending until the booking fee is paid
        $this->db->bind(':status', 'Pending');

        $this->db->bind(':reason', $data['reason']);

        // Execute the INSERT query
        if ($this->db->execute()) {
            return $this->db->lastInsertId();
        }

        return false;
    }


    /*
    |--------------------------------------------------------------------------
    | CHECK WHETHER APPOINTMENT EXISTS
    |--------------------------------------------------------------------------
    | Checks whether a veterinarian already has an appointment
    | at the selected date and time.
    */

    public function appointmentExists($vetId, $date, $time)
    {
        $this->db->query(
            "SELECT appointment_id
             FROM appointments
             WHERE vet_id = :vet_id
             AND appointment_date = :appointment_date
             AND appointment_time = :appointment_time
             AND status NOT IN ('Cancelled', 'Expired')
             LIMIT 1"
        );

        $this->db->bind(':vet_id', $vetId);
        $this->db->bind(':appointment_date', $date);
        $this->db->bind(':appointment_time', $time);

        return $this->db->single();
    }


    /*
    |--------------------------------------------------------------------------
    | CHECK APPOINTMENT SLOT WHEN RESCHEDULING
    |--------------------------------------------------------------------------
    | Checks whether another appointment already uses the selected
    | veterinarian, date and time.
    |
    | The current appointment itself is excluded using appointment_id.
    */

    public function appointmentSlotExists(
        $vetId,
        $date,
        $time,
        $appointmentId
    ) {
        $this->db->query(
            "SELECT appointment_id
            FROM appointments
            WHERE vet_id = :vet_id
            AND appointment_date = :appointment_date
            AND appointment_time = :appointment_time
            AND appointment_id != :appointment_id
            AND status NOT IN ('Cancelled', 'Expired')
            LIMIT 1"
        );

        $this->db->bind(':vet_id', $vetId);
        $this->db->bind(':appointment_date', $date);
        $this->db->bind(':appointment_time', $time);
        $this->db->bind(':appointment_id', $appointmentId);

        return $this->db->single();
    }


    /*
    |--------------------------------------------------------------------------
    | GET BOOKED TIMES FOR A VET
    |--------------------------------------------------------------------------
    | Returns all booked appointment times for a veterinarian
    | on a particular date.
    */

    public function getBookedTimesForVetDate(
        $vetId,
        $date,
        $appointmentId = null
    ) {
        $sql = "
            SELECT appointment_time
            FROM appointments
            WHERE vet_id = :vet_id
            AND appointment_date = :appointment_date
            AND status NOT IN ('Cancelled', 'Expired')
        ";

        // When rescheduling, exclude the current appointment
        if ($appointmentId !== null) {
            $sql .= "
                AND appointment_id != :appointment_id
            ";
        }

        $sql .= "
            ORDER BY appointment_time ASC
        ";

        $this->db->query($sql);

        $this->db->bind(':vet_id', $vetId);
        $this->db->bind(':appointment_date', $date);

        if ($appointmentId !== null) {
            $this->db->bind(':appointment_id', $appointmentId);
        }

        return $this->db->resultSet();
    }


    /*
    |--------------------------------------------------------------------------
    | GET UPCOMING APPOINTMENTS FOR PET OWNER
    |--------------------------------------------------------------------------
    | Gets future appointments belonging to a particular pet owner.
    |
    | This is the MEMBER'S method.
    */

    public function getUpcomingAppointments($userId)
    {
        $this->db->query(
            "SELECT
                a.appointment_id,
                a.user_id,
                a.pet_id,
                a.vet_id,
                a.service_id,
                a.appointment_date,
                a.appointment_time,
                a.status,
                a.reason,
                p.name AS pet_name,
                p.species,
                p.breed,
                p.date_of_birth,
                CONCAT(u.first_name, ' ', u.last_name) AS vet_name,
                s.name AS service_name,
                s.description AS service_description,
                s.duration_minutes
            FROM appointments a
            LEFT JOIN pets p ON a.pet_id = p.pet_id
            LEFT JOIN users u ON a.vet_id = u.user_id
            LEFT JOIN services s ON a.service_id = s.service_id
            WHERE a.user_id = :user_id
            AND a.status NOT IN ('Cancelled', 'Expired')
            AND (
                a.appointment_date > CURDATE()
                OR (
                    a.appointment_date = CURDATE()
                    AND a.appointment_time >= CURTIME()
                )
            )
            ORDER BY a.appointment_date ASC, a.appointment_time ASC"
        );

        $this->db->bind(':user_id', $userId);

        return $this->db->resultSet();
    }


    /*
    |--------------------------------------------------------------------------
    | GET APPOINTMENT BY ID
    |--------------------------------------------------------------------------
    | Gets one appointment belonging to a specific pet owner.
    */

    public function getAppointmentById($appointmentId, $userId)
    {
        $this->db->query(
            "SELECT *
            FROM appointments
            WHERE appointment_id = :appointment_id
            AND user_id = :user_id
            LIMIT 1"
        );

        $this->db->bind(':appointment_id', $appointmentId);
        $this->db->bind(':user_id', $userId);

        return $this->db->single();
    }


    /*
    |--------------------------------------------------------------------------
    | CANCEL APPOINTMENT
    |--------------------------------------------------------------------------
    | Changes the appointment status to Cancelled.
    | The appointment is not deleted from the database.
    */

    public function cancelAppointment($appointmentId, $userId)
    {
        $this->db->query(
            "UPDATE appointments
            SET status = 'Cancelled'
            WHERE appointment_id = :appointment_id
            AND user_id = :user_id
            AND status != 'Cancelled'"
        );

        $this->db->bind(':appointment_id', $appointmentId);
        $this->db->bind(':user_id', $userId);

        return $this->db->execute();
    }


    /*
    |--------------------------------------------------------------------------
    | RESCHEDULE APPOINTMENT
    |--------------------------------------------------------------------------
    | Updates the date and time of an existing appointment.
    */

    public function rescheduleAppointment(
        $appointmentId,
        $userId,
        $newDate,
        $newTime
    ) {
        $this->db->query(
            "UPDATE appointments
            SET
                appointment_date = :appointment_date,
                appointment_time = :appointment_time
            WHERE appointment_id = :appointment_id
            AND user_id = :user_id
            AND status != 'Cancelled'"
        );

        $this->db->bind(':appointment_date', $newDate);
        $this->db->bind(':appointment_time', $newTime);
        $this->db->bind(':appointment_id', $appointmentId);
        $this->db->bind(':user_id', $userId);

        return $this->db->execute();
    }


    /*
    |--------------------------------------------------------------------------
    | VETERINARIAN - GET TODAY'S APPOINTMENTS
    |--------------------------------------------------------------------------
    | Gets all appointments scheduled for today for the logged-in
    | veterinarian.
    |
    | This method was added for the Veterinarian side.
    */

    public function getTodayAppointments($vetId)
    {
        $this->db->query(
            "SELECT
                a.appointment_id,
                a.user_id,
                a.pet_id,
                a.vet_id,
                a.service_id,
                a.appointment_date,
                a.appointment_time,
                a.status,
                a.reason,
                a.notes,

                p.name AS pet_name,
                p.species,
                p.breed,

                u.first_name AS owner_first_name,
                u.last_name AS owner_last_name,

                s.name AS service_name

            FROM appointments a

            INNER JOIN pets p
                ON a.pet_id = p.pet_id

            INNER JOIN users u
                ON a.user_id = u.user_id

            LEFT JOIN services s
                ON a.service_id = s.service_id

            WHERE a.vet_id = :vet_id
              AND a.appointment_date = CURDATE()
              AND a.status NOT IN ('Cancelled', 'Expired')

            ORDER BY a.appointment_time ASC"
        );

        $this->db->bind(':vet_id', $vetId);

        return $this->db->resultSet();
    }


    /*
    |--------------------------------------------------------------------------
    | VETERINARIAN - GET UPCOMING APPOINTMENTS
    |--------------------------------------------------------------------------
    | Gets future appointments for the logged-in veterinarian.
    |
    | IMPORTANT:
    | This method is called getUpcomingAppointmentsForVet()
    | because the member already has a method called
    | getUpcomingAppointments().
    */

    public function getUpcomingAppointmentsForVet($vetId)
    {
        $this->db->query(
            "SELECT
                a.appointment_id,
                a.user_id,
                a.pet_id,
                a.vet_id,
                a.service_id,
                a.appointment_date,
                a.appointment_time,
                a.status,
                a.reason,

                p.name AS pet_name,
                p.species,
                p.breed,

                u.first_name AS owner_first_name,
                u.last_name AS owner_last_name,

                s.name AS service_name

            FROM appointments a

            INNER JOIN pets p
                ON a.pet_id = p.pet_id

            INNER JOIN users u
                ON a.user_id = u.user_id

            LEFT JOIN services s
                ON a.service_id = s.service_id

            WHERE a.vet_id = :vet_id
              AND a.appointment_date > CURDATE()
              AND a.status NOT IN ('Cancelled', 'Expired')

            ORDER BY a.appointment_date ASC,
                     a.appointment_time ASC"
        );

        $this->db->bind(':vet_id', $vetId);

        return $this->db->resultSet();
    }

    /*
    |--------------------------------------------------------------------------
    | VETERINARIAN - GET ALL APPOINTMENTS FOR SCHEDULE PAGE
    |--------------------------------------------------------------------------
    | Returns every non-cancelled appointment that belongs to the
    | logged-in veterinarian (all dates), so the calendar can show
    | dots and the selected day's list.
    */

    public function getAppointmentsForVetSchedule($vetId)
    {
        $this->db->query(
            "SELECT
                a.appointment_id,
                a.appointment_date,
                a.appointment_time,
                a.status,
                a.reason,

                p.name AS pet_name,

                u.first_name AS owner_first_name,
                u.last_name AS owner_last_name,

                s.name AS service_name,
                s.duration_minutes

            FROM appointments a

            INNER JOIN pets p
                ON a.pet_id = p.pet_id

            INNER JOIN users u
                ON a.user_id = u.user_id

            LEFT JOIN services s
                ON a.service_id = s.service_id

            WHERE a.vet_id = :vet_id
              AND a.status NOT IN ('Cancelled', 'Expired')

            ORDER BY a.appointment_date ASC,
                     a.appointment_time ASC"
        );

        $this->db->bind(':vet_id', $vetId);

        return $this->db->resultSet();
    }

    /*
|--------------------------------------------------------------------------
| RECEPTIONIST DASHBOARD - TODAY'S APPOINTMENTS COUNT
|--------------------------------------------------------------------------
*/

public function getTodayAppointmentCount()
{
    $this->db->query(
        "SELECT COUNT(*) AS total
         FROM appointments
         WHERE appointment_date = CURDATE()
         AND status NOT IN ('Cancelled', 'Expired')"
    );

    $result = $this->db->single();

    return (int) $result->total;
}


/*
|--------------------------------------------------------------------------
| RECEPTIONIST DASHBOARD - WEEKLY APPOINTMENTS
|--------------------------------------------------------------------------
*/

public function getWeeklyAppointmentCounts()
{
    $this->db->query(
        "SELECT
            DAYOFWEEK(appointment_date) AS day_number,
            COUNT(*) AS total
         FROM appointments
         WHERE YEARWEEK(appointment_date, 1) = YEARWEEK(CURDATE(), 1)
         AND status NOT IN ('Cancelled', 'Expired')
         GROUP BY DAYOFWEEK(appointment_date)"
    );

    $results = $this->db->resultSet();

    $weeklyCounts = [
        2 => 0, // Monday
        3 => 0, // Tuesday
        4 => 0, // Wednesday
        5 => 0, // Thursday
        6 => 0, // Friday
        7 => 0, // Saturday
        1 => 0  // Sunday
    ];

    foreach ($results as $row) {
        $weeklyCounts[$row->day_number] = (int) $row->total;
    }

    return array_values($weeklyCounts);
}


/*
|--------------------------------------------------------------------------
| RECEPTIONIST DASHBOARD - APPOINTMENT STATUS
|--------------------------------------------------------------------------
*/

public function getAppointmentStatusCounts()
{
    $this->db->query(
        "SELECT status, COUNT(*) AS total
         FROM appointments
         WHERE status != 'Cancelled'
         GROUP BY status"
    );

    $results = $this->db->resultSet();

    $counts = [
        'Confirmed' => 0,
        'Pending' => 0,
        'Completed' => 0
    ];

    foreach ($results as $row) {
        $counts[$row->status] = (int) $row->total;
    }

    return $counts;
}


/*
|--------------------------------------------------------------------------
| RECEPTIONIST DASHBOARD - RECENT APPOINTMENTS
|--------------------------------------------------------------------------
*/

public function getRecentAppointments()
{
    $this->db->query(
        "SELECT
            a.appointment_id,
            a.appointment_time,
            a.appointment_date,
            a.status,
            p.name AS pet_name,
            p.species,
            CONCAT(u.first_name, ' ', u.last_name) AS owner_name,
            s.name AS service_name

         FROM appointments a

         INNER JOIN pets p
            ON a.pet_id = p.pet_id

         INNER JOIN users u
            ON a.user_id = u.user_id

         LEFT JOIN services s
            ON a.service_id = s.service_id

         ORDER BY a.appointment_date DESC,
                  a.appointment_time DESC

         LIMIT 5"
    );

    return $this->db->resultSet();
}

    // =========================================
    // VETERINARIAN DASHBOARD
    // =========================================

    public function getDashboardStats($vetId)
    {
        $this->db->query("
            SELECT
                COUNT(*) AS total_today,

                SUM(
                    CASE
                        WHEN status = 'Completed' THEN 1
                        ELSE 0
                    END
                ) AS completed_today,

                SUM(
                    CASE
                        WHEN status = 'Pending' THEN 1
                        ELSE 0
                    END
                ) AS pending_today

            FROM appointments

            WHERE vet_id = :vet_id
              AND appointment_date = CURDATE()
              AND status NOT IN ('Cancelled', 'Expired')
        ");

        $this->db->bind(':vet_id', $vetId);

        return $this->db->single();
    }


    // Get today's appointments for dashboard

    public function getDashboardTodayAppointments($vetId)
    {
        $this->db->query("
            SELECT
                a.appointment_id,
                a.appointment_date,
                a.appointment_time,
                a.status,
                a.reason,

                p.name AS pet_name,
                p.species,
                p.breed,

                u.first_name AS owner_first_name,
                u.last_name AS owner_last_name,

                s.name AS service_name

            FROM appointments a

            INNER JOIN pets p
                ON a.pet_id = p.pet_id

            INNER JOIN users u
                ON a.user_id = u.user_id

            LEFT JOIN services s
                ON a.service_id = s.service_id

            WHERE a.vet_id = :vet_id
              AND a.appointment_date = CURDATE()
              AND a.status NOT IN ('Cancelled', 'Expired')

            ORDER BY a.appointment_time ASC
        ");

        $this->db->bind(':vet_id', $vetId);

        return $this->db->resultSet();
    }


    // Get next two upcoming appointments

    public function getDashboardUpNext($vetId)
    {
        $this->db->query("
            SELECT
                a.appointment_id,
                a.appointment_date,
                a.appointment_time,
                a.status,
                a.reason,

                p.name AS pet_name,
                p.species,
                p.breed,

                s.name AS service_name

            FROM appointments a

            INNER JOIN pets p
                ON a.pet_id = p.pet_id

            LEFT JOIN services s
                ON a.service_id = s.service_id

            WHERE a.vet_id = :vet_id
              AND a.status NOT IN ('Cancelled', 'Expired')

              AND (
                    a.appointment_date > CURDATE()

                    OR (
                        a.appointment_date = CURDATE()
                        AND a.appointment_time > CURTIME()
                    )
              )

            ORDER BY
                a.appointment_date ASC,
                a.appointment_time ASC

            LIMIT 2
        ");

        $this->db->bind(':vet_id', $vetId);

        return $this->db->resultSet();
    }


    // Get logged-in veterinarian's name

    public function getDashboardVetName($vetId)
    {
        $this->db->query("
            SELECT
                first_name,
                last_name

            FROM users

            WHERE user_id = :vet_id
            LIMIT 1
        ");

        $this->db->bind(':vet_id', $vetId);

        return $this->db->single();
    }


    // Get average rating for the veterinarian

    public function getDashboardAverageRating($vetId)
    {
        $this->db->query("
            SELECT
                AVG(vr.rating) AS average_rating,
                COUNT(vr.review_id) AS total_reviews

            FROM vet_reviews vr

            INNER JOIN appointments a
                ON vr.appointment_id = a.appointment_id

            WHERE a.vet_id = :vet_id
        ");

        $this->db->bind(':vet_id', $vetId);

        return $this->db->single();
    }
    // Get the number of reviews for each star rating

public function getDashboardRatingCounts($vetId)
{
    $this->db->query("
        SELECT

            SUM(
                CASE
                    WHEN vr.rating = 5 THEN 1
                    ELSE 0
                END
            ) AS five_stars,

            SUM(
                CASE
                    WHEN vr.rating = 4 THEN 1
                    ELSE 0
                END
            ) AS four_stars,

            SUM(
                CASE
                    WHEN vr.rating = 3 THEN 1
                    ELSE 0
                END
            ) AS three_stars,

            SUM(
                CASE
                    WHEN vr.rating = 2 THEN 1
                    ELSE 0
                END
            ) AS two_stars,

            SUM(
                CASE
                    WHEN vr.rating = 1 THEN 1
                    ELSE 0
                END
            ) AS one_star

        FROM vet_reviews vr

        INNER JOIN appointments a
            ON vr.appointment_id = a.appointment_id

        WHERE a.vet_id = :vet_id
    ");

    $this->db->bind(':vet_id', $vetId);

    $result = $this->db->single();

    return [

        5 => (int)($result->five_stars ?? 0),

        4 => (int)($result->four_stars ?? 0),

        3 => (int)($result->three_stars ?? 0),

        2 => (int)($result->two_stars ?? 0),

        1 => (int)($result->one_star ?? 0)

    ];
}
// Get weekly appointment counts for the logged-in veterinarian

public function getDashboardWeeklyCounts($vetId)
{
    $this->db->query("
        SELECT
            WEEKDAY(appointment_date) AS day_number,
            COUNT(*) AS total

        FROM appointments

        WHERE vet_id = :vet_id

        AND YEARWEEK(appointment_date, 1) =
            YEARWEEK(CURDATE(), 1)

        AND status NOT IN ('Cancelled', 'Expired')

        GROUP BY WEEKDAY(appointment_date)

        ORDER BY day_number
    ");

    $this->db->bind(':vet_id', $vetId);

    return $this->db->resultSet();
}

    // =====================================================
    // Additional methods from the second Appointment file
    // =====================================================

    public function getNextAppointmentForPet($petId, $userId)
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
                a.reason,

                p.name AS pet_name,
                p.species,
                p.breed,

                CONCAT(u.first_name, ' ', u.last_name) AS vet_name,

                s.name AS service_name,
                s.description AS service_description,
                s.duration_minutes

            FROM appointments a

            INNER JOIN pets p
                ON a.pet_id = p.pet_id

            LEFT JOIN users u
                ON a.vet_id = u.user_id

            LEFT JOIN services s
                ON a.service_id = s.service_id

            WHERE a.pet_id = :pet_id
                AND a.user_id = :user_id
                AND a.status NOT IN ('Cancelled', 'Expired')

                AND (
                    a.appointment_date > CURDATE()

                    OR (
                        a.appointment_date = CURDATE()
                        AND a.appointment_time >= CURTIME()
                    )
                )

            ORDER BY
                a.appointment_date ASC,
                a.appointment_time ASC

            LIMIT 1"
        );

        $this->db->bind(':pet_id', $petId);
        $this->db->bind(':user_id', $userId);

        return $this->db->single();
    }

    public function getAppointmentHistory($userId)
    {
        $this->db->query(
            "SELECT
                a.appointment_id,
                a.user_id,
                a.pet_id,
                a.vet_id,
                a.service_id,
                a.appointment_date,
                a.appointment_time,
                a.status,
                a.reason,

                p.name AS pet_name,
                p.species,
                p.breed,
                p.date_of_birth,

                CONCAT(u.first_name, ' ', u.last_name) AS vet_name,

                s.name AS service_name,
                s.description AS service_description,
                s.duration_minutes

            FROM appointments a

            INNER JOIN pets p
                ON a.pet_id = p.pet_id
                AND p.user_id = a.user_id

            LEFT JOIN users u
                ON a.vet_id = u.user_id

            LEFT JOIN services s
                ON a.service_id = s.service_id

            WHERE a.user_id = :user_id

            AND (
                a.appointment_date < CURDATE()
                OR a.status IN ('Completed', 'Cancelled', 'No Show', 'Expired')
            )

            ORDER BY
                a.appointment_date DESC,
                a.appointment_time DESC"
        );

        $this->db->bind(':user_id', $userId);

        return $this->db->resultSet();
    }

    public function getAppointmentHistorySummary($userId)
    {
        $this->db->query(
            "SELECT
                COUNT(*) AS total_appointments,

                COALESCE(
                    SUM(
                        CASE
                            WHEN LOWER(status) = 'completed'
                            THEN 1
                            ELSE 0
                        END
                    ), 0
                ) AS completed_appointments,

                COALESCE(
                    SUM(
                        CASE
                            WHEN LOWER(status) = 'cancelled'
                            THEN 1
                            ELSE 0
                        END
                    ), 0
                ) AS cancelled_appointments

            FROM appointments

            WHERE user_id = :user_id

            AND (
                appointment_date < CURDATE()
                OR status IN ('Completed', 'Cancelled', 'No Show', 'Expired')
            )"
        );

        $this->db->bind(':user_id', $userId);

        return $this->db->single();
    }

    public function getAppointmentsDueForReminder()
    {
        $this->db->query(
            "SELECT
                a.appointment_id,
                a.user_id,
                a.pet_id,
                a.appointment_date,
                a.appointment_time,

                p.name AS pet_name,

                s.name AS service_name,

                CONCAT(u.first_name, ' ', u.last_name) AS vet_name

            FROM appointments a

            LEFT JOIN pets p
                ON a.pet_id = p.pet_id

            LEFT JOIN services s
                ON a.service_id = s.service_id

            LEFT JOIN users u
                ON a.vet_id = u.user_id

            WHERE a.status = 'Confirmed'

            AND TIMESTAMP(
                a.appointment_date,
                a.appointment_time
            ) >= DATE_ADD(NOW(), INTERVAL 24 HOUR)

            AND TIMESTAMP(
                a.appointment_date,
                a.appointment_time
            ) < DATE_ADD(NOW(), INTERVAL 1450 MINUTE)

            ORDER BY
                a.appointment_date ASC,
                a.appointment_time ASC"
        );

        return $this->db->resultSet();
    }

    // Start a database transaction
    public function beginTransaction()
    {
        return $this->db->beginTransaction();
    }

    // Commit the database transaction
    public function commit()
    {
        return $this->db->commit();
    }

    // Roll back the database transaction
    public function rollBack()
    {
        return $this->db->rollBack();
    }

}