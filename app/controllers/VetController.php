<?php

/*
|--------------------------------------------------------------------------
| Start Session
|--------------------------------------------------------------------------
*/

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


class VetController extends Controller
{
private $vaccinationModel;
private $appointmentModel;
private $petModel;
private $medicalRecordModel;
private $vetScheduleModel;


public function __construct()
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
     // Require login
    if (
        empty($_SESSION['staff_logged_in']) ||
        empty($_SESSION['staff_user_id'])
    ) {
        header(
            'Location: ' .
            URLROOT .
            '/index.php?url=staffauth/login'
        );
        exit;
    }

    // Only veterinarians can access Vet pages
    if (($_SESSION['staff_role'] ?? '') !== 'veterinarian') {
        header(
            'Location: ' .
            URLROOT .
            '/index.php?url=staff'
        );
        exit;
    }

    $this->vaccinationModel = $this->model('Vaccination');
    $this->appointmentModel = $this->model('Appointment');
    $this->petModel = $this->model('Pet');
    $this->medicalRecordModel = $this->model('MedicalRecord');
    $this->vetScheduleModel = $this->model('VetSchedule');
}
    /*
    |--------------------------------------------------------------------------
    | Vet Dashboard
    |--------------------------------------------------------------------------
    */

    public function index()
{
    // Get logged-in veterinarian ID
    $vetId = (int)($_SESSION['staff_user_id'] ?? 0);

    if ($vetId <= 0) {
        $this->redirect('staffauth/login');
        return;
    }

    // Get dashboard statistics
    $stats = $this->appointmentModel
                  ->getDashboardStats($vetId);

    // Get today's appointments
    $todayAppointments = $this->appointmentModel
                              ->getDashboardTodayAppointments($vetId);

    // Get next two appointments
    $upNext = $this->appointmentModel
                   ->getDashboardUpNext($vetId);

    // Get veterinarian name
    $vet = $this->appointmentModel
                ->getDashboardVetName($vetId);

    // Get average rating
$rating = $this->appointmentModel
               ->getDashboardAverageRating($vetId);

// Get individual star rating counts
$ratingCounts = $this->appointmentModel
                     ->getDashboardRatingCounts($vetId);
    // Get recent medical records
    $recentRecords = $this->medicalRecordModel
                          ->getRecentRecordsForVet($vetId);

    // Get weekly appointment counts
$weeklyRows = $this->appointmentModel
                   ->getDashboardWeeklyCounts($vetId);

// Prepare counts for Monday to Sunday
$weeklyCounts = [0, 0, 0, 0, 0, 0, 0];

foreach ($weeklyRows as $row) {

    $day = (int)$row->day_number;

    if ($day >= 0 && $day <= 6) {
        $weeklyCounts[$day] = (int)$row->total;
    }
}                      

    $data = [

        'title' => 'Vet Dashboard',

        'vetName' => $vet
            ? trim($vet->first_name . ' ' . $vet->last_name)
            : 'Veterinarian',

        'todayDate' => date('M d, Y'),

        'totalToday' => (int)($stats->total_today ?? 0),

        'completedToday' => (int)($stats->completed_today ?? 0),

'pendingToday' => max(
    0,
    (int)($stats->total_today ?? 0) -
    (int)($stats->completed_today ?? 0)
),

'ratingCounts' => $ratingCounts,
        'averageRating' => $rating->average_rating !== null
            ? number_format((float)$rating->average_rating, 1)
            : '0.0',

        'totalReviews' => (int)($rating->total_reviews ?? 0),

        'todayAppointments' => $todayAppointments,

        'upNext' => $upNext,

        'recentRecords' => $recentRecords,
        'weeklyCounts' => $weeklyCounts,

    ];

    $this->view('vet/dashboard', $data);
}


    /*
    |--------------------------------------------------------------------------
    | Schedule
    |--------------------------------------------------------------------------
    */

    public function schedule()
{
    $vetId = (int)($_SESSION['staff_user_id'] ?? 0);

    // Get appointments belonging to the logged-in veterinarian
    $rows = $this->appointmentModel
                 ->getAppointmentsForVetSchedule($vetId);

    // Group appointments by date
    $appointmentsByDate = [];

    foreach ($rows as $row) {

        $appointmentsByDate[$row->appointment_date][] = [
            'id'       => (int)$row->appointment_id,

            'time'     => substr($row->appointment_time, 0, 5),

            'duration' => ($row->duration_minutes ?? 30) . ' min',

            'pet'      => $row->pet_name,

            'owner'    => trim(
                $row->owner_first_name . ' ' .
                $row->owner_last_name
            ),

            'purpose'  => !empty($row->service_name)
                ? $row->service_name
                : $row->reason,

            'status'   => $row->status
        ];
    }

    // Get unavailable dates and times for this veterinarian
    $unavailability = $this->vetScheduleModel
                           ->getUnavailabilityByVet($vetId);

    $data = [
        'title' => 'Schedule',

        'appointmentsByDate' => $appointmentsByDate,

        'unavailability' => $unavailability,

        'editingUnavailability' => null,

        'activeTab' => $_GET['tab'] ?? 'my-schedule',

        'scheduleMessage' => $_SESSION['schedule_message'] ?? '',

        'scheduleError' => $_SESSION['schedule_error'] ?? ''
    ];

    unset(
        $_SESSION['schedule_message'],
        $_SESSION['schedule_error']
    );

    // Check whether an unavailable period is being edited
    $editId = (int)($_GET['edit_unavailability'] ?? 0);

    if ($editId > 0) {

        $data['editingUnavailability'] =
            $this->vetScheduleModel->getUnavailabilityById(
                $editId,
                $vetId
            );

        $data['activeTab'] = 'update-schedule';
    }

    $this->view('vet/schedule', $data);
}

