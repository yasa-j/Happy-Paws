<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Happy Paws - Vet Dashboard</title>

    <link rel="stylesheet"
          href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">

    <!-- Vet Sidebar CSS -->
    <link rel="stylesheet"
          href="<?php echo URLROOT; ?>/css/vet-sidebar.css?v=3">

<!-- staff header CSS -->
 <link
    rel="stylesheet"
    href="<?php echo URLROOT; ?>/css/shared-staff-header.css"
>
   <!-- Vet Dashboard CSS -->
<link rel="stylesheet"
      href="<?php echo URLROOT; ?>/css/vet-dashboard.css?v=3">
</head>

<body>

<div class="vet-layout">

    <!-- ================= VET SIDEBAR ================= -->

    <?php require_once APPROOT . '/views/layouts/vet_sidebar.php'; ?>


    <!-- ================= MAIN CONTENT ================= -->

    <main class="vet-dashboard-content">


        <!-- ================= HEADER ================= -->

        <?php require APPROOT . '/views/layouts/staff-header.php'; ?>


        <!-- ================= WELCOME ================= -->

        <section class="welcome-section">

            <div>

                <h1>
    Welcome Back, Dr. <?= htmlspecialchars($data['vetName']) ?>
</h1>

            </div>


            <div class="today-box">

                <span class="calendar-icon">□</span>

                <div>

                    <small>TODAY</small>

                    <strong>
    <?= htmlspecialchars($data['todayDate']) ?>
</strong>

                </div>

            </div>

        </section>
<!-- ================= DASHBOARD CHARTS ================= -->

<?php
    $appointmentTotal = (int)($data['totalToday'] ?? 0);
    $completedCount = (int)($data['completedToday'] ?? 0);
    $pendingCount = (int)($data['pendingToday'] ?? 0);

    $appointmentDenominator = $completedCount + $pendingCount;

    $completedPercent = $appointmentDenominator > 0
        ? ($completedCount / $appointmentDenominator) * 100
        : 0;

    $pendingPercent = $appointmentDenominator > 0
        ? ($pendingCount / $appointmentDenominator) * 100
        : 0;

    $ratingCounts = $data['ratingCounts'] ?? [
        5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0
    ];

    $totalReviews = (int)($data['totalReviews'] ?? 0);

    $ratingColors = [
        5 => '#07865D',
        4 => '#8DDEA0',
        3 => '#F3E66B',
        2 => '#F5A623',
        1 => '#E84545'
    ];

    $ratingGradientParts = [];
    $ratingLegend = [];
    $ratingOffset = 0;

    foreach ([5, 4, 3, 2, 1] as $star) {

        $count = (int)($ratingCounts[$star] ?? 0);

        $percent = $totalReviews > 0
            ? ($count / $totalReviews) * 100
            : 0;

        $ratingLegend[$star] = [
            'count' => $count,
            'percent' => $percent
        ];

        if ($percent > 0) {

            $nextOffset = $ratingOffset + $percent;

            $ratingGradientParts[] =
                $ratingColors[$star] . ' ' .
                number_format($ratingOffset, 3, '.', '') . '% ' .
                number_format($nextOffset, 3, '.', '') . '%';

            $ratingOffset = $nextOffset;
        }
    }

    $ratingGradient = $totalReviews > 0
        ? 'conic-gradient(' . implode(', ', $ratingGradientParts) . ')'
        : 'conic-gradient(#E8EFED 0% 100%)';
?>

<section class="dashboard-chart-grid">

    <!-- Today's Appointments Chart -->

    <article class="dashboard-chart-card">

        <h2 class="chart-card-title">
            <span class="chart-title-icon">▦</span>
            Today's Appointments
        </h2>

        <div class="chart-content">

            <div
                class="donut-chart appointment-donut"
                style="--completed-percent: <?= number_format($completedPercent, 3, '.', '') ?>%;"
            >

                <div class="donut-center">

                    <strong><?= $appointmentTotal ?></strong>

                    <span>Total</span>
                    <span>Appointments</span>

                </div>

            </div>

            <div class="chart-legend appointment-legend">

                <div class="legend-row">

                    <span class="legend-dot completed-dot"></span>

                    <span>Completed</span>

                    <strong><?= $completedCount ?></strong>

                    <small>
                        <?= number_format($completedPercent, 0) ?>%
                    </small>

                </div>

                <div class="legend-row">

                    <span class="legend-dot pending-dot"></span>

                    <span>Pending</span>

                    <strong><?= $pendingCount ?></strong>

                    <small>
                        <?= number_format($pendingPercent, 0) ?>%
                    </small>

                </div>

            </div>

        </div>

    </article>


    <!-- Ratings Chart -->

    <article class="dashboard-chart-card">

        <h2 class="chart-card-title">

            <span class="chart-title-icon rating-title-icon">★</span>

            Ratings

        </h2>

        <div class="chart-content">

            <div
                class="donut-chart rating-donut"
                style="background: <?= htmlspecialchars($ratingGradient, ENT_QUOTES, 'UTF-8') ?>;"
            >

                <div class="donut-center">

                    <strong>
                        <?= htmlspecialchars($data['averageRating']) ?><small>/5</small>
                    </strong>

                    <span>Average</span>
                    <span>Rating</span>

                </div>

            </div>


            <div class="chart-legend rating-legend">

                <?php foreach ([5, 4, 3, 2, 1] as $star): ?>

                    <div class="legend-row">

                        <span
                            class="legend-dot"
                            style="background: <?= $ratingColors[$star] ?>;"
                        ></span>

                        <span>
                            <?= $star ?>
                            <?= $star === 1 ? 'Star' : 'Stars' ?>
                        </span>

                        <strong>
                            <?= $ratingLegend[$star]['count'] ?>
                        </strong>

                        <small>
                            <?= number_format($ratingLegend[$star]['percent'], 0) ?>%
                        </small>

                    </div>

                <?php endforeach; ?>

            </div>

        </div>

    </article>

    <!-- WEEKLY SCHEDULE CHART -->

