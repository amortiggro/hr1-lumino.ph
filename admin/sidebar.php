<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>

<aside class="sidebar-left border-right bg-white shadow" id="leftSidebar" data-simplebar>
    <a href="#" class="btn collapseSidebar toggle-btn d-lg-none text-muted ml-2 mt-3" data-toggle="toggle">
        <i class="fe fe-x"><span class="sr-only"></span></i>
    </a>
    <!-- 
    <div class="w-100 mb-4 d-flex">
        <a class="navbar-brand mx-auto mt-2 flex-fill text-center" href="dashboard.php">
            <svg version="1.1" id="logo" class="navbar-brand-img brand-sm" xmlns="http://www.w3.org/2000/svg" 
                 xmlns:xlink="http://www.w3.org/1999/xlink" x="0px" y="0px" viewBox="0 0 120 120" xml:space="preserve">
                <g>
                    <polygon class="st0" points="78,105 15,105 24,87 87,87"/>
                    <polygon class="st0" points="96,69 33,69 42,51 105,51"/>
                    <polygon class="st0" points="78,33 15,33 24,15 87,15"/>
                </g>
            </svg>
        </a>
    </div> -->

    <!-- Brand / Company Name -->
    <div class="sidebar-brand text-center py-4">
        <a class="navbar-brand d-block" href="dashboard.php">
            <h3 class="mb-0 text-primary fw-bold"><?php echo htmlspecialchars($sys_name); ?></h3>
            <small class="text-muted text-uppercase fw-600" style="font-size: 0.65rem; letter-spacing: 1px;">Admin
                Dashboard</small>
        </a>
    </div>

    <nav class="vertnav navbar navbar-light">
        <p class="text-muted nav-heading mt-4 mb-1">
            <span>Main Navigation</span>
        </p>

        <ul class="navbar-nav flex-fill w-100 mb-2">

            <li class="nav-item w-100">
                <a class="nav-link <?= $current_page == 'dashboard.php' ? 'bg-primary text-white' : '' ?>"
                    href="dashboard.php">
                    <i class="fe fe-home fe-16"></i>
                    <span class="ml-3 item-text">Dashboard</span>
                </a>
            </li>


            <li class="nav-item w-100">
                <a class="nav-link <?= $current_page == 'jobs.php' ? 'bg-primary text-white' : '' ?>" href="jobs.php">
                    <i class="fe fe-briefcase fe-16"></i>
                    <span class="ml-3 item-text">Job Posting</span>
                </a>
            </li>


            <li class="nav-item w-100">
                <a class="nav-link <?= $current_page == 'applicants.php' ? 'bg-primary text-white' : '' ?>"
                    href="applicants.php">
                    <i class="fe fe-users fe-16"></i>
                    <span class="ml-3 item-text">New Applicants</span>
                </a>
            </li>


            <li class="nav-item w-100">
                <a class="nav-link <?= $current_page == 'hiring_requests.php' ? 'bg-primary text-white' : '' ?>"
                    href="hiring_requests.php">
                    <i class="fe fe-user-plus fe-16"></i>
                    <span class="ml-3 item-text">Interview Oversight</span>
                </a>
            </li>

            <li class="nav-item w-100">
                <a class="nav-link <?= $current_page == 'employee_requests.php' ? 'bg-primary text-white' : '' ?>"
                    href="employee_requests.php">
                    <i class="fe fe-users fe-16"></i>
                    <span class="ml-3 item-text">Employee Requests</span>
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

            <li class="nav-item w-100">
                <a class="nav-link <?= $current_page == 'applicant_timeline.php' ? 'bg-primary text-white' : '' ?>"
                    href="applicant_timeline.php">
                    <i class="fe fe-activity fe-16"></i>
                    <span class="ml-3 item-text">Timeline</span>
                </a>
            </li>

            <li class="nav-item w-100">
                <a class="nav-link <?= $current_page == 'orientation_tracking.php' ? 'bg-primary text-white' : '' ?>"
                    href="orientation_tracking.php">
                    <i class="fe fe-compass fe-16"></i>
                    <span class="ml-3 item-text">Orientation & Tracking</span>
                </a>
            </li>

            <li class="nav-item w-100">
                <a class="nav-link <?= $current_page == 'probation_overview.php' ? 'bg-primary text-white' : '' ?>"
                    href="probation_overview.php">
                    <i class="fe fe-users fe-16"></i>
                    <span class="ml-3 item-text">Probation Overview</span>
                </a>
            </li>



            <li class="nav-item w-100">
                <a class="nav-link <?= $current_page == 'performance_monitoring.php' ? 'bg-primary text-white' : '' ?>"
                    href="performance_monitoring.php">
                    <i class="fe fe-bar-chart-2 fe-16"></i>
                    <span class="ml-3 item-text">Performance Monitoring</span>
                </a>
            </li>


            <?php
            // Setup dropdown
            $setup_pages = ['setup_positions.php', 'setup_departments.php'];
            $is_setup_open = in_array($current_page, $setup_pages);
            ?>


        </ul>

        <!-- FILES -->

        <p class="text-muted nav-heading mt-1 mb-1">
            <span>Files</span>
        </p>


        <ul class="navbar-nav flex-fill w-100 mb-2">

            <li class="nav-item w-100">
                <a class="nav-link <?= $current_page == 'applicant_documents.php' ? 'bg-primary text-white' : '' ?>"
                    href="applicant_documents.php">
                    <i class="fe fe-file fe-16"></i>
                    <span class="ml-3 item-text">Documents</span>
                </a>
            </li>

        </ul>


        <!-- SOCIAL RECOGNITION -->

        <p class="text-muted nav-heading mt-1 mb-1">
            <span>Social Recognition</span>
        </p>


        <ul class="navbar-nav flex-fill w-100 mb-2">

            <li class="nav-item w-100">
                <a class="nav-link <?= $current_page == 'milestone_badges.php' ? 'bg-primary text-white' : '' ?>"
                    href="milestone_badges.php">
                    <i class="fe fe-award fe-16"></i>
                    <span class="ml-3 item-text">Milestone Badges</span>
                </a>
            </li>

            <li class="nav-item w-100">
                <a class="nav-link <?= $current_page == 'peer_recognition.php' ? 'bg-primary text-white' : '' ?>"
                    href="peer_recognition.php">
                    <i class="fe fe-smile fe-16"></i>
                    <span class="ml-3 item-text">Peer Recognition & Kudos</span>
                </a>
            </li>



            <li class="nav-item w-100">
                <a class="nav-link <?= $current_page == 'reward_analytics.php' ? 'bg-primary text-white' : '' ?>"
                    href="reward_analytics.php">
                    <i class="fe fe-pie-chart fe-16"></i>
                    <span class="ml-3 item-text">Reward Analytics</span>
                </a>
            </li>

        </ul>


        <!-- MAINTENANCE -->

        <p class="text-muted nav-heading mt-1 mb-1">
            <span>Maintenance</span>
        </p>

        <ul class="navbar-nav flex-fill w-100 mb-2">

            <li class="nav-item w-100">
                <a href="#setupMenu" class="nav-link dropdown-toggle" data-toggle="collapse"
                    aria-expanded="<?= $is_setup_open ? 'true' : 'false' ?>">
                    <i class="fe fe-settings fe-16"></i>
                    <span class="ml-3 item-text">Setup</span>
                </a>

                <ul class="collapse list-unstyled pl-4 w-100 <?= $is_setup_open ? 'show' : '' ?>" id="setupMenu">
                    <li>
                        <a class="nav-link pl-3 <?= $current_page == 'setup_positions.php' ? 'bg-primary text-white' : '' ?>"
                            href="setup_positions.php">
                            <span class="ml-1">Position</span>
                        </a>
                    </li>
                    <!-- <li>
                        <a class="nav-link pl-3 <?= $current_page == 'setup_departments.php' ? 'bg-primary text-white' : '' ?>" href="setup_departments.php">
                            <span class="ml-1">Department</span>
                        </a>
                    </li> -->
                </ul>
            </li>

        </ul>


    </nav>
</aside>