public function saveUnavailability()
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

        $this->redirect('vet/schedule');

        return;
    }

    $vetId = (int)($_SESSION['staff_user_id'] ?? 0);

    $unavailabilityId = (int)(
        $_POST['unavailability_id'] ?? 0
    );

    $date = trim($_POST['unavailable_date'] ?? '');

    $startTime = trim($_POST['start_time'] ?? '');

    $endTime = trim($_POST['end_time'] ?? '');

    $reason = trim($_POST['reason'] ?? '');

    // Validate date
    $dateObject = DateTime::createFromFormat('!Y-m-d', $date);

    $validDate = (
        $dateObject &&
        $dateObject->format('Y-m-d') === $date
    );

    // Validate time format
    $validTimes =
        preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $startTime) &&
        preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $endTime);

    if (
        $vetId <= 0 ||
        !$validDate ||
        !$validTimes ||
        $startTime >= $endTime ||
        $reason === ''
    ) {

        $_SESSION['schedule_error'] =
            'Please enter a valid date, start time, end time and reason. The end time must be later than the start time.';

        $this->redirect(
            'vet/schedule?tab=update-schedule'
        );

        return;
    }

    $record = [

        'vet_id' => $vetId,

        'unavailable_date' => $date,

        'start_time' => strlen($startTime) === 5
            ? $startTime . ':00'
            : $startTime,

        'end_time' => strlen($endTime) === 5
            ? $endTime . ':00'
            : $endTime,

        'reason' => $reason
    ];

    // Update an existing unavailable period
    if ($unavailabilityId > 0) {

        $saved = $this->vetScheduleModel->updateUnavailability(
            $unavailabilityId,
            $vetId,
            $record
        );

    } else {

        // Insert a new unavailable period
        $saved = $this->vetScheduleModel->createUnavailability(
            $record
        );
    }

    if ($saved) {

        $_SESSION['schedule_message'] =
            $unavailabilityId > 0
                ? 'Unavailable time updated successfully.'
                : 'Unavailable time added successfully.';

    } else {

        $_SESSION['schedule_error'] =
            'The unavailable time could not be saved. Please try again.';
    }

    $this->redirect(
        'vet/schedule?tab=update-schedule'
    );
}


    /*
    |--------------------------------------------------------------------------
    | Health Records
    |--------------------------------------------------------------------------
    */

   public function healthRecords()
{
    $vetId = $_SESSION['staff_user_id'] ?? null;

    if (!$vetId) {
        $this->redirect('staffauth/login');
        return;
    }

    // Get today's appointments
    $todayAppointments =
        $this->appointmentModel->getTodayAppointments($vetId);

    // Get upcoming appointments
    $upcomingAppointments =
        $this->appointmentModel->getUpcomingAppointmentsForVet($vetId);

    // Get all registered pets from the database
    $allPets = $this->petModel->getAllPetsForVet();

    $data = [
        'title' => 'Health Records',

        'todayAppointments' => $todayAppointments,

        'upcomingAppointments' => $upcomingAppointments,

        'allPets' => $allPets
    ];

    $this->view('vet/health-records', $data);
}


    /*
    |--------------------------------------------------------------------------
    | Medical Record Details
    |--------------------------------------------------------------------------
    */

 public function healthRecordDetails($petId, $appointmentId = null)
{
    $petId = (int)$petId;
    $appointmentId = (int)($appointmentId ?? 0);

    // Retrieve pet information
    $pet = $this->petModel->getPetByIdForVet($petId);

    if (!$pet) {
        die('Pet not found.');
    }

    // Retrieve medical records
    $medicalRecords =
        $this->medicalRecordModel->getByPetId($petId);

    // Retrieve medicines
    $medicines =
        $this->medicalRecordModel->getMedicinesByPetId($petId);

    // Retrieve all saved vaccination records
    $vaccinationsFromDatabase =
        $this->vaccinationModel->getByPetId($petId);

    $vaccinations = [];

    $dueVaccinations = [];

    $upcomingVaccinations = [];

    // Today's date
    $today = new DateTimeImmutable('today');

    // One calendar month from today
    $oneMonthLater = $today->modify('+1 month');


    // =================================================
    // 1. VACCINATION HISTORY
    // =================================================

    foreach ($vaccinationsFromDatabase as $vaccination) {

        $status = $vaccination->status ?? 'Unknown';

        $vaccinations[] = [

            'id' => $vaccination->vaccination_id,

            'date' => !empty($vaccination->administered_date)
                ? date('M d, Y', strtotime($vaccination->administered_date))
                : '--',

            'vaccine' => $vaccination->vaccine_name,

            'status' => $status,

            'next_due' => !empty($vaccination->next_due_date)
                ? date('M d, Y', strtotime($vaccination->next_due_date))
                : '--',

            'status_class' =>
                strtolower($status) === 'completed'
                    ? 'completed'
                    : 'due'
        ];
    }


    // =================================================
    // 2. FIND THE LATEST COMPLETED VACCINATION
    //    FOR EACH VACCINE
    // =================================================

    $latestCompleted = [];

    // Sort newest administration first
    usort(
        $vaccinationsFromDatabase,
        function ($a, $b) {

            $dateComparison =
                strcmp(
                    $b->administered_date ?? '',
                    $a->administered_date ?? ''
                );

            if ($dateComparison !== 0) {
                return $dateComparison;
            }

            return (int)$b->vaccination_id
                <=> (int)$a->vaccination_id;
        }
    );

    foreach ($vaccinationsFromDatabase as $record) {

        if (
            strtolower(trim($record->status ?? ''))
            !== 'completed'
        ) {
            continue;
        }

        // Identify catalog vaccines using their ID.
        // Manual vaccines are identified by their name.
        if (!empty($record->vaccine_id)) {

            $key = 'id_' . (int)$record->vaccine_id;

        } else {

            $key = 'name_' .
                strtolower(trim($record->vaccine_name ?? ''));
        }

        // The records are sorted newest first.
        // Therefore, keep only the latest completed record.
        if (!isset($latestCompleted[$key])) {

            $latestCompleted[$key] = $record;
        }
    }


    // =================================================
// 3. DUE AND UPCOMING FROM SAVED NEXT DUE DATES
// =================================================

foreach ($latestCompleted as $record) {

    // No next due date means no future vaccination
    if (empty($record->next_due_date)) {
        continue;
    }

    $nextDueDate = DateTimeImmutable::createFromFormat(
        '!Y-m-d',
        substr($record->next_due_date, 0, 10)
    );

    if ($nextDueDate === false) {
        continue;
    }

    $vaccineId = (int)($record->vaccine_id ?? 0);

    // Default for manually entered vaccines
    $nextDoseLabel = 'Next';

    // =========================================
    // REGISTERED VACCINES
    // =========================================

    if ($vaccineId > 0) {

        $currentDose = (int)($record->dose_number ?? 1);

        // Check whether the current dose exists
        $currentSchedule =
            $this->vaccinationModel->getScheduleByVaccineAndDose(
                $vaccineId,
                $currentDose
            );

        if (!$currentSchedule) {
            continue;
        }

        // Check whether another dose exists
        $nextSchedule =
            $this->vaccinationModel->getNextDoseSchedule(
                $vaccineId,
                $currentDose
            );

        if ($nextSchedule) {

            // A valid next dose exists
            $nextDoseLabel = (int)$nextSchedule->dose_number;

        } else {

            // No next dose. Check for a booster.
            $boosterMonths =
                (int)($currentSchedule->booster_interval_months ?? 0);

            if ($boosterMonths > 0) {

                $nextDoseLabel = 'Booster';

            } else {

                // No next dose and no booster.
                // Do not display this vaccination.
                continue;
            }
        }
    }

    // =========================================
    // PREPARE VACCINATION DATA
    // =========================================

    $vaccineData = [

        'vaccine_id' => $vaccineId,

        'vaccine' => $record->vaccine_name,

        'dose' => $nextDoseLabel,

        'due_date' => $nextDueDate->format('M d, Y'),

        'due_date_raw' => $nextDueDate->format('Y-m-d')
    ];

    // =========================================
    // DUE AND UPCOMING CLASSIFICATION
    // =========================================

    if ($nextDueDate <= $today) {

        $dueVaccinations[] = $vaccineData;

    } elseif ($nextDueDate <= $oneMonthLater) {

        $upcomingVaccinations[] = $vaccineData;
    }
}


    // =================================================
    // 4. INITIAL AGE-BASED VACCINATION RECOMMENDATIONS
    // =================================================

    $species = ucfirst(
        strtolower(trim($pet->species ?? ''))
    );

    $dateOfBirth = false;

    if (
        in_array($species, ['Dog', 'Cat'], true) &&
        !empty($pet->date_of_birth)
    ) {

        $dateOfBirth = DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            $pet->date_of_birth
        );
    }

    if (
        $dateOfBirth !== false &&
        $dateOfBirth <= $today
    ) {

        $schedules =
            $this->vaccinationModel
                 ->getActiveSchedulesBySpecies($species);

        foreach ($schedules as $schedule) {

            $vaccineId = (int)$schedule->vaccine_id;

            $key = 'id_' . $vaccineId;

            /*
             * If this vaccine already has a completed
             * vaccination record, do not calculate
             * another age-based dose.
             *
             * Its saved next_due_date controls
             * its future Due and Upcoming status.
             */

            if (isset($latestCompleted[$key])) {
                continue;
            }

            // Only calculate the initial dose here.
            if ((int)$schedule->dose_number !== 1) {
                continue;
            }

            if ($schedule->recommended_age_weeks === null) {
                continue;
            }

            // Calculate initial recommended date
            $expectedDate = $dateOfBirth->modify(
                '+' .
                (int)$schedule->recommended_age_weeks .
                ' weeks'
            );

            $vaccineData = [

    'vaccine_id' => (int)$schedule->vaccine_id,

    'vaccine' => $schedule->vaccine_name,

    'dose' => (int)$schedule->dose_number,

    'due_date' => $expectedDate->format('M d, Y'),

    'due_date_raw' => $expectedDate->format('Y-m-d')
];
            if ($expectedDate <= $today) {

                $dueVaccinations[] = $vaccineData;

            } elseif ($expectedDate <= $oneMonthLater) {

                $upcomingVaccinations[] = $vaccineData;
            }
        }
    }


    // =================================================
    // 5. PET AGE DISPLAY
    // =================================================

    $ageDisplay = '--';

    if (
        $dateOfBirth !== false &&
        $dateOfBirth <= $today
    ) {

        $ageDifference = $dateOfBirth->diff($today);

        if ($ageDifference->y > 0) {

            $ageDisplay = $ageDifference->y . ' years';

            if ($ageDifference->m > 0) {
                $ageDisplay .= ', ' .
                    $ageDifference->m . ' months';
            }

        } elseif ($ageDifference->m > 0) {

            $ageDisplay = $ageDifference->m . ' months';

            if ($ageDifference->d > 0) {
                $ageDisplay .= ', ' .
                    $ageDifference->d . ' days';
            }

        } else {

            $ageDisplay = $ageDifference->d . ' days';
        }
    }


    // =================================================
    // 6. PAGE DATA
    // =================================================

    $data = [

        'title' => $pet->name . ' - Medical Record',

        'pet' => [

            'id' => $pet->pet_id,

            'name' => $pet->name,

            'type' => $pet->species,

            'breed' => $pet->breed,

            'gender' => $pet->gender,

            'age' => $ageDisplay,

            'weight' => $pet->weight_kg . ' kg',

            'owner' => trim(
                $pet->owner_first_name . ' ' .
                $pet->owner_last_name
            ),

            'image' => strtolower($pet->species)
        ],

        'vaccinations' => $vaccinations,

        'dueVaccinations' => $dueVaccinations,

        'upcomingVaccinations' => $upcomingVaccinations,

        'allergies' => [
            'Penicillin',
            'Certain Pollens',
            'Flea Saliva (Mild)'
        ],

        'medicines' => $medicines,
        'appointment_id' => $appointmentId,

        'medicalRecords' => $medicalRecords
    ];

    $this->view(
        'vet/health-record-details',
        $data
    );
}


    /*
    |--------------------------------------------------------------------------
    | ADD VACCINATION
    |--------------------------------------------------------------------------
    */

   public function addVaccination($petId = null, $appointmentId = null)
{
    $petId = (int)$petId;
    $appointmentId = (int)($appointmentId ?? 0);

    if ($petId <= 0) {
        die('Invalid pet ID.');
    }

    $pet = $this->petModel->getPetByIdForVet($petId);

    if (!$pet) {
        die('Pet not found.');
    }

    $species = ucfirst(strtolower(trim($pet->species)));

    if (!in_array($species, ['Dog', 'Cat'], true)) {
        die('Invalid pet species.');
    }

    // Get available vaccines
    $availableVaccines =
        $this->vaccinationModel->getActiveVaccinesBySpecies($species);

    // Get selected vaccine
    $vaccineId = (int)($_GET['vaccine_id'] ?? 0);

    // Get selected dose
    $dose = (int)($_GET['dose'] ?? 1);

    if ($dose <= 0) {
        $dose = 1;
    }

    $selectedVaccine = null;

    if ($vaccineId > 0) {

        $selectedVaccine =
            $this->vaccinationModel->getCatalogVaccineById($vaccineId);

        if (
            !$selectedVaccine ||
            strcasecmp($selectedVaccine->species, $species) !== 0
        ) {
            die('Invalid vaccine selected.');
        }
    }

    $data = [
        'title' => 'Add Vaccination Record',
        'appointment_id' => $appointmentId,

        'pet' => [
            'id' => $pet->pet_id,
            'name' => $pet->name,
            'type' => $species,
            'breed' => $pet->breed ?? '',
            'gender' => $pet->gender ?? '',
            'owner' => trim(
                ($pet->owner_first_name ?? '') . ' ' .
                ($pet->owner_last_name ?? '')
            ),
            'age' => $pet->date_of_birth ?? '',
            'weight' => $pet->weight_kg ?? ''
        ],

        'availableVaccines' => $availableVaccines,

        'selectedVaccine' => $selectedVaccine,

        'selectedDose' => $dose
    ];

    $this->view('vet/add-vaccination', $data);
}


    /*
    |--------------------------------------------------------------------------
    | SAVE NEW VACCINATION
    |--------------------------------------------------------------------------
    */

 public function saveVaccination()
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        $this->redirect('vet/healthRecords');
        return;
    }

    // Check veterinarian login
    if (
        empty($_SESSION['staff_logged_in']) ||
        empty($_SESSION['staff_user_id']) ||
        ($_SESSION['staff_role'] ?? '') !== 'veterinarian'
    ) {
        $this->redirect('staffauth/login');
        return;
    }

    // Get pet information
    $petId = (int)($_POST['pet_id'] ?? 0);

    $vetId = (int)$_SESSION['staff_user_id'];
    $appointmentId = (int)($_POST['appointment_id'] ?? 0);

    $pet = $this->petModel->getPetByIdForVet($petId);

    if (!$pet) {
        die('Pet not found.');
    }

    $species = ucfirst(strtolower(trim($pet->species)));

    if (!in_array($species, ['Dog', 'Cat'], true)) {
        die('Invalid pet species.');
    }

    // Get form information
    $vaccineId = (int)($_POST['vaccine_id'] ?? 0);

    $doseNumber = (int)($_POST['dose_number'] ?? 1);

    $dateGiven = trim($_POST['date_given'] ?? '');

    $manufacturer = trim($_POST['manufacturer'] ?? '');

    $status = trim($_POST['status'] ?? '');

    $notes = trim($_POST['notes'] ?? '');

    $manualNextDue = trim($_POST['next_due_date'] ?? '');

    $batchNumber = trim($_POST['batch_number'] ?? '');

    // Validate dose
    if ($doseNumber <= 0) {
        die('Invalid dose number.');
    }

    // =========================================
    // REGISTERED VACCINE
    // =========================================

    if ($vaccineId > 0) {

        $catalogVaccine =
            $this->vaccinationModel->getCatalogVaccineById($vaccineId);

        if (
            !$catalogVaccine ||
            strcasecmp($catalogVaccine->species, $species) !== 0
        ) {
            die('Invalid vaccine selected.');
        }

        $vaccineName = $catalogVaccine->vaccine_name;

        $vaccinationType = $catalogVaccine->category;

        // Get current dose schedule
        // Check whether this vaccine has a configured schedule

$hasSchedule =
    $this->vaccinationModel->hasActiveScheduleForVaccine($vaccineId);


// Retrieve the selected dose schedule

$currentSchedule =
    $this->vaccinationModel->getScheduleByVaccineAndDose(
        $vaccineId,
        $doseNumber
    );


// If schedules exist but this particular dose doesn't,
// don't allow an incorrect dose number.

if ($hasSchedule && !$currentSchedule) {

    die(
        'Dose ' . $doseNumber .
        ' is not configured for this vaccine. ' .
        'Please check the vaccination schedule.'
    );

}


// Get next dose if a schedule exists

$nextSchedule = null;

if ($currentSchedule) {

    $nextSchedule =
        $this->vaccinationModel->getNextDoseSchedule(
            $vaccineId,
            $doseNumber
        );

}

        // Get next dose schedule
        $nextSchedule =
            $this->vaccinationModel->getNextDoseSchedule(
                $vaccineId,
                $doseNumber
            );

    }

    // =========================================
    // MANUALLY ENTERED VACCINE
    // =========================================

    else {

        $vaccineName = trim(
            $_POST['other_vaccine_name'] ?? ''
        );

        $vaccinationType = trim(
            $_POST['manual_vaccination_type'] ?? ''
        );

        if ($vaccineName === '') {
            die('Please enter the vaccine name.');
        }

        if ($vaccinationType === '') {
            die('Please select a vaccine type.');
        }

        $currentSchedule = null;

        $nextSchedule = null;
    }

    // =========================================
    // VALIDATE REQUIRED FIELDS
    // =========================================

    if (
        $petId <= 0 ||
        $vetId <= 0 ||
        $dateGiven === '' ||
        $status !== 'Completed'
    ) {
        die('Please complete all required fields.');
    }

    // Validate administered date
    $dateObject = DateTimeImmutable::createFromFormat(
        '!Y-m-d',
        $dateGiven
    );

    if (
        !$dateObject ||
        $dateObject->format('Y-m-d') !== $dateGiven ||
        $dateGiven > date('Y-m-d')
    ) {
        die('Please enter a valid vaccination date.');
    }

    // =========================================
    // CALCULATE NEXT DUE DATE
    // =========================================

    $nextDueDate = null;

    if ($vaccineId > 0) {

        // CASE 1: Another scheduled dose exists

        if ($nextSchedule) {

            $intervalDays =
                (int)($nextSchedule->interval_after_previous_days ?? 0);

            if ($intervalDays > 0) {

                // Calculate from actual administration date

                $nextDueDate = $dateObject
                    ->modify('+' . $intervalDays . ' days')
                    ->format('Y-m-d');

            } elseif (
                $nextSchedule->recommended_age_weeks !== null &&
                !empty($pet->date_of_birth)
            ) {

                // Use recommended age if no interval exists

                $dob = new DateTimeImmutable($pet->date_of_birth);

                $expectedDate = $dob->modify(
                    '+' .
                    (int)$nextSchedule->recommended_age_weeks .
                    ' weeks'
                );

                if ($expectedDate > $dateObject) {
                    $nextDueDate = $expectedDate->format('Y-m-d');
                }
            }
        }

        // CASE 2: No next dose, but booster exists

        elseif ($currentSchedule) {

            $boosterMonths =
                (int)($currentSchedule->booster_interval_months ?? 0);

            if ($boosterMonths > 0) {

                $nextDueDate = $dateObject
                    ->modify('+' . $boosterMonths . ' months')
                    ->format('Y-m-d');

            }
        }

    }

    // =========================================
    // MANUAL VACCINE NEXT DUE DATE
    // =========================================

    else {

        if ($manualNextDue !== '') {

            $manualDate = DateTimeImmutable::createFromFormat(
                '!Y-m-d',
                $manualNextDue
            );

            if (
                !$manualDate ||
                $manualDate->format('Y-m-d') !== $manualNextDue ||
                $manualNextDue < $dateGiven
            ) {
                die('Invalid next due date.');
            }

            $nextDueDate = $manualNextDue;
        }
    }

    // =========================================
    // SAVE DATABASE RECORD
    // =========================================

    $vaccinationData = [

        'pet_id' => $petId,
        'appointment_id' => $appointmentId,

        'vaccine_id' => $vaccineId > 0 ? $vaccineId : null,

        'dose_number' => $doseNumber,

        'vet_id' => $vetId,

        'vaccine_name' => $vaccineName,

        'manufacturer' => $manufacturer,

        'vaccination_type' => $vaccinationType,

        'administered_date' => $dateGiven,

        'next_due_date' => $nextDueDate,

        'batch_number' => $batchNumber,

        'status' => 'Completed',

        'notes' => $notes

    ];

    $vaccinationId =
        $this->vaccinationModel->create($vaccinationData);

    if (!$vaccinationId) {
        die('Failed to save vaccination.');
    }
    if ($appointmentId > 0) {
    $this->appointmentModel->markAsCompleted(
        $appointmentId,
        $vetId,
        $petId
    );
}

    // Return to vaccination history
   header(
    'Location: ' .
    URLROOT .
    '/index.php?url=vet/healthRecordDetails/' .
    $petId . '/' . $appointmentId .
    '&show_vaccinations=1'
);

