<?php

class Vaccination
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    // Get all vaccinations for a pet
    public function getByPetId($petId)
    {
        $this->db->query(
            "SELECT *
             FROM vaccinations
             WHERE pet_id = :pet_id
             ORDER BY administered_date DESC"
        );

        $this->db->bind(':pet_id', $petId);

        return $this->db->resultSet();
    }

    // Get active vaccines according to pet species
public function getActiveVaccinesBySpecies($species)
{
    $this->db->query(
        "SELECT
            vaccine_id,
            species,
            vaccine_name,
            vaccine_code,
            category,
            description
         FROM vaccine_catalog
         WHERE species = :species
         AND is_active = 1
         ORDER BY vaccine_name ASC"
    );

    $this->db->bind(':species', $species);

    return $this->db->resultSet();
}


// Get one vaccine from the catalog
public function getCatalogVaccineById($vaccineId)
{
    $this->db->query(
        "SELECT *
         FROM vaccine_catalog
         WHERE vaccine_id = :vaccine_id
         AND is_active = 1"
    );

    $this->db->bind(':vaccine_id', $vaccineId);

    return $this->db->single();
}

    // Get one vaccination
    public function getById($vaccinationId)
    {
        $this->db->query(
            "SELECT *
             FROM vaccinations
             WHERE vaccination_id = :vaccination_id"
        );

        $this->db->bind(':vaccination_id', $vaccinationId);

        return $this->db->single();
    }

    // Create vaccination
    public function create($data)
{
    $this->db->query(
        "INSERT INTO vaccinations
        (
            pet_id,
            appointment_id,
            vaccine_id,
            dose_number,
            vet_id,
            vaccine_name,
            manufacturer,
            vaccination_type,
            administered_date,
            next_due_date,
            batch_number,
            status,
            notes
        )
        VALUES
        (
            :pet_id,
            :appointment_id,
            :vaccine_id,
            :dose_number,
            :vet_id,
            :vaccine_name,
            :manufacturer,
            :vaccination_type,
            :administered_date,
            :next_due_date,
            :batch_number,
            :status,
            :notes
        )"
    );

    $this->db->bind(':pet_id', $data['pet_id']);

    $this->db->bind(
    ':appointment_id',
    !empty($data['appointment_id'])
        ? $data['appointment_id']
        : null
);

    $this->db->bind(':vaccine_id', $data['vaccine_id']);

    $this->db->bind(':dose_number', $data['dose_number']);

    $this->db->bind(':vet_id', $data['vet_id']);

    $this->db->bind(':vaccine_name', $data['vaccine_name']);

    $this->db->bind(':manufacturer', $data['manufacturer']);

    $this->db->bind(':vaccination_type', $data['vaccination_type']);

    $this->db->bind(':administered_date', $data['administered_date']);

    $this->db->bind(':next_due_date', $data['next_due_date']);

    $this->db->bind(':batch_number', $data['batch_number']);

    $this->db->bind(':status', $data['status']);

    $this->db->bind(':notes', $data['notes']);

    if ($this->db->execute()) {
        return $this->db->lastInsertId();
    }

    return false;
}

    // Update vaccination
    public function update($data)
    {
        $this->db->query(
            "UPDATE vaccinations
             SET
                vaccine_name = :vaccine_name,
                manufacturer = :manufacturer,
                vaccination_type = :vaccination_type,
                administered_date = :administered_date,
                next_due_date = :next_due_date,
                batch_number = :batch_number,
                status = :status,
                notes = :notes
             WHERE vaccination_id = :vaccination_id"
        );

        $this->db->bind(':vaccine_name', $data['vaccine_name']);
        $this->db->bind(':manufacturer', $data['manufacturer']);
        $this->db->bind(':vaccination_type', $data['vaccination_type']);
        $this->db->bind(':administered_date', $data['administered_date']);
        $this->db->bind(':next_due_date', $data['next_due_date']);
        $this->db->bind(':batch_number', $data['batch_number']);
        $this->db->bind(':status', $data['status']);
        $this->db->bind(':notes', $data['notes']);
        $this->db->bind(':vaccination_id', $data['vaccination_id']);

        return $this->db->execute();
    }

    public function getDueVaccinationsByPetId($petId)
{
    $this->db->query(
        "SELECT *
         FROM vaccinations
         WHERE pet_id = :pet_id
         AND next_due_date IS NOT NULL
         AND next_due_date <= CURDATE()
         ORDER BY next_due_date ASC"
    );

    $this->db->bind(':pet_id', $petId);

    return $this->db->resultSet();
}

