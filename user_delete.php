<?php
/*
 * File:        user_delete.php
 * Author:      VWZ
 * Description: Admin page to delete a user. Opening the page shows a
 *              confirmation; the account is only deleted when the admin
 *              confirms (POST). The admin account cannot be deleted.
 */

/* Only logged-in admins may see this page */
include "admin_check.php";
include "user_functions.php";

$blocked = "";
$error = "";

$id = isset($_REQUEST["id"]) ? (int)$_REQUEST["id"] : 0;

$conn = include "db/connect.php";
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

/* Load the user that is about to be deleted */
$stmt = mysqli_prepare($conn, "SELECT id, firstname, lastname, email, username, role FROM users WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$user) {
	$blocked = "This user does not exist.";
} elseif ($user["role"] === "admin") {
	$blocked = "The admin account can only be viewed. It cannot be deleted.";
}

/* Delete only after the admin presses the confirm button */
if ($blocked === "" && $_SERVER["REQUEST_METHOD"] === "POST") {
	mysqli_begin_transaction($conn);
	try {
		$stmt = mysqli_prepare($conn, "DELETE FROM register WHERE username = ?");
		mysqli_stmt_bind_param($stmt, "s", $user["username"]);
		mysqli_stmt_execute($stmt);
		mysqli_stmt_close($stmt);

		$stmt = mysqli_prepare($conn, "DELETE FROM users WHERE id = ? AND role <> 'admin'");
		mysqli_stmt_bind_param($stmt, "i", $id);
		mysqli_stmt_execute($stmt);
		mysqli_stmt_close($stmt);

		mysqli_commit($conn);
		mysqli_close($conn);
		header("Location: view_users.php?msg=deleted");
		exit;
	} catch (mysqli_sql_exception $ex) {
		mysqli_rollback($conn);
		$error = "The user could not be deleted. Please try again.";
	}
}
mysqli_close($conn);
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="utf-8" />
	<meta name="viewport" content="width=device-width, initial-scale=1.0" />
	<meta name="description" content="Admin page to delete a user" />
	<meta name="keywords" content="FloraDB, admin, users" />
	<meta name="author" content="VWZ" />
	<title>Delete User</title>
	<link rel="stylesheet" href="style/style.css">
</head>
<body class="page-form">
<?php include "header.php" ?>

<main class="form-main">
<section>
	<h1>Delete User</h1>

	<?php if ($blocked !== "") { ?>
		<p><?php echo e($blocked); ?></p>
	<?php } else { ?>
		<?php if ($error !== "") { ?>
			<p><?php echo e($error); ?></p>
		<?php } ?>

		<p>Are you sure you want to delete this account? This cannot be undone.</p>
		<p>
			Name: <strong><?php echo e($user["firstname"] . " " . $user["lastname"]); ?></strong><br/>
			Username: <strong><?php echo e($user["username"]); ?></strong><br/>
			Email: <strong><?php echo e($user["email"]); ?></strong>
		</p>

		<form method="post" action="user_delete.php">
			<input type="hidden" name="id" value="<?php echo e($id); ?>" />
			<button type="submit">Yes, delete this user</button>
		</form>
	<?php } ?>

	<p><a href="view_users.php">Cancel and go back to the user list</a></p>
</section>
</main>

<?php include "footer.php" ?>
</body>
</html>
