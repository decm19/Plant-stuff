<?php
/*
 * File:        my_profile_process.php
 * Author:      VWZ
 * Description: Processes the three forms on my_profile.php:
 *              action=photo    -> upload a profile picture (JPG/PNG, max 2 MB)
 *              action=details  -> update name, email, address and phone
 *              action=password -> change the password
 *              The result (message or errors) is stored in the session and
 *              the user is sent back to my_profile.php to see it.
 *              This page shows nothing itself.
 */

/* Only logged-in accounts may use this page */
include "user_check.php";

/* The admin account cannot be edited */
if ($_SESSION["role"] === "admin") {
	header("Location: view_register.php");
	exit;
}

/* Only accept data sent from the forms */
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
	header("Location: my_profile.php");
	exit;
}

include "user_functions.php";

$conn = include "db/connect.php";
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$user_id    = (int)$_SESSION["user_id"];
$upload_dir = "uploads/profile/";
$max_size   = 2 * 1024 * 1024;     // 2 MB
$action     = isset($_POST["action"]) ? $_POST["action"] : "";

/* Load the account and its personal details (linked by username) */
$stmt = mysqli_prepare($conn,
	"SELECT u.id, u.username, u.password_hash, u.profile_picture, r.id AS register_id
	 FROM users u LEFT JOIN register r ON r.username = u.username
	 WHERE u.id = ?");
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$user) {
	mysqli_close($conn);
	header("Location: logout.php");
	exit;
}

/*
 * The result sent back to my_profile.php:
 *   message - success text
 *   errors  - list of problems
 *   mode    - which form to reopen ("details" / "password"), "" = none
 *   form    - the values typed into the details form, so they are not lost
 */
$result = array("message" => "", "errors" => array(), "mode" => "", "form" => null, "for" => $action);

/* ---------- 1) Upload a profile picture ---------- */
if ($action === "photo") {
	$allowed = array("image/jpeg" => "jpg", "image/png" => "png");

	if (!isset($_FILES["photo"]) || $_FILES["photo"]["error"] === UPLOAD_ERR_NO_FILE) {
		$result["errors"][] = "Please choose a picture to upload.";
	} elseif ($_FILES["photo"]["error"] !== UPLOAD_ERR_OK) {
		$result["errors"][] = "The upload failed. The file may be too large (max 2 MB).";
	} elseif ($_FILES["photo"]["size"] > $max_size) {
		$result["errors"][] = "The picture must be 2 MB or smaller.";
	} else {
		// Check the real file content, not just the file name
		$info = @getimagesize($_FILES["photo"]["tmp_name"]);
		if ($info === false || !isset($allowed[$info["mime"]])) {
			$result["errors"][] = "Only JPG and PNG pictures are allowed.";
		} else {
			if (!is_dir($upload_dir)) {
				mkdir($upload_dir, 0755, true);
			}
			// A random file name stops users from overwriting each other's pictures
			$new_path = $upload_dir . "user" . $user_id . "_" . bin2hex(random_bytes(8)) . "." . $allowed[$info["mime"]];

			if (move_uploaded_file($_FILES["photo"]["tmp_name"], $new_path)) {
				$stmt = mysqli_prepare($conn, "UPDATE users SET profile_picture = ? WHERE id = ?");
				mysqli_stmt_bind_param($stmt, "si", $new_path, $user_id);
				mysqli_stmt_execute($stmt);
				mysqli_stmt_close($stmt);

				// Delete the old picture, but only if it is inside the upload folder
				$old = $user["profile_picture"];
				if ($old !== null && $old === $upload_dir . basename($old) && is_file($old)) {
					unlink($old);
				}
				$result["message"] = "Your profile picture has been updated.";
			} else {
				$result["errors"][] = "The picture could not be saved. Please try again.";
			}
		}
	}
}

