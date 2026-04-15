<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>

<aside class="sidebar-left border-right bg-white shadow" id="leftSidebar" data-simplebar>
    <a href="#" class="btn collapseSidebar toggle-btn d-lg-none text-muted ml-2 mt-3" data-toggle="toggle">
        <i class="fe fe-x"><span class="sr-only"></span></i>
    </a>

    <!-- Brand / Company Name -->
    <div class="sidebar-brand text-center py-4">
        <a class="navbar-brand d-block" href="dashboard.php">
            <h3 class="mb-0 text-primary fw-bold"><?php echo htmlspecialchars($sys_name); ?></h3>
            <small class="text-muted text-uppercase fw-600" style="font-size: 0.65rem; letter-spacing: 1px;">HR
                Dashboard</small>
        </a>
    </div>

    <nav class="vertnav navbar navbar-light">
        <p class="text-muted nav-heading mt-4 mb-1">
            <span>Main Navigation</span>
        </p>

        <ul class="navbar-nav flex-fill w-100">

            <li class="nav-item w-100">
                <a class="nav-link <?= $current_page == 'dashboard.php' ? 'bg-primary text-white' : '' ?>"
                    href="dashboard.php">
                    <i class="fe fe-home fe-16"></i>
                    <span class="ml-3 item-text">Dashboard</span>
                </a>
            </li>



        </ul>

        <p class="text-muted nav-heading mt-4 mb-1">
            <span>Transactions</span>
        </p>

        <ul class="navbar-nav flex-fill w-100">

            <?php
            $isApplicantsActive =
                $current_page === 'applicants.php' ||
                ($current_page === 'screening.php' && isset($_GET['app']));
            ?>

            <li class="nav-item w-100">
                <a class="nav-link <?= $isApplicantsActive ? 'bg-primary text-white' : '' ?>" href="applicants.php">
                    <i class="fe fe-video fe-16"></i>
                    <span class="ml-3 item-text">For Screening Applicants</span>
                </a>
            </li>

            <li class="nav-item w-100">
                <a class="nav-link <?= $current_page == 'schedule_applicant.php' ? 'bg-primary text-white' : '' ?>"
                    href="schedule_applicant.php">
                    <i class="fe fe-clock fe-16"></i>
                    <span class="ml-3 item-text">For Schedule Applicants</span>
                </a>
            </li>

            <li class="nav-item w-100">
                <a class="nav-link <?= $current_page == 'applicants_schedule.php' ? 'bg-primary text-white' : '' ?>"
                    href="applicants_schedule.php">
                    <i class="fe fe-calendar fe-16"></i>
                    <span class="ml-3 item-text">Interview</span>
                </a>
            </li>

            <li class="nav-item w-100">
                <a class="nav-link <?= $current_page == 'job_offers.php' ? 'bg-primary text-white' : '' ?>"
                    href="job_offers.php">
                    <i class="fe fe-file-text fe-16"></i>
                    <span class="ml-3 item-text">Job Offers</span>
                </a>
            </li>

            <li class="nav-item w-100">
                <a class="nav-link <?= $current_page == 'onboarding.php' ? 'bg-primary text-white' : '' ?>"
                    href="onboarding.php">
                    <i class="fe fe-clipboard fe-16"></i>
                    <span class="ml-3 item-text">Onboarding</span>
                </a>
            </li>
        </ul>

        <p class="text-muted nav-heading mt-4 mb-1">
            <span>Schedules</span>
        </p>


        <ul class="navbar-nav flex-fill w-100">

            <li class="nav-item w-100">
                <a class="nav-link <?= $current_page == 'orientation_tracking.php' ? 'bg-primary text-white' : '' ?>"
                    href="orientation_tracking.php">
                    <i class="fe fe-compass fe-16"></i>
                    <span class="ml-3 item-text">Orientation & Tracking</span>
                </a>
            </li>

            <li class="nav-item w-100">
                <a class="nav-link <?= $current_page == 'probation_tracking.php' ? 'bg-primary text-white' : '' ?>"
                    href="probation_tracking.php">
                    <i class="fe fe-check-circle fe-16"></i>
                    <span class="ml-3 item-text">Probation Tracking</span>
                </a>
            </li>

        </ul>


        <p class="text-muted nav-heading mt-4 mb-1">
            <span>Goals</span>
        </p>

        <ul class="navbar-nav flex-fill w-100">



            <li class="nav-item w-100">
                <a class="nav-link <?= $current_page == 'early_performance_monitoring.php' ? 'bg-primary text-white' : '' ?>"
                    href="early_performance_monitoring.php">
                    <i class="fe fe-trending-up fe-16"></i>
                    <span class="ml-3 item-text">Early Performance <br> Monitoring</span>
                </a>
            </li>



        </ul>


        <p class="text-muted nav-heading mt-4 mb-1">
            <span>History</span>
        </p>

        <ul class="navbar-nav flex-fill w-100">

            <li class="nav-item w-100">
                <a class="nav-link <?= $current_page == 'applicant_timeline.php' ? 'bg-primary text-white' : '' ?>"
                    href="applicant_timeline.php">
                    <i class="fe fe-arrow-right-circle fe-16"></i>
                    <span class="ml-3 item-text">History</span>
                </a>
            </li>

        </ul>
    </nav>
</aside>