public function getUpcomingVaccinationsByPetId($petId)
{
    $this->db->query(
        "SELECT *
         FROM vaccinations
         WHERE pet_id = :pet_id
         AND next_due_date > CURDATE()
         AND next_due_date <= DATE_ADD(CURDATE(), INTERVAL 1 MONTH)
         ORDER BY next_due_date ASC"
    );

    $this->db->bind(':pet_id', $petId);

    return $this->db->resultSet();
}
// Get active vaccination schedules according to pet species
public function getActiveSchedulesBySpecies($species)
{
    $this->db->query(
        "SELECT
            vc.vaccine_id,
            vc.vaccine_name,
            vc.category,
            vs.schedule_id,
            vs.dose_number,
            vs.recommended_age_weeks,
            vs.interval_after_previous_days,
            vs.booster_interval_months,
            vs.risk_based,
            vs.notes
         FROM vaccine_catalog vc
         INNER JOIN vaccine_schedule vs
            ON vc.vaccine_id = vs.vaccine_id
         WHERE vc.species = :species
           AND vc.is_active = 1
           AND vs.is_active = 1
           AND vs.risk_based = 0
         ORDER BY
            vc.vaccine_name ASC,
            vs.dose_number ASC"
    );

    $this->db->bind(':species', $species);

    return $this->db->resultSet();
}


// Get existing vaccination records for a pet
public function getVaccinationRecordsForSchedule($petId)
{
    $this->db->query(
        "SELECT
            vaccine_id,
            vaccine_name,
            administered_date,
            status
         FROM vaccinations
         WHERE pet_id = :pet_id
         ORDER BY administered_date ASC"
    );

    $this->db->bind(':pet_id', $petId);

    return $this->db->resultSet();
}

// =============================================
// GET SCHEDULE FOR A PARTICULAR VACCINE AND DOSE
// =============================================

public function getScheduleByVaccineAndDose($vaccineId, $doseNumber)
{
    $this->db->query(
        "SELECT *
         FROM vaccine_schedule
         WHERE vaccine_id = :vaccine_id
         AND dose_number = :dose_number
         AND is_active = 1
         LIMIT 1"
    );

    $this->db->bind(':vaccine_id', $vaccineId);
    $this->db->bind(':dose_number', $doseNumber);

    return $this->db->single();
}


// =============================================
// GET NEXT DOSE SCHEDULE
// =============================================

public function getNextDoseSchedule($vaccineId, $currentDose)
{
    $this->db->query(
        "SELECT *
         FROM vaccine_schedule
         WHERE vaccine_id = :vaccine_id
         AND dose_number = :next_dose
         AND is_active = 1
         LIMIT 1"
    );

    $this->db->bind(':vaccine_id', $vaccineId);
    $this->db->bind(':next_dose', $currentDose + 1);

    return $this->db->single();
}

// Check whether a vaccine has any configured schedule
public function hasActiveScheduleForVaccine($vaccineId)
{
    $this->db->query(
        "SELECT COUNT(*) AS total
         FROM vaccine_schedule
         WHERE vaccine_id = :vaccine_id
         AND is_active = 1"
    );

    $this->db->bind(':vaccine_id', $vaccineId);

    $result = $this->db->single();

    return (int)$result->total > 0;
}

}