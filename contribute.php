<?php
/*
 * File:        contribute.php
 * Author:      LYH, VWZ, OYY
 * Description: Contribution form. Only logged-in users may contribute.
 *              The user sends a plant name, a photo (JPG/PNG, max 2 MB) and
 *              comments to contribute_process.php. Contributions are shown
 *              on the Contributor page after an admin approves them.
 */

/* Only logged-in accounts may contribute */
include "user_check.php";

$conn = include "db/connect.php";

/* Fill in the contributor name with the logged-in user's name */
$stmt = mysqli_prepare($conn, "SELECT firstname, lastname FROM users WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $_SESSION["user_id"]);
mysqli_stmt_execute($stmt);
$me = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);
mysqli_close($conn);

$default_name = $me ? $me["firstname"] . " " . $me["lastname"] : "";

/* Escape a value for safe display in HTML */
function e($s) {
	return htmlspecialchars((string)$s, ENT_QUOTES, "UTF-8");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="utf-8" />
	<meta name="viewport" content="width=device-width, initial-scale=1.0" />
	<meta name="description" content="Share a plant photo with FloraDB" />
	<meta name="keywords" content="FloraDB, contribute" />
	<meta name="author" content="LYH" />
	<title>Contribution Form</title>
	<link rel="stylesheet" href="style/style.css">
</head>

<body class="page-form">
<?php include "header.php" ?>
<main class="form-main">
<section>
	<h1>Contribution Form</h1>
	<p>Share a plant you have found. Your contribution will appear on the
	   <a href="contributor.php">Contributor</a> page after an admin has checked it.</p>

	<form id="contribute" method="post" action="contribute_process.php" enctype="multipart/form-data">
		<input type="hidden" name="MAX_FILE_SIZE" value="2097152" />

		<p>
			<label for="contributor_name">Contributor name:</label>
			<input type="text" id="contributor_name" name="contributor_name" required="required" maxlength="30" pattern="[a-zA-Z ]+" value="<?php echo e($default_name); ?>" />
		</p>

		<p>
			<label for="plant_name">Plant name:</label>
			<input type="text" id="plant_name" name="plant_name" required="required" maxlength="50" pattern="[a-zA-Z ]+" />
		</p>

		<p>
			<label for="plant_image">Photo of the plant (JPG or PNG, max 2 MB):</label>
			<input type="file" id="plant_image" name="plant_image" accept="image/jpeg,image/png" required="required" />
		</p>

		<p>
			<label for="comments">Comments (max 500 characters):</label>
			<textarea rows="5" cols="30" id="comments" name="comments" maxlength="500"></textarea>
		</p>

		<button type="submit">Submit</button>
		<button type="reset">Reset</button>
	</form>
</section>
</main>
<?php include "footer.php" ?>
</body>
</html>
