<?php
/*
 * File:        plant_functions.php
 * Author:      VWZ
 * Description: Shared helpers for the plant management pages
 *              (plant_add.php, plant_edit.php, plant_delete.php):
 *              output escaping, reading and validating the plant form,
 *              and saving / deleting uploaded plant pictures.
 */

/* Escape a value for safe display in HTML */
function e($s) {
	return htmlspecialchars((string)$s, ENT_QUOTES, "UTF-8");
}

/* Folder for pictures uploaded through plant management */
define("PLANT_UPLOAD_DIR", "uploads/plants/");

/* Read the plant form fields from $_POST, trimming surrounding spaces */
function read_plant_form() {
	$names = array("scientific_name", "common_name", "family", "genus", "description");
	$p = array();
	foreach ($names as $n) {
		$p[$n] = isset($_POST[$n]) ? trim($_POST[$n]) : "";
	}
	return $p;
}

/* Check the plant form values. Returns a list of error messages. */
function validate_plant_form($p) {
	$errors = array();

	if (!preg_match('/^[A-Za-z][A-Za-z \-]{1,99}$/', $p["scientific_name"])) {
		$errors[] = "Scientific name must be 2-100 letters (spaces and hyphens allowed).";
	}
	if (!preg_match('/^[A-Za-z ,\'()\-]{0,100}$/', $p["common_name"])) {
		$errors[] = "Common name may only use letters, spaces and , ' ( ) - (max 100 characters).";
	}
	if (!preg_match('/^[A-Za-z]{1,50}$/', $p["family"])) {
		$errors[] = "Family must be 1-50 letters only.";
	}
	if (!preg_match('/^[A-Za-z]{1,50}$/', $p["genus"])) {
		$errors[] = "Genus must be 1-50 letters only.";
	}
	if ($p["description"] === "" || strlen($p["description"]) > 2000) {
		$errors[] = "Description is required (max 2000 characters).";
	}

	return $errors;
}

/*
 * Save the uploaded picture in the "image" field.
 * Returns the new file path, "" if no file was chosen, or false on error
 * (the reason is added to $errors).
 */
function save_plant_image(&$errors) {
	$allowed = array("image/jpeg" => "jpg", "image/png" => "png");

	if (!isset($_FILES["image"]) || $_FILES["image"]["error"] === UPLOAD_ERR_NO_FILE) {
		return "";
	}
	if ($_FILES["image"]["error"] !== UPLOAD_ERR_OK || $_FILES["image"]["size"] > 2 * 1024 * 1024) {
		$errors[] = "The picture could not be uploaded. It must be 2 MB or smaller.";
		return false;
	}
	// Check the real file content, not just the file name
	$info = @getimagesize($_FILES["image"]["tmp_name"]);
	if ($info === false || !isset($allowed[$info["mime"]])) {
		$errors[] = "Only JPG and PNG pictures are allowed.";
		return false;
	}
	if (!is_dir(PLANT_UPLOAD_DIR)) {
		mkdir(PLANT_UPLOAD_DIR, 0755, true);
	}
	$path = PLANT_UPLOAD_DIR . "plant_" . bin2hex(random_bytes(8)) . "." . $allowed[$info["mime"]];
	if (!move_uploaded_file($_FILES["image"]["tmp_name"], $path)) {
		$errors[] = "The picture could not be saved. Please try again.";
		return false;
	}
	return $path;
}

/* Delete a picture, but only one that was uploaded through plant management.
   The starting pictures in images/ are part of the website and are kept. */
function delete_plant_image($path) {
	if ($path !== null && $path === PLANT_UPLOAD_DIR . basename($path) && is_file($path)) {
		unlink($path);
	}
}
