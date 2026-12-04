<?php
/*
 * File:        logout.php
 * Author:      VWZ
 * Description: Ends the current session and returns to the login page,
 *              so the admin has to log in again to reach the admin pages.
 */
session_start();
$_SESSION = array();
session_destroy();
header("Location: login.php");
exit;
