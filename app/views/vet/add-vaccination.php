<?php

$pet = $data['pet'] ?? [
    'id' => 1,
    'name' => 'Luna',
    'type' => 'Cat',
    'breed' => 'Persian Cat',
    'gender' => 'Female',
    'owner' => 'Emily Tan',
    'age' => '3 Years',
    'weight' => '4.2 kg'
];

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Add Vaccination Record - Happy Paws</title>


    <!-- Google Font -->

    <link
        rel="stylesheet"
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap"
    >


    <!-- Existing Vet Sidebar -->

    <link
        rel="stylesheet"
       href="<?php echo URLROOT; ?>/css/vet-sidebar.css?v=3">


    <!-- Add Vaccination CSS -->

    <link
        rel="stylesheet"
        href="<?php echo URLROOT; ?>/css/vet-add-vaccination.css?v=1000">
        
    <!-- staff header CSS -->
     <link
    rel="stylesheet"
    href="<?php echo URLROOT; ?>/css/shared-staff-header.css"
>

</head>


<body>


<div class="vet-page">


    <!-- =====================================================
         SIDEBAR
         ===================================================== -->

    <?php
    require_once APPROOT . '/views/layouts/vet_sidebar.php';
    ?>


    <!-- =====================================================
         MAIN CONTENT
         ===================================================== -->

    <main class="vet-main">


        <!-- =================================================
             TOP HEADER
             ================================================= -->

        <?php require APPROOT . '/views/layouts/staff-header.php'; ?>

        <!-- =================================================
             PAGE
             ================================================= -->

        <section class="vaccination-page">


            <!-- =================================================
                 PAGE HEADER
                 ================================================= -->

            <div class="vaccination-page-header">


                <!-- LEFT -->

                <div class="vaccination-heading">



                    <div>


                        <div class="vaccination-label">
                            IMMUNIZATION FORM
                        </div>


                        <h1>
                            Add Vaccination Record
                        </h1>


                        <p>

                            Pet:
                            <strong>
                                <?php echo htmlspecialchars($pet['name']); ?>
                            </strong>

                            <span>•</span>

                            Species:
                            <?php echo htmlspecialchars($pet['type']); ?>

                            <span>•</span>

                            Breed:
                            <?php echo htmlspecialchars($pet['breed']); ?>

                            <span>•</span>

                            Owner:
                            <?php echo htmlspecialchars($pet['owner']); ?>

                        </p>


                    </div>

                </div>

            </div>



            <!-- =================================================
                 FORM CARD
                 ================================================= -->

            <div class="vaccination-form-card">


                <!-- =================================================
                     FORM TITLE
                     ================================================= -->

                <div class="form-heading">


                    <div class="form-icon">
                        💉
                    </div>


                    <div>

                        <h2>
                            Vaccination Information
                        </h2>


                        <p>
                            Enter the details of the vaccination
                            administered to
                            <?php echo htmlspecialchars($pet['name']); ?>
                            for veterinary audit and owner wellness logs.
                        </p>

                    </div>


                </div>



                <!-- =================================================
                     FORM
                     ================================================= -->

                <form
                    id="vaccination-form"
                    method="POST"
                    action="<?php echo URLROOT; ?>/index.php?url=vet/saveVaccination"
                >


                    <!-- Pet ID -->

                    <input
                        type="hidden"
                        name="pet_id"
                        value="<?php echo htmlspecialchars($pet['id']); ?>"
                    >
                    <input type="hidden"
       name="appointment_id"
       value="<?= (int)($data['appointment_id'] ?? 0) ?>">



                    <!-- ROW 1 -->

<div class="form-grid">

    <!-- VACCINE NAME -->

<div class="form-group">

    <label for="vaccine_id">
        Vaccine Name <span>*</span>
    </label>

    <div class="select-wrapper">

        <select id="vaccine_id" name="vaccine_id">

            <option value="">Select registered vaccine</option>

            <?php foreach (($data['availableVaccines'] ?? []) as $vaccine): ?>

                <option
                    value="<?= (int)$vaccine->vaccine_id ?>"
                    data-category="<?= htmlspecialchars($vaccine->category) ?>"
                    <?= (
                        !empty($data['selectedVaccine']) &&
                        (int)$data['selectedVaccine']->vaccine_id === (int)$vaccine->vaccine_id
                    ) ? 'selected' : '' ?>
                >

                    <?= htmlspecialchars($vaccine->vaccine_name) ?>

                </option>

            <?php endforeach; ?>

            <option value="other">Other / Not in Catalog</option>

        </select>

        <span class="select-arrow">⌄</span>

    </div>

</div>

<div
    class="form-group"
    id="other-vaccine-group"
    hidden
>

    <label for="other_vaccine_name">
        Enter Vaccine Name <span>*</span>
    </label>

    <input
        type="text"
        id="other_vaccine_name"
        name="other_vaccine_name"
        placeholder="Enter vaccine name"
        disabled
    >

