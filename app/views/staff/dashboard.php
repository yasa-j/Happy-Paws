<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Happy Paws | Receptionist Dashboard</title>

    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap">
    <link rel="stylesheet" href="<?php echo URLROOT; ?>/css/staff-common.css">
    <link rel="stylesheet" href="<?php echo URLROOT; ?>/css/staff-dashboard.css?v=5">
    <link rel="stylesheet" href="<?php echo URLROOT; ?>/css/shared-staff-header.css">
    <link rel="stylesheet" href="<?php echo URLROOT; ?>/css/vet-sidebar.css">
</head>
<body>

<div class="staff-layout">

    <!-- Existing sidebar: do not change -->
    <?php require_once APPROOT . '/views/layouts/staff_sidebar.php'; ?>

    <!-- Main area: existing header + dashboard -->
    <div class="staff-main-area">

        <!-- Existing header: do not change -->
        <?php require_once APPROOT . '/views/layouts/staff-header.php'; ?>

        <main class="staff-dashboard-content">

            <!-- Welcome heading -->
            <div class="dashboard-heading">

                <div>
                    <h1>Welcome Back, Emily!</h1>

                </div>

                <div class="date-box">
                    <span>▣</span>
                    Monday, Oct 25th 2027
                </div>

            </div>

            


            <section class="stats-grid" aria-label="Clinic summary">
                <article class="summary-card">
                    <div class="summary-card-top">
                        <div>
                            <p class="summary-label">TODAY'S APPOINTMENTS</p>
                            <h2><?php echo (int)($data['todayAppointments'] ?? 0); ?></h2>
                            <p class="summary-note">Scheduled for today</p>
                        </div>
                        <div class="summary-icon icon-teal">▦</div>
                    </div>
                    <a href="<?php echo URLROOT; ?>/index.php?url=staff/appointments">View schedule <span>→</span></a>
                </article>

                <article class="summary-card">
                    <div class="summary-card-top">
                        <div>
                            <p class="summary-label">WALK-INS</p>
                            <h2 class="green-number"><?php echo (int)($data['todayWalkIns'] ?? 0); ?></h2>
                            <p class="summary-note">Walk-in registrations today</p>
                        </div>
                        <div class="summary-icon icon-green">♙+</div>
                    </div>
                    <a href="<?php echo URLROOT; ?>/index.php?url=staff/walkin">Register walk-in <span>→</span></a>
                </article>

                <article class="summary-card">
                    <div class="summary-card-top">
                        <div>
                            <p class="summary-label">PAYMENTS TODAY</p>
                            <h2 class="orange-number">3</h2>
                            <p class="summary-note">Payments completed</p>
                        </div>
                        <div class="summary-icon icon-orange">▱</div>
                    </div>
                    <a href="<?php echo URLROOT; ?>/index.php?url=staff/billing">View billing <span>→</span></a>
                </article>

                <article class="summary-card">
                    <div class="summary-card-top">
                        <div>
                            <p class="summary-label">NEW CLIENTS</p>
                            <h2 class="blue-number">5</h2>
                            <p class="summary-note">Registered this week</p>
                        </div>
                        <div class="summary-icon icon-blue">♙+</div>
                    </div>
                    <a href="<?php echo URLROOT; ?>/index.php?url=staff/clients">View clients <span>→</span></a>
                </article>
            </section>

            <section class="dashboard-charts">
                <article class="dashboard-panel weekly-panel">
                    <div class="panel-heading">
                        <div>
                            <h2><span class="heading-symbol">▥</span> Weekly Appointments</h2>
                            <p>Appointment activity throughout the week</p>
                        </div>
                        <span class="period-pill">This Week</span>
                    </div>
<?php
$weekly = $data['weeklyAppointments'] ?? [0, 0, 0, 0, 0, 0, 0];

$days = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
?>

<div class="bar-chart">

    <div class="chart-y-labels">
        <span>20</span>
        <span>15</span>
        <span>10</span>
        <span>5</span>
        <span>0</span>
    </div>

    <div class="chart-plot">

        <div class="chart-gridline grid-20"></div>
        <div class="chart-gridline grid-15"></div>
        <div class="chart-gridline grid-10"></div>
        <div class="chart-gridline grid-5"></div>
        <div class="chart-gridline grid-0"></div>

        <?php foreach ($weekly as $index => $count): ?>

            <?php
            $count = (int)$count;
            $height = min(100, ($count / 20) * 100);

            $barClass = ($index % 2 === 1) ? 'bar-dark' : 'bar-light';

            if ($index === 5) {
                $barClass = 'bar-pale';
            }

            if ($index === 6) {
                $barClass = 'bar-paler';
            }
            ?>

            <div class="bar-column">

                <span class="bar-value">
                    <?php echo $count; ?>
                </span>

                <?php if ($count > 0): ?>

    <div class="bar <?php echo $barClass; ?>"
         style="--bar-height: <?php echo $height; ?>%">
    </div>

<?php endif; ?>

                <span class="bar-day">
                    <?php echo $days[$index]; ?>
                </span>

            </div>

        <?php endforeach; ?>

    </div>
</div>
                    