exit;
}

    /*
    |--------------------------------------------------------------------------
    | VACCINATION DETAILS
    |--------------------------------------------------------------------------
    */

   public function vaccinationDetails($vaccinationId)
{
    $vaccination = $this->vaccinationModel->getById($vaccinationId);

    if (!$vaccination) {
        die('Vaccination record not found.');
    }

    $data = [
        'title' => 'Vaccination Details',

        'vaccination' => [
            'id' => $vaccination->vaccination_id,
            'vaccine' => $vaccination->vaccine_name,
            'type' => $vaccination->vaccination_type ?? '',
            'status' => $vaccination->status,

            'date_given' => !empty($vaccination->administered_date)
                ? date('M d, Y', strtotime($vaccination->administered_date))
                : '--',

            'next_due' => !empty($vaccination->next_due_date)
                ? date('M d, Y', strtotime($vaccination->next_due_date))
                : '--',

            'manufacturer' => $vaccination->manufacturer ?? '',
            'lot_number' => $vaccination->batch_number ?? '',

            'administered_by' => $_SESSION['staff_name'] ?? 'Veterinarian',

            'notes' => $vaccination->notes ?? ''
        ],

        'pet' => [
            'id' => $vaccination->pet_id,
            'name' => 'Luna',
            'type' => 'Cat',
            'breed' => 'Persian Cat',
            'gender' => 'Female',
            'owner' => 'Emily Tan',
            'age' => '3 Years',
            'weight' => '4.2 kg'
        ]
    ];

    $this->view('vet/vaccination-details', $data);
}


    /*
    |--------------------------------------------------------------------------
    | EDIT VACCINATION
    |--------------------------------------------------------------------------
    */

   public function editVaccination($vaccinationId)
{
    $vaccination = $this->vaccinationModel->getById($vaccinationId);

    if (!$vaccination) {
        die('Vaccination record not found.');
    }

    $data = [
        'title' => 'Edit Vaccination',

        'vaccination' => [
            'id' => $vaccination->vaccination_id,
            'vaccine' => $vaccination->vaccine_name,
            'manufacturer' => $vaccination->manufacturer ?? '',
            'date_given' => $vaccination->administered_date,
            'next_due' => $vaccination->next_due_date,
            'type' => $vaccination->vaccination_type ?? '',
            'status' => $vaccination->status,
            'lot_number' => $vaccination->batch_number ?? '',
            'notes' => $vaccination->notes ?? ''
        ],

        'pet' => [
            'id' => $vaccination->pet_id,
            'name' => 'Luna',
            'type' => 'Cat',
            'breed' => 'Persian Cat',
            'gender' => 'Female',
            'owner' => 'Emily Tan',
            'age' => '3 Years',
            'weight' => '4.2 kg'
        ]
    ];

    $this->view('vet/edit-vaccination', $data);
}


    /*
    |--------------------------------------------------------------------------
    | UPDATE VACCINATION
    |--------------------------------------------------------------------------
    | IMPORTANT:
    | There is ONLY ONE updateVaccination() method.
    |--------------------------------------------------------------------------
    */

    public function updateVaccination()
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header(
            'Location: ' .
            URLROOT .
            '/index.php?url=vet/healthRecords'
        );
        exit;
    }

    // Make sure veterinarian is logged in
    if (
        !isset($_SESSION['staff_logged_in']) ||
        !isset($_SESSION['staff_role']) ||
        $_SESSION['staff_role'] !== 'veterinarian'
    ) {
        header(
            'Location: ' .
            URLROOT .
            '/index.php?url=staffauth/login'
        );
        exit;
    }

    $vaccinationId = (int)($_POST['vaccination_id'] ?? 0);

    if ($vaccinationId <= 0) {
        die('Invalid vaccination ID.');
    }

    $data = [
        'vaccination_id' => $vaccinationId,
        'vaccine_name' => trim($_POST['vaccine'] ?? ''),
        'manufacturer' => trim($_POST['manufacturer'] ?? ''),
        'vaccination_type' => trim($_POST['type'] ?? ''),
        'administered_date' => $_POST['date_given'] ?? '',
        'next_due_date' => $_POST['next_due'] ?? '',
        'batch_number' => trim($_POST['lot_number'] ?? ''),
        'status' => trim($_POST['status'] ?? ''),
        'notes' => trim($_POST['notes'] ?? '')
    ];

    if (
        $data['vaccine_name'] === '' ||
        $data['administered_date'] === '' ||
        $data['next_due_date'] === '' ||
        $data['vaccination_type'] === '' ||
        $data['status'] === ''
    ) {
        die('Please complete all required fields.');
    }

    // UPDATE database
    $updated = $this->vaccinationModel->update($data);

    if (!$updated) {
        die('Failed to update vaccination.');
    }

    // Go back to vaccination details
    header(
        'Location: ' .
        URLROOT .
        '/index.php?url=vet/vaccinationDetails/' .
        $vaccinationId
    );

    exit;
}


    /*
    |--------------------------------------------------------------------------
    | DELETE VACCINATION
    |--------------------------------------------------------------------------
    */

    /*
    |--------------------------------------------------------------------------
    | Reviews
    |--------------------------------------------------------------------------
    */

    public function reviews()
    {
        $data = [
            'title' => 'Reviews & Ratings'
        ];

        $this->view(
            'vet/reviews',
            $data
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Notifications
    |--------------------------------------------------------------------------
    */

    public function notifications()
    {
        $data = [
            'title' => 'Notifications'
        ];

        $this->view(
            'vet/notifications',
            $data
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Profile
    |--------------------------------------------------------------------------
    */

    public function profile()
    {
        $data = [
            'title' => 'Profile'
        ];

        $this->view(
            'vet/profile',
            $data
        );
    }
    public function logout()
{
    // Destroy the current session
    $_SESSION = [];

    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();

        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params["path"],
            $params["domain"],
            $params["secure"],
            $params["httponly"]
        );
    }

    session_destroy();

    // Go back to the staff login page
    header(
        'Location: ' .
        URLROOT .
        '/index.php?url=staffAuth/login'
    );

    exit;
}

public function changePassword()
{
    $data = [
        'title' => 'Change Password'
    ];

    $this->view('vet/change-password', $data);
}
public function editProfile()
{
    $data = [
        'title' => 'Edit Profile',

        'profile' => [
    'full_name' => 'Michael Vance',
    'email' => 'vet@happypaws.lk',
    'phone' => '+94 71 987 6543',
    'date_of_birth' => '1985-04-12',
    'gender' => 'Male',

    'license_number' => 'VET-8924-CA',
    'license_expiry' => '2026-12-31',
    'specialization' => 'Small Animal Surgery',
    'experience' => '12',
    'position' => 'Lead Veterinarian',
    'clinic' => 'Happy Paws Main Clinic',

    'degree' => 'Doctor of Veterinary Medicine (DVM)',
    'institution' => 'University of Colombo',

    'bio' => 'Michael Vance is a dedicated veterinarian with over 12 years of experience specializing in small animal surgery. A graduate of the University of Colombo, he provides compassionate care for pets and supports their health and well-being.'
]
    ];

    $this->view('vet/edit-profile', $data);
}

public function updateProfile()
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header(
            'Location: ' .
            URLROOT .
            '/index.php?url=vet/editProfile'
        );
        exit;
    }

    /*
     * Get profile information from the form
     */
    $profile = [

        'full_name' => trim($_POST['full_name'] ?? ''),
        'email' => trim($_POST['email'] ?? ''),
        'phone' => trim($_POST['phone'] ?? ''),
        'date_of_birth' => $_POST['date_of_birth'] ?? '',
        'gender' => $_POST['gender'] ?? '',

        'license_number' => trim($_POST['license_number'] ?? ''),
        'license_expiry' => $_POST['license_expiry'] ?? '',
        'specialization' => trim($_POST['specialization'] ?? ''),
        'experience' => trim($_POST['experience'] ?? ''),
        'position' => trim($_POST['position'] ?? ''),
        'clinic' => trim($_POST['clinic'] ?? ''),

        'degree' => trim($_POST['degree'] ?? ''),
        'institution' => trim($_POST['institution'] ?? ''),

        'bio' => trim($_POST['bio'] ?? '')
    ];


    /*
     * Save profile temporarily in the session.
     * Later this can be replaced with a database UPDATE.
     */
    $_SESSION['vet_profile'] = $profile;


    /*
     * Certificate upload
     */
    if (
        isset($_FILES['certificate']) &&
        $_FILES['certificate']['error'] === UPLOAD_ERR_OK
    ) {

        $uploadDirectory =
            dirname(APPROOT) .
            '/public/uploads/certificates/';


        /*
         * Create upload folder if it doesn't exist
         */
        if (!is_dir($uploadDirectory)) {

            mkdir(
                $uploadDirectory,
                0777,
                true
            );
        }


        $originalName =
            basename(
                $_FILES['certificate']['name']
            );


        $extension =
            strtolower(
                pathinfo(
                    $originalName,
                    PATHINFO_EXTENSION
                )
            );


        /*
         * Allowed certificate file types
         */
        $allowedExtensions = [
            'pdf',
            'jpg',
            'jpeg',
            'png'
        ];


        if (
            in_array(
                $extension,
                $allowedExtensions
            )
        ) {

            $newFileName =
                'certificate_' .
                time() .
                '_' .
                preg_replace(
                    '/[^A-Za-z0-9._-]/',
                    '_',
                    $originalName
                );


            move_uploaded_file(
                $_FILES['certificate']['tmp_name'],
                $uploadDirectory .
                $newFileName
            );


            /*
             * Store original filename in session
             */
            $_SESSION['certificate_name'] =
                $originalName;
        }
    }


    /*
     * Tell the page that the profile was saved
     */
    $_SESSION['profile_saved'] = true;


    /*
     * Return to Edit Profile page
     */
    header(
        'Location: ' .
        URLROOT .
        '/index.php?url=vet/editProfile'
    );

    exit;
}
public function addMedicalRecord($petId = null, $appointmentId = null)
{
    if (
        empty($_SESSION['staff_logged_in']) ||
        empty($_SESSION['staff_user_id']) ||
        ($_SESSION['staff_role'] ?? '') !== 'veterinarian'
    ) {
        $this->redirect('staffauth/login');
        return;
    }

    $petId = (int)$petId;
    $appointmentId = (int)($appointmentId ?? 0);

    if ($petId <= 0) {
        die('Invalid pet ID.');
    }

    $petModel = $this->model('Pet');

    $pet = $petModel->getPetByIdForVet($petId);

    if (!$pet) {
        die('Pet not found.');
    }

    $vetId = (int)$_SESSION['staff_user_id'];

// Get this vet's In Progress appointments for this pet
$appointments = $this->appointmentModel
    ->getInProgressAppointmentsForPet($petId, $vetId);

$data = [
    'title' => 'Add Medical Record',

    'pet' => [
        'id' => $pet->pet_id,
        'name' => $pet->name,
        'type' => $pet->species ?? '',
        'breed' => $pet->breed ?? '',
        'owner' => $pet->owner_name ?? ''
    ],
    'appointment_id' => $appointmentId,

    'appointments' => $appointments,
    'error' => ''
];
    $this->view('vet/add-medical-record', $data);
}
public function saveMedicalRecord()
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        $this->redirect('vet/healthRecords');
        return;
    }

    if (
        empty($_SESSION['staff_logged_in']) ||
        empty($_SESSION['staff_user_id']) ||
        ($_SESSION['staff_role'] ?? '') !== 'veterinarian'
    ) {
        $this->redirect('staffauth/login');
        return;
    }
    

   $petId = (int)($_POST['pet_id'] ?? 0);
