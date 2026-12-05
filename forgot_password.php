<?php
/*
 * File:        forgot_password.php
 * Author:      VWZ
 * Description: Lets a user who forgot their password set a new one.
 *              The user proves who they are by entering their username,
 *              email and phone number, which must all match the database.
 *              (A real site would email a reset link, but XAMPP cannot send
 *              email, so the stored details are used instead.)
 *              The admin password cannot be reset here.
 */
session_start();
include "user_functions.php";

$errors = array();
$done = false;
$username = "";
$email = "";
$phone = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
	$username = isset($_POST["username"]) ? trim($_POST["username"]) : "";
	$email    = isset($_POST["email"]) ? trim($_POST["email"]) : "";
	$phone    = isset($_POST["phone"]) ? trim($_POST["phone"]) : "";
	$new      = isset($_POST["new_password"]) ? $_POST["new_password"] : "";
	$confirm  = isset($_POST["confirm_password"]) ? $_POST["confirm_password"] : "";

	// Check the format first, using the same rules as register.php
	if (!preg_match('/^[A-Za-z]{1,25}$/', $username)) {
		$errors[] = "Username must be 1-25 letters only.";
	}
	if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
		$errors[] = "Please enter a valid email address.";
	}
	if (!preg_match('/^\(\d{2}\) +\d{4}-\d{4}$/', $phone)) {
		$errors[] = "Phone must be in the format (##) ####-####.";
	}
	if (strlen($new) < 8) {
		$errors[] = "The new password must be at least 8 characters.";
	}
	if ($new !== $confirm) {
		$errors[] = "The new passwords do not match.";
	}

	if (empty($errors)) {
		$conn = include "db/connect.php";

		// All three details must belong to the same normal user account
		$stmt = mysqli_prepare($conn,
			"SELECT u.id FROM users u
			 JOIN register r ON r.username = u.username
			 WHERE u.username = ? AND u.email = ? AND r.phone = ? AND u.role <> 'admin'");
		mysqli_stmt_bind_param($stmt, "sss", $username, $email, $phone);
		mysqli_stmt_execute($stmt);
		$row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
		mysqli_stmt_close($stmt);

		if ($row) {
			$hash = password_hash($new, PASSWORD_DEFAULT);
			$stmt = mysqli_prepare($conn, "UPDATE users SET password_hash = ? WHERE id = ?");
			mysqli_stmt_bind_param($stmt, "si", $hash, $row["id"]);
			mysqli_stmt_execute($stmt);
			mysqli_stmt_close($stmt);
			$done = true;
		} else {
			// Do not say which detail was wrong, so nobody can guess accounts
			$errors[] = "These details do not match any account.";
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
	<meta name="description" content="Reset a forgotten password" />
	<meta name="keywords" content="FloraDB, password" />
	<meta name="author" content="VWZ" />
	<title>Forgot Password</title>
	<link rel="stylesheet" href="style/style.css">
</head>
<body class="page-form">
<?php include "header.php" ?>

<main class="form-main">
<section>
	<h1>Forgot Password</h1>

	<?php if ($done) { ?>
		<p><strong>Your password has been reset.</strong> You can now log in with your new password.</p>
		<p><a href="login.php">Go to Login</a></p>
	<?php } else { ?>
		<p>Enter the username, email and phone number you registered with, then choose a new password.</p>

		<?php if (!empty($errors)) { ?>
			<p>Please fix the following problems:</p>
			<ul>
			<?php foreach ($errors as $err) { ?>
				<li><?php echo e($err); ?></li>
			<?php } ?>
			</ul>
		<?php } ?>

		<form method="post" action="forgot_password.php">
			<label for="username">Username:</label>
			<input type="text" id="username" name="username" required="required" maxlength="25" pattern="[A-Za-z]+" value="<?php echo e($username); ?>" /><br/>

			<label for="email">Email:</label>
			<input type="email" id="email" name="email" required="required" maxlength="100" value="<?php echo e($email); ?>" /><br/>

			<label for="phone">Phone:</label>
			<input type="tel" id="phone" name="phone" required="required" placeholder="(##) ####-####" pattern="\(\d{2}\) +\d{4}-\d{4}" value="<?php echo e($phone); ?>" /><br/>

			<label for="new_password">New password (at least 8 characters):</label>
			<input type="password" id="new_password" name="new_password" required="required" minlength="8" /><br/>

			<label for="confirm_password">Confirm new password:</label>
			<input type="password" id="confirm_password" name="confirm_password" required="required" minlength="8" /><br/>

			<button type="submit">Reset Password</button>
		</form>

		<p><a href="login.php">Back to Login</a></p>
	<?php } ?>
</section>
</main>

<?php include "footer.php" ?>
</body>
</html>
