<?php
require_once '../config.php';
require_once '../auth/role_guard.php';
requireRole(['admin']);

include 'header.php';
?>

<div class="wrapper">
    <?php include 'sidebar.php'; ?>

    <div class="main">
        <?php include 'topbar.php'; ?>

        <main class="content">
            <div class="container-fluid p-0">
                <h1 style="color: red; font-size: 48px; background: yellow; padding: 20px;">
                    🔴 TEST - IF YOU SEE THIS, THE LAYOUT WORKS!
                </h1>

                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-body">
                                <h2>Test Card</h2>
                                <p>This is a test to see if content displays.</p>
                                <div style="background: red; color: white; padding: 20px; font-size: 24px;">
                                    RED BOX TEST
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<?php include 'footer.php'; ?>
</body>

</html>