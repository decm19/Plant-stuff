<?php
/*
 * File:        user_functions.php
 * Author:      VWZ
 * Description: Shared helpers for the user management pages
 *              (user_add.php, user_edit.php, user_delete.php):
 *              output escaping, reading the form and server-side validation.
 */

/* Escape a value for safe display in HTML */
function e($s) {
	return htmlspecialchars((string)$s, ENT_QUOTES, "UTF-8");
}

/* The states shown in the drop-down list (same as register.php) */
$VALID_STATES = array("Johor", "Kedah", "Kelantan", "Melaka", "Negeri Sembilan", "Pahang",
	"Penang", "Perak", "Perlis", "Selangor", "Terengganu", "Kuala Lumpur",
	"Putrajaya", "Sabah", "Sarawak", "Labuan");

/* Read the user form fields from $_POST, trimming surrounding spaces */
function read_user_form() {
	$names = array("fname", "lname", "email", "username", "address", "cityname", "state", "postcode", "phone");
	$f = array();
	foreach ($names as $n) {
		$f[$n] = isset($_POST[$n]) ? trim($_POST[$n]) : "";
	}
	// The password is not trimmed: spaces may be part of it
	$f["password"] = isset($_POST["password"]) ? $_POST["password"] : "";
	return $f;
}

/*
 * Check the form values with the same rules as register.php.
 * $is_new = true  -> adding a user: username and password are required
 * $is_new = false -> editing a user: username is not changed, password is optional
 * Returns an array of error messages (empty if everything is valid).
 */
function validate_user_form($f, $is_new, $valid_states) {
	$errors = array();

	if (!preg_match('/^[A-Za-z]{1,25}$/', $f["fname"])) {
		$errors[] = "First name must be 1-25 letters only.";
	}
	if (!preg_match('/^[A-Za-z]{1,25}$/', $f["lname"])) {
		$errors[] = "Last name must be 1-25 letters only.";
	}
	if (!filter_var($f["email"], FILTER_VALIDATE_EMAIL) || strlen($f["email"]) > 100) {
		$errors[] = "Please enter a valid email address (max 100 characters).";
	}
	if ($is_new && !preg_match('/^[A-Za-z]{1,25}$/', $f["username"])) {
		$errors[] = "Username must be 1-25 letters only.";
	}
	if ($is_new && strlen($f["password"]) < 8) {
		$errors[] = "Password must be at least 8 characters.";
	}
	if (!$is_new && $f["password"] !== "" && strlen($f["password"]) < 8) {
		$errors[] = "The new password must be at least 8 characters.";
	}
	if ($f["address"] === "" || strlen($f["address"]) > 40) {
		$errors[] = "Street address is required (max 40 characters).";
	}
	if ($f["cityname"] === "" || strlen($f["cityname"]) > 20) {
		$errors[] = "City is required (max 20 characters).";
	}
	if (!in_array($f["state"], $valid_states, true)) {
		$errors[] = "Please select a valid state.";
	}
	if (!preg_match('/^\d{5}$/', $f["postcode"])) {
		$errors[] = "Postcode must be 5 digits.";
	}
	if (!preg_match('/^\(\d{2}\) +\d{4}-\d{4}$/', $f["phone"])) {
		$errors[] = "Phone must be in the format (##) ####-####.";
	}

	return $errors;
}
