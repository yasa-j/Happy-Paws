<?php

class VetSchedule
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }


    /*
    |--------------------------------------------------------------------------
    | GET UNAVAILABLE PERIODS FOR A VETERINARIAN
    |--------------------------------------------------------------------------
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
    | ADD UNAVAILABLE DATE AND TIME
    |--------------------------------------------------------------------------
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
}