</article>

                <article class="dashboard-panel status-panel">
                    <div class="panel-heading">
                        <div>
                            <h2><span class="heading-symbol">◷</span> Appointment Status</h2>
                            <p>Overview of appointment progress</p>
                        </div>
                    </div>
                    <?php
$statuses = $data['appointmentStatuses'] ?? [];

$confirmed = (int)($statuses['Confirmed'] ?? 0);
$pending = (int)($statuses['Pending'] ?? 0);
$completed = (int)($statuses['Completed'] ?? 0);

$total = $confirmed + $pending + $completed;

$confirmedPercent = $total > 0 ? ($confirmed / $total) * 100 : 0;
$pendingPercent = $total > 0 ? ($pending / $total) * 100 : 0;
$completedPercent = $total > 0 ? ($completed / $total) * 100 : 0;
?>

<div class="status-chart-content">

    <div class="donut-chart"
     style="background: conic-gradient(
        #00766f 0% <?php echo $confirmedPercent; ?>%,
        #e99127 <?php echo $confirmedPercent; ?>% <?php echo $confirmedPercent + $pendingPercent; ?>%,
        #69b9ad <?php echo $confirmedPercent + $pendingPercent; ?>% 100%
     );"
     role="img"
     aria-label="<?php echo $total; ?> appointments">

        <div class="donut-hole">
            <strong><?php echo $total; ?></strong>
            <span>Appointments</span>
        </div>

    </div>

    <div class="status-legend">

        <div>
            <span class="legend-dot confirmed-dot"></span>
            <span>Confirmed</span>
            <strong><?php echo $confirmed; ?></strong>
            <small><?php echo round($confirmedPercent); ?>%</small>
        </div>

        <div>
            <span class="legend-dot pending-dot"></span>
            <span>Pending</span>
            <strong><?php echo $pending; ?></strong>
            <small><?php echo round($pendingPercent); ?>%</small>
        </div>

        <div>
            <span class="legend-dot completed-dot"></span>
            <span>Completed</span>
            <strong><?php echo $completed; ?></strong>
            <small><?php echo round($completedPercent); ?>%</small>
        </div>

    </div>

</div>
                </article>
            </section>

            <section class="dashboard-panel recent-panel">
                <div class="recent-heading">
                    <div>
                        <h2>Recent Appointments</h2>
                        <p>Keep track of today's patient visits</p>
                    </div>
                    <a href="<?php echo URLROOT; ?>/index.php?url=staff/appointments">View All →</a>
                </div>

                <div class="appointments-table-wrap">
                    <table class="appointments-table">
                        <thead>
                            <tr>
                                <th>TIME</th>
                                <th>PATIENT</th>
                                <th>OWNER</th>
                                <th>VISIT TYPE</th>
                                <th>STATUS</th>
                            </tr>
                        </thead>
                        <tbody>

<?php if (!empty($data['recentAppointments'])): ?>

    <?php foreach ($data['recentAppointments'] as $appointment): ?>

        <?php
        $time = date('h:i A', strtotime($appointment->appointment_time));

        $status = strtolower($appointment->status);

        $statusClass = '';

        if ($status === 'confirmed') {
            $statusClass = 'confirmed-tag';
        } elseif ($status === 'pending') {
            $statusClass = 'pending-tag';
        } elseif ($status === 'completed') {
            $statusClass = 'completed-tag';
        }

        $service = strtolower($appointment->service_name ?? '');

        $visitClass = 'checkup-tag';

        if (strpos($service, 'vaccin') !== false) {
            $visitClass = 'vaccination-tag';
        } elseif (strpos($service, 'consult') !== false) {
            $visitClass = 'consultation-tag';
        }

        $petIcon = strtolower($appointment->species ?? '') === 'cat'
            ? '🐱'
            : '🐶';

        $avatarClass = strtolower($appointment->species ?? '') === 'cat'
            ? 'cat-avatar'
            : 'dog-avatar';
        ?>

        <tr>

            <td>
                <?php echo htmlspecialchars($time); ?>
            </td>

            <td>
                <span class="pet-avatar <?php echo $avatarClass; ?>">
                    <?php echo $petIcon; ?>
                </span>

                <strong>
                    <?php echo htmlspecialchars($appointment->pet_name); ?>
                </strong>
            </td>

            <td>
                <?php echo htmlspecialchars($appointment->owner_name); ?>
            </td>

            <td>
                <span class="visit-tag <?php echo $visitClass; ?>">
                    <?php echo htmlspecialchars($appointment->service_name ?? 'General Visit'); ?>
                </span>
            </td>

            <td>
                <span class="status-tag <?php echo $statusClass; ?>">
                    <i></i>
                    <?php echo htmlspecialchars($appointment->status); ?>
                </span>
            </td>

        </tr>

    <?php endforeach; ?>

<?php else: ?>

    <tr>
        <td colspan="5">No recent appointments found.</td>
    </tr>

<?php endif; ?>

</tbody>
                    </table>
                </div>
            </section>
        </main>
    </div>

    <!-- Reuse your existing sidebar. Do not replace this file. -->
    <?php require_once APPROOT . '/views/layouts/staff_sidebar.php'; ?>
</div>

</body>
</html>
