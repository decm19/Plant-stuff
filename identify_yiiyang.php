<?php
/*
 * File:        identify_yiiyang.php
 * Author:      OYY
 * Description: Plant Identification (individual enhancement). A logged-in
 *              user uploads a photo; the page compares it against the plant
 *              table and shows the matching plant. A keyword / family / genus
 *              search is offered as a fallback.
 */
include "user_check.php";
$conn = include "db/connect.php";

/* Escape a value for safe display in HTML */
function e($s) {
	return htmlspecialchars((string)$s, ENT_QUOTES, "UTF-8");
}

/* 1. Read the search options */
$q      = isset($_GET["q"]) ? trim($_GET["q"]) : "";
$family = isset($_GET["family"]) ? trim($_GET["family"]) : "";
$genus  = isset($_GET["genus"]) ? trim($_GET["genus"]) : "";
if (strlen($q) > 50) { $q = substr($q, 0, 50); }

$families = array();
$genera   = array();
$list = mysqli_query($conn, "SELECT DISTINCT family, genus FROM plant ORDER BY family, genus");
while ($row = mysqli_fetch_assoc($list)) {
	$families[$row["family"]] = true;
	$genera[$row["genus"]]    = $row["family"];
}
if ($family !== "" && !isset($families[$family])) { $family = ""; }
if ($genus  !== "" && !isset($genera[$genus]))    { $genus  = ""; }

/* 2. Image comparison */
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
			$upload_error = "No plant in our collection matches that photo. Try the search below instead.";
		}
	}
}

/* 3. Attribute search (fallback) */
$sql   = "SELECT id, scientific_name, common_name, family, genus, description, image FROM plant WHERE 1=1";
$types = "";
$params = array();
if ($q !== "") {
	$sql .= " AND (scientific_name LIKE ? OR common_name LIKE ? OR description LIKE ?)";
	$like = "%" . $q . "%";
	$types .= "sss";
	array_push($params, $like, $like, $like);
}
if ($family !== "") { $sql .= " AND family = ?"; $types .= "s"; $params[] = $family; }
if ($genus  !== "") { $sql .= " AND genus = ?";  $types .= "s"; $params[] = $genus; }
$sql .= " ORDER BY scientific_name ASC";

$searched = ($q !== "" || $family !== "" || $genus !== "");
$results  = array();
if ($searched) {
	$stmt = mysqli_prepare($conn, $sql);
	if ($types !== "") { mysqli_stmt_bind_param($stmt, $types, ...$params); }
	mysqli_stmt_execute($stmt);
	$res = mysqli_stmt_get_result($stmt);
	while ($row = mysqli_fetch_assoc($res)) { $results[] = $row; }
	mysqli_stmt_close($stmt);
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
<body class="page-form">
<?php include "header.php" ?>

<main class="width-100 width-max-80 margin-horizontal-auto m-vertical-2">

<section>
	<h1>Identify a Plant</h1>
	<p>Upload a photo of a plant and we will match it against the species in our
	   collection. You can also search by name, family or genus below.</p>

	<form method="post" action="identify_yiiyang.php" enctype="multipart/form-data">
		<p>
			<label for="photo">Photo of the plant:</label>
			<input type="file" id="photo" name="photo" accept="image/*" required="required" />
		</p>
		<p><button type="submit" name="identify" value="1">Identify</button></p>
	</form>

	<?php if ($upload_error !== "") { ?>
		<p><strong><?php echo e($upload_error); ?></strong></p>
	<?php } ?>
</section>

<?php if ($match !== null) { ?>
<section>
	<h2>Identified plant</h2>
	<article class="card">
		<figure>
			<?php if ($match["image"] !== null && is_file($match["image"])) { ?>
				<img src="<?php echo e($match["image"]); ?>" alt="Picture of <?php echo e($match["scientific_name"]); ?>" />
			<?php } ?>
		</figure>
		<h3><em><?php echo e($match["scientific_name"]); ?></em></h3>
		<p class="meta">
			<?php echo e($match["common_name"]); ?><br/>
			Family: <?php echo e($match["family"]); ?> &middot; Genus: <?php echo e($match["genus"]); ?>
		</p>
		<p><?php echo e($match["description"]); ?></p>
	</article>
</section>
<?php } ?>

<section>
	<h2>Search the collection</h2>
	<form method="get" action="identify_yiiyang.php">
		<p>
			<label for="q">Keyword:</label>
			<input type="text" id="q" name="q" maxlength="50" placeholder="e.g. orchid, fig, Ficus" value="<?php echo e($q); ?>" />

			<label for="family">Family:</label>
			<select id="family" name="family">
				<option value="">Any family</option>
				<?php foreach ($families as $name => $yes) { ?>
					<option value="<?php echo e($name); ?>"<?php if ($family === $name) { echo ' selected="selected"'; } ?>><?php echo e($name); ?></option>
				<?php } ?>
			</select>

			<label for="genus">Genus:</label>
			<select id="genus" name="genus">
				<option value="">Any genus</option>
				<?php foreach ($genera as $name => $fam) { ?>
					<option value="<?php echo e($name); ?>"<?php if ($genus === $name) { echo ' selected="selected"'; } ?>><?php echo e($name); ?></option>
				<?php } ?>
			</select>

			<button type="submit">Search</button>
			<?php if ($searched) { ?><a href="identify_yiiyang.php">Clear</a><?php } ?>
		</p>
	</form>

	<?php if ($searched) { ?>
		<p><?php echo e(count($results)); ?> plant(s) found.</p>
		<?php if (count($results) > 0) { ?>
			<div class="card-grid">
			<?php foreach ($results as $p) { ?>
				<article class="card">
					<figure>
						<?php if ($p["image"] !== null && is_file($p["image"])) { ?>
							<img src="<?php echo e($p["image"]); ?>" alt="Picture of <?php echo e($p["scientific_name"]); ?>" />
						<?php } ?>
					</figure>
					<h3><em><?php echo e($p["scientific_name"]); ?></em></h3>
					<p class="meta">
						<?php echo e($p["common_name"]); ?><br/>
						Family: <?php echo e($p["family"]); ?> &middot; Genus: <?php echo e($p["genus"]); ?>
					</p>
					<p><?php echo e($p["description"]); ?></p>
				</article>
			<?php } ?>
			</div>
		<?php } else { ?>
			<p>No plants match your search.</p>
		<?php } ?>
	<?php } ?>
</section>

<p class="text-center"><a href="identify.php">Back to all Identify versions</a></p>

</main>

<?php include "footer.php" ?>
</body>
</html>
<?php
mysqli_close($conn);
?>
