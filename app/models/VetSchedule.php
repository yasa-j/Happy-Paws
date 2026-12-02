<?php

/**
 * Vet Schedule Model
 *
 * Handles:
 * - Veterinarian weekly schedules
 * - Veterinarian unavailable dates and times
 * - Adding unavailable periods
 * - Updating unavailable periods
 * - Retrieving unavailable periods
 * - Checking appointment time availability
 */

class VetSchedule
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }


    /*
    |--------------------------------------------------------------------------
    | GET WEEKLY SCHEDULE
    |--------------------------------------------------------------------------
    |
    | Gets the normal working schedule of a veterinarian
    | for a particular day.
    |
    */

    public function getScheduleByVetAndDay($vetId, $dayOfWeek)
    {
        $this->db->query(
            "SELECT *
             FROM vet_schedules
             WHERE vet_id = :vet_id
             AND day_of_week = :day_of_week
             AND status = 'Available'
             ORDER BY start_time ASC"
        );

        $this->db->bind(':vet_id', $vetId);
        $this->db->bind(':day_of_week', $dayOfWeek);

        return $this->db->resultSet();
    }


    /*
    |--------------------------------------------------------------------------
    | GET ALL UNAVAILABLE PERIODS FOR A VETERINARIAN
    |--------------------------------------------------------------------------
    |
    | Retrieves all unavailable dates and times
    | belonging to a particular veterinarian.
    |
    */

    public function getUnavailabilityByVet($vetId)
    {
        $this->db->query(
            "SELECT
                unavailability_id,
                vet_id,
                unavailable_date,
                start_time,
                end_time,
                reason

             FROM vet_unavailability

             WHERE vet_id = :vet_id

             ORDER BY unavailable_date DESC, start_time ASC"
        );

        $this->db->bind(':vet_id', $vetId);

        return $this->db->resultSet();
    }


    /*
    |--------------------------------------------------------------------------
    | GET ONE UNAVAILABLE PERIOD
    |--------------------------------------------------------------------------
    |
    | Retrieves a specific unavailable period
    | using its ID and veterinarian ID.
    |
    */

    public function getUnavailabilityById($id, $vetId)
    {
        $this->db->query(
            "SELECT
                unavailability_id,
                vet_id,
                unavailable_date,
                start_time,
                end_time,
                reason

             FROM vet_unavailability

             WHERE unavailability_id = :id
             AND vet_id = :vet_id

             LIMIT 1"
        );

        $this->db->bind(':id', $id);
        $this->db->bind(':vet_id', $vetId);

        return $this->db->single();
    }


    /*
    |--------------------------------------------------------------------------
    | GET VET UNAVAILABILITY BY DATE
    |--------------------------------------------------------------------------
    |
    | Gets unavailable periods for a veterinarian
    | on a particular date.
    |
    | Supports:
    | - Full-day leave
    | - Partial-day leave
    |
    */

    public function getUnavailabilityByVetAndDate($vetId, $date)
    {
        $this->db->query(
            "SELECT *
             FROM vet_unavailability
             WHERE vet_id = :vet_id
             AND unavailable_date = :unavailable_date
             ORDER BY start_time ASC"
        );

        $this->db->bind(':vet_id', $vetId);
        $this->db->bind(':unavailable_date', $date);

        return $this->db->resultSet();
    }


    /*
    |--------------------------------------------------------------------------
    | ADD UNAVAILABLE DATE AND TIME
    |--------------------------------------------------------------------------
    |
    | Adds a new unavailable date or time
    | for a veterinarian.
    |
    */

    public function createUnavailability($data)
    {
        $this->db->query(
            "INSERT INTO vet_unavailability
            (
                vet_id,
                unavailable_date,
                start_time,
                end_time,
                reason
            )

            VALUES
            (
                :vet_id,
                :unavailable_date,
                :start_time,
                :end_time,
                :reason
            )"
        );

        $this->db->bind(':vet_id', $data['vet_id']);

        $this->db->bind(
            ':unavailable_date',
            $data['unavailable_date']
        );

        $this->db->bind(
            ':start_time',
            $data['start_time']
        );

        $this->db->bind(
            ':end_time',
            $data['end_time']
        );

        $this->db->bind(
            ':reason',
            $data['reason']
        );

        return $this->db->execute();
    }


    /*
    |--------------------------------------------------------------------------
    | UPDATE EXISTING UNAVAILABLE DATE AND TIME
    |--------------------------------------------------------------------------
    |
    | Updates an existing unavailable period.
    |
    */

    public function updateUnavailability($id, $vetId, $data)
    {
        $this->db->query(
            "UPDATE vet_unavailability

             SET
                unavailable_date = :unavailable_date,
                start_time = :start_time,
                end_time = :end_time,
                reason = :reason

             WHERE unavailability_id = :id
             AND vet_id = :vet_id"
        );

        $this->db->bind(
            ':unavailable_date',
            $data['unavailable_date']
        );

        $this->db->bind(
            ':start_time',
            $data['start_time']
        );

        $this->db->bind(
            ':end_time',
            $data['end_time']
        );

        $this->db->bind(
            ':reason',
            $data['reason']
        );

        $this->db->bind(':id', $id);
        $this->db->bind(':vet_id', $vetId);

        return $this->db->execute();
    }


    /*
    |--------------------------------------------------------------------------
    | CHECK WHETHER VET IS UNAVAILABLE
    |--------------------------------------------------------------------------
    |
    | Checks whether a particular appointment time
    | falls within an unavailable period.
    |
    */

    public function isTimeUnavailable($vetId, $date, $time)
    {
        $this->db->query(
            "SELECT *
             FROM vet_unavailability
             WHERE vet_id = :vet_id
             AND unavailable_date = :unavailable_date
             AND start_time <= :appointment_time
             AND end_time > :appointment_time"
        );

        $this->db->bind(':vet_id', $vetId);
        $this->db->bind(':unavailable_date', $date);
        $this->db->bind(':appointment_time', $time);

        return $this->db->single();
    }

}
