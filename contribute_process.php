<?php
/*
 * File:        contribute_process.php
 * Author:      LYH, VWZ, OYY
 * Description: Receives the contribution form. Validates the input, saves the
 *              plant photo in uploads/contributions/, stores the contribution
 *              in the contributions table with status "pending", and shows a
 *              confirmation or the list of problems.
 */

/* Only logged-in accounts may contribute */
include "user_check.php";

/* Only accept data sent from the form */
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
	header("Location: contribute.php");
	exit;
}

/* Escape a value for safe display in HTML */
function e($s) {
	return htmlspecialchars((string)$s, ENT_QUOTES, "UTF-8");
}

$upload_dir = "uploads/contributions/";
$max_size   = 2 * 1024 * 1024;     // 2 MB
$allowed    = array("image/jpeg" => "jpg", "image/png" => "png");

$errors = array();
$ok = false;
$photo_path = "";

$contributor = isset($_POST["contributor_name"]) ? trim($_POST["contributor_name"]) : "";
$plant       = isset($_POST["plant_name"]) ? trim($_POST["plant_name"]) : "";
$comments    = isset($_POST["comments"]) ? trim($_POST["comments"]) : "";

/* Server-side validation (same rules as the form) */
if (!preg_match('/^[A-Za-z ]{1,30}$/', $contributor)) {
	$errors[] = "Contributor name must be 1-30 letters and spaces only.";
}
if (!preg_match('/^[A-Za-z ]{1,50}$/', $plant)) {
	$errors[] = "Plant name must be 1-50 letters and spaces only.";
}
if (strlen($comments) > 500) {
	$errors[] = "Comments must be 500 characters or fewer.";
}

/* Check the photo */
if (!isset($_FILES["plant_image"]) || $_FILES["plant_image"]["error"] === UPLOAD_ERR_NO_FILE) {
	$errors[] = "Please choose a photo of the plant.";
} elseif ($_FILES["plant_image"]["error"] !== UPLOAD_ERR_OK) {
	$errors[] = "The photo could not be uploaded. It may be too large (max 2 MB).";
} elseif ($_FILES["plant_image"]["size"] > $max_size) {
	$errors[] = "The photo must be 2 MB or smaller.";
} else {
	// Check the real file content, not just the file name
	$info = @getimagesize($_FILES["plant_image"]["tmp_name"]);
	if ($info === false || !isset($allowed[$info["mime"]])) {
		$errors[] = "Only JPG and PNG photos are allowed.";
	}
}

/* Save the photo and the contribution */
if (empty($errors)) {
	if (!is_dir($upload_dir)) {
		mkdir($upload_dir, 0755, true);
	}
	// A random file name stops uploads from overwriting each other
	$photo_path = $upload_dir . "plant_" . bin2hex(random_bytes(8)) . "." . $allowed[$info["mime"]];

	if (!move_uploaded_file($_FILES["plant_image"]["tmp_name"], $photo_path)) {
		$errors[] = "The photo could not be saved. Please try again.";
	} else {
		$conn = include "db/connect.php";
		mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
		$user_id = (int)$_SESSION["user_id"];

		try {
			$stmt = mysqli_prepare($conn,
				"INSERT INTO contributions (user_id, contributor_name, plant_name, plant_photo, comments)
				 VALUES (?, ?, ?, ?, ?)");
			mysqli_stmt_bind_param($stmt, "issss", $user_id, $contributor, $plant, $photo_path, $comments);
			mysqli_stmt_execute($stmt);
			mysqli_stmt_close($stmt);
			$ok = true;
		} catch (mysqli_sql_exception $ex) {
			unlink($photo_path);     // do not keep a photo with no record
			$errors[] = "Sorry, your contribution could not be saved. Please try again later.";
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
	<meta name="description" content="Contribution result" />
	<meta name="keywords" content="FloraDB, contribute" />
	<meta name="author" content="LYH" />
	<title>Contribution Process</title>
	<link rel="stylesheet" href="style/style.css">
</head>
<body class="page-form">
<?php include "header.php" ?>

<main class="form-main">
<section>
	<?php if ($ok) { ?>

		<h1>Contribution Submitted</h1>
		<p>Thank you! An admin will check your contribution. It will appear on the
		   <a href="contributor.php">Contributor</a> page once it is approved.</p>

		<p>
			Contributor name: <?php echo e($contributor); ?><br/>
			Plant name: <?php echo e($plant); ?><br/>
			Comments: <?php echo $comments === "" ? "(none)" : nl2br(e($comments)); ?>
		</p>
		<figure>
			<img src="<?php echo e($photo_path); ?>" alt="Photo of <?php echo e($plant); ?>" />
			<figcaption>Your photo</figcaption>
		</figure>

		<p><a href="contribute.php">Submit another contribution</a></p>

	<?php } else { ?>

		<h1>Contribution Not Submitted</h1>
		<p>Please fix the following problems:</p>
		<ul>
		<?php foreach ($errors as $err) { ?>
			<li><?php echo e($err); ?></li>
		<?php } ?>
		</ul>
		<p><a href="contribute.php">Back to the Contribution Form</a></p>

	<?php } ?>
</section>
</main>

<?php include "footer.php" ?>
</body>
</html>