/* ---------- 2) Update personal details ---------- */
elseif ($action === "details") {
	$f = read_user_form();
	$f["username"] = $user["username"];     // the username is never changed
	$f["password"] = "";                    // never send a password back
	$errors = validate_user_form($f, false, $VALID_STATES);

	// The email must not belong to another account
	if (empty($errors)) {
		$stmt = mysqli_prepare($conn,
			"SELECT username FROM users WHERE email = ? AND username <> ?
			 UNION
			 SELECT username FROM register WHERE email = ? AND username <> ?");
		mysqli_stmt_bind_param($stmt, "ssss", $f["email"], $f["username"], $f["email"], $f["username"]);
		mysqli_stmt_execute($stmt);
		mysqli_stmt_store_result($stmt);
		if (mysqli_stmt_num_rows($stmt) > 0) {
			$errors[] = "That email is already used by another account.";
		}
		mysqli_stmt_close($stmt);
	}

	if (empty($errors)) {
		mysqli_begin_transaction($conn);
		try {
			$stmt = mysqli_prepare($conn,
				"UPDATE users SET firstname = ?, lastname = ?, email = ? WHERE id = ?");
			mysqli_stmt_bind_param($stmt, "sssi", $f["fname"], $f["lname"], $f["email"], $user_id);
			mysqli_stmt_execute($stmt);
			mysqli_stmt_close($stmt);

			// Update the register row, or create it if it is missing
			if ($user["register_id"] !== null) {
				$stmt = mysqli_prepare($conn,
					"UPDATE register SET firstname = ?, lastname = ?, email = ?,
					        address_street = ?, address_city = ?, address_state = ?,
					        address_postcode = ?, phone = ?
					 WHERE username = ?");
			} else {
				$stmt = mysqli_prepare($conn,
					"INSERT INTO register (firstname, lastname, email, address_street,
					        address_city, address_state, address_postcode, phone, username)
					 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
			}
			mysqli_stmt_bind_param($stmt, "sssssssss",
				$f["fname"], $f["lname"], $f["email"], $f["address"], $f["cityname"],
				$f["state"], $f["postcode"], $f["phone"], $f["username"]);
			mysqli_stmt_execute($stmt);
			mysqli_stmt_close($stmt);

			mysqli_commit($conn);
			$result["message"] = "Your details have been updated.";
		} catch (mysqli_sql_exception $ex) {
			mysqli_rollback($conn);
			$errors[] = "Your details could not be saved. Please try again.";
		}
	}

	if (!empty($errors)) {
		$result["errors"] = $errors;
		$result["mode"]   = "details";     // reopen the form ...
		$result["form"]   = $f;            // ... with what the user typed
	}
}

/* ---------- 3) Change password ---------- */
elseif ($action === "password") {
	$current = isset($_POST["current_password"]) ? $_POST["current_password"] : "";
	$new     = isset($_POST["new_password"]) ? $_POST["new_password"] : "";
	$confirm = isset($_POST["confirm_password"]) ? $_POST["confirm_password"] : "";

	if (!password_verify($current, $user["password_hash"])) {
		$result["errors"][] = "Your current password is incorrect.";
	}
	if (strlen($new) < 8) {
		$result["errors"][] = "The new password must be at least 8 characters.";
	}
	if ($new !== $confirm) {
		$result["errors"][] = "The new passwords do not match.";
	}

	if (empty($result["errors"])) {
		$hash = password_hash($new, PASSWORD_DEFAULT);
		$stmt = mysqli_prepare($conn, "UPDATE users SET password_hash = ? WHERE id = ?");
		mysqli_stmt_bind_param($stmt, "si", $hash, $user_id);
		mysqli_stmt_execute($stmt);
		mysqli_stmt_close($stmt);
		$result["message"] = "Your password has been changed.";
	} else {
		$result["mode"] = "password";
	}
}

mysqli_close($conn);

/* Hand the result to my_profile.php and go back there */
$_SESSION["profile_result"] = $result;
header("Location: my_profile.php" . ($result["mode"] !== "" ? "?edit=" . $result["mode"] : ""));
exit;
