<?php
require_once '../config.php';   // ← ADD THIS
require_once '../auth/role_guard.php';
requireRole(['hr']);

include 'header.php';
?>
<body class="vertical light">
    <div class="wrapper">
        <?php 
            include 'topbar.php';
            include 'sidebar.php';
        ?>

        <main role="main" class="main-content">
            <div class="container-fluid">
                <div class="row justify-content-center">
                    <div class="col-12">
                        <h1 class="page-title">Let's start</h1>
                    </div> 
                </div>
            </div>


            <div class="col-12">
                <div class="card card-fill timeline">
                    <div class="card-header">
                        <strong class="card-title">Recent Activity</strong>
                        <a class="float-right small text-muted" href="#!">View all</a>
                    </div>
                    <div class="card-body">
                    </div>
                </div>
            </div>
        </main>
    </div>
    <?php  include 'footer.php'; ?>
</body>
</html>