$vetId = (int)$_SESSION['staff_user_id'];

$appointmentId = (int)($_POST['appointment_id'] ?? 0);

$visitDate = trim($_POST['visit_date'] ?? '');
$diagnosis = trim($_POST['diagnosis'] ?? '');
$treatment = trim($_POST['treatment'] ?? '');
$prescription = trim($_POST['prescription'] ?? '');
$followUpDate = trim($_POST['follow_up_date'] ?? '');
$notes = trim($_POST['notes'] ?? '');
$status = 'Completed';

    if (
        $petId <= 0 ||
        $vetId <= 0 ||
        $visitDate === '' ||
        $diagnosis === '' ||
        $treatment === ''
    ) {
        die('Please fill in all required fields.');
    }

    $visitDateObject = DateTime::createFromFormat(
        '!Y-m-d',
        $visitDate
    );

    if (
        !$visitDateObject ||
        $visitDateObject->format('Y-m-d') !== $visitDate
    ) {
        die('Invalid visit date.');
    }

    if ($visitDate > date('Y-m-d')) {
        die('The visit date cannot be in the future.');
    }

    if ($followUpDate !== '') {
        $followUpObject = DateTime::createFromFormat(
            '!Y-m-d',
            $followUpDate
        );

        if (
            !$followUpObject ||
            $followUpObject->format('Y-m-d') !== $followUpDate
        ) {
            die('Invalid follow-up date.');
        }

        if ($followUpDate < $visitDate) {
            die('The follow-up date cannot be earlier than the visit date.');
        }
    }

    $petModel = $this->model('Pet');

    $pet = $petModel->getPetByIdForVet($petId);

    if (!$pet) {
        die('The selected pet was not found.');
    }

    $recordData = [
    'pet_id' => $petId,
    'vet_id' => $vetId,

    'appointment_id' => $appointmentId,
    'visit_date' => $visitDate,
    'diagnosis' => $diagnosis,
    'treatment' => $treatment,

    'prescription' => $prescription !== ''
        ? $prescription
        : null,

    'follow_up_date' => $followUpDate !== ''
        ? $followUpDate
        : null,

    'notes' => $notes !== ''
        ? $notes
        : null,

    'medicine_name' => trim($_POST['medicine_name'] ?? ''),

    'medicine_dose' => trim($_POST['medicine_dose'] ?? ''),

    'medicine_frequency' => trim($_POST['medicine_frequency'] ?? ''),

    'medicine_duration' => trim($_POST['medicine_duration'] ?? ''),
    'status' => $status
];

    $saved = $this->medicalRecordModel->create($recordData);

    if (!$saved) {
        die('The medical record could not be saved.');
    }
    if ($appointmentId > 0) {
    $this->appointmentModel->markAsCompleted(
        $appointmentId,
        $vetId,
        $petId
    );
}

    header(
        'Location: ' .
        URLROOT .
        '/index.php?url=vet/healthRecordDetails/' .
        $petId
    );

    exit;
}
public function treatmentDetails($recordId)
{
    $recordId = (int)$recordId;

    if ($recordId <= 0) {
        die('Invalid medical record ID.');
    }

    $record = $this->medicalRecordModel->getById($recordId);

    if (!$record) {
        die('Medical record not found.');
    }

    $petObject = $this->petModel->getPetByIdForVet($record->pet_id);

    if (!$petObject) {
        die('Pet not found.');
    }

    $pet = [
        'id' => $petObject->pet_id,
        'name' => $petObject->name,
        'breed' => $petObject->breed,
        'owner' => trim(
            ($petObject->owner_first_name ?? '') . ' ' .
            ($petObject->owner_last_name ?? '')
        )
    ];

    $data = [
        'title' => 'Medical Record Details',
        'record' => $record,
        'pet' => $pet
    ];

    $this->view('vet/treatment-details', $data);
}
public function editMedicalRecord($recordId = null)
{
    $recordId = (int)$recordId;

    if ($recordId <= 0) {
        die('Invalid medical record ID.');
    }

    $record = $this->medicalRecordModel->getById($recordId);

    if (!$record) {
        die('Medical record not found.');
    }

    $petObject = $this->petModel->getPetByIdForVet($record->pet_id);

    if (!$petObject) {
        die('Pet not found.');
    }

    $pet = [
        'id' => $petObject->pet_id,
        'name' => $petObject->name,
        'breed' => $petObject->breed,
        'owner' => trim(
            ($petObject->owner_first_name ?? '') . ' ' .
            ($petObject->owner_last_name ?? '')
        )
    ];

    $this->view('vet/edit-medical-record', [
        'title' => 'Edit Medical Record',
        'record' => $record,
        'pet' => $pet,
        'error' => ''
    ]);
}

