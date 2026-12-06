<?php
/*
 * File:        plant_add.php
 * Author:      VWZ
 * Description: Admin page to add a new plant to the plant table.
 *              The picture is saved in uploads/plants/.
 */

/* Only logged-in admins may see this page */
include "admin_check.php";
include "plant_functions.php";

$is_new = true;
$errors = array();
$p = array("scientific_name" => "", "common_name" => "", "family" => "", "genus" => "", "description" => "");

if ($_SERVER["REQUEST_METHOD"] === "POST") {
	$p = read_plant_form();
	$errors = validate_plant_form($p);

	$conn = include "db/connect.php";
	mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

	// The scientific name must be unique
	if (empty($errors)) {
		$stmt = mysqli_prepare($conn, "SELECT id FROM plant WHERE scientific_name = ?");
		mysqli_stmt_bind_param($stmt, "s", $p["scientific_name"]);
		mysqli_stmt_execute($stmt);
		mysqli_stmt_store_result($stmt);
		if (mysqli_stmt_num_rows($stmt) > 0) {
			$errors[] = "A plant with this scientific name already exists.";
		}
		mysqli_stmt_close($stmt);
	}

	// Save the picture only when everything else is valid
	if (empty($errors)) {
		$image = save_plant_image($errors);
		if ($image === "") {
			$errors[] = "Please choose a picture of the plant.";
		}
	}

	if (empty($errors)) {
		try {
			$stmt = mysqli_prepare($conn,
				"INSERT INTO plant (scientific_name, common_name, family, genus, description, image)
				 VALUES (?, ?, ?, ?, ?, ?)");
			mysqli_stmt_bind_param($stmt, "ssssss",
				$p["scientific_name"], $p["common_name"], $p["family"], $p["genus"], $p["description"], $image);
			mysqli_stmt_execute($stmt);
			mysqli_stmt_close($stmt);
			mysqli_close($conn);
			header("Location: view_plants.php?msg=added");
			exit;
		} catch (mysqli_sql_exception $ex) {
			delete_plant_image($image);     // do not keep a picture with no record
			$errors[] = "The plant could not be saved. Please try again.";
		}
	}
	mysqli_close($conn);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="utf-8" />
	<meta name="viewport" content="width=device-width, initial-scale=1.0" />
	<meta name="description" content="Admin page to add a plant" />
	<meta name="keywords" content="FloraDB, admin, plants" />
	<meta name="author" content="VWZ" />
	<title>Add Plant</title>
	<link rel="stylesheet" href="style/style.css">
</head>
<body class="page-form">
<?php include "header.php" ?>

<main class="form-main">
<section>
	<h1>Add Plant</h1>

	<?php if (!empty($errors)) { ?>
		<p>Please fix the following problems:</p>
		<ul>
		<?php foreach ($errors as $err) { ?>
			<li><?php echo e($err); ?></li>
		<?php } ?>
		</ul>
	<?php } ?>

	<form method="post" action="plant_add.php" enctype="multipart/form-data">
		<?php include "plant_form.php"; ?>
		<br/>
		<button type="submit">Add Plant</button>
	</form>

	<p><a href="view_plants.php">Back to the plant list</a></p>
</section>
</main>

<?php include "footer.php" ?>
</body>
</html>