</div>


   <!-- REGISTERED VACCINE TYPE -->

<div
    class="form-group"
    id="catalog-type-group"
>

    <label for="vaccination_type_display">
        Vaccine Type
    </label>

    <input
        type="text"
        id="vaccination_type_display"
        readonly
    >

    <input
        type="hidden"
        id="vaccination_type"
        name="vaccination_type"
    >

</div>


<!-- MANUAL VACCINE TYPE -->

<div
    class="form-group"
    id="manual-type-group"
    hidden
>

    <label for="manual_vaccination_type">
        Vaccine Type <span>*</span>
    </label>

    <select
        id="manual_vaccination_type"
        name="manual_vaccination_type"
        disabled
    >

        <option value="">Select type</option>

        <option value="Core">Core</option>

        <option value="Non-Core">Non-Core</option>

        <option value="Other">Other</option>

    </select>

</div>

<div class="form-group">

    <label for="dose_number">
        Dose Number <span>*</span>
    </label>

    <input
        type="number"
        id="dose_number"
        name="dose_number"
        min="1"
        value="<?= (int)($data['selectedDose'] ?? 1) ?>"
        required
    >

    <small class="field-error"></small>

</div>


    <!-- Manufacturer -->

    <div class="form-group">

        <label for="manufacturer">
            Manufacturer
        </label>

        <input
            type="text"
            id="manufacturer"
            name="manufacturer"
            placeholder="e.g. Zoetis, Merck, Boehringer Ingelheim"
        >

    </div>

</div>



                    <!-- =================================================
                         ROW 2
                         ================================================= -->

                    <div class="form-grid">


                        <!-- Date Given -->

                        <div class="form-group">


                            <label for="date_given">

                                Date Given

                                <span>*</span>

                            </label>


                            <input
                                type="date"
                                id="date_given"
                                name="date_given"
                                required
                            >


                            <small class="field-error"></small>


                        </div>



                        <!-- Next Due -->

                       <div class="form-group">

    <label for="next_due_date">
        Next Due Date
    </label>

    <input
        type="date"
        id="next_due_date"
        name="next_due_date"
    >

    <small>
        Automatically calculated for scheduled vaccines.
        For manual vaccines, enter a date if another vaccination is required.
    </small>

</div>


                    </div>



                    <!-- ROW 3 -->

<div class="form-grid">

    <!-- Status -->

    <div class="form-group">

        <label for="status">
            Status
            <span>*</span>
        </label>

        <div class="select-wrapper">

            <select
                id="status"
                name="status"
                required
            >

                <option value="Completed">
                    Completed
                </option>

            </select>

            <span class="select-arrow">⌄</span>

        </div>

    </div>

</div>



                    <!-- =================================================
                         NOTES
                         ================================================= -->

                    <div class="form-group full-width">


                        <div class="label-with-info">


                            <label for="notes">
                                Administering Notes
                            </label>


                            <span id="notes-counter">
                                0/500
                            </span>


                        </div>


                        <textarea
                            id="notes"
                            name="notes"
                            maxlength="500"
                            rows="4"
                            placeholder="Enter any additional notes (e.g. reaction, injection site, remarks, patient behavior, etc.)"
                        ></textarea>


                    </div>



                    <!-- =================================================
                         ACTION BUTTONS
                         ================================================= -->

                    <div class="form-actions">


                        <a
                            href="<?php echo URLROOT; ?>/index.php?url=vet/healthRecordDetails/<?php echo $pet['id']; ?>"
                            class="cancel-button"
                        >
                            Cancel
                        </a>


                        <button
                            type="submit"
                            class="save-vaccination-button"
                        >

                            <span>
                                ✓
                            </span>

                            Save Vaccination

                        </button>


                    </div>


                </form>


            </div>


        </section>


    </main>


</div>



<!-- =========================================================
     JAVASCRIPT
     ========================================================= -->

<script>
document.addEventListener('DOMContentLoaded', function () {

    const vaccineSelect = document.getElementById('vaccine_id');

    const otherGroup = document.getElementById('other-vaccine-group');

    const otherInput = document.getElementById('other_vaccine_name');

    function updateVaccineSelection() {

        if (vaccineSelect.value === 'other') {

            otherGroup.hidden = false;

            otherInput.disabled = false;

            otherInput.required = true;

        } else {

            otherGroup.hidden = true;

            otherInput.disabled = true;

            otherInput.required = false;

            otherInput.value = '';
        }
    }

    vaccineSelect.addEventListener(
        'change',
        updateVaccineSelection
    );

    updateVaccineSelection();

});
</script>

<script
    src="<?php echo URLROOT; ?>/js/vet-add-vaccination.js?v=4"
></script>


</body>

</html>