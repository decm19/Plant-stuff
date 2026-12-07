<?php
/*
 * File:        identify_wuzhen.php
 * Author:      VWZ (Voon Wu Zhen)
 * Description: Plant Identification by photo (individual enhancement).
 *              A logged-in user uploads a plant photo. The photo is sent to
 *              the Pl@ntNet identification API (identify_api.php), and each
 *              species it suggests is looked up in our plant table: plants
 *              in our collection are shown with our own details and picture.
 *              The uploaded photo is never saved on our server.
 */

/* Only logged-in accounts may use Identify */
include "user_check.php";
include "identify_config.php";
include "identify_api.php";

/* Escape a value for safe display in HTML */
function e($s) {
	return htmlspecialchars((string)$s, ENT_QUOTES, "UTF-8");
}

/* Describe the API's confidence in words */
function confidence_label($score) {
	if ($score >= 50) {
		return "Likely match";
	}
	if ($score >= 20) {
		return "Possible match";
	}
	return "Low confidence";
}

$max_size = 2 * 1024 * 1024;
$ready    = identify_api_available() && PLANTNET_API_KEY !== "";
$errors   = array();
$matches  = null;     // the API's suggestions after a search
$photo    = "";       // the uploaded photo, shown back as a data URI

if ($ready && $_SERVER["REQUEST_METHOD"] === "POST") {
	$allowed = array("image/jpeg", "image/png");

	if (!isset($_FILES["photo"]) || $_FILES["photo"]["error"] === UPLOAD_ERR_NO_FILE) {
		$errors[] = "Please choose a photo of the plant.";
	} elseif ($_FILES["photo"]["error"] !== UPLOAD_ERR_OK || $_FILES["photo"]["size"] > $max_size) {
		$errors[] = "The photo could not be uploaded. It must be 2 MB or smaller.";
	} else {
		$info = @getimagesize($_FILES["photo"]["tmp_name"]);
		if ($info === false || !in_array($info["mime"], $allowed, true)) {
			$errors[] = "Only JPG and PNG photos are allowed.";
		}
	}

	if (empty($errors)) {
		// Read straight from PHP's temporary upload file, which PHP deletes
		// when the request ends, so the photo is never stored on our server.
		$tmp = $_FILES["photo"]["tmp_name"];
		$photo = "data:" . $info["mime"] . ";base64," . base64_encode(file_get_contents($tmp));

		$api_error = "";
		$matches = identify_plant($tmp, $info["mime"], 3, $api_error);
		if ($matches === false) {
			$errors[] = $api_error;
			$matches = null;
		}
	}

	/* Look up every suggested species in our plant table */
	if (!empty($matches)) {
		$conn = include "db/connect.php";
		$stmt = mysqli_prepare($conn,
			"SELECT scientific_name, common_name, family, genus, description, image
			 FROM plant WHERE scientific_name = ?");
		foreach ($matches as $i => $m) {
			mysqli_stmt_bind_param($stmt, "s", $m["scientific_name"]);
			mysqli_stmt_execute($stmt);
			$matches[$i]["ours"] = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));   // null if not in our collection
		}
		mysqli_stmt_close($stmt);
		mysqli_close($conn);
	}
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="utf-8" />
	<meta name="viewport" content="width=device-width, initial-scale=1.0" />
	<meta name="description" content="Identify a plant by uploading a photo" />
	<meta name="keywords" content="FloraDB, identify, plant photo, Pl@ntNet" />
	<meta name="author" content="VWZ" />
	<title>Identify by Photo</title>
	<link rel="stylesheet" href="style/style.css">
</head>
<body>
<?php include "header.php" ?>

