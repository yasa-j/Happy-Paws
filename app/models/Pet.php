<?php

class Pet
{
    private $db;

    public function __construct()
    {
        $this->db = new Database();
    }


    /*
    |--------------------------------------------------------------------------
    | Add New Pet
    |--------------------------------------------------------------------------
    */

    
    public function addPet($data)
    {
        $this->db->query(
            "INSERT INTO pets
            (
                user_id,
                name,
                species,
                breed,
                gender,
                date_of_birth,
                weight_kg,
                color,
                microchip_number,
                allergies,
                photo
            )
            VALUES
            (
                :user_id,
                :name,
                :species,
                :breed,
                :gender,
                :date_of_birth,
                :weight_kg,
                :color,
                :microchip_number,
                :allergies,
                :photo
            )"
        );

        // Bind the values
        $this->db->bind(':user_id', $data['user_id']);
        $this->db->bind(':name', $data['name']);
        $this->db->bind(':species', $data['species']);
        $this->db->bind(':breed', $data['breed']);
        $this->db->bind(':gender', $data['gender']);
        $this->db->bind(':date_of_birth', $data['date_of_birth']);
        $this->db->bind(':weight_kg', $data['weight_kg']);
        $this->db->bind(':color', $data['color']);
        $this->db->bind(':microchip_number', $data['microchip_number']);
        $this->db->bind(':allergies', $data['allergies']);
        $this->db->bind(':photo', $data['photo'] ?? null);

        // Execute INSERT
        if ($this->db->execute()) {
            return $this->db->lastInsertId();
        }

        return false;
    }



    /*
    |--------------------------------------------------------------------------
    | Get Pets By Owner
    |--------------------------------------------------------------------------
    */

    public function getPetsByOwner($userId)
    {
        $this->db->query(
            "SELECT *
             FROM pets
             WHERE user_id = :user_id
             ORDER BY created_at DESC"
        );

        $this->db->bind(':user_id', $userId);

        return $this->db->resultSet();
    }


    /*
    |--------------------------------------------------------------------------
    | Get One Pet By ID
    |--------------------------------------------------------------------------
    */

    public function getPetById($petId, $userId)
    {
        $this->db->query(
            "SELECT *
             FROM pets
             WHERE pet_id = :pet_id
             AND user_id = :user_id
             LIMIT 1"
        );

        $this->db->bind(':pet_id', $petId);
        $this->db->bind(':user_id', $userId);

        return $this->db->single();
    }


    /*
    |--------------------------------------------------------------------------
    | Update Pet
    |--------------------------------------------------------------------------
    */

    
    public function updatePet($data)
    {
        $this->db->query(
            "UPDATE pets
            SET
                name = :name,
                species = :species,
                breed = :breed,
                gender = :gender,
                date_of_birth = :date_of_birth,
                weight_kg = :weight_kg,
                color = :color,
                microchip_number = :microchip_number,
                allergies = :allergies,
                photo = :photo
            WHERE pet_id = :pet_id
            AND user_id = :user_id"
        );

        // Bind the updated values
        $this->db->bind(':name', $data['name']);
        $this->db->bind(':species', $data['species']);
        $this->db->bind(':breed', $data['breed']);
        $this->db->bind(':gender', $data['gender']);
        $this->db->bind(':date_of_birth', $data['date_of_birth']);
        $this->db->bind(':weight_kg', $data['weight_kg']);
        $this->db->bind(':color', $data['color']);
        $this->db->bind(':microchip_number', $data['microchip_number']);
        $this->db->bind(':allergies', $data['allergies']);
        $this->db->bind(':photo', $data['photo'] ?? null);

        // Bind IDs
        $this->db->bind(':pet_id', $data['pet_id']);
        $this->db->bind(':user_id', $data['user_id']);

        // Execute UPDATE
        return $this->db->execute();
    }


    /*
    |--------------------------------------------------------------------------
    | Delete Pet
    |--------------------------------------------------------------------------
    */

    public function deletePet($petId, $userId)
    {
        $this->db->query(
            "DELETE FROM pets
            WHERE pet_id = :pet_id
            AND user_id = :user_id"
        );

        $this->db->bind(':pet_id', $petId);
        $this->db->bind(':user_id', $userId);

        return $this->db->execute();
    }
    /*
    |--------------------------------------------------------------------------
    | Get One Pet By ID For Veterinarian
    |--------------------------------------------------------------------------
    */

    public function getPetByIdForVet($petId)
    {
        $this->db->query(
            "SELECT
                p.*,
                u.first_name AS owner_first_name,
                u.last_name AS owner_last_name
             FROM pets p
             LEFT JOIN users u
                ON p.user_id = u.user_id
             WHERE p.pet_id = :pet_id
             LIMIT 1"
        );

        $this->db->bind(':pet_id', $petId);

        return $this->db->single();
    }
    // Get all registered pets with their owners for the veterinarian
public function getAllPetsForVet()
{
    $this->db->query(
        "SELECT
            p.pet_id,
            p.name,
            p.species,
            p.breed,
            p.gender,
            u.first_name AS owner_first_name,
            u.last_name AS owner_last_name
        FROM pets p
        INNER JOIN users u
            ON p.user_id = u.user_id
        ORDER BY p.name ASC"
    );

    return $this->db->resultSet();
}
}

    
