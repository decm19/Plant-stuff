<?php
/*
 * File:        admin_check.php
 * Author:      VWZ
 * Description: Include this on the first line of every admin page.
 *              Anyone who is not logged in as admin is sent to the login page.
 */
if (session_status() === PHP_SESSION_NONE) {
	session_start();
}
if (!isset($_SESSION["role"]) || $_SESSION["role"] !== "admin") {
	header("Location: login.php");
	exit;
}
