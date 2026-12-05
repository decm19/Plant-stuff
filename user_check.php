<?php
/*
 * File:        user_check.php
 * Author:      VWZ
 * Description: Include this on the first line of pages that need a logged-in
 *              account (user or admin). Guests are sent to the login page.
 */
if (session_status() === PHP_SESSION_NONE) {
	session_start();
}
if (!isset($_SESSION["user_id"])) {
	header("Location: login.php");
	exit;
}
