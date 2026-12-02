<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Happy Paws - Schedule</title>

    <!-- Google Font -->
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap"
        rel="stylesheet"
    >

    <!-- Vet Sidebar CSS -->
    <link
        rel="stylesheet"
        href="<?php echo URLROOT; ?>/css/vet-sidebar.css?v=3"
    >

    <!-- Schedule CSS -->
    <link
        rel="stylesheet"
        href="<?php echo URLROOT; ?>/css/vet-schedule.css?v=1001"
    >

    <!-- Staff Header CSS -->
    <link
        rel="stylesheet"
        href="<?php echo URLROOT; ?>/css/shared-staff-header.css"
    >

</head>


<body>

<div class="vet-page">


    <!-- SIDEBAR -->

    <?php require_once APPROOT . '/views/layouts/vet_sidebar.php'; ?>


    <!-- MAIN AREA -->

    <main class="vet-main">


        <!-- TOP HEADER -->

        <?php require APPROOT . '/views/layouts/staff-header.php'; ?>


        <!-- PAGE CONTENT -->

        <section class="schedule-content">


            <!-- PAGE HEADING -->

            <div class="schedule-heading">

                <h1>Schedule</h1>

                <div class="today-box">

                    <span class="today-calendar-icon">▣</span>

                    <div>

                        <small>TODAY</small>

                        <strong>
                            <?php echo date('M d, Y'); ?>
                        </strong>

                    </div>

                </div>

            </div>


            <!-- =================================================
                 SCHEDULE TABS
                 ================================================= -->

            <div class="schedule-tabs">

                <a
                    class="schedule-tab <?php echo (($data['activeTab'] ?? 'my-schedule') === 'my-schedule') ? 'active' : ''; ?>"
                    href="<?php echo URLROOT; ?>/index.php?url=vet/schedule&tab=my-schedule"
                >
                    My Schedule
                </a>


                <a
                    class="schedule-tab <?php echo (($data['activeTab'] ?? '') === 'update-schedule') ? 'active' : ''; ?>"
                    href="<?php echo URLROOT; ?>/index.php?url=vet/schedule&tab=update-schedule"
                >
                    Update Schedule
                </a>

            </div>


            <!-- SUCCESS MESSAGE -->

            <?php if (!empty($data['scheduleMessage'])): ?>

                <div class="schedule-alert success">

                    <?php
                    echo htmlspecialchars($data['scheduleMessage']);
                    ?>

                </div>

            <?php endif; ?>


            <!-- ERROR MESSAGE -->

            <?php if (!empty($data['scheduleError'])): ?>

                <div class="schedule-alert error">

                    <?php
                    echo htmlspecialchars($data['scheduleError']);
                    ?>

                </div>

            <?php endif; ?>


            <!-- =================================================
                 UPDATE SCHEDULE TAB
                 ================================================= -->

            <?php if (($data['activeTab'] ?? 'my-schedule') === 'update-schedule'): ?>


                <?php
                $editing = $data['editingUnavailability'] ?? null;
                ?>


                <section class="update-schedule-panel">


                    <!-- FORM HEADING -->

                    <div class="update-panel-heading">

                        <div>

                            <h2>
                                <?php
                                echo $editing
                                    ? 'Edit Unavailable Time'
                                    : 'Add Unavailable Date & Time';
                                ?>
                            </h2>

                            <p>
                                Set the date and time when you will not be available for appointments.
                            </p>

                        </div>

                    </div>


                    <!-- UNAVAILABILITY FORM -->

                    <form
                        class="unavailability-form"
                        method="POST"
                        action="<?php echo URLROOT; ?>/index.php?url=vet/saveUnavailability"
                    >


                        <input
                            type="hidden"
                            name="unavailability_id"
                            value="<?php echo htmlspecialchars($editing->unavailability_id ?? ''); ?>"
                        >


                        <div class="unavailability-fields">


                            <!-- DATE -->

                            <label>

                                <span>Unavailable Date</span>

                                <input
                                    type="date"
                                    name="unavailable_date"
                                    required
                                    min="<?php echo date('Y-m-d'); ?>"
                                    value="<?php echo htmlspecialchars($editing->unavailable_date ?? ''); ?>"
                                >

                            </label>


                            <!-- START TIME -->

                            <label>

                                <span>Start Time</span>

                                <input
                                    type="time"
                                    name="start_time"
                                    required
                                    value="<?php echo htmlspecialchars(isset($editing->start_time) ? substr($editing->start_time, 0, 5) : ''); ?>"
                                >

                            </label>


                            <!-- END TIME -->

                            <label>

                                <span>End Time</span>

                                <input
                                    type="time"
                                    name="end_time"
                                    required
                                    value="<?php echo htmlspecialchars(isset($editing->end_time) ? substr($editing->end_time, 0, 5) : ''); ?>"
                                >

                            </label>


                            <!-- REASON -->

                            <label class="reason-field">

                                <span>Reason</span>

                                <input
                                    type="text"
                                    name="reason"
                                    maxlength="255"
                                    required
                                    placeholder="e.g. Personal appointment, Sick leave"
                                    value="<?php echo htmlspecialchars($editing->reason ?? ''); ?>"
                                >

                            </label>


                        </div>


                        <!-- BUTTONS -->

                        <div class="unavailability-actions">

                            <button
                                type="submit"
                                class="save-unavailability-btn"
                            >

                                <?php
                                echo $editing
                                    ? 'Update Unavailability'
                                    : 'Save Unavailability';
                                ?>

                            </button>


                            <?php if ($editing): ?>

                                <a
                                    class="cancel-edit-btn"
                                    href="<?php echo URLROOT; ?>/index.php?url=vet/schedule&tab=update-schedule"
                                >
                                    Cancel
                                </a>

                            <?php endif; ?>

                        </div>


                    </form>


                    <!-- =================================================
                         EXISTING UNAVAILABLE DATES
                         ================================================= -->

                    <div class="existing-unavailability">


                        <h2>Existing Unavailable Dates</h2>


                        <?php if (!empty($data['unavailability'])): ?>


                            <div class="unavailability-table-wrap">


                                <table class="unavailability-table">


                                    <thead>

                                        <tr>

                                            <th>Date</th>

                                            <th>Start Time</th>

                                            <th>End Time</th>

                                            <th>Reason</th>

                                            <th>Action</th>

                                        </tr>

                                    </thead>


                                    <tbody>


                                        <?php foreach ($data['unavailability'] as $item): ?>


                                            <tr>


                                                <td>

                                                    <?php
                                                    echo htmlspecialchars(
                                                        date(
                                                            'M d, Y',
                                                            strtotime($item->unavailable_date)
                                                        )
                                                    );
                                                    ?>

                                                </td>


                                                <td>

                                                    <?php
                                                    echo htmlspecialchars(
                                                        date(
                                                            'h:i A',
                                                            strtotime($item->start_time)
                                                        )
                                                    );
                                                    ?>

                                                </td>


                                                <td>

                                                    <?php
                                                    echo htmlspecialchars(
                                                        date(
                                                            'h:i A',
                                                            strtotime($item->end_time)
                                                        )
                                                    );
                                                    ?>

                                                </td>


                                                <td>

                                                    <?php
                                                    echo htmlspecialchars($item->reason);
                                                    ?>

                                                </td>


                                                <td>

                                                    <a
                                                        class="edit-unavailability-link"
                                                        href="<?php echo URLROOT; ?>/index.php?url=vet/schedule&tab=update-schedule&edit_unavailability=<?php echo (int)$item->unavailability_id; ?>"
                                                    >
                                                        Edit
                                                    </a>

                                                </td>


                                            </tr>


                                        <?php endforeach; ?>


                                    </tbody>


                                </table>


                            </div>


                        <?php else: ?>


                            <p class="empty-unavailability">

                                You have not added any unavailable dates yet.

                            </p>


                        <?php endif; ?>


                    </div>


                </section>


            <?php else: ?>


                <!-- =================================================
                     MY SCHEDULE TAB
                     ================================================= -->


                <div class="schedule-grid">


                    <!-- APPOINTMENTS -->

                    <section class="appointments-card">


                        <div class="appointments-header">


                            <div>

                                <h2>
                                    Appointments for Selected Date
                                </h2>

                                <p id="selected-date-text"></p>

                            </div>


                            <div class="appointment-total">

                                Total:

                                <strong id="appointment-total">
                                    0
                                </strong>

                            </div>


                        </div>


                        <div class="appointments-divider"></div>


                        <!-- APPOINTMENT LIST -->

                        <div
                            class="appointment-list"
                            id="appointment-list"
                        >

                            <!-- Appointment cards are built by vet-schedule.js -->

                        </div>


                    </section>



                    <!-- CALENDAR -->

                    <section class="calendar-card">


                        <!-- CALENDAR HEADER -->

                        <div class="calendar-header">


                            <button
                                type="button"
                                class="calendar-arrow"
                                id="previous-month"
                            >
                                ‹
                            </button>


                            <h2 id="calendar-month">
                                October 2027
                            </h2>


                            <button
                                type="button"
                                class="calendar-today"
                                id="calendar-today"
                            >
                                Today
                            </button>


                            <button
                                type="button"
                                class="calendar-arrow"
                                id="next-month"
                            >
                                ›
                            </button>


                        </div>



                        <!-- WEEK DAYS -->

                        <div class="calendar-weekdays">

                            <span>S</span>

                            <span>M</span>

                            <span>T</span>

                            <span>W</span>

                            <span>T</span>

                            <span>F</span>

                            <span>S</span>

                        </div>



                        <!-- CALENDAR DAYS -->

                        <div
                            class="calendar-days"
                            id="calendar-days"
                        >

                        </div>



                        <!-- CALENDAR LEGEND -->

                        <div class="calendar-divider"></div>


                        <div class="calendar-legend">


                            <div class="legend-item">

                                <span class="legend-dot available"></span>

                                <span>Available</span>

                            </div>


                            <div class="legend-item">

                                <span class="legend-dot busy"></span>

                                <span>Busy</span>

                            </div>


                            <div class="legend-item">

                                <span class="legend-dot booked"></span>

                                <span>Fully Booked</span>

                            </div>


                        </div>


                        <div class="no-appointments-legend">

                            <span class="legend-dot no-appointments"></span>

                            <span>No Appts</span>

                        </div>


                    </section>


                </div>


            <?php endif; ?>


        </section>


    </main>


</div>



<!-- =========================================================
     JAVASCRIPT
     ========================================================= -->

<script>

    // Appointments of the logged-in veterinarian

    window.vetAppointments = <?php

        echo json_encode(
            $data['appointmentsByDate'] ?? new stdClass(),

            JSON_HEX_TAG |
            JSON_HEX_AMP |
            JSON_HEX_APOS |
            JSON_HEX_QUOT
        );

    ?>;

</script>


<script src="<?php echo URLROOT; ?>/js/vet-schedule.js"></script>


</body>

</html>