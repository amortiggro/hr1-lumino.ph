<?php
include "../helper.php";
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'applicant') {
  header("Location: ../index.php");
  exit();
}

// Enforce account setup
$current_page = basename($_SERVER['PHP_SELF']);
if ($_SESSION['is_setup'] == 0 && $current_page !== 'setup_account.php') {
  header("Location: setup_account.php");
  exit();
}
?>

<!doctype html>
<html lang="en">

<!-- Mirrored from themewagon.github.io/tinydash/dashboard-analytics.html by HTTrack Website Copier/3.x [XR&CO'2014], Thu, 14 Aug 2025 11:47:03 GMT -->
<!-- Added by HTTrack -->
<meta http-equiv="content-type" content="text/html;charset=utf-8" /><!-- /Added by HTTrack -->

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="../favicon.html">
  <title><?php echo $sys_name; ?></title>
  <!-- Simple bar CSS -->
  <link rel="stylesheet" href="../css/simplebar.css">
  <!-- Fonts CSS -->
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <!-- Icons CSS -->
  <link rel="stylesheet" href="../css/feather.css">
  <!-- Date Range Picker CSS -->
  <link rel="stylesheet" href="../css/daterangepicker.css">
  <!-- App CSS -->
  <link rel="stylesheet" href="../css/app-light.css" id="lightTheme">
  <link rel="stylesheet" href="../css/portal_modern.css">
  <link rel="stylesheet" href="../css/applicant_modern.css">
  <link rel="stylesheet" href="../css/app-dark.css" id="darkTheme" disabled>
</head>