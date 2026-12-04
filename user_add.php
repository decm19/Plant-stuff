<?php
/*
 * File:        user_add.php
 * Author:      VWZ
 * Description: Admin page to create a new user account. The personal details
 *              go into the register table and the login details into the
 *              users table, both in one transaction.
 */

/* Only logged-in admins may see this page */
include "admin_check.php";
include "user_functions.php";

$is_new = true;
$errors = array();
$f = array("fname" => "", "lname" => "", "email" => "", "username" => "", "password" => "",
	"address" => "", "cityname" => "", "state" => "Johor", "postcode" => "", "phone" => "");

if ($_SERVER["REQUEST_METHOD"] === "POST") {
	$f = read_user_form();
	$errors = validate_user_form($f, $is_new, $VALID_STATES);

	if (empty($errors)) {
		$conn = include "db/connect.php";
		mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

		// The username and email must not already be used
		$stmt = mysqli_prepare($conn,
			"SELECT username FROM users WHERE username = ? OR email = ?
			 UNION
			 SELECT username FROM register WHERE username = ? OR email = ?");
		mysqli_stmt_bind_param($stmt, "ssss", $f["username"], $f["email"], $f["username"], $f["email"]);
		mysqli_stmt_execute($stmt);
		mysqli_stmt_store_result($stmt);
		if (mysqli_stmt_num_rows($stmt) > 0) {
			$errors[] = "That username or email is already in use.";
		}
		mysqli_stmt_close($stmt);

		if (empty($errors)) {
			mysqli_begin_transaction($conn);
			try {
				// Personal details
				$stmt = mysqli_prepare($conn,
					"INSERT INTO register (firstname, lastname, email, username,
					                       address_street, address_city, address_state,
					                       address_postcode, phone)
					 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
				mysqli_stmt_bind_param($stmt, "sssssssss",
					$f["fname"], $f["lname"], $f["email"], $f["username"],
					$f["address"], $f["cityname"], $f["state"], $f["postcode"], $f["phone"]);
				mysqli_stmt_execute($stmt);
				mysqli_stmt_close($stmt);

				// Login details (role is 'user' by default)
				$hash = password_hash($f["password"], PASSWORD_DEFAULT);
				$stmt = mysqli_prepare($conn,
					"INSERT INTO users (firstname, lastname, email, username, password_hash)
					 VALUES (?, ?, ?, ?, ?)");
				mysqli_stmt_bind_param($stmt, "sssss",
					$f["fname"], $f["lname"], $f["email"], $f["username"], $hash);
				mysqli_stmt_execute($stmt);
				mysqli_stmt_close($stmt);

				mysqli_commit($conn);
				mysqli_close($conn);
				header("Location: view_users.php?msg=added");
				exit;
			} catch (mysqli_sql_exception $ex) {
				mysqli_rollback($conn);
				$errors[] = "The user could not be saved. Please try again.";
			}
		}
		mysqli_close($conn);
	}
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="utf-8" />
	<meta name="viewport" content="width=device-width, initial-scale=1.0" />
	<meta name="description" content="Admin page to add a user" />
	<meta name="keywords" content="FloraDB, admin, users" />
	<meta name="author" content="VWZ" />
	<title>Add User</title>
	<link rel="stylesheet" href="style/style.css">
</head>
<body class="page-form">
<?php include "header.php" ?>

<main class="form-main">
<section>
	<h1>Add User</h1>

	<?php if (!empty($errors)) { ?>
		<p>Please fix the following problems:</p>
		<ul>
		<?php foreach ($errors as $err) { ?>
			<li><?php echo e($err); ?></li>
		<?php } ?>
		</ul>
	<?php } ?>

	<form method="post" action="user_add.php">
		<?php include "user_form.php"; ?>
		<br/>
		<button type="submit">Add User</button>
	</form>

	<p><a href="view_users.php">Back to the user list</a></p>
</section>
</main>

<?php include "footer.php" ?>
</body>
</html>
