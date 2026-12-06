<?php
/*
 * File:        plant_delete.php
 * Author:      VWZ
 * Description: Admin page to delete a plant. Opening the page shows a
 *              confirmation; the plant is only deleted when the admin
 *              confirms (POST). An uploaded picture is deleted with it.
 */

/* Only logged-in admins may see this page */
include "admin_check.php";
include "plant_functions.php";

$error = "";
$id = isset($_REQUEST["id"]) ? (int)$_REQUEST["id"] : 0;

$conn = include "db/connect.php";
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

/* Load the plant that is about to be deleted */
$stmt = mysqli_prepare($conn, "SELECT id, scientific_name, common_name, family, genus, image FROM plant WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$plant = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

/* Delete only after the admin presses the confirm button */
if ($plant && $_SERVER["REQUEST_METHOD"] === "POST") {
	try {
		$stmt = mysqli_prepare($conn, "DELETE FROM plant WHERE id = ?");
		mysqli_stmt_bind_param($stmt, "i", $id);
		mysqli_stmt_execute($stmt);
		mysqli_stmt_close($stmt);
		delete_plant_image($plant["image"]);
		mysqli_close($conn);
		header("Location: view_plants.php?msg=deleted");
		exit;
	} catch (mysqli_sql_exception $ex) {
		$error = "The plant could not be deleted. Please try again.";
	}
}
mysqli_close($conn);
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="utf-8" />
	<meta name="viewport" content="width=device-width, initial-scale=1.0" />
	<meta name="description" content="Admin page to delete a plant" />
	<meta name="keywords" content="FloraDB, admin, plants" />
	<meta name="author" content="VWZ" />
	<title>Delete Plant</title>
	<link rel="stylesheet" href="style/style.css">
</head>
<body class="page-form">
<?php include "header.php" ?>

<main class="form-main">
<section>
	<h1>Delete Plant</h1>

	<?php if (!$plant) { ?>
		<p>This plant does not exist.</p>
	<?php } else { ?>
		<?php if ($error !== "") { ?>
			<p><?php echo e($error); ?></p>
		<?php } ?>

		<p>Are you sure you want to delete this plant? It will disappear from the Species page and the search. This cannot be undone.</p>
		<p>
			Scientific name: <strong><em><?php echo e($plant["scientific_name"]); ?></em></strong><br/>
			Common name: <strong><?php echo e($plant["common_name"]); ?></strong><br/>
			Family / Genus: <strong><?php echo e($plant["family"] . " / " . $plant["genus"]); ?></strong>
		</p>

		<form method="post" action="plant_delete.php">
			<input type="hidden" name="id" value="<?php echo e($id); ?>" />
			<button type="submit">Yes, delete this plant</button>
		</form>
	<?php } ?>

	<p><a href="view_plants.php">Cancel and go back to the plant list</a></p>
</section>
</main>

<?php include "footer.php" ?>
</body>
</html>
