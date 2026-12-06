<?php
/*
 * File:        plant_edit.php
 * Author:      VWZ
 * Description: Admin page to edit a plant. A new picture is optional;
 *              when one is uploaded, the old uploaded picture is deleted.
 */

/* Only logged-in admins may see this page */
include "admin_check.php";
include "plant_functions.php";

$is_new = false;
$errors = array();
$id = isset($_REQUEST["id"]) ? (int)$_REQUEST["id"] : 0;

$conn = include "db/connect.php";
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

/* Load the plant */
$stmt = mysqli_prepare($conn,
	"SELECT id, scientific_name, common_name, family, genus, description, image FROM plant WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$plant = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if ($plant) {
	$current_image = $plant["image"];
	$p = array(
		"scientific_name" => $plant["scientific_name"],
		"common_name"     => (string)$plant["common_name"],
		"family"          => $plant["family"],
		"genus"           => $plant["genus"],
		"description"     => (string)$plant["description"]
	);

	if ($_SERVER["REQUEST_METHOD"] === "POST") {
		$p = read_plant_form();
		$errors = validate_plant_form($p);

		// The scientific name must not belong to another plant
		if (empty($errors)) {
			$stmt = mysqli_prepare($conn, "SELECT id FROM plant WHERE scientific_name = ? AND id <> ?");
			mysqli_stmt_bind_param($stmt, "si", $p["scientific_name"], $id);
			mysqli_stmt_execute($stmt);
			mysqli_stmt_store_result($stmt);
			if (mysqli_stmt_num_rows($stmt) > 0) {
				$errors[] = "Another plant already has this scientific name.";
			}
			mysqli_stmt_close($stmt);
		}

		// A new picture is optional
		$new_image = "";
		if (empty($errors)) {
			$new_image = save_plant_image($errors);
		}

		if (empty($errors)) {
			$image = ($new_image !== "") ? $new_image : $current_image;
			try {
				// A new picture needs a new fingerprint for Identify, so clear the old one
				$hash_sql = ($new_image !== "") ? ", image_hash = NULL" : "";
				$stmt = mysqli_prepare($conn,
					"UPDATE plant SET scientific_name = ?, common_name = ?, family = ?, genus = ?,
					        description = ?, image = ?" . $hash_sql . "
					 WHERE id = ?");
				mysqli_stmt_bind_param($stmt, "ssssssi",
					$p["scientific_name"], $p["common_name"], $p["family"], $p["genus"],
					$p["description"], $image, $id);
				mysqli_stmt_execute($stmt);
				mysqli_stmt_close($stmt);

				if ($new_image !== "") {
					delete_plant_image($current_image);   // remove the replaced picture
				}
				mysqli_close($conn);
				header("Location: view_plants.php?msg=updated");
				exit;
			} catch (mysqli_sql_exception $ex) {
				if ($new_image !== "") {
					delete_plant_image($new_image);
				}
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
	<meta name="description" content="Admin page to edit a plant" />
	<meta name="keywords" content="FloraDB, admin, plants" />
	<meta name="author" content="VWZ" />
	<title>Edit Plant</title>
	<link rel="stylesheet" href="style/style.css">
</head>
<body class="page-form">
<?php include "header.php" ?>

<main class="form-main">
<section>
	<h1>Edit Plant</h1>

	<?php if (!$plant) { ?>
		<p>This plant does not exist.</p>
	<?php } else { ?>
		<?php if (!empty($errors)) { ?>
			<p>Please fix the following problems:</p>
			<ul>
			<?php foreach ($errors as $err) { ?>
				<li><?php echo e($err); ?></li>
			<?php } ?>
			</ul>
		<?php } ?>

		<form method="post" action="plant_edit.php" enctype="multipart/form-data">
			<input type="hidden" name="id" value="<?php echo e($id); ?>" />
			<?php include "plant_form.php"; ?>
			<br/>
			<button type="submit">Save Changes</button>
		</form>
	<?php } ?>

	<p><a href="view_plants.php">Back to the plant list</a></p>
</section>
</main>

<?php include "footer.php" ?>
</body>
</html>