<article class="dashboard-chart-card weekly-chart-card">

    <h2 class="chart-card-title">

        <span class="chart-title-icon">▥</span>

        Weekly Schedule

    </h2>

    <div class="weekly-chart-container">

        <canvas id="weeklyScheduleChart"></canvas>

    </div>

</article>

</section>

        <!-- ================= LOWER CONTENT ================= -->

        <section class="dashboard-columns">


            <!-- ================= TODAY'S SCHEDULE ================= -->

            <div class="schedule-card">


                <!-- Card Header -->

                <div class="card-header">

                    <h2>Today's Schedule</h2>

                    <a href="<?php echo URLROOT; ?>/index.php?url=vet/schedule">
                        View Full →
                    </a>

                </div>


                <!-- Table Header -->

                <div class="schedule-header">

                    <span>TIME</span>

                    <span>PATIENT</span>

                    <span>TYPE</span>

                    <span>ACTION</span>

                </div>

                <?php if (!empty($data['todayAppointments'])): ?>

    <?php foreach ($data['todayAppointments'] as $appointment): ?>

        <div class="schedule-row">

            <div class="appointment-time">
                <?= date(
                    'h:i A',
                    strtotime($appointment->appointment_time)
                ) ?>
            </div>

            <div class="patient-info">

                <div class="patient-image">
                    <?= strtolower($appointment->species) === 'cat' ? '🐈' : '🐕' ?>
                </div>

                <div>

                    <strong>
                        <?= htmlspecialchars($appointment->pet_name) ?>
                    </strong>

                    <span>
                        Owner:
                        <?= htmlspecialchars(
                            $appointment->owner_first_name . ' ' .
                            $appointment->owner_last_name
                        ) ?>
                    </span>

                </div>

            </div>

            <div class="appointment-type">

                <?= htmlspecialchars(
                    $appointment->service_name
                    ?: $appointment->reason
                    ?: 'General Checkup'
                ) ?>

            </div>

            <div class="action-icon">
                ◉
            </div>

        </div>

    <?php endforeach; ?>

<?php else: ?>

    <div class="schedule-row">
        <p style="padding:20px;">
            No appointments scheduled for today.
        </p>
    </div>

<?php endif; ?>


            </div>


            <!-- ================= RIGHT COLUMN ================= -->

            <div class="right-column">


                <!-- ================= UP NEXT ================= -->

                <div class="up-next-card">


                    <h2>
                        ◷ &nbsp;Up Next
                    </h2>

                    <?php if (!empty($data['upNext'])): ?>

    <?php foreach ($data['upNext'] as $appointment): ?>

        <div class="up-next-item">

            <div class="time-box">

                <strong>
                    <?= date(
                        'h:i',
                        strtotime($appointment->appointment_time)
                    ) ?>
                </strong>

                <span>
                    <?= date(
                        'A',
                        strtotime($appointment->appointment_time)
                    ) ?>
                </span>

            </div>

            <div>

                <strong>
                    <?= htmlspecialchars($appointment->pet_name) ?>

                    <small>
                        (<?= htmlspecialchars($appointment->breed ?? $appointment->species) ?>)
                    </small>
                </strong>

                <span class="follow-up">
                    ●
                    <?= htmlspecialchars(
                        $appointment->service_name
                        ?: $appointment->reason
                        ?: $appointment->status
                    ) ?>
                </span>

            </div>

        </div>

    <?php endforeach; ?>

<?php else: ?>

    <p style="padding:15px;">
        No upcoming appointments.
    </p>

<?php endif; ?>


                </div>


                <!-- ================= RECENT RECORDS ================= -->

                <div class="recent-records-card">


                    <h2>
                        ↶ &nbsp;Recent Records
                    </h2>

                    <?php if (!empty($data['recentRecords'])): ?>

    <?php foreach ($data['recentRecords'] as $record): ?>

        <div class="record-item">

            <div class="record-image">
                <?= strtolower($record->species) === 'cat' ? '🐱' : '🐶' ?>
            </div>

            <div>

                <strong>
                    <?= htmlspecialchars($record->pet_name) ?>
                </strong>

                <span>
                    <?= htmlspecialchars($record->species) ?>
                    ·
                    <?= date(
                        'M d, Y',
                        strtotime($record->created_at)
                    ) ?>
                </span>

            </div>

            <a href="<?= URLROOT ?>/index.php?url=vet/treatmentDetails/<?= (int)$record->record_id ?>">
                □
            </a>

        </div>

    <?php endforeach; ?>

<?php else: ?>

    <p style="padding:15px;">
        No recent medical records found.
    </p>

<?php endif; ?>


                    <!-- View All -->

                    <a
                        href="<?php echo URLROOT; ?>/index.php?url=vet/healthRecords"
                        class="view-patients"
                    >
                        View All Patients
                    </a>


                </div>


            </div>


        </section>


    </main>

</div>

<!-- Chart.js library -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<!-- Pass weekly appointment data from PHP to JavaScript -->
<script>
    window.weeklyScheduleData = <?= json_encode(
        $data['weeklyCounts'] ?? [0, 0, 0, 0, 0, 0, 0]
    ) ?>;
</script>
<script src="<?php echo URLROOT; ?>/js/vet-dashboard.js"></script>
</body>

</html>