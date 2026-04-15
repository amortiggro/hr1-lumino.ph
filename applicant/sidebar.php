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
            <small class="text-muted text-uppercase" style="letter-spacing: 1px; font-size: 0.75rem;">Applicant
                Center</small>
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

            <li class="nav-item w-100">
                <a class="nav-link <?= $current_page == 'applicant_timeline.php' ? 'bg-primary text-white' : '' ?>"
                    href="applicant_timeline.php">
                    <i class="fe fe-clock fe-16"></i>
                    <span class="ml-3 item-text">Timeline</span>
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
                <a class="nav-link <?= $current_page == 'orientation_tracking.php' ? 'bg-primary text-white' : '' ?>"
                    href="orientation_tracking.php">
                    <i class="fe fe-compass fe-16"></i>
                    <span class="ml-3 item-text">Orientation & Tracking</span>
                </a>
            </li>

            <li class="nav-item w-100">
                <a class="nav-link <?= $current_page == 'probation_view.php' ? 'bg-primary text-white' : '' ?>"
                    href="probation_view.php">
                    <i class="fe fe-trending-up fe-16"></i>
                    <span class="ml-3 item-text">My Probation Status</span>
                </a>
            </li>



            <li class="nav-item w-100">
                <a class="nav-link <?= $current_page == 'my_badges.php' ? 'bg-primary text-white' : '' ?>"
                    href="my_badges.php">
                    <i class="fe fe-award fe-16"></i>
                    <span class="ml-3 item-text">My Badges</span>
                </a>
            </li>

            <li class="nav-item w-100">
                <a class="nav-link <?= $current_page == 'peer_recognition_user.php' ? 'bg-primary text-white' : '' ?>"
                    href="peer_recognition_user.php">
                    <i class="fe fe-heart fe-16"></i>
                    <span class="ml-3 item-text">Peer Recognition</span>
                </a>
            </li>






        </ul>

    </nav>
</aside>