<?php
/*
 * File:        user_edit.php
 * Author:      VWZ
 * Description: Admin page to edit a user's details and, if needed, reset
 *              their password. The admin account cannot be edited.
 *              The users and register rows are linked by username.
 */

/* Only logged-in admins may see this page */
include "admin_check.php";
include "user_functions.php";

$is_new = false;
$errors = array();
$blocked = "";      // reason the page cannot be used (user not found / admin)

$id = isset($_REQUEST["id"]) ? (int)$_REQUEST["id"] : 0;

$conn = include "db/connect.php";
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

/* Load the user and their personal details */
$stmt = mysqli_prepare($conn,
	"SELECT u.id, u.firstname, u.lastname, u.email, u.username, u.role,
	        r.id AS register_id, r.address_street, r.address_city,
	        r.address_state, r.address_postcode, r.phone
	 FROM users u LEFT JOIN register r ON r.username = u.username
	 WHERE u.id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$user) {
	$blocked = "This user does not exist.";
} elseif ($user["role"] === "admin") {
	$blocked = "The admin account can only be viewed. It cannot be edited.";
}

if ($blocked === "") {
	// Start the form with the values stored in the database
	$f = array(
		"fname"    => $user["firstname"],
		"lname"    => $user["lastname"],
		"email"    => $user["email"],
		"username" => $user["username"],
		"password" => "",
		"address"  => (string)$user["address_street"],
		"cityname" => (string)$user["address_city"],
		"state"    => (string)$user["address_state"],
		"postcode" => (string)$user["address_postcode"],
		"phone"    => (string)$user["phone"]
	);

	if ($_SERVER["REQUEST_METHOD"] === "POST") {
		$f = read_user_form();
		$f["username"] = $user["username"];      // the username is never changed here
		$errors = validate_user_form($f, $is_new, $VALID_STATES);

		// The new email must not belong to another account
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
				// Login details, plus a new password if one was typed
				if ($f["password"] !== "") {
					$hash = password_hash($f["password"], PASSWORD_DEFAULT);
					$stmt = mysqli_prepare($conn,
						"UPDATE users SET firstname = ?, lastname = ?, email = ?, password_hash = ?
						 WHERE id = ? AND role <> 'admin'");
					mysqli_stmt_bind_param($stmt, "ssssi", $f["fname"], $f["lname"], $f["email"], $hash, $id);
				} else {
					$stmt = mysqli_prepare($conn,
						"UPDATE users SET firstname = ?, lastname = ?, email = ?
						 WHERE id = ? AND role <> 'admin'");
					mysqli_stmt_bind_param($stmt, "sssi", $f["fname"], $f["lname"], $f["email"], $id);
				}
				mysqli_stmt_execute($stmt);
				mysqli_stmt_close($stmt);

				// Personal details: update the register row, or create it if missing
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
				mysqli_close($conn);
				header("Location: view_users.php?msg=updated");
				exit;
			} catch (mysqli_sql_exception $ex) {
				mysqli_rollback($conn);
				$errors[] = "The changes could not be saved. Please try again.";
			}
		}
	}
}
mysqli_close($conn);
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="utf-8" />
	<meta name="viewport" content="width=device-width, initial-scale=1.0" />
	<meta name="description" content="Admin page to edit a user" />
	<meta name="keywords" content="FloraDB, admin, users" />
	<meta name="author" content="VWZ" />
	<title>Edit User</title>
	<link rel="stylesheet" href="style/style.css">
</head>
<body class="page-form">
<?php include "header.php" ?>

<main class="form-main">
<section>
	<h1>Edit User</h1>

	<?php if ($blocked !== "") { ?>
		<p><?php echo e($blocked); ?></p>
	<?php } else { ?>
		<?php if (!empty($errors)) { ?>
			<p>Please fix the following problems:</p>
			<ul>
			<?php foreach ($errors as $err) { ?>
				<li><?php echo e($err); ?></li>
			<?php } ?>
			</ul>
		<?php } ?>

		<form method="post" action="user_edit.php">
			<input type="hidden" name="id" value="<?php echo e($id); ?>" />
			<?php include "user_form.php"; ?>
			<br/>
			<button type="submit">Save Changes</button>
		</form>
	<?php } ?>

	<p><a href="view_users.php">Back to the user list</a></p>
</section>
</main>

<?php include "footer.php" ?>
</body>
</html>
