<?php
/*
 * File:        header.php
 * Author:      FloraDB team
 * Description: Site header and navigation, included on every page.
 *              The profile menu on the right changes with the login state:
 *              guests see Register / Login, users see My Profile / Log out,
 *              admins see Admin / Log out.
 */
// Pages should call session_start() before any output. If a page has not,
// start it here when it is still possible (XAMPP buffers output, so it
// usually is); otherwise the guest menu is shown.
if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
	session_start();
}
$header_role = isset($_SESSION["role"]) ? $_SESSION["role"] : "";
?>
  <header class="navbar">

    <div class="logo">
      <a href="index.php">
        <img src="images/logo.svg" alt="FloraDB logo" height="50" />
      </a>
    </div>

    <input type="checkbox" id="menu-toggle" class="menu-toggle">
    <label for="menu-toggle" class="hamburger">
      <span></span>
      <span></span>
      <span></span>
    </label>

    <nav class="nav-center">

      <div class="dropdown">
        <a href="explorer.php" class="nav-btn">Explorer&#9662;</a>
        <div class="dropdown-menu">
          <a href="explorer1.php">Families</a>
          <a href="explorer2.php">Genera</a>
          <a href="explorer3.php">Species</a>
          <a href="plant_search.php">Search Plants</a>
        </div>
      </div>

      <a href="identify.php" class="nav-btn">Identify</a>
      <a href="contribute.php" class="nav-btn">Contribution</a>
      <a href="contributor.php" class="nav-btn">Contributor</a>
      <a href="enquiry.php" class="nav-btn">Enquiry</a>
    </nav>

    <div class="nav-right">
      <div class="dropdown">
        <button type="button" class="profile-btn">
          <img src="images/profilelogo.svg" alt="profilelogo" />
        </button>
        <div class="dropdown-menu dropdown-menu-right">
          <?php if ($header_role === "admin") { ?>
            <a href="view_register.php">Admin</a>
            <a href="logout.php">Log out</a>
          <?php } elseif ($header_role !== "") { ?>
            <a href="my_profile.php">My Profile</a>
            <a href="logout.php">Log out</a>
          <?php } else { ?>
            <a href="register.php">Register</a>
            <a href="login.php">Login</a>
          <?php } ?>
        </div>
      </div>
    </div>

  </header>