public function updateMedicalRecord($recordId = null)
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        die('Invalid request method.');
    }

    $recordId = (int)$recordId;
    $postedRecordId = (int)($_POST['record_id'] ?? 0);
    $petId = (int)($_POST['pet_id'] ?? 0);

    if ($recordId <= 0 || $postedRecordId !== $recordId || $petId <= 0) {
        die('Invalid medical record information.');
    }

    $existingRecord = $this->medicalRecordModel->getById($recordId);

    if (!$existingRecord || (int)$existingRecord->pet_id !== $petId) {
        die('Medical record not found.');
    }

    $status = $_POST['status'] ?? '';

    if (!in_array($status, ['Ongoing', 'Completed'], true)) {
        die('Invalid treatment status.');
    }

    $visitDate = $_POST['visit_date'] ?? '';
    $followUpDate = $_POST['follow_up_date'] ?? '';

    if ($visitDate === '' ||
        strtotime($visitDate) === false ||
        ($followUpDate !== '' && strtotime($followUpDate) === false)) {
        die('Please enter valid dates.');
    }

    if ($followUpDate !== '' && $followUpDate < $visitDate) {
        die('The follow-up date cannot be earlier than the visit date.');
    }

    $data = [
        'record_id' => $recordId,
        'pet_id' => $petId,
        'visit_date' => $visitDate,
        'diagnosis' => trim($_POST['diagnosis'] ?? ''),
        'treatment' => trim($_POST['treatment'] ?? ''),
        'prescription' => trim($_POST['prescription'] ?? ''),
        'follow_up_date' => $followUpDate,
        'notes' => trim($_POST['notes'] ?? ''),
        'medicine_name' => trim($_POST['medicine_name'] ?? ''),
        'medicine_dose' => trim($_POST['medicine_dose'] ?? ''),
        'medicine_frequency' => trim($_POST['medicine_frequency'] ?? ''),
        'medicine_duration' => trim($_POST['medicine_duration'] ?? ''),
        'status' => $status
    ];

    if ($data['diagnosis'] === '' || $data['treatment'] === '') {
        die('Diagnosis and treatment are required.');
    }

    if ($this->medicalRecordModel->update($data)) {
        header(
            'Location: ' . URLROOT .
            '/index.php?url=vet/treatmentDetails/' . $recordId
        );
        exit;
    }

    die('The medical record could not be updated. Please try again.');
}

}