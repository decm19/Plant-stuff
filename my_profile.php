<?php
/*
 * File:        my_profile.php
 * Author:      VWZ
 * Description: Profile page for a logged-in user, laid out like the
 *              project member profile pages. It shows the user's details
 *              and three forms: upload a profile picture, Edit Details and
 *              Change Password. The buttons open their form on the right
 *              (my_profile.php?edit=details / password).
 *              All forms are processed by my_profile_process.php, which
 *              sends the result back through the session.
 */

/* Only logged-in accounts may see this page */
include "user_check.php";

/* The admin account cannot be edited, so admins go to the admin pages */
if ($_SESSION["role"] === "admin") {
	header("Location: view_register.php");
	exit;
}

include "user_functions.php";

$conn = include "db/connect.php";
$user_id  = (int)$_SESSION["user_id"];
$max_size = 2 * 1024 * 1024;     // 2 MB, must match my_profile_process.php

/* Load the account and its personal details (linked by username) */
$stmt = mysqli_prepare($conn,
	"SELECT u.firstname, u.lastname, u.email, u.username, u.profile_picture,
	        r.address_street, r.address_city, r.address_state,
	        r.address_postcode, r.phone, r.reg_date
	 FROM users u LEFT JOIN register r ON r.username = u.username
	 WHERE u.id = ?");
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);
mysqli_close($conn);

/* The account was deleted while logged in: end the session */
if (!$user) {
	header("Location: logout.php");
	exit;
}

/* Result from my_profile_process.php (shown once, then removed) */
$result = isset($_SESSION["profile_result"]) ? $_SESSION["profile_result"] : null;
unset($_SESSION["profile_result"]);

/* Which form is open on the right: "" (just the details), "details" or "password" */
$mode = (isset($_GET["edit"]) && in_array($_GET["edit"], array("details", "password"), true)) ? $_GET["edit"] : "";

/* Values for the details form: what the user typed (after an error) or the saved values */
if ($result !== null && $result["form"] !== null) {
	$f = $result["form"];
} else {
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
}
$is_new = false;          // used by user_form.php: editing, username not changed
$show_password = false;   // the password has its own form

/* Show the uploaded picture, or the default one */
$picture = ($user["profile_picture"] !== null && is_file($user["profile_picture"]))
	? $user["profile_picture"] : "images/default-avatar.svg";

/* Print the message or errors, but only next to the form they belong to */
function show_result($result, $for) {
	if ($result === null || $result["for"] !== $for) {
		return;
	}
	if ($result["message"] !== "") {
		echo "<p><strong>" . e($result["message"]) . "</strong></p>\n";
	}
	if (!empty($result["errors"])) {
		echo "<p>Please fix the following problems:</p>\n<ul>\n";
		foreach ($result["errors"] as $err) {
			echo "<li>" . e($err) . "</li>\n";
		}
		echo "</ul>\n";
	}
}
?>
<!DOCTYPE html>
<html lang="en" class="height-100">
<head>
	<meta charset="utf-8" />
	<meta name="viewport" content="width=device-width, initial-scale=1.0" />
	<meta name="description" content="Your FloraDB profile" />
	<meta name="keywords" content="FloraDB, profile" />
	<meta name="author" content="VWZ" />
	<title>My Profile</title>
	<link rel="stylesheet" href="style/style.css">
</head>
<body class="height-100 flex flex-col">
<?php include "header.php" ?>

<main class="flex-grow p-1 flex justify-content-center">
	<div class="background-white width-max-70 margin-horizontal-auto corner-1 p-1 flex flex-responsive flex-grow gap-1">

		<!-- Left: picture, name and buttons -->
		<div class="flex-basis-0 flex-grow flex flex-col align-items-center justify-content-start gap-0">
			<img src="<?php echo e($picture); ?>" alt="<?php echo e($user["firstname"]); ?>'s profile picture"
				class="max-width-15 corner-100 aspect-ratio-1 object-cover border-groove border-ffffff10 p-20px" />
			<div class="font-size-200 text-center"><?php echo e($user["firstname"] . " " . $user["lastname"]); ?></div>
			<p class="text-center">
				@<?php echo e($user["username"]); ?>
				<?php if ($user["reg_date"] !== null) { ?>
					<br/>Member since <?php echo e(date("j F Y", strtotime($user["reg_date"]))); ?>
				<?php } ?>
			</p>

			<!-- Change profile picture -->
			<?php show_result($result, "photo"); ?>
			<form class="form-main text-center" method="post" action="my_profile_process.php" enctype="multipart/form-data">
				<input type="hidden" name="action" value="photo" />
				<input type="hidden" name="MAX_FILE_SIZE" value="<?php echo $max_size; ?>" />
				<label for="photo">Change profile picture (JPG or PNG, max 2 MB):</label>
				<input type="file" id="photo" name="photo" accept="image/jpeg,image/png" required="required" />
				<br/><br/>
				<button type="submit">Upload Picture</button>
			</form>

			<!-- Buttons that open a form on the right -->
			<div class="family-buttons justify-content-center">
				<a class="family-btn" href="my_profile.php?edit=details">Edit Details</a>
				<a class="family-btn" href="my_profile.php?edit=password">Change Password</a>
			</div>
		</div>
		<hr>

		<!-- Right: details, or the form chosen with a button -->
		<div class="flex-basis-0 flex-grow">

			<?php if ($mode === "details") { ?>
				<h2>Edit Details</h2>
				<div class="form-main width-100">
					<?php show_result($result, "details"); ?>
					<form method="post" action="my_profile_process.php">
						<input type="hidden" name="action" value="details" />
						<?php include "user_form.php"; ?>
						<br/>
						<button type="submit">Save Details</button>
					</form>
					<p><a href="my_profile.php">Cancel</a></p>
				</div>

			<?php } elseif ($mode === "password") { ?>
				<h2>Change Password</h2>
				<div class="form-main width-100">
					<?php show_result($result, "password"); ?>
					<form method="post" action="my_profile_process.php">
						<input type="hidden" name="action" value="password" />

						<label for="current_password">Current password:</label>
						<input type="password" id="current_password" name="current_password" required="required" /><br/>

						<label for="new_password">New password (at least 8 characters):</label>
						<input type="password" id="new_password" name="new_password" required="required" minlength="8" /><br/>

						<label for="confirm_password">Confirm new password:</label>
						<input type="password" id="confirm_password" name="confirm_password" required="required" minlength="8" /><br/>

						<button type="submit">Change Password</button>
					</form>
					<p><a href="my_profile.php">Cancel</a></p>
				</div>

			<?php } else { ?>
				<h2>About me</h2>
				<?php show_result($result, "details"); show_result($result, "password"); ?>

				<h3>My details</h3>
				<ul>
					<li>Full name: <?php echo e($user["firstname"] . " " . $user["lastname"]); ?></li>
					<li>Username: <?php echo e($user["username"]); ?></li>
					<li>Email: <?php echo e($user["email"]); ?></li>
					<li>Phone: <?php echo e((string)$user["phone"]); ?></li>
					<li>Address: <?php echo e($user["address_street"] . ", " . $user["address_postcode"] . " " . $user["address_city"] . ", " . $user["address_state"]); ?></li>
				</ul>
			<?php } ?>

		</div>
	</div>
</main>

<?php include "footer.php" ?>
</body>
</html>
