<?php
/*
 * File:        identify_yiiyang.php
 * Author:      OYY
 * Description: Plant Identification (individual enhancement, Yii Yang's
 *              version). A logged-in user uploads a photo; the page compares
 *              it with the pictures of the plants in our collection and shows
 *              the matching plant. The uploaded photo is never saved.
 */
include "user_check.php";
$conn = include "db/connect.php";

/* Escape a value for safe display in HTML */
function e($s) {
	return htmlspecialchars((string)$s, ENT_QUOTES, "UTF-8");
}

/* Image comparison */
$match        = null;
$upload_error = "";
if (isset($_POST["identify"])) {
	if (!isset($_FILES["photo"]) || $_FILES["photo"]["error"] !== UPLOAD_ERR_OK) {
		$upload_error = "Please choose a photo to upload.";
	} elseif ($_FILES["photo"]["size"] > 5 * 1024 * 1024) {
		$upload_error = "The photo is larger than 5 MB. Please use a smaller image.";
	} else {
		$hash = substr(md5_file($_FILES["photo"]["tmp_name"]), 0, 16);

		$stmt = mysqli_prepare($conn,
			"SELECT id, scientific_name, common_name, family, genus, description, image
			 FROM plant WHERE image_hash = ? LIMIT 1");
		mysqli_stmt_bind_param($stmt, "s", $hash);
		mysqli_stmt_execute($stmt);
		$result = mysqli_stmt_get_result($stmt);
		if (mysqli_num_rows($result) > 0) {
			$match = mysqli_fetch_assoc($result);
		}
		mysqli_stmt_close($stmt);

		if ($match === null) {
			$all = mysqli_query($conn,
				"SELECT id, scientific_name, common_name, family, genus, description, image FROM plant");
			while ($p = mysqli_fetch_assoc($all)) {
				if ($p["image"] !== null && is_file($p["image"])
					&& substr(md5_file($p["image"]), 0, 16) === $hash) {
					$match = $p;
					break;
				}
			}
		}
		if ($match === null) {
			$upload_error = "No plant in our collection matches that photo.";
		}
	}
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="utf-8" />
	<meta name="viewport" content="width=device-width, initial-scale=1.0" />
	<meta name="description" content="Identify a plant from a photo using the FloraDB collection" />
	<meta name="keywords" content="FloraDB, identify, plant, photo" />
	<meta name="author" content="OYY" />
	<title>Identify a Plant</title>
	<link rel="stylesheet" href="style/style.css">
</head>
<body>

<?php include "header.php" ?>

<main class="identify-page">

	<section class="identify-panel">
		<h1>Plant Identification</h1>

		<section class="guidelines">
			<h2>Guidelines for Plant Identification</h2>

			<ul>
				<li>
					<strong>One picture:</strong>
					Upload one JPG or PNG picture of a single plant, 5 MB or smaller.
				</li>
				<li>
					<strong>Include a plant feature:</strong>
					Try to show a leaf, flower, fruit, or bark clearly.
				</li>
				<li>
					<strong>How it works:</strong>
					Your picture is compared with the pictures of the plants in our collection. A plant
					is only recognised when your picture is one of the pictures we already hold. To look
					a plant up by its name instead, use
					<a href="plant_search.php">Search Plants</a>.
				</li>
			</ul>
		</section>

		<?php if ($upload_error !== "") { ?>
		<section class="guidelines">
			<h2>The picture could not be matched</h2>
			<p><?php echo e($upload_error); ?></p>
		</section>
		<?php } ?>

		<form class="identify-form" method="post" action="identify_yiiyang.php" enctype="multipart/form-data">
			<div class="upload-area">
				<label for="photo">Image File</label>
				<input type="file" id="photo" name="photo" accept="image/jpeg,image/png" required="required" />
				<p>Upload 1 clear image of the plant.</p>
			</div>
			<button type="submit" name="identify" value="1">Identify</button>
		</form>
	</section>

	<?php if ($match !== null) { ?>
	<section class="identify-panel identification-result">
		<h2>Identification Result</h2>

		<div class="plant-overview">
			<section class="plant_names">
				<h3>Plant Names</h3>

				<dl>
					<dt><strong>Scientific Plant Name:</strong></dt>
					<dd><i><?php echo e($match["scientific_name"]); ?></i></dd>

					<dt><strong>Common Name:</strong></dt>
					<dd><?php echo e($match["common_name"]); ?></dd>

					<dt><strong>Family:</strong></dt>
					<dd><?php echo e($match["family"]); ?></dd>

					<dt><strong>Genus:</strong></dt>
					<dd><i><?php echo e($match["genus"]); ?></i></dd>
				</dl>
			</section>

			<aside class="plant-introduction">
				<h3>About This Plant</h3>
				<p><?php echo e($match["description"]); ?></p>
			</aside>
		</div>

		<?php if ($match["image"] !== null && is_file($match["image"])) { ?>
		<section class="identified-plants">
			<h3>Plant Identified</h3>

			<div class="plant-gallery">
				<figure>
					<img src="<?php echo e($match["image"]); ?>" alt="Picture of <?php echo e($match["scientific_name"]); ?>" />
					<figcaption><?php echo e($match["common_name"]); ?></figcaption>
				</figure>
			</div>
		</section>
		<?php } ?>
	</section>
	<?php } ?>

	<p class="text-center"><a href="identify.php">Back to all Identify versions</a></p>
</main>

<?php include "footer.php" ?>
</body>
</html>
<?php
mysqli_close($conn);
?>
