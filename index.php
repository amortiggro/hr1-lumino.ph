<?php
include_once "helper.php";
session_start();

if (isset($_SESSION['role'])) {
  switch ($_SESSION['role']) {
    case 'admin':
      header("Location: admin/dashboard.php");
      break;
    case 'hr':
      header("Location: employee/dashboard.php");
      break;
    case 'applicant':
      header("Location: applicant/dashboard.php");
      break;
  }
  exit();
}
?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="favicon.ico">
  <title><?php echo htmlspecialchars($sys_name); ?></title>
  <!-- Simple bar CSS -->
  <link rel="stylesheet" href="css/simplebar.css">
  <!-- Fonts CSS -->
  <link
    href="https://fonts.googleapis.com/css2?family=Overpass:ital,wght@0,100;0,200;0,300;0,400;0,600;0,700;0,800;0,900;1,100;1,200;1,300;1,400;1,600;1,700;1,800;1,900&display=swap"
    rel="stylesheet">
  <!-- Icons CSS -->
  <link rel="stylesheet" href="css/feather.css">
  <!-- Date Range Picker CSS -->
  <link rel="stylesheet" href="css/daterangepicker.css">
  <!-- App CSS -->
  <link rel="stylesheet" href="css/app-light.css" id="lightTheme">
  <link rel="stylesheet" href="css/app-dark.css" id="darkTheme" disabled>
</head>

<body class="light ">
  <div class="wrapper vh-100">
    <div class="row align-items-center h-100">
      <form class="col-lg-3 col-md-4 col-10 mx-auto text-center" method="POST" action="auth/login_process.php">

        <a class="navbar-brand mx-auto mt-2 flex-fill text-center" href="#">
          <!-- SVG LOGO -->
        </a>

        <div class="text-center mb-4">
          <h1 class="display-4 fw-bold text-primary">
            <?php echo htmlspecialchars($sys_name); ?>
          </h1>
          <p class="text-muted small">Welcome! Please sign in to continue.</p>
        </div>

        <a href="auth/google_login.php"
          class="btn btn-lg btn-outline-secondary btn-block d-flex align-items-center justify-content-center mb-3">
          <img src="https://www.gstatic.com/firebasejs/ui/2.0.0/images/auth/google.svg" width="18" height="18"
            alt="Google" class="mr-2">
          Continue with Google
        </a>

        <div class="divider text-muted mb-3" style="display: flex; align-items: center; text-align: center;">
          <style>
            .divider::before,
            .divider::after {
              content: '';
              flex: 1;
              border-bottom: 1px solid #dee2e6;
            }

            .divider:not(:empty)::before {
              margin-right: .5em;
            }

            .divider:not(:empty)::after {
              margin-left: .5em;
            }
          </style>
          or
        </div>

        <h1 class="h6 mb-3">Sign in</h1>

        <?php if (isset($_SESSION['error'])): ?>
          <div class="alert alert-danger">
            <?= $_SESSION['error']; ?>
          </div>
          <?php unset($_SESSION['error']); ?>
        <?php endif; ?>

        <input type="hidden" name="tr" value="<?php echo (isset($_GET['t'])) ? $_GET['t'] : "" ?>">
        <div class="form-group">
          <label for="inputEmail" class="sr-only">Email address</label>
          <input type="email" id="inputEmail" name="email" class="form-control form-control-lg"
            placeholder="Email address" required autofocus>
        </div>

        <div class="form-group">
          <label for="inputPassword" class="sr-only">Password</label>
          <input type="password" id="inputPassword" name="password" class="form-control form-control-lg"
            placeholder="Password" required>
        </div>

        <div class="checkbox mb-3">
          <label>
            <input type="checkbox" name="remember"> Stay logged in
          </label>
        </div>

        <button class="btn btn-lg btn-primary btn-block" type="submit">
          Let me in
        </button>

        <br>
        <a href="job_finder.php" class="text-right">Apply Now!!!</a>
        <p class="mt-5 mb-3 text-muted">© <?= date('Y') ?></p>
      </form>

    </div>
  </div>
  <script src="js/jquery.min.js"></script>
  <script src="js/popper.min.js"></script>
  <script src="js/moment.min.js"></script>
  <script src="js/bootstrap.min.js"></script>
  <script src="js/simplebar.min.js"></script>
  <script src='js/daterangepicker.js'></script>
  <script src='js/jquery.stickOnScroll.js'></script>
  <script src="js/tinycolor-min.js"></script>
  <script src="js/config.js"></script>
  <script src="js/apps.js"></script>
  <!-- Global site tag (gtag.js) - Google Analytics -->
  <script async src="https://www.googletagmanager.com/gtag/js?id=UA-56159088-1"></script>
  <script>
    window.dataLayer = window.dataLayer || [];

    function gtag() {
      dataLayer.push(arguments);
    }
    gtag('js', new Date());
    gtag('config', 'UA-56159088-1');
  </script>
</body>

</html>
</body>

</html>