<main class="identify-page">

	<section class="identify-panel">
		<h1>Identify by Photo</h1>

		<section class="guidelines">
			<h2>How it works</h2>
			<ul>
				<li>Upload a clear photo of one plant (JPG or PNG, max 2 MB). A close-up of a leaf, flower or fruit works best.</li>
				<li>The photo is identified by the Pl@ntNet plant recognition service, which knows tens of thousands of species.</li>
				<li>Each suggested species is then looked up in our own plant collection. Plants we have are shown with our details and picture.</li>
				<li>Your photo is only used for the identification and is <strong>not saved</strong> on our server.</li>
				<li>An internet connection is needed. You can also try <a href="plant_search.php">Search Plants</a>.</li>
			</ul>
		</section>

		<?php if (!identify_api_available()) { ?>
			<p><strong>Photo identification is not available on this server</strong> because the PHP cURL extension is turned off.
			   You can still use <a href="plant_search.php">Search Plants</a>.</p>
		<?php } elseif (PLANTNET_API_KEY === "") { ?>
			<p><strong>Photo identification is not set up yet:</strong> the Pl@ntNet API key is missing in identify_config.php.
			   You can still use <a href="plant_search.php">Search Plants</a>.</p>
		<?php } else { ?>
			<?php if (!empty($errors)) { ?>
				<p>Sorry, the photo could not be identified:</p>
				<ul>
				<?php foreach ($errors as $err) { ?>
					<li><?php echo e($err); ?></li>
				<?php } ?>
				</ul>
			<?php } ?>

			<form class="identify-form" method="post" action="identify_wuzhen.php" enctype="multipart/form-data">
				<div class="upload-area">
					<label for="photo">Choose a plant photo</label>
					<input type="hidden" name="MAX_FILE_SIZE" value="<?php echo $max_size; ?>" />
					<input type="file" id="photo" name="photo" accept="image/jpeg,image/png" required="required" />
					<p>JPG or PNG, max 2 MB</p>
				</div>
				<button type="submit">Identify Plant</button>
			</form>
		<?php } ?>
	</section>

	<?php if ($matches !== null) { ?>
	<section class="identify-panel identification-result">
		<h2>Identification Result</h2>

		<?php if (empty($matches)) { ?>
			<p class="text-center">No plant was recognised in this photo. Try a clearer close-up of a leaf or flower,
			   or use <a href="plant_search.php">Search Plants</a>.</p>
		<?php } else { $best = $matches[0]; $ours = $best["ours"]; ?>

			<p class="text-center">
				<strong><?php echo e(confidence_label($best["score"])); ?>:</strong>
				<em><?php echo e($best["scientific_name"]); ?></em> (<?php echo e($best["score"]); ?>% confidence).
				<?php echo $ours ? "This plant is in our collection." : "This plant is not in our collection yet."; ?>
			</p>

			<div class="plant-overview">
				<section class="plant_names">
					<h3>Your Photo</h3>
					<img class="width-100" src="<?php echo $photo; ?>" alt="The photo you uploaded" />
				</section>

				<aside class="plant-introduction">
					<h3><em><?php echo e($best["scientific_name"]); ?></em></h3>
					<dl>
						<dt>Common name</dt>
						<dd><?php echo e($ours && $ours["common_name"] !== "" ? $ours["common_name"] : (empty($best["common_names"]) ? "-" : implode(", ", array_slice($best["common_names"], 0, 3)))); ?></dd>
						<dt>Family / Genus</dt>
						<dd><?php echo e($best["family"] . " / " . $best["genus"]); ?></dd>
						<dt>Confidence</dt>
						<dd><?php echo e($best["score"]); ?>% (<?php echo e(confidence_label($best["score"])); ?>)</dd>
						<dt>In our collection</dt>
						<dd><?php echo $ours ? "Yes" : "No"; ?></dd>
					</dl>
					<?php if ($ours) { ?>
						<p><?php echo e($ours["description"]); ?></p>
						<p><a href="explorer3.php#<?php echo e(strtolower($ours["family"])); ?>">See it on the Species page</a></p>
					<?php } else { ?>
						<p>We do not have this plant in our collection yet. You can help by sending a photo through the
						   <a href="contribute.php">Contribution form</a>.</p>
					<?php } ?>
				</aside>
			</div>

			<section class="identified-plants">
				<h3>Top Suggestions</h3>
				<div class="table-wrap">
				<table>
					<thead>
						<tr>
							<th scope="col">Rank</th>
							<th scope="col">Scientific Name</th>
							<th scope="col">Common Names</th>
							<th scope="col">Family</th>
							<th scope="col">Confidence</th>
							<th scope="col">In Our Collection</th>
						</tr>
					</thead>
					<tbody>
					<?php foreach ($matches as $i => $m) { ?>
						<tr>
							<td><?php echo $i + 1; ?></td>
							<td><em><?php echo e($m["scientific_name"]); ?></em></td>
							<td><?php echo e(empty($m["common_names"]) ? "-" : implode(", ", array_slice($m["common_names"], 0, 3))); ?></td>
							<td><?php echo e($m["family"]); ?></td>
							<td><?php echo e($m["score"]); ?>%</td>
							<td><?php echo $m["ours"] ? "Yes" : "No"; ?></td>
						</tr>
					<?php } ?>
					</tbody>
				</table>
				</div>
			</section>
		<?php } ?>
	</section>
	<?php } ?>

	<p class="text-center reference">
		The image-based plant species identification service used, is based on the Pl@ntNet recognition API,
		regularly updated and accessible through the site <a href="https://my.plantnet.org/">https://my.plantnet.org/</a>.
	</p>
	<p class="text-center"><a href="identify.php">Back to all Identify versions</a></p>
</main>

<?php include "footer.php" ?>
</body>